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
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(
        private readonly AttachmentService $attachmentService,
        private readonly TicketNotificationService $notifications,
    ) {}

    public function defaultAdminReplyStatus(Ticket $ticket): TicketStatus
    {
        return $ticket->status === TicketStatus::Open
            ? TicketStatus::InProgress
            : $ticket->status;
    }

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

        $ticket = DB::transaction(function () use ($customer, $categoryId, $subject, $openingBody, $attachments): Ticket {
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
                $this->attachmentService->storeForMessage($openingMessage, $attachments, alreadyValidated: true);
            }

            return $ticket->load(['category', 'user', 'messages.attachments']);
        });

        $this->notifications->notifyAdminTicketCreated($ticket);

        return $ticket;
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

        $shouldNotifyAdmin = false;
        $updatedTicket = null;
        $statusTransition = null;

        $message = DB::transaction(function () use ($ticket, $customer, $trimmedBody, $attachments, &$shouldNotifyAdmin, &$updatedTicket, &$statusTransition): TicketMessage {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status === TicketStatus::Closed) {
                throw ValidationException::withMessages([
                    'status' => 'Ticket ini sudah berstatus Closed dan bersifat read-only. Silakan buat Ticket baru jika Anda masih memerlukan bantuan.',
                ]);
            }

            $now = now();
            $previousStatus = $lockedTicket->status;

            $updates = [
                'last_message_at' => $now,
                'last_message_by_role' => UserRole::Customer,
                'customer_last_read_at' => $now,
            ];

            if ($this->notifications->canNotifyAdminReply($lockedTicket, $now)) {
                $updates['admin_reply_notified_at'] = $now;
                $shouldNotifyAdmin = true;
            }

            if ($lockedTicket->status === TicketStatus::WaitingForCustomer) {
                $updates['status'] = TicketStatus::InProgress;
                $statusTransition = [$previousStatus, TicketStatus::InProgress];
            } elseif ($lockedTicket->status === TicketStatus::Resolved) {
                $updates['status'] = TicketStatus::Open;
                $updates['resolved_at'] = null;
                $statusTransition = [$previousStatus, TicketStatus::Open];
            }

            $message = $lockedTicket->messages()->create([
                'user_id' => $customer->id,
                'sender_role' => UserRole::Customer,
                'body' => $trimmedBody,
            ]);

            if ($attachments !== []) {
                $this->attachmentService->storeForMessage($message, $attachments, alreadyValidated: true);
            }

            $lockedTicket->forceFill($updates)->save();
            $updatedTicket = $lockedTicket;

            return $message;
        });

        if ($updatedTicket !== null) {
            if ($statusTransition !== null) {
                $this->logStatusChange(
                    $updatedTicket,
                    $statusTransition[0],
                    $statusTransition[1],
                    UserRole::Customer->value,
                    $customer->id,
                    'customer_reply',
                );
            }

            if ($shouldNotifyAdmin) {
                $this->notifications->notifyAdminCustomerReplied($updatedTicket);
            }
        }

        return $message;
    }

    public function closeByCustomer(Ticket $ticket, User $customer): Ticket
    {
        Gate::forUser($customer)->authorize('close', $ticket);

        $previousStatus = null;

        $closedTicket = DB::transaction(function () use ($ticket, &$previousStatus): Ticket {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status === TicketStatus::Closed) {
                throw ValidationException::withMessages([
                    'status' => 'Ticket ini sudah berstatus Closed dan tidak dapat diubah lagi. Silakan buat Ticket baru jika Anda masih memerlukan bantuan.',
                ]);
            }

            $previousStatus = $lockedTicket->status;

            $lockedTicket->forceFill([
                'status' => TicketStatus::Closed,
                'closed_by_type' => ClosedByType::Customer,
                'closed_at' => now(),
            ])->save();

            return $lockedTicket;
        });

        $this->logStatusChange(
            $closedTicket,
            $previousStatus,
            TicketStatus::Closed,
            UserRole::Customer->value,
            $customer->id,
            'customer_close',
        );

        $this->notifications->notifyCustomerStatusChanged($closedTicket);

        return $closedTicket;
    }

    public function autoCloseResolvedTickets(): int
    {
        $now = now();

        $closedTickets = DB::transaction(function () use ($now) {
            $tickets = Ticket::query()
                ->with('user')
                ->where('status', TicketStatus::Resolved)
                ->whereNotNull('resolved_at')
                ->where('resolved_at', '<=', $now->copy()->subHours(168))
                ->lockForUpdate()
                ->get();

            if ($tickets->isEmpty()) {
                return collect();
            }

            Ticket::query()
                ->whereIn('id', $tickets->pluck('id'))
                ->update([
                    'status' => TicketStatus::Closed->value,
                    'closed_by_type' => ClosedByType::System->value,
                    'closed_at' => $now,
                    'updated_at' => $now,
                ]);

            foreach ($tickets as $ticket) {
                $ticket->forceFill([
                    'status' => TicketStatus::Closed,
                    'closed_by_type' => ClosedByType::System,
                    'closed_at' => $now,
                    'updated_at' => $now,
                ])->syncOriginal();
            }

            return $tickets;
        });

        foreach ($closedTickets as $ticket) {
            $this->logStatusChange(
                $ticket,
                TicketStatus::Resolved,
                TicketStatus::Closed,
                ClosedByType::System->value,
                null,
                'auto_close_7d',
            );

            $this->notifications->notifyCustomerStatusChanged($ticket);
        }

        return $closedTickets->count();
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

        $shouldNotifyCustomerReply = false;
        $shouldNotifyStatusChanged = false;
        $updatedTicket = null;
        $statusTransition = null;

        $message = DB::transaction(function () use ($ticket, $admin, $trimmedBody, $targetStatus, $attachments, &$shouldNotifyCustomerReply, &$shouldNotifyStatusChanged, &$updatedTicket, &$statusTransition): TicketMessage {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status === TicketStatus::Closed) {
                throw ValidationException::withMessages([
                    'status' => 'Ticket ini sudah berstatus Closed dan bersifat read-only. Balasan baru tidak dapat ditambahkan.',
                ]);
            }

            $now = now();
            $previousStatus = $lockedTicket->status;
            $nextStatus = $targetStatus ?? $this->defaultAdminReplyStatus($lockedTicket);

            $updates = array_merge(
                $this->statusTransitionAttributes($lockedTicket, $nextStatus, $now),
                [
                    'last_message_at' => $now,
                    'last_message_by_role' => UserRole::Admin,
                    'admin_last_read_at' => $now,
                ],
            );

            if ($this->notifications->canNotifyCustomerReply($lockedTicket, $now)) {
                $updates['customer_reply_notified_at'] = $now;
                $shouldNotifyCustomerReply = true;
            }

            if ($previousStatus !== $nextStatus) {
                $statusTransition = [$previousStatus, $nextStatus];
            }

            $shouldNotifyStatusChanged = $previousStatus !== $nextStatus
                && in_array($nextStatus, [TicketStatus::Resolved, TicketStatus::Closed], true);

            $message = $lockedTicket->messages()->create([
                'user_id' => $admin->id,
                'sender_role' => UserRole::Admin,
                'body' => $trimmedBody,
            ]);

            if ($attachments !== []) {
                $this->attachmentService->storeForMessage($message, $attachments, alreadyValidated: true);
            }

            $lockedTicket->forceFill($updates)->save();
            $updatedTicket = $lockedTicket;

            return $message;
        });

        if ($updatedTicket !== null) {
            if ($statusTransition !== null) {
                $this->logStatusChange(
                    $updatedTicket,
                    $statusTransition[0],
                    $statusTransition[1],
                    UserRole::Admin->value,
                    $admin->id,
                    'admin_reply',
                );
            }

            if ($shouldNotifyCustomerReply) {
                $this->notifications->notifyCustomerAdminReplied($updatedTicket);
            }

            if ($shouldNotifyStatusChanged) {
                $this->notifications->notifyCustomerStatusChanged($updatedTicket);
            }
        }

        return $message;
    }

    /**
     * @param  array{status?: TicketStatus|string|null, internal_priority?: InternalPriority|string|null, category_id?: int|string|null}  $attributes
     */
    public function updateByAdmin(Ticket $ticket, User $admin, array $attributes): Ticket
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya Admin yang dapat memperbarui Ticket ini.');
        }

        $shouldNotifyStatusChanged = false;
        $statusTransition = null;

        $updatedTicket = DB::transaction(function () use ($ticket, $attributes, &$shouldNotifyStatusChanged, &$statusTransition): Ticket {
            $lockedTicket = Ticket::query()->whereKey($ticket->id)->lockForUpdate()->firstOrFail();

            if ($lockedTicket->status === TicketStatus::Closed) {
                throw ValidationException::withMessages([
                    'status' => 'Ticket ini sudah berstatus Closed dan bersifat read-only. Data triase tidak dapat diubah lagi.',
                ]);
            }

            $now = now();
            $updates = [];

            if (array_key_exists('status', $attributes) && $attributes['status'] !== null) {
                $previousStatus = $lockedTicket->status;
                $nextStatus = $attributes['status'] instanceof TicketStatus
                    ? $attributes['status']
                    : TicketStatus::from($attributes['status']);

                $updates = array_merge($updates, $this->statusTransitionAttributes($lockedTicket, $nextStatus, $now));

                if ($previousStatus !== $nextStatus) {
                    $statusTransition = [$previousStatus, $nextStatus];
                }

                $shouldNotifyStatusChanged = $previousStatus !== $nextStatus
                    && in_array($nextStatus, [TicketStatus::Resolved, TicketStatus::Closed], true);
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

        if ($statusTransition !== null) {
            $this->logStatusChange(
                $updatedTicket,
                $statusTransition[0],
                $statusTransition[1],
                UserRole::Admin->value,
                $admin->id,
                'admin_manual',
            );
        }

        if ($shouldNotifyStatusChanged) {
            $this->notifications->notifyCustomerStatusChanged($updatedTicket);
        }

        return $updatedTicket;
    }

    public function markAsRead(Ticket $ticket, User $viewer): void
    {
        $now = now();
        $updates = $viewer->isAdmin()
            ? ['admin_last_read_at' => $now, 'admin_reply_notified_at' => null]
            : ['customer_last_read_at' => $now, 'customer_reply_notified_at' => null];

        DB::table('tickets')->where('id', $ticket->id)->update($updates);
        $ticket->forceFill($updates)->syncOriginalAttributes(array_keys($updates));
    }

    public function archiveAsSpam(Ticket $ticket, User $admin): void
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya Admin yang dapat mengarsipkan Ticket sebagai spam.');
        }

        if (! $ticket->trashed()) {
            $ticket->delete();

            Log::warning('ticket.spam.archived', [
                'ticket_id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'admin_id' => $admin->id,
            ]);
        }
    }

    public function restoreFromSpam(Ticket $ticket, User $admin): Ticket
    {
        if (! $admin->isAdmin()) {
            throw new AuthorizationException('Hanya Admin yang dapat memulihkan Ticket dari spam.');
        }

        if ($ticket->trashed()) {
            $ticket->restore();

            Log::info('ticket.spam.restored', [
                'ticket_id' => $ticket->id,
                'ticket_code' => $ticket->ticket_code,
                'admin_id' => $admin->id,
            ]);
        }

        return $ticket;
    }

    private function logStatusChange(
        Ticket $ticket,
        TicketStatus $fromStatus,
        TicketStatus $toStatus,
        string $actorType,
        ?int $actorId,
        string $trigger,
    ): void {
        Log::info('ticket.status.changed', [
            'ticket_id' => $ticket->id,
            'ticket_code' => $ticket->ticket_code,
            'from_status' => $fromStatus->value,
            'to_status' => $toStatus->value,
            'actor_type' => $actorType,
            'actor_id' => $actorId,
            'trigger' => $trigger,
        ]);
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
