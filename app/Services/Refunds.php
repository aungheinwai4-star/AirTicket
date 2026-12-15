<?php

namespace App\Services;

use App\Contracts\RefundInterface;
use App\Contracts\StripeRefundGatewayInterface;
use App\Models\BookingCancellation;
use App\Models\MasterDataItem;
use App\Models\Payment;
use App\Models\Refund;
use App\Models\RefundAttempt;
use App\Models\User;
use App\Notifications\CancellationRefundStatusNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\ValidationException;
use Stripe\Exception\ApiConnectionException;
use Stripe\Exception\ApiErrorException;
use RuntimeException;

class Refunds
{
    public function __construct(
        private RefundInterface $refunds,
        private StripeRefundGatewayInterface $stripe,
        private CancellationAuditLogger $audit
    ) {}

    public function createPendingForCancellation(
        BookingCancellation $cancellation,
        Collection $payments
    ): Collection {
        $statusId = $this->refunds->pendingReviewStatusId();
        if ($statusId === null) {
            throw ValidationException::withMessages([
                'refund' => 'An active pending-review refund status is required.',
            ]);
        }

        $records = new Collection();
        foreach ($payments as $payment) {
            if (! $payment instanceof Payment) {
                continue;
            }

            /** @var Refund $refund */
            $refund = $this->refunds->create([
                'payment_id' => $payment->getKey(),
                'booking_cancellation_id' => $cancellation->getKey(),
                'status_id' => $statusId,
                'amount' => null,
                'requested_at' => now(),
            ]);
            $records->push($refund);
        }

        return $records;
    }

    public function activateForCancellation(BookingCancellation $cancellation): void
    {
        $pendingStatusId = $this->refunds->statusId('pending');
        $cancelledStatusId = $this->refunds->statusId('cancelled');
        if ($pendingStatusId === null || $cancelledStatusId === null) {
            throw ValidationException::withMessages([
                'refund' => 'Active pending and cancelled refund statuses are required.',
            ]);
        }

        $cancellation->loadMissing(['passengers', 'refunds']);
        $remainingToAllocate = $cancellation->passengers->sum(
            fn ($passenger): int => $this->amountInCents((string) $passenger->refund_amount)
        );
        $refundRecords = Refund::query()
            ->where('booking_cancellation_id', $cancellation->getKey())
            ->with('payment.currency')
            ->lockForUpdate()
            ->orderBy('payment_id')
            ->get();

        if ($refundRecords->isEmpty() && $remainingToAllocate > 0) {
            throw ValidationException::withMessages([
                'refund' => 'A paid payment record is required before a refund can be allocated.',
            ]);
        }

        foreach ($refundRecords as $refund) {
            /** @var Payment|null $payment */
            $payment = Payment::query()->lockForUpdate()->find($refund->payment_id);
            if ($payment === null || $payment->currency_id !== $cancellation->booking->currency_id) {
                throw ValidationException::withMessages([
                    'refund' => 'The original payment currency does not match the booking currency.',
                ]);
            }

            $reserved = Refund::query()
                ->where('payment_id', $payment->getKey())
                ->where('id', '!=', $refund->getKey())
                ->whereHas('status', fn ($query) => $query
                    ->whereIn('key', ['pending', 'processing', 'completed'])
                    ->whereHas('category', fn ($category) => $category
                        ->where('key', 'refund-status')))
                ->get(['amount'])
                ->sum(fn (Refund $row): int => $this->amountInCents((string) ($row->amount ?? '0.00')));
            $available = max(
                0,
                $this->amountInCents((string) $payment->amount) - $reserved
            );
            $allocated = min($available, $remainingToAllocate);
            $remainingToAllocate -= $allocated;

            $refund->forceFill([
                'amount' => $this->formatCents($allocated),
                'status_id' => $allocated > 0 ? $pendingStatusId : $cancelledStatusId,
                'failure_reason' => null,
                'processed_at' => null,
            ])->save();
        }

        if ($remainingToAllocate > 0) {
            throw ValidationException::withMessages([
                'refund' => 'The approved refund amount exceeds the remaining refundable payment balance.',
            ]);
        }
    }

