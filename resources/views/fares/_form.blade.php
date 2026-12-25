@php
    $fare = $data ?? null;
@endphp

@if ($flights->isEmpty())
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
        No flights are available. <a class="font-semibold underline" href="{{ route('role.flights.create') }}">Create a flight</a> before adding a fare.
    </div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="flight_id" class="field-label">Flight</label>
        <select id="flight_id" name="flight_id" class="input-control" required>
            <option value="">Select flight</option>
            @foreach ($flights as $flight)
                <option value="{{ $flight->id }}"
                    @selected((string) old('flight_id', $fare?->flight_id) === (string) $flight->id)>
                    {{ $flight->flight_number }} — {{ $flight->departureAirport?->airport_code }} to {{ $flight->arrivalAirport?->airport_code }}
                    ({{ $flight->departure_datetime->format('Y-m-d H:i') }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('flight_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="seat_class_id" class="field-label">Cabin class</label>
        <select id="seat_class_id" name="seat_class_id" class="input-control" required>
            <option value="">Select cabin class</option>
            @foreach ($seatClasses as $seatClass)
                <option value="{{ $seatClass->id }}"
                    @selected((string) old('seat_class_id', $fare?->seat_class_id) === (string) $seatClass->id)>
                    {{ $seatClass->label ?: $seatClass->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('seat_class_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="currency_id" class="field-label">Currency</label>
        <select id="currency_id" name="currency_id" class="input-control" required>
            <option value="">Select currency</option>
            @foreach ($currencies as $currency)
                <option value="{{ $currency->id }}"
                    @selected((string) old('currency_id', $fare?->currency_id) === (string) $currency->id)>
                    {{ $currency->value }} — {{ $currency->label ?: $currency->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('currency_id')" />
    </div>

    <x-crud.field
        name="base_fare"
        label="Base fare"
        type="number"
        :value="$fare?->base_fare"
        min="0"
        step="0.01"
    />

    <x-crud.field
        name="tax_amount"
        label="Tax amount"
        type="number"
        :value="$fare?->tax_amount ?? '0.00'"
        min="0"
        step="0.01"
    />

    <x-crud.field
        name="service_fee"
        label="Service fee"
        type="number"
        :value="$fare?->service_fee ?? '0.00'"
        min="0"
        step="0.01"
    />

    <div class="space-y-1.5">
        <label class="field-label" for="total_fare_display">Total fare</label>
        <input id="total_fare_display" type="text" value="Calculated on save" class="input-control bg-slate-50" readonly>
        <input type="hidden" name="total_fare" value="{{ old('total_fare', $fare?->total_fare ?? '0.00') }}">
        <p class="text-xs text-slate-500">The server calculates the total from base fare, tax, and service fee when you save.</p>
        <x-input-error :messages="$errors->get('total_fare')" />
    </div>

    <div class="space-y-1.5">
        <label for="is_active" class="field-label">Availability</label>
        <select id="is_active" name="is_active" class="input-control">
            <option value="1" @selected((string) old('is_active', $fare?->is_active ?? 1) === '1')>Active</option>
            <option value="0" @selected((string) old('is_active', $fare?->is_active ?? 1) === '0')>Inactive</option>
        </select>
        <x-input-error :messages="$errors->get('is_active')" />
    </div>

    <div class="space-y-1.5">
        <label for="is_promotional" class="field-label">Fare type</label>
        <select id="is_promotional" name="is_promotional" class="input-control">
            <option value="0" @selected((string) old('is_promotional', $fare?->is_promotional ?? 0) === '0')>Standard fare</option>
            <option value="1" @selected((string) old('is_promotional', $fare?->is_promotional ?? 0) === '1')>Promotional fare</option>
        </select>
        <x-input-error :messages="$errors->get('is_promotional')" />
    </div>
</div>

<section class="mt-6" aria-labelledby="baggage-allowance-heading">
    <h2 id="baggage-allowance-heading" class="border-b border-slate-200 pb-3 text-base font-bold text-[#18315d]">Included Baggage Allowance</h2>
    <p class="mt-3 text-xs text-slate-500">Included baggage is free and is not added to the payment total.</p>

    <div class="mt-4 grid gap-5 sm:grid-cols-2">
        <div class="space-y-1.5">
            <label for="cabin_baggage_kg" class="field-label">Cabin Baggage (kg)</label>
            <input id="cabin_baggage_kg" name="cabin_baggage_kg" type="number" min="0" max="999999" step="0.01" required
                value="{{ old('cabin_baggage_kg', $fare?->cabin_baggage_kg ?? 7) }}" class="input-control">
            <p class="text-xs leading-5 text-slate-500">Small hand luggage that passengers can carry inside the aircraft cabin.</p>
            <x-input-error :messages="$errors->get('cabin_baggage_kg')" />
        </div>

        <div class="space-y-1.5">
            <label for="checked_baggage_kg" class="field-label">Checked Baggage (kg)</label>
            <input id="checked_baggage_kg" name="checked_baggage_kg" type="number" min="0" max="999999" step="0.01" required
                value="{{ old('checked_baggage_kg', $fare?->checked_baggage_kg ?? 20) }}" class="input-control">
            <p class="text-xs leading-5 text-slate-500">Luggage that passengers check in at the airport counter and transport in the aircraft cargo hold.</p>
            <x-input-error :messages="$errors->get('checked_baggage_kg')" />
        </div>
    </div>
</section>
