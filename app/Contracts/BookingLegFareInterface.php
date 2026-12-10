<?php

namespace App\Contracts;

use App\Models\BookingLegFare;
use Illuminate\Database\Eloquent\Collection;

interface BookingLegFareInterface extends BaseInterface
{
    public function forBooking(int $bookingId): Collection;

    public function findForPassengerAndFlight(
        int $bookingId,
        int $bookingPassengerId,
        int $flightId
    ): ?BookingLegFare;
}
