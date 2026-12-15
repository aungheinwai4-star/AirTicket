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
        return $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return false;
    }

    public function update(User $user, Ticket $ticket): bool
    {
        return $user->can('manage flights');
    }

    public function delete(User $user, Ticket $ticket): bool
    {
        return $user->can('manage flights');
    }
}
