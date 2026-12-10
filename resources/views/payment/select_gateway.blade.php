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
            <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px]">
                <div class="space-y-4">
                    <section class="rounded border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="payment-method-title">
                        <h2 id="payment-method-title" class="text-lg font-semibold text-[#0b315f]">Payment method</h2>
                        <p class="mt-1.5 text-sm leading-5 text-slate-600">Payments may incur foreign transaction or currency conversion fees. Card verification may be required by your provider.</p>

                        <div class="mt-4 rounded border border-[#2879d0] bg-white p-3 sm:p-4">
                            <div class="flex items-start gap-3">
                                <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded-full border-2 border-[#2879d0]">
                                    <span class="h-2.5 w-2.5 rounded-full bg-[#2879d0]"></span>
                                </span>
                                <div class="flex-1">
                                    <h3 class="font-semibold text-slate-800">Credit / Debit card</h3>
                                    <div class="mt-1.5 flex flex-wrap gap-2 text-[10px] font-extrabold">
                                        <span class="rounded border border-slate-300 px-2 py-1 text-blue-900">VISA</span>
                                        <span class="rounded border border-slate-300 px-2 py-1 text-rose-700">Mastercard</span>
                                        <span class="rounded border border-slate-300 px-2 py-1 text-emerald-700">UATP</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 flex flex-wrap items-center justify-between gap-3 bg-[#eef2f7] px-4 py-3">
                            <span class="font-semibold text-[#0b347b]">Total to be paid</span>
                            <span class="text-right">
                                <span class="block text-xl font-semibold text-[#0b347b]">{{ $booking['currency'] }} {{ number_format($booking['total'], 2) }}</span>
                                <span class="text-xs text-slate-500">Calculated from this booking</span>
                            </span>
                        </div>
                    </section>

                    <section class="rounded border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-labelledby="card-details-title">
                        <h2 id="card-details-title" class="text-base font-semibold text-[#0b315f]">Credit / debit card details</h2>
                        <p class="mt-2 rounded-md border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-900">
                            Demo preview only. Do not enter real card details. Card information is not collected, stored, or sent.
                        </p>
                        <p class="mt-3 text-sm text-slate-600">Please complete all fields marked with *.</p>

                        <div class="mt-3 grid gap-2 sm:grid-cols-2" aria-label="Demo card fields">
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500 sm:col-span-2">Credit / Debit card number*</div>
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">Expiry date (MM/YY)*</div>
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">CVV*</div>
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500 sm:col-span-2">Name on credit / debit card*</div>
                        </div>

                        <h3 class="mt-5 text-sm font-bold text-[#0b347b]">Billing address</h3>
                        <div class="mt-2 grid gap-2 sm:grid-cols-2" aria-label="Demo billing address fields">
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500 sm:col-span-2">Address line 1*</div>
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500 sm:col-span-2">Address line 2</div>
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">Country / Region*</div>
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">City / Town*</div>
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">State / Province</div>
                            <div class="min-h-11 border-b-2 border-blue-200 bg-slate-50 px-3 py-3 text-sm text-slate-500">Postal code</div>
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
                        <p class="mt-4 text-xs leading-5 text-slate-600">Policy documents and payment processing are not configured in this demo.</p>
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

            <form class="mt-6" method="POST" action="{{ route('payment.demo-confirmation') }}">
                @csrf
                <input type="hidden" name="booking_id" value="{{ $booking['id'] }}">
                <div class="flex flex-col gap-5 rounded border border-slate-200 bg-white p-5 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                    <label class="flex cursor-pointer items-start gap-3 text-sm leading-6 text-slate-700">
                        <input type="checkbox" name="terms" value="1" required class="mt-1 rounded border-slate-300 text-blue-700 focus:ring-blue-500">
                        <span>I acknowledge and accept the demo terms and conditions described above.</span>
                    </label>
                    <button type="submit" class="inline-flex min-h-12 shrink-0 items-center justify-center rounded bg-blue-600 px-7 text-sm font-bold tracking-widest text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        CONFIRM PAYMENT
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
