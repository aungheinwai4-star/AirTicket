<?php

namespace App\Policies;

use App\Models\Ticket;
use App\Models\User;

class TicketPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, Ticket $ticket): bool
    {
        return $ticket->exists && $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $ticket->exists && $user->can('manage flights');
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $ticket->exists && $user->can('manage flights');
    }
}
