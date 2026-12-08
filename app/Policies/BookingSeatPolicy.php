<?php

namespace App\Policies;

use App\Models\BookingSeat;
use App\Models\User;

class BookingSeatPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, BookingSeat $bookingSeat): bool
    {
        return $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, BookingSeat $bookingSeat): bool
    {
        return $user->can('manage flights');
    }

    public function delete(User $user, BookingSeat $bookingSeat): bool
    {
        return $user->can('manage flights');
    }
}
