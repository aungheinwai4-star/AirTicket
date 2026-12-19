@extends('layouts.public')

@section('title', 'Payment')

@section('content')
<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] pb-12">
    <main class="mx-auto max-w-[1080px] px-4 pb-12 pt-7 sm:px-6">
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

            <form id="payment-form" class="mt-6" method="POST" action="{{ route('payment.process') }}">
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
        @else
            <section class="rounded border border-slate-200 bg-white p-6 text-sm text-slate-600 shadow-sm" role="status">
                No booking was found. <a href="{{ route('home') }}" class="font-semibold text-[#1265d8] hover:underline">Search for a flight</a> to start a booking.
            </section>
        @endif
    </main>
</div>
@endsection
