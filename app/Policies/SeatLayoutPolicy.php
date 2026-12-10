<?php

namespace App\Policies;

use App\Models\SeatLayout;
use App\Models\User;

class SeatLayoutPolicy
{
    public function viewAny(User $user): bool { return $user->can('manage flights'); }
    public function view(User $user, SeatLayout $layout): bool { return $user->can('manage flights'); }
    public function create(User $user): bool { return $user->can('manage flights'); }
    public function update(User $user, SeatLayout $layout): bool { return $user->can('manage flights'); }
    public function delete(User $user, SeatLayout $layout): bool { return $user->can('manage flights'); }
}
