@extends('layouts.public')

@section('title', 'Payment')

@section('content')
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] pb-12">
    <main
        x-data="{ kpayModalOpen: false, kpayReceiptName: '', kpayReceiptPreview: '', kpayReceiptError: '' }"
        @keydown.escape.window="kpayModalOpen = false"
        class="mx-auto max-w-[1080px] px-4 pb-12 pt-7 sm:px-6"
    >
        <a href="{{ route('flights.booking-review', $booking['bookingQuery'] ?? []) }}" class="inline-flex items-center gap-2 text-sm font-bold tracking-wide text-[#1265d8] hover:underline">
            <span aria-hidden="true">‹</span> BACK TO REVIEW
        </a>

        <header class="mb-6 mt-7">
            <h1 class="font-serif text-3xl font-medium tracking-tight text-[#0b347b] sm:text-4xl">Select payment method</h1>
            <p class="mt-3 text-sm text-slate-600">Choose how you would like to pay for your booking.</p>
        </header>

        @if (is_array($booking))
            <div
                data-seat-hold-countdown
                data-hold-expires-at="{{ $booking['seatHoldExpiresAt'] ?? '' }}"
                data-expired-url="{{ route('flights.seat-hold-expired', $booking['bookingQuery'] + ['seat_hold_expired' => 1], false) }}"
                data-seat-selection-url="{{ route('flights.seats', $booking['bookingQuery'] + ['seat_hold_expired' => 1], false) }}"
                class="mb-6 flex justify-end"
                hidden
            >
                <p data-seat-hold-message aria-live="polite" class="sr-only">Complete your booking before the countdown ends.</p>
                <time data-seat-hold-time aria-live="off" aria-label="Seat hold time remaining" class="inline-flex min-w-[5.5rem] items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 font-mono text-xl font-bold tracking-wider tabular-nums text-[#0b347b] shadow-sm">02:00</time>
            </div>
            <x-seat-hold-expiration-modal />

            <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div class="space-y-4">
                    <section class="rounded border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="payment-method-title">
                        <h2 id="payment-method-title" class="text-lg font-semibold text-[#0b315f]">Payment method</h2>
                        <p class="mt-1.5 text-sm leading-5 text-slate-600">Choose Stripe test payment or KBZ Pay test payment.</p>

                        <fieldset class="mt-4 space-y-3">
                            <legend class="sr-only">Choose payment method</legend>
                            <label class="flex cursor-pointer items-start gap-3 rounded border border-[#2879d0] bg-white p-4">
                                <input type="radio" name="gateway" value="stripe" form="payment-form" required class="mt-1 border-slate-300 text-blue-700 focus:ring-blue-500">
                                <span>
                                    <span class="block font-semibold text-slate-800">Stripe Payment (Test)</span>
                                    <span class="mt-1 block text-xs leading-5 text-slate-500">Use Stripe test mode to complete a card payment.</span>
                                </span>
                            </label>
                            <label class="flex cursor-pointer items-start gap-3 rounded border border-slate-300 bg-white p-4">
                                <input type="radio" name="gateway" value="kbz" form="payment-form" required class="mt-1 border-slate-300 text-blue-700 focus:ring-blue-500">
                                <span>
                                    <span class="block font-semibold text-slate-800">KBZ Pay (Test)</span>
                                    <span class="mt-1 block text-xs leading-5 text-slate-500">Use the test-mode KBZ Pay confirmation.</span>
                                </span>
                            </label>
                        </fieldset>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 bg-[#eef2f7] px-4 py-3">
                            <span class="font-semibold text-[#0b347b]">Total to be paid</span>
                            <span class="text-right">
                                <span class="block text-xl font-semibold text-[#0b347b]">{{ $booking['currency'] }} {{ number_format($booking['total'], 2) }}</span>
                                <span class="text-xs text-slate-500">Calculated from this booking</span>
                            </span>
                        </div>
                    </section>

                    <section class="bg-[#e6ebf2] p-5 sm:p-7" aria-labelledby="terms-title">
                        <h2 id="terms-title" class="font-bold text-[#0b347b]">Read and accept terms and conditions</h2>
                        <ul class="mt-4 space-y-2 text-sm text-[#1265d8]">
                            <li>› Fare rules and conditions</li>
                            <li>› General conditions of carriage</li>
                            <li>› Conditions of use</li>
                            <li>› Privacy notice</li>
                            <li>› Restrictions on carrying dangerous items</li>
                        </ul>
                        <p class="mt-4 text-xs leading-5 text-slate-600">Stripe test payments use test card details in Stripe Checkout. KBZ Pay is available in test mode.</p>
                        @if ($errors->any())
                            <p role="alert" class="mt-3 text-sm font-medium text-rose-700">{{ $errors->first() }}</p>
                        @endif
                    </section>
                </div>

                <aside class="lg:sticky lg:top-24">
                    <section class="rounded border border-slate-200 bg-white p-5 shadow-sm" aria-labelledby="booking-summary-title">
                        <h2 id="booking-summary-title" class="text-base font-bold text-[#0b347b]">Booking summary</h2>
                        <p class="mt-2 text-sm text-slate-600">
                            {{ $booking['flightSearch']['from'] }} – {{ $booking['flightSearch']['to'] }}
                            · {{ $booking['flight']['flight_number'] }}
                            · {{ $booking['passengerSummary'] }}
                        </p>
                        <ul class="mt-3 divide-y divide-slate-100 text-sm">
                            @foreach ($booking['passengers'] as $passenger)
                                <li class="flex items-center justify-between gap-3 py-2">
                                    <span class="text-slate-600">Passenger {{ $passenger['number'] }}</span>
                                    <span class="text-right font-medium text-slate-800">{{ collect($passenger['addons'])->pluck('name')->join(', ') ?: 'No add-ons' }}</span>
                                </li>
                            @endforeach
                        </ul>
                        <dl class="mt-3 space-y-2 border-t border-slate-200 pt-3 text-sm">
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-600">Flight fare</dt>
                                <dd class="font-medium text-slate-800">{{ $booking['currency'] }} {{ number_format($booking['baseFare'], 2) }}</dd>
                            </div>
                            <div class="flex justify-between gap-3">
                                <dt class="text-slate-600">Add-ons</dt>
                                <dd class="font-medium text-slate-800">{{ $booking['currency'] }} {{ number_format($booking['addOnTotal'], 2) }}</dd>
                            </div>
                            @if ($booking['seatTotal'] > 0)
                                <div class="flex justify-between gap-3"><dt class="text-slate-600">Seats</dt><dd class="font-medium text-slate-800">{{ $booking['currency'] }} {{ number_format($booking['seatTotal'], 2) }}</dd></div>
                            @endif
                            <div class="flex justify-between gap-3 border-t border-slate-200 pt-3 font-bold">
                                <dt class="text-slate-900">Total</dt>
                                <dd class="text-[#0b347b]">{{ $booking['currency'] }} {{ number_format($booking['total'], 2) }}</dd>
                            </div>
                        </dl>
                    </section>
                </aside>
            </div>

            <form
                id="payment-form"
                x-ref="paymentForm"
                class="mt-6"
                method="POST"
                action="{{ route('payment.process') }}"
                enctype="multipart/form-data"
                @submit.prevent="document.querySelector('input[name=gateway]:checked')?.value === 'kbz' ? (kpayReceiptName ? $refs.paymentForm.submit() : (kpayModalOpen = true, kpayReceiptError = 'Please upload a payment screenshot before confirming.')) : $refs.paymentForm.submit()"
            >
                @csrf
                <input type="hidden" name="booking_id" value="{{ $booking['id'] }}">
                <div class="flex flex-col gap-5 rounded border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <label class="flex cursor-pointer items-start gap-3 text-sm leading-6 text-slate-700">
                        <input type="checkbox" name="terms" value="1" required class="mt-1 rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                        <span>I acknowledge and accept the payment terms and conditions described above.</span>
                    </label>
                    <button type="submit" class="inline-flex min-h-12 shrink-0 items-center justify-center rounded bg-blue-600 px-7 text-sm font-bold tracking-widest text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        CONTINUE TO PAYMENT
                    </button>
                </div>
            </form>

            <div
                x-cloak
                x-show="kpayModalOpen"
                role="dialog"
                aria-modal="true"
                aria-labelledby="kpay-modal-title"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/75 p-4"
                @click.self="kpayModalOpen = false"
            >
                <div
                    class="overflow-y-auto rounded-xl bg-white p-3 shadow-2xl"
                    style="width: 320px; height: 320px; max-width: calc(100vw - 32px); max-height: calc(100vh - 32px)"
                >
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <h2 id="kpay-modal-title" class="text-base font-bold text-[#0b347b]">Scan KPay QR</h2>
                            <p class="mt-0.5 text-xs text-slate-500">Complete the test payment confirmation.</p>
                        </div>
                        <button type="button" @click="kpayModalOpen = false" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-slate-500 transition hover:bg-slate-100" aria-label="Close KPay payment modal">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                        </button>
                    </div>
                    <div class="mt-2 rounded-lg border border-slate-200 bg-slate-50 p-2 text-center">
                        <img src="{{ asset('images/kpay_QR.png.webp') }}" alt="KPay test payment QR code" class="mx-auto h-28 w-28 max-w-full rounded-md object-contain">
                        <p class="mt-1 text-[10px] font-semibold text-[#0b347b]">{{ $booking['currency'] }} {{ number_format($booking['total'], 2) }}</p>
                    </div>
                    <div class="mt-4">
                        <input
                            id="kpay_receipt"
                            type="file"
                            name="kpay_receipt"
                            form="payment-form"
                            accept="image/jpeg,image/png,image/webp"
                            class="sr-only"
                            @change="const file = $event.target.files[0]; kpayReceiptName = file ? file.name : ''; kpayReceiptError = ''; if (file) { const reader = new FileReader(); reader.onload = event => kpayReceiptPreview = event.target.result; reader.readAsDataURL(file); } else { kpayReceiptPreview = ''; }"
                        >
                        <label for="kpay_receipt" class="flex min-h-11 cursor-pointer items-center justify-center gap-2 rounded-lg border border-dashed border-blue-300 bg-blue-50 px-4 text-sm font-bold text-blue-700 hover:bg-blue-100">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L8 8m4-4 4 4"/><path d="M5 20h14"/></svg>
                            Upload payment screenshot
                        </label>
                        <p x-show="kpayReceiptName" x-text="kpayReceiptName" class="mt-2 truncate text-center text-xs font-medium text-slate-600"></p>
                        <img x-cloak x-show="kpayReceiptPreview" :src="kpayReceiptPreview" alt="Uploaded KPay payment screenshot preview" class="mx-auto mt-3 max-h-40 max-w-full rounded-lg border border-slate-200 object-contain">
                        <p x-show="kpayReceiptError" x-text="kpayReceiptError" class="mt-2 text-center text-xs font-medium text-rose-600"></p>
                    </div>
                    <div class="mt-5 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
                        <button type="button" @click="kpayModalOpen = false" class="inline-flex min-h-11 items-center justify-center rounded-lg border border-slate-300 px-5 text-sm font-bold text-slate-700 hover:bg-slate-50">Cancel</button>
                        <button type="submit" form="payment-form" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-bold text-white hover:bg-blue-700">Confirm payment</button>
                    </div>
                </div>
            </div>
        @else
            <section class="rounded border border-slate-200 bg-white p-6 text-sm text-slate-600 shadow-sm" role="status">
                No booking was found. <a href="{{ route('home') }}" class="font-semibold text-[#1265d8] hover:underline">Search for a flight</a> to start a booking.
            </section>
        @endif
    </main>
</div>
@endsection
