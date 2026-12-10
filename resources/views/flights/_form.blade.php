@php
    $flight = $data ?? null;
@endphp

@if ($airports->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        No active airports are available. <a class="font-semibold underline" href="{{ route('role.airports.create') }}">Add an airport</a> before scheduling a flight.
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="airline_id" class="field-label">Airline</label>
        <select id="airline_id" name="airline_id" class="input-control">
            <option value="">Select airline</option>
            @foreach ($airlines as $airline)
                <option value="{{ $airline->id }}"
                    @selected((string) old('airline_id', $flight?->airline_id) === (string) $airline->id)>
                    {{ $airline->name }} ({{ $airline->airline_code }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('airline_id')" />
    </div>

    <x-crud.field
        name="flight_number"
        label="Flight number"
        :value="$flight?->flight_number"
        placeholder="AB123"
        maxlength="20"
    />

    <div class="space-y-1.5">
        <label for="aircraft_id" class="field-label">Aircraft</label>
        <select id="aircraft_id" name="aircraft_id" class="input-control">
            <option value="">Select aircraft</option>
            @foreach ($aircraft as $aircraftRecord)
                <option value="{{ $aircraftRecord->id }}"
                    @selected((string) old('aircraft_id', $flight?->aircraft_id) === (string) $aircraftRecord->id)>
                    {{ $aircraftRecord->model }} — {{ $aircraftRecord->aircraft_code }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('aircraft_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="status_id" class="field-label">Flight status</label>
        <select id="status_id" name="status_id" class="input-control">
            <option value="">Select status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}"
                    @selected((string) old('status_id', $flight?->status_id) === (string) $status->id)>
                    {{ $status->label ?: $status->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="departure_airport_id" class="field-label">Departure airport</label>
        <select id="departure_airport_id" name="departure_airport_id" class="input-control" required>
            <option value="">Select departure airport</option>
            @foreach ($airports as $airport)
                <option value="{{ $airport->id }}"
                    @selected((string) old('departure_airport_id', $flight?->departure_airport_id) === (string) $airport->id)>
                    {{ $airport->display_name ?: $airport->airport_code }} ({{ $airport->airport_code }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('departure_airport_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="arrival_airport_id" class="field-label">Arrival airport</label>
        <select id="arrival_airport_id" name="arrival_airport_id" class="input-control" required>
            <option value="">Select arrival airport</option>
            @foreach ($airports as $airport)
                <option value="{{ $airport->id }}"
                    @selected((string) old('arrival_airport_id', $flight?->arrival_airport_id) === (string) $airport->id)>
                    {{ $airport->display_name ?: $airport->airport_code }} ({{ $airport->airport_code }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('arrival_airport_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="departure_datetime" class="field-label">Departure date and time</label>
        <input
            id="departure_datetime"
            name="departure_datetime"
            type="datetime-local"
            value="{{ old('departure_datetime', $flight?->departure_datetime?->format('Y-m-d\TH:i')) }}"
            class="input-control"
        >
        <x-input-error :messages="$errors->get('departure_datetime')" />
    </div>

    <div class="space-y-1.5">
        <label for="arrival_datetime" class="field-label">Arrival date and time</label>
        <input
            id="arrival_datetime"
            name="arrival_datetime"
            type="datetime-local"
            value="{{ old('arrival_datetime', $flight?->arrival_datetime?->format('Y-m-d\TH:i')) }}"
            class="input-control"
        >
        <x-input-error :messages="$errors->get('arrival_datetime')" />
    </div>
</div>

@unless ($flight)
    <section
        x-data="{ hasReturnFlight: @js((bool) old('has_return_flight', false)) }"
        class="space-y-4 rounded-xl border border-slate-200 bg-slate-50 p-5"
    >
        <label class="flex cursor-pointer items-start gap-3">
            <input
                type="checkbox"
                name="has_return_flight"
                id="has_return_flight"
                value="1"
                x-model="hasReturnFlight"
                @checked(old('has_return_flight', false))
                aria-controls="return-flight-fields"
                class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500"
            >
            <span>
                <span class="block text-sm font-semibold text-slate-900">Add return flight</span>
                <span class="mt-1 block text-sm text-slate-600">Create the reverse route as a second flight in the same submission.</span>
            </span>
        </label>

        <div id="return-flight-fields" x-cloak x-show="hasReturnFlight" class="space-y-4 border-t border-slate-200 pt-4">
            <div class="rounded-lg border border-blue-100 bg-blue-50 px-4 py-3 text-sm text-blue-900">
                The return route will automatically reverse the departure and arrival airports above.
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <x-crud.field
                    name="return_flight_number"
                    label="Return flight number"
                    :value="old('return_flight_number')"
                    placeholder="AB124"
                    maxlength="20"
                    x-bind:required="hasReturnFlight"
                />

                <div class="space-y-1.5">
                    <label for="return_aircraft_id" class="field-label">Return aircraft</label>
                    <select id="return_aircraft_id" name="return_aircraft_id" class="input-control" x-bind:required="hasReturnFlight">
                        <option value="">Select aircraft</option>
                        @foreach ($aircraft as $aircraftRecord)
                            <option value="{{ $aircraftRecord->id }}"
                                @selected((string) old('return_aircraft_id') === (string) $aircraftRecord->id)>
                                {{ $aircraftRecord->model }} — {{ $aircraftRecord->aircraft_code }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('return_aircraft_id')" />
                </div>

                <div class="space-y-1.5">
                    <label for="return_status_id" class="field-label">Return flight status</label>
                    <select id="return_status_id" name="return_status_id" class="input-control" x-bind:required="hasReturnFlight">
                        <option value="">Select status</option>
                        @foreach ($statuses as $status)
                            <option value="{{ $status->id }}"
                                @selected((string) old('return_status_id') === (string) $status->id)>
                                {{ $status->label ?: $status->value }}
                            </option>
                        @endforeach
                    </select>
                    <x-input-error :messages="$errors->get('return_status_id')" />
                </div>

                <x-crud.field
                    name="return_departure_datetime"
                    label="Return departure date and time"
                    type="datetime-local"
                    :value="old('return_departure_datetime')"
                    x-bind:required="hasReturnFlight"
                />

                <x-crud.field
                    name="return_arrival_datetime"
                    label="Return arrival date and time"
                    type="datetime-local"
                    :value="old('return_arrival_datetime')"
                    x-bind:required="hasReturnFlight"
                />
            </div>
        </div>
    </section>
@endunless
