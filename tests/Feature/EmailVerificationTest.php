<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\VerifyEmailNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unverified_customer_can_view_verification_notice(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('Verifikasi Alamat Email', false)
            ->assertSee('Kirim Ulang Verifikasi', false);
    }

    public function test_unverified_customer_can_resend_verification_email(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->from(route('tickets.index'))
            ->post(route('verification.send'))
            ->assertRedirect(route('tickets.index'))
            ->assertSessionHas('status', 'Tautan verifikasi baru telah dikirim ke alamat email Anda.');

        Notification::assertSentTo($user, VerifyEmailNotification::class, fn ($notification) => $notification instanceof ShouldQueue);
    }

    public function test_customer_can_verify_email_via_signed_link(): void
    {
        $user = User::factory()->unverified()->create();

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->getEmailForVerification())],
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirect(route('tickets.index'))
            ->assertSessionHas('status', 'Alamat email Anda berhasil diverifikasi.');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_fails_with_invalid_hash_or_signature(): void
    {
        $user = User::factory()->unverified()->create();

        $invalidUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1('wrong@example.com')],
        );

        $this->actingAs($user)->get($invalidUrl)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
