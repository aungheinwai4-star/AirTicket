<?php

namespace App\Repositories;

use App\Contracts\BookingLegInterface;
use App\Models\BookingLeg;
use Illuminate\Database\Eloquent\Collection;

class BookingLegRepository extends BaseRepository implements BookingLegInterface
{
    public function __construct()
    {
        parent::__construct('BookingLeg');
    }

    public function syncPrimaryFlight(int $bookingId, int $flightId): BookingLeg
    {
        /** @var BookingLeg|null $leg */
        $leg = $this->query()
            ->where('booking_id', $bookingId)
            ->where('direction', 'outbound')
            ->where('sequence', 1)
            ->lockForUpdate()
            ->first();

        if ($leg !== null) {
            $leg->forceFill(['flight_id' => $flightId])->save();

            return $leg;
        }

        /** @var BookingLeg $leg */
        $leg = $this->create([
            'booking_id' => $bookingId,
            'flight_id' => $flightId,
            'direction' => 'outbound',
            'sequence' => 1,
        ]);

        return $leg;
    }

    public function replaceForBooking(int $bookingId, array $legs): void
    {
        $this->query()->where('booking_id', $bookingId)->delete();

        foreach ($legs as $leg) {
            $this->create([
                'booking_id' => $bookingId,
                'flight_id' => $leg['flight_id'],
                'direction' => $leg['direction'],
                'sequence' => $leg['sequence'],
            ]);
        }
    }

    public function forBooking(int $bookingId): Collection
    {
        return $this->query()
            ->where('booking_id', $bookingId)
            ->with([
                'flight.status.category',
                'flight.airline',
                'flight.departureAirport',
                'flight.arrivalAirport',
            ])
            ->orderBy('direction')
            ->orderBy('sequence')
            ->get();
    }
}
