<?php

namespace App\Services;

use App\Contracts\BookingSeatInterface;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\MasterDataItem;
use App\Models\SeatHold;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingSeats extends Common
{
    public function __construct(
        BookingSeatInterface $bookingSeats,
        private Bookings $bookings,
        private BookingLegs $bookingLegs,
        private BookingLegFares $bookingLegFares
    ) {
        parent::__construct($bookingSeats);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'passenger.booking:id,flight_id,booking_reference,pnr',
            'passenger.booking.flight:id,flight_number',
            'flightSeat.flight:id,flight_number,departure_datetime',
            'flightSeat.aircraftSeat:id,seat_class_id,seat_number',
            'flightSeat.aircraftSeat.seatClass:id,value,label',
            'fare.seatClass:id,value,label',
            'currency:id,value,label',
            'ticket.ticketStatus:id,value,label',
        ]);

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'flight_id' => ['nullable', 'integer', 'exists:flights,id'],
            'booking_passenger_id' => ['nullable', 'integer', 'exists:booking_passengers,id'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->whereHas('passenger', fn (Builder $passengerQuery) => $passengerQuery
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn (Builder $bookingQuery) => $bookingQuery
                        ->where('booking_reference', 'like', "%{$search}%")
                        ->orWhere('pnr', 'like', "%{$search}%")))
                    ->orWhereHas('flightSeat', fn (Builder $seatQuery) => $seatQuery
                        ->whereHas('flight', fn (Builder $flightQuery) => $flightQuery
                            ->where('flight_number', 'like', "%{$search}%"))
                        ->orWhereHas('aircraftSeat', fn (Builder $aircraftSeatQuery) => $aircraftSeatQuery
                            ->where('seat_number', 'like', "%{$search}%")))
                    ->orWhereHas('ticket', fn (Builder $ticketQuery) => $ticketQuery
                        ->where('ticket_number', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['booking_id'])) {
            $query->whereHas('passenger', fn (Builder $passengerQuery) => $passengerQuery
                ->where('booking_id', $filters['booking_id']));
        }

        if (! empty($filters['flight_id'])) {
            $query->whereHas('flightSeat', fn (Builder $seatQuery) => $seatQuery
                ->where('flight_id', $filters['flight_id']));
        }

        if (! empty($filters['booking_passenger_id'])) {
            $query->where('booking_passenger_id', $filters['booking_passenger_id']);
        }

        return $query->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function getIndexData(): array
    {
        return [
            'flights' => $this->flightOptions(),
            'passengers' => $this->passengerOptions(request()->integer('booking_id') ?: null),
        ];
    }

    public function getFormData(
        ?BookingSeat $bookingSeat = null,
        ?int $selectedPassengerId = null,
        ?int $bookingId = null
    ): array
    {
        $selectedPassengerId = $bookingSeat?->booking_passenger_id ?? $selectedPassengerId;
        $bookingId = $bookingSeat?->passenger?->booking_id ?? $bookingId;
        if ($bookingId === null && $selectedPassengerId !== null) {
            $bookingId = BookingPassenger::query()->whereKey($selectedPassengerId)->value('booking_id');
        }

        return [
            'passengers' => $this->passengerOptions($bookingId),
            'selectedPassengerId' => $selectedPassengerId,
            'bookingId' => $bookingId,
            'flightSeats' => $this->flightSeatOptions($bookingSeat, $selectedPassengerId),
            'fares' => $this->fareOptions($bookingSeat, $selectedPassengerId),
        ];
    }

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $references = $this->resolveReferences($data);
            $data = $this->applyFareAmounts(
                $data,
                $references['fare'],
                $references['passenger']
            );
            $bookingSeat = parent::create($data);

            $this->consumeSeatHold($references['flightSeat']);
            $this->setFlightSeatStatus($references['flightSeat'], 'booked');
            $this->refreshBookingTotal($references['booking']);

            return $bookingSeat;
        });
    }

    public function validateSeatHoldsForPayment(Booking $booking): void
    {
        $this->processSeatHoldsForPayment($booking, false);
    }

    public function confirmSeatHoldsForPayment(Booking $booking): void
    {
        $this->processSeatHoldsForPayment($booking, true);
    }

    public function restoreFlightSeatIfUnreserved(FlightSeat $flightSeat): void
    {
        if (
            $flightSeat->status?->key !== 'held'
            || $flightSeat->status?->category?->key !== 'flight-seat-status'
            || $flightSeat->bookingSeats()->exists()
            || $flightSeat->seatHold()->where('expires_at', '>', now())->exists()
        ) {
            return;
        }

        $this->setFlightSeatStatus($flightSeat, 'available');
    }

    public function releaseForPassengers(array $passengerIds): void
    {
        DB::transaction(function () use ($passengerIds): void {
            $flightSeatIds = BookingSeat::query()
                ->whereIn('booking_passenger_id', $passengerIds)
                ->whereNull('released_at')
                ->orderBy('flight_seat_id')
                ->pluck('flight_seat_id')
                ->unique()
                ->all();
            $holdFlightSeatIds = SeatHold::query()
                ->whereIn('booking_passenger_id', $passengerIds)
                ->pluck('flight_seat_id')
                ->all();
            $flightSeatIds = array_values(array_unique(array_merge($flightSeatIds, $holdFlightSeatIds)));

            $flightSeats = FlightSeat::query()
                ->whereIn('id', $flightSeatIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $bookingSeats = BookingSeat::query()
                ->whereIn('booking_passenger_id', $passengerIds)
                ->whereNull('released_at')
                ->orderBy('flight_seat_id')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            foreach ($bookingSeats as $bookingSeat) {
                $bookingSeat->forceFill(['released_at' => now()])->save();
            }

            SeatHold::query()->whereIn('booking_passenger_id', $passengerIds)->delete();

            foreach ($flightSeats as $flightSeat) {
                if (
                    ! $flightSeat->bookingSeats()->exists()
                    && ! $flightSeat->seatHold()->where('expires_at', '>', now())->exists()
                ) {
                    $this->setFlightSeatStatus($flightSeat, 'available');
                }
            }
        }, 3);
    }

    private function processSeatHoldsForPayment(Booking $booking, bool $confirm): void
    {
        $booking->loadMissing(['passengers', 'status.category']);

        if (
            $booking->status?->key !== 'pending'
            || $booking->status?->category?->key !== 'booking-status'
            || $booking->payments()->exists()
        ) {
            throw ValidationException::withMessages([
                'booking' => 'Seat reservations can only be paid for on an unpaid pending booking.',
            ]);
        }

        $legs = $this->bookingLegs->forBooking($booking);
        $passengers = $booking->passengers;

        if ($legs->isEmpty() || $passengers->isEmpty()) {
            throw ValidationException::withMessages([
                'seats' => 'This booking has no passenger seat assignments. Select seats again before payment.',
            ]);
        }

        $passengerIds = $passengers->modelKeys();
        $seatIds = SeatHold::query()
            ->whereIn('booking_passenger_id', $passengerIds)
            ->pluck('flight_seat_id')
            ->merge(BookingSeat::query()
                ->whereIn('booking_passenger_id', $passengerIds)
                ->whereNull('released_at')
                ->pluck('flight_seat_id'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        if ($seatIds === []) {
            throw ValidationException::withMessages([
                $confirm ? 'seat_hold_expired' : 'seats' => $confirm
                    ? 'Your seat selection has expired. Select seats again before payment.'
                    : 'This booking has no passenger seat assignments. Select seats again before payment.',
            ]);
        }

        $flightSeats = FlightSeat::query()
            ->with('status.category')
            ->whereIn('id', $seatIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy(fn (FlightSeat $seat): int => (int) $seat->getKey());

        $assignments = BookingSeat::query()
            ->with(['passenger:id,booking_id', 'flightSeat:id,flight_id'])
            ->whereIn('booking_passenger_id', $passengerIds)
            ->whereNull('released_at')
            ->orderBy('flight_seat_id')
            ->lockForUpdate()
            ->get();
        $holds = SeatHold::query()
            ->with(['bookingPassenger:id,booking_id', 'flightSeat:id,flight_id'])
            ->whereIn('flight_seat_id', $seatIds)
            ->orderBy('flight_seat_id')
            ->lockForUpdate()
            ->get();

        $holdsToConfirm = [];

        foreach ($legs as $leg) {
            foreach ($passengers as $passenger) {
                $assignment = $assignments->first(
                    fn (BookingSeat $seat): bool => (int) $seat->booking_passenger_id === (int) $passenger->getKey()
                        && (int) $seat->flightSeat?->flight_id === (int) $leg->flight_id
                );
                $hold = $holds->first(
                    fn (SeatHold $seatHold): bool => (int) $seatHold->booking_passenger_id === (int) $passenger->getKey()
                        && (int) $seatHold->bookingPassenger?->booking_id === (int) $booking->getKey()
                        && (int) $seatHold->flightSeat?->flight_id === (int) $leg->flight_id
                );

                if ($assignment !== null) {
                    if ($confirm && $hold !== null) {
                        $hold->delete();
                    }

                    continue;
                }

                if ($hold === null) {
                    throw ValidationException::withMessages([
                        $confirm || $holds->isNotEmpty() ? 'seat_hold_expired' : 'seats' =>
                            'Your selected seats are no longer reserved. Please select your seats again to continue your booking.',
                    ]);
                }

                $flightSeat = $flightSeats->get((int) $hold->flight_seat_id);
                $hasAssignment = $assignments->contains(
                    fn (BookingSeat $seat): bool => (int) $seat->flight_seat_id === (int) $hold->flight_seat_id
                );

                if (
                    ! $flightSeat
                    || (int) $flightSeat->flight_id !== (int) $leg->flight_id
                    || $flightSeat->status?->key !== 'available'
                    || ! $flightSeat->status?->is_active
                    || $flightSeat->status?->category?->key !== 'flight-seat-status'
                    || $hasAssignment
                ) {
                    throw ValidationException::withMessages([
                        'seats' => 'One of your selected seats is no longer available. Select seats again before payment.',
                    ]);
                }

                if (! $hold->expires_at->isFuture()) {
                    throw ValidationException::withMessages([
                        'seat_hold_expired' => 'Your selected seats are no longer reserved. Please select your seats again to continue your booking.',
                    ]);
                }

                $holdsToConfirm[] = [$hold, $flightSeat];
            }
        }

        if (! $confirm) {
            return;
        }

        foreach ($holdsToConfirm as [$hold, $flightSeat]) {
            $this->repository->create([
                'booking_passenger_id' => $hold->booking_passenger_id,
                'flight_seat_id' => $hold->flight_seat_id,
                'fare_id' => $hold->fare_id,
                'currency_id' => $hold->currency_id,
                'base_fare' => $hold->base_fare,
                'tax_amount' => $hold->tax_amount,
                'service_fee' => $hold->service_fee,
                'seat_price' => $hold->seat_price,
            ]);
            $hold->delete();
            $this->setFlightSeatStatus($flightSeat, 'booked');
        }

    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Model {
            /** @var BookingSeat $current */
            $current = $this->repository->query()
                ->with('passenger.booking')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($current->ticket()->exists()) {
                throw ValidationException::withMessages([
                    'booking_seat' => 'A booking seat with a ticket record cannot be changed.',
                ]);
            }

            $oldBooking = $current->passenger->booking;
            $references = $this->resolveReferences($data, $current);
            $data = $this->applyFareAmounts(
                $data,
                $references['fare'],
                $references['passenger']
            );
            $bookingSeat = parent::update($id, $data);

            if ((int) $current->flight_seat_id !== (int) $references['flightSeat']->getKey()) {
                $this->releaseFlightSeat($current->flightSeat);
                $this->consumeSeatHold($references['flightSeat']);
                $this->setFlightSeatStatus($references['flightSeat'], 'booked');
            } else {
                $this->consumeSeatHold($references['flightSeat']);
                $this->setFlightSeatStatus($references['flightSeat'], 'booked');
            }

            $this->refreshBookingTotal($oldBooking);

            if ((int) $oldBooking->getKey() !== (int) $references['booking']->getKey()) {
                $this->refreshBookingTotal($references['booking']);
            }

            return $bookingSeat;
        });
    }

    public function findById(int $id): BookingSeat
    {
        /** @var BookingSeat $bookingSeat */
        $bookingSeat = parent::findById($id);
        $bookingSeat->load([
            'passenger.booking.flight',
            'passenger.booking.user',
            'flightSeat.flight.airline',
            'flightSeat.aircraftSeat.aircraft',
            'flightSeat.aircraftSeat.seatClass',
            'fare.seatClass',
            'currency',
            'ticket.ticketStatus',
        ]);

        return $bookingSeat;
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            /** @var BookingSeat $bookingSeat */
            $bookingSeat = $this->repository->query()
                ->with('passenger.booking', 'flightSeat')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($bookingSeat->ticket()->exists()) {
                throw ValidationException::withMessages([
                    'booking_seat' => 'A booking seat with a ticket record cannot be deleted.',
                ]);
            }

            $booking = $bookingSeat->passenger->booking;
            $flightSeat = $bookingSeat->flightSeat;
            $deleted = parent::delete($id);

            $this->releaseFlightSeat($flightSeat);
            $this->refreshBookingTotal($booking);

            return $deleted;
        });
    }

    private function resolveReferences(array $data, ?BookingSeat $current = null): array
    {
        /** @var BookingPassenger|null $passenger */
        $passenger = BookingPassenger::query()
            ->with('booking.status')
            ->lockForUpdate()
            ->find($data['booking_passenger_id']);

        if (! $passenger || ! $passenger->booking) {
            throw ValidationException::withMessages([
                'booking_passenger_id' => 'The selected passenger is not attached to an available booking.',
            ]);
        }

        /** @var FlightSeat|null $flightSeat */
        $flightSeat = FlightSeat::query()
            ->with(['flight', 'aircraftSeat', 'status'])
            ->lockForUpdate()
            ->find($data['flight_seat_id']);

        if (! $flightSeat) {
            throw ValidationException::withMessages([
                'flight_seat_id' => 'The selected flight seat is not available.',
            ]);
        }

        /** @var Fare|null $fare */
        $fare = Fare::query()
            ->with('seatClass')
            ->lockForUpdate()
            ->find($data['fare_id']);

        if (! $fare) {
            throw ValidationException::withMessages([
                'fare_id' => 'The selected fare is not available.',
            ]);
        }

        $booking = $passenger->booking;
        $isCurrentFlightSeat = $current
            && (int) $current->flight_seat_id === (int) $flightSeat->getKey();
        $isCurrentFare = $current && (int) $current->fare_id === (int) $fare->getKey();

        $bookingLegs = $this->bookingLegs->forBooking($booking);
        $bookingFlightIds = $bookingLegs->pluck('flight_id')->map(
            fn ($flightId): int => (int) $flightId
        );
        $belongsToBooking = $bookingFlightIds->isNotEmpty()
            ? $bookingFlightIds->contains((int) $flightSeat->flight_id)
            : (int) $booking->flight_id === (int) $flightSeat->flight_id;

        if (! $belongsToBooking) {
            throw ValidationException::withMessages([
                'flight_seat_id' => 'The selected seat must belong to a flight in the passenger booking itinerary.',
            ]);
        }

        if ((int) $fare->flight_id !== (int) $flightSeat->flight_id) {
            throw ValidationException::withMessages([
                'fare_id' => 'The selected fare must belong to the selected flight.',
            ]);
        }

        if ((int) $fare->seat_class_id !== (int) $flightSeat->aircraftSeat->seat_class_id) {
            throw ValidationException::withMessages([
                'fare_id' => 'The selected fare must match the aircraft seat class.',
            ]);
        }

        if ((int) $fare->currency_id !== (int) $booking->currency_id) {
            throw ValidationException::withMessages([
                'fare_id' => 'The fare currency must match the passenger booking currency.',
            ]);
        }

        if (! $fare->is_active && ! $isCurrentFare) {
            throw ValidationException::withMessages([
                'fare_id' => 'Only active fares can be assigned to a booking seat.',
            ]);
        }

        if (! $isCurrentFlightSeat) {
            $status = $flightSeat->status;
            $isAvailable = $status
                && $status->is_active
                && $status->key === 'available'
                && $status->category?->key === 'flight-seat-status';

            if (! $isAvailable) {
                throw ValidationException::withMessages([
                    'flight_seat_id' => 'Only available flight seats can be assigned.',
                ]);
            }
        }

        $otherAssignment = $flightSeat->bookingSeats()
            ->when($current, fn ($query) => $query->where('id', '!=', $current->getKey()))
            ->exists();

        if ($otherAssignment) {
            throw ValidationException::withMessages([
                'flight_seat_id' => 'The selected flight seat is already assigned to another passenger.',
            ]);
        }

        $hold = SeatHold::query()
            ->where('flight_seat_id', $flightSeat->getKey())
            ->with('bookingPassenger')
            ->lockForUpdate()
            ->first();

        if (
            $hold
            && $hold->expires_at->isFuture()
            && (
                (int) $hold->user_id !== (int) $booking->user_id
                || $hold->booking_passenger_id !== null
                    && (int) $hold->booking_passenger_id !== (int) $passenger->getKey()
            )
        ) {
            throw ValidationException::withMessages([
                'flight_seat_id' => 'The selected flight seat is currently held by another customer.',
            ]);
        }

        return compact('passenger', 'booking', 'flightSeat', 'fare', 'hold');
    }

    private function applyFareAmounts(
        array $data,
        Fare $fare,
        BookingPassenger $passenger
    ): array
    {
        $baseFare = (string) $fare->base_fare;
        $taxAmount = (string) $fare->tax_amount;
        $serviceFee = (string) $fare->service_fee;
        $seatPriceCents = $this->amountInCents($baseFare)
            + $this->amountInCents($taxAmount)
            + $this->amountInCents($serviceFee);
        $legFare = $this->bookingLegFares->findForPassengerAndFlight(
            (int) $passenger->booking_id,
            (int) $passenger->getKey(),
            (int) $fare->flight_id
        );

        if ($legFare !== null) {
            $seatPriceCents = max(
                0,
                $this->amountInCents($fare->total_fare)
                    - $this->amountInCents($legFare->total_fare)
            );
        }

        $data['currency_id'] = $fare->currency_id;
        $data['base_fare'] = $baseFare;
        $data['tax_amount'] = $taxAmount;
        $data['service_fee'] = $serviceFee;
        $data['seat_price'] = $this->formatAmount($seatPriceCents);

        return $data;
    }

    private function passengerOptions(?int $bookingId = null)
    {
        return BookingPassenger::query()
            ->when($bookingId, fn (Builder $query) => $query->where('booking_id', $bookingId))
            ->with([
                'booking:id,user_id,flight_id,currency_id,booking_reference,pnr',
                'booking.flight:id,flight_number',
                'booking.legs:id,booking_id,flight_id',
            ])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['id', 'booking_id', 'first_name', 'last_name']);
    }

    private function flightSeatOptions(?BookingSeat $bookingSeat = null, ?int $passengerId = null)
    {
        $flightIds = $this->itineraryFlightIds($passengerId);

        return FlightSeat::query()
            ->when($flightIds !== null, fn (Builder $query) => $query->whereIn('flight_id', $flightIds))
            ->where(function (Builder $query) use ($bookingSeat): void {
                $query->where(function (Builder $available): void {
                    $available->whereHas('status', fn (Builder $statusQuery) => $statusQuery
                        ->where('key', 'available')
                        ->where('is_active', true)
                        ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                            ->where('key', 'flight-seat-status')))
                        ->whereDoesntHave('bookingSeats')
                        ->whereDoesntHave('seatHold', fn (Builder $hold) => $hold
                            ->where('expires_at', '>', now()));
                });

                if ($bookingSeat !== null) {
                    $query->orWhere('id', $bookingSeat->flight_seat_id);
                }
            })
            ->with([
                'flight:id,flight_number,departure_datetime',
                'aircraftSeat:id,seat_class_id,seat_number',
                'aircraftSeat.seatClass:id,value,label',
            ])
            ->orderByDesc('flight_id')
            ->orderBy('aircraft_seat_id')
            ->get(['id', 'flight_id', 'aircraft_seat_id', 'status_id']);
    }

    private function fareOptions(?BookingSeat $bookingSeat = null, ?int $passengerId = null)
    {
        $flightIds = $this->itineraryFlightIds($passengerId);

        return Fare::query()
            ->when($flightIds !== null, fn (Builder $query) => $query->whereIn('flight_id', $flightIds))
            ->where('is_active', true)
            ->when($bookingSeat, fn (Builder $query) => $query
                ->orWhere('id', $bookingSeat->fare_id))
            ->with(['flight:id,flight_number', 'seatClass:id,value,label', 'currency:id,value,label'])
            ->orderBy('flight_id')
            ->orderBy('seat_class_id')
            ->get([
                'id',
                'flight_id',
                'seat_class_id',
                'currency_id',
                'base_fare',
                'tax_amount',
                'service_fee',
                'total_fare',
                'is_active',
            ]);
    }

    private function itineraryFlightIds(?int $passengerId): ?array
    {
        if ($passengerId === null) {
            return null;
        }

        $passenger = BookingPassenger::query()
            ->with('booking.legs:id,booking_id,flight_id')
            ->find($passengerId);

        if (! $passenger?->booking) {
            return [];
        }

        $flightIds = $this->bookingLegs->forBooking($passenger->booking)
            ->pluck('flight_id')->map(fn ($flightId): int => (int) $flightId)->all();

        return $flightIds !== [] ? $flightIds : [(int) $passenger->booking->flight_id];
    }

    private function flightOptions()
    {
        return Flight::query()
            ->orderByDesc('departure_datetime')
            ->get(['id', 'flight_number', 'departure_datetime']);
    }

    private function consumeSeatHold(FlightSeat $flightSeat): void
    {
        SeatHold::query()
            ->where('flight_seat_id', $flightSeat->getKey())
            ->delete();
    }

    private function releaseFlightSeat(FlightSeat $flightSeat): void
    {
        if ($flightSeat->bookingSeats()->exists()) {
            return;
        }

        $this->setFlightSeatStatus($flightSeat, 'available');
    }

    private function setFlightSeatStatus(FlightSeat $flightSeat, string $statusKey): void
    {
        $status = MasterDataItem::query()
            ->where('key', $statusKey)
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'flight-seat-status'))
            ->first();

        if (! $status) {
            throw ValidationException::withMessages([
                'flight_seat_id' => "An active {$statusKey} flight-seat status is required.",
            ]);
        }

        $flightSeat->forceFill(['status_id' => $status->getKey()])->save();
    }

    private function refreshBookingTotal(Booking $booking): void
    {
        $booking->forceFill([
            'total_amount' => $this->bookings->calculateTotalAmount($booking),
        ])->save();
    }

    private function amountInCents(string|int|float $amount): int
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
