@extends('layouts.public')

@section('title', 'Seat Selection')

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
    $departureDate = \Illuminate\Support\Carbon::parse($flightSearch['depart_date']);
    $passengerCount = count($passengers);
    $passengerSummary = $flightSearch['adults'].' '.\Illuminate\Support\Str::plural('Adult', $flightSearch['adults']);
    if ($flightSearch['children'] > 0) {
        $passengerSummary .= ' • '.$flightSearch['children'].' '.\Illuminate\Support\Str::plural('Child', $flightSearch['children']);
    }
    if ($flightSearch['infants'] > 0) {
        $passengerSummary .= ' • '.$flightSearch['infants'].' '.\Illuminate\Support\Str::plural('Infant', $flightSearch['infants']);
    }
    $seatQuery = array_merge($flightSearch, ['flight' => $flight['id']]);
    $totalFare = $flight['price'] * $passengerCount;
@endphp

<div
    x-data="{
        passengers: @js($passengers),
        activePassenger: 0,
        selectedSeats: {},
        showFareDetails: false,
        seatTaken(label) {
            return Object.keys(this.selectedSeats).some(index => Number(index) !== this.activePassenger && this.selectedSeats[index].label === label);
        },
        toggleSeat(label, price) {
            const current = this.selectedSeats[this.activePassenger];
            if (current && current.label === label) {
                delete this.selectedSeats[this.activePassenger];
                return;
            }
            if (!this.seatTaken(label)) {
                this.selectedSeats[this.activePassenger] = { label, price };
            }
        }
    }"
