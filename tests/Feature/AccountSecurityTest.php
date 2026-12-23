<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_deactivated_user_is_logged_out_on_the_next_request(): void
    {
        $admin = User::where('role', 'admin')->first();
        $admin->update(['must_change_password' => false]);

        $this->actingAs($admin)->get('/rooms')->assertOk();

        $admin->update(['is_active' => false]);
        $this->get('/rooms')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_reseeding_does_not_reset_a_changed_password(): void
    {
        User::where('email', 'owner@smartkos.test')->first()->update(['password' => 'sandi-baru-123']);

        config(['kos.seed_demo' => false]);
        $this->seed();

        $this->assertTrue(Hash::check('sandi-baru-123', User::where('email', 'owner@smartkos.test')->value('password')));
    }

    public function test_seeded_accounts_must_change_password_before_anything_else(): void
    {
        $owner = User::where('role', 'owner')->first();
        $this->assertTrue($owner->must_change_password);

        $this->actingAs($owner)->get('/rooms')->assertRedirect('/akun/password');
        $this->get('/akun/password')->assertOk();

        // password lama, terlalu mudah, atau sama dengan yang lama ditolak
        $this->put('/akun/password', ['current_password' => 'salah', 'password' => 'sandi-baru-123', 'password_confirmation' => 'sandi-baru-123'])->assertSessionHasErrors('current_password');
        $this->put('/akun/password', ['current_password' => 'password', 'password' => 'password', 'password_confirmation' => 'password'])->assertSessionHasErrors('password');

        $this->put('/akun/password', ['current_password' => 'password', 'password' => 'sandi-baru-123', 'password_confirmation' => 'sandi-baru-123'])->assertRedirect('/');
        $this->get('/rooms')->assertOk();
        $this->assertTrue(Hash::check('sandi-baru-123', $owner->fresh()->password));
    }

    public function test_password_set_by_owner_for_another_user_is_temporary(): void
    {
        $owner = User::where('role', 'owner')->first();
        $owner->update(['must_change_password' => false]);

        $this->actingAs($owner)->post('/users', [
            'name' => 'Admin Baru', 'email' => 'baru@smartkos.test', 'role' => 'admin',
            'password' => 'sementara-123', 'password_confirmation' => 'sementara-123',
        ])->assertSessionHasNoErrors();

        $this->assertTrue(User::where('email', 'baru@smartkos.test')->first()->must_change_password);
    }

    public function test_forgot_password_sends_link_only_to_active_accounts_with_same_answer(): void
    {
        Notification::fake();
        $inactive = User::factory()->create(['email' => 'nonaktif@smartkos.test', 'is_active' => false]);

        $known = $this->post('/lupa-password', ['email' => 'admin@smartkos.test']);
        $unknown = $this->post('/lupa-password', ['email' => 'tidak-ada@smartkos.test']);
        $this->post('/lupa-password', ['email' => $inactive->email]);

        $this->assertNotNull($known->getSession()->get('status'));
        $this->assertSame($known->getSession()->get('status'), $unknown->getSession()->get('status'));
        Notification::assertSentTo(User::where('email', 'admin@smartkos.test')->first(), ResetPassword::class);
        Notification::assertNotSentTo($inactive, ResetPassword::class);
        Notification::assertCount(1);
    }

    public function test_reset_link_sets_a_new_password_once(): void
    {
        $admin = User::where('role', 'admin')->first();
        $token = Password::createToken($admin);
        $form = ['token' => $token, 'email' => $admin->email, 'password' => 'sandi-baru-123', 'password_confirmation' => 'sandi-baru-123'];

        $this->get("/reset-password/{$token}?email=".urlencode($admin->email))->assertOk();
        $this->post('/reset-password', [...$form, 'token' => 'salah'])->assertSessionHasErrors('email');

        $this->post('/reset-password', $form)->assertRedirect('/login');
        $this->assertTrue(Hash::check('sandi-baru-123', $admin->fresh()->password));
        $this->assertFalse($admin->fresh()->must_change_password);

        $this->post('/reset-password', $form)->assertSessionHasErrors('email'); // token sekali pakai
    }
}
