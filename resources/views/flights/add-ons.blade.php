@extends('layouts.public')

@section('title', 'Add-ons')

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
    $totalFare = $flight['price'] * $passengerCount;
@endphp

<div
    x-data="{
        optionsOpen: false,
        privilegesOpen: false,
        baseFare: @js($totalFare),
        selectedBaggage: @js($selectedBaggage),
        confirmedBaggage: @js($selectedBaggage),
        baggagePrices: @js($baggagePrices),
        baggageTotal() {
            return Object.values(this.selectedBaggage).reduce((total, option) => total + Number(this.baggagePrices[option] || 0), 0);
        },
        cancelBaggage() {
            this.selectedBaggage = { ...this.confirmedBaggage };
            this.optionsOpen = false;
        },
        confirmBaggage() {
            this.confirmedBaggage = { ...this.selectedBaggage };
            this.optionsOpen = false;
        }
    }"
    class="bg-[#f8fafc]"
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
                    <p class="mt-1 text-xl font-extrabold text-[#0b315f]">USD <span x-text="(baseFare + baggageTotal()).toFixed(2)">{{ number_format($totalFare, 2) }}</span></p>
                    <p class="text-[10px] italic text-slate-500">Sample fare for demo purposes</p>
                </div>
            </div>
        </div>
    </section>

    <form method="POST" action="{{ route('flights.add-ons.store', $bookingQuery) }}">
        @csrf
        <main class="min-h-[calc(100vh-410px)] px-4 pb-14 pt-8 sm:px-8 lg:px-10">
        <div class="mx-auto max-w-[1320px]">
            <div class="mb-8 flex items-center justify-between gap-4">
                <a href="{{ route('flights.seats', $bookingQuery) }}" class="inline-flex items-center gap-2 text-sm font-bold tracking-wider text-[#1265d8] hover:underline">
                    <span aria-hidden="true">‹</span> BACK
                </a>
                <button type="submit" name="skip_addons" value="1" class="inline-flex items-center gap-2 text-sm font-bold tracking-wider text-[#1265d8] hover:underline">
                    <span aria-hidden="true">›</span> SKIP THIS STEP
                </button>
            </div>

            <header class="mb-12 flex flex-wrap items-center gap-5">
                <h1 class="font-serif text-4xl font-medium tracking-tight text-[#0b347b]">Add-ons</h1>
                <button type="button" @click="privilegesOpen = !privilegesOpen" :aria-expanded="privilegesOpen" class="inline-flex min-h-12 items-center gap-2 rounded bg-[#2879d0] px-5 text-sm font-semibold text-white transition hover:bg-[#1763b5] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="m12 2 2.8 2 3.4-.2.8 3.3 2.7 2-1.2 3.2 1.2 3.2-2.7 2-.8 3.3-3.4-.2-2.8 2-2.8-2-3.4.2-.8-3.3-2.7-2 1.2-3.2-1.2-3.2 2.7-2 .8-3.3 3.4.2L12 2Zm0 5.2a4.8 4.8 0 1 0 0 9.6 4.8 4.8 0 0 0 0-9.6Z"/></svg>
                    View Travel Benefits
                </button>
            </header>

            <div x-cloak x-show="privilegesOpen" x-transition class="mb-8 rounded border border-blue-100 bg-blue-50 px-5 py-4 text-sm text-[#0b347b]" role="status">
                Customize your journey with optional services available for this flight, including additional baggage and other add-ons.
            </div>

            <section aria-labelledby="baggage-title">
                <h2 id="baggage-title" class="mb-5 font-serif text-3xl font-medium text-[#0b347b]">Additional Baggage</h2>
                <article class="overflow-hidden rounded bg-white shadow-md shadow-slate-900/10">
                    <div class="grid md:grid-cols-12">
                        <div class="flex min-h-[190px] items-center justify-center overflow-hidden bg-gradient-to-br from-sky-100 via-slate-100 to-blue-200 p-4 md:col-span-3 md:min-h-[264px]" aria-hidden="true">
                            <svg width="300" height="188" viewBox="0 0 240 150" class="h-[188px] w-[300px] max-w-full" fill="none">
                                <path d="M0 123h240M0 130h240" stroke="#94a3b8" stroke-width="2"/>
                                <path d="M19 54h57l7 64H13l6-64Z" fill="#584878"/>
                                <path d="M31 54v-9c0-8 5-13 13-13h8c8 0 13 5 13 13v9" stroke="#40365a" stroke-width="7"/>
                                <path d="M27 58v58M68 58v58" stroke="#c4b5d5" stroke-width="3"/>
                                <circle cx="27" cy="122" r="5" fill="#334155"/><circle cx="68" cy="122" r="5" fill="#334155"/>
                                <path d="M91 39h69l8 79H84l7-79Z" fill="#c6a73c"/>
                                <path d="M108 39v-9c0-8 6-13 15-13h8c9 0 15 5 15 13v9" stroke="#9b7e25" stroke-width="7"/>
                                <path d="M103 44v72M148 44v72" stroke="#f1df93" stroke-width="3"/>
                                <circle cx="103" cy="122" r="5" fill="#334155"/><circle cx="149" cy="122" r="5" fill="#334155"/>
                                <path d="M177 75h48v43h-48z" fill="#e2e8f0" stroke="#94a3b8" stroke-width="2"/>
                                <path d="M187 75v-7c0-5 3-8 8-8h8c5 0 8 3 8 8v7" stroke="#94a3b8" stroke-width="4"/>
                                <path d="M183 83h36M183 91h36" stroke="#cbd5e1" stroke-width="2"/>
                                <circle cx="186" cy="121" r="4" fill="#475569"/><circle cx="216" cy="121" r="4" fill="#475569"/>
                                <path d="M177 43c11-10 26-11 38-2" stroke="#fff" stroke-width="2" stroke-linecap="round" opacity=".8"/>
                            </svg>
                        </div>

                        <div class="flex flex-col justify-between gap-7 px-6 py-7 sm:px-8 md:col-span-6">
                            <p class="max-w-[530px] text-base leading-7 text-slate-600">Pack on more convenience with an additional piece of baggage.</p>
                            <p class="text-sm text-slate-500">Prices shown are discounted</p>
                        </div>

                        <div class="flex flex-col items-center justify-center border-t border-slate-100 px-6 py-6 text-center md:col-span-3 md:border-l md:border-t-0">
                            <p class="text-sm text-slate-800">From</p>
                            <p class="text-3xl font-extrabold tracking-tight text-[#0b347b]">USD 37.50</p>
                            <p class="mt-1 text-sm text-slate-800">Per passenger per flight</p>
                            <button type="button" @click="optionsOpen = !optionsOpen" :aria-expanded="optionsOpen" aria-controls="baggage-options" class="mt-5 inline-flex min-h-12 w-full max-w-[250px] items-center justify-center rounded border border-[#0b347b] px-5 text-sm font-bold tracking-widest text-[#0b347b] transition hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                                <span x-text="optionsOpen ? 'HIDE OPTIONS' : 'VIEW OPTIONS'"></span>
                            </button>
                        </div>
                    </div>

                    <div id="baggage-options" x-cloak x-show="optionsOpen" x-transition class="border-t border-slate-200 bg-slate-50 px-5 py-6 sm:px-8">
                        <h3 class="text-base font-bold text-[#0b347b]">Choose extra baggage</h3>
                        <p class="mt-1 text-sm text-slate-500">Choose an allowance for each passenger, or continue without extra baggage.</p>
                        <div class="mt-5 space-y-5">
                            @foreach ($passengers as $index => $passengerType)
                                <fieldset>
                                    <legend class="text-sm font-bold text-slate-800">Passenger {{ $index + 1 }} <span class="font-medium text-slate-500">· {{ $passengerType }}</span></legend>
                                    <div class="mt-2 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                        @foreach ($baggageOptions as $optionId => $option)
                                            <label class="flex cursor-pointer items-center justify-between gap-3 rounded border border-slate-200 bg-white p-3 text-sm transition hover:border-blue-300">
                                                <span class="flex items-center gap-2">
                                                    <input
                                                        type="radio"
                                                        name="baggage[{{ $index }}]"
                                                        value="{{ $optionId }}"
                                                        x-model="selectedBaggage[{{ $index }}]"
                                                        @checked(($selectedBaggage[$index] ?? 'none') === $optionId)
                                                        class="border-slate-300 text-blue-600 focus:ring-blue-500"
                                                    >
                                                    <span class="font-semibold text-slate-700">{{ $option['label'] }}</span>
                                                </span>
                                                <span class="whitespace-nowrap font-bold text-[#0b347b]">
                                                    {{ $option['price'] === 0 ? 'Free' : 'USD '.number_format($option['price'], 2) }}
                                                </span>
                                            </label>
                                        @endforeach
                                    </div>
                                </fieldset>
                            @endforeach
                        </div>
                        <p class="mt-5 text-sm font-semibold text-[#0b347b]">
                            Extra baggage total: USD <span x-text="baggageTotal().toFixed(2)">0.00</span>
                        </p>
                        @if ($errors->has('baggage'))
                            <p role="alert" class="mt-3 text-sm font-medium text-rose-700">{{ $errors->first('baggage') }}</p>
                        @endif
                        <div class="mt-6 flex flex-col-reverse justify-end gap-3 sm:flex-row">
                            <button type="button" @click="cancelBaggage()" class="inline-flex min-h-11 items-center justify-center rounded border border-slate-300 bg-white px-6 text-sm font-bold text-slate-700 transition hover:bg-slate-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                                Cancel
                            </button>
                            <button type="button" @click="confirmBaggage()" class="inline-flex min-h-11 items-center justify-center rounded bg-[#082b72] px-6 text-sm font-bold text-white transition hover:bg-[#061f55] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                                Confirm
                            </button>
                        </div>
                    </div>
                </article>
            </section>

            <div class="mt-12 flex justify-end">
                <button type="submit" class="inline-flex min-h-10 w-auto max-w-full items-center justify-center whitespace-nowrap rounded bg-[#176ae4] px-4 text-sm font-bold text-white transition hover:bg-[#1256bd] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                    Next: Booking Review
                </button>
            </div>
        </div>
        </main>
    </form>
</div>
@endsection
