<?php

namespace Tests\Feature;

use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Room;
use App\Models\Tenant;
use App\Models\UtilityBill;
use App\Services\InvoiceService;
use App\Services\ProfitService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BillingAndProfitTest extends TestCase
{
    use RefreshDatabase;

    protected function makeLease(string $code, int $rent, string $start = '2026-01-01', ?string $end = null): Lease
    {
        $room = Room::create(['code' => $code, 'name' => 'Kamar '.$code, 'floor' => 1, 'monthly_rent' => $rent]);
        $tenant = Tenant::create(['name' => 'Penghuni '.$code]);

        return Lease::create([
            'room_id' => $room->id, 'tenant_id' => $tenant->id, 'start_date' => $start, 'end_date' => $end,
            'monthly_rent' => $rent, 'status' => $end ? 'ended' : 'active',
        ]);
    }

    public function test_split_equally_distributes_remainder_and_handles_zero_rooms(): void
    {
        $this->assertSame([], InvoiceService::splitEqually(100000, 0));
        $this->assertSame([0, 0], InvoiceService::splitEqually(0, 2));

        $shares = InvoiceService::splitEqually(100001, 4);
        $this->assertSame(100001, array_sum($shares));
        $this->assertSame([25001, 25000, 25000, 25000], $shares);
    }

    public function test_generate_with_no_occupied_rooms_in_split_mode_does_not_fail(): void
    {
        config(['kos.utilities.allocation' => 'split_equal']);
        Room::create(['code' => 'K-01', 'name' => 'Kamar 1', 'floor' => 1, 'monthly_rent' => 800000]);
        UtilityBill::create(['type' => 'listrik', 'period' => '2026-02', 'amount' => 600000]);

        $result = app(InvoiceService::class)->generateForPeriod('2026-03');

        $this->assertSame(['created' => 0, 'skipped' => 0], $result);
        $this->assertSame(0, Invoice::count());
    }

    public function test_building_utilities_are_split_equally_with_one_month_lag(): void
    {
        config(['kos.utilities.allocation' => 'split_equal', 'kos.utilities.charge_lag_months' => 1]);
        $this->makeLease('K-01', 800000);
        $this->makeLease('K-02', 800000);
        $this->makeLease('K-03', 900000);
        // Pemakaian Februari (satu meter bangunan)
        UtilityBill::create(['type' => 'listrik', 'period' => '2026-02', 'amount' => 700000]);
        UtilityBill::create(['type' => 'air', 'period' => '2026-02', 'amount' => 200000]);

        app(InvoiceService::class)->generateForPeriod('2026-03');

        $invoices = Invoice::where('period', '2026-03')->orderBy('room_id')->get();
        $this->assertCount(3, $invoices);
        $this->assertSame(900000, $invoices->sum('utility_amount'));
        $this->assertSame([300000, 300000, 300000], $invoices->pluck('utility_amount')->all());
        $this->assertSame(1200000, $invoices[2]->total);

        // Tagihan utilitas yang dicatat belakangan ikut tersinkron
        UtilityBill::where('type', 'air')->update(['amount' => 200003]);
        app(InvoiceService::class)->syncUtilityCharges('2026-03');
        $this->assertSame(900003, (int) Invoice::where('period', '2026-03')->sum('utility_amount'));
    }

    public function test_included_mode_does_not_charge_tenants(): void
    {
        config(['kos.utilities.allocation' => 'included']);
        $this->makeLease('K-01', 800000);
        UtilityBill::create(['type' => 'listrik', 'period' => '2026-02', 'amount' => 700000]);

        app(InvoiceService::class)->generateForPeriod('2026-03');

        $this->assertSame(0, Invoice::first()->utility_amount);
        $this->assertSame(800000, Invoice::first()->total);
    }

    public function test_generation_is_idempotent_and_skips_ended_leases(): void
    {
        $this->makeLease('K-01', 800000);
        $this->makeLease('K-02', 800000, '2026-01-01', '2026-01-31'); // keluar Januari

        $service = app(InvoiceService::class);
        $this->assertSame(['created' => 1, 'skipped' => 0], $service->generateForPeriod('2026-03'));
        $this->assertSame(['created' => 0, 'skipped' => 1], $service->generateForPeriod('2026-03'));
    }

    public function test_active_lease_past_planned_end_date_is_still_billed(): void
    {
        $lease = $this->makeLease('K-01', 800000);
        $lease->update(['end_date' => '2026-01-31']); // rencana selesai, tapi belum check-out

        $result = app(InvoiceService::class)->generateForPeriod('2026-03');

        $this->assertSame(1, $result['created']);
        $this->assertSame($lease->id, Invoice::first()->lease_id);
    }

    public function test_monthly_profit_is_income_minus_building_utilities_and_expenses(): void
    {
        config(['kos.utilities.allocation' => 'included', 'kos.billing.late_fee' => 0]);
        $a = $this->makeLease('K-01', 800000);
        $b = $this->makeLease('K-02', 900000);
        app(InvoiceService::class)->generateForPeriod('2026-03');

        foreach (Invoice::all() as $invoice) {
            $invoice->payments()->create(['paid_at' => '2026-03-05', 'amount' => $invoice->total, 'method' => 'tunai']);
            $invoice->recalculate()->save();
        }
        // Pembayaran bulan lain tidak dihitung
        UtilityBill::create(['type' => 'listrik', 'period' => '2026-03', 'amount' => 650000]);
        UtilityBill::create(['type' => 'air', 'period' => '2026-03', 'amount' => 150000]);
        UtilityBill::create(['type' => 'listrik', 'period' => '2026-04', 'amount' => 999999]);
        Expense::create(['date' => '2026-03-10', 'category' => 'internet', 'description' => 'WiFi', 'amount' => 350000]);
        Expense::create(['date' => '2026-04-01', 'category' => 'lainnya', 'description' => 'Bulan lain', 'amount' => 123456]);

        $s = app(ProfitService::class)->forMonth('2026-03');

        $this->assertSame(1700000, $s['income_total']);
        $this->assertSame(1700000, $s['income']['rent']);
        $this->assertSame(800000, $s['utility_total']);
        $this->assertSame(350000, $s['operational_total']);
        $this->assertSame(1150000, $s['expense_total']);
        $this->assertSame(550000, $s['profit']);
        $this->assertTrue(Invoice::all()->every(fn ($i) => $i->status === 'paid'));
    }

    public function test_payment_is_split_proportionally_and_late_fee_applied(): void
    {
        config(['kos.utilities.allocation' => 'split_equal', 'kos.billing.late_fee' => 25000, 'kos.billing.grace_days' => 3, 'kos.billing.due_day' => 10]);
        $this->makeLease('K-01', 800000);
        UtilityBill::create(['type' => 'listrik', 'period' => '2026-02', 'amount' => 200000]);
        app(InvoiceService::class)->generateForPeriod('2026-03');

        // 12 Maret: masih dalam toleransi; 14 Maret: kena denda
        $this->assertSame(0, app(InvoiceService::class)->applyLateFees(\Carbon\Carbon::parse('2026-03-12')));
        $this->assertSame(1, app(InvoiceService::class)->applyLateFees(\Carbon\Carbon::parse('2026-03-14')));
        $this->assertSame(0, app(InvoiceService::class)->applyLateFees(\Carbon\Carbon::parse('2026-03-20')));

        $invoice = Invoice::first();
        $this->assertSame(1025000, $invoice->total);
        $invoice->payments()->create(['paid_at' => '2026-03-15', 'amount' => 1025000, 'method' => 'transfer']);
        $invoice->recalculate()->save();

        $s = app(ProfitService::class)->forMonth('2026-03');
        $this->assertSame(['rent' => 800000, 'utility' => 200000, 'late_fee' => 25000, 'other' => 0], $s['income']);
    }
}
