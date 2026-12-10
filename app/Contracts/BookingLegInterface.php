<?php

namespace App\Contracts;

use App\Models\BookingLeg;
use Illuminate\Database\Eloquent\Collection;

interface BookingLegInterface extends BaseInterface
{
    public function syncPrimaryFlight(int $bookingId, int $flightId): BookingLeg;

    public function replaceForBooking(int $bookingId, array $legs): void;

    public function forBooking(int $bookingId): Collection;
}
