@php
    $selectedPassengerId = old('booking_passenger_id', $bookingSeat?->booking_passenger_id);
    $selectedFlightSeatId = old('flight_seat_id', $bookingSeat?->flight_seat_id);
    $selectedFareId = old('fare_id', $bookingSeat?->fare_id);
@endphp

@if ($passengers->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Add a passenger to a booking before assigning a seat.
    </div>
@elseif ($flightSeats->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        There are no available flight seats to assign.
    </div>
@elseif ($fares->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        Create an active fare before assigning a seat.
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5 sm:col-span-2">
        <label for="booking_passenger_id" class="field-label">Booking passenger</label>
        <select id="booking_passenger_id" name="booking_passenger_id" class="input-control" required>
            <option value="">Select passenger</option>
            @foreach ($passengers as $passenger)
                <option value="{{ $passenger->id }}"
                    data-flight-id="{{ $passenger->booking?->flight_id }}"
                    data-currency-id="{{ $passenger->booking?->currency_id }}"
                    @selected((string) $selectedPassengerId === (string) $passenger->id)>
                    {{ $passenger->first_name }} {{ $passenger->last_name }}
                    — {{ $passenger->booking?->booking_reference }}
                    ({{ $passenger->booking?->flight?->flight_number }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('booking_passenger_id')" />
    </div>

    <div class="space-y-1.5 sm:col-span-2">
        <label for="flight_seat_id" class="field-label">Flight seat</label>
        <select id="flight_seat_id" name="flight_seat_id" class="input-control" required>
            <option value="">Select available seat</option>
            @foreach ($flightSeats as $flightSeat)
                <option value="{{ $flightSeat->id }}"
                    data-flight-id="{{ $flightSeat->flight_id }}"
                    data-seat-class-id="{{ $flightSeat->aircraftSeat?->seat_class_id }}"
                    @selected((string) $selectedFlightSeatId === (string) $flightSeat->id)>
                    {{ $flightSeat->flight?->flight_number }} · {{ $flightSeat->aircraftSeat?->seat_number }}
                    — {{ $flightSeat->aircraftSeat?->seatClass?->label ?: $flightSeat->aircraftSeat?->seatClass?->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('flight_seat_id')" />
        <p class="text-xs text-slate-500">The seat must match the passenger booking's flight.</p>
    </div>

    <div class="space-y-1.5 sm:col-span-2">
        <label for="fare_id" class="field-label">Fare</label>
        <select id="fare_id" name="fare_id" class="input-control" required>
            <option value="">Select fare</option>
            @foreach ($fares as $fare)
                <option value="{{ $fare->id }}"
                    data-flight-id="{{ $fare->flight_id }}"
                    data-seat-class-id="{{ $fare->seat_class_id }}"
                    data-currency-id="{{ $fare->currency_id }}"
                    data-currency-label="{{ $fare->currency?->value }}"
                    data-base-fare="{{ $fare->base_fare }}"
                    data-tax-amount="{{ $fare->tax_amount }}"
                    data-service-fee="{{ $fare->service_fee }}"
                    @selected((string) $selectedFareId === (string) $fare->id)>
                    {{ $fare->flight?->flight_number }} · {{ $fare->seatClass?->label ?: $fare->seatClass?->value }}
                    · {{ $fare->currency?->value }} {{ number_format((float) $fare->total_fare, 2) }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('fare_id')" />
        <p class="text-xs text-slate-500">Fare details are copied from the active fare and recalculated by the server.</p>
    </div>

    <div class="space-y-1.5">
        <label for="currency_display" class="field-label">Currency</label>
        <input id="currency_display" type="text" readonly class="input-control bg-slate-50" value="{{ old('currency_id') ? $fares->firstWhere('currency_id', old('currency_id'))?->currency?->value : $bookingSeat?->currency?->value }}">
        <input id="currency_id" name="currency_id" type="hidden" value="{{ old('currency_id', $bookingSeat?->currency_id) }}">
        <x-input-error :messages="$errors->get('currency_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="base_fare_display" class="field-label">Base fare</label>
        <input id="base_fare_display" type="text" readonly class="input-control bg-slate-50" value="{{ old('base_fare', $bookingSeat?->base_fare) }}">
        <input id="base_fare" name="base_fare" type="hidden" value="{{ old('base_fare', $bookingSeat?->base_fare) }}">
        <x-input-error :messages="$errors->get('base_fare')" />
    </div>

    <div class="space-y-1.5">
        <label for="tax_amount_display" class="field-label">Tax amount</label>
        <input id="tax_amount_display" type="text" readonly class="input-control bg-slate-50" value="{{ old('tax_amount', $bookingSeat?->tax_amount ?? '0.00') }}">
        <input id="tax_amount" name="tax_amount" type="hidden" value="{{ old('tax_amount', $bookingSeat?->tax_amount ?? '0.00') }}">
        <x-input-error :messages="$errors->get('tax_amount')" />
    </div>

    <div class="space-y-1.5">
        <label for="service_fee_display" class="field-label">Service fee</label>
        <input id="service_fee_display" type="text" readonly class="input-control bg-slate-50" value="{{ old('service_fee', $bookingSeat?->service_fee ?? '0.00') }}">
        <input id="service_fee" name="service_fee" type="hidden" value="{{ old('service_fee', $bookingSeat?->service_fee ?? '0.00') }}">
        <x-input-error :messages="$errors->get('service_fee')" />
    </div>

    <div class="space-y-1.5">
        <label for="seat_price_display" class="field-label">Calculated seat price</label>
        <input id="seat_price_display" type="text" readonly class="input-control bg-slate-50" value="{{ old('seat_price', $bookingSeat?->seat_price) }}">
        <input id="seat_price" name="seat_price" type="hidden" value="{{ old('seat_price', $bookingSeat?->seat_price) }}">
        <x-input-error :messages="$errors->get('seat_price')" />
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const passengerSelect = document.getElementById('booking_passenger_id');
        const flightSeatSelect = document.getElementById('flight_seat_id');
        const fareSelect = document.getElementById('fare_id');

        function filterFlightSeats() {
            const passengerOption = passengerSelect.selectedOptions[0];
            const flightId = passengerOption?.dataset.flightId;

            Array.from(flightSeatSelect.options).forEach(function (option) {
                if (!option.value) return;

                const matchesFlight = option.dataset.flightId === flightId;
                option.hidden = !matchesFlight;
                option.disabled = !matchesFlight;

                if (!matchesFlight && option.selected) {
                    flightSeatSelect.value = '';
                }
            });
        }

        function filterFares() {
            const passengerOption = passengerSelect.selectedOptions[0];
            const seatOption = flightSeatSelect.selectedOptions[0];
            const flightId = seatOption?.dataset.flightId;
            const seatClassId = seatOption?.dataset.seatClassId;
            const currencyId = passengerOption?.dataset.currencyId;

            Array.from(fareSelect.options).forEach(function (option) {
                if (!option.value) return;

                const matchesSeat = option.dataset.flightId === flightId
                    && option.dataset.seatClassId === seatClassId
                    && option.dataset.currencyId === currencyId;
                option.hidden = !matchesSeat;
                option.disabled = !matchesSeat;

                if (!matchesSeat && option.selected) {
                    fareSelect.value = '';
                }
            });

            updateFareAmounts();
        }

        function updateFareAmounts() {
            const fare = fareSelect.selectedOptions[0];
            const fields = ['base_fare', 'tax_amount', 'service_fee'];

            if (!fare || !fare.value) {
                document.getElementById('currency_display').value = '';
                document.getElementById('currency_id').value = '';
                fields.forEach(function (field) {
                    document.getElementById(field).value = '';
                    document.getElementById(field + '_display').value = '';
                });
                document.getElementById('seat_price').value = '';
                document.getElementById('seat_price_display').value = '';
                return;
            }

            document.getElementById('currency_display').value = fare.dataset.currencyLabel;
            document.getElementById('currency_id').value = fare.dataset.currencyId;

            let totalCents = 0;
            fields.forEach(function (field) {
                const dataKey = field.replace(/_([a-z])/g, function (_, letter) {
                    return letter.toUpperCase();
                });
                const value = fare.dataset[dataKey];
                const normalized = value || '0.00';
                document.getElementById(field).value = normalized;
                document.getElementById(field + '_display').value = normalized;
                const parts = normalized.split('.');
                totalCents += (parseInt(parts[0] || '0', 10) * 100) + parseInt((parts[1] || '').padEnd(2, '0').slice(0, 2), 10);
            });

            const total = (totalCents / 100).toFixed(2);
            document.getElementById('seat_price').value = total;
            document.getElementById('seat_price_display').value = total;
        }

        passengerSelect.addEventListener('change', function () {
            filterFlightSeats();
            filterFares();
        });
        flightSeatSelect.addEventListener('change', filterFares);
        fareSelect.addEventListener('change', updateFareAmounts);
        filterFlightSeats();
        filterFares();
    });
</script>
