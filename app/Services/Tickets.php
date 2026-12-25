<?php

namespace App\Services;

use App\Contracts\TicketInterface;
use App\Models\Airline;
use App\Models\Booking;
use App\Models\BookingAddOn;
use App\Models\BookingLegFare;
use App\Models\BookingSeat;
use App\Models\FlightSeat;
use App\Models\MasterDataItem;
use App\Models\SeatHold;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class Tickets extends Common
{
    public function __construct(
        TicketInterface $tickets,
        private Payments $payments,
        private BookingSeats $bookingSeats
    ) {
        parent::__construct($tickets);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'bookingSeat.passenger.booking:id,user_id,flight_id,booking_reference,pnr',
            'bookingSeat.passenger.booking.user:id,first_name,middle_name,last_name,email',
            'bookingSeat.passenger.booking.flight:id,flight_number,airline_id,departure_airport_id,arrival_airport_id,departure_datetime',
            'bookingSeat.passenger.booking.flight.airline:id,name',
            'bookingSeat.passenger.booking.flight.departureAirport:id,airport_code',
            'bookingSeat.passenger.booking.flight.arrivalAirport:id,airport_code',
            'bookingSeat.flightSeat.flight:id,flight_number,airline_id,departure_airport_id,arrival_airport_id,departure_datetime',
            'bookingSeat.flightSeat.flight.airline:id,name',
            'bookingSeat.flightSeat.flight.departureAirport:id,airport_code',
            'bookingSeat.flightSeat.flight.arrivalAirport:id,airport_code',
            'bookingSeat.flightSeat.aircraftSeat:id,seat_number,seat_class_id',
            'bookingSeat.flightSeat.aircraftSeat.seatClass:id,value,label',
            'bookingSeat.currency:id,key,value,label',
            'ticketStatus:id,key,value,label',
        ]);

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'pnr' => ['nullable', 'string', 'max:100'],
            'passenger' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', 'string', 'max:150'],
            'flight' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', Rule::in(['Active', 'Used', 'Cancelled', 'Refunded'])],
            'ticket_status_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->where('ticket_number', 'like', "%{$search}%")
                    ->orWhereHas('bookingSeat', fn (Builder $seatQuery) => $seatQuery
                        ->whereHas('passenger', fn (Builder $passengerQuery) => $passengerQuery
                            ->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhereHas('booking', fn (Builder $bookingQuery) => $bookingQuery
                                ->where('booking_reference', 'like', "%{$search}%")
                                ->orWhere('pnr', 'like', "%{$search}%")))
                        ->orWhereHas('flightSeat', fn (Builder $flightSeatQuery) => $flightSeatQuery
                            ->whereHas('flight', fn (Builder $flightQuery) => $flightQuery
                                ->where('flight_number', 'like', "%{$search}%"))
                            ->orWhereHas('aircraftSeat', fn (Builder $aircraftSeatQuery) => $aircraftSeatQuery
                                ->where('seat_number', 'like', "%{$search}%"))));
            });
        }

        if (! empty($filters['pnr'])) {
            $pnr = trim($filters['pnr']);
            $query->where(function (Builder $query) use ($pnr): void {
                $query->where('ticket_number', 'like', "%{$pnr}%")
                    ->orWhereHas('bookingSeat.passenger.booking', fn (Builder $bookingQuery) => $bookingQuery
                        ->where('pnr', 'like', "%{$pnr}%")
                        ->orWhere('booking_reference', 'like', "%{$pnr}%"));
            });
        }

        if (! empty($filters['passenger'])) {
            $passenger = trim($filters['passenger']);
            $query->whereHas('bookingSeat.passenger', fn (Builder $passengerQuery) => $passengerQuery
                ->where('first_name', 'like', "%{$passenger}%")
                ->orWhere('last_name', 'like', "%{$passenger}%"));
        }

        if (! empty($filters['airline'])) {
            $airline = trim($filters['airline']);
            $query->whereHas('bookingSeat.flightSeat.flight.airline', fn (Builder $airlineQuery) => $airlineQuery
                ->where('name', 'like', "%{$airline}%"));
        }

        if (! empty($filters['flight'])) {
            $flight = trim($filters['flight']);
            $query->whereHas('bookingSeat.flightSeat.flight', fn (Builder $flightQuery) => $flightQuery
                ->where('flight_number', 'like', "%{$flight}%"));
        }

        if (! empty($filters['ticket_status_id'])) {
            $query->where('ticket_status_id', $filters['ticket_status_id']);
        }

        if (! empty($filters['status'])) {
            $statusKey = $this->statusKeyForUi($filters['status']);
            $query->whereHas('ticketStatus', fn (Builder $statusQuery) => $statusQuery
                ->where('key', $statusKey)
                ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                    ->where('key', 'ticket-status')));
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('issued_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('issued_at', '<=', $filters['date_to']);
        }

        return $query->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function getIndexData(): array
    {
        return [
            'airlines' => Airline::query()->orderBy('name')->pluck('name')->all(),
            'statuses' => $this->masterDataOptions('ticket-status'),
        ];
    }

    public function getFormData(?Ticket $ticket = null): array
    {
        return [
            'bookingSeats' => $this->bookingSeatOptions($ticket),
            'statuses' => $this->masterDataOptions('ticket-status', $ticket?->ticket_status_id),
        ];
    }

    public function generateForBooking(int $bookingId): Collection
    {
        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return DB::transaction(function () use ($bookingId): Collection {
                    /** @var Booking $booking */
                    $booking = Booking::query()
                        ->with('status')
                        ->lockForUpdate()
                        ->findOrFail($bookingId);

                    $this->ensureBookingCanIssueTickets($booking);

                    $issuedStatus = MasterDataItem::query()
                        ->whereHas('category', fn (Builder $query) => $query->where('key', 'ticket-status'))
                        ->where('key', 'issued')
                        ->where('is_active', true)
                        ->first();

                    if (! $issuedStatus) {
                        throw ValidationException::withMessages([
                            'ticket' => 'The issued ticket status is unavailable.',
                        ]);
                    }

                    $this->convertSeatHoldsForBooking($bookingId);
                    $this->assignAvailableSeatsForPaidBooking($bookingId);

                    /** @var \Illuminate\Database\Eloquent\Collection<int, BookingSeat> $bookingSeats */
                    $bookingSeats = BookingSeat::query()
                        ->with('ticket')
                        ->whereHas('passenger', fn (Builder $query) => $query
                            ->where('booking_id', $bookingId))
                        ->lockForUpdate()
                        ->orderBy('id')
                        ->get();

                    $tickets = collect();
                    foreach ($bookingSeats as $bookingSeat) {
                        $existingTicket = $bookingSeat->ticket;
                        if ($existingTicket !== null) {
                            $tickets->push($existingTicket);
                            continue;
                        }

                        /** @var Ticket $ticket */
                        $ticket = parent::create([
                            'booking_seat_id' => $bookingSeat->getKey(),
                            'ticket_status_id' => $issuedStatus->getKey(),
                            'ticket_number' => $this->generateTicketNumber(),
                            'issued_at' => now(),
                        ]);
                        $tickets->push($ticket);
                    }

                    return $tickets;
                });
            } catch (UniqueConstraintViolationException $exception) {
                if ($attempt === 2) {
                    throw $exception;
                }
            }
        }

        throw new \LogicException('Unable to generate e-tickets.');
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Model {
            /** @var Ticket $current */
            $current = $this->repository->query()->lockForUpdate()->findOrFail($id);
            $currentStatus = $this->statusKey((int) $current->ticket_status_id);

            if (! \in_array($currentStatus, ['issued', 'used'], true)) {
                throw ValidationException::withMessages([
                    'ticket' => 'Cancelled or refunded tickets cannot be changed.',
                ]);
            }

            $normalizedNumber = $this->normalizeTicketNumber($data['ticket_number']);

            $currentTicketNumber = (string) $current->getAttribute('ticket_number');

            if (
                (int) $data['booking_seat_id'] !== (int) $current->booking_seat_id
                || $normalizedNumber !== $currentTicketNumber
            ) {
                throw ValidationException::withMessages([
                    'ticket' => 'An issued ticket cannot be moved to another seat or renumbered.',
                ]);
            }

            $statusKey = $this->validateStatus((int) $data['ticket_status_id'], $current);
            $this->validateTicketNumber($normalizedNumber, $id);
            $data['booking_seat_id'] = $current->booking_seat_id;
            $data['ticket_number'] = $currentTicketNumber;
            $data['issued_at'] = $current->issued_at;

            if (! \in_array($statusKey, ['issued', 'used', 'cancelled', 'refunded'], true)) {
                throw ValidationException::withMessages([
                    'ticket_status_id' => 'An issued ticket can only remain issued, be marked used, cancelled, or refunded.',
                ]);
            }

            return parent::update($id, $data);
        });
    }

    public function findById(int $id): Ticket
    {
        /** @var Ticket $ticket */
        $ticket = parent::findById($id);
        $ticket->load([
            'bookingSeat.passenger.booking.user',
            'bookingSeat.passenger.gender',
            'bookingSeat.passenger.booking.flight.airline',
            'bookingSeat.passenger.booking.flight.departureAirport',
            'bookingSeat.passenger.booking.flight.arrivalAirport',
            'bookingSeat.passenger.booking.currency',
            'bookingSeat.flightSeat.flight.airline',
            'bookingSeat.flightSeat.flight.departureAirport',
            'bookingSeat.flightSeat.flight.arrivalAirport',
            'bookingSeat.flightSeat.aircraftSeat.seatClass',
            'bookingSeat.fare.seatClass',
            'bookingSeat.currency',
            'ticketStatus.category',
        ]);

        return $ticket;
    }

    public function findForAdmin(string $reference): Ticket
    {
        $ticket = $this->repository->query()
            ->where('ticket_number', strtoupper(trim($reference)))
            ->firstOrFail();

        return $this->findById((int) $ticket->getKey());
    }

    public function findMatchesForAdmin(string $reference): Collection
    {
        $reference = Str::upper(trim($reference));
        if ($reference === '') {
            return collect();
        }

        $ticket = $this->repository->query()
            ->whereRaw('UPPER(ticket_number) = ?', [$reference])
            ->first();

        if ($ticket) {
            return collect([$this->findById((int) $ticket->getKey())]);
        }

        return $this->repository->query()
            ->whereHas('bookingSeat.passenger.booking', fn (Builder $bookingQuery) => $bookingQuery
                ->whereRaw('UPPER(pnr) = ?', [$reference])
                ->orWhereRaw('UPPER(booking_reference) = ?', [$reference]))
            ->orderBy('ticket_number')
            ->get()
            ->map(fn (Ticket $ticket) => $this->findById((int) $ticket->getKey()));
    }

    public function adminRecord(Ticket $ticket): array
    {
        $ticket->loadMissing([
            'bookingSeat.passenger.gender',
            'bookingSeat.passenger.booking.flight.airline',
            'bookingSeat.passenger.booking.flight.departureAirport',
            'bookingSeat.passenger.booking.flight.arrivalAirport',
            'bookingSeat.flightSeat.flight.airline',
            'bookingSeat.flightSeat.flight.departureAirport',
            'bookingSeat.flightSeat.flight.arrivalAirport',
            'bookingSeat.flightSeat.aircraftSeat',
            'bookingSeat.fare',
            'bookingSeat.currency',
            'bookingSeat.passenger.bookingAddOns.addOn.type',
            'bookingSeat.passenger.bookingAddOns.currency',
            'ticketStatus',
        ]);
        $bookingSeat = $ticket->bookingSeat;
        $passenger = $bookingSeat?->passenger;
        $booking = $passenger?->booking;
        $flight = $bookingSeat?->flightSeat?->flight ?? $booking?->flight;
        $passengerName = trim(($passenger?->first_name ?? '').' '.($passenger?->last_name ?? ''));
        $departure = $flight?->departureAirport?->airport_code;
        $arrival = $flight?->arrivalAirport?->airport_code;
        $statusKey = (string) ($ticket->ticketStatus?->key ?? '');
        $baseFare = (float) ($bookingSeat?->base_fare ?? 0);
        $taxAmount = (float) ($bookingSeat?->tax_amount ?? 0);
        $serviceFee = (float) ($bookingSeat?->service_fee ?? 0);
        $totalAmount = round($baseFare + $taxAmount + $serviceFee, 2);
        $selectedAddOns = $passenger?->bookingAddOns
            ?->sortBy('id')
            ->map(function (BookingAddOn $bookingAddOn): array {
                $type = $bookingAddOn->addOn?->type;
                $typeLabel = $type?->label ?: $type?->value ?: $type?->key ?: 'Add-on';
                $typeText = strtolower($typeLabel.' '.($type?->value ?? '').' '.($type?->key ?? ''));

                return [
                    'name' => $bookingAddOn->addOn?->name ?: 'Add-on',
                    'quantity' => (int) $bookingAddOn->quantity,
                    'unit_price' => (float) $bookingAddOn->unit_price,
                    'total_price' => (float) $bookingAddOn->total_price,
                    'currency' => $bookingAddOn->currency?->key
                        ?: $bookingAddOn->currency?->value
                        ?: '—',
                    'type' => $typeLabel,
                    'is_meal' => str_contains($typeText, 'meal'),
                ];
            })
            ->filter(fn (array $addon): bool => $addon['name'] !== '' && $addon['quantity'] > 0)
            ->values()
            ->all() ?? [];

        return [
            'id' => $ticket->getKey(),
            'reference' => $ticket->ticket_number,
            'pnr' => $booking?->pnr ?: $booking?->booking_reference ?: $ticket->ticket_number,
            'booking_no' => $booking?->booking_reference ?: '—',
            'passenger' => $passengerName ?: '—',
            'email' => $passenger?->email ?: $booking?->contact_email ?: '—',
            'passport_number' => $passenger?->passport_number ?: '—',
            'gender' => $passenger?->gender?->label
                ?: $passenger?->gender?->value
                ?: $passenger?->gender?->key
                ?: '—',
            'phone' => $passenger?->phone ?: trim(
                ($booking?->contact_phone_country_code ?? '').' '.($booking?->contact_phone ?? '')
            ) ?: '—',
            'airline' => $flight?->airline?->name ?: '—',
            'flight' => $flight?->flight_number ?: '—',
            'route' => $departure && $arrival ? "{$departure} → {$arrival}" : '—',
            'departure_airport' => $departure ?: '—',
            'arrival_airport' => $arrival ?: '—',
            'departure_date' => optional($flight?->departure_datetime)->toDateString() ?: '',
            'arrival_date' => optional($flight?->arrival_datetime)->toDateString() ?: '',
            'arrival' => optional($flight?->arrival_datetime)->format('h:i A') ?: '',
            'issue_date' => optional($ticket->issued_at)->toDateString() ?: '',
            'departure' => optional($flight?->departure_datetime)->format('h:i A') ?: '',
            'seat' => $bookingSeat?->flightSeat?->aircraftSeat?->seat_number ?: '—',
            'status' => $this->statusUiLabel($statusKey),
            'status_key' => $statusKey,
            'amount' => $totalAmount,
            'base_fare' => $baseFare,
            'tax_amount' => $taxAmount,
            'service_fee' => $serviceFee,
            'total_amount' => $totalAmount,
            'currency' => $bookingSeat?->currency?->key ?: $bookingSeat?->currency?->value ?: '—',
            'cabin_baggage_kg' => (float) ($bookingSeat?->fare?->cabin_baggage_kg ?? 7),
            'checked_baggage_kg' => (float) ($bookingSeat?->fare?->checked_baggage_kg ?? 20),
            'selected_addons' => $selectedAddOns,
        ];
    }

    public function updateStatusByReference(string $reference, string $status): Ticket
    {
        /** @var Ticket $ticket */
        $ticket = $this->findForAdmin($reference);
        $statusKey = $this->statusKeyForUi($status);
        $statusItem = MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'ticket-status'))
            ->where('key', $statusKey)
            ->where('is_active', true)
            ->first();

        abort_if($statusItem === null, 404);

        return $this->update($ticket->getKey(), [
            'booking_seat_id' => $ticket->booking_seat_id,
            'ticket_status_id' => $statusItem->getKey(),
            'ticket_number' => $ticket->ticket_number,
            'issued_at' => $ticket->issued_at,
        ]);
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            /** @var Ticket $ticket */
            $ticket = $this->repository->query()->lockForUpdate()->findOrFail($id);
            $statusKey = $this->statusKey((int) $ticket->ticket_status_id);

            if ($statusKey === 'issued') {
                throw ValidationException::withMessages([
                    'ticket' => 'Issued tickets cannot be deleted. Cancel or refund the ticket first.',
                ]);
            }

            return parent::delete($id);
        });
    }

    private function bookingSeatOptions(?Ticket $ticket = null)
    {
        $query = BookingSeat::query()
            ->with([
                'passenger:id,booking_id,first_name,last_name',
                'passenger.booking:id,user_id,flight_id,currency_id,booking_reference,pnr,total_amount',
                'passenger.booking.user:id,first_name,middle_name,last_name,email',
                'passenger.booking.currency:id,value',
                'flightSeat:id,flight_id,aircraft_seat_id',
                'flightSeat.flight:id,flight_number',
                'flightSeat.aircraftSeat:id,seat_number,seat_class_id',
                'flightSeat.aircraftSeat.seatClass:id,value,label',
                'ticket:id,booking_seat_id',
            ])
            ->where(function (Builder $query) use ($ticket): void {
                $query->whereDoesntHave('ticket');

                if ($ticket !== null) {
                    $query->orWhere('id', $ticket->booking_seat_id);
                }
            })
            ->orderByDesc('id');

        /** @var \Illuminate\Database\Eloquent\Collection<int, BookingSeat> $bookingSeats */
        $bookingSeats = $query->get([
            'id',
            'booking_passenger_id',
            'flight_seat_id',
            'fare_id',
            'currency_id',
        ]);
        $balances = [];

        foreach ($bookingSeats as $bookingSeat) {
            $booking = $bookingSeat->passenger?->booking;

            if ($booking === null) {
                $bookingSeat->setAttribute('balance_due', null);
                continue;
            }

            $bookingId = (int) $booking->getKey();

            if (! \array_key_exists($bookingId, $balances)) {
                $balances[$bookingId] = $this->payments->amountDueForBooking($booking);
            }

            $bookingSeat->setAttribute('balance_due', $balances[$bookingId]);
        }

        return $bookingSeats;
    }

    private function masterDataOptions(string $categoryKey, ?int $selectedId = null)
    {
        return MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', $categoryKey))
            ->where(function (Builder $query) use ($selectedId): void {
                $query->where('is_active', true);

                if ($selectedId !== null) {
                    $query->orWhere('id', $selectedId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function ensureBookingIsPaid(Booking $booking): void
    {
        if ($this->payments->amountDueForBooking($booking) !== '0.00') {
            throw ValidationException::withMessages([
                'booking_seat_id' => 'A ticket can only be issued after the booking is fully paid.',
            ]);
        }
    }

    private function ensureBookingCanIssueTickets(Booking $booking): void
    {
        if ((string) ($booking->status?->key ?? '') !== 'confirmed') {
            throw ValidationException::withMessages([
                'booking' => 'Tickets can only be issued for confirmed bookings.',
            ]);
        }

        if ($this->payments->confirmedPaymentForBooking(
            (int) $booking->getKey(),
            (int) $booking->user_id
        ) === null) {
            throw ValidationException::withMessages([
                'payment' => 'Tickets can only be issued after a successful payment.',
            ]);
        }

        $this->ensureBookingIsPaid($booking);
    }

    private function convertSeatHoldsForBooking(int $bookingId): void
    {
        $existingAssignments = BookingSeat::query()
            ->whereHas('passenger', fn (Builder $query) => $query
                ->where('booking_id', $bookingId))
            ->get(['booking_passenger_id', 'flight_seat_id']);

        $existingAssignmentKeys = $existingAssignments
            ->map(fn (BookingSeat $bookingSeat): string => $this->bookingSeatAssignmentKey(
                (int) $bookingSeat->booking_passenger_id,
                (int) $bookingSeat->flight_seat_id
            ))
            ->flip();
        $assignedFlightSeatIds = $existingAssignments
            ->pluck('flight_seat_id')
            ->map(fn ($id): int => (int) $id)
            ->flip();
        $processedFlightSeatIds = collect($assignedFlightSeatIds->keys()->all())->flip();

        $holds = SeatHold::query()
            ->whereHas('bookingPassenger', fn (Builder $query) => $query
                ->where('booking_id', $bookingId))
            ->lockForUpdate()
            ->orderBy('id')
            ->get();

        foreach ($holds as $hold) {
            $passengerId = (int) $hold->booking_passenger_id;
            $flightSeatId = (int) $hold->flight_seat_id;

            if (! $hold->expires_at->isFuture()) {
                $hold->delete();
                $this->releaseExpiredHoldFlightSeat($flightSeatId);
                continue;
            }

            $assignmentKey = $this->bookingSeatAssignmentKey($passengerId, $flightSeatId);

            if ($existingAssignmentKeys->has($assignmentKey)) {
                $hold->delete();
                $this->setFlightSeatStatus($flightSeatId, 'booked');
                continue;
            }

            if ($processedFlightSeatIds->has($flightSeatId)) {
                $hold->delete();
                $this->setFlightSeatStatus($flightSeatId, 'booked');
                continue;
            }

            $this->bookingSeats->create([
                'booking_passenger_id' => $passengerId,
                'flight_seat_id' => $hold->flight_seat_id,
                'fare_id' => $hold->fare_id,
                'currency_id' => $hold->currency_id,
                'base_fare' => $hold->base_fare,
                'tax_amount' => $hold->tax_amount,
                'service_fee' => $hold->service_fee,
                'seat_price' => $hold->seat_price,
            ]);
            $existingAssignmentKeys->put($assignmentKey, true);
            $processedFlightSeatIds->put($flightSeatId, true);
            $this->setFlightSeatStatus($flightSeatId, 'booked');
        }
    }

    private function assignAvailableSeatsForPaidBooking(int $bookingId): void
    {
        $booking = Booking::query()
            ->with(['legs.flight.status', 'passengers'])
            ->findOrFail($bookingId);

        foreach ($booking->legs as $leg) {
            if (
                ! $leg->flight
                || ! $leg->flight->departure_datetime->isFuture()
                || $leg->flight->status?->key !== 'scheduled'
                || ! $leg->flight->status?->is_active
                || $leg->flight->status?->category?->key !== 'flight-status'
            ) {
                continue;
            }

            foreach ($booking->passengers as $passenger) {
                $hasAssignment = BookingSeat::query()
                    ->where('booking_passenger_id', $passenger->getKey())
                    ->whereNull('released_at')
                    ->whereHas('flightSeat', fn (Builder $query) => $query
                        ->where('flight_id', $leg->flight_id))
                    ->exists();

                if ($hasAssignment) {
                    continue;
                }

                $legFare = BookingLegFare::query()
                    ->with('fare')
                    ->where('booking_leg_id', $leg->getKey())
                    ->where('booking_passenger_id', $passenger->getKey())
                    ->first();
                $seatClassId = (int) ($legFare?->fare?->seat_class_id ?? 0);

                if ($legFare === null || $seatClassId < 1) {
                    continue;
                }

                $flightSeat = FlightSeat::query()
                    ->where('flight_id', $leg->flight_id)
                    ->whereHas('status', fn (Builder $query) => $query
                        ->where('key', 'available')
                        ->where('is_active', true)
                        ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                            ->where('key', 'flight-seat-status')))
                    ->whereHas('aircraftSeat', fn (Builder $query) => $query
                        ->where('seat_class_id', $seatClassId)
                        ->where('is_active', true))
                    ->whereDoesntHave('bookingSeats')
                    ->whereDoesntHave('seatHold', fn (Builder $query) => $query
                        ->where('expires_at', '>', now()))
                    ->lockForUpdate()
                    ->orderBy('id')
                    ->first();

                if ($flightSeat === null) {
                    continue;
                }

                $flightSeat->seatHold()
                    ->where('expires_at', '<=', now())
                    ->delete();

                BookingSeat::query()->create([
                    'booking_passenger_id' => $passenger->getKey(),
                    'flight_seat_id' => $flightSeat->getKey(),
                    'fare_id' => $legFare->fare_id,
                    'currency_id' => $legFare->currency_id,
                    'base_fare' => $legFare->base_fare,
                    'tax_amount' => $legFare->tax_amount,
                    'service_fee' => $legFare->service_fee,
                    'seat_price' => '0.00',
                ]);
                $this->setFlightSeatStatus((int) $flightSeat->getKey(), 'booked');
            }
        }
    }

    private function bookingSeatAssignmentKey(int $passengerId, int $flightSeatId): string
    {
        return "{$passengerId}:{$flightSeatId}";
    }

    private function releaseExpiredHoldFlightSeat(int $flightSeatId): void
    {
        /** @var FlightSeat|null $flightSeat */
        $flightSeat = FlightSeat::query()->lockForUpdate()->find($flightSeatId);

        if (
            $flightSeat !== null
            && ! $flightSeat->bookingSeats()->exists()
            && ! $flightSeat->seatHold()->where('expires_at', '>', now())->exists()
        ) {
            $this->setFlightSeatStatus($flightSeatId, 'available');
        }
    }

    private function setFlightSeatStatus(int $flightSeatId, string $statusKey): void
    {
        $status = MasterDataItem::query()
            ->where('key', $statusKey)
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query
                ->where('key', 'flight-seat-status'))
            ->first();

        if (! $status) {
            throw ValidationException::withMessages([
                'flight_seat_id' => "An active {$statusKey} flight-seat status is required.",
            ]);
        }

        FlightSeat::query()
            ->whereKey($flightSeatId)
            ->update(['status_id' => $status->getKey()]);
    }

    private function validateStatus(int $statusId, ?Ticket $current = null): string
    {
        $status = MasterDataItem::query()
            ->whereKey($statusId)
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'ticket-status'))
            ->where(function (Builder $query) use ($statusId, $current): void {
                $query->where('is_active', true);

                if ($current !== null && (int) $current->ticket_status_id === $statusId) {
                    $query->orWhere('id', $statusId);
                }
            })
            ->first();

        if (! $status) {
            throw ValidationException::withMessages([
                'ticket_status_id' => 'The selected item must be an active ticket status.',
            ]);
        }

        return (string) $status->getAttribute('key');
    }

    private function statusKey(int $statusId): string
    {
        $status = MasterDataItem::query()
            ->whereKey($statusId)
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'ticket-status'))
            ->first();

        if (! $status) {
            throw ValidationException::withMessages([
                'ticket_status_id' => 'The selected item must be a ticket status.',
            ]);
        }

        return (string) $status->getAttribute('key');
    }

    private function normalizeTicketNumber(string $ticketNumber): string
    {
        return strtoupper(trim($ticketNumber));
    }

    private function generateTicketNumber(): string
    {
        do {
            $ticketNumber = 'ETK'.Str::upper(Str::random(12));
        } while (Ticket::query()->where('ticket_number', $ticketNumber)->exists());

        return $ticketNumber;
    }

    private function statusKeyForUi(string $status): string
    {
        return match ($status) {
            'Active', 'Issued', 'issued' => 'issued',
            'Used', 'used' => 'used',
            'Cancelled', 'cancelled' => 'cancelled',
            'Refunded', 'refunded' => 'refunded',
            default => strtolower($status),
        };
    }

    private function statusUiLabel(string $statusKey): string
    {
        return match ($statusKey) {
            'issued' => 'Active',
            'used' => 'Used',
            'cancelled' => 'Cancelled',
            'refunded' => 'Refunded',
            default => $statusKey ?: 'Unknown',
        };
    }

    private function validateTicketNumber(string $ticketNumber, ?int $exceptId = null): void
    {
        $query = Ticket::query()->where('ticket_number', $ticketNumber);

        if ($exceptId !== null) {
            $query->where('id', '!=', $exceptId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'ticket_number' => 'This ticket number is already in use.',
            ]);
        }
    }
}
