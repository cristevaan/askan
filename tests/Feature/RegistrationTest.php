<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_registration_page(): void
    {
        $this->get('/register')
            ->assertOk()
            ->assertSee('Daftar Akun Customer', false)
            ->assertSee('for="name"', false)
            ->assertSee('for="email"', false)
            ->assertSee('for="password"', false)
            ->assertSee('for="password_confirmation"', false);
    }

    public function test_customer_can_self_register_and_customer_role_is_always_enforced(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'role' => 'admin',
            'is_suspended' => true,
            'active_ticket_quota' => 99,
        ]);

        $response->assertRedirect(route('tickets.index'));

        $user = User::query()->where('email', 'budi@example.com')->firstOrFail();

        $this->assertSame('Budi Santoso', $user->name);
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertFalse($user->is_suspended);
        $this->assertSame(1, $user->active_ticket_quota);
        $this->assertNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);

        Notification::assertSentTo($user, VerifyEmailNotification::class);

        $this->get(route('tickets.index'))
            ->assertOk()
            ->assertSee('Verifikasi email diperlukan', false);
    }

    public function test_registration_validates_unique_email_and_password_confirmation_in_indonesian(): void
    {
        User::factory()->create(['email' => 'sudah@example.com']);

        $response = $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'sudah@example.com',
            'password' => 'pendek',
            'password_confirmation' => 'beda1234',
        ]);

        $response->assertRedirect('/register')
            ->assertSessionHasErrors([
                'name' => 'Nama lengkap wajib diisi.',
                'email' => 'Alamat email sudah terdaftar.',
                'password',
            ]);
    }

    public function test_no_public_admin_registration_route_exists(): void
    {
        $this->get('/admin/register')->assertNotFound();
        $this->post('/admin/register', [
            'name' => 'Hacker',
            'email' => 'hacker@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertNotFound();
    }
}
