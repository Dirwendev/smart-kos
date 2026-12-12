<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Payment;
use App\Models\Room;
use App\Models\UtilityBill;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

/**
 * Perhitungan laba/rugi kos (basis kas):
 *   Pemasukan  = pembayaran yang diterima pada rentang tanggal
 *                (dipecah proporsional: sewa, utilitas, denda, lain-lain)
 *   Pengeluaran = tagihan listrik & air bangunan (per periode pemakaian)
 *                + pengeluaran operasional (per tanggal)
 *   Laba       = Pemasukan - Pengeluaran
 */
class ProfitService
{
    public function summary(Carbon $from, Carbon $to): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();

        $income = ['rent' => 0, 'utility' => 0, 'late_fee' => 0, 'other' => 0];
        $payments = Payment::with('invoice')->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()])->get();
        foreach ($payments as $payment) {
            foreach ($this->splitPayment($payment) as $key => $value) {
                $income[$key] += $value;
            }
        }
        $incomeTotal = array_sum($income);

        $utilities = UtilityBill::whereBetween('period', [$from->format('Y-m'), $to->format('Y-m')])->get();
        $utilityByType = [];
        foreach (array_keys(config('kos.utilities.types')) as $type) {
            $utilityByType[$type] = (int) $utilities->where('type', $type)->sum('amount');
        }
        $utilityTotal = array_sum($utilityByType);

        $expenses = Expense::whereBetween('date', [$from->toDateString(), $to->toDateString()])->get();
        $expenseByCategory = $expenses->groupBy('category')->map(fn ($g) => (int) $g->sum('amount'))->sortDesc()->all();
        $operationalTotal = array_sum($expenseByCategory);

        $expenseTotal = $utilityTotal + $operationalTotal;
        $profit = $incomeTotal - $expenseTotal;

        return [
            'from' => $from,
            'to' => $to,
            'income' => $income,
            'income_total' => $incomeTotal,
            'utility_by_type' => $utilityByType,
            'utility_total' => $utilityTotal,
            'utility_recovered' => $income['utility'],
            'utility_net_cost' => $utilityTotal - $income['utility'],
            'expense_by_category' => $expenseByCategory,
            'operational_total' => $operationalTotal,
            'expense_total' => $expenseTotal,
            'profit' => $profit,
            'margin' => $incomeTotal > 0 ? round($profit / $incomeTotal * 100, 1) : 0.0,
            'billed' => (int) Invoice::where('status', '!=', 'void')
                ->whereBetween('period', [$from->format('Y-m'), $to->format('Y-m')])->sum('total'),
        ];
    }

    public function forMonth(string $period): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $period.'-01')->startOfMonth();

        return $this->summary($start, $start->copy()->endOfMonth());
    }

    /** Ringkasan bulanan untuk grafik/tabel ($months bulan terakhir s/d $end). */
    public function monthly(int $months = 12, ?Carbon $end = null): array
    {
        $end = ($end ?? now())->copy()->startOfMonth();
        $start = $end->copy()->subMonthsNoOverflow($months - 1);
        $rows = [];

        foreach (CarbonPeriod::create($start, '1 month', $end) as $month) {
            $s = $this->forMonth($month->format('Y-m'));
            $rows[] = [
                'period' => $month->format('Y-m'),
                'label' => $month->locale('id')->translatedFormat('M Y'),
                'income' => $s['income_total'],
                'utility' => $s['utility_total'],
                'operational' => $s['operational_total'],
                'expense' => $s['expense_total'],
                'profit' => $s['profit'],
                'billed' => $s['billed'],
            ];
        }

        return $rows;
    }

    public function occupancy(): array
    {
        $total = Room::count();
        $occupied = Lease::active()->distinct('room_id')->count('room_id');
        $maintenance = Room::where('under_maintenance', true)->count();

        return [
            'total' => $total,
            'occupied' => $occupied,
            'available' => max(0, $total - $occupied - $maintenance),
            'maintenance' => $maintenance,
            'rate' => $total > 0 ? round($occupied / $total * 100, 1) : 0.0,
            // Potensi pendapatan sewa per bulan jika semua kamar terisi
            'potential_rent' => (int) Room::sum('monthly_rent'),
            'current_rent' => (int) Lease::active()->sum('monthly_rent'),
        ];
    }

    public function outstanding(): array
    {
        $invoices = Invoice::outstanding()->get();

        return [
            'count' => $invoices->count(),
            'amount' => (int) $invoices->sum(fn (Invoice $i) => $i->balance),
            'overdue_count' => $invoices->filter->is_overdue->count(),
            'overdue_amount' => (int) $invoices->filter->is_overdue->sum(fn (Invoice $i) => $i->balance),
        ];
    }

    /**
     * Pecah satu pembayaran ke komponen invoice secara proporsional
     * (diskon mengurangi semua komponen secara proporsional).
     *
     * @return array{rent:int, utility:int, late_fee:int, other:int}
     */
    public function splitPayment(Payment $payment): array
    {
        $invoice = $payment->invoice;
        $parts = [
            'rent' => $invoice?->rent_amount ?? 0,
            'utility' => $invoice?->utility_amount ?? 0,
            'late_fee' => $invoice?->late_fee ?? 0,
            'other' => $invoice?->other_amount ?? 0,
        ];
        $gross = array_sum($parts);

        if ($gross <= 0) {
            return ['rent' => $payment->amount, 'utility' => 0, 'late_fee' => 0, 'other' => 0];
        }

        $result = [];
        foreach ($parts as $key => $value) {
            $result[$key] = (int) floor($payment->amount * $value / $gross);
        }
        // Sisa pembulatan masuk ke sewa
        $result['rent'] += $payment->amount - array_sum($result);

        return $result;
    }
}
