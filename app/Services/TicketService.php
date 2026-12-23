<?php

namespace App\Services;

use App\Enums\ClosedByType;
use App\Enums\InternalPriority;
use App\Enums\ServiceTier;
use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Ticket;
use App\Models\TicketMessage;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(
        private readonly AttachmentService $attachmentService,
    ) {}

    public function activeTicketCount(User $customer): int
    {
        return Ticket::query()
            ->where('user_id', $customer->id)
            ->activeForQuota()
            ->count();
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    public function createTicket(
        User $customer,
        int $categoryId,
        string $subject,
        string $openingBody,
        array $attachments = [],
    ): Ticket {
        if (! $customer->hasVerifiedEmail()) {
            throw ValidationException::withMessages([
                'email' => 'Email Anda belum diverifikasi. Silakan verifikasi email terlebih dahulu sebelum membuat Ticket.',
            ]);
        }

        if ($attachments !== []) {
            $this->attachmentService->validateFiles($attachments);
        }

        return DB::transaction(function () use ($customer, $categoryId, $subject, $openingBody, $attachments): Ticket {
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

            $openingMessage = $ticket->messages()->create([
                'user_id' => $lockedCustomer->id,
                'sender_role' => UserRole::Customer,
                'body' => $openingBody,
            ]);

            if ($attachments !== []) {
                $this->attachmentService->storeForMessage($openingMessage, $attachments);
            }

            return $ticket->load(['category', 'messages.attachments']);
        });
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    public function postCustomerReply(
        Ticket $ticket,
        User $customer,
        string $body,
        array $attachments = [],
    ): TicketMessage {
        Gate::forUser($customer)->authorize('reply', $ticket);

        $trimmedBody = trim($body);
        if ($trimmedBody === '') {
            throw ValidationException::withMessages([
                'body' => 'Isi balasan Message wajib diisi.',
            ]);
        }

        if ($attachments !== []) {
            $this->attachmentService->validateFiles($attachments);
        }

        return DB::transaction(function () use ($ticket, $customer, $trimmedBody, $attachments): TicketMessage {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status === TicketStatus::Closed) {
                throw ValidationException::withMessages([
                    'status' => 'Ticket ini sudah berstatus Closed dan bersifat read-only. Silakan buat Ticket baru jika Anda masih memerlukan bantuan.',
                ]);
            }

            $now = now();

            $updates = [
                'last_message_at' => $now,
                'last_message_by_role' => UserRole::Customer,
                'customer_last_read_at' => $now,
            ];

            if ($lockedTicket->status === TicketStatus::WaitingForCustomer) {
                $updates['status'] = TicketStatus::InProgress;
            } elseif ($lockedTicket->status === TicketStatus::Resolved) {
                $updates['status'] = TicketStatus::Open;
                $updates['resolved_at'] = null;
            }

            $message = $lockedTicket->messages()->create([
                'user_id' => $customer->id,
                'sender_role' => UserRole::Customer,
                'body' => $trimmedBody,
            ]);

            if ($attachments !== []) {
                $this->attachmentService->storeForMessage($message, $attachments);
            }

            $lockedTicket->forceFill($updates)->save();

            return $message;
        });
    }

    public function closeByCustomer(Ticket $ticket, User $customer): Ticket
    {
        Gate::forUser($customer)->authorize('close', $ticket);

        return DB::transaction(function () use ($ticket): Ticket {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status === TicketStatus::Closed) {
                throw ValidationException::withMessages([
                    'status' => 'Ticket ini sudah berstatus Closed dan tidak dapat diubah lagi. Silakan buat Ticket baru jika Anda masih memerlukan bantuan.',
                ]);
            }

            $lockedTicket->forceFill([
                'status' => TicketStatus::Closed,
                'closed_by_type' => ClosedByType::Customer,
                'closed_at' => now(),
            ])->save();

            return $lockedTicket;
        });
    }

    public function autoCloseResolvedTickets(): int
    {
        $now = now();

        return Ticket::query()
            ->where('status', TicketStatus::Resolved)
            ->whereNotNull('resolved_at')
            ->where('resolved_at', '<=', $now->copy()->subHours(168))
            ->update([
                'status' => TicketStatus::Closed->value,
                'closed_by_type' => ClosedByType::System->value,
                'closed_at' => $now,
                'updated_at' => $now,
            ]);
    }

    /**
     * @param  array<int, UploadedFile>  $attachments
     */
    public function postAdminReply(
        Ticket $ticket,
        User $admin,
        string $body,
        ?TicketStatus $targetStatus = null,
        array $attachments = [],
    ): TicketMessage {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya Admin yang dapat mengirim balasan ini.');
        }

        $trimmedBody = trim($body);
        if ($trimmedBody === '') {
            throw ValidationException::withMessages([
                'body' => 'Isi balasan Message wajib diisi.',
            ]);
        }

        if ($attachments !== []) {
            $this->attachmentService->validateFiles($attachments);
        }

        return DB::transaction(function () use ($ticket, $admin, $trimmedBody, $targetStatus, $attachments): TicketMessage {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status === TicketStatus::Closed) {
                throw ValidationException::withMessages([
                    'status' => 'Ticket ini sudah berstatus Closed dan bersifat read-only. Balasan baru tidak dapat ditambahkan.',
                ]);
            }

            $now = now();
            $nextStatus = $targetStatus ?? (
                $lockedTicket->status === TicketStatus::Open
                    ? TicketStatus::InProgress
                    : $lockedTicket->status
            );

            $updates = array_merge(
                $this->statusTransitionAttributes($lockedTicket, $nextStatus, $now),
                [
                    'last_message_at' => $now,
                    'last_message_by_role' => UserRole::Admin,
                    'admin_last_read_at' => $now,
                ],
            );

            $message = $lockedTicket->messages()->create([
                'user_id' => $admin->id,
                'sender_role' => UserRole::Admin,
                'body' => $trimmedBody,
            ]);

            if ($attachments !== []) {
                $this->attachmentService->storeForMessage($message, $attachments);
            }

            $lockedTicket->forceFill($updates)->save();

            return $message;
        });
    }

    /**
     * @param  array{status?: TicketStatus|string|null, internal_priority?: InternalPriority|string|null, category_id?: int|string|null}  $attributes
     */
    public function updateByAdmin(Ticket $ticket, User $admin, array $attributes): Ticket
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya Admin yang dapat memperbarui Ticket ini.');
        }

        return DB::transaction(function () use ($ticket, $attributes): Ticket {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();
            $now = now();
            $updates = [];

            if (array_key_exists('status', $attributes) && $attributes['status'] !== null) {
                if ($lockedTicket->status === TicketStatus::Closed) {
                    throw ValidationException::withMessages([
                        'status' => 'Ticket ini sudah berstatus Closed dan bersifat read-only. Status tidak dapat diubah lagi.',
                    ]);
                }

                $nextStatus = $attributes['status'] instanceof TicketStatus
                    ? $attributes['status']
                    : TicketStatus::from($attributes['status']);

                $updates = array_merge($updates, $this->statusTransitionAttributes($lockedTicket, $nextStatus, $now));
            }

            if (array_key_exists('internal_priority', $attributes) && $attributes['internal_priority'] !== null) {
                $updates['internal_priority'] = $attributes['internal_priority'] instanceof InternalPriority
                    ? $attributes['internal_priority']
                    : InternalPriority::from($attributes['internal_priority']);
            }

            if (array_key_exists('category_id', $attributes) && $attributes['category_id'] !== null) {
                $categoryId = (int) $attributes['category_id'];
                if ($categoryId !== $lockedTicket->category_id) {
                    $category = Category::query()->active()->find($categoryId);
                    if (! $category) {
                        throw ValidationException::withMessages([
                            'category_id' => 'Kategori yang dipilih tidak tersedia atau sudah dinonaktifkan.',
                        ]);
                    }
                    $updates['category_id'] = $category->id;
                }
            }

            if ($updates !== []) {
                $lockedTicket->forceFill($updates)->save();
            }

            return $lockedTicket;
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function statusTransitionAttributes(Ticket $ticket, TicketStatus $nextStatus, CarbonInterface $now): array
    {
        $attributes = ['status' => $nextStatus];

        if ($nextStatus === TicketStatus::Resolved) {
            if ($ticket->status !== TicketStatus::Resolved || $ticket->resolved_at === null) {
                $attributes['resolved_at'] = $now;
            }
        } elseif ($nextStatus === TicketStatus::Closed) {
            $attributes['closed_at'] = $now;
            $attributes['closed_by_type'] = ClosedByType::Admin;
        } elseif ($ticket->resolved_at !== null) {
            $attributes['resolved_at'] = null;
        }

        return $attributes;
    }
}
