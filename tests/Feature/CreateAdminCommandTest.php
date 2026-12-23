<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_skips_when_env_credentials_are_missing(): void
    {
        config()->set('askan.admin', [
            'name' => 'Admin Askan',
            'email' => '',
            'password' => '',
        ]);

        $this->seed(AdminSeeder::class);

        $this->assertSame(0, User::query()->where('role', UserRole::Admin)->count());
    }

    public function test_admin_seeder_creates_sole_admin_from_config(): void
    {
        config()->set('askan.admin', [
            'name' => 'Crist Evan',
            'email' => 'owner@askan.test',
            'password' => 'super-rahasia-123',
        ]);

        $this->seed(AdminSeeder::class);

        $admin = User::query()->where('email', 'owner@askan.test')->firstOrFail();

        $this->assertSame('Crist Evan', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertFalse($admin->is_suspended);
        $this->assertTrue(Hash::check('super-rahasia-123', $admin->password));
    }

    public function test_admin_seeder_does_not_create_a_second_admin_with_different_email(): void
    {
        User::factory()->admin()->create(['email' => 'existing@askan.test']);

        config()->set('askan.admin', [
            'name' => 'Second Admin',
            'email' => 'second@askan.test',
            'password' => 'super-rahasia-123',
        ]);

        $this->seed(AdminSeeder::class);

        $this->assertSame(1, User::query()->where('role', UserRole::Admin)->count());
        $this->assertDatabaseMissing('users', ['email' => 'second@askan.test']);
    }

    public function test_create_admin_command_creates_sole_admin_interactively(): void
    {
        $this->artisan('askan:create-admin')
            ->expectsQuestion('Nama Admin', 'Owner Askan')
            ->expectsQuestion('Email Admin', 'owner@askan.test')
            ->expectsQuestion('Kata sandi Admin (minimal 8 karakter)', 'aman-sekali-123')
            ->expectsQuestion('Konfirmasi kata sandi Admin', 'aman-sekali-123')
            ->expectsOutputToContain('Akun Admin berhasil dibuat')
            ->assertSuccessful();

        $admin = User::query()->where('email', 'owner@askan.test')->firstOrFail();
        $this->assertSame('Owner Askan', $admin->name);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertNotNull($admin->email_verified_at);
        $this->assertTrue(Hash::check('aman-sekali-123', $admin->password));
    }

    public function test_create_admin_command_refuses_when_admin_already_exists(): void
    {
        User::factory()->admin()->create(['email' => 'existing@askan.test']);

        $this->artisan('askan:create-admin')
            ->expectsOutputToContain('Akun Admin sudah ada')
            ->assertFailed();

        $this->assertSame(1, User::query()->where('role', UserRole::Admin)->count());
    }
}
