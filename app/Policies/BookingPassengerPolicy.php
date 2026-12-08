<?php

namespace App\Policies;

use App\Models\BookingPassenger;
use App\Models\User;

class BookingPassengerPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, BookingPassenger $bookingPassenger): bool
    {
        return $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, BookingPassenger $bookingPassenger): bool
    {
        return $user->can('manage flights');
    }

    public function delete(User $user, BookingPassenger $bookingPassenger): bool
    {
        return $user->can('manage flights');
    }
}
