<?php

namespace App\Services;

use App\Contracts\BookingLegFareInterface;
use App\Models\BookingLeg;
use App\Models\BookingLegFare;
use App\Models\BookingPassenger;
use App\Models\Fare;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class BookingLegFares extends Common
{
    public function __construct(private BookingLegFareInterface $bookingLegFares)
    {
        parent::__construct($bookingLegFares);
    }

    public function forBooking(int $bookingId): Collection
    {
        return $this->bookingLegFares->forBooking($bookingId);
    }

    public function findForPassengerAndFlight(
        int $bookingId,
        int $bookingPassengerId,
        int $flightId
    ): ?BookingLegFare {
        return $this->bookingLegFares->findForPassengerAndFlight(
            $bookingId,
            $bookingPassengerId,
            $flightId
        );
    }

    public function createForPassengerAndLeg(
        BookingPassenger $passenger,
        BookingLeg $leg,
        Fare $fare
    ): Model {
        if ((int) $fare->flight_id !== (int) $leg->flight_id || ! $fare->is_active) {
            throw ValidationException::withMessages([
                'fare' => 'The selected fare is no longer available for this flight leg.',
            ]);
        }

        return parent::create([
            'booking_leg_id' => $leg->getKey(),
            'booking_passenger_id' => $passenger->getKey(),
            'fare_id' => $fare->getKey(),
            'currency_id' => $fare->currency_id,
            'base_fare' => $fare->base_fare,
            'tax_amount' => $fare->tax_amount,
            'service_fee' => $fare->service_fee,
            'total_fare' => $fare->total_fare,
        ]);
    }
}
