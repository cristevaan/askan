<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_rate_limit_returns_429_in_bahasa_indonesia_for_web_and_json(): void
    {
        $payload = [
            'email' => 'customer@example.test',
            'password' => 'wrong-password',
        ];

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), $payload)->assertRedirect();
        }

        $this->post(route('login'), $payload)
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan masuk', false);

        // Case-insensitive email shares the same bucket
        $this->postJson(route('login'), [
            'email' => 'CUSTOMER@EXAMPLE.TEST',
            'password' => 'wrong-password',
        ])
            ->assertStatus(429)
            ->assertJsonFragment([
                'message' => 'Terlalu banyak percobaan masuk. Silakan coba lagi dalam 1 menit.',
            ]);
    }

    public function test_register_rate_limit_returns_429_in_bahasa_indonesia(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('register'), [
                'name' => 'Test User',
                'email' => 'invalid-email',
                'password' => 'short',
                'password_confirmation' => 'short',
            ])->assertRedirect();
        }

        $this->post(route('register'), [
            'name' => 'Test User',
            'email' => 'invalid-email',
            'password' => 'short',
            'password_confirmation' => 'short',
        ])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak percobaan pendaftaran', false);
    }

    public function test_password_reset_rate_limit_applies_to_forgot_and_reset_routes(): void
    {
        Notification::fake();

        $email = 'reset@example.test';
        $user = User::factory()->create(['email' => $email]);
        $token = Password::createToken($user);

        for ($i = 0; $i < 3; $i++) {
            $this->post(route('password.email'), ['email' => $email])->assertRedirect();
        }

        for ($i = 0; $i < 2; $i++) {
            $this->post(route('password.update'), [
                'token' => $token,
                'email' => $email,
                'password' => 'new-password-123',
                'password_confirmation' => 'mismatch',
            ])->assertRedirect();
        }

        $this->post(route('password.email'), ['email' => $email])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan atur ulang kata sandi', false);

        $this->postJson(route('password.update'), [
            'token' => $token,
            'email' => $email,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])
            ->assertStatus(429)
            ->assertJsonFragment([
                'message' => 'Terlalu banyak permintaan atur ulang kata sandi. Silakan coba lagi dalam 1 menit.',
            ]);
    }

    public function test_verification_resend_rate_limit_returns_429_in_bahasa_indonesia(): void
    {
        Notification::fake();

        $customer = User::factory()->unverified()->create(['role' => UserRole::Customer]);

        for ($i = 0; $i < 3; $i++) {
            $this->actingAs($customer)
                ->post(route('verification.send'))
                ->assertRedirect();
        }

        $this->actingAs($customer)
            ->post(route('verification.send'))
            ->assertStatus(429)
            ->assertSee('Terlalu banyak permintaan kirim ulang email verifikasi', false);
    }

    public function test_ticket_create_rate_limit_returns_429_in_bahasa_indonesia(): void
    {
        Mail::fake();
        Queue::fake();

        $customer = User::factory()->create(['role' => UserRole::Customer]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($customer)
                ->post(route('tickets.store'), [])
                ->assertRedirect();
        }

        $this->actingAs($customer)
            ->post(route('tickets.store'), [])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak pembuatan Ticket', false);
    }

    public function test_message_create_rate_limit_applies_to_customer_and_admin_message_routes(): void
    {
        Mail::fake();
        Queue::fake();

        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $category = Category::factory()->create();

        $ticket = Ticket::factory()->create([
            'user_id' => $customer->id,
            'category_id' => $category->id,
        ]);

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($customer)
                ->post(route('tickets.messages.store', $ticket), ['body' => ''])
                ->assertRedirect();
        }

        $this->actingAs($customer)
            ->post(route('tickets.messages.store', $ticket), ['body' => 'Halo'])
            ->assertStatus(429)
            ->assertSee('Terlalu banyak pengiriman balasan Message', false);

        for ($i = 0; $i < 20; $i++) {
            $this->actingAs($admin)
                ->post(route('admin.tickets.messages.store', $ticket), ['body' => ''])
                ->assertRedirect();
        }

        $this->actingAs($admin)
            ->postJson(route('admin.tickets.messages.store', $ticket), ['body' => 'Balasan Admin'])
            ->assertStatus(429)
            ->assertJsonFragment([
                'message' => 'Terlalu banyak pengiriman balasan Message dalam waktu singkat. Silakan coba lagi dalam 1 menit.',
            ]);
    }
}
