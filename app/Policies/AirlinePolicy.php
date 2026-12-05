<?php

namespace App\Policies;

use App\Models\Airline;
use App\Models\User;

class AirlinePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, Airline $airline): bool
    {
        return $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, Airline $airline): bool
    {
        return $user->can('manage flights');
    }

    public function delete(User $user, Airline $airline): bool
    {
        return $user->can('manage flights');
    }
}
