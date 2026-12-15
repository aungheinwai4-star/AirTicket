<?php

namespace App\Services;

use App\Contracts\CancellationPolicyInterface;
use App\Models\Booking;
use App\Models\BookingLegFare;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Models\CancellationPolicy;
use App\Models\Fare;
use Illuminate\Validation\ValidationException;
use DateTimeInterface;

class CancellationPolicyCalculator
{
    public function __construct(private CancellationPolicyInterface $policies) {}

    /**
     * @param array<int> $passengerIds
     * @return array{passengers: array<int, array<string, mixed>>, cancellation_fee: int, refund_amount: int, non_refundable_amount: int}
     */
    public function calculate(
        Booking $booking,
        array $passengerIds,
        bool $airlineInitiated = false,
        ?DateTimeInterface $policyEffectiveAt = null
    ): array
    {
        $policyEffectiveAt ??= now();
        $booking->loadMissing([
            'currency',
            'flight',
            'legs.flight.airline',
            'passengers.bookingLegFares.bookingLeg.flight.airline',
            'passengers.bookingLegFares.fare.flight.airline',
            'passengers.bookingLegFares.fare.seatClass',
            'passengers.bookingSeats.flightSeat.flight.airline',
            'passengers.bookingSeats.fare.flight.airline',
            'passengers.bookingSeats.fare.seatClass',
            'passengers.bookingAddOns',
        ]);

        $passengers = $booking->passengers
            ->whereIn('id', $passengerIds)
            ->keyBy('id');

        if ($passengers->count() !== count(array_unique($passengerIds)) || $passengers->isEmpty()) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'Select one or more passengers from this booking.',
            ]);
        }

        $results = [];
        $totalFee = 0;
        $totalRefund = 0;
        $totalNonRefundable = 0;

        foreach ($passengers as $passenger) {
            $result = $this->calculateForPassenger(
                $booking,
                $passenger,
                $airlineInitiated,
                $policyEffectiveAt
            );
            $results[(int) $passenger->getKey()] = $result;
            $totalFee += $result['cancellation_fee'];
            $totalRefund += $result['refund_amount'];
            $totalNonRefundable += $result['non_refundable_amount'];
        }

        return [
            'passengers' => $results,
            'cancellation_fee' => $totalFee,
            'refund_amount' => $totalRefund,
            'non_refundable_amount' => $totalNonRefundable,
        ];
    }

    private function calculateForPassenger(
        Booking $booking,
        BookingPassenger $passenger,
        bool $airlineInitiated,
        DateTimeInterface $policyEffectiveAt
    ): array
    {
        $fareItems = $passenger->bookingLegFares
            ->map(fn (BookingLegFare $fare): array => [
                'fare' => $fare->fare,
                'flight' => $fare->bookingLeg?->flight ?? $fare->fare?->flight ?? $booking->flight,
                'total' => $this->amountInCents((string) $fare->total_fare),
                'base' => $this->amountInCents((string) $fare->base_fare),
                'tax' => $this->amountInCents((string) $fare->tax_amount),
                'service' => $this->amountInCents((string) $fare->service_fee),
            ]);

        if ($fareItems->isEmpty()) {
            $fareItems = $passenger->bookingSeats
                ->whereNull('released_at')
                ->map(fn (BookingSeat $seat): array => [
                    'fare' => $seat->fare,
                    'flight' => $seat->flightSeat?->flight ?? $seat->fare?->flight ?? $booking->flight,
                    'total' => $this->amountInCents((string) $seat->base_fare)
                        + $this->amountInCents((string) $seat->tax_amount)
                        + $this->amountInCents((string) $seat->service_fee),
                    'base' => $this->amountInCents((string) $seat->base_fare),
                    'tax' => $this->amountInCents((string) $seat->tax_amount),
                    'service' => $this->amountInCents((string) $seat->service_fee),
                ]);
        }

        if ($fareItems->isEmpty()) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'A fare snapshot is missing for a selected passenger, so the cancellation cannot be priced.',
            ]);
        }

        $policiesByFlight = [];
        $snapshotLegs = [];
        $refundable = 0;
        $fee = 0;
        $totalPaid = 0;

        foreach ($fareItems as $item) {
            $fare = $item['fare'];
            $flight = $item['flight'];
            if ($fare === null || $flight === null || $flight->airline_id === null) {
                throw ValidationException::withMessages([
                    'passenger_ids' => 'A fare or airline reference is missing for a selected passenger.',
                ]);
            }

            $policy = $this->policies->applicable(
                (int) $flight->airline_id,
                (int) $fare->getKey(),
                $fare->seat_class_id === null ? null : (int) $fare->seat_class_id,
                (int) $booking->currency_id,
                $policyEffectiveAt
            );
            $this->assertPolicyAllowsCancellation(
                $policy,
                $fare,
                $flight,
                $booking,
                $airlineInitiated,
                $policyEffectiveAt
            );

            $fullAirlineRefund = $airlineInitiated && $policy->airline_initiated_full_refund;
            $base = $fullAirlineRefund || $policy->refundable_base_fare ? $item['base'] : 0;
            $tax = $fullAirlineRefund || $policy->refundable_taxes ? $item['tax'] : 0;
            $service = $fullAirlineRefund || $policy->refundable_service_fees ? $item['service'] : 0;
            $eligible = $base + $tax + $service;
            $legFee = $fullAirlineRefund
                ? 0
                : $this->feeForPolicy($policy, $eligible, (int) $booking->currency_id);
            $totalPaid += $item['total'];
            $refundable += $eligible;
            $fee += $legFee;
            $policiesByFlight[(int) $flight->getKey()] = $policy;
            $snapshotLegs[] = [
                'flight_id' => (int) $flight->getKey(),
                'flight_number' => $flight->flight_number,
                'departure_at' => $flight->departure_datetime?->toAtomString(),
                'fare_id' => (int) $fare->getKey(),
                'policy' => $this->policySnapshot($policy),
                'airline_initiated_full_refund' => $fullAirlineRefund,
                'refundable_base_fare' => $base,
                'refundable_taxes' => $tax,
                'refundable_service_fees' => $service,
                'cancellation_fee' => $legFee,
            ];
        }

        $seatFees = 0;
        foreach ($passenger->bookingSeats->whereNull('released_at') as $seat) {
            $flight = $seat->flightSeat?->flight ?? $seat->fare?->flight ?? $booking->flight;
            $policy = $flight ? ($policiesByFlight[(int) $flight->getKey()] ?? null) : null;
            $seatPrice = $this->amountInCents((string) $seat->seat_price);
            $totalPaid += $seatPrice;
            if (
                $policy !== null
                && (($airlineInitiated && $policy->airline_initiated_full_refund) || $policy->refundable_seat_fees)
            ) {
                $seatFees += $seatPrice;
            }
        }

        $addOnTotal = (int) round($passenger->bookingAddOns->sum(
            fn ($addOn): int => $this->amountInCents((string) $addOn->total_price)
        ));
        $totalPaid += $addOnTotal;
        $addOnsRefundable = $policiesByFlight !== []
            && collect($policiesByFlight)->every(
                fn (CancellationPolicy $policy): bool => ($airlineInitiated && $policy->airline_initiated_full_refund)
                    || $policy->refundable_add_ons
            );
        if ($addOnsRefundable) {
            $refundable += $addOnTotal;
        }
        $refundable += $seatFees;

        $refundable = min($refundable, $totalPaid);
        $fee = min($fee, $refundable);
        $refund = max(0, $refundable - $fee);
        $nonRefundable = max(0, $totalPaid - $refund);

        return [
            'cancellation_fee' => $fee,
            'refund_amount' => $refund,
            'non_refundable_amount' => $nonRefundable,
            'calculation_snapshot' => [
                'currency_id' => (int) $booking->currency_id,
                'legs' => $snapshotLegs,
                'refundable_seat_fees' => $seatFees,
                'add_ons_refundable' => $addOnsRefundable,
                'airline_initiated' => $airlineInitiated,
                'refundable_add_ons' => $addOnsRefundable ? $addOnTotal : 0,
                'total_eligible_before_fee' => $refundable,
                'total_paid' => $totalPaid,
                'cancellation_fee' => $fee,
                'refund_amount' => $refund,
                'non_refundable_amount' => $nonRefundable,
            ],
        ];
    }

    private function assertPolicyAllowsCancellation(
        ?CancellationPolicy $policy,
        Fare $fare,
        object $flight,
        Booking $booking,
        bool $airlineInitiated,
        DateTimeInterface $policyEffectiveAt
    ): void {
        if ($policy === null) {
            $airlineName = $flight->airline?->name ?: 'the selected airline';
            $fareType = $fare->seatClass?->label
                ?: $fare->seatClass?->value
                ?: 'selected fare type';

            throw ValidationException::withMessages([
                'passenger_ids' => "No current cancellation policy is available for {$airlineName} / {$fareType}. Your booking has not been changed. Please contact customer support.",
            ]);
        }

        if (
            $flight->departure_datetime === null
            || $flight->departure_datetime->getTimestamp() <= $policyEffectiveAt->getTimestamp()
        ) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'A booking cannot be cancelled after any selected flight has departed.',
            ]);
        }

        if (
            $policy->fee_type === 'fixed'
            && ! ($airlineInitiated && $policy->airline_initiated_full_refund)
            && $this->amountInCents((string) $policy->fee_amount) > 0
            && (
                $policy->currency_id === null
                || (int) $policy->currency_id !== (int) $booking->currency_id
            )
        ) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'A fixed-fee cancellation policy must use the booking currency.',
            ]);
        }

        $remainingSeconds = $flight->departure_datetime->getTimestamp() - $policyEffectiveAt->getTimestamp();
        if (! $airlineInitiated && $remainingSeconds < $policy->minimum_hours_before_departure * 3600) {
            throw ValidationException::withMessages([
                'passenger_ids' => 'The cancellation deadline for one or more selected flights has passed.',
            ]);
        }
    }

    private function feeForPolicy(
        CancellationPolicy $policy,
        int $eligibleCents,
        int $bookingCurrencyId
    ): int {
        if ($policy->fee_type === 'fixed') {
            if (
                $policy->currency_id !== null
                && (int) $policy->currency_id !== $bookingCurrencyId
            ) {
                return 0;
            }

            return min($eligibleCents, $this->amountInCents((string) $policy->fee_amount));
        }

        if ($policy->fee_type !== 'percentage') {
            throw ValidationException::withMessages([
                'passenger_ids' => 'An applicable cancellation policy has an unsupported fee type.',
            ]);
        }

        $percentageBasisPoints = $this->amountInCents((string) $policy->fee_amount);

        return min(
            $eligibleCents,
            (int) floor(($eligibleCents * $percentageBasisPoints + 5000) / 10000)
        );
    }

    private function policySnapshot(CancellationPolicy $policy): array
    {
        return [
            'id' => (int) $policy->getKey(),
            'minimum_hours_before_departure' => $policy->minimum_hours_before_departure,
            'refundable_base_fare' => $policy->refundable_base_fare,
            'refundable_taxes' => $policy->refundable_taxes,
            'refundable_service_fees' => $policy->refundable_service_fees,
            'refundable_seat_fees' => $policy->refundable_seat_fees,
            'refundable_add_ons' => $policy->refundable_add_ons,
            'airline_initiated_full_refund' => $policy->airline_initiated_full_refund,
            'fee_type' => $policy->fee_type,
            'fee_amount' => (string) $policy->fee_amount,
            'currency_id' => $policy->currency_id,
        ];
    }

    private function amountInCents(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return (int) $whole * 100 + (int) substr(str_pad($fraction, 2, '0'), 0, 2);
    }
}
