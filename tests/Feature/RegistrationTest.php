<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /** Isian pendaftaran; formulir dianggap sudah tampil $shownSecondsAgo detik lalu. */
    private function form(array $override = [], int $shownSecondsAgo = 10): array
    {
        return [
            'name' => 'Calon Penyewa', 'email' => 'calon@example.test', 'phone' => '081200000000',
            'password' => 'sandi-uji-123', 'password_confirmation' => 'sandi-uji-123',
            'form_token' => Crypt::encryptString((string) now()->subSeconds($shownSecondsAgo)->timestamp),
            ...$override,
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        User::query()->update(['must_change_password' => false]);
    }

    public function test_visitor_can_register_as_tenant_even_when_sending_another_role(): void
    {
        $this->post('/daftar', $this->form(['role' => 'owner']))->assertRedirect('/portal');

        $user = User::where('email', 'calon@example.test')->firstOrFail();
        $this->assertSame('tenant', $user->role);
        $this->assertSame('081200000000', $user->tenant->phone);
        $this->assertAuthenticatedAs($user);
        $this->get('/portal')->assertOk()->assertSee('Kamar tersedia');
    }

    public function test_tenant_cannot_open_management_pages_or_see_others_invoices(): void
    {
        $this->post('/daftar', $this->form());

        $this->get('/')->assertRedirect('/portal');
        foreach (['/rooms', '/tenants', '/invoices', '/payments', '/reports', '/reports/export', '/cctv', '/cctv/events', '/users', '/settings', '/audit', '/backups'] as $page) {
            $this->assertSame(403, $this->get($page)->status(), "Halaman {$page} terbuka untuk penyewa");
        }
        $this->post('/invoices/generate')->assertForbidden();
        $this->get('/portal')->assertDontSee(Invoice::first()->tenant->name);
    }

    public function test_existing_email_is_rejected(): void
    {
        $this->post('/daftar', $this->form(['email' => 'owner@smartkos.test']))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_bots_are_rejected_by_honeypot_and_by_submitting_too_fast_or_without_token(): void
    {
        $this->post('/daftar', $this->form(['website' => 'http://spam.example']))->assertSessionHasErrors('name');
        $this->post('/daftar', $this->form([], 0))->assertSessionHasErrors('name');
        $this->post('/daftar', $this->form(['form_token' => 'ngawur']))->assertSessionHasErrors('name');
        $this->post('/daftar', $this->form([], 99999))->assertSessionHasErrors('name');

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'calon@example.test']);
    }

    public function test_registration_is_rate_limited_per_ip(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/daftar', $this->form(['email' => "bot{$i}@example.test", 'website' => 'x']));
        }
        $this->post('/daftar', $this->form())->assertStatus(429);
    }

    public function test_deleting_tenant_also_removes_the_login(): void
    {
        $this->post('/daftar', $this->form());
        $tenant = Tenant::whereNotNull('user_id')->firstOrFail();

        $this->actingAs(User::where('role', 'owner')->first())->delete("/tenants/{$tenant->id}");

        $this->assertDatabaseMissing('users', ['email' => 'calon@example.test']);
    }

    public function test_email_verification_is_required_when_enabled(): void
    {
        config(['kos.verify_email' => true]);
        Notification::fake();

        $this->post('/daftar', $this->form())->assertRedirect('/verifikasi-email');
        $user = User::where('email', 'calon@example.test')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmail::class);

        // Belum terverifikasi: portal tertutup dan tidak muncul di daftar penghuni pengelola
        $this->get('/portal')->assertRedirect('/verifikasi-email');
        $this->get('/verifikasi-email')->assertOk();
        $this->actingAs(User::where('role', 'owner')->first())->get('/tenants')->assertDontSee('Calon Penyewa');

        // Klik tautan verifikasi
        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), ['id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertRedirect('/portal');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get('/portal')->assertOk();
        $this->actingAs(User::where('role', 'owner')->first())->get('/tenants')->assertSee('Calon Penyewa');
    }

    public function test_verification_is_off_by_default_with_log_mailer(): void
    {
        $this->assertFalse(User::verificationRequired());
    }

    public function test_unverified_registrations_are_purged_after_a_week(): void
    {
        config(['kos.verify_email' => true]);
        $this->post('/daftar', $this->form());
        $this->post('/logout');
        User::where('email', 'calon@example.test')->update(['created_at' => now()->subDays(8)]);

        $this->artisan('kos:purge-unverified')->assertSuccessful();

        $this->assertDatabaseMissing('users', ['email' => 'calon@example.test']);
        $this->assertDatabaseMissing('tenants', ['email' => 'calon@example.test']);
    }
}
