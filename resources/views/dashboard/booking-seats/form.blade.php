@extends('layouts.admin-dashboard')

@php($editing = $data !== null)

@section('title', $editing ? 'Edit Passenger Seat Assignment' : 'Assign Passenger Seat')

@section('content')
<section class="mx-auto max-w-4xl space-y-5" aria-labelledby="booking-seat-form-heading">
    <header>
        <h1 id="booking-seat-form-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">{{ $editing ? 'Edit Passenger Seat Assignment' : 'Assign a Seat to a Passenger' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Select a passenger, then choose an available seat and matching fare from the passenger's booking itinerary.</p>
    </header>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif
    @if ($editing && $data->ticket)
        <div role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">This assignment has a ticket and cannot be changed.</div>
    @endif
    <form method="POST" action="{{ $editing ? route('role.booking-seats.update', ['id' => $data->id]) : route('role.booking-seats.store') }}" class="space-y-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($editing) @method('PUT') @endif
        <label class="block text-sm font-semibold text-slate-700">Passenger and booking <span class="text-rose-600">*</span>
            <select id="booking-passenger" name="booking_passenger_id" required @disabled($editing && $data->ticket) class="mt-1.5 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal">
                <option value="">Select passenger</option>
                @foreach ($passengers as $passenger)
                    @php($flightIds = $passenger->booking?->legs?->pluck('flight_id')->map(fn ($id) => (string) $id)->all() ?? [])
                    @if ($flightIds === [] && $passenger->booking?->flight_id)
                        @php($flightIds = [(string) $passenger->booking->flight_id])
                    @endif
                    <option value="{{ $passenger->id }}" data-flight-ids="{{ implode(',', $flightIds) }}" data-currency-id="{{ $passenger->booking?->currency_id }}" @selected((string) old('booking_passenger_id', $selectedPassengerId) === (string) $passenger->id)>{{ trim($passenger->first_name.' '.$passenger->last_name) }} - {{ $passenger->booking?->pnr ?: $passenger->booking?->booking_reference }}</option>
                @endforeach
            </select>
        </label>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="block text-sm font-semibold text-slate-700">Flight seat <span class="text-rose-600">*</span>
                <select id="flight-seat" name="flight_seat_id" required @disabled($editing && $data->ticket) class="mt-1.5 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal">
                    <option value="">Select flight seat</option>
                    @foreach ($flightSeats as $flightSeat)
                        <option value="{{ $flightSeat->id }}" data-flight-id="{{ $flightSeat->flight_id }}" data-seat-class-id="{{ $flightSeat->aircraftSeat?->seat_class_id }}" @selected((string) old('flight_seat_id', $data?->flight_seat_id) === (string) $flightSeat->id)>{{ $flightSeat->flight?->flight_number }} - Seat {{ $flightSeat->aircraftSeat?->seat_number }} ({{ $flightSeat->aircraftSeat?->seatClass?->label ?: $flightSeat->aircraftSeat?->seatClass?->value }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold text-slate-700">Fare <span class="text-rose-600">*</span>
                <select id="seat-fare" name="fare_id" required @disabled($editing && $data->ticket) class="mt-1.5 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal">
                    <option value="">Select matching fare</option>
                    @foreach ($fares as $fare)
                        <option value="{{ $fare->id }}" data-flight-id="{{ $fare->flight_id }}" data-seat-class-id="{{ $fare->seat_class_id }}" data-currency-id="{{ $fare->currency_id }}" @selected((string) old('fare_id', $data?->fare_id) === (string) $fare->id)>{{ $fare->flight?->flight_number }} - {{ $fare->seatClass?->label ?: $fare->seatClass?->value }} - {{ $fare->currency?->value }} {{ number_format((float) $fare->total_fare, 2) }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <p class="text-xs text-slate-500">Fare and amount values are calculated from the selected fare. The assignment is checked against the booking itinerary and seat availability before it is saved.</p>
        <div class="flex justify-end gap-3">
            <a href="{{ route('role.booking-seats.index', array_filter(['booking_id' => $bookingId, 'booking_passenger_id' => $selectedPassengerId])) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700">Cancel</a>
            @if (! ($editing && $data->ticket))
                <button type="submit" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">{{ $editing ? 'Save Assignment' : 'Assign Seat' }}</button>
            @endif
        </div>
    </form>
</section>
<script>
    (() => {
        const passenger = document.getElementById('booking-passenger');
        const seat = document.getElementById('flight-seat');
        const fare = document.getElementById('seat-fare');
        if (!passenger || !seat || !fare || passenger.disabled) return;

        const filterOptions = () => {
            const passengerOption = passenger.selectedOptions[0];
            const allowedFlights = (passengerOption?.dataset.flightIds || '').split(',').filter(Boolean);
            const currencyId = passengerOption?.dataset.currencyId || '';
            [...seat.options].forEach((option) => {
                if (!option.value) return;
                option.hidden = allowedFlights.length > 0 && !allowedFlights.includes(option.dataset.flightId);
                option.disabled = option.hidden;
            });
            if (seat.selectedOptions[0]?.disabled) seat.value = '';
            filterFares();
        };
        const filterFares = () => {
            const seatOption = seat.selectedOptions[0];
            const passengerOption = passenger.selectedOptions[0];
            [...fare.options].forEach((option) => {
                if (!option.value) return;
                const matches = seatOption?.value
                    && option.dataset.flightId === seatOption.dataset.flightId
                    && option.dataset.seatClassId === seatOption.dataset.seatClassId
                    && option.dataset.currencyId === passengerOption?.dataset.currencyId;
                option.hidden = Boolean(seatOption?.value) && !matches;
                option.disabled = Boolean(seatOption?.value) && !matches;
            });
            if (fare.selectedOptions[0]?.disabled) fare.value = '';
        };
        passenger.addEventListener('change', filterOptions);
        seat.addEventListener('change', filterFares);
        filterOptions();
    })();
</script>
@endsection
