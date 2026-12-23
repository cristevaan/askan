<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

class CustomerModerationService
{
    public function suspend(User $customer, User $admin): User
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya Admin yang dapat menangguhkan akun Customer.');
        }

        if (! $customer->isCustomer()) {
            throw ValidationException::withMessages([
                'customer' => 'Akun Admin tidak dapat ditangguhkan.',
            ]);
        }

        $suspendedCustomer = DB::transaction(function () use ($customer): User {
            $customer->forceFill([
                'is_suspended' => true,
                'suspended_at' => now(),
            ])->save();

            // Immediately revoke active database-backed sessions without sending email in MVP.
            if (Schema::hasTable('sessions')) {
                DB::table('sessions')
                    ->where('user_id', $customer->id)
                    ->delete();
            }

            return $customer;
        });

        Log::warning('customer.suspended', [
            'customer_id' => $suspendedCustomer->id,
            'customer_email' => $suspendedCustomer->email,
            'admin_id' => $admin->id,
        ]);

        return $suspendedCustomer;
    }

    public function unsuspend(User $customer, User $admin): User
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya Admin yang dapat mencabut penangguhan akun Customer.');
        }

        if (! $customer->isCustomer()) {
            throw ValidationException::withMessages([
                'customer' => 'Hanya akun Customer yang dapat dipulihkan penangguhannya.',
            ]);
        }

        $customer->forceFill([
            'is_suspended' => false,
            'suspended_at' => null,
        ])->save();

        Log::info('customer.unsuspended', [
            'customer_id' => $customer->id,
            'customer_email' => $customer->email,
            'admin_id' => $admin->id,
        ]);

        return $customer;
    }
}
