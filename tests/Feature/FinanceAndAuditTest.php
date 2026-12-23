<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceAndAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        User::query()->update(['must_change_password' => false]);
        $this->owner = User::where('role', 'owner')->first();
    }

    private function unpaidInvoice(): Invoice
    {
        return Invoice::outstanding()->where('paid_amount', 0)->firstOrFail();
    }

    private function formFor(Invoice $invoice, array $override = []): array
    {
        return [
            'rent_amount' => $invoice->rent_amount, 'utility_amount' => $invoice->utility_amount, 'late_fee' => $invoice->late_fee,
            'other_amount' => $invoice->other_amount, 'discount' => $invoice->discount, 'due_date' => $invoice->due_date->toDateString(),
            ...$override,
        ];
    }

    public function test_deleting_a_payment_is_recorded_with_who_and_what(): void
    {
        $payment = Payment::firstOrFail();
        $amount = $payment->amount;

        $this->actingAs($this->owner)->delete("/payments/{$payment->id}")->assertSessionHasNoErrors();

        $log = AuditLog::where('action', 'deleted')->where('subject_type', 'Pembayaran')->firstOrFail();
        $this->assertSame($this->owner->id, $log->user_id);
        $this->assertSame($payment->id, $log->subject_id);
        $this->assertSame($amount, $log->changes['amount'][0]);
    }

    public function test_editing_an_invoice_records_old_and_new_values(): void
    {
        $invoice = $this->unpaidInvoice();
        $this->actingAs($this->owner)->put("/invoices/{$invoice->id}", $this->formFor($invoice, ['discount' => 5000]))->assertSessionHasNoErrors();

        $log = AuditLog::where('subject_type', 'Tagihan')->where('action', 'updated')->latest('id')->firstOrFail();
        $this->assertSame([$invoice->discount, 5000], $log->changes['discount']);
    }

    public function test_secrets_are_never_written_to_the_audit_log(): void
    {
        $this->actingAs($this->owner)->post('/users', [
            'name' => 'Admin Baru', 'email' => 'baru@smartkos.test', 'role' => 'admin',
            'password' => 'rahasia-sekali-123', 'password_confirmation' => 'rahasia-sekali-123',
        ]);

        $log = AuditLog::where('subject_type', 'Pengguna')->firstOrFail();
        $this->assertSame('••••', $log->changes['password'][1]);
        $this->assertStringNotContainsString('rahasia-sekali-123', json_encode(AuditLog::all()));
        $this->assertStringNotContainsString('$2y$', json_encode(AuditLog::all()));
    }

    public function test_only_the_owner_can_open_the_audit_trail(): void
    {
        $this->actingAs($this->owner)->get('/audit')->assertOk();
        $this->actingAs(User::where('role', 'admin')->first())->get('/audit')->assertForbidden();
    }

    public function test_invoice_total_cannot_drop_below_what_was_already_paid(): void
    {
        $invoice = $this->unpaidInvoice();
        $this->actingAs($this->owner)->post("/invoices/{$invoice->id}/payments", [
            'paid_at' => now()->toDateString(), 'amount' => 100000, 'method' => 'tunai',
        ])->assertSessionHasNoErrors();

        $before = $invoice->fresh()->total;
        $this->put("/invoices/{$invoice->id}", $this->formFor($invoice, ['rent_amount' => 1, 'utility_amount' => 0, 'late_fee' => 0, 'other_amount' => 0, 'discount' => 0]))
            ->assertSessionHas('error');

        $this->assertSame($before, $invoice->fresh()->total);
    }

    public function test_a_voided_invoice_cannot_be_edited(): void
    {
        $invoice = $this->unpaidInvoice();
        $invoice->update(['status' => 'void']);

        $this->actingAs($this->owner)->put("/invoices/{$invoice->id}", $this->formFor($invoice, ['discount' => 1]))->assertSessionHas('error');
        $this->assertSame($invoice->discount, $invoice->fresh()->discount);
    }

    public function test_balance_is_rechecked_against_real_payments_not_a_stale_total(): void
    {
        $invoice = $this->unpaidInvoice();

        // Pembayaran lain sudah masuk, tetapi kolom paid_amount belum diperbarui (kondisi tabrakan)
        Payment::create(['invoice_id' => $invoice->id, 'paid_at' => now(), 'amount' => $invoice->total, 'method' => 'tunai']);
        $this->assertSame(0, $invoice->fresh()->paid_amount);

        $this->actingAs($this->owner)->post("/invoices/{$invoice->id}/payments", [
            'paid_at' => now()->toDateString(), 'amount' => 1000, 'method' => 'tunai',
        ])->assertSessionHasErrors('amount');

        $this->assertSame(1, $invoice->payments()->count());
    }

    public function test_payment_date_cannot_be_in_the_future(): void
    {
        $invoice = $this->unpaidInvoice();
        $this->actingAs($this->owner)->post("/invoices/{$invoice->id}/payments", [
            'paid_at' => now()->addDay()->toDateString(), 'amount' => 1000, 'method' => 'tunai',
        ])->assertSessionHasErrors('paid_at');
    }
}
