<?php

namespace App\Services;

use App\Contracts\BookingCancellationInterface;
use App\Contracts\BookingInterface;
use App\Models\Booking;
use App\Models\BookingCancellation;
use App\Models\BookingCancellationPassenger;
use App\Models\BookingPassenger;
use App\Models\MasterDataItem;
use App\Models\Payment;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\CancellationRefundStatusNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingCancellations
{
    public function __construct(
        private BookingInterface $bookings,
        private BookingCancellationInterface $cancellations,
        private CancellationPolicyCalculator $calculator,
        private Refunds $refunds,
        private BookingSeats $bookingSeats,
        private Tickets $tickets,
        private CancellationAuditLogger $audit
    ) {}

    public function allByRole(array $filters = []): LengthAwarePaginator
    {
        return $this->cancellations->allWithRelations($filters);
    }

    public function findBooking(string $reference): Booking
    {
        return $this->bookings->findForAdmin(trim($reference));
    }

    public function preview(Booking $booking, array $passengerIds, bool $airlineInitiated = false): array
    {
        return $this->calculator->calculate($booking, $passengerIds, $airlineInitiated);
    }

    public function request(
        int $bookingId,
        User $requester,
        string $reason,
        array $passengerIds,
        ?int $customerId = null,
        string $source = 'customer'
    ): BookingCancellation {
        $cancellation = DB::transaction(function () use (
            $bookingId,
            $requester,
            $reason,
            $passengerIds,
            $customerId,
            $source
        ): BookingCancellation {
            $booking = $this->bookings->findForCancellation(
                $bookingId,
                $customerId,
                true
            );
            abort_unless($booking !== null, 404);
            $booking->loadMissing([
                'status.category',
                'user',
                'passengers.cancellationRecords.cancellation.status.category',
                'payments.paymentStatus.category',
            ]);

            $selectedIds = array_values(array_unique(array_map('intval', $passengerIds)));
            $this->assertRequestable($booking, $selectedIds);
            if (! in_array($source, ['customer', 'administrator', 'airline'], true)) {
                throw ValidationException::withMessages([
                    'source' => 'The cancellation source is invalid.',
                ]);
            }
            $requestedAt = now();
            $calculation = $this->calculator->calculate(
                $booking,
                $selectedIds,
                $source === 'airline',
                $requestedAt
            );
            $requestStatusId = $this->cancellations->statusId('pending-review');
            if ($requestStatusId === null) {
                throw ValidationException::withMessages([
                    'cancellation' => 'An active pending-review cancellation status is required.',
                ]);
            }

            $paidPayments = $booking->payments
                ->filter(fn (Payment $payment): bool =>
                    $payment->paymentStatus?->key === 'paid'
                    && $payment->paymentStatus?->category?->key === 'payment-status')
                ->values();
            if ($paidPayments->isEmpty()) {
                throw ValidationException::withMessages([
                    'booking' => 'A successful payment is required before requesting cancellation.',
                ]);
            }

            /** @var BookingCancellation $cancellation */
            $cancellation = $this->cancellations->create([
                'booking_id' => $booking->getKey(),
                'cancelled_by' => $requester->getKey(),
                'status_id' => $requestStatusId,
                'reference' => 'CAN'.Str::upper(Str::random(10)),
                'source' => $source,
                'reason' => trim($reason),
                'requested_at' => $requestedAt,
                'cancellation_fee' => $this->formatCents($calculation['cancellation_fee']),
                'refund_amount' => $this->formatCents($calculation['refund_amount']),
                'calculation_snapshot' => $calculation,
                'cancelled_at' => null,
            ]);

            foreach ($calculation['passengers'] as $passengerId => $passengerCalculation) {
                $cancellation->passengers()->create([
                    'booking_passenger_id' => $passengerId,
                    'cancellation_fee' => $this->formatCents($passengerCalculation['cancellation_fee']),
                    'refund_amount' => $this->formatCents($passengerCalculation['refund_amount']),
                    'calculation_snapshot' => $passengerCalculation['calculation_snapshot'],
                ]);
            }

            $this->refunds->createPendingForCancellation($cancellation, $paidPayments);
            $this->audit->record($requester, 'cancellation.requested', $cancellation, [], [
                'reference' => $cancellation->reference,
                'status' => 'pending-review',
                'passenger_ids' => $selectedIds,
                'cancellation_fee' => $cancellation->cancellation_fee,
                'refund_amount' => $cancellation->refund_amount,
            ]);

            return $cancellation->fresh(['booking.user', 'status']);
        }, 3);

        $this->notifyCancellation($cancellation, 'Pending Review');

        return $cancellation;
    }

    public function approve(int $cancellationId, User $admin): BookingCancellation
    {
        $cancellation = DB::transaction(function () use ($cancellationId, $admin): BookingCancellation {
            /** @var BookingCancellation $cancellation */
            $cancellation = BookingCancellation::query()
                ->with('status')
                ->lockForUpdate()
                ->findOrFail($cancellationId);
            $this->assertStatus($cancellation, 'pending-review');
            $approvedStatusId = $this->cancellations->statusId('approved');
            if ($approvedStatusId === null) {
                throw ValidationException::withMessages([
                    'cancellation' => 'An active approved cancellation status is required.',
                ]);
            }

            $cancellation->forceFill([
                'status_id' => $approvedStatusId,
                'approved_by' => $admin->getKey(),
                'approved_at' => now(),
            ])->save();
            $this->audit->record($admin, 'cancellation.approved', $cancellation, [
                'status' => 'pending-review',
            ], [
                'status' => 'approved',
            ]);

            return $cancellation->fresh(['booking.user', 'status']);
        }, 3);

        $this->notifyCancellation($cancellation, 'Approved');

        return $cancellation;
    }

    public function reject(int $cancellationId, User $admin, string $reason): BookingCancellation
    {
        $cancellation = DB::transaction(function () use ($cancellationId, $admin, $reason): BookingCancellation {
            /** @var BookingCancellation $cancellation */
            $cancellation = BookingCancellation::query()
                ->with('status')
                ->lockForUpdate()
                ->findOrFail($cancellationId);
            $this->assertStatus($cancellation, 'pending-review');
            $rejectedStatusId = $this->cancellations->statusId('rejected');
            if ($rejectedStatusId === null) {
                throw ValidationException::withMessages([
                    'cancellation' => 'An active rejected cancellation status is required.',
                ]);
            }

            $cancellation->forceFill([
                'status_id' => $rejectedStatusId,
                'rejected_by' => $admin->getKey(),
                'rejected_at' => now(),
                'rejection_reason' => trim($reason),
            ])->save();
            $this->refunds->cancelForCancellation($cancellation);
            $this->audit->record($admin, 'cancellation.rejected', $cancellation, [
                'status' => 'pending-review',
            ], [
                'status' => 'rejected',
                'reason' => trim($reason),
            ]);

            return $cancellation->fresh(['booking.user', 'status']);
        }, 3);

        $this->notifyCancellation(
            $cancellation,
            'Rejected',
            'Cancellation request rejected',
            'Your cancellation request was rejected. Rejection reason: '.$cancellation->rejection_reason
        );

        return $cancellation;
    }

    public function complete(int $cancellationId, User $admin): BookingCancellation
    {
        $cancellation = DB::transaction(function () use ($cancellationId, $admin): BookingCancellation {
            /** @var BookingCancellation $cancellation */
            $cancellation = BookingCancellation::query()
                ->with(['status', 'passengers'])
                ->lockForUpdate()
                ->findOrFail($cancellationId);
            $this->assertStatus($cancellation, 'approved');

            $booking = $this->bookings->findForCancellation(
                (int) $cancellation->booking_id,
                lockForUpdate: true
            );
            abort_unless($booking !== null, 404);
            $booking->loadMissing(['status.category', 'flight', 'legs.flight']);
            if (
                $booking->status?->category?->key !== 'booking-status'
                || $booking->status?->key !== 'confirmed'
            ) {
                throw ValidationException::withMessages([
                    'booking' => 'Only confirmed bookings can be completed through cancellation review.',
                ]);
            }

            $passengerIds = $cancellation->passengers
                ->pluck('booking_passenger_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
            if ($passengerIds === [] || $cancellation->passengers->count() !== count($passengerIds)) {
                throw ValidationException::withMessages([
                    'cancellation' => 'The cancellation passenger records are unavailable or no longer active.',
                ]);
            }
            $alreadyCancelled = BookingCancellationPassenger::query()
                ->whereIn('booking_passenger_id', $passengerIds)
                ->whereNotNull('cancelled_at')
                ->where('booking_cancellation_id', '!=', $cancellation->getKey())
                ->exists();
            if ($alreadyCancelled) {
                throw ValidationException::withMessages([
                    'cancellation' => 'One or more selected passengers have already been cancelled.',
                ]);
            }

            $this->assertAllFlightsUpcoming($booking);
            foreach ($passengerIds as $passengerId) {
                $ticketNumbers = Ticket::query()
                    ->whereHas('bookingSeat', fn ($query) => $query
                        ->where('booking_passenger_id', $passengerId)
                        ->whereNull('released_at'))
                    ->whereHas('ticketStatus', fn ($query) => $query
                        ->whereIn('key', ['issued', 'used'])
                        ->whereHas('category', fn ($category) => $category
                            ->where('key', 'ticket-status')))
                    ->lockForUpdate()
                    ->pluck('ticket_number');

                foreach ($ticketNumbers as $ticketNumber) {
                    $this->tickets->updateStatusByReference((string) $ticketNumber, 'cancelled');
                }
            }

            $this->bookingSeats->releaseForPassengers($passengerIds);
            $cancelledAt = now();
            BookingCancellationPassenger::query()
                ->where('booking_cancellation_id', $cancellation->getKey())
                ->whereIn('booking_passenger_id', $passengerIds)
                ->update(['cancelled_at' => $cancelledAt]);

            $previouslyCancelledIds = BookingCancellationPassenger::query()
                ->whereIn('booking_passenger_id', BookingPassenger::query()
                    ->where('booking_id', $booking->getKey())
                    ->select('id'))
                ->whereNotNull('cancelled_at')
                ->where('booking_cancellation_id', '!=', $cancellation->getKey())
                ->pluck('booking_passenger_id')
                ->map(fn ($id): int => (int) $id)
                ->all();
            $cancelledPassengerIds = array_unique(array_merge($previouslyCancelledIds, $passengerIds));
            $remainingPassengers = BookingPassenger::query()
                ->where('booking_id', $booking->getKey())
                ->whereNotIn('id', $cancelledPassengerIds)
                ->exists();

            $completedStatusId = $this->cancellations->statusId('completed');
            if ($completedStatusId === null) {
                throw ValidationException::withMessages([
                    'cancellation' => 'An active completed cancellation status is required.',
                ]);
            }
            $cancellation->forceFill([
                'status_id' => $completedStatusId,
                'cancelled_at' => $cancelledAt,
            ])->save();

            if (! $remainingPassengers) {
                $cancelledBookingStatusId = MasterDataItem::query()
                    ->where('key', 'cancelled')
                    ->where('is_active', true)
                    ->whereHas('category', fn ($query) => $query->where('key', 'booking-status'))
                    ->value('id');
                if ($cancelledBookingStatusId === null) {
                    throw ValidationException::withMessages([
                        'booking' => 'An active cancelled booking status is required.',
                    ]);
                }

                $booking->forceFill([
                    'status_id' => $cancelledBookingStatusId,
                    'cancelled_at' => $cancelledAt,
                ])->save();
            }

            $cancellation->setRelation('booking', $booking);
            $this->refunds->activateForCancellation($cancellation);
            $this->audit->record($admin, 'cancellation.completed', $cancellation, [
                'status' => 'approved',
            ], [
                'status' => 'completed',
                'passenger_ids' => $passengerIds,
                'booking_cancelled' => ! $remainingPassengers,
            ]);

            return $cancellation->fresh(['booking.user', 'status']);
        }, 3);

        $this->notifyCancellation($cancellation, 'Completed');

        return $cancellation;
    }

    public function findForCustomer(User $user, int $cancellationId): ?BookingCancellation
    {
        return $this->cancellations->findForCustomer(
            $cancellationId,
            (int) $user->getKey()
        );
    }

    public function findForAdmin(int $cancellationId): ?BookingCancellation
    {
        return $this->cancellations->findForAdmin($cancellationId);
    }

    private function assertRequestable(Booking $booking, array $passengerIds): void
    {
        if (
            $booking->status?->category?->key !== 'booking-status'
            || $booking->status?->key !== 'confirmed'
        ) {
            throw ValidationException::withMessages([
                'booking' => 'Only confirmed bookings can be cancelled.',
            ]);
        }

        if ($passengerIds === []) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'Please select at least one passenger.',
            ]);
        }

        $ownedIds = $booking->passengers->pluck('id')->map(fn ($id): int => (int) $id)->all();
        if (array_diff($passengerIds, $ownedIds) !== []) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'One or more selected passengers do not belong to this booking.',
            ]);
        }

        $selectedPassengers = $booking->passengers->whereIn('id', $passengerIds);
        if ($selectedPassengers->contains(fn ($passenger): bool =>
            $passenger->cancellationRecords->contains(
                fn ($record): bool => $record->cancelled_at !== null
            )
        )) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'This passenger has already been cancelled.',
            ]);
        }

        if ($this->cancellations->hasOpenRequestForPassengers($passengerIds)) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'A cancellation request already exists for this passenger.',
            ]);
        }
    }

    private function assertAllFlightsUpcoming(Booking $booking): void
    {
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
                'booking' => 'A cancellation cannot be completed after any flight has departed.',
            ]);
        }
    }

    private function assertStatus(BookingCancellation $cancellation, string $expected): void
    {
        if ($cancellation->status?->key !== $expected) {
            throw ValidationException::withMessages([
                'cancellation' => 'This cancellation request is not in the required status.',
            ]);
        }
    }

    private function notifyCancellation(
        BookingCancellation $cancellation,
        string $status,
        ?string $subject = null,
        ?string $message = null
    ): void
    {
        $cancellation->loadMissing(['booking.user']);
        $booking = $cancellation->booking;
        $notification = new CancellationRefundStatusNotification(
            (string) ($cancellation->reference ?: 'CAN'.$cancellation->getKey()),
            $subject ?: 'Cancellation status updated',
            $message ?: 'Your cancellation request is now '.$status.'.'
        );

        if ($booking?->user !== null) {
            $booking->user->notify($notification);
        } elseif (is_string($booking?->contact_email) && $booking->contact_email !== '') {
            Notification::route('mail', $booking->contact_email)->notify($notification);
        }
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
