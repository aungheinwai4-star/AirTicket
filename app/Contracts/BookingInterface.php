<?php

namespace App\Contracts;

use App\Models\Booking;

interface BookingInterface extends BaseInterface
{
    public function findForCustomer(int $bookingId, int $userId, bool $lockForUpdate = false): ?Booking;

    public function findForAdmin(string $reference): Booking;
}
