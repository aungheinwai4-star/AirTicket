<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function view(User $user, Payment $payment): bool
    {
        return $payment->exists && $user->can('manage flights');
    }

    public function create(User $user): bool
    {
        return $user->can('manage flights');
    }

    public function update(User $user, Payment $payment): bool
    {
        return $payment->exists && $user->can('manage flights');
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $payment->exists && $user->can('manage flights');
    }
}
