<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Lease;
use App\Models\UtilityBill;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    /**
     * Buat tagihan bulanan untuk semua sewa yang berjalan di periode tsb.
     * Idempoten: tagihan yang sudah ada (lease + periode) tidak dibuat ulang.
     *
     * @return array{created:int, skipped:int}
     */
    public function generateForPeriod(string $period): array
    {
        $this->assertPeriod($period);
        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($period, &$created, &$skipped) {
            $leases = Lease::with('room')->occupyingPeriod($period)->orderBy('room_id')->get();

            foreach ($leases as $lease) {
                $exists = Invoice::where('lease_id', $lease->id)->where('period', $period)->exists();
                if ($exists) {
                    $skipped++;

                    continue;
                }

                $invoice = new Invoice([
                    'number' => $this->makeNumber($period, $lease),
                    'lease_id' => $lease->id,
                    'room_id' => $lease->room_id,
                    'tenant_id' => $lease->tenant_id,
                    'period' => $period,
                    'due_date' => $this->dueDate($period),
                    'rent_amount' => $lease->monthly_rent,
                ]);
                $invoice->recalculate()->save();
                $created++;
            }

            $this->syncUtilityCharges($period);
        });

        return compact('created', 'skipped');
    }

    /**
     * Bagi rata tagihan listrik+air bangunan ke tagihan kamar pada periode
     * invoice tertentu (hanya jika mode alokasi = split_equal).
     * Tagihan utilitas yang dibebankan = periode invoice - charge_lag_months.
     */
    public function syncUtilityCharges(string $invoicePeriod): void
    {
        if (kos('utilities.allocation') !== 'split_equal') {
            return;
        }

        $invoices = Invoice::where('period', $invoicePeriod)->where('status', '!=', 'void')->orderBy('room_id')->get();
        $total = $this->utilityTotalFor($this->utilityPeriodFor($invoicePeriod));
        $shares = self::splitEqually($total, $invoices->count());

        foreach ($invoices->values() as $i => $invoice) {
            $invoice->utility_amount = $shares[$i] ?? 0;
            $invoice->recalculate()->save();
        }
    }

    /**
     * Bagi nominal secara adil (bilangan bulat). Sisa pembagian diberikan
     * satu per satu ke kamar pertama, sehingga jumlah bagian = total.
     * Jika tidak ada kamar terisi, hasilnya array kosong (tanpa pembagian nol).
     *
     * @return int[]
     */
    public static function splitEqually(int $total, int $parts): array
    {
        if ($parts <= 0 || $total <= 0) {
            return $parts > 0 ? array_fill(0, $parts, 0) : [];
        }

        $base = intdiv($total, $parts);
        $remainder = $total % $parts;
        $shares = [];
        for ($i = 0; $i < $parts; $i++) {
            $shares[] = $base + ($i < $remainder ? 1 : 0);
        }

        return $shares;
    }

    /** Periode tagihan utilitas yang dibebankan ke invoice periode tsb. */
    public function utilityPeriodFor(string $invoicePeriod): string
    {
        $lag = max(0, (int) kos('utilities.charge_lag_months', 1));

        return Carbon::createFromFormat('Y-m-d', $invoicePeriod.'-01')->subMonthsNoOverflow($lag)->format('Y-m');
    }

    /** Periode invoice yang menanggung tagihan utilitas periode tsb. */
    public function invoicePeriodForUtility(string $utilityPeriod): string
    {
        $lag = max(0, (int) kos('utilities.charge_lag_months', 1));

        return Carbon::createFromFormat('Y-m-d', $utilityPeriod.'-01')->addMonthsNoOverflow($lag)->format('Y-m');
    }

    public function utilityTotalFor(string $period): int
    {
        return (int) UtilityBill::where('period', $period)->sum('amount');
    }

    /** Kenakan denda pada tagihan yang lewat jatuh tempo + masa toleransi. */
    public function applyLateFees(?Carbon $today = null): int
    {
        $fee = (int) kos('billing.late_fee', 0);
        if ($fee <= 0) {
            return 0;
        }

        $today = ($today ?? now())->copy()->startOfDay();
        $cutoff = $today->copy()->subDays(max(0, (int) kos('billing.grace_days', 0)));
        $count = 0;

        Invoice::outstanding()
            ->where('late_fee', 0)
            ->whereDate('due_date', '<', $cutoff)
            ->each(function (Invoice $invoice) use ($fee, &$count) {
                $invoice->late_fee = $fee;
                $invoice->recalculate()->save();
                $count++;
            });

        return $count;
    }

    public function dueDate(string $period): Carbon
    {
        $day = min(28, max(1, (int) kos('billing.due_day', 10)));

        return Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfDay()->setDay($day);
    }

    public function makeNumber(string $period, Lease $lease): string
    {
        $prefix = kos('billing.invoice_prefix', 'INV');

        return sprintf('%s-%s-%s-%04d', $prefix, str_replace('-', '', $period), $lease->room?->code ?? 'R', $lease->id);
    }

    protected function assertPeriod(string $period): void
    {
        if (! preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $period)) {
            throw new \InvalidArgumentException("Periode tidak valid: {$period} (format YYYY-MM)");
        }
    }
}
