@php
    $selectedFlightSeatId = old('flight_seat_id', $seatHold?->flight_seat_id);
    $selectedUserId = old('user_id', $seatHold?->user_id);
    $defaultExpiry = $seatHold?->expires_at?->isFuture()
        ? $seatHold->expires_at->format('Y-m-d\TH:i')
        : now()->addMinutes(10)->format('Y-m-d\TH:i');
    $expiryValue = old('expires_at', $defaultExpiry);
@endphp

@if ($flightSeats->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        No available flight seats can be held. A seat must be unassigned and have no existing hold.
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5 sm:col-span-2">
        <label for="flight_seat_id" class="field-label">Flight seat</label>
        @if ($seatHold?->user_id === null && $seatHold?->booking_passenger_id !== null)
            <input type="hidden" name="flight_seat_id" value="{{ $seatHold->flight_seat_id }}">
            <div class="input-control flex items-center bg-slate-50 text-slate-600">
                {{ $seatHold->flightSeat?->flight?->flight_number }} · {{ $seatHold->flightSeat?->aircraftSeat?->seat_number }}
            </div>
            <p class="text-xs text-slate-500">The seat is tied to this guest booking and cannot be reassigned here.</p>
        @else
        <select id="flight_seat_id" name="flight_seat_id" class="input-control" required>
            <option value="">Select an available seat</option>
            @foreach ($flightSeats as $flightSeat)
                <option value="{{ $flightSeat->id }}" @selected((string) $selectedFlightSeatId === (string) $flightSeat->id)>
                    {{ $flightSeat->flight?->flight_number }} · {{ $flightSeat->aircraftSeat?->seat_number }}
                    — {{ $flightSeat->aircraftSeat?->seatClass?->label ?: $flightSeat->aircraftSeat?->seatClass?->value }}
                    ({{ $flightSeat->flight?->departure_datetime?->format('Y-m-d H:i') }})
                </option>
            @endforeach
        </select>
        @endif
        <x-input-error :messages="$errors->get('flight_seat_id')" />
    </div>

    <div class="space-y-1.5 sm:col-span-2">
        <label for="user_id" class="field-label">Customer</label>
        @if ($seatHold?->user_id === null && $seatHold?->bookingPassenger)
            @php($passenger = $seatHold->bookingPassenger)
            <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-700">
                <p class="font-medium">{{ trim($passenger->first_name . ' ' . $passenger->last_name) }}</p>
                <p>{{ $passenger->email ?: '—' }}</p>
                <p>{{ $passenger->phone ?: '—' }}</p>
                <p class="mt-1 text-xs text-slate-500">Guest passenger linked to this booking; no user account is required.</p>
            </div>
        @else
        <select id="user_id" name="user_id" class="input-control" required>
            <option value="">Select customer</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((string) $selectedUserId === (string) $user->id)>
                    {{ $user->name ?: $user->email }} — {{ $user->email }}
                </option>
            @endforeach
        </select>
        @endif
        <x-input-error :messages="$errors->get('user_id')" />
    </div>

    <div class="space-y-1.5 sm:col-span-2">
        <label for="expires_at" class="field-label">Expiration time</label>
        <input
            id="expires_at"
            name="expires_at"
            type="datetime-local"
            min="{{ now()->format('Y-m-d\TH:i') }}"
            value="{{ $expiryValue }}"
            class="input-control"
            required
        >
        <p class="text-xs text-slate-500">The hold expires automatically at this time. Expired records can be removed to free the seat.</p>
        <x-input-error :messages="$errors->get('expires_at')" />
    </div>
</div>
