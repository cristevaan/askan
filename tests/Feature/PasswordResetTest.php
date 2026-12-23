<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_request_password_reset_link(): void
    {
        Notification::fake();

        $user = User::factory()->create(['email' => 'customer@example.com']);

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa Kata Sandi', false);

        $this->post(route('password.email'), ['email' => 'customer@example.com'])
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPasswordNotification::class, fn ($notification) => $notification instanceof ShouldQueue);
    }

    public function test_user_can_reset_password_with_valid_single_use_token(): void
    {
        $user = User::factory()->create([
            'email' => 'customer@example.com',
            'password' => 'password-lama',
        ]);

        $token = Password::broker()->createToken($user);

        $this->get(route('password.reset', ['token' => $token, 'email' => $user->email]))
            ->assertOk()
            ->assertSee('Atur Ulang Kata Sandi', false);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertRedirect(route('login'))
            ->assertSessionHas('status', 'Kata sandi Anda berhasil diperbarui. Silakan masuk.');

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));

        // Token is single-use and cannot be reused.
        $this->from(route('password.reset', ['token' => $token]))
            ->post(route('password.update'), [
                'token' => $token,
                'email' => $user->email,
                'password' => 'password-ketiga-123',
                'password_confirmation' => 'password-ketiga-123',
            ])->assertSessionHasErrors('email');

        $this->assertTrue(Hash::check('password-baru-123', $user->fresh()->password));
    }

    public function test_expired_password_reset_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'customer@example.com']);
        $token = Password::broker()->createToken($user);

        $this->travel(61)->minutes();

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasErrors('email');

        $this->assertFalse(Hash::check('password-baru-123', $user->fresh()->password));
    }

    public function test_missing_reset_token_returns_indonesian_validation_error(): void
    {
        $this->post(route('password.update'), [
            'token' => '',
            'email' => 'customer@example.com',
            'password' => 'password-baru-123',
            'password_confirmation' => 'password-baru-123',
        ])->assertSessionHasErrors([
            'token' => 'Token atur ulang kata sandi wajib diisi.',
        ]);
    }
}
