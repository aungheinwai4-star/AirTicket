<?php

namespace App\Policies;

use App\Models\FlightSeat;
use App\Models\User;

class FlightSeatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, FlightSeat $flightSeat): bool
    {
        return $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, FlightSeat $flightSeat): bool
    {
        return $user->can('manage flights');
    }

    public function delete(User $user, FlightSeat $flightSeat): bool
    {
        return $user->can('manage flights');
    }
}
