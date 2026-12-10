@extends('layouts.public')

@section('title', 'Booking confirmation')

@section('content')
@php
    $airports = $booking['airportLabels'] ?? [];
    $departureDate = \Illuminate\Support\Carbon::parse($booking['flightSearch']['depart_date']);
@endphp

<div class="min-h-[calc(100vh-172px)] bg-[#f7f8fa] px-4 pb-12 pt-8 sm:px-6">
    <main class="mx-auto max-w-3xl">
        <section class="rounded-xl border border-slate-200 bg-white px-5 py-8 shadow-sm sm:px-10 sm:py-10">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-emerald-50 text-emerald-600">
                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="m5 12 4 4L19 6"/>
                </svg>
            </div>
            <div class="mt-4 text-center">
                <p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Demo booking confirmation</p>
                <h1 class="mt-2 font-serif text-3xl font-semibold tracking-tight text-[#0b347b]">Your booking details are ready</h1>
                <p class="mt-2 text-sm text-slate-600">Your confirmation reference is <strong class="text-slate-900">{{ $confirmation['reference'] }}</strong></p>
            </div>

            <div class="mt-6 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-900" role="note">
                Demo only: no payment was processed and no ticket was issued. This is not a paid or ticketed booking.
            </div>

            <section class="mt-7 rounded-lg border border-slate-200 p-4 sm:p-5" aria-labelledby="confirmed-flight-title">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 id="confirmed-flight-title" class="text-base font-bold text-[#0b347b]">Flight details</h2>
                        <p class="mt-1 text-sm text-slate-600">{{ $booking['flight']['airline'] }} · {{ $booking['flight']['flight_number'] }} · {{ $booking['flightSearch']['cabin'] }}</p>
                    </div>
                    <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-[#1265d8]">{{ $departureDate->format('D, d M Y') }}</span>
                </div>

                <div class="mt-5 grid grid-cols-[1fr_auto_1fr] items-center gap-3">
                    <div>
                        <p class="text-2xl font-bold text-[#0b315f]">{{ $booking['flightSearch']['from'] }}</p>
                        <p class="text-sm text-slate-500">{{ $airports[$booking['flightSearch']['from']] ?? $booking['flightSearch']['from'] }}</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $booking['flight']['departure'] }}</p>
                    </div>
                    <svg class="h-5 w-5 text-[#1265d8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path d="M5 12h14m-6-6 6 6-6 6"/>
                    </svg>
                    <div class="text-right">
                        <p class="text-2xl font-bold text-[#0b315f]">{{ $booking['flightSearch']['to'] }}</p>
                        <p class="text-sm text-slate-500">{{ $airports[$booking['flightSearch']['to']] ?? $booking['flightSearch']['to'] }}</p>
                        <p class="mt-2 text-sm font-semibold text-slate-800">{{ $booking['flight']['arrival'] }}</p>
                    </div>
                </div>
            </section>

            <section class="mt-6" aria-labelledby="confirmed-passengers-title">
                <h2 id="confirmed-passengers-title" class="text-base font-bold text-[#0b347b]">Passengers and add-ons</h2>
                <ul class="mt-2 divide-y divide-slate-100">
                    @foreach ($booking['passengers'] as $passenger)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-3 text-sm">
                            <span class="font-medium text-slate-800">Passenger {{ $passenger['number'] }} · {{ $passenger['type'] }}</span>
                            <span class="text-slate-600">{{ collect($passenger['addons'])->map(fn ($addon) => $addon['name'].' × '.$addon['quantity'])->join(', ') ?: 'No add-ons' }}</span>
                        </li>
                    @endforeach
                </ul>
            </section>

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

            <div class="mt-7 flex flex-col-reverse gap-3 sm:flex-row sm:justify-center">
                <a href="{{ route('payment.demo-ticket', ['booking_id' => $booking['id']]) }}" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                        <path d="m7 10 5 5 5-5M12 15V3"/>
                    </svg>
                    Download E-Ticket
                </a>
                <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#0b347b] px-5 text-sm font-semibold text-white transition hover:bg-blue-900">Back to home</a>
            </div>
        </section>
    </main>
</div>
@endsection