    public function cancelForCancellation(BookingCancellation $cancellation): void
    {
        $cancelledStatusId = $this->refunds->statusId('cancelled');
        if ($cancelledStatusId === null) {
            throw ValidationException::withMessages([
                'refund' => 'An active cancelled refund status is required.',
            ]);
        }

        Refund::query()
            ->where('booking_cancellation_id', $cancellation->getKey())
            ->whereHas('status', fn ($query) => $query
                ->where('key', 'pending-review')
                ->whereHas('category', fn ($category) => $category
                    ->where('key', 'refund-status')))
            ->update(['status_id' => $cancelledStatusId]);
    }

    public function process(int $refundId, User $actor): Refund
    {
        [$refund, $attempt, $paymentIntentId] = DB::transaction(function () use ($refundId, $actor): array {
            /** @var Refund $refund */
            $refund = Refund::query()
                ->with(['status.category', 'bookingCancellation.booking', 'payment'])
                ->lockForUpdate()
                ->findOrFail($refundId);
            $status = $refund->status?->key;

            if (! in_array($status, ['pending', 'failed', 'processing'], true)) {
                throw ValidationException::withMessages([
                    'refund' => 'Only pending refunds and failed or interrupted attempts can be processed.',
                ]);
            }

            if ($refund->amount === null || $this->amountInCents((string) $refund->amount) < 1) {
                throw ValidationException::withMessages([
                    'refund' => 'A positive approved refund amount is required.',
                ]);
            }

            /** @var Payment|null $payment */
            $payment = Payment::query()
                ->with(['paymentStatus.category', 'currency'])
                ->lockForUpdate()
                ->find($refund->payment_id);
            if (
                $payment === null
                || $payment->paymentStatus?->key !== 'paid'
                || $payment->paymentStatus?->category?->key !== 'payment-status'
            ) {
                throw ValidationException::withMessages([
                    'refund' => 'Refunds require a successful original payment.',
                ]);
            }

            if ($payment->gateway_name !== 'stripe' || ! is_string($payment->gateway_transaction_id)
                || ! str_starts_with($payment->gateway_transaction_id, 'pi_')) {
                throw ValidationException::withMessages([
                    'refund' => 'This payment does not have a supported Stripe Payment Intent. No refund was sent.',
                ]);
            }

            $this->assertRemainingPaymentBalance($refund, $payment);
            $this->toStripeMinorUnits((string) $refund->amount, $payment->currency?->key);

            $attempt = $refund->attempts()->lockForUpdate()->latest('attempt_number')->first();
            if ($status !== 'processing' || $attempt === null || $attempt->status !== 'processing') {
                $attemptNumber = (int) ($refund->attempts()->max('attempt_number') ?? 0) + 1;
                $attempt = RefundAttempt::query()->create([
                    'refund_id' => $refund->getKey(),
                    'attempt_number' => $attemptNumber,
                    'idempotency_key' => 'refund-'.$refund->getKey().'-attempt-'.$attemptNumber,
                    'status' => 'processing',
                    'requested_at' => now(),
                ]);
            }

            $processingStatusId = $this->refunds->statusId('processing');
            if ($processingStatusId === null) {
                throw ValidationException::withMessages([
                    'refund' => 'An active processing refund status is required.',
                ]);
            }

            $refund->forceFill([
                'status_id' => $processingStatusId,
                'failure_reason' => null,
            ])->save();

            $this->audit->record($actor, 'refund.processing', $refund, [
                'status' => $status,
            ], [
                'status' => 'processing',
                'attempt' => $attempt->attempt_number,
            ]);

            return [$refund, $attempt, (string) $payment->gateway_transaction_id];
        });

        $this->notifyCustomer($refund->fresh(['status', 'payment.booking.user']));

        try {
            $response = $this->stripe->createRefund(
                $paymentIntentId,
                $this->toStripeMinorUnits((string) $refund->amount, $refund->payment?->currency?->key),
                $attempt->idempotency_key,
                [
                    'internal_refund_id' => (string) $refund->getKey(),
                    'booking_cancellation_id' => (string) $refund->booking_cancellation_id,
                ]
            );
        } catch (ApiConnectionException $exception) {
            return $this->recordUncertainOutcome(
                $refund->getKey(),
                $attempt->getKey(),
                $exception->getMessage(),
                $actor
            );
        } catch (ApiErrorException $exception) {
            if (($exception->getHttpStatus() ?? 0) >= 500 || $exception->getHttpStatus() === 429) {
                return $this->recordUncertainOutcome(
                    $refund->getKey(),
                    $attempt->getKey(),
                    $exception->getMessage(),
                    $actor
                );
            }

            return $this->recordFailure($refund->getKey(), $attempt->getKey(), $exception->getMessage(), $actor);
        } catch (RuntimeException $exception) {
            return $this->recordFailure($refund->getKey(), $attempt->getKey(), $exception->getMessage(), $actor);
        }

        return $this->recordGatewayResponse($refund->getKey(), $attempt->getKey(), $response, $actor);
    }

