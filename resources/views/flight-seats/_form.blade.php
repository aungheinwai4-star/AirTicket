@php
    $flightSeat = $data ?? null;
    $selectedFlightId = old('flight_id', $flightSeat?->flight_id);
    $selectedAircraftSeatId = old('aircraft_seat_id', $flightSeat?->aircraft_seat_id);
@endphp

@if ($flights->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        No flights are available. <a class="font-semibold underline" href="{{ route('role.flights.create') }}">Create a flight</a> before assigning seats.
    </div>
@elseif ($aircraftSeats->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        No active aircraft seats are available. Add seats through the <a class="font-semibold underline" href="{{ route('role.seats.aircraft-seats.index') }}">Aircraft Seat Inventory</a> first.
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="flight_id" class="field-label">Flight</label>
        <select id="flight_id" name="flight_id" class="input-control" required>
            <option value="">Select flight</option>
            @foreach ($flights as $flight)
                <option value="{{ $flight->id }}"
                    data-aircraft-id="{{ $flight->aircraft_id }}"
                    @selected((string) $selectedFlightId === (string) $flight->id)>
                    {{ $flight->flight_number }} — {{ $flight->departureAirport?->airport_code }} to {{ $flight->arrivalAirport?->airport_code }}
                    ({{ $flight->departure_datetime->format('Y-m-d H:i') }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('flight_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="aircraft_seat_id" class="field-label">Aircraft seat</label>
        <select id="aircraft_seat_id" name="aircraft_seat_id" class="input-control" required>
            <option value="">Select a seat</option>
            @foreach ($aircraftSeats as $aircraftSeat)
                <option value="{{ $aircraftSeat->id }}"
                    data-aircraft-id="{{ $aircraftSeat->aircraft_id }}"
                    @selected((string) $selectedAircraftSeatId === (string) $aircraftSeat->id)>
                    {{ $aircraftSeat->aircraft?->aircraft_code }} · {{ $aircraftSeat->seat_number }}
                    ({{ $aircraftSeat->seatClass?->label ?: $aircraftSeat->seatClass?->value }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('aircraft_seat_id')" />
        <p class="text-xs leading-relaxed text-slate-500">Only seats belonging to the selected flight's aircraft can be assigned.</p>
    </div>

    <div class="space-y-1.5">
        <label for="status_id" class="field-label">Status</label>
        <select id="status_id" name="status_id" class="input-control" required>
            <option value="">Select status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}"
                    @selected((string) old('status_id', $flightSeat?->status_id ?? $statuses->firstWhere('key', 'available')?->id) === (string) $status->id)>
                    {{ $status->label ?: $status->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status_id')" />
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const flightSelect = document.getElementById('flight_id');
        const seatSelect = document.getElementById('aircraft_seat_id');

        function filterAircraftSeats() {
            const aircraftId = flightSelect.selectedOptions[0]?.dataset.aircraftId;

            Array.from(seatSelect.options).forEach(function (option) {
                if (!option.value) {
                    return;
                }

                const isCompatible = option.dataset.aircraftId === aircraftId;
                option.hidden = !isCompatible;
                option.disabled = !isCompatible;

                if (!isCompatible && option.selected) {
                    seatSelect.value = '';
                }
            });
        }

        flightSelect.addEventListener('change', filterAircraftSeats);
        filterAircraftSeats();
    });
</script>
