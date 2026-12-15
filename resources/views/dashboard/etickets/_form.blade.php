@php
    $ticket = $data ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5 sm:col-span-2">
        <label for="booking_seat_id" class="field-label">Booking seat</label>
        <select id="booking_seat_id" name="booking_seat_id" class="input-control" @disabled($ticket !== null)>
            <option value="">Select a paid booking seat</option>
            @foreach ($bookingSeats as $bookingSeat)
                @php
                    $passenger = $bookingSeat->passenger;
                    $booking = $passenger?->booking;
                    $flight = $bookingSeat->flightSeat?->flight;
                    $seat = $bookingSeat->flightSeat?->aircraftSeat;
                    $name = trim(($passenger?->first_name ?? '').' '.($passenger?->last_name ?? ''));
                @endphp
                <option value="{{ $bookingSeat->id }}"
                    @selected((string) old('booking_seat_id', $ticket?->booking_seat_id) === (string) $bookingSeat->id)>
                    {{ $booking?->booking_reference ?: $booking?->pnr }} · {{ $name ?: 'Passenger' }}
                    · {{ $flight?->flight_number ?: 'Flight' }} · Seat {{ $seat?->seat_number ?: '—' }}
                    · Balance {{ $bookingSeat->balance_due ?? '0.00' }}
                </option>
            @endforeach
        </select>
        @if ($ticket !== null)
            <input type="hidden" name="booking_seat_id" value="{{ $ticket->booking_seat_id }}">
        @endif
        <x-input-error :messages="$errors->get('booking_seat_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="ticket_status_id" class="field-label">Ticket status</label>
        <select id="ticket_status_id" name="ticket_status_id" class="input-control">
            <option value="">Select ticket status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}"
                    @selected((string) old('ticket_status_id', $ticket?->ticket_status_id) === (string) $status->id)>
                    {{ $status->label ?: $status->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('ticket_status_id')" />
    </div>

    <x-crud.field
        name="ticket_number"
        label="Ticket number"
        :value="$ticket?->ticket_number"
        maxlength="50"
        placeholder="Example: 123-4567890123"
        :disabled="$ticket !== null"
    />

    @if ($ticket !== null)
        <input type="hidden" name="ticket_number" value="{{ $ticket->ticket_number }}">
    @endif

    <x-crud.field
        name="issued_at"
        label="Issued at"
        type="datetime-local"
        :value="$ticket?->issued_at?->format('Y-m-d\TH:i')"
        :disabled="$ticket !== null"
    />

    @if ($ticket !== null)
        <input type="hidden" name="issued_at" value="{{ $ticket->issued_at?->format('Y-m-d\TH:i') }}">
    @endif
</div>
