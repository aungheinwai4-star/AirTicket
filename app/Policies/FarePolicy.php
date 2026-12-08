<?php

namespace App\Policies;

use App\Models\Fare;
use App\Models\User;

class FarePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, Fare $fare): bool
    {
        return $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, Fare $fare): bool
    {
        return $user->can('manage flights');
    }

    public function delete(User $user, Fare $fare): bool
    {
        return $user->can('manage flights');
    }
}
