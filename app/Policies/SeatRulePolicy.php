<?php

namespace App\Policies;

use App\Models\SeatRule;
use App\Models\User;

class SeatRulePolicy
{
    public function viewAny(User $user): bool { return $user->can('manage flights'); }
    public function create(User $user): bool { return $user->can('manage flights'); }
    public function update(User $user, SeatRule $rule): bool { return $user->can('manage flights'); }
    public function delete(User $user, SeatRule $rule): bool { return $user->can('manage flights'); }
}
