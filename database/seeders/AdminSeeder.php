<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Provision the sole Admin account from environment configuration.
     */
    public function run(): void
    {
        $name = trim((string) config('askan.admin.name', 'Admin Askan'));
        $email = strtolower(trim((string) config('askan.admin.email', '')));
        $password = (string) config('askan.admin.password', '');

        if ($email === '' || $password === '') {
            $this->command?->info('AdminSeeder dilewati: ADMIN_EMAIL atau ADMIN_PASSWORD belum diatur.');

            return;
        }

        $existingAdmin = User::query()->where('role', UserRole::Admin)->first();

        if ($existingAdmin && $existingAdmin->email !== $email) {
            $this->command?->warn("AdminSeeder dilewati: akun Admin tunggal sudah ada ({$existingAdmin->email}).");

            return;
        }

        $admin = $existingAdmin ?? User::query()->firstOrNew(['email' => $email]);
        $admin->forceFill([
            'name' => $name !== '' ? $name : 'Admin Askan',
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'email_verified_at' => $admin->email_verified_at ?? now(),
            'is_suspended' => false,
            'suspended_at' => null,
        ])->save();

        $this->command?->info("Akun Admin tunggal siap digunakan ({$admin->email}).");
    }
}
