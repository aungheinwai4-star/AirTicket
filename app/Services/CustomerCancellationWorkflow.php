<?php

namespace App\Services;

use App\Contracts\BookingCancellationInterface;
use App\Contracts\BookingInterface;
use App\Models\Booking;
use App\Models\BookingCancellation;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Validation\ValidationException;

class CustomerCancellationWorkflow
{
    public function __construct(
        private BookingInterface $bookings,
        private BookingCancellationInterface $cancellations,
        private BookingCancellations $bookingCancellations,
        private Refunds $refunds,
        private CancellationPolicyCalculator $calculator
    ) {}

    public function summary(User $user, int $bookingId, ?array $passengerIds = null): array
    {
        $booking = $this->customerBooking($user, $bookingId);
        $payments = $this->paidPayments($booking);
        $this->assertEligible($booking, $payments);

        $eligiblePassengers = $booking->passengers
            ->filter(fn ($passenger): bool => ! $passenger->cancellationRecords->contains(
                fn ($record): bool => $record->cancelled_at !== null
                    || in_array($record->cancellation?->status?->key, ['pending-review', 'approved'], true)
            ))
            ->values();
        $eligibleIds = $eligiblePassengers->pluck('id')->map(fn ($id): int => (int) $id)->all();

        if ($passengerIds === null && $eligibleIds === []) {
            return [
                'booking' => $booking,
                'paidPayments' => $payments,
                'originalPayment' => (float) $payments->sum('amount'),
                'currency' => $booking->currency?->key ?: $booking->currency?->value ?: 'USD',
                'availablePassengers' => $eligiblePassengers,
                'selectedPassengerIds' => [],
                'calculation' => null,
                'noEligiblePassengers' => true,
            ];
        }

        $selectedIds = $passengerIds === null
            ? $eligibleIds
            : array_values(array_unique(array_map('intval', $passengerIds)));

        if ($selectedIds === []) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'Please select at least one passenger.',
            ]);
        }

        $bookingPassengerIds = $booking->passengers
            ->pluck('id')
            ->map(fn ($id): int => (int) $id)
            ->all();
        if (array_diff($selectedIds, $bookingPassengerIds) !== []) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'One or more selected passengers do not belong to this booking.',
            ]);
        }

        $selectedPassengers = $booking->passengers->whereIn('id', $selectedIds);
        if ($selectedPassengers->contains(fn ($passenger): bool =>
            $passenger->cancellationRecords->contains(
                fn ($record): bool => $record->cancelled_at !== null
            )
        )) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'This passenger has already been cancelled.',
            ]);
        }

        if ($selectedPassengers->contains(fn ($passenger): bool =>
            $passenger->cancellationRecords->contains(
                fn ($record): bool => in_array(
                    $record->cancellation?->status?->key,
                    ['pending-review', 'approved'],
                    true
                )
            )
        )) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'A cancellation request already exists for this passenger.',
            ]);
        }

        if (array_diff($selectedIds, $eligibleIds) !== []) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'No eligible passengers are available for cancellation.',
            ]);
        }

        $calculation = $this->calculator->calculate($booking, $selectedIds);

        return [
            'booking' => $booking,
            'paidPayments' => $payments,
            'originalPayment' => (float) $payments->sum('amount'),
            'currency' => $booking->currency?->key ?: $booking->currency?->value ?: 'USD',
            'availablePassengers' => $eligiblePassengers,
            'selectedPassengerIds' => $selectedIds,
            'calculation' => $calculation,
            'noEligiblePassengers' => false,
        ];
    }

    public function createCancellation(
        User $user,
        int $bookingId,
        string $reason,
        array $passengerIds
    ): BookingCancellation {
        $this->customerBooking($user, $bookingId);

        return $this->bookingCancellations->request(
            $bookingId,
            $user,
            $reason,
            $passengerIds,
            (int) $user->getKey()
        );
    }

    public function findCancellationForCustomer(User $user, int $cancellationId): ?BookingCancellation
    {
        return $this->cancellations->findForCustomer(
            $cancellationId,
            (int) $user->getKey()
        );
    }

    public function refundsForCancellation(int $cancellationId): Collection
    {
        return $this->refunds->forCancellation($cancellationId);
    }

    private function customerBooking(User $user, int $bookingId): Booking
    {
        $booking = $this->bookings->findForCancellation(
            $bookingId,
            (int) $user->getKey()
        );
        abort_unless($booking !== null, 404);
        $booking->loadMissing([
            'passengers.cancellationRecords.cancellation.status',
            'payments.paymentStatus.category',
            'currency',
        ]);

        return $booking;
    }

    private function paidPayments(Booking $booking): Collection
    {
        return $booking->payments
            ->filter(fn (Payment $payment): bool =>
                $payment->paymentStatus?->key === 'paid'
                && $payment->paymentStatus?->category?->key === 'payment-status')
            ->values();
    }

    private function assertEligible(Booking $booking, Collection $payments): void
    {
        if (
            $booking->status?->category?->key !== 'booking-status'
            || $booking->status?->key !== 'confirmed'
        ) {
            throw ValidationException::withMessages([
                'booking' => 'Only confirmed bookings can be cancelled from this page.',
            ]);
        }

        if ($payments->isEmpty()) {
            throw ValidationException::withMessages([
                'booking' => 'A paid booking is required to request cancellation here.',
            ]);
        }

        $flights = $booking->legs->isNotEmpty()
            ? $booking->legs->pluck('flight')
            : collect([$booking->flight]);

        if (
            $flights->isEmpty()
            || $flights->contains(fn ($flight): bool =>
                $flight === null
                || $flight->departure_datetime === null
                || ! $flight->departure_datetime->isFuture())
        ) {
            throw ValidationException::withMessages([
                'booking' => 'A booking cannot be cancelled after any flight has departed.',
            ]);
        }
    }
}