    public function handleStripeRefundEvent(array $event): ?Refund
    {
        $stripeRefundId = isset($event['id']) ? (string) $event['id'] : '';
        $metadataRefundId = isset($event['metadata']['internal_refund_id'])
            ? (int) $event['metadata']['internal_refund_id']
            : 0;

        $attempt = $stripeRefundId === ''
            ? null
            : RefundAttempt::query()
                ->where('gateway_refund_id', $stripeRefundId)
                ->with('refund.payment')
                ->latest('id')
                ->first();
        if ($attempt === null && $metadataRefundId > 0) {
            $attempt = RefundAttempt::query()
                ->whereHas('refund', fn ($query) => $query->whereKey($metadataRefundId))
                ->with('refund.payment')
                ->latest('id')
                ->first();
        }

        if ($attempt === null || $attempt->refund === null) {
            return null;
        }

        $paymentIntentId = isset($event['payment_intent']) ? (string) $event['payment_intent'] : '';
        if (
            $paymentIntentId === ''
            || $paymentIntentId !== (string) $attempt->refund->payment?->gateway_transaction_id
        ) {
            throw ValidationException::withMessages([
                'refund' => 'The Stripe refund event does not match the original Payment Intent.',
            ]);
        }

        return $this->recordGatewayResponse(
            (int) $attempt->refund_id,
            (int) $attempt->getKey(),
            [
                'id' => $stripeRefundId,
                'status' => (string) ($event['status'] ?? ''),
                'payment_intent' => $paymentIntentId,
                'response' => $event,
            ],
            null
        );
    }

    public function forCustomer(int $userId): LengthAwarePaginator
    {
        return $this->refunds->forCustomer($userId);
    }

    public function findForCustomer(int $refundId, int $userId): ?Refund
    {
        return $this->refunds->findForCustomer($refundId, $userId);
    }

    public function forCancellation(int $cancellationId): Collection
    {
        return $this->refunds->forCancellation($cancellationId);
    }

    public function forAdmin(array $filters = []): LengthAwarePaginator
    {
        return $this->refunds->forAdmin($filters);
    }

    public function findForAdmin(int $refundId): ?Refund
    {
        return $this->refunds->findForAdmin($refundId);
    }

