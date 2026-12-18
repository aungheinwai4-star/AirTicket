<?php

namespace App\Repositories;

use App\Contracts\SeatHoldInterface;
use App\Models\SeatHold;
use Illuminate\Database\Eloquent\Collection;

class SeatHoldRepository extends BaseRepository implements SeatHoldInterface
{
    public function __construct()
    {
        parent::__construct('SeatHold');
    }

    public function forBooking(int $bookingId, bool $activeOnly = false): Collection
    {
        return $this->query()
            ->whereNotNull('booking_passenger_id')
            ->whereHas('bookingPassenger', fn ($passenger) => $passenger
                ->where('booking_id', $bookingId))
            ->when($activeOnly, fn ($query) => $query->where('expires_at', '>', now()))
            ->orderBy('flight_seat_id')
            ->with([
                'bookingPassenger:id,booking_id',
                'flightSeat:id,flight_id,aircraft_seat_id',
                'flightSeat.aircraftSeat:id,seat_number',
            ])
            ->get();
    }

    public function deleteForBooking(int $bookingId): int
    {
        /** @var Collection<int, SeatHold> $holds */
        $holds = $this->query()
            ->whereNotNull('booking_passenger_id')
            ->whereHas('bookingPassenger', fn ($passenger) => $passenger
                ->where('booking_id', $bookingId))
            ->orderBy('flight_seat_id')
            ->lockForUpdate()
            ->get();

        $count = $holds->count();

        foreach ($holds as $hold) {
            $hold->delete();
        }

        return $count;
    }

    public function findForFlightSeatForUpdate(int $flightSeatId): ?SeatHold
    {
        /** @var SeatHold|null $seatHold */
        $seatHold = $this->query()
            ->where('flight_seat_id', $flightSeatId)
            ->with('bookingPassenger:id,booking_id')
            ->lockForUpdate()
            ->first();

        return $seatHold;
    }
}
