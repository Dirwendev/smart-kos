<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Camera;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use App\Notifications\InvoiceReminderNotification;
use App\Services\CctvService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RemindersAndHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        User::query()->update(['must_change_password' => false]);
        $this->owner = User::where('role', 'owner')->first();
        config(['kos.reminders.before_days' => 3, 'kos.reminders.repeat_days' => 3, 'kos.reminders.max_count' => 5]);
    }

    /** Satu-satunya tagihan aktif: jatuh tempo $daysFromNow hari lagi (negatif = terlambat). */
    private function onlyInvoice(int $daysFromNow, ?string $email = 'penghuni@example.com'): Invoice
    {
        $invoice = Invoice::where('status', 'unpaid')->where('paid_amount', 0)->firstOrFail();
        Invoice::where('id', '!=', $invoice->id)->update(['status' => 'void']);
        $invoice->update(['due_date' => today()->addDays($daysFromNow)->toDateString()]);
        $invoice->tenant->update(['email' => $email]);

        return $invoice->fresh();
    }

    public function test_due_soon_invoice_gets_an_email_and_is_marked(): void
    {
        Notification::fake();
        $invoice = $this->onlyInvoice(2);

        $this->artisan('kos:send-reminders')->assertSuccessful();

        Notification::assertSentOnDemand(InvoiceReminderNotification::class, fn ($n, $channels, $notifiable) => $notifiable->routes['mail'] === 'penghuni@example.com');
        $fresh = $invoice->fresh();
        $this->assertSame(1, $fresh->reminder_count);
        $this->assertNotNull($fresh->last_reminded_at);
    }

    public function test_it_does_not_resend_before_the_repeat_interval(): void
    {
        Notification::fake();
        $this->onlyInvoice(-5);

        $this->artisan('kos:send-reminders');
        $this->artisan('kos:send-reminders');
        Notification::assertSentOnDemandTimes(InvoiceReminderNotification::class, 1);

        $this->travel(2)->days();
        $this->artisan('kos:send-reminders');
        Notification::assertSentOnDemandTimes(InvoiceReminderNotification::class, 1);

        $this->travel(1)->days(); // total 3 hari
        $this->artisan('kos:send-reminders');
        Notification::assertSentOnDemandTimes(InvoiceReminderNotification::class, 2);
    }

    public function test_reminders_stop_after_the_maximum(): void
    {
        Notification::fake();
        config(['kos.reminders.max_count' => 2]);
        $invoice = $this->onlyInvoice(-1);

        foreach (range(1, 4) as $_) {
            $this->artisan('kos:send-reminders');
            $this->travel(3)->days();
        }

        Notification::assertSentOnDemandTimes(InvoiceReminderNotification::class, 2);
        $this->assertSame(2, $invoice->fresh()->reminder_count);
    }

    public function test_far_away_paid_and_void_invoices_are_left_alone(): void
    {
        Notification::fake();
        $invoice = $this->onlyInvoice(10);
        $this->artisan('kos:send-reminders');
        Notification::assertNothingSent();

        $invoice->update(['due_date' => today()->subDays(2)->toDateString(), 'status' => 'paid']);
        $this->artisan('kos:send-reminders');
        $invoice->update(['status' => 'void']);
        $this->artisan('kos:send-reminders');
        Notification::assertNothingSent();
    }

    public function test_tenant_without_email_is_not_marked_so_staff_can_use_whatsapp(): void
    {
        Notification::fake();
        $invoice = $this->onlyInvoice(0, null);
        Tenant::where('id', $invoice->tenant_id)->update(['user_id' => null]);

        $this->artisan('kos:send-reminders')->expectsOutputToContain('1 tanpa email');

        Notification::assertNothingSent();
        $this->assertSame(0, $invoice->fresh()->reminder_count);
    }

    public function test_sending_reminders_does_not_pollute_the_audit_trail(): void
    {
        Notification::fake();
        $this->onlyInvoice(1);
        $before = AuditLog::where('subject_type', 'Tagihan')->count();

        $this->artisan('kos:send-reminders');

        $this->assertSame($before, AuditLog::where('subject_type', 'Tagihan')->count());
    }

    public function test_reminder_page_lists_invoices_and_offers_whatsapp(): void
    {
        $invoice = $this->onlyInvoice(-4);
        $invoice->tenant->update(['phone' => '081234567890']);

        $this->actingAs($this->owner)->get('/pengingat')
            ->assertOk()
            ->assertSee($invoice->tenant->name)
            ->assertSee('terlambat 4 hari')
            ->assertSee('https://wa.me/6281234567890', false);
    }

    public function test_send_button_works_and_tenants_cannot_open_the_page(): void
    {
        Notification::fake();
        $this->onlyInvoice(0);

        $this->actingAs($this->owner)->post('/pengingat/kirim')->assertRedirect()->assertSessionHas('success');
        Notification::assertSentOnDemandTimes(InvoiceReminderNotification::class, 1);

        $tenantUser = User::factory()->create(['role' => 'tenant', 'must_change_password' => false, 'is_active' => true]);
        $this->actingAs($tenantUser)->get('/pengingat')->assertForbidden();
        $this->actingAs($tenantUser)->post('/pengingat/kirim')->assertForbidden();
    }

    public function test_tenant_portal_shows_a_banner_for_their_own_overdue_invoice(): void
    {
        $invoice = $this->onlyInvoice(-6);
        $user = User::factory()->create(['role' => 'tenant', 'must_change_password' => false, 'is_active' => true]);
        $invoice->tenant->forceFill(['user_id' => $user->id])->save();

        $this->actingAs($user)->get('/portal')->assertOk()->assertSee('sudah terlambat 6 hari');
    }

    public function test_responses_carry_basic_security_headers(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeaderMissing('Strict-Transport-Security'); // HTTP biasa

        $this->get('https://localhost/login')->assertHeader('Strict-Transport-Security');
    }

    public function test_camera_tls_verification_is_only_skipped_for_allowed_local_cameras(): void
    {
        $service = app(CctvService::class);
        $camera = new Camera(['insecure_tls' => true]);

        foreach (['https://192.168.1.64/pic', 'https://10.0.0.5/x', 'https://cam.local/x', 'https://localhost:8443/x'] as $local) {
            $this->assertTrue($service->maySkipTlsVerification($camera, $local), $local);
        }
        foreach (['https://cam.example.com/x', 'https://8.8.8.8/x', 'not a url'] as $public) {
            $this->assertFalse($service->maySkipTlsVerification($camera, $public), $public);
        }
        // Tanpa izin pemilik, kamera lokal pun diverifikasi
        $this->assertFalse($service->maySkipTlsVerification(new Camera(['insecure_tls' => false]), 'https://192.168.1.64/pic'));
    }

    public function test_owner_can_toggle_the_trust_option_on_a_camera(): void
    {
        $base = ['name' => 'Kamera Uji', 'stream_type' => 'snapshot', 'snapshot_url' => 'https://192.168.1.9/pic'];

        $this->actingAs($this->owner)->post('/cameras', $base + ['insecure_tls' => '1'])->assertSessionHasNoErrors();
        $this->assertTrue(Camera::where('name', 'Kamera Uji')->firstOrFail()->insecure_tls);

        $camera = Camera::where('name', 'Kamera Uji')->first();
        $this->actingAs($this->owner)->put("/cameras/{$camera->id}", $base)->assertSessionHasNoErrors();
        $this->assertFalse($camera->fresh()->insecure_tls);
    }

    public function test_session_cookie_is_secure_by_default_when_app_url_is_https(): void
    {
        $config = file_get_contents(config_path('session.php'));
        $this->assertStringContainsString("str_starts_with((string) env('APP_URL'), 'https://')", $config);
    }
}

