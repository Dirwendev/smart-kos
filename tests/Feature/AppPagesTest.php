<?php

namespace Tests\Feature;

use App\Models\Camera;
use App\Models\Invoice;
use App\Models\Lease;
use App\Models\Room;
use App\Models\SecurityEvent;
use App\Models\Tenant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        // Akun bawaan wajib ganti password (dites di AccountSecurityTest); di sini dilewati
        User::query()->update(['must_change_password' => false]);
    }

    public function test_guest_is_redirected_to_login_and_owner_can_log_in(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->post('/login', ['email' => 'owner@smartkos.test', 'password' => 'password'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_account_pages_are_not_cached_and_logout_ends_the_session(): void
    {
        $owner = User::where('role', 'owner')->first();
        $cache = $this->actingAs($owner)->get('/')->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cache);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
        $this->get('/')->assertRedirect('/login');
    }

    public function test_checkout_ends_the_lease_and_frees_the_room(): void
    {
        $owner = User::where('role', 'owner')->first();
        $lease = Lease::active()->first();

        $this->actingAs($owner)->post("/leases/{$lease->id}/checkout", ['end_date' => now()->toDateString()])
            ->assertRedirect("/rooms/{$lease->room_id}")->assertSessionHasNoErrors();

        $this->assertSame('ended', $lease->fresh()->status);
        $this->assertSame('tersedia', Room::find($lease->room_id)->status);
    }

    public function test_tenant_can_be_deleted_only_without_active_lease_or_invoices(): void
    {
        $owner = User::where('role', 'owner')->first();
        $billed = Invoice::first()->tenant;

        $this->actingAs($owner)->delete("/tenants/{$billed->id}")->assertSessionHas('error');
        $this->assertModelExists($billed);

        // Sudah check-out dan belum pernah ditagih: boleh dihapus
        $tenant = Tenant::create(['name' => 'Tanpa Tagihan']);
        $lease = Lease::create([
            'tenant_id' => $tenant->id, 'room_id' => Room::first()->id, 'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(), 'monthly_rent' => 1000, 'deposit' => 0, 'status' => 'ended',
        ]);

        $this->actingAs($owner)->delete("/tenants/{$tenant->id}")->assertSessionHas('success');
        $this->assertModelMissing($tenant);
        $this->assertModelMissing($lease);
    }

    public function test_every_menu_page_renders_for_owner(): void
    {
        $owner = User::where('role', 'owner')->first();
        $invoice = Invoice::first();
        // Pakai ID sebenarnya (MySQL tidak me-reset auto increment antar tes)
        [$room, $tenant, $lease, $camera] = [Room::first()->id, Tenant::first()->id, Lease::first()->id, Camera::first()->id];
        $pages = [
            '/', '/rooms', "/rooms/{$room}", "/rooms/{$room}/edit", '/tenants', '/tenants/create', "/tenants/{$tenant}",
            '/leases', '/leases/create', "/leases/{$lease}/edit", '/invoices', "/invoices/{$invoice->id}", "/invoices/{$invoice->id}/print",
            '/payments', '/utilities', '/utilities/create', '/expenses', '/expenses/create', '/reports',
            '/cctv', '/cctv/events', '/cameras', '/cameras/create', "/cameras/{$camera}/edit", '/settings', '/users', '/users/create', '/audit', '/backups',
        ];
        foreach ($pages as $page) {
            $this->assertSame(200, $this->actingAs($owner)->get($page)->status(), "Halaman {$page} gagal");
        }
        // Batas 5 kamar sudah tercapai: form tambah kamar dialihkan dengan pesan
        $this->actingAs($owner)->get('/rooms/create')->assertRedirect('/rooms')->assertSessionHas('error');
        $this->actingAs($owner)->get('/reports/export')->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_admin_cannot_open_owner_pages(): void
    {
        $admin = User::where('role', 'admin')->first();
        $this->actingAs($admin)->get('/settings')->assertForbidden();
        $this->actingAs($admin)->get('/cameras')->assertForbidden();
        $this->actingAs($admin)->get('/cctv')->assertOk();
    }

    public function test_camera_credentials_are_encrypted_and_not_rendered(): void
    {
        $owner = User::where('role', 'owner')->first();
        Camera::create(['code' => 'uji', 'name' => 'Uji', 'stream_type' => 'snapshot', 'snapshot_url' => 'http://192.168.99.99/snap.jpg', 'username' => 'admin', 'password' => 'rahasia123']);

        $raw = \DB::table('cameras')->where('code', 'uji')->first();
        $this->assertStringNotContainsString('rahasia123', $raw->password);
        $this->assertStringNotContainsString('192.168.99.99', $raw->snapshot_url);
        $this->actingAs($owner)->get('/cctv')->assertDontSee('192.168.99.99')->assertDontSee('rahasia123');
    }

    public function test_cctv_webhook_requires_valid_token(): void
    {
        config(['kos.cctv.webhook_token' => 'token-uji']);
        $payload = ['camera' => 'pintu-depan', 'type' => 'person', 'message' => 'Orang di gerbang'];

        $this->postJson('/api/cctv/events', $payload)->assertUnauthorized();
        $this->postJson('/api/cctv/events', $payload, ['X-Kos-Token' => 'salah'])->assertUnauthorized();
        $this->postJson('/api/cctv/events', $payload, ['X-Kos-Token' => 'token-uji'])
            ->assertCreated()->assertJson(['camera_matched' => true]);

        $this->assertDatabaseHas('security_events', ['type' => 'person', 'message' => 'Orang di gerbang', 'source' => 'webhook']);
        $this->assertSame(Camera::where('code', 'pintu-depan')->value('id'), SecurityEvent::latest('id')->first()->camera_id);
    }

    public function test_recording_a_payment_marks_invoice_paid(): void
    {
        $owner = User::where('role', 'owner')->first();
        $invoice = Invoice::outstanding()->first();
        $this->assertNotNull($invoice);

        $this->actingAs($owner)->post("/invoices/{$invoice->id}/payments", [
            'paid_at' => now()->toDateString(), 'amount' => $invoice->balance, 'method' => 'transfer',
        ])->assertSessionHasNoErrors();

        $this->assertSame('paid', $invoice->fresh()->status);
    }
}
