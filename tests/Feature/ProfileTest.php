<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_and_admin_can_view_profile_with_immutable_email_and_no_delete_action(): void
    {
        foreach ([User::factory()->create(), User::factory()->admin()->create()] as $user) {
            $this->actingAs($user)
                ->get(route('profile.edit'))
                ->assertOk()
                ->assertSee('Profil Akun', false)
                ->assertSee($user->email, false)
                ->assertSee('tidak dapat diubah', false)
                ->assertDontSee('Hapus Akun', false);

            $this->delete('/profile')->assertMethodNotAllowed();
        }
    }

    public function test_user_can_update_display_name_but_cannot_change_email_or_role(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'email' => 'tetap@example.com',
            'role' => UserRole::Customer,
        ]);

        $this->actingAs($user)
            ->patch(route('profile.update'), [
                'name' => 'Nama Baru',
                'email' => 'berubah@example.com',
                'role' => 'admin',
                'active_ticket_quota' => 99,
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Nama tampilan berhasil diperbarui.');

        $fresh = $user->fresh();
        $this->assertSame('Nama Baru', $fresh->name);
        $this->assertSame('tetap@example.com', $fresh->email);
        $this->assertSame(UserRole::Customer, $fresh->role);
        $this->assertSame(1, $fresh->active_ticket_quota);
    }

    public function test_user_can_update_password_when_current_password_matches(): void
    {
        $user = User::factory()->create(['password' => 'sandi-lama-123']);

        $this->actingAs($user)
            ->put(route('profile.password.update'), [
                'current_password' => 'sandi-lama-123',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHas('status', 'Kata sandi berhasil diperbarui.');

        $this->assertTrue(Hash::check('sandi-baru-123', $user->fresh()->password));
    }

    public function test_password_update_rejects_wrong_current_password(): void
    {
        $user = User::factory()->create(['password' => 'sandi-lama-123']);

        $this->actingAs($user)
            ->from(route('profile.edit'))
            ->put(route('profile.password.update'), [
                'current_password' => 'salah-sekali',
                'password' => 'sandi-baru-123',
                'password_confirmation' => 'sandi-baru-123',
            ])
            ->assertRedirect(route('profile.edit'))
            ->assertSessionHasErrors([
                'current_password' => 'Kata sandi saat ini tidak sesuai.',
            ]);

        $this->assertTrue(Hash::check('sandi-lama-123', $user->fresh()->password));
    }
}
