<?php

namespace App\Services;

use App\Contracts\BookingLegFareInterface;
use App\Contracts\FlightSeatInterface;
use App\Contracts\SeatHoldInterface;
use App\Models\Booking;
use App\Models\BookingLeg;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Models\Fare;
use App\Models\FlightSeat;
use App\Models\SeatHold;
use App\Models\SeatRule;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerSeatSelection
{
    private const HOLD_DURATION_MINUTES = 2;
    private const LAYOUT_COLUMNS = ['A', 'B', 'C'];
    private const BUSINESS_LAYOUT_COLUMNS = ['A', 'B', 'C', 'D'];
    private const BUSINESS_LAYOUT_ROWS = [1, 2, 3, 4, 5];
    private ?array $seatRulesByClass = null;

    public function __construct(
        private CustomerBookingAccess $bookingAccess,
        private BookingLegs $bookingLegs,
        private BookingLegFareInterface $bookingLegFares,
        private BookingSeats $bookingSeats,
        private FlightSeatInterface $flightSeats,
        private SeatHoldInterface $seatHolds,
        private Bookings $bookingService
    ) {}

    public function canAccessBooking(?User $user, int $bookingId, ?string $guestToken = null): bool
    {
        return $this->bookingAccess->canAccess($user, $bookingId, $guestToken);
    }

    public function expireSeatHoldsIfExpired(
        ?User $user,
        int $bookingId,
        ?string $guestToken = null
    ): array
    {
        return DB::transaction(function () use ($user, $bookingId, $guestToken): array {
            $booking = $this->findCustomerBooking($user, $bookingId, $guestToken, true);

            if (! $this->bookingCanExpireSeatHolds($booking)) {
                return ['status' => 'protected'];
            }

            $releasedCount = $this->releaseExpiredHoldsForBooking($booking);

            if ($releasedCount > 0) {
                return ['status' => 'expired'];
            }

            $holds = $this->seatHolds->forBooking($bookingId);
            $activeHold = $holds->first(fn (SeatHold $hold): bool => $hold->expires_at->isFuture());

            if ($activeHold !== null) {
                return [
                    'status' => 'active',
                    'expiresAt' => $holds
                        ->filter(fn (SeatHold $hold): bool => $hold->expires_at->isFuture())
                        ->min(fn (SeatHold $hold): int => $hold->expires_at->getTimestamp()) * 1000,
                ];
            }

            $hasAssignedSeats = BookingSeat::query()
                ->whereIn('booking_passenger_id', $booking->passengers->modelKeys())
                ->whereNull('released_at')
                ->exists();

            return ['status' => $hasAssignedSeats ? 'protected' : 'expired'];
        }, 3);
    }

    public function expireExpiredSeatHolds(): int
    {
        $bookingIds = DB::table('seat_holds')
            ->join('booking_passengers', 'seat_holds.booking_passenger_id', '=', 'booking_passengers.id')
            ->whereNotNull('seat_holds.booking_passenger_id')
            ->where('seat_holds.expires_at', '<=', now())
            ->distinct()
            ->orderBy('booking_passengers.booking_id')
            ->pluck('booking_passengers.booking_id');
        $releasedCount = 0;

        foreach ($bookingIds as $bookingId) {
            $releasedCount += DB::transaction(function () use ($bookingId): int {
                $booking = Booking::query()
                    ->with('status.category')
                    ->whereKey($bookingId)
                    ->lockForUpdate()
                    ->first();

                if (! $booking || ! $this->bookingCanExpireSeatHolds($booking)) {
                    return 0;
                }

                return $this->releaseExpiredHoldsForBooking($booking);
            }, 3);
        }

        return $releasedCount;
    }

    public function pageData(?User $user, int $bookingId, ?string $guestToken = null): array
    {
        $booking = $this->findCustomerBooking($user, $bookingId, $guestToken);
        $this->assertBookingEditable($booking);
        $legs = $this->bookingLegs->forBooking($booking);
        $passengers = $booking->passengers;

        if ($legs->isEmpty() || $passengers->isEmpty()) {
            throw ValidationException::withMessages([
                'booking' => 'The booking must have itinerary legs and passengers before seats can be selected.',
            ]);
        }

        $outboundLeg = $legs->firstWhere('direction', 'outbound');
        $returnLeg = $legs->firstWhere('direction', 'return');
        $legFares = $this->bookingLegFares->forBooking($bookingId);
        $legFares->loadMissing('fare.seatClass');
        $outboundFare = $outboundLeg
            ? $legFares->firstWhere('booking_leg_id', $outboundLeg->getKey())?->fare
            : null;
        $cabin = $outboundFare?->seatClass?->key;

        if (! $outboundLeg || ! $cabin) {
            throw ValidationException::withMessages([
                'booking' => 'The booking flight and cabin details are required to edit passenger details.',
            ]);
        }

        $passengerDetailsParams = [
            'from' => $outboundLeg->flight->departureAirport->airport_code,
            'to' => $outboundLeg->flight->arrivalAirport->airport_code,
            'depart_date' => $outboundLeg->flight->departure_datetime->toDateString(),
        ];

        if ($returnLeg) {
            $passengerDetailsParams['return_date'] = $returnLeg->flight->departure_datetime->toDateString();
        }

        $passengerDetailsParams = array_merge($passengerDetailsParams, [
            'trip_type' => $returnLeg ? 'round_trip' : 'one_way',
            'adults' => $passengers->where('passenger_type', 'adult')->count(),
            'children' => $passengers->where('passenger_type', 'child')->count(),
            'infants' => $passengers->where('passenger_type', 'infant')->count(),
            'cabin' => $cabin,
            'booking_id' => $booking->getKey(),
            'outbound_flight_id' => $outboundLeg->flight_id,
        ]);

        if ($returnLeg) {
            $passengerDetailsParams['return_flight_id'] = $returnLeg->flight_id;
        }

        $fareSnapshots = $this->fareSnapshotMap($legFares);
        $allHolds = $this->seatHolds->forBooking($bookingId);
        $currentHolds = $allHolds->filter(fn (SeatHold $hold): bool => $hold->expires_at->isFuture());
        $selectedByLegAndPassenger = [];
        $legsByFlightId = [];

        foreach ($legs as $leg) {
            $legsByFlightId[(int) $leg->flight_id] = $leg;
        }

        foreach ($currentHolds as $hold) {
            $leg = $legsByFlightId[(int) $hold->flightSeat->flight_id] ?? null;

            if ($leg === null || $hold->bookingPassenger === null) {
                continue;
            }

            $selectedByLegAndPassenger[$leg->getKey()][$hold->booking_passenger_id] = [
                'id' => $hold->flight_seat_id,
                'label' => $hold->flightSeat->aircraftSeat->seat_number,
                'price' => (string) $hold->seat_price,
            ];
        }

        $seatMaps = [];

        foreach ($legs as $leg) {
            $this->assertLegSelectable($leg);
            $seats = $this->flightSeats->forCustomerSeatMap((int) $leg->flight_id);

            foreach ($seats as $seat) {
                $this->decorateSeat(
                    $seat,
                    $booking,
                    $leg,
                    $passengers,
                    $fareSnapshots
                );
            }

            $legCabin = $legFares
                ->firstWhere('booking_leg_id', $leg->getKey())
                ?->fare
                ?->seatClass
                ?->key;
            $isFirstClass = $this->isFirstClassCabin($legCabin);
            $isBusinessClass = $this->isBusinessCabin($legCabin);
            $rows = $this->layoutRows($seats, $legCabin);

            $seatMaps[$leg->getKey()] = [
                'leg' => $leg,
                'rows' => $rows,
                'columns' => $isFirstClass
                    ? array_values(self::LAYOUT_COLUMNS)
                    : ($isBusinessClass
                        ? array_values(self::BUSINESS_LAYOUT_COLUMNS)
                        : $rows
                        ->flatMap(fn (array $row) => $row['seats']->map(
                            fn (array $entry) => $entry['column']
                        ))
                        ->filter()
                        ->unique()
                        ->sort()
                        ->values()
                        ->all()),
                'is_first_class' => $isFirstClass,
                'is_business_class' => $isBusinessClass,
            ];
        }

        return [
            'booking' => $booking,
            'legs' => $legs,
            'passengers' => $passengers,
            'seatMaps' => $seatMaps,
            'initialSelections' => $selectedByLegAndPassenger,
            'passengerDetailsParams' => $passengerDetailsParams,
            'seatHoldExpiresAt' => $currentHolds->isNotEmpty()
                ? $currentHolds->min(fn (SeatHold $hold): int => $hold->expires_at->getTimestamp()) * 1000
                : null,
        ];
    }

    private function layoutRows(Collection $seats, ?string $cabin): Collection
    {
        if ($this->isBusinessCabin($cabin)) {
            $seats = $seats->filter(
                fn (FlightSeat $seat): bool => $this->isBusinessCabin(
                    $seat->aircraftSeat->seatClass?->key
                )
            );

            return collect(self::BUSINESS_LAYOUT_ROWS)
                ->map(function (int $rowNumber) use ($seats): array {
                    $rowSeats = collect(self::BUSINESS_LAYOUT_COLUMNS)
                        ->map(function (string $column) use ($seats, $rowNumber): array {
                            $seat = $seats->first(function (FlightSeat $seat) use ($rowNumber, $column): bool {
                                $seatRow = $seat->aircraftSeat->row_number
                                    ?? (int) preg_replace('/[A-Z]+$/', '', $seat->aircraftSeat->seat_number);
                                $seatColumn = strtoupper((string) (
                                    $seat->aircraftSeat->seat_column
                                    ?: preg_replace('/^\d+/', '', $seat->aircraftSeat->seat_number)
                                ));

                                return (int) $seatRow === $rowNumber && $seatColumn === $column;
                            });

                            return [
                                'seat' => $seat,
                                'column' => $column,
                            ];
                        })
                        ->values();

                    return [
                        'number' => $rowNumber,
                        'seats' => $rowSeats,
                    ];
                })
                ->values();
        }

        if ($this->isFirstClassCabin($cabin)) {
            $seats = $seats->filter(
                fn (FlightSeat $seat): bool => $this->isFirstClassCabin(
                    $seat->aircraftSeat->seatClass?->key
                )
            );
        }

        return $seats
            ->sortBy(fn (FlightSeat $seat): string => \sprintf(
                '%08d-%s-%s',
                $seat->aircraftSeat->row_number ?? 0,
                $seat->aircraftSeat->seat_column ?? '',
                $seat->aircraftSeat->seat_number
            ))
            ->groupBy(fn (FlightSeat $seat): int => (int) ($seat->aircraftSeat->row_number ?? 0))
            ->map(fn (Collection $rowSeats, int $rowNumber): array => [
                'number' => $rowNumber > 0 ? $rowNumber : '—',
                'seats' => $rowSeats
                    ->map(fn (FlightSeat $seat): array => [
                        'seat' => $seat,
                        'column' => strtoupper((string) (
                            $seat->aircraftSeat->seat_column
                            ?: preg_replace('/^\d+/', '', $seat->aircraftSeat->seat_number)
                        )),
                    ])
                    ->values(),
            ])
            ->values();
    }

    private function isFirstClassCabin(?string $cabin): bool
    {
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/', '', (string) $cabin));

        return \in_array($normalized, ['first', 'firstclass'], true);
    }

    private function isBusinessCabin(?string $cabin): bool
    {
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/', '', (string) $cabin));

        return \in_array($normalized, ['business', 'businessclass'], true);
    }

    public function saveSelection(?User $user, int $bookingId, array $selections, ?string $guestToken = null): Booking
    {
        return DB::transaction(function () use ($user, $bookingId, $selections, $guestToken): Booking {
            $booking = $this->findCustomerBooking($user, $bookingId, $guestToken, true);
            $this->assertBookingEditable($booking);
            $legs = $this->bookingLegs->forBooking($booking);
            $passengers = $booking->passengers;

            if ($legs->isEmpty() || $passengers->isEmpty()) {
                throw ValidationException::withMessages([
                    'booking' => 'The booking must have itinerary legs and passengers before seats can be selected.',
                ]);
            }

            foreach ($legs as $leg) {
                $this->assertLegSelectable($leg);
            }

            $legsById = $legs->keyBy(fn (BookingLeg $leg): int => (int) $leg->getKey());
            $passengersById = $passengers->keyBy(
                fn (BookingPassenger $passenger): int => (int) $passenger->getKey()
            );
            $fareSnapshots = $this->fareSnapshotMap(
                $this->bookingLegFares->forBooking($bookingId)
            );
            $requestedSeats = $this->normalizeSelections(
                $selections,
                $legsById,
                $passengersById
            );
            $this->assertExactPassengerSelections(
                $requestedSeats,
                $legsById,
                $passengersById
            );

            $currentHolds = $this->seatHolds->forBooking($bookingId);
            $seatIdsToLock = $currentHolds->pluck('flight_seat_id')
                ->merge(collect($requestedSeats)->pluck('flight_seat_id'))
                ->unique()
                ->sort()
                ->values();
            $lockedFlightSeats = [];

            foreach ($seatIdsToLock as $seatId) {
                $lockedFlightSeats[(int) $seatId] = $this->flightSeats->findForCustomerSelection((int) $seatId);
            }

            $this->seatHolds->deleteForBooking($bookingId);
            $selectedFlightSeatIds = [];
            $expiresAt = now()->addMinutes(self::HOLD_DURATION_MINUTES);

            foreach ($requestedSeats as $selection) {
                /** @var BookingLeg $leg */
                $leg = $selection['leg'];
                /** @var BookingPassenger $passenger */
                $passenger = $selection['passenger'];
                $flightSeatId = $selection['flight_seat_id'];

                if (isset($selectedFlightSeatIds[$flightSeatId])) {
                    throw ValidationException::withMessages([
                        'selections' => 'A flight seat can only be assigned to one passenger.',
                    ]);
                }
                $selectedFlightSeatIds[$flightSeatId] = true;

                $flightSeat = $lockedFlightSeats[$flightSeatId] ?? null;

                if (! $flightSeat || (int) $flightSeat->flight_id !== (int) $leg->flight_id) {
                    throw ValidationException::withMessages([
                        'selections' => 'Each selected seat must belong to its booking itinerary leg.',
                    ]);
                }

                $this->assertFlightSeatSelectable($flightSeat, $booking, $leg);
                $fare = $this->fareForSeat($flightSeat, $booking);
                $snapshot = $fareSnapshots[$leg->getKey()][$passenger->getKey()] ?? null;

                if ($fare === null || ! $snapshot) {
                    throw ValidationException::withMessages([
                        'selections' => 'The selected seat has no active fare for this booking passenger.',
                    ]);
                }

                $existingHold = $this->seatHolds->findForFlightSeatForUpdate($flightSeatId);

                if ($existingHold && $existingHold->expires_at->isFuture()) {
                    $holdBookingId = $existingHold->bookingPassenger?->booking_id;

                    if (
                        (int) $holdBookingId !== $bookingId
                    ) {
                        throw ValidationException::withMessages([
                            'selections' => 'One of the selected seats is currently held by another booking.',
                        ]);
                    }
                }

                $seatPriceCents = max(
                    0,
                    $this->amountInCents($fare->total_fare)
                        - $this->amountInCents($snapshot->total_fare)
                );
                $holdData = [
                    'flight_seat_id' => $flightSeat->getKey(),
                    'user_id' => $user?->getKey(),
                    'booking_passenger_id' => $passenger->getKey(),
                    'fare_id' => $fare->getKey(),
                    'currency_id' => $fare->currency_id,
                    'base_fare' => $fare->base_fare,
                    'tax_amount' => $fare->tax_amount,
                    'service_fee' => $fare->service_fee,
                    'seat_price' => $this->formatAmount($seatPriceCents),
                    'expires_at' => $expiresAt,
                ];

                if ($existingHold) {
                    $this->seatHolds->update((int) $existingHold->getKey(), $holdData);
                } else {
                    $this->seatHolds->create($holdData);
                }
            }

            return $this->bookingService->refreshTotalAmount($booking);
        });
    }

    public function reserveSeatsForPayment(User $user, int $bookingId): void
    {
        DB::transaction(function () use ($user, $bookingId): void {
            $booking = $this->findCustomerBooking($user, $bookingId, null, true);
            $this->assertBookingEditable($booking);
            $this->bookingSeats->validateSeatHoldsForPayment($booking);
        });
    }

    private function findCustomerBooking(
        ?User $user,
        int $bookingId,
        ?string $guestToken = null,
        bool $lockForUpdate = false
    ): Booking
    {
        $booking = $this->bookingAccess->find($user, $bookingId, $guestToken, $lockForUpdate);

        if (! $booking) {
            throw (new ModelNotFoundException)->setModel(Booking::class, [$bookingId]);
        }

        return $booking;
    }

    private function bookingCanExpireSeatHolds(Booking $booking): bool
    {
        $booking->loadMissing('status.category');

        return $booking->status?->key === 'pending'
            && $booking->status?->category?->key === 'booking-status'
            && ! $booking->payments()->exists();
    }

    private function releaseExpiredHoldsForBooking(Booking $booking): int
    {
        $passengerIds = $booking->passengers->modelKeys();
        $candidateHolds = SeatHold::query()
            ->whereIn('booking_passenger_id', $passengerIds)
            ->orderBy('flight_seat_id')
            ->get(['id', 'flight_seat_id', 'expires_at']);
        $expiredHoldIds = $candidateHolds
            ->filter(fn (SeatHold $hold): bool => ! $hold->expires_at->isFuture())
            ->pluck('id');

        if ($expiredHoldIds->isEmpty()) {
            return 0;
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, FlightSeat> $lockedFlightSeats */
        $lockedFlightSeats = FlightSeat::query()
            ->with('status.category')
            ->whereIn(
                'id',
                $candidateHolds->whereIn('id', $expiredHoldIds->all())->pluck('flight_seat_id')->unique()
            )
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
        $flightSeats = $lockedFlightSeats->keyBy(
            fn (FlightSeat $flightSeat): int => (int) $flightSeat->getKey()
        );
        $expiredHolds = SeatHold::query()
            ->whereIn('id', $expiredHoldIds)
            ->whereIn('booking_passenger_id', $passengerIds)
            ->where('expires_at', '<=', now())
            ->orderBy('flight_seat_id')
            ->lockForUpdate()
            ->get();

        if ($expiredHolds->isEmpty() || ! $this->bookingCanExpireSeatHolds($booking)) {
            return 0;
        }

        foreach ($expiredHolds as $hold) {
            $hold->delete();
        }

        foreach ($expiredHolds->pluck('flight_seat_id')->unique() as $flightSeatId) {
            $flightSeat = $flightSeats->get((int) $flightSeatId);

            if ($flightSeat !== null) {
                $this->bookingSeats->restoreFlightSeatIfUnreserved($flightSeat);
            }
        }

        $this->bookingService->refreshTotalAmount($booking);

        return $expiredHolds->count();
    }

    private function assertBookingEditable(Booking $booking): void
    {
        if (
            $booking->status?->key !== 'pending'
            || $booking->status?->category?->key !== 'booking-status'
            || $booking->payments->isNotEmpty()
        ) {
            throw ValidationException::withMessages([
                'booking' => 'Seats can only be selected for an unpaid pending booking.',
            ]);
        }
    }

    private function assertLegSelectable(BookingLeg $leg): void
    {
        $flight = $leg->flight;

        if (
            ! $flight
            || ! $flight->departure_datetime->isFuture()
            || $flight->status?->key !== 'scheduled'
            || ! $flight->status?->is_active
            || $flight->status?->category?->key !== 'flight-status'
        ) {
            throw ValidationException::withMessages([
                'booking' => 'Seats can only be selected for upcoming scheduled flights.',
            ]);
        }
    }

    private function assertFlightSeatSelectable(
        FlightSeat $flightSeat,
        Booking $booking,
        BookingLeg $leg
    ): void {
        $status = $flightSeat->status;

        if (
            ! $flightSeat->aircraftSeat
            || ! $flightSeat->aircraftSeat->is_active
            || ! $status
            || ! $status->is_active
            || $status->key !== 'available'
            || $status->category?->key !== 'flight-seat-status'
            || $flightSeat->bookingSeats->isNotEmpty()
            || ! $this->seatCompliesWithRules($flightSeat)
        ) {
            throw ValidationException::withMessages([
                'selections' => 'A selected seat is no longer available.',
            ]);
        }

        if ((int) $flightSeat->flight_id !== (int) $leg->flight_id) {
            throw ValidationException::withMessages([
                'selections' => 'Each selected seat must belong to its booking itinerary leg.',
            ]);
        }

        if ((int) $booking->currency_id < 1) {
            throw ValidationException::withMessages([
                'booking' => 'The booking must have a valid fare currency before seats can be selected.',
            ]);
        }
    }

    private function fareForSeat(FlightSeat $flightSeat, Booking $booking): ?Fare
    {
        $seatClass = $flightSeat->aircraftSeat->seatClass;

        if (
            ! $seatClass
            || ! $seatClass->is_active
            || $seatClass->category?->key !== 'seat-class'
        ) {
            return null;
        }

        /** @var Fare|null $fare */
        $fare = $flightSeat->flight->fares->first(
            fn (Fare $candidate): bool => $candidate->is_active
                && (int) $candidate->seat_class_id === (int) $seatClass->getKey()
                && (int) $candidate->currency_id === (int) $booking->currency_id
                && $candidate->currency?->is_active
                && $candidate->currency?->category?->key === 'currency'
        );

        return $fare;
    }

    private function decorateSeat(
        FlightSeat $flightSeat,
        Booking $booking,
        BookingLeg $leg,
        Collection $passengers,
        array $fareSnapshots
    ): void {
        $fare = $this->fareForSeat($flightSeat, $booking);
        $hold = $flightSeat->seatHold;
        $activeHold = $hold !== null && $hold->expires_at->isFuture();
        $holdBookingId = $hold?->bookingPassenger?->booking_id;
        $isCurrentBookingHold = $activeHold && (int) $holdBookingId === (int) $booking->getKey();
        $available = $flightSeat->status?->key === 'available'
            && $flightSeat->status?->is_active
            && $flightSeat->status?->category?->key === 'flight-seat-status'
            && $flightSeat->aircraftSeat?->is_active
            && $flightSeat->bookingSeats->isEmpty()
            && $this->seatCompliesWithRules($flightSeat)
            && (! $activeHold || $isCurrentBookingHold)
            && $fare !== null;
        $seatPrices = [];

        if ($fare !== null) {
            foreach ($passengers as $passenger) {
                $snapshot = $fareSnapshots[$leg->getKey()][$passenger->getKey()] ?? null;
                $seatPrices[$passenger->getKey()] = $snapshot
                    ? $this->formatAmount(max(
                        0,
                        $this->amountInCents($fare->total_fare)
                            - $this->amountInCents($snapshot->total_fare)
                    ))
                    : null;
            }
        }

        $flightSeat->setAttribute('customer_selectable', $available);
        $flightSeat->setAttribute(
            'customer_hold_passenger_id',
            $isCurrentBookingHold ? $hold->booking_passenger_id : null
        );
        $flightSeat->setAttribute('customer_seat_prices', $seatPrices);
    }

    private function seatCompliesWithRules(FlightSeat $flightSeat): bool
    {
        $seat = $flightSeat->aircraftSeat;
        if (! $seat) return false;
        $classId = (int) $seat->seat_class_id;
        $this->seatRulesByClass ??= SeatRule::query()->get()->groupBy('seat_class_id')->all();
        $rules = $this->seatRulesByClass[$classId] ?? collect();
        if ($rules->isEmpty()) return true;

        $typeKey = $seat->seatType?->key;
        $conditionType = match ($typeKey) {
            'window' => 'Window Seats',
            'aisle' => 'Aisle Seats',
            'exit-row' => 'Exit Row Seats',
            default => null,
        };
        $matches = fn ($rule): bool => $conditionType !== null
            && in_array($conditionType, $rule->conditions ?? [], true);
        $allowRules = $rules->where('action', 'Allow');
        if ($allowRules->isNotEmpty() && ! $allowRules->contains($matches)) return false;
        return ! $rules->where('action', 'Restrict')->contains($matches);
    }

    private function fareSnapshotMap(Collection $fareSnapshots): array
    {
        $map = [];

        foreach ($fareSnapshots as $snapshot) {
            $map[$snapshot->booking_leg_id][$snapshot->booking_passenger_id] = $snapshot;
        }

        return $map;
    }

    private function normalizeSelections(
        array $selections,
        Collection $legsById,
        Collection $passengersById
    ): array {
        $normalized = [];

        foreach ($selections as $legId => $passengerSelections) {
            $leg = $legsById->get((int) $legId);

            if (! $leg || ! \is_array($passengerSelections)) {
                throw ValidationException::withMessages([
                    'selections' => 'Choose seats only for passengers and itinerary legs in this booking.',
                ]);
            }

            foreach ($passengerSelections as $passengerId => $flightSeatId) {
                if ($flightSeatId === null || $flightSeatId === '') {
                    continue;
                }

                $passenger = $passengersById->get((int) $passengerId);
                $seatId = filter_var($flightSeatId, FILTER_VALIDATE_INT);

                if (! $passenger || $seatId === false || $seatId < 1) {
                    throw ValidationException::withMessages([
                        'selections' => 'Choose seats only for passengers and itinerary legs in this booking.',
                    ]);
                }

                $normalized[] = [
                    'leg' => $leg,
                    'passenger' => $passenger,
                    'flight_seat_id' => $seatId,
                ];
            }
        }

        return $normalized;
    }

    private function assertExactPassengerSelections(
        array $requestedSeats,
        Collection $legsById,
        Collection $passengersById
    ): void {
        $passengerCount = $passengersById->count();

        foreach ($legsById as $legId => $leg) {
            $selectedPassengerIds = collect($requestedSeats)
                ->filter(fn (array $selection): bool => (int) $selection['leg']->getKey() === (int) $legId)
                ->pluck('passenger')
                ->map(fn (BookingPassenger $passenger): int => (int) $passenger->getKey());

            if (
                $selectedPassengerIds->count() !== $passengerCount
                || $selectedPassengerIds->unique()->count() !== $passengerCount
            ) {
                throw ValidationException::withMessages([
                    'selections' => "Select exactly {$passengerCount} seats for every itinerary leg.",
                ]);
            }
        }
    }

    private function amountInCents(int|float|string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');

        return (int) $whole * 100 + (int) substr(str_pad($fraction, 2, '0'), 0, 2);
    }

    private function formatAmount(int $amountInCents): string
    {
        return \sprintf(
            '%d.%02d',
            intdiv($amountInCents, 100),
            $amountInCents % 100
        );
    }
}
