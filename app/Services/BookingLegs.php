<?php

namespace App\Services;

use App\Contracts\BookingLegInterface;
use App\Models\Booking;
use App\Models\BookingLeg;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingLegs extends Common
{
    public function __construct(private BookingLegInterface $bookingLegs) {}

    public function syncPrimaryFlight(Booking $booking): BookingLeg
    {
        return $this->bookingLegs->syncPrimaryFlight(
            (int) $booking->getKey(),
            (int) $booking->flight_id
        );
    }

    public function syncItinerary(Booking $booking, array $legs): void
    {
        $normalizedLegs = $this->validateItinerary($booking, $legs);

        DB::transaction(function () use ($booking, $normalizedLegs): void {
            $this->bookingLegs->replaceForBooking(
                (int) $booking->getKey(),
                $normalizedLegs
            );
        });
    }

    public function forBooking(Booking $booking): Collection
    {
        return $this->bookingLegs->forBooking((int) $booking->getKey());
    }

    private function validateItinerary(Booking $booking, array $legs): array
    {
        if ($legs === []) {
            throw ValidationException::withMessages([
                'legs' => 'A booking must include at least one flight leg.',
            ]);
        }

        $normalizedLegs = [];
        $sequences = [];
        $hasPrimaryOutbound = false;

        foreach ($legs as $leg) {
            $direction = $leg['direction'] ?? null;
            $sequence = filter_var($leg['sequence'] ?? null, FILTER_VALIDATE_INT);
            $flightId = filter_var($leg['flight_id'] ?? null, FILTER_VALIDATE_INT);

            if (
                ! \in_array($direction, ['outbound', 'return'], true)
                || $sequence === false
                || $sequence < 1
                || $flightId === false
                || $flightId < 1
            ) {
                throw ValidationException::withMessages([
                    'legs' => 'Each flight leg must have a valid flight, direction, and positive sequence.',
                ]);
            }

            $key = $direction.':'.$sequence;

            if (isset($sequences[$key])) {
                throw ValidationException::withMessages([
                    'legs' => 'A booking cannot contain duplicate leg sequences in the same direction.',
                ]);
            }

            $sequences[$key] = true;
            $isPrimaryOutbound = $direction === 'outbound'
                && $sequence === 1
                && $flightId === (int) $booking->flight_id;
            $hasPrimaryOutbound = $hasPrimaryOutbound || $isPrimaryOutbound;

            $normalizedLegs[] = [
                'flight_id' => $flightId,
                'direction' => $direction,
                'sequence' => $sequence,
            ];
        }

        if (! $hasPrimaryOutbound) {
            throw ValidationException::withMessages([
                'legs' => 'The first outbound leg must match the booking flight.',
            ]);
        }

        return $normalizedLegs;
    }
}
