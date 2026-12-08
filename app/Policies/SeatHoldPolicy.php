<?php

namespace App\Policies;

use App\Models\SeatHold;
use App\Models\User;

class SeatHoldPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, SeatHold $seatHold): bool
    {
        return $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, SeatHold $seatHold): bool
    {
        return $user->can('manage flights');
    }

    public function delete(User $user, SeatHold $seatHold): bool
    {
        return $user->can('manage flights');
    }
}