>
    <section class="bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-[#0b347b] px-5 py-3 text-xs font-semibold text-white sm:px-8 lg:px-16">
            <p>{{ $flightSearch['from'] }} - {{ $flightSearch['to'] }} <span class="px-1">•</span> {{ $passengerSummary }}</p>
            <p>{{ $flight['flight_number'] }} <span class="px-1">•</span> {{ $flight['airline'] }}</p>
        </div>
        <div class="grid gap-5 px-5 py-5 sm:grid-cols-[1fr_auto] sm:px-8 lg:px-16">
            <div class="grid items-center gap-5 sm:grid-cols-[1fr_80px_1fr]">
                <div>
                    <p class="text-[11px] text-slate-500">{{ $flightSearch['trip_type'] === 'round_trip' ? 'Outbound' : 'One way' }}</p>
                    <p class="mt-1 text-xs font-bold text-slate-800">{{ $departureDate->format('d M Y') }}</p>
                    <p class="mt-1 text-xl font-extrabold text-[#0b315f]">{{ $flightSearch['from'] }} {{ $flight['departure'] }}</p>
                    <p class="text-xs text-slate-600">{{ $airports[$flightSearch['from']] }}</p>
                </div>
                <div class="flex items-center gap-2 text-slate-500 sm:flex-col">
                    <svg class="h-5 w-5 rotate-90 text-[#0b315f] sm:rotate-0" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 16v-2l-8-5V3.5a1.5 1.5 0 0 0-3 0V9l-8 5v2l8-2.5V19l-2 1.5V22l3.5-1 3.5 1v-1.5L13 19v-5.5z"/></svg>
                    <span class="text-[11px]">{{ $flight['duration'] }}</span>
                </div>
                <div>
                    <p class="text-[11px] text-slate-500">{{ $flightSearch['trip_type'] === 'round_trip' && isset($flightSearch['return_date']) ? 'Return' : '' }}</p>
                    <p class="mt-1 text-xs font-bold text-slate-800">{{ $departureDate->format('d M Y') }}</p>
                    <p class="mt-1 text-xl font-extrabold text-[#0b315f]">{{ $flightSearch['to'] }} {{ $flight['arrival'] }}</p>
                    <p class="text-xs text-slate-600">{{ $airports[$flightSearch['to']] }}</p>
                </div>
            </div>
            <div class="flex min-w-[230px] items-center justify-between gap-5 border-t border-slate-100 pt-4 sm:border-l sm:border-t-0 sm:pl-6 sm:pt-0">
                <div>
                    <p class="text-[11px] text-slate-500">Total fare</p>
                    <p class="mt-1 text-[11px] font-bold uppercase text-slate-700">{{ $passengerSummary }}</p>
                    <p class="mt-1 text-xl font-extrabold text-[#0b315f]">USD {{ number_format($totalFare, 2) }}</p>
                    <p class="text-[10px] italic text-slate-500">Sample fare for demo purposes</p>
                </div>
                <button type="button" @click="showFareDetails = !showFareDetails" :aria-expanded="showFareDetails" class="inline-flex items-center gap-1 self-start text-xs font-semibold text-[#1265d8]">
                    View details
                    <svg class="h-3.5 w-3.5 transition-transform" :class="showFareDetails ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </button>
            </div>
        </div>
        <div x-cloak x-show="showFareDetails" x-transition class="border-t border-slate-100 bg-slate-50 px-5 py-3 text-xs text-slate-600 sm:px-8 lg:px-16">
            Demo fare: USD {{ number_format($flight['price'], 2) }} per passenger. Seat fees, taxes, and live airline pricing are not connected.
        </div>
    </section>

    <section class="min-h-[calc(100vh-360px)] bg-[#eff6fc] px-4 pb-12 pt-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-[1180px]">
            <div class="mb-7 flex flex-wrap items-center justify-between gap-3">
                <a href="{{ route('flights.passenger-details', $seatQuery) }}" class="text-xs font-medium text-[#1265d8] hover:underline">‹ Back to passenger details</a>
                <button type="button" @click="showNextNotice = true" class="inline-flex items-center gap-2 text-xs font-bold tracking-wide text-[#1265d8] hover:underline">
                    SKIP SEAT SELECTION <span aria-hidden="true">›</span>
                </button>
            </div>

            <header class="mb-5">
                <h1 class="text-3xl font-semibold tracking-tight text-[#0b315f] sm:text-4xl">Select your seats</h1>
                <p class="mt-2 text-sm text-slate-500">Pick a seat for your flight, or skip this step and continue.</p>
            </header>

            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm shadow-slate-900/[0.03]">
                <div class="flex items-center justify-between border-b border-slate-100 bg-gradient-to-r from-white to-blue-50/50 px-5 py-4 sm:px-6">
                    <div>
                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">{{ $flightSearch['trip_type'] === 'round_trip' ? 'Round trip' : 'One way' }}</p>
                        <p class="mt-1 text-sm font-bold text-slate-900">{{ $flightSearch['from'] }} <span class="px-1 text-[#1265d8]">✈</span> {{ $flightSearch['to'] }}</p>
                    </div>
                    <span class="rounded-full border border-emerald-100 bg-emerald-50 px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wide text-emerald-800">{{ strtoupper($flightSearch['cabin']) }}</span>
                </div>

                <div class="grid gap-4 p-4 sm:p-5 lg:grid-cols-[330px_minmax(0,1fr)]">
                    <aside class="space-y-4">
                        <section class="rounded-xl border border-blue-100 bg-gradient-to-br from-white to-blue-50/50 p-4">
                            <div class="flex items-center gap-3">
                                <span class="flex h-9 w-9 items-center justify-center rounded-full bg-[#0b347b] text-xs font-bold text-white" x-text="activePassenger + 1"></span>
                                <div>
                                    <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Assigning seat to</p>
                                    <p class="text-sm font-bold text-slate-900" x-text="passengers[activePassenger].name"></p>
                                </div>
                            </div>
                            <div class="mt-4 flex min-h-11 items-center gap-2 rounded-lg border border-slate-100 bg-white px-3 text-xs text-slate-700">
                                <svg class="h-4 w-4 shrink-0 text-[#0b347b]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 4h3l2 5-2 1a15 15 0 0 0 4 4l1-2 5 2v3a2 2 0 0 1-2 2A16 16 0 0 1 5 6a2 2 0 0 1 2-2z"/></svg>
                                <span x-text="selectedSeats[activePassenger] ? selectedSeats[activePassenger].label + (selectedSeats[activePassenger].price ? ' · USD ' + selectedSeats[activePassenger].price : ' · Free') : 'No seats selected'"></span>
                            </div>
                            <p class="mt-3 text-[11px] leading-5 text-slate-500">Click any available seat to assign it to <span class="font-semibold text-slate-700" x-text="passengers[activePassenger].name"></span>.</p>
                            <div x-cloak x-show="passengers.length > 1" class="mt-3 flex flex-wrap gap-2">
                                <template x-for="(passenger, index) in passengers" :key="index">
                                    <button type="button" @click="activePassenger = index" :aria-pressed="activePassenger === index" :class="activePassenger === index ? 'border-blue-500 bg-blue-50 text-blue-800' : 'border-slate-200 bg-white text-slate-600'" class="rounded-lg border px-2.5 py-1.5 text-[10px] font-semibold" x-text="passenger.name"></button>
                                </template>
                            </div>
                        </section>

                        <section class="rounded-xl border border-slate-200 bg-white p-4">
                            <h2 class="text-[11px] font-extrabold uppercase tracking-wide text-slate-800">Legend</h2>
                            @if ($flightSearch['cabin'] === 'First Class')
                                <div class="mt-3 grid grid-cols-2 gap-x-3 gap-y-3 text-[10px] text-slate-600">
                                    <div class="flex items-center gap-2">
                                        <span class="relative h-6 w-10 shrink-0">
                                            <span class="absolute inset-y-0 left-0 right-1 rounded-full border border-[#0b347b] bg-white"></span>
                                            <span class="absolute inset-y-1 left-3 right-1 rounded bg-[#0b3f85]"></span>
                                        </span>
                                        <span>First Class suite with console on the left</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <span class="relative h-6 w-10 shrink-0">
                                            <span class="absolute inset-y-0 left-1 right-0 rounded-full border border-[#0b347b] bg-white"></span>
                                            <span class="absolute inset-y-1 left-1 right-3 rounded bg-[#0b3f85]"></span>
                                        </span>
                                        <span>First Class suite with console on the right</span>
                                    </div>
                                    <div class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-[#1265d8]"></span><span>Selected seat</span></div>
                                    <div class="flex items-center gap-2"><span class="flex h-3.5 w-3.5 items-center justify-center rounded-sm bg-slate-100 text-slate-400">×</span><span>Not available</span></div>
                                    <div class="flex items-center gap-2">
                                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 13h2l1.5 3h8l1.5-3h2l1 5H5l-1-5zm3-1V8h2v4h6V8h2v4H7zm1-6a1.5 1.5 0 1 1 3 0 1.5 1.5 0 0 1-3 0z"/></svg>
                                        <span>Bassinet</span>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="8" cy="5" r="2"/><circle cx="16" cy="5" r="2"/><path d="M5 10a3 3 0 0 1 6 0v3H9v7H7v-7H5v-3zm8 0a3 3 0 0 1 6 0v3h-2v7h-2v-7h-2v-3z"/></svg>
                                        <span>Restrooms</span>
                                    </div>
                                </div>
                            @else
                                <div class="mt-3 grid grid-cols-2 gap-x-3 gap-y-3 text-[10px] text-slate-600">
                                    <div class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-[#f39200]"></span><span class="flex-1">Extra legroom</span><strong>USD 30</strong></div>
                                    <div class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-[#00543f]"></span><span class="flex-1">Forward zone</span><strong>USD 20</strong></div>
                                    <div class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded border border-emerald-300 bg-[#cce5d8]"></span><span class="flex-1">Standard seat</span><strong>Free</strong></div>
                                    <div class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-[#1265d8]"></span><span>Selected</span></div>
                                    <div class="flex items-center gap-2"><span class="flex h-3.5 w-3.5 items-center justify-center rounded-sm bg-slate-100 text-slate-400">×</span><span>Unavailable</span></div>
                                </div>
                            @endif
                            <p class="mt-4 rounded-full bg-slate-100 px-3 py-2 text-[10px] font-medium text-slate-600">{{ $flight['flight_number'] }} <span class="px-0.5">•</span> {{ $flight['airline'] }}</p>
                        </section>
                    </aside>

                    <section class="min-w-0 overflow-hidden rounded-xl border border-slate-200 bg-white">
                        @if ($flightSearch['cabin'] === 'First Class')
                            @include('flights.partials.first-class-seat-map')
                        @else
                            <div class="border-b border-slate-100 px-4 py-3.5 sm:px-5">
                                <h2 class="text-sm font-bold text-slate-900">Seat map</h2>
                                <p class="mt-1 text-[11px] text-slate-500">Select any available seat to see its price and details.</p>
                            </div>
                            <div class="max-h-[590px] overflow-auto px-3 py-4 sm:px-5">
                                <div class="mx-auto min-w-[500px] space-y-2">
                                <div class="grid w-full grid-cols-[24px_repeat(3,minmax(36px,1fr))_20px_repeat(3,minmax(36px,1fr))_20px_repeat(3,minmax(36px,1fr))_24px] items-center justify-center gap-x-1 text-center text-[10px] font-medium text-slate-600">
                                    <span></span>
                                    @foreach ($seatColumns as $index => $column)
                                        @if ($index > 0 && $index % 3 === 0)
                                            <span></span>
                                        @endif
                                        <span>{{ $column }}</span>
                                    @endforeach
                                    <span></span>
                                </div>
                                @foreach ($seatRows as $row)
                                    @if ($row['number'] === 55)
                                        <div class="grid grid-cols-3 gap-4 py-1 text-center text-[9px] font-bold tracking-wide text-emerald-700">
                                            <span class="rounded border border-emerald-300 py-2">EXIT</span>
                                            <span class="flex items-center justify-center text-slate-400">✈</span>
                                            <span class="rounded border border-emerald-300 py-2">EXIT</span>
                                        </div>
                                    @endif
                                    <div class="grid w-full grid-cols-[24px_repeat(3,minmax(36px,1fr))_20px_repeat(3,minmax(36px,1fr))_20px_repeat(3,minmax(36px,1fr))_24px] items-center justify-center gap-x-1">
                                        <span class="text-center text-[10px] text-slate-500">{{ $row['number'] }}</span>
                                        @foreach ($seatColumns as $index => $column)
                                            @if ($index > 0 && $index % 3 === 0)
                                                <span></span>
                                            @endif
                                            @php $seat = $row['seats'][$column]; @endphp
                                            @if ($seat['status'] === 'unavailable')
                                                <button type="button" disabled aria-label="Seat {{ $seat['label'] }} unavailable" class="flex aspect-square h-9 w-full max-w-[52px] items-center justify-center justify-self-center rounded-md border border-slate-200 bg-[#eeeeee] text-lg leading-none text-slate-400 sm:h-10 sm:max-w-[56px]">×</button>
                                            @else
                                                <button
                                                    type="button"
                                                    @click="toggleSeat('{{ $seat['label'] }}', {{ $seat['price'] }})"
                                                    :disabled="seatTaken('{{ $seat['label'] }}') && !(selectedSeats[activePassenger] && selectedSeats[activePassenger].label === '{{ $seat['label'] }}')"
                                                    :aria-pressed="selectedSeats[activePassenger] && selectedSeats[activePassenger].label === '{{ $seat['label'] }}'"
                                                    aria-label="Seat {{ $seat['label'] }}, {{ $seat['status'] === 'extra' ? 'extra legroom' : ($seat['status'] === 'forward' ? 'forward zone' : 'standard') }}, {{ $seat['price'] === 0 ? 'free' : 'USD '.$seat['price'] }}"
                                                    @class([
                                                        'flex aspect-square h-9 w-full max-w-[52px] items-center justify-center justify-self-center rounded-md border text-[10px] font-semibold transition sm:h-10 sm:max-w-[56px]',
                                                        'border-emerald-800 bg-[#00543f] text-white hover:brightness-110' => $seat['status'] === 'forward',
                                                        'border-emerald-300 bg-[#cce5d8] text-slate-800 hover:bg-emerald-200' => $seat['status'] === 'standard',
                                                        'border-amber-500 bg-[#f39200] text-slate-900 hover:brightness-105' => $seat['status'] === 'extra',
                                                    ])
                                                    :style="selectedSeats[activePassenger] && selectedSeats[activePassenger].label === '{{ $seat['label'] }}' ? 'background-color:#1265d8;border-color:#0b4ab4;color:white' : (seatTaken('{{ $seat['label'] }}') ? 'opacity:.4' : '')"
                                                >{{ $seat['label'] }}</button>
                                            @endif
                                        @endforeach
                                        <span class="text-center text-[10px] text-slate-500">{{ $row['number'] }}</span>
                                    </div>
                                @endforeach
                                <div class="grid grid-cols-3 gap-4 pt-3 text-center text-[10px] font-bold tracking-wide text-slate-500">
                                    <span class="rounded bg-slate-200 py-3">GALLEY</span>
                                    <span class="rounded bg-slate-200 py-3">GALLEY</span>
                                    <span class="rounded bg-slate-200 py-3">GALLEY</span>
                                </div>
                                <div class="grid grid-cols-2 gap-10 px-8 py-3 text-center text-[10px] font-bold text-emerald-700">
                                    <span class="rounded border border-emerald-500 py-2.5">EXIT</span>
                                    <span class="rounded border border-emerald-500 py-2.5">EXIT</span>
                                </div>
                                </div>
                            </div>
                        @endif
                    </section>
                </div>

                <footer class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 px-5 py-4 sm:px-6">
                    <p class="text-[11px] text-slate-500">Seat selection is optional. Continue without a seat or choose one above.</p>
                    <div class="text-right">
                        <a href="{{ route('flights.add-ons', $seatQuery) }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#1265d8] px-6 text-[11px] font-extrabold tracking-widest text-white shadow-lg shadow-blue-900/10 transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">NEXT: ADD-ONS</a>
                    </div>
                </footer>
            </article>
        </div>
    </section>
</div>
@endsection
