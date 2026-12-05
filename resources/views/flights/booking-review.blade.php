@extends('layouts.public')

@section('title', 'Booking Review')

@section('content')
@php
    $airports = [
        'RGN' => 'Yangon',
        'MDL' => 'Mandalay',
        'NPT' => 'Nay Pyi Taw',
        'BKK' => 'Bangkok',
        'SIN' => 'Singapore',
        'KUL' => 'Kuala Lumpur',
        'DPS' => 'Denpasar Bali',
        'PEN' => 'Penang',
        'CGK' => 'Jakarta',
        'MNL' => 'Manila',
        'HKT' => 'Phuket',
    ];
    $departureDate = \Illuminate\Support\Carbon::parse($booking['flightSearch']['depart_date']);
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

        <div class="divide-y divide-slate-200 border-y border-slate-200 bg-white shadow-sm">
            <details class="group">
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-5 sm:px-7">
                    <span class="text-base font-bold text-[#0b347b]">1. Itinerary</span>
                    <span class="ml-auto text-sm text-slate-700">Subtotal USD {{ number_format($booking['baseFare'], 2) }}</span>
                    <svg class="h-5 w-5 shrink-0 text-[#0b347b] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="border-t border-slate-100 px-5 py-5 sm:px-7">
                    <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
                        <div>
                            <p class="font-bold text-slate-900">{{ $booking['flight']['airline'] }} · {{ $booking['flight']['flight_number'] }}</p>
                            <p class="mt-1 text-slate-500">{{ $booking['flightSearch']['trip_type'] === 'round_trip' ? 'Round trip' : 'One way' }} · {{ $booking['flightSearch']['cabin'] }}</p>
                        </div>
                        <span class="text-slate-500">{{ $departureDate->format('D, d M Y') }}</span>
                    </div>
                    <div class="mt-5 grid grid-cols-[1fr_auto_1fr] items-center gap-4">
                        <div>
                            <p class="text-2xl font-bold text-[#0b315f]">{{ $booking['flightSearch']['from'] }}</p>
                            <p class="text-sm text-slate-500">{{ $airports[$booking['flightSearch']['from']] }}</p>
                            <p class="mt-2 text-sm font-semibold text-slate-800">{{ $booking['flight']['departure'] }}</p>
                        </div>
                        <div class="text-center text-xs text-slate-500">
                            <svg class="mx-auto h-5 w-5 text-[#1265d8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            <span class="mt-1 block">{{ $booking['flight']['duration'] }}</span>
                        </div>
                        <div class="text-right">
                            <p class="text-2xl font-bold text-[#0b315f]">{{ $booking['flightSearch']['to'] }}</p>
                            <p class="text-sm text-slate-500">{{ $airports[$booking['flightSearch']['to']] }}</p>
                            <p class="mt-2 text-sm font-semibold text-slate-800">{{ $booking['flight']['arrival'] }}</p>
                        </div>
                    </div>
                    @if (isset($booking['flightSearch']['return_date']))
                        <p class="mt-4 border-t border-slate-100 pt-3 text-sm text-slate-600">Return date: {{ \Illuminate\Support\Carbon::parse($booking['flightSearch']['return_date'])->format('D, d M Y') }}</p>
                    @endif
                </div>
            </details>

            <details class="group">
                <summary class="flex cursor-pointer list-none flex-wrap items-center justify-between gap-3 px-5 py-5 sm:px-7">
                    <span class="text-base font-bold text-[#0b347b]">2. Passengers and flight-related add-ons</span>
                    <span class="ml-auto text-sm text-slate-700">Subtotal USD {{ number_format($booking['baggageTotal'], 2) }}</span>
                    <svg class="h-5 w-5 shrink-0 text-[#0b347b] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="border-t border-slate-100 px-5 py-5 sm:px-7">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                        <h2 class="font-bold text-slate-900">Passenger Information</h2>
                        <a href="{{ route('flights.passenger-details', $bookingQuery) }}" class="text-sm font-semibold text-[#1265d8] hover:underline">Review passenger details</a>
                    </div>
                    <ul class="divide-y divide-slate-100">
                        @foreach ($booking['passengers'] as $passenger)
                            <li class="grid gap-2 py-3 sm:grid-cols-[1fr_1fr_auto] sm:items-center">
                                <span class="text-sm font-semibold text-slate-800">Passenger {{ $passenger['number'] }} · {{ $passenger['type'] }}</span>
                                <span class="text-sm text-slate-600">Baggage: {{ $passenger['baggage'] }}</span>
                                <span class="text-sm font-medium text-slate-700">
                                    @if ($passenger['baggagePrice'] > 0)
                                        USD {{ number_format($passenger['baggagePrice'], 2) }}
                                    @else
                                        Included
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 pt-4 text-sm">
                        <span class="font-semibold text-slate-800">Seat selection</span>
                        <span class="text-slate-500">Not selected · seat selection is optional in this demo</span>
                    </div>
                </div>
            </details>

            <details class="group">
                <summary class="flex cursor-pointer flex-wrap items-center justify-between gap-3 px-5 py-5 sm:px-7">
                    <span class="text-base font-bold text-[#0b347b]">3. Cost breakdown by passenger</span>
                    <span class="ml-auto text-sm font-bold text-slate-900">Grand total USD {{ number_format($booking['total'], 2) }}</span>
                    <svg class="h-5 w-5 shrink-0 text-[#0b347b] transition-transform group-open:rotate-180" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </summary>
                <div class="border-t border-slate-100 px-5 py-5 sm:px-7">
                    <ul class="divide-y divide-slate-100">
                        @foreach ($booking['passengers'] as $passenger)
                            <li class="flex flex-wrap items-center justify-between gap-3 py-3 text-sm">
                                <div>
                                    <p class="font-semibold text-slate-800">Passenger {{ $passenger['number'] }} · {{ $passenger['type'] }}</p>
                                    <p class="mt-1 text-xs text-slate-500">Flight USD {{ number_format($farePerPassenger, 2) }} · Baggage USD {{ number_format($passenger['baggagePrice'], 2) }}</p>
                                </div>
                                <p class="font-bold text-slate-800">USD {{ number_format($farePerPassenger + $passenger['baggagePrice'], 2) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <div class="mt-3 flex justify-between border-t border-slate-200 pt-4 text-base">
                        <span class="font-bold text-slate-900">Booking total price</span>
                        <span class="font-extrabold text-[#0b347b]">USD {{ number_format($booking['total'], 2) }}</span>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Sample fare for demo purposes. Taxes and live airline pricing are not connected.</p>
                </div>
            </details>
        </div>

        <div class="mt-8 flex justify-end">
            <a href="{{ route('payment.select') }}" class="inline-flex min-h-12 w-full items-center justify-center rounded bg-[#176ae4] px-7 text-sm font-bold tracking-widest text-white shadow-sm transition hover:bg-[#1256bd] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2 sm:w-auto">
                CONTINUE TO PAYMENT
            </a>
        </div>
    </main>
</div>
@endsection
