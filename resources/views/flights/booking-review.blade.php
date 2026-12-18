@extends('layouts.public')

@section('title', 'Booking Review')

@section('content')
@php
    $airports = $booking['airportLabels'] ?? [];
    $passengerCount = count($booking['passengers']);
    $farePerPassenger = $passengerCount > 0 ? $booking['baseFare'] / $passengerCount : 0;
@endphp

<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] pb-12">
    <main class="mx-auto max-w-[1080px] px-4 pb-12 pt-7 sm:px-6">
        <a href="{{ route('flights.add-ons', $bookingQuery) }}" class="inline-flex items-center gap-2 text-sm font-bold tracking-wide text-[#1265d8] hover:underline">
            <span aria-hidden="true">‹</span> BACK
        </a>

        <header class="mb-6 mt-7">
            <h1 class="font-serif text-3xl font-medium tracking-tight text-[#0b347b] sm:text-4xl">Review your booking</h1>
            <p class="mt-3 text-sm text-slate-600 sm:text-base">Check your itinerary and passenger details before continuing to payment.</p>
        </header>

        @if ($errors->any())
            <div role="alert" class="mb-6 rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div
            data-seat-hold-countdown
            data-hold-expires-at="{{ $booking['seatHoldExpiresAt'] ?? '' }}"
            data-expired-url="{{ route('flights.seat-hold-expired', $booking['bookingQuery'] + ['seat_hold_expired' => 1]) }}"
            class="mb-6 flex justify-end"
            hidden
        >
            <p data-seat-hold-message aria-live="polite" class="sr-only">Complete your booking before the countdown ends.</p>
            <time data-seat-hold-time aria-live="off" aria-label="Seat hold time remaining" class="inline-flex min-w-[5.5rem] items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 font-mono text-xl font-bold tracking-wider tabular-nums text-[#0b347b] shadow-sm">02:00</time>
        </div>
        <x-seat-hold-expiration-modal />

        <div class="divide-y divide-slate-200 border-y border-slate-200 bg-white shadow-sm">
            <details class="group">
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-5 sm:px-7">
                    <span class="text-base font-bold text-[#0b347b]">1. Itinerary</span>
                    <span class="ml-auto text-sm text-slate-700">Subtotal {{ $booking['currency'] }} {{ number_format($booking['baseFare'], 2) }}</span>
                    <svg class="h-5 w-5 shrink-0 text-[#0b347b] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="border-t border-slate-100 px-5 py-5 sm:px-7">
                    @foreach ($booking['itinerary'] as $leg)
                        @php
                            $departureTime = \Illuminate\Support\Carbon::createFromFormat('H:i', $leg['departure']);
                            $arrivalTime = \Illuminate\Support\Carbon::createFromFormat('H:i', $leg['arrival']);
                            if ($arrivalTime->lessThan($departureTime)) {
                                $arrivalTime->addDay();
                            }
                            $durationMinutes = $departureTime->diffInMinutes($arrivalTime);
                            $durationLabel = intdiv($durationMinutes, 60).':'.str_pad((string) ($durationMinutes % 60), 2, '0', STR_PAD_LEFT);
                        @endphp
                        <div @class(['mt-5 border-t border-slate-100 pt-5' => ! $loop->first])>
                            <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                                <div>
                                    <p class="font-bold text-slate-900">{{ $leg['airline'] }} · {{ $leg['flight_number'] }}</p>
                                    <p class="mt-1 text-slate-500">{{ ucfirst($leg['direction']) }} · {{ $booking['flightSearch']['cabin'] }}</p>
                                </div>
                                <span class="text-slate-500">{{ \Illuminate\Support\Carbon::parse($leg['date'])->format('D, d M Y') }}</span>
                            </div>
                            <div class="mt-5 grid grid-cols-[1fr_auto_1fr] items-center gap-4">
                                <div>
                                    <p class="text-2xl font-bold text-[#0b315f]">{{ $leg['from'] }}</p>
                                    <p class="text-sm text-slate-500">{{ $leg['from_label'] }}</p>
                                    <p class="mt-2 text-sm font-semibold text-slate-800">{{ $leg['departure'] }}</p>
                                </div>
                                <div class="text-center text-xs text-slate-500">
                                    <svg class="mx-auto h-5 w-5 text-[#1265d8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                                    <span class="mt-1 block">{{ $durationLabel }}</span>
                                </div>
                                <div class="text-right">
                                    <p class="text-2xl font-bold text-[#0b315f]">{{ $leg['to'] }}</p>
                                    <p class="text-sm text-slate-500">{{ $leg['to_label'] }}</p>
                                    <p class="mt-2 text-sm font-semibold text-slate-800">{{ $leg['arrival'] }}</p>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </details>

            <details class="group">
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-5 sm:px-7">
                    <span class="text-base font-bold text-[#0b347b]">2. Passengers and add-ons</span>
                    <span class="ml-auto text-sm text-slate-700">Subtotal {{ $booking['currency'] }} {{ number_format($booking['addOnTotal'], 2) }}</span>
                    <svg class="h-5 w-5 shrink-0 text-[#0b347b] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="border-t border-slate-100 px-5 py-5 sm:px-7">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-bold text-slate-900">Passenger Information</h2>
                        <a href="{{ route('flights.add-ons', $bookingQuery) }}" class="text-sm font-semibold text-[#1265d8] hover:underline">Edit add-ons</a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($booking['passengers'] as $passenger)
                            <li class="grid gap-2 py-3 sm:grid-cols-[1fr_1fr_auto] sm:items-center">
                                <span class="text-sm font-semibold text-slate-800">{{ $passenger['name'] ?: 'Passenger '.$passenger['number'] }} · {{ $passenger['type'] }}</span>
                                <span class="text-sm text-slate-600">
                                    @forelse ($passenger['addons'] as $addon)
                                        <span class="block">{{ $addon['name'] }} × {{ $addon['quantity'] }} — {{ $addon['currency'] }} {{ number_format($addon['total_price'], 2) }}</span>
                                    @empty
                                        No add-ons selected
                                    @endforelse
                                </span>
                                <span class="text-sm font-medium text-slate-700">{{ $booking['currency'] }} {{ number_format($passenger['addOnTotal'], 2) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 text-sm">
                        <span class="font-semibold text-slate-800">Seat selection</span>
                        <span class="text-slate-500">{{ $booking['seatTotal'] > 0 ? $booking['currency'].' '.number_format($booking['seatTotal'], 2) : 'No paid seat selection' }}</span>
                    </div>
                </div>
            </details>

            <details class="group">
                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3 px-5 py-5 sm:px-7">
                    <span class="text-base font-bold text-[#0b347b]">3. Cost breakdown by passenger</span>
                    <span class="ml-auto text-sm font-bold text-slate-900">Grand total {{ $booking['currency'] }} {{ number_format($booking['total'], 2) }}</span>
                    <svg class="h-5 w-5 shrink-0 text-[#0b347b] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="border-t border-slate-100 px-5 py-5 sm:px-7">
                    <ul class="divide-y divide-slate-100">
                        @foreach ($booking['passengers'] as $passenger)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                                <div>
                                    <p class="font-semibold text-slate-800">{{ $passenger['name'] ?: 'Passenger '.$passenger['number'] }} · {{ $passenger['type'] }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Flight {{ $booking['currency'] }} {{ number_format($farePerPassenger, 2) }} · Add-ons {{ $booking['currency'] }} {{ number_format($passenger['addOnTotal'], 2) }}</p>
                                </div>
                                <p class="font-bold text-slate-800">{{ $booking['currency'] }} {{ number_format($farePerPassenger + $passenger['addOnTotal'], 2) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3 flex justify-between border-t border-slate-200 pt-4 text-base">
                        <span class="font-bold text-slate-900">Booking total price</span>
                        <span class="font-extrabold text-[#0b347b]">{{ $booking['currency'] }} {{ number_format($booking['total'], 2) }}</span>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Final total includes the stored flight fares, seat selections, and selected add-ons.</p>
                </div>
            </details>
        </div>

        <div class="mt-8 flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <form
                method="POST"
                action="{{ route('flights.booking-review.cancel') }}"
                onsubmit="return confirm('Cancel this pending booking and release its held seats?')"
            >
                @csrf
                <input type="hidden" name="booking_id" value="{{ $booking['id'] }}">
                <button type="submit" class="inline-flex min-h-12 w-full items-center justify-center rounded border border-rose-300 bg-white px-7 text-sm font-bold tracking-widest text-rose-700 transition hover:bg-rose-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-rose-600 focus-visible:ring-offset-2 sm:w-auto">
                    CANCEL BOOKING
                </button>
            </form>
            <a href="{{ route('payment.select', $bookingQuery) }}" class="inline-flex min-h-12 w-full items-center justify-center rounded bg-[#176ae4] px-7 text-sm font-bold tracking-widest text-white shadow-sm transition hover:bg-[#1256bd] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 sm:w-auto">
                CONTINUE TO PAYMENT
            </a>
        </div>
    </main>
</div>
@endsection
