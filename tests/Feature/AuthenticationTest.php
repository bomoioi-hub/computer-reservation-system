<?php

namespace Tests\Feature;

use App\Domain\Support\SettingsService;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_renders_with_dynamic_app_name(): void
    {
        app(SettingsService::class)->set(['app_name' => 'Nusantara Booking']);
        $this->get('/login')->assertOk()->assertSee('Nusantara Booking');
    }

    public function test_user_can_login_and_logout(): void
    {
        $user = $this->user(Role::MANAGER);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login', 'user_id' => $user->id]);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_and_audited(): void
    {
        $user = $this->user(Role::MANAGER);
        $this->post('/login', ['email' => $user->email, 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['action' => 'auth.login_failed']);
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = $this->user(Role::MANAGER, ['is_active' => false]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_deactivated_user_session_is_terminated(): void
    {
        $user = $this->user(Role::MANAGER);
        $this->actingAs($user)->get('/dashboard')->assertOk();
        $user->update(['is_active' => false]);
        $this->actingAs($user->fresh())->get('/dashboard')->assertRedirect('/login');
    }

    public function test_login_is_rate_limited(): void
    {
        $user = $this->user(Role::MANAGER);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'salah']);
        }
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertStatus(429);
    }

    public function test_registration_always_creates_customer_role(): void
    {
        $this->post('/register', [
            'name' => 'Pelanggan Baru', 'email' => 'baru@test.local', 'password' => 'Rahasia123', 'password_confirmation' => 'Rahasia123',
            'roles' => [1], // percobaan eskalasi — harus diabaikan
        ])->assertRedirect('/dashboard');
        $user = User::query()->where('email', 'baru@test.local')->firstOrFail();
        $this->assertSame(['customer'], $user->roles->pluck('slug')->all());
        $this->assertNotNull($user->customer);
    }

    public function test_registration_can_be_disabled(): void
    {
        app(SettingsService::class)->set(['registration_enabled' => '0']);
        $this->get('/register')->assertNotFound();
    }

    public function test_passwords_are_hashed(): void
    {
        $user = $this->user(Role::MANAGER);
        $this->assertNotSame('password', $user->getRawOriginal('password'));
        $this->assertStringStartsWith('$2y$', $user->getRawOriginal('password'));
    }
}
