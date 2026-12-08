@php
    $currentPayment = $payment ?? null;
    $currentStatus = $currentPayment?->paymentStatus?->key;
    $settled = $currentStatus === 'paid';
    $selectedBookingId = old('booking_id', $currentPayment?->booking_id);
    $selectedBooking = $bookings->firstWhere('id', (int) $selectedBookingId);
    $selectedCurrencyId = old('currency_id', $currentPayment?->currency_id ?? $selectedBooking?->currency_id);
    $selectedStatusId = old('payment_status_id', $currentPayment?->payment_status_id);
    $selectedMethodId = old('payment_method_id', $currentPayment?->payment_method_id);
    $amountValue = old('amount', $currentPayment?->amount);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="space-y-1.5 sm:col-span-2">
        <label for="booking_id" class="field-label">Booking</label>
        <select id="booking_id" name="booking_id" class="input-control" required @disabled($settled)>
            <option value="">Select booking</option>
            @foreach ($bookings as $bookingOption)
                <option value="{{ $bookingOption->id }}"
                    data-currency-id="{{ $bookingOption->currency_id }}"
                    data-balance-due="{{ $bookingOption->balance_due }}"
                    @selected((string) $selectedBookingId === (string) $bookingOption->id)>
                    {{ $bookingOption->booking_reference }}
                    — {{ $bookingOption->user?->name ?: $bookingOption->user?->email }}
                    — {{ $bookingOption->currency?->value }} {{ number_format((float) $bookingOption->balance_due, 2) }} due
                </option>
            @endforeach
        </select>
        @if ($settled)
            <input type="hidden" name="booking_id" value="{{ $currentPayment->booking_id }}">
        @endif
        <x-input-error :messages="$errors->get('booking_id')" />
        <p class="text-xs text-slate-500">The amount cannot exceed the booking's remaining unpaid balance.</p>
    </div>

    <div class="space-y-1.5">
        <label for="payment_method_id" class="field-label">Payment method</label>
        <select id="payment_method_id" name="payment_method_id" class="input-control" required @disabled($settled)>
            <option value="">Select payment method</option>
            @foreach ($paymentMethods as $method)
                <option value="{{ $method->id }}" @selected((string) $selectedMethodId === (string) $method->id)>
                    {{ $method->label ?: $method->value }}
                </option>
            @endforeach
        </select>
        @if ($settled)
            <input type="hidden" name="payment_method_id" value="{{ $currentPayment->payment_method_id }}">
        @endif
        <x-input-error :messages="$errors->get('payment_method_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="payment_status_id" class="field-label">Payment status</label>
        <select id="payment_status_id" name="payment_status_id" class="input-control" required>
            <option value="">Select status</option>
            @foreach ($paymentStatuses as $status)
                @if (
                    ($currentStatus === 'paid' && in_array($status->key, ['paid', 'refunded'], true))
                    || ($currentStatus !== 'paid' && $status->key !== 'refunded')
                )
                    <option value="{{ $status->id }}" @selected((string) $selectedStatusId === (string) $status->id)>
                        {{ $status->label ?: $status->value }}
                    </option>
                @endif
            @endforeach
        </select>
        <x-input-error :messages="$errors->get('payment_status_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="currency_id" class="field-label">Currency</label>
        <select id="currency_id" name="currency_id" class="input-control" required @disabled($settled)>
            <option value="">Select currency</option>
            @foreach ($currencies as $currency)
                <option value="{{ $currency->id }}" @selected((string) $selectedCurrencyId === (string) $currency->id)>
                    {{ $currency->value }} — {{ $currency->label ?: $currency->value }}
                </option>
            @endforeach
        </select>
        @if ($settled)
            <input type="hidden" name="currency_id" value="{{ $currentPayment->currency_id }}">
        @endif
        <x-input-error :messages="$errors->get('currency_id')" />
    </div>

    <div class="space-y-1.5">
        <label for="amount" class="field-label">Amount</label>
        <input id="amount" name="amount" type="number" min="0" step="0.01" value="{{ $amountValue }}" class="input-control" required @readonly($settled)>
        <x-input-error :messages="$errors->get('amount')" />
    </div>

    <x-crud.field
        name="transaction_reference"
        label="Transaction reference (optional)"
        :value="$currentPayment?->transaction_reference"
        maxlength="100"
        :readonly="$settled"
    />

    <x-crud.field
        name="gateway_name"
        label="Gateway name (optional)"
        :value="$currentPayment?->gateway_name"
        maxlength="100"
        :readonly="$settled"
    />

    <x-crud.field
        name="gateway_transaction_id"
        label="Gateway transaction ID (optional)"
        :value="$currentPayment?->gateway_transaction_id"
        maxlength="150"
        :readonly="$settled"
    />

    <x-crud.field
        name="paid_at"
        label="Paid at (optional)"
        type="datetime-local"
        :value="$currentPayment?->paid_at?->format('Y-m-d\TH:i')"
        :readonly="$settled"
    />

    <div class="space-y-1.5 sm:col-span-2">
        <label for="failure_reason" class="field-label">Failure reason (optional)</label>
        <textarea id="failure_reason" name="failure_reason" rows="3" maxlength="2000" class="input-control">{{ old('failure_reason', $currentPayment?->failure_reason) }}</textarea>
        <x-input-error :messages="$errors->get('failure_reason')" />
    </div>

    <div class="sm:col-span-2">
        <p class="text-xs text-slate-500">
            The service validates the amount against the current booking balance. A paid payment is timestamped automatically;
            its transaction details cannot be changed and it can only be marked refunded.
        </p>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const bookingSelect = document.getElementById('booking_id');
        const currencySelect = document.getElementById('currency_id');
        const amountInput = document.getElementById('amount');

        if (!bookingSelect || !currencySelect || !amountInput || bookingSelect.disabled) return;

        bookingSelect.addEventListener('change', function () {
            const option = bookingSelect.selectedOptions[0];

            if (!option || !option.value) return;

            currencySelect.value = option.dataset.currencyId;
            amountInput.value = option.dataset.balanceDue || '0.00';
        });
    });
</script>
