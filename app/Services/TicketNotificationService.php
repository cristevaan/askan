<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Mail\AdminCustomerRepliedMail;
use App\Mail\AdminTicketCreatedMail;
use App\Mail\CustomerAdminRepliedMail;
use App\Mail\CustomerTicketStatusChangedMail;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Mail;

class TicketNotificationService
{
    public const REPLY_COOLDOWN_MINUTES = 5;

    public function canNotifyAdminReply(Ticket $ticket, CarbonInterface $now): bool
    {
        return $this->isReplyCooldownElapsed($ticket->admin_reply_notified_at, $now);
    }

    public function canNotifyCustomerReply(Ticket $ticket, CarbonInterface $now): bool
    {
        return $this->isReplyCooldownElapsed($ticket->customer_reply_notified_at, $now);
    }

    private function isReplyCooldownElapsed(?CarbonInterface $notifiedAt, CarbonInterface $now): bool
    {
        return $notifiedAt === null
            || $notifiedAt->lte($now->copy()->subMinutes(self::REPLY_COOLDOWN_MINUTES));
    }

    public function notifyAdminTicketCreated(Ticket $ticket): void
    {
        $recipients = $this->adminEmails();
        if ($recipients === []) {
            return;
        }

        $ticket->loadMissing(['category', 'user']);
        $mail = new AdminTicketCreatedMail(
            ticketCode: $ticket->ticket_code,
            categoryName: $ticket->category->name,
            ticketSubject: $ticket->subject,
            customerName: $ticket->user->name,
            ticketUrl: route('admin.tickets.show', $ticket),
        );

        foreach ($recipients as $email) {
            Mail::to($email)->queue(clone $mail);
        }
    }

    public function notifyAdminCustomerReplied(Ticket $ticket): void
    {
        $recipients = $this->adminEmails();
        if ($recipients === []) {
            return;
        }

        $ticket->loadMissing('user');
        $mail = new AdminCustomerRepliedMail(
            ticketCode: $ticket->ticket_code,
            ticketSubject: $ticket->subject,
            customerName: $ticket->user->name,
            ticketUrl: route('admin.tickets.show', $ticket),
        );

        foreach ($recipients as $email) {
            Mail::to($email)->queue(clone $mail);
        }
    }

    public function notifyCustomerAdminReplied(Ticket $ticket): void
    {
        $ticket->loadMissing('user');
        if (! $ticket->user?->email) {
            return;
        }

        Mail::to($ticket->user->email)->queue(new CustomerAdminRepliedMail(
            ticketCode: $ticket->ticket_code,
            ticketSubject: $ticket->subject,
            ticketUrl: route('tickets.show', $ticket),
        ));
    }

    public function notifyCustomerStatusChanged(Ticket $ticket): void
    {
        $ticket->loadMissing('user');
        if (! $ticket->user?->email) {
            return;
        }

        Mail::to($ticket->user->email)->queue(new CustomerTicketStatusChangedMail(
            ticketCode: $ticket->ticket_code,
            ticketSubject: $ticket->subject,
            status: $ticket->status,
            closedByType: $ticket->closed_by_type,
            ticketUrl: route('tickets.show', $ticket),
        ));
    }

    /**
     * @return list<string>
     */
    private function adminEmails(): array
    {
        $emails = User::query()
            ->where('role', UserRole::Admin)
            ->pluck('email')
            ->filter()
            ->values()
            ->all();

        if ($emails !== []) {
            return $emails;
        }

        $fallback = trim((string) config('askan.admin.email'));

        return $fallback !== '' ? [$fallback] : [];
    }
}
