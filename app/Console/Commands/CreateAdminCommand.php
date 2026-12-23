<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

#[Signature('askan:create-admin')]
#[Description('Buat akun Admin tunggal Askan secara interaktif')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        $existingAdmin = User::query()->where('role', UserRole::Admin)->first();

        if ($existingAdmin) {
            $this->error("Akun Admin sudah ada ({$existingAdmin->email}). Askan hanya mengizinkan satu akun Admin.");

            return self::FAILURE;
        }

        $name = (string) $this->ask('Nama Admin');
        $email = strtolower(trim((string) $this->ask('Email Admin')));
        $password = (string) $this->secret('Kata sandi Admin (minimal 8 karakter)');
        $passwordConfirmation = (string) $this->secret('Konfirmasi kata sandi Admin');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama Admin wajib diisi.',
            'email.required' => 'Email Admin wajib diisi.',
            'email.email' => 'Format email Admin tidak valid.',
            'email.unique' => 'Email tersebut sudah digunakan oleh akun lain.',
            'password.required' => 'Kata sandi Admin wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi Admin tidak cocok.',
            'password.min' => 'Kata sandi Admin minimal 8 karakter.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        $admin = new User;
        $admin->forceFill([
            'name' => trim($name),
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Admin,
            'email_verified_at' => now(),
            'is_suspended' => false,
            'suspended_at' => null,
            'active_ticket_quota' => 1,
        ])->save();

        $this->info("Akun Admin berhasil dibuat ({$admin->email}).");

        return self::SUCCESS;
    }
}
