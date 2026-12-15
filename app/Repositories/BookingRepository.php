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

    public function findForCancellation(int $bookingId, ?int $userId = null, bool $lockForUpdate = false): ?Booking
    {
        $query = $this->query()
            ->whereKey($bookingId)
            ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
            ->with([
                'status.category',
                'currency',
                'flight.airline',
                'flight.departureAirport',
                'flight.arrivalAirport',
                'legs.flight.airline',
                'legs.flight.departureAirport',
                'legs.flight.arrivalAirport',
                'passengers',
                'payments.paymentStatus.category',
                'payments.paymentMethod',
                'payments.currency',
            ]);

        if ($lockForUpdate) {
            $query->lockForUpdate();
        }

        /** @var Booking|null $booking */
        return $query->first();
    }

    public function findForGuest(int $bookingId, string $guestToken, bool $lockForUpdate = false): ?Booking
    {
        if ($guestToken === '') {
            return null;
        }

        $query = $this->query()
            ->whereKey($bookingId)
            ->whereNull('user_id')
            ->where('guest_access_token', hash('sha256', $guestToken))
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
        return $query->first();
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
