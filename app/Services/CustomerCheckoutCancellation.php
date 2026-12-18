<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerCheckoutCancellation
{
    public function __construct(
        private CustomerBookingAccess $bookingAccess,
        private BookingSeats $bookingSeats,
        private MasterDataItems $masterDataItems
    ) {}

    public function cancel(?User $user, int $bookingId, ?string $guestToken = null): void
    {
        DB::transaction(function () use ($user, $bookingId, $guestToken): void {
            $booking = $this->bookingAccess->find($user, $bookingId, $guestToken, true);
            abort_unless($booking !== null, 404);

            if (
                $booking->status?->category?->key !== 'booking-status'
                || $booking->status?->key !== 'pending'
                || $booking->payments->isNotEmpty()
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'Only unpaid pending bookings can be cancelled from booking review.',
                ]);
            }

            $cancelledStatus = $this->masterDataItems
                ->findActiveByCategoryAndKey('booking-status', 'cancelled');

            if (! $cancelledStatus) {
                throw ValidationException::withMessages([
                    'booking' => 'An active cancelled booking status is required.',
                ]);
            }

            $booking->forceFill([
                'status_id' => $cancelledStatus->getKey(),
                'cancelled_at' => now(),
            ])->save();

            $this->bookingSeats->releaseForPassengers($booking->passengers->modelKeys());
        }, 3);
    }
}
