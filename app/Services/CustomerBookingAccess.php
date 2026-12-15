<?php

namespace App\Services;

use App\Contracts\BookingInterface;
use App\Models\Booking;
use App\Models\User;

class CustomerBookingAccess
{
    public function __construct(private BookingInterface $bookings) {}

    public function find(?User $user, int $bookingId, ?string $guestToken = null, bool $lockForUpdate = false): ?Booking
    {
        if ($user) {
            return $this->bookings->findForCustomer($bookingId, (int) $user->getKey(), $lockForUpdate);
        }

        return $guestToken
            ? $this->bookings->findForGuest($bookingId, $guestToken, $lockForUpdate)
            : null;
    }

    public function canAccess(?User $user, int $bookingId, ?string $guestToken = null): bool
    {
        return $this->find($user, $bookingId, $guestToken) !== null;
    }
}
