<?php

namespace App\Services;

use App\Contracts\TicketInterface;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Models\MasterDataItem;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Tickets extends Common
{
    public function __construct(
        TicketInterface $tickets,
        private Payments $payments
    ) {
        parent::__construct($tickets);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'bookingSeat.passenger.booking:id,user_id,flight_id,booking_reference,pnr',
            'bookingSeat.passenger.booking.user:id,first_name,middle_name,last_name,email',
            'bookingSeat.flightSeat.flight:id,flight_number',
            'bookingSeat.flightSeat.aircraftSeat:id,seat_number,seat_class_id',
            'bookingSeat.flightSeat.aircraftSeat.seatClass:id,value,label',
            'ticketStatus:id,key,value,label',
        ]);

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'ticket_status_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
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

        if (! empty($filters['ticket_status_id'])) {
            $query->where('ticket_status_id', $filters['ticket_status_id']);
        }

        return $query->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function getIndexData(): array
    {
        return [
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

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $bookingSeat = $this->lockBookingSeat((int) $data['booking_seat_id']);
            $booking = $this->lockBookingForSeat($bookingSeat);
            $statusKey = $this->validateStatus((int) $data['ticket_status_id']);

            if ($statusKey !== 'issued') {
                throw ValidationException::withMessages([
                    'ticket_status_id' => 'A new ticket must be issued before it can be cancelled or refunded.',
                ]);
            }

            if ($bookingSeat->ticket()->exists()) {
                throw ValidationException::withMessages([
                    'booking_seat_id' => 'The selected booking seat already has a ticket.',
                ]);
            }

            $this->ensureBookingIsPaid($booking);

            $data['ticket_number'] = $this->normalizeTicketNumber($data['ticket_number']);
            $this->validateTicketNumber($data['ticket_number']);
            $data['issued_at'] = $data['issued_at'] ?? now();

            return parent::create($data);
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Model {
            /** @var Ticket $current */
            $current = $this->repository->query()->lockForUpdate()->findOrFail($id);
            $currentStatus = $this->statusKey((int) $current->ticket_status_id);

            if ($currentStatus !== 'issued') {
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

            if (! \in_array($statusKey, ['issued', 'cancelled', 'refunded'], true)) {
                throw ValidationException::withMessages([
                    'ticket_status_id' => 'An issued ticket can only remain issued, be cancelled, or be refunded.',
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
            'bookingSeat.passenger.booking.flight',
            'bookingSeat.passenger.booking.currency',
            'bookingSeat.flightSeat.flight',
            'bookingSeat.flightSeat.aircraftSeat.seatClass',
            'bookingSeat.fare.seatClass',
            'bookingSeat.currency',
            'ticketStatus.category',
        ]);

        return $ticket;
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

    private function lockBookingSeat(int $id): BookingSeat
    {
        /** @var BookingSeat $bookingSeat */
        return BookingSeat::query()->lockForUpdate()->findOrFail($id);
    }

    private function lockBookingForSeat(BookingSeat $bookingSeat): Booking
    {
        /** @var BookingPassenger $passenger */
        $passenger = BookingPassenger::query()
            ->lockForUpdate()
            ->findOrFail($bookingSeat->booking_passenger_id);

        /** @var Booking $booking */
        return Booking::query()->lockForUpdate()->findOrFail($passenger->booking_id);
    }

    private function ensureBookingIsPaid(Booking $booking): void
    {
        if ($this->payments->amountDueForBooking($booking) !== '0.00') {
            throw ValidationException::withMessages([
                'booking_seat_id' => 'A ticket can only be issued after the booking is fully paid.',
            ]);
        }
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
