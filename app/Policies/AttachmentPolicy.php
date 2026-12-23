<?php

namespace App\Policies;

use App\Models\TicketAttachment;
use App\Models\User;

class AttachmentPolicy
{
    public function view(User $user, TicketAttachment $attachment): bool
    {
        $ticket = $attachment->ticketMessage?->ticket()->withTrashed()->first();

        if (! $ticket) {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        return $user->isCustomer()
            && $ticket->user_id === $user->id
            && ! $ticket->trashed();
    }
}
