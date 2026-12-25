@extends('layouts.public')

@section('title', 'Booking confirmation')

@section('content')
@php
    $airports = $booking['airportLabels'] ?? [];
@endphp

<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] px-4 pb-12 pt-8 sm:px-6">
    <main class="mx-auto max-w-3xl">
        <section class="rounded-xl border border-slate-200 bg-white px-5 py-8 shadow-sm sm:px-10 sm:py-10">
            <div @class([
                'mx-auto flex h-14 w-14 items-center justify-center rounded-full',
                'bg-emerald-50 text-emerald-600' => $paymentConfirmed,
                'bg-amber-50 text-amber-700' => ! $paymentConfirmed,
            ])>
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    @if ($paymentConfirmed)
                        <path d="m5 12 4 4L19 6"/>
                    @else
                        <circle cx="12" cy="12" r="9"/>
                        <path d="M12 7v5l3 2"/>
                    @endif
                </svg>
            </div>
            <div class="mt-4 text-center">
                <p @class([
                    'text-xs font-bold uppercase tracking-[0.18em]',
                    'text-emerald-700' => $paymentConfirmed,
                    'text-amber-700' => ! $paymentConfirmed,
                ])>{{ $paymentConfirmed ? 'Payment confirmed' : 'Payment status: '.$payment['status'] }}</p>
                <h1 class="mt-2 font-serif text-3xl font-semibold tracking-tight text-[#0b347b]">
                    {{ $paymentConfirmed
                        ? 'Your booking details are ready'
                        : ($payment['status_key'] === 'pending' ? 'Your payment is being reviewed' : 'Your payment needs attention') }}
                </h1>
                <p class="mt-2 text-sm text-slate-600">Your payment reference is <strong class="text-slate-900">{{ $payment['payment_id'] }}</strong></p>
            </div>
            @if (session('status'))
                <div role="status" class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
            @endif
            @if ($errors->any())
                <div role="alert" class="mt-5 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
            @endif
            @if (! $paymentConfirmed)
                <div role="status" class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    @if ($payment['status_key'] === 'pending')
                        Your booking is not confirmed yet. E-tickets will be available after your payment has been verified.
                    @else
                        Your booking is not confirmed. Please contact support about this payment before trying again.
                    @endif
                </div>
            @elseif ($ticketError)
                <div role="alert" class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ $ticketError }}</div>
            @elseif ($tickets->isEmpty())
                <div role="status" class="mt-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    No e-tickets could be issued because no active seat assignments were found for this booking. Please contact support for help.
                </div>
            @endif

            <section @class([
                'mt-6 rounded-lg border px-4 py-4',
                'border-emerald-200 bg-emerald-50' => $paymentConfirmed,
                'border-amber-200 bg-amber-50' => ! $paymentConfirmed,
            ]) aria-labelledby="payment-confirmation-title">
                <h2 id="payment-confirmation-title" @class([
                    'font-bold',
                    'text-emerald-900' => $paymentConfirmed,
                    'text-amber-900' => ! $paymentConfirmed,
                ])>{{ $paymentConfirmed ? 'Verified payment' : 'Payment details' }}</h2>
                <dl class="mt-3 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Booking Reference</dt><dd class="mt-1 font-semibold text-slate-900">{{ $payment['booking_reference'] }}</dd></div>
                    <div><dt class="text-slate-500">Payment ID</dt><dd class="mt-1 font-semibold text-slate-900">{{ $payment['payment_id'] }}</dd></div>
                    <div><dt class="text-slate-500">Transaction ID</dt><dd class="mt-1 break-all font-semibold text-slate-900">{{ $payment['transaction_id'] ?: '—' }}</dd></div>
                    <div><dt class="text-slate-500">Payment Method</dt><dd class="mt-1 font-semibold text-slate-900">{{ $payment['payment_method'] }}</dd></div>
                    <div><dt class="text-slate-500">Payment Amount</dt><dd class="mt-1 font-semibold text-slate-900">{{ $payment['currency'] }} {{ number_format($payment['amount'], 2) }}</dd></div>
                    <div><dt class="text-slate-500">Payment Status</dt><dd class="mt-1 font-semibold {{ $paymentConfirmed ? 'text-emerald-800' : 'text-amber-800' }}">{{ $payment['status'] }}</dd></div>
                    <div><dt class="text-slate-500">Payment Date</dt><dd class="mt-1 font-semibold text-slate-900">{{ $payment['paid_at'] ? \Illuminate\Support\Carbon::parse($payment['paid_at'])->format('M d, Y · h:i A') : '—' }}</dd></div>
                    <div><dt class="text-slate-500">Booking Status</dt><dd class="mt-1 font-semibold text-slate-900">{{ $payment['booking_status'] }}</dd></div>
                </dl>
            </section>

            <section class="mt-7 rounded-lg border border-slate-200 p-4 sm:p-5" aria-labelledby="confirmed-flight-title">
                <h2 id="confirmed-flight-title" class="text-base font-bold text-[#0b347b]">Flight details</h2>
                @foreach ($booking['itinerary'] as $leg)
                    <div @class(['mt-5 border-t border-slate-100 pt-5' => ! $loop->first])>
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-600">{{ ucfirst($leg['direction']) }} · {{ $booking['flightSearch']['cabin'] }}</p>
                                <p class="mt-1 text-sm text-slate-600">{{ $leg['airline'] }} · {{ $leg['flight_number'] }}</p>
                            </div>
                            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#1265d8]">{{ \Illuminate\Support\Carbon::parse($leg['date'])->format('D, d M Y') }}</span>
                        </div>

                        <div class="mt-5 grid grid-cols-[1fr_auto_1fr] items-center gap-3">
                            <div>
                                <p class="text-2xl font-bold text-[#0b315f]">{{ $leg['from'] }}</p>
                                <p class="text-sm text-slate-500">{{ $leg['from_label'] }}</p>
                                <p class="mt-2 text-sm font-semibold text-slate-800">{{ $leg['departure'] }}</p>
                            </div>
                            <svg class="h-5 w-5 text-[#1265d8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M5 12h14m-6-6 6 6-6 6"/>
                            </svg>
                            <div class="text-right">
                                <p class="text-2xl font-bold text-[#0b315f]">{{ $leg['to'] }}</p>
                                <p class="text-sm text-slate-500">{{ $leg['to_label'] }}</p>
                                <p class="mt-2 text-sm font-semibold text-slate-800">{{ $leg['arrival'] }}</p>
                            </div>
                        </div>
                    </div>
                @endforeach
            </section>

            <section class="mt-6" aria-labelledby="confirmed-passengers-title">
                <h2 id="confirmed-passengers-title" class="text-base font-bold text-[#0b347b]">Passengers and add-ons</h2>
                <ul class="mt-2 divide-y divide-slate-100">
                    @foreach ($booking['passengers'] as $passenger)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                            <span class="font-medium text-slate-800">{{ $passenger['name'] ?: 'Passenger '.$passenger['number'] }} · {{ $passenger['type'] }}</span>
                            <span class="text-slate-600">{{ collect($passenger['addons'])->map(fn ($addon) => $addon['name'].' × '.$addon['quantity'])->join(', ') ?: 'No add-ons' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

            @if ($tickets->isNotEmpty())
                <section class="mt-6 rounded-lg border border-blue-200 bg-blue-50 p-4" aria-labelledby="confirmed-tickets-title">
                    <h2 id="confirmed-tickets-title" class="font-bold text-[#0b347b]">Your E-Tickets</h2>
                    <ul class="mt-3 divide-y divide-blue-100">
                        @foreach ($tickets as $ticket)
                            <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                                <span>
                                    <span class="font-semibold text-slate-900">{{ $ticket['passenger'] }}</span>
                                    <span class="block text-xs text-slate-500">{{ $ticket['flight'] }} · Seat {{ $ticket['seat'] }}</span>
                                    <span class="block text-xs text-slate-500">
                                        Passport: {{ $ticket['passport_number'] }} · Gender: {{ $ticket['gender'] }} · Phone: {{ $ticket['phone'] }}
                                    </span>
                                    <span class="block text-xs text-slate-500">
                                        Base fare: {{ $ticket['currency'] }} {{ number_format($ticket['base_fare'], 2) }}
                                        · Tax: {{ $ticket['currency'] }} {{ number_format($ticket['tax_amount'], 2) }}
                                        · Service fee: {{ $ticket['currency'] }} {{ number_format($ticket['service_fee'], 2) }}
                                        · Total amount: {{ $ticket['currency'] }} {{ number_format($ticket['total_amount'], 2) }}
                                    </span>
                                    @if (! empty($ticket['selected_addons']))
                                        <span class="mt-1 block text-xs text-slate-600">
                                            @foreach ($ticket['selected_addons'] as $addon)
                                                {{ $addon['name'] }}{{ $addon['is_meal'] ? ' (Meal)' : '' }} × {{ $addon['quantity'] }}
                                                — {{ $addon['currency'] }} {{ number_format($addon['total_price'], 2) }}{{ ! $loop->last ? ' · ' : '' }}
                                            @endforeach
                                        </span>
                                    @endif
                                </span>
                                <span class="flex items-center gap-3">
                                    <span class="font-mono font-bold text-[#0b347b]">{{ $ticket['reference'] }}</span>
                                    <a href="{{ route('payment.demo-ticket.passenger', ['ticketId' => $ticket['id'], 'booking_id' => $booking['id']]) }}" class="inline-flex min-h-9 items-center justify-center rounded-lg border border-blue-200 bg-white px-3 text-xs font-semibold text-[#0b347b] hover:bg-blue-50">
                                        Download
                                    </a>
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <dl class="mt-4 space-y-2 border-t border-slate-200 pt-4 text-sm">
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
                <div class="flex justify-between gap-3 border-t border-slate-200 pt-3 text-base font-bold">
                    <dt class="text-slate-900">Booking total</dt>
                    <dd class="text-[#0b347b]">{{ $booking['currency'] }} {{ number_format($booking['total'], 2) }}</dd>
                </div>
            </dl>

            <div class="mt-7 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:justify-center">
                @if ($paymentConfirmed)
                    <a href="{{ route('payment.demo-ticket', ['booking_id' => $booking['id']]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                            <path d="m7 10 5 5 5-5M12 15V3"/>
                        </svg>
                        Download All E-Tickets
                    </a>
                @endif
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#0b347b] px-5 text-sm font-semibold text-white transition hover:bg-blue-900">Back to home</a>
                @if (($booking['status'] ?? null) !== 'cancelled')
                    <a href="{{ route('payment.cancel-booking.create', ['bookingId' => $booking['id']]) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-rose-600 px-5 text-sm font-semibold text-white transition hover:bg-rose-700">Cancel Booking</a>
                @endif
            </div>
            @if (($booking['status'] ?? null) !== 'cancelled')
                <p class="mt-3 text-center text-xs text-slate-500">Cancelling this booking does not process a refund.</p>
            @endif
        </section>
    </main>
</div>
@endsection