    private function recordGatewayResponse(
        int $refundId,
        int $attemptId,
        array $response,
        ?User $actor
    ): Refund {
        $refund = DB::transaction(function () use ($refundId, $attemptId, $response, $actor): Refund {
            /** @var Refund $refund */
            $refund = Refund::query()
                ->with(['status', 'payment.booking.user', 'payment.currency'])
                ->lockForUpdate()
                ->findOrFail($refundId);
            /** @var RefundAttempt $attempt */
            $attempt = RefundAttempt::query()->lockForUpdate()->findOrFail($attemptId);

            if ($refund->status?->key === 'completed') {
                return $refund;
            }

            $gatewayStatus = strtolower((string) ($response['status'] ?? ''));
            $statusKey = match ($gatewayStatus) {
                'succeeded' => 'completed',
                'failed' => 'failed',
                'canceled', 'cancelled' => 'cancelled',
                default => 'processing',
            };
            $statusId = $this->refunds->statusId($statusKey);
            if ($statusId === null) {
                throw ValidationException::withMessages([
                    'refund' => "An active {$statusKey} refund status is required.",
                ]);
            }

            $refundIdFromGateway = isset($response['id']) && $response['id'] !== ''
                ? (string) $response['id']
                : null;
            $failureReason = $statusKey === 'failed'
                ? (string) ($response['failure_reason'] ?? 'Stripe reported that the refund failed.')
                : null;
            $processedAt = $statusKey === 'processing' ? null : now();

            $attempt->forceFill([
                'gateway_refund_id' => $refundIdFromGateway,
                'status' => $statusKey,
                'gateway_status' => $gatewayStatus ?: null,
                'gateway_response' => $response['response'] ?? $response,
                'failure_reason' => $failureReason,
                'processed_at' => $processedAt,
            ])->save();

            $latestAttemptNumber = (int) RefundAttempt::query()
                ->where('refund_id', $refund->getKey())
                ->max('attempt_number');
            if ($attempt->attempt_number < $latestAttemptNumber && $statusKey !== 'completed') {
                $this->audit->record($actor, 'refund.stale_provider_event', $refund, [], [
                    'attempt' => $attempt->attempt_number,
                    'latest_attempt' => $latestAttemptNumber,
                    'stripe_status' => $gatewayStatus,
                ]);

                return $refund->fresh(['payment.booking.user', 'payment.currency', 'status']);
            }

            $refund->forceFill([
                'status_id' => $statusId,
                'gateway_refund_id' => $refundIdFromGateway,
                'stripe_status' => $gatewayStatus ?: null,
                'failure_reason' => $failureReason,
                'processed_at' => $processedAt,
            ])->save();

            if ($statusKey === 'completed') {
                $this->markPaymentFullyRefundedIfApplicable($refund->payment);
            }

            $this->audit->record($actor, 'refund.'.$statusKey, $refund, [], [
                'status' => $statusKey,
                'stripe_status' => $gatewayStatus,
                'gateway_refund_id' => $refundIdFromGateway,
            ]);

            return $refund->fresh(['payment.booking.user', 'payment.currency', 'status']);
        });

        if ($refund->status?->key !== 'processing') {
            $this->notifyCustomer($refund);
        }

        return $refund;
    }

    private function recordFailure(int $refundId, int $attemptId, string $reason, User $actor): Refund
    {
        $refund = DB::transaction(function () use ($refundId, $attemptId, $reason, $actor): Refund {
            /** @var Refund $refund */
            $refund = Refund::query()
                ->with(['status', 'payment.booking.user'])
                ->lockForUpdate()
                ->findOrFail($refundId);
            /** @var RefundAttempt $attempt */
            $attempt = RefundAttempt::query()->lockForUpdate()->findOrFail($attemptId);
            $failedStatusId = $this->refunds->statusId('failed');
            if ($failedStatusId === null) {
                throw ValidationException::withMessages([
                    'refund' => 'An active failed refund status is required.',
                ]);
            }

            $attempt->forceFill([
                'status' => 'failed',
                'failure_reason' => $reason,
                'processed_at' => now(),
            ])->save();
            $refund->forceFill([
                'status_id' => $failedStatusId,
                'stripe_status' => 'failed',
                'failure_reason' => $reason,
                'processed_at' => now(),
            ])->save();
            $this->audit->record($actor, 'refund.failed', $refund, [], [
                'failure_reason' => $reason,
                'attempt' => $attempt->attempt_number,
            ]);

            return $refund->fresh(['payment.booking.user', 'status']);
        });

        $this->notifyCustomer($refund);

        return $refund;
    }

    private function recordUncertainOutcome(
        int $refundId,
        int $attemptId,
        string $reason,
        User $actor
    ): Refund {
        return DB::transaction(function () use ($refundId, $attemptId, $reason, $actor): Refund {
            /** @var Refund $refund */
            $refund = Refund::query()
                ->with(['status', 'payment.booking.user'])
                ->lockForUpdate()
                ->findOrFail($refundId);
            /** @var RefundAttempt $attempt */
            $attempt = RefundAttempt::query()->lockForUpdate()->findOrFail($attemptId);

            $attempt->forceFill([
                'status' => 'processing',
                'failure_reason' => $reason,
            ])->save();
            $refund->forceFill([
                'failure_reason' => $reason,
                'stripe_status' => 'unknown',
            ])->save();
            $this->audit->record($actor, 'refund.outcome_unknown', $refund, [], [
                'attempt' => $attempt->attempt_number,
                'failure_reason' => $reason,
                'idempotency_key' => $attempt->idempotency_key,
            ]);

            return $refund->fresh(['payment.booking.user', 'status']);
        });
    }

