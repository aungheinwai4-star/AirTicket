<?php

namespace App\Repositories;

use App\Contracts\BookingLegFareInterface;
use App\Models\BookingLegFare;
use Illuminate\Database\Eloquent\Collection;

class BookingLegFareRepository extends BaseRepository implements BookingLegFareInterface
{
    public function __construct()
    {
        parent::__construct('BookingLegFare');
    }

    public function forBooking(int $bookingId): Collection
    {
        return $this->query()
            ->whereHas('passenger', fn ($passenger) => $passenger
                ->where('booking_id', $bookingId))
            ->get([
                'id',
                'booking_leg_id',
                'booking_passenger_id',
                'fare_id',
                'currency_id',
                'base_fare',
                'tax_amount',
                'service_fee',
                'total_fare',
            ]);
    }

    public function findForPassengerAndFlight(
        int $bookingId,
        int $bookingPassengerId,
        int $flightId
    ): ?BookingLegFare {
        /** @var BookingLegFare|null $bookingLegFare */
        $bookingLegFare = $this->query()
            ->where('booking_passenger_id', $bookingPassengerId)
            ->whereHas('passenger', fn ($passenger) => $passenger
                ->where('booking_id', $bookingId))
            ->whereHas('bookingLeg', fn ($leg) => $leg->where('flight_id', $flightId))
            ->first();

        return $bookingLegFare;
    }
}
