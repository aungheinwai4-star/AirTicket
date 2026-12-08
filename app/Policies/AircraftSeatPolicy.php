<?php

namespace App\Policies;

use App\Models\AircraftSeat;
use App\Models\User;

class AircraftSeatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, AircraftSeat $aircraftSeat): bool
    {
        return $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, AircraftSeat $aircraftSeat): bool
    {
        return $user->can('manage flights');
    }

    public function delete(User $user, AircraftSeat $aircraftSeat): bool
    {
        return $user->can('manage flights');
    }
}
