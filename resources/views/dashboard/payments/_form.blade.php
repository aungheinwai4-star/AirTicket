@php
    $payment = $data ?? null;
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5 sm:col-span-2">
        <label for="booking_id" class="field-label">Booking</label>
        <select id="booking_id" name="booking_id" class="input-control" @disabled($payment !== null)>
            <option value="">Select booking</option>
            @foreach ($bookings as $booking)
                <option value="{{ $booking->id }}"
                    @selected((string) old('booking_id', $payment?->booking_id) === (string) $booking->id)>
                    {{ $booking->booking_reference }}{{ $booking->pnr ? ' · '.$booking->pnr : '' }}
                    · Balance {{ $booking->balance_due }}
                </option>
            @endforeach
        </select>
        @if ($payment !== null)
            <input type="hidden" name="booking_id" value="{{ $payment->booking_id }}">
        @endif
        <x-input-error :messages="$errors->get('booking_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="payment_method_id" class="field-label">Payment method</label>
        <select id="payment_method_id" name="payment_method_id" class="input-control">
            <option value="">Select payment method</option>
            @foreach ($paymentMethods as $method)
                <option value="{{ $method->id }}"
                    @selected((string) old('payment_method_id', $payment?->payment_method_id) === (string) $method->id)>
                    {{ $method->label ?: $method->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('payment_method_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="payment_status_id" class="field-label">Payment status</label>
        <select id="payment_status_id" name="payment_status_id" class="input-control">
            <option value="">Select payment status</option>
            @foreach ($paymentStatuses as $status)
                <option value="{{ $status->id }}"
                    @selected((string) old('payment_status_id', $payment?->payment_status_id) === (string) $status->id)>
                    {{ $status->label ?: $status->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('payment_status_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="currency_id" class="field-label">Currency</label>
        <select id="currency_id" name="currency_id" class="input-control">
            <option value="">Select currency</option>
            @foreach ($currencies as $currency)
                <option value="{{ $currency->id }}"
                    @selected((string) old('currency_id', $payment?->currency_id) === (string) $currency->id)>
                    {{ $currency->label ?: $currency->value }}
                </option>
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('currency_id')" />
    </div>

    <x-crud.field
        name="amount"
        label="Amount"
        type="number"
        step="0.01"
        min="0"
        :value="$payment?->amount"
        placeholder="0.00"
    />

    <x-crud.field
        name="transaction_reference"
        label="Transaction reference"
        :value="$payment?->transaction_reference"
        maxlength="100"
        placeholder="PAY-..."
    />

    <x-crud.field
        name="gateway_name"
        label="Gateway name"
        :value="$payment?->gateway_name"
        maxlength="100"
        placeholder="Stripe, PayPal..."
    />

    <x-crud.field
        name="gateway_transaction_id"
        label="Gateway transaction ID"
        :value="$payment?->gateway_transaction_id"
        maxlength="150"
        placeholder="Gateway transaction ID"
    />

    <x-crud.field
        name="paid_at"
        label="Paid at"
        type="datetime-local"
        :value="$payment?->paid_at?->format('Y-m-d\TH:i')"
    />

    <x-crud.field
        name="failure_reason"
        label="Failure reason"
        type="textarea"
        :value="$payment?->failure_reason"
        maxlength="2000"
        rows="4"
        class="sm:col-span-2"
    />
</div>
