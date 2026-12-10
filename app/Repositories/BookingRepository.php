<?php

namespace App\Repositories;

use App\Contracts\BookingInterface;
use App\Models\Booking;

class BookingRepository extends BaseRepository implements BookingInterface
{
    public function __construct()
    {
        parent::__construct('Booking');
    }

    public function findForCustomer(int $bookingId, int $userId, bool $lockForUpdate = false): ?Booking
    {
        $query = $this->query()
            ->whereKey($bookingId)
            ->where('user_id', $userId)
            ->with([
                'status.category',
                'currency',
                'passengers',
                'payments:id,booking_id',
            ]);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        /** @var Booking|null $booking */
        $booking = $query->first();

        return $booking;
    }

    public function findForAdmin(string $reference): Booking
    {
        return $this->query()->with([
            'user',
            'flight.airline',
            'flight.departureAirport',
            'flight.arrivalAirport',
            'status',
            'currency',
            'passengers.bookingSeats.flightSeat.flight',
            'passengers.bookingSeats.flightSeat.aircraftSeat',
            'payments.paymentMethod',
        ])->where(fn ($query) => $query
            ->where('booking_reference', $reference)
            ->orWhere('pnr', $reference))
            ->firstOrFail();
    }
}
