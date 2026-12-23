<?php

namespace App\Services;

use App\Enums\InternalPriority;
use App\Enums\ServiceTier;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function activeTicketCount(User $customer): int
    {
        return Ticket::query()
            ->where('user_id', $customer->id)
            ->activeForQuota()
            ->count();
    }

    public function createTicket(User $customer, int $categoryId, string $subject, string $openingBody): Ticket
    {
        if (! $customer->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => 'Email Anda belum diverifikasi. Silakan verifikasi email terlebih dahulu sebelum membuat Ticket.',
            ]);
        }

        return DB::transaction(function () use ($customer, $categoryId, $subject, $openingBody): Ticket {
            // Serialize concurrent creation checks per Customer on PostgreSQL/MySQL (no-op on SQLite).
            $lockedCustomer = User::query()->whereKey($customer->id)->lockForUpdate()->firstOrFail();

            $activeCount = $this->activeTicketCount($lockedCustomer);
            if ($activeCount >= $lockedCustomer->active_ticket_quota) {
                throw ValidationException::withMessages([
                    'quota' => "Kuota Ticket aktif Anda sudah penuh ({$activeCount} / {$lockedCustomer->active_ticket_quota}). Selesaikan atau tutup Ticket aktif terlebih dahulu sebelum membuat Ticket baru.",
                ]);
            }

            $category = Category::query()->active()->find($categoryId);
            if (! $category) {
                throw ValidationException::withMessages([
                    'category_id' => 'Kategori yang dipilih tidak tersedia atau sudah dinonaktifkan.',
                ]);
            }

            $now = now();

            $ticket = new Ticket;
            $ticket->forceFill([
                'user_id' => $lockedCustomer->id,
                'category_id' => $category->id,
                'subject' => trim($subject),
                'status' => TicketStatus::Open,
                'internal_priority' => InternalPriority::Normal,
                'service_tier' => ServiceTier::Standard,
                'admin_last_read_at' => null,
                'customer_last_read_at' => $now,
                'last_message_at' => $now,
                'last_message_by_role' => UserRole::Customer,
            ]);
            $ticket->save();

            $ticket->forceFill([
                'ticket_code' => Ticket::formatCode($ticket->id),
            ])->save();

            $ticket->messages()->create([
                'user_id' => $lockedCustomer->id,
                'sender_role' => UserRole::Customer,
                'body' => $openingBody,
            ]);

            return $ticket->load(['category', 'messages']);
        });
    }
}
