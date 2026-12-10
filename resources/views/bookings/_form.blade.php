@php($booking = $data ?? null)

@if ($errors->any())
    <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
@endif

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5">
        <label for="user_id" class="field-label">Customer</label>
        <select id="user_id" name="user_id" class="input-control" required>
            <option value="">Select customer</option>
            @foreach ($users as $user)
                <option value="{{ $user->id }}" @selected((string) old('user_id', $booking?->user_id) === (string) $user->id)>{{ $user->name }} — {{ $user->email }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('user_id')" />
    </div>
    <div class="space-y-1.5">
        <label for="flight_id" class="field-label">Primary flight</label>
        <select id="flight_id" name="flight_id" class="input-control" required>
            <option value="">Select flight</option>
            @foreach ($flights as $flight)
                <option value="{{ $flight->id }}" @selected((string) old('flight_id', $booking?->flight_id) === (string) $flight->id)>
                    {{ $flight->flight_number }} — {{ $flight->airline?->name }} ({{ $flight->departureAirport?->airport_code }} to {{ $flight->arrivalAirport?->airport_code }}, {{ $flight->departure_datetime->format('Y-m-d H:i') }})
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('flight_id')" />
    </div>
    <x-crud.field name="booking_reference" label="Booking reference" :value="$booking?->booking_reference" :is-required="true" maxlength="30" />
    <x-crud.field name="pnr" label="PNR" :value="$booking?->pnr" maxlength="20" />
    <div class="space-y-1.5">
        <label for="status_id" class="field-label">Status</label>
        <select id="status_id" name="status_id" class="input-control" required>
            @foreach ($statuses as $status)
                <option value="{{ $status->id }}" @selected((string) old('status_id', $booking?->status_id) === (string) $status->id)>{{ $status->label ?: $status->value }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('status_id')" />
    </div>
    <div class="space-y-1.5">
        <label for="currency_id" class="field-label">Currency</label>
        <select id="currency_id" name="currency_id" class="input-control" required>
            @foreach ($currencies as $currency)
                <option value="{{ $currency->id }}" @selected((string) old('currency_id', $booking?->currency_id) === (string) $currency->id)>{{ $currency->value }} — {{ $currency->label ?: $currency->value }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('currency_id')" />
    </div>
    <x-crud.field name="contact_email" label="Contact email" type="email" :value="$booking?->contact_email" maxlength="150" />
    <x-crud.field name="contact_phone_country_code" label="Phone country code" :value="$booking?->contact_phone_country_code" maxlength="10" />
    <x-crud.field name="contact_phone" label="Contact phone" :value="$booking?->contact_phone" maxlength="30" />
    <div class="space-y-1.5">
        <label for="contact_updates" class="field-label">Contact updates by</label>
        <select id="contact_updates" name="contact_updates" class="input-control">
            @foreach (['email' => 'Email', 'sms' => 'SMS', 'whatsapp' => 'WhatsApp', 'both' => 'Email and SMS', 'none' => 'No updates'] as $value => $label)
                <option value="{{ $value }}" @selected(old('contact_updates', $booking?->contact_updates) === $value)>{{ $label }}</option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('contact_updates')" />
    </div>
    <div class="space-y-3 sm:col-span-2">
        <label class="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="marketing_opt_in" value="1" @checked(old('marketing_opt_in', $booking?->marketing_opt_in))> Marketing opt-in</label>
        <label class="flex items-center gap-2 text-sm font-medium text-slate-700"><input type="checkbox" name="has_no_mobile" value="1" @checked(old('has_no_mobile', $booking?->has_no_mobile))> Customer has no mobile number</label>
    </div>
</div>
<p class="text-xs text-slate-500">The total amount is calculated from the booking’s passenger fares, seats, and add-ons. It is not entered manually.</p>