    private function assertRemainingPaymentBalance(Refund $refund, Payment $payment): void
    {
        $reserved = Refund::query()
            ->where('payment_id', $payment->getKey())
            ->where('id', '!=', $refund->getKey())
            ->whereHas('status', fn ($query) => $query
                ->whereIn('key', ['pending', 'processing', 'completed'])
                ->whereHas('category', fn ($category) => $category
                    ->where('key', 'refund-status')))
            ->get(['amount'])
            ->sum(fn (Refund $row): int => $this->amountInCents((string) ($row->amount ?? '0.00')));

        if (
            $reserved + $this->amountInCents((string) $refund->amount)
            > $this->amountInCents((string) $payment->amount)
        ) {
            throw ValidationException::withMessages([
                'refund' => 'The refund amount exceeds the remaining refundable payment balance.',
            ]);
        }
    }

    private function markPaymentFullyRefundedIfApplicable(?Payment $payment): void
    {
        if ($payment === null) {
            return;
        }

        $completed = Refund::query()
            ->where('payment_id', $payment->getKey())
            ->whereHas('status', fn ($query) => $query
                ->where('key', 'completed')
                ->whereHas('category', fn ($category) => $category
                    ->where('key', 'refund-status')))
            ->get(['amount'])
            ->sum(fn (Refund $refund): int => $this->amountInCents((string) ($refund->amount ?? '0.00')));

        if ($completed < $this->amountInCents((string) $payment->amount)) {
            return;
        }

        $refundedStatus = MasterDataItem::query()
            ->where('key', 'refunded')
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('key', 'payment-status'))
            ->first();
        if ($refundedStatus === null) {
            throw ValidationException::withMessages([
                'refund' => 'An active refunded payment status is required.',
            ]);
        }

        $payment->forceFill(['payment_status_id' => $refundedStatus->getKey()])->save();
    }

    private function notifyCustomer(Refund $refund): void
    {
        $refund->loadMissing(['payment.booking.user', 'bookingCancellation']);
        $booking = $refund->payment?->booking;
        $status = $refund->status?->label ?: $refund->status?->value ?: 'Updated';
        $message = 'Your refund status is now '.$status.'.';
        $reference = $refund->bookingCancellation?->reference
            ?: 'REF'.str_pad((string) $refund->getKey(), 8, '0', STR_PAD_LEFT);
        $notification = new CancellationRefundStatusNotification(
            $reference,
            'Refund status updated',
            $message
        );

        if ($booking?->user !== null) {
            $booking->user->notify($notification);
        } elseif (is_string($booking?->contact_email) && $booking->contact_email !== '') {
            Notification::route('mail', $booking->contact_email)->notify($notification);
        }
    }

    private function toStripeMinorUnits(string $amount, ?string $currency): int
    {
        $currency = strtolower((string) $currency);
        $zeroDecimalCurrencies = [
            'bif', 'clp', 'djf', 'gnf', 'jpy', 'kmf', 'krw', 'mga', 'mmk',
            'pyg', 'rwf', 'ugx', 'vnd', 'vuv', 'xaf', 'xof', 'xpf',
        ];
        $threeDecimalCurrencies = ['bhd', 'iqd', 'jod', 'kwd', 'omr', 'tnd'];

        if (in_array($currency, $threeDecimalCurrencies, true)) {
            throw ValidationException::withMessages([
                'refund' => 'This currency uses three decimal places, but the current payment records store two.',
            ]);
        }

        $cents = $this->amountInCents($amount);
        if (in_array($currency, $zeroDecimalCurrencies, true)) {
            if ($cents % 100 !== 0) {
                throw ValidationException::withMessages([
                    'refund' => 'This currency does not support a fractional refund amount.',
                ]);
            }

            return intdiv($cents, 100);
        }

        return $cents;
    }

    private function amountInCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) substr(str_pad($fraction, 2, '0'), 0, 2);
    }

    private function formatCents(int $cents): string
    {
        return number_format($cents / 100, 2, '.', '');
    }
}
