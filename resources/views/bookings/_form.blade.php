@php
    $currentBooking = $booking ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="user_id" class="field-label">Customer</label>
        <select id="user_id" name="user_id" class="input-control" required>
            <option value="">Select customer</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((string) old('user_id', $currentBooking?->user_id) === (string) $user->id)>
                    {{ $user->name ?: $user->email }} — {{ $user->email }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('user_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="flight_id" class="field-label">Flight</label>
        <select id="flight_id" name="flight_id" class="input-control" required>
            <option value="">Select flight</option>
            @foreach ($flights as $flight)
                <option value="{{ $flight->id }}" @selected((string) old('flight_id', $currentBooking?->flight_id) === (string) $flight->id)>
                    {{ $flight->flight_number }} — {{ $flight->airline?->name ?: 'Airline' }} ({{ $flight->departure_datetime->format('Y-m-d H:i') }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('flight_id')" />
    </div>

    <x-crud.field
        name="booking_reference"
        label="Booking reference"
        :value="$currentBooking?->booking_reference"
        maxlength="30"
        required
    />

    <x-crud.field
        name="pnr"
        label="PNR (optional)"
        :value="$currentBooking?->pnr"
        maxlength="20"
    />

    <div class="space-y-1.5">
        <label for="status_id" class="field-label">Booking status</label>
        <select id="status_id" name="status_id" class="input-control" required>
            <option value="">Select status</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}" @selected((string) old('status_id', $currentBooking?->status_id) === (string) $status->id)>
                    {{ $status->label ?: $status->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="currency_id" class="field-label">Currency</label>
        <select id="currency_id" name="currency_id" class="input-control" required>
            <option value="">Select currency</option>
            @foreach ($currencies as $currency)
                <option value="{{ $currency->id }}" @selected((string) old('currency_id', $currentBooking?->currency_id) === (string) $currency->id)>
                    {{ $currency->value }} — {{ $currency->label ?: $currency->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('currency_id')" />
    </div>

    <x-crud.field
        name="booked_at"
        label="Booked at"
        type="datetime-local"
        :value="$currentBooking?->booked_at?->format('Y-m-d\TH:i')"
    />

    <div class="sm:col-span-2">
        <p class="text-xs text-slate-500">
            Total is calculated by the server from this booking’s seat and add-on records. It cannot be entered here.
            Changing status to Cancelled records the cancellation time automatically.
        </p>
    </div>
</div>
