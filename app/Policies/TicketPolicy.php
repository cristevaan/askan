<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function view(User $user, Ticket $ticket): bool
    {
        if ($user->isAdmin()) {
            return true;
        }

        return $user->isCustomer()
            && $ticket->user_id === $user->id
            && ! $ticket->trashed();
    }

    public function reply(User $user, Ticket $ticket): bool
    {
        return $user->isCustomer()
            && $ticket->user_id === $user->id
            && ! $ticket->trashed();
    }

    public function close(User $user, Ticket $ticket): bool
    {
        return $user->isCustomer()
            && $ticket->user_id === $user->id
            && ! $ticket->trashed();
    }
}
