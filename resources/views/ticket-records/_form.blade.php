@php
    $currentTicket = $ticket ?? null;
    $currentStatus = $currentTicket?->ticketStatus?->key;
    $issued = $currentStatus === 'issued';
    $selectedSeatId = old('booking_seat_id', $currentTicket?->booking_seat_id);
    $selectedStatusId = old('ticket_status_id', $currentTicket?->ticket_status_id);
    $ticketNumber = old('ticket_number', $currentTicket?->ticket_number);
    $issuedAt = $currentTicket?->issued_at?->format('Y-m-d\TH:i');
@endphp

@if ($bookingSeats->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        No unassigned booking seats are available. A booking must have a seat before it can have a ticket.
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5 sm:col-span-2">
        <label for="booking_seat_id" class="field-label">Booking seat</label>
        <select id="booking_seat_id" name="booking_seat_id" class="input-control" required @disabled($issued)>
            <option value="">Select a booking seat</option>
            @foreach ($bookingSeats as $bookingSeat)
                <option value="{{ $bookingSeat->id }}"
                    data-balance-due="{{ $bookingSeat->balance_due }}"
                    @selected((string) $selectedSeatId === (string) $bookingSeat->id)>
                    {{ $bookingSeat->passenger?->first_name }} {{ $bookingSeat->passenger?->last_name }}
                    — {{ $bookingSeat->passenger?->booking?->booking_reference }}
                    — {{ $bookingSeat->flightSeat?->flight?->flight_number }}
                    / Seat {{ $bookingSeat->flightSeat?->aircraftSeat?->seat_number }}
                    — {{ $bookingSeat->passenger?->booking?->currency?->value }}
                    {{ number_format((float) $bookingSeat->balance_due, 2) }} due
                </option>
            @endforeach
        </select>
        @if ($issued)
            <input type="hidden" name="booking_seat_id" value="{{ $currentTicket->booking_seat_id }}">
        @endif
        <x-input-error :messages="$errors->get('booking_seat_id')" />
        <p class="text-xs text-slate-500">Ticket issuance is allowed only after the booking balance is fully paid.</p>
    </div>

    <x-crud.field
        name="ticket_number"
        label="Ticket number"
        :value="$ticketNumber"
        maxlength="50"
        required
        :readonly="$issued"
    />

    <div class="space-y-1.5">
        <label for="ticket_status_id" class="field-label">Ticket status</label>
        <select id="ticket_status_id" name="ticket_status_id" class="input-control" required>
            <option value="">Select status</option>
            @foreach ($statuses as $status)
                @if (
                    ($currentStatus === 'issued' && in_array($status->key, ['issued', 'cancelled', 'refunded'], true))
                    || ($currentStatus === null && $status->key === 'issued')
                )
                    <option value="{{ $status->id }}" @selected((string) $selectedStatusId === (string) $status->id)>
                        {{ $status->label ?: $status->value }}
                    </option>
                @endif
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('ticket_status_id')" />
    </div>

    <x-crud.field
        name="issued_at"
        label="Issued at (optional)"
        type="datetime-local"
        :value="$issuedAt"
        :readonly="$issued"
    />

    <div class="sm:col-span-2">
        <p class="text-xs text-slate-500">
            Ticket numbers are normalized to uppercase. If an issued ticket has no issue time, the service records the current time.
            Issued ticket numbers and seat assignments cannot be changed.
        </p>
    </div>
</div>
