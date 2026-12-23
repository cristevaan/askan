<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_login_page(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('Masuk ke Askan', false)
            ->assertSee('for="email"', false)
            ->assertSee('for="password"', false);
    }

    public function test_customer_login_redirects_to_customer_portal(): void
    {
        $customer = User::factory()->create([
            'role' => UserRole::Customer,
            'email' => 'customer@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'customer@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('tickets.index'));

        $this->assertAuthenticatedAs($customer);
    }

    public function test_admin_login_redirects_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin@example.com',
            'password' => 'adminrahasia123',
        ]);

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'adminrahasia123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
    }

    public function test_invalid_credentials_return_indonesian_error(): void
    {
        User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'rahasia123',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'customer@example.com',
                'password' => 'salah-password',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_suspended_user_cannot_log_in(): void
    {
        User::factory()->suspended()->create([
            'email' => 'suspended@example.com',
            'password' => 'rahasia123',
        ]);

        $this->from('/login')
            ->post('/login', [
                'email' => 'suspended@example.com',
                'password' => 'rahasia123',
            ])
            ->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'Akun Anda sedang ditangguhkan. Silakan hubungi Admin untuk informasi lebih lanjut.',
            ]);

        $this->assertGuest();
    }

    public function test_active_session_of_suspended_user_is_invalidated(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer);
        $customer->is_suspended = true;
        $customer->suspended_at = now();
        $customer->save();

        $this->get(route('tickets.index'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_customer_cannot_access_admin_routes(): void
    {
        $customer = User::factory()->create(['role' => UserRole::Customer]);

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_unverified_customer_can_log_in_and_sees_verification_prompt(): void
    {
        $customer = User::factory()->unverified()->create([
            'email' => 'unverified@example.com',
            'password' => 'rahasia123',
        ]);

        $this->post('/login', [
            'email' => 'unverified@example.com',
            'password' => 'rahasia123',
        ])->assertRedirect(route('tickets.index'));

        $this->assertAuthenticatedAs($customer);

        $this->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Verifikasi email diperlukan', false);
    }

    public function test_authenticated_user_can_logout(): void
    {
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }
}
