@extends('layouts.public')

@section('title', 'Home')

@section('content')
@if ($flightSearch)
    @include('flights.search-results')
@else
<div class="overflow-hidden bg-[#eff6fc]">
    <section
        class="relative bg-cover bg-center bg-no-repeat pb-10 pt-10 sm:pt-12 lg:pb-12"
        style="background-position: center 48%; background-image: linear-gradient(90deg, rgba(219, 239, 255, 0.78) 0%, rgba(219, 239, 255, 0.24) 52%, rgba(8, 39, 78, 0.08) 100%), url('{{ asset('images/airliner-golden-sunrise.png') }}');"
    >
        <div class="mx-auto grid w-[90%] max-w-[1344px] items-center gap-10 lg:grid-cols-[1.05fr_0.95fr]">
            <div class="max-w-2xl">
                <p class="flex items-center gap-4 text-xs font-bold uppercase tracking-[0.3em] text-[#0b3c83] sm:text-sm">
                    Fly beyond borders
                    <span class="h-px w-20 bg-blue-700/50" aria-hidden="true"></span>
                </p>
                <h1 class="text-3xl font-extrabold leading-[1.05] tracking-tight text-[#082c59] sm:text-4xl lg:text-[3.5rem]">
                    Book Your Next Flight
                    <span class="sm:mt-1 sm:block">with <span class="text-blue-700">AIRNOVA</span></span>
                </h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-[#173c65] sm:text-lg sm:leading-[1.75rem]">
                    Discover the world with our multi-airline booking platform. Compare fares, manage trips, and fly seamlessly with leading southeast-asia carriers.
                </p>
            </div>
        </div>

        @php
            $airportCodes = $airports->pluck('airport_code')->all();
            $airportLabels = $airports->mapWithKeys(fn ($airport) => [
                $airport->airport_code => $airport->display_name,
            ])->all();
            $airportStates = $airports->mapWithKeys(function ($airport) {
                $state = trim((string) ($airport->address?->state?->name
                    ?: $airport->address?->district?->name
                    ?: ''));

                $state = preg_replace('/\s+(Region|State|Division)$/iu', '', $state) ?: $state;

                if ($state === '') {
                    $state = preg_replace('/\s+(International\s+)?Airport$/iu', '', (string) $airport->name);
                }

                return [$airport->airport_code => trim((string) $state)];
            })->all();
            $defaultFrom = $airportCodes[0] ?? '';
            $defaultTo = collect($airportCodes)->first(fn ($code) => $code !== $defaultFrom) ?? '';
            $selectedDestination = $selectedDestination ?? null;
            $fromCode = $selectedDestination ? $defaultFrom : old('from', $defaultFrom);
            $toCode = $selectedDestination ?? old('to', $defaultTo);
            $fromCode = is_string($fromCode) && in_array($fromCode, $airportCodes, true) ? $fromCode : $defaultFrom;
            $toCode = is_string($toCode) && in_array($toCode, $airportCodes, true) ? $toCode : $defaultTo;
            $departDate = $selectedDestination ? now()->addDay()->toDateString() : old('depart_date', now()->addDay()->toDateString());
            $returnDate = $selectedDestination ? '' : old('return_date', '');
            $departDate = is_string($departDate) ? $departDate : now()->addDay()->toDateString();
            $returnDate = is_string($returnDate) ? $returnDate : '';
        @endphp
        <div id="flight-search" x-data="{
            roundTrip: @js($selectedDestination !== null),
            passengerOpen: false,
            adults: 1,
            children: 0,
            infants: 0,
            cabin: @js($seatClasses->first()?->key ?? ''),
            from: @js($fromCode),
            to: @js($toCode),
            departDate: @js($departDate),
            returnDate: @js($returnDate),
            airportLabels: @js($airportLabels),
            airportStates: @js($airportStates),
            cityName(code) { return this.airportStates[code] || '' },
            formatFlightDate(value) {
                if (!value) return 'Select date';
                const date = new Date(value + 'T00:00:00');
                if (Number.isNaN(date.getTime())) return 'Select date';
                return new Intl.DateTimeFormat('en-US', {
                    month: '2-digit',
                    day: '2-digit',
                    year: 'numeric'
                }).format(date);
            },
            swapAirports() { const current = this.from; this.from = this.to; this.to = current },
            totalPassengers() { return this.adults + this.children + this.infants }
        }"
        class="relative z-10 mx-auto -mb-28 mt-10 w-[90%] max-w-[1232px] scroll-mt-[76px] lg:-mb-28"
    >
            <div class="flex w-fit rounded-t-2xl bg-white/90 p-1.5 pb-0">
                <button type="button" @click="roundTrip = false; returnDate = ''" :aria-pressed="!roundTrip" class="rounded-xl px-5 py-2.5 text-sm font-bold transition" :class="roundTrip ? 'text-slate-600' : 'bg-white text-blue-700 shadow-sm'">One Way</button>
                <button type="button" @click="roundTrip = true" :aria-pressed="roundTrip" class="rounded-xl px-5 py-2.5 text-sm font-bold transition" :class="roundTrip ? 'bg-white text-blue-700 shadow-sm' : 'text-slate-600'">Round Trip</button>
            </div>
            <form method="GET" action="{{ route('home') }}#flight-search" class="rounded-b-2xl rounded-tr-2xl bg-white p-4 shadow-[0_16px_38px_rgba(27,72,125,0.12)] sm:p-5">
                @if ($airports->count() < 2)
                    <div role="status" class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                        At least two active airports are needed before you can search for flights.
                    </div>
                @endif
                @if ($errors->any())
                    <div role="alert" class="mb-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                        <p class="font-semibold">Please check your flight details:</p>
                        <ul class="mt-1 list-inside list-disc">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <input type="hidden" name="trip_type" :value="roundTrip ? 'round_trip' : 'one_way'">
                <input type="hidden" name="adults" :value="adults">
                <input type="hidden" name="children" :value="children">
                <input type="hidden" name="infants" :value="infants">
                <input type="hidden" name="cabin" :value="cabin">
                <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    <div class="relative col-span-1 grid grid-cols-2 gap-2 sm:col-span-2 lg:col-span-1">
                        <label class="relative flex h-[68px] min-w-0 flex-col justify-center rounded-lg border border-slate-200 bg-white px-4 transition focus-within:border-blue-400">
                            <span class="text-[26px] font-semibold leading-none text-[#0b3c83]" x-text="from">{{ $fromCode }}</span>
                            <span class="mt-0.5 text-[13px] font-medium leading-5 tracking-[0.1em] text-[#111827]" x-text="cityName(from)">{{ $airportStates[$fromCode] ?? 'Select state' }}</span>
                            <select name="from" x-model="from" aria-label="Departure city" required class="absolute inset-0 h-full w-full cursor-pointer opacity-0 focus:outline-none">
                                <option value="">Select departure airport</option>
                                @foreach ($airports as $airport)
                                    <option value="{{ $airport->airport_code }}" @selected($fromCode === $airport->airport_code)>{{ $airport->airport_code }} — {{ $airportStates[$airport->airport_code] ?? 'State' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="relative flex h-[68px] min-w-0 flex-col justify-center rounded-lg border border-slate-200 bg-white px-4 transition focus-within:border-blue-400">
                            <span class="text-[26px] font-semibold leading-none text-[#0b3c83]" x-text="to">{{ $toCode }}</span>
                            <span class="mt-0.5 text-[13px] font-medium leading-5 tracking-[0.1em] text-[#111827]" x-text="cityName(to)">{{ $airportStates[$toCode] ?? 'Select state' }}</span>
                            <select name="to" x-model="to" aria-label="Destination city" required class="absolute inset-0 h-full w-full cursor-pointer opacity-0 focus:outline-none">
                                <option value="">Select destination airport</option>
                                @foreach ($airports as $airport)
                                    <option value="{{ $airport->airport_code }}" @selected($toCode === $airport->airport_code)>{{ $airport->airport_code }} — {{ $airportStates[$airport->airport_code] ?? 'State' }}</option>
                                @endforeach
                            </select>
                        </label>
                        <button type="button" @click="swapAirports()" aria-label="Swap departure and destination" class="absolute left-1/2 top-1/2 z-10 flex h-8 w-8 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-[#e9edf4] text-[#0b315f] shadow-sm transition hover:bg-[#dfe5ef] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 8h15m-4-4 4 4-4 4M20 16H5m4-4-4 4 4 4"/>
                            </svg>
                        </button>
                    </div>
                    <label x-show="!roundTrip" class="block rounded-xl border border-slate-200 px-4 py-2.5 focus-within:border-blue-400">
                        <span class="block text-xs text-slate-500">Departure date</span>
                        <input name="depart_date" x-model="departDate" aria-label="Departure date" type="date" min="{{ now()->toDateString() }}" value="{{ $departDate }}" :required="!roundTrip" :disabled="roundTrip" class="w-full border-0 bg-transparent p-0 text-base font-semibold text-slate-900 focus:ring-0">
                    </label>
                    <div x-cloak x-show="roundTrip" class="grid h-[68px] grid-cols-2 overflow-hidden rounded-lg border border-slate-200 bg-white focus-within:border-blue-400">
                        <label class="relative flex min-w-0 flex-col justify-center border-r border-slate-200 px-4">
                            <span class="text-xs text-slate-500">Departure date</span>
                            <span class="mt-1 text-[15px] font-semibold text-slate-900" x-text="formatFlightDate(departDate)"></span>
                            <svg class="absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>
                            </svg>
                            <input name="depart_date" x-model="departDate" aria-label="Departure date" type="date" min="{{ now()->toDateString() }}" value="{{ $departDate }}" :required="roundTrip" :disabled="!roundTrip" class="absolute inset-0 h-full w-full cursor-pointer opacity-0 focus:outline-none">
                        </label>
                        <label class="relative flex min-w-0 flex-col justify-center px-4">
                            <span class="text-xs text-slate-500">Return date</span>
                            <span class="mt-1 text-[15px]" :class="returnDate ? 'font-semibold text-slate-900' : 'font-medium text-slate-500'" x-text="formatFlightDate(returnDate)"></span>
                            <svg class="absolute right-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M16 3v4M8 3v4M3 11h18"/>
                            </svg>
                            <input name="return_date" x-model="returnDate" aria-label="Return date" type="date" min="{{ now()->toDateString() }}" :min="departDate" value="{{ $returnDate }}" :required="roundTrip" :disabled="!roundTrip" class="absolute inset-0 h-full w-full cursor-pointer opacity-0 focus:outline-none">
                        </label>
                    </div>
                    <div class="relative rounded-xl border border-slate-200 px-4 py-2.5" @click.outside="passengerOpen = false" @keydown.escape.window="passengerOpen = false">
                        <label for="passengers" class="block text-xs text-slate-500">Passengers and Cabin</label>
                        <button id="passengers" type="button" @click="passengerOpen = !passengerOpen" :aria-expanded="passengerOpen" aria-controls="passenger-picker" class="flex w-full items-center justify-between gap-3 pt-1 text-left text-sm font-bold text-slate-900">
                            <span x-text="totalPassengers() + (totalPassengers() === 1 ? ' Passenger, ' : ' Passengers, ') + cabin"></span>
                            <svg class="h-4 w-4 shrink-0 text-slate-400 transition-transform" :class="passengerOpen ? 'rotate-180' : ''" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </button>
                        <div id="passenger-picker" x-cloak x-show="passengerOpen" x-transition.origin.top.left role="dialog" aria-label="Passengers and cabin" class="absolute left-0 top-full z-30 mt-3 w-full max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-900 shadow-2xl shadow-slate-900/15">
                            <div class="px-6 pb-3 pt-5">
                                <h2 class="text-xl font-bold tracking-tight text-[#0b315f]">Passengers</h2>
                                <div class="mt-2 divide-y divide-slate-100">
                                    <div class="flex min-h-[76px] items-center gap-4 py-3">
                                        <svg class="h-6 w-6 shrink-0 text-[#0b315f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="3.5"/><path d="M5 21v-1.5a7 7 0 0 1 14 0V21"/></svg>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-slate-900">Adults</p>
                                            <p class="text-sm text-slate-500">12+ years old</p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-3">
                                            <button type="button" @click="adults--" :disabled="adults <= 1 || adults <= infants" aria-label="Decrease adults" class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-600 transition hover:bg-slate-200 disabled:cursor-not-allowed disabled:text-white">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg>
                                            </button>
                                            <span class="w-5 text-center font-semibold tabular-nums text-slate-900" x-text="adults"></span>
                                            <button type="button" @click="adults++" :disabled="totalPassengers() >= 9" aria-label="Increase adults" class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-700 text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex min-h-[76px] items-center gap-4 py-3">
                                        <svg class="h-6 w-6 shrink-0 text-[#0b315f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M9 10h.01M15 10h.01M9 15c.8 1 1.8 1.5 3 1.5s2.2-.5 3-1.5"/></svg>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-slate-900">Children</p>
                                            <p class="text-sm text-slate-500">2–11 years</p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-3">
                                            <button type="button" @click="children--" :disabled="children <= 0" aria-label="Decrease children" class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-600 transition hover:bg-slate-200 disabled:cursor-not-allowed disabled:text-white">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg>
                                            </button>
                                            <span class="w-5 text-center font-semibold tabular-nums text-slate-900" x-text="children"></span>
                                            <button type="button" @click="children++" :disabled="totalPassengers() >= 9" aria-label="Increase children" class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-700 text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="flex min-h-[76px] items-center gap-4 py-3">
                                        <svg class="h-6 w-6 shrink-0 text-[#0b315f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="M9 10h.01M15 10h.01M9 15c.8 1 1.8 1.5 3 1.5s2.2-.5 3-1.5"/></svg>
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-slate-900">Infants</p>
                                            <p class="text-sm text-slate-500">0–23 months</p>
                                        </div>
                                        <div class="flex shrink-0 items-center gap-3">
                                            <button type="button" @click="infants--" :disabled="infants <= 0" aria-label="Decrease infants" class="flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-slate-600 transition hover:bg-slate-200 disabled:cursor-not-allowed disabled:text-white">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14"/></svg>
                                            </button>
                                            <span class="w-5 text-center font-semibold tabular-nums text-slate-900" x-text="infants"></span>
                                            <button type="button" @click="infants++" :disabled="infants >= adults || totalPassengers() >= 9" aria-label="Increase infants" class="flex h-10 w-10 items-center justify-center rounded-full bg-blue-700 text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="border-t border-slate-200 px-6 pb-5 pt-4">
                                <h3 class="text-xl font-bold tracking-tight text-[#0b315f]">Cabin type</h3>
                            </div>
                            <div class="border-b border-slate-200">
                                <template x-for="option in @js($seatClasses->map(fn ($seatClass) => ['key' => $seatClass->key, 'label' => $seatClass->label])->values())" :key="option.key">
                                    <button type="button" @click="cabin = option.key" :aria-pressed="cabin === option.key" :class="cabin === option.key ? 'bg-slate-200/80' : 'bg-white hover:bg-slate-50'" class="flex w-full items-center justify-between border-t border-slate-100 px-6 py-3.5 text-left text-base font-medium text-slate-900 transition">
                                        <span x-text="option.label"></span>
                                        <svg x-cloak x-show="cabin === option.key" class="h-5 w-5 text-[#0b315f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                    </button>
                                </template>
                            </div>
                            <div class="p-5">
                                <button type="button" @click="passengerOpen = false" class="flex min-h-[52px] w-full items-center justify-center rounded-xl bg-blue-700 text-base font-bold uppercase tracking-wide text-white transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">Done</button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-3 flex justify-end">
                    <button type="submit" class="inline-flex min-h-12 items-center justify-center rounded-xl bg-blue-700 px-7 text-sm font-bold text-white shadow-lg shadow-blue-900/15 transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        Search Flights
                    </button>
                </div>
            </form>
        </div>
    </section>

    <section aria-label="Popular Airlines" class="relative isolate overflow-hidden bg-gradient-to-b from-[#c7e2ff] via-[#eef6ff] to-[#dceeff] pb-14 pt-12 sm:pt-14">
        <div aria-hidden="true" class="pointer-events-none absolute inset-0" style="background-image: radial-gradient(ellipse 38% 52% at 8% 0%, rgba(255,255,255,.95) 0%, rgba(255,255,255,0) 100%), radial-gradient(ellipse 35% 50% at 52% -5%, rgba(255,255,255,.75) 0%, rgba(255,255,255,0) 100%), radial-gradient(ellipse 42% 55% at 95% 0%, rgba(255,255,255,.9) 0%, rgba(255,255,255,0) 100%);"></div>
        <div class="relative z-10 mx-auto w-[90%] max-w-[1344px]">
        @php
            $showAirlineCarousel = $availableAirlines->count() > 5;
        @endphp
        <div
            x-data="{
                scrollAirlines(direction) {
                    const track = this.$refs.airlineTrack;
                    const card = track.firstElementChild;
                    const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
                    track.scrollBy({ left: direction * (card.getBoundingClientRect().width + gap), behavior: 'smooth' });
                }
            }"
            class="relative mt-8"
        >
            @if ($showAirlineCarousel)
                <button
                    type="button"
                    @click="scrollAirlines(-1)"
                    aria-label="Previous airlines"
                    class="absolute left-0 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-blue-700 shadow-md ring-1 ring-blue-100 transition hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m15 18-6-6 6-6"/>
                    </svg>
                </button>
                <button
                    type="button"
                    @click="scrollAirlines(1)"
                    aria-label="Next airlines"
                    class="absolute right-0 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-blue-700 shadow-md ring-1 ring-blue-100 transition hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
                >
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="m9 18 6-6-6-6"/>
                    </svg>
                </button>
            @endif
            <div
                x-ref="airlineTrack"
                class="{{ $showAirlineCarousel ? 'grid grid-flow-col auto-cols-[85%] gap-3 overflow-hidden px-10 scroll-smooth sm:auto-cols-[calc((100%_-_1rem)/2)] lg:auto-cols-[calc((100%_-_4rem)/5)] lg:gap-4' : 'grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 lg:gap-4' }}"
            >
            @forelse ($availableAirlines as $airline)
                @php
                    $media = $airline->media->first();
                    $logoDataUri = null;

                    if ($media && \Illuminate\Support\Facades\Storage::disk('private')->exists($media->url)) {
                        $logoMimeType = $media->mime_type
                            ?: \Illuminate\Support\Facades\Storage::disk('private')->mimeType($media->url)
                            ?: 'application/octet-stream';
                        $logoDataUri = 'data:'.$logoMimeType.';base64,'.base64_encode(
                            \Illuminate\Support\Facades\Storage::disk('private')->get($media->url)
                        );
                    }
                @endphp
                <div class="flex min-h-[96px] flex-col items-center justify-center rounded-2xl border border-white/80 bg-white/90 px-3 py-3 text-center shadow-sm backdrop-blur-sm">
                    @if ($logoDataUri)
                        <img
                            src="{{ $logoDataUri }}"
                            alt="{{ $airline->name }} logo"
                            class="h-12 w-full max-w-[150px] object-contain"
                            loading="lazy"
                        >
                    @else
                        <span class="mb-1 flex h-10 w-10 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-400" aria-label="No airline logo">
                            {{ $airline->airline_code }}
                        </span>
                    @endif
                    <span class="mt-1 text-sm font-bold leading-4 text-slate-800">{{ $airline->name }}</span>
                </div>
            @empty
                <p class="col-span-full rounded-2xl bg-white px-4 py-6 text-center text-sm text-slate-500 shadow-sm">
                    No active airlines are available right now.
                </p>
            @endforelse
            </div>
        </div>
        </div>
    </section>

    <section id="flights" class="mx-auto w-[90%] max-w-[1232px] scroll-mt-[76px] pb-16">
        <h2 class="mt-2 text-2xl font-extrabold tracking-tight text-[#102f58] sm:text-3xl">
        Popular Distinations
        </h2>
        @php
            $airportImages = [
                'photo-1525625293386-3f8f99389edd',
                'photo-1537996194471-e657df975ab4',
                'photo-1596422846543-75c6fc197f07',
                'photo-1512453979798-5ea266f8880c',
                'photo-1538970272646-f61fabb3a8a2',
                'photo-1508009603885-50cf7c579365',
                'photo-1518509562904-e7ef99cdcc86',
                'photo-1530789253388-582c481c54b0',
            ];
            $airportCards = [
                ['name' => 'Bagan', 'airport' => 'Bagan (Nyaung-U)', 'subtitle' => 'Myanmar'],
                ['name' => 'Bangakok', 'airport' => 'Bangkok International Airport', 'subtitle' => 'Thailand'],
                ['name' => 'Ha Long Bay', 'airport' => 'Ha Long Bay, Vietnam', 'subtitle' => 'Vietnam'],
                ['name' => 'Singapore', 'airport' => 'Singapore', 'subtitle' => 'Singapore'],
                ['name' => 'Bali', 'airport' => 'Bali, Indonesia', 'subtitle' => 'Indonesia'],
                ['name' => 'Angkor Wat', 'airport' => 'Angkor Wat, Cambodia', 'subtitle' => 'Cambodia'],
                ['name' => 'Luang Prabang', 'airport' => 'Luang Prabang, Laos', 'subtitle' => 'Laos'],
                ['name' => 'El Nido', 'airport' => 'El Nido, Philippines', 'subtitle' => 'Philippines'],
                ['name' => 'Bandar Seri Begawan', 'airport' => 'Bandar Seri Begawan, Brunei Darussalam', 'subtitle' => 'Brunei Darussalam'],
                ['name' => 'Kuala Lumpur', 'airport' => 'Kuala Lumpur, Malaysia', 'subtitle' => 'Malaysia'],

            ];
        @endphp
        @if (count($airportCards))
            <div class="mt-6 grid gap-3 sm:grid-cols-2 lg:grid-cols-5 lg:gap-4">
                @foreach ($airportCards as $index => $airportCard)
                    @php
                        $matchingAirport = $airports->first(fn ($airport) => strcasecmp($airport->display_name, $airportCard['airport']) === 0);
                        $canSearchAirport = $matchingAirport && $matchingAirport->airport_code !== $defaultFrom;
                        $airportCardClasses = 'group relative isolate flex min-h-[220px] overflow-hidden rounded-2xl bg-slate-800 text-left shadow-lg transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-sky-500 focus-visible:ring-offset-2';
                        $airportImageUrl = $index === 0
                            ? asset('images/bagan-sunset-hot-air-balloons.png')
                            : ($airportCard['airport'] === 'Bangkok International Airport'
                                ? asset('images/bangkok-sunset-temple-long-tail-boat.png')
                                : ($airportCard['name'] === 'Ha Long Bay'
                                    ? asset('images/ha-long-bay-red-sail-junk-cruise.png')
                                    : ($airportCard['name'] === 'Singapore'
                                        ? asset('images/singapore-marina-bay-twilight.png')
                                        : ($airportCard['name'] === 'Bali'
                                            ? asset('images/bali-uluwatu-temple-sunset.png')
                                                : ($airportCard['name'] === 'Angkor Wat'
                                                    ? asset('images/angkor-wat-golden-lotus-sunrise.png')
                                                    : ($airportCard['name'] === 'Luang Prabang'
                                                        ? asset('images/luang-prabang-temple-sunset.png')
                                                            : ($airportCard['name'] === 'El Nido'
                                                                ? asset('images/el-nido-lagoon-paradise.png')
                                                                : ($airportCard['name'] === 'Bandar Seri Begawan'
                                                                    ? asset('images/bandar-seri-begawan-golden-mosque.png')
                                                                    : ($airportCard['name'] === 'Kuala Lumpur'
                                                                        ? asset('images/kuala-lumpur-skyline-dusk.png')
                                                                        : 'https://images.unsplash.com/' . $airportImages[$index % count($airportImages)] . '?auto=format&fit=crop&w=900&q=85')))))))));
                    @endphp
                    @if ($canSearchAirport)
                <a
                    href="{{ route('home', ['destination' => $matchingAirport->airport_code]) }}#flight-search"
                    aria-label="Search flights from {{ $airportLabels[$defaultFrom] ?? 'airport' }} to {{ $airportCard['airport'] }}"
                    class="{{ $airportCardClasses }}"
                >
                    @else
                <div class="{{ $airportCardClasses }}">
                    @endif
                    <img
                        src="{{ $airportImageUrl }}"
                        alt="{{ $airportCard['airport'] === 'Bangkok International Airport' ? 'Bangkok temple at sunset with a long-tail boat' : ($airportCard['name'] === 'Ha Long Bay' ? 'Red-sail junk cruise on Ha Long Bay, Vietnam' : ($airportCard['name'] === 'Singapore' ? 'Singapore Marina Bay at twilight' : ($airportCard['name'] === 'Bali' ? 'Uluwatu Temple in Bali at sunset' : ($airportCard['name'] === 'Angkor Wat' ? 'Angkor Wat at sunrise in Cambodia' : ($airportCard['name'] === 'Luang Prabang' ? 'Temple in Luang Prabang, Laos, at sunset' : ($airportCard['name'] === 'El Nido' ? 'El Nido lagoon in the Philippines' : ($airportCard['name'] === 'Bandar Seri Begawan' ? 'Golden mosque and royal boat in Bandar Seri Begawan, Brunei' : ($airportCard['name'] === 'Kuala Lumpur' ? 'Kuala Lumpur skyline at dusk, Malaysia' : $airportCard['airport'] . ' view')))))))) }}"
                        loading="lazy"
                        class="absolute inset-0 -z-20 h-full w-full object-cover transition duration-500 group-hover:scale-105"
                    >
                    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-slate-950/90 via-slate-950/15 to-transparent"></div>
                    <div class="mt-auto p-4 text-white sm:p-5">
                        <div class="flex items-start gap-2">
                            <svg class="mt-1 h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M20 10c0 5-8 12-8 12S4 15 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="2.5"/>
                            </svg>
                            <h3 class="text-lg font-extrabold leading-tight sm:text-xl">{{ $airportCard['name'] }}</h3>
                        </div>
                        <p class="mt-1 pl-7 text-sm font-medium">{{ $airportCard['subtitle'] }}</p>
                        @if ($canSearchAirport)
                            <p class="mt-2 pl-7 text-xs font-semibold sm:text-sm">Search available fares</p>
                        @else
                            <p class="mt-2 pl-7 text-xs font-semibold sm:text-sm"></p>
                        @endif
                    </div>
                    @if ($canSearchAirport)
                </a>
                    @else
                </div>
                    @endif
                @endforeach
            </div>
        @else
            <p class="mt-4 text-sm text-slate-600">Add active airports to show available destination routes.</p>
        @endif
    </section>

    <section id="benefits" class="scroll-mt-[76px] mx-auto w-[90%] max-w-[1344px] pb-14">
        <div class="overflow-hidden rounded-[30px] border border-sky-100 bg-white shadow-sm">
            <div class="grid gap-6 p-5 sm:p-7 lg:grid-cols-[1.05fr_1.05fr_0.95fr] lg:gap-6 lg:p-6">
                <div class="relative min-h-[220px] overflow-hidden rounded-[22px] bg-sky-100 sm:min-h-[260px] lg:min-h-[270px]">
                    <img
                        src="{{ asset('images/yangon-international-airport.png') }}"
                        alt="Yangon International Airport at sunset"
                        loading="lazy"
                        class="absolute inset-0 h-full w-full object-cover object-left"
                    >
                    <div class="absolute inset-0 bg-gradient-to-t from-slate-950/25 via-transparent to-transparent"></div>
                </div>

                <div class="flex flex-col justify-center py-1 lg:px-1">
                    <h2 class="flex items-center gap-3 text-2xl font-extrabold tracking-tight text-[#0b3c83]">
                        <svg class="h-7 w-7 shrink-0 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 2 11.2 12.8"/><path d="M22 2 15 22l-4-9-9-4Z"/>
                        </svg>
                        Our Story
                    </h2>
                    <p class="mt-4 text-sm leading-6 text-slate-700 sm:text-[15px]">
                        AIRNOVA was created with a simple goal: make planning a trip easier. Compare available flights from multiple airlines, choose an option that works for you, and manage your booking in one place.
                    </p>
                    <p class="mt-3 text-sm leading-6 text-slate-700 sm:text-[15px]">
                        Whether you’re traveling for work, exploring somewhere new, or visiting loved ones, we’re here to help you get on your way.
                    </p>
                    <a href="#flights" class="mt-5 inline-flex min-h-10 w-fit items-center gap-2 rounded-full bg-blue-600 px-5 text-sm font-bold text-white transition hover:bg-blue-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        Learn More
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M5 12h14"/><path d="m12 5 7 7-7 7"/>
                        </svg>
                    </a>
                </div>

                <div class="grid grid-cols-2 gap-3 lg:border-l lg:border-sky-200 lg:pl-6">
                    <article class="flex min-h-[112px] flex-col items-center justify-center rounded-2xl bg-[#eff6ff] p-3 text-center">
                        <svg class="h-8 w-8 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M22 2 11.2 12.8"/><path d="M22 2 15 22l-4-9-9-4Z"/>
                        </svg>
                        <h3 class="mt-2 text-sm font-bold text-[#103b79]">Multiple Airlines</h3>
                        <p class="mt-1 text-xs leading-4 text-slate-600">Choose from available carriers</p>
                    </article>
                    <article class="flex min-h-[112px] flex-col items-center justify-center rounded-2xl bg-[#eff6ff] p-3 text-center">
                        <svg class="h-8 w-8 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>
                        </svg>
                        <h3 class="mt-2 text-sm font-bold text-[#103b79]">Secure &amp; Reliable</h3>
                        <p class="mt-1 text-xs leading-4 text-slate-600">Secure booking and payment</p>
                    </article>
                    <article class="flex min-h-[112px] flex-col items-center justify-center rounded-2xl bg-[#eff6ff] p-3 text-center">
                        <svg class="h-8 w-8 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="m13 2-3 8h7l-6 12 1-9H5l8-11Z"/>
                        </svg>
                        <h3 class="mt-2 text-sm font-bold text-[#103b79]">Simple Booking</h3>
                        <p class="mt-1 text-xs leading-4 text-slate-600">Book in just a few steps</p>
                    </article>
                    <article class="flex min-h-[112px] flex-col items-center justify-center rounded-2xl bg-[#eff6ff] p-3 text-center">
                        <svg class="h-8 w-8 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M4 13a8 8 0 0 1 16 0"/><path d="M4 13v4a2 2 0 0 0 2 2h2v-7H6a2 2 0 0 0-2 2ZM20 13v4a2 2 0 0 1-2 2h-2v-7h2a2 2 0 0 1 2 2ZM16 19c-.5 1.2-1.8 2-4 2"/>
                        </svg>
                        <h3 class="mt-2 text-sm font-bold text-[#103b79]">24/7 Support</h3>
                        <p class="mt-1 text-xs leading-4 text-slate-600">Help whenever you need it</p>
                    </article>
                </div>
            </div>

            <div class="relative overflow-hidden border-t border-sky-100 bg-gradient-to-r from-blue-50 via-sky-50 to-white px-5 py-7 sm:px-8 sm:py-9">
                <div class="pointer-events-none absolute -right-12 -top-24 h-64 w-64 rounded-full bg-sky-100/70"></div>
                <div class="relative">
                    <div class="mb-6 flex items-center justify-center gap-3 sm:mb-8 sm:gap-5">
                        <span class="hidden h-px w-12 bg-blue-500 sm:block"></span>
                        <h2 class="text-center text-lg font-extrabold tracking-tight text-[#0b3c83] sm:text-2xl">Our Mission, Vision &amp; Values</h2>
                        <span class="hidden h-px w-12 bg-blue-500 sm:block"></span>
                    </div>
                    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-0">
                        <article class="flex items-center gap-4 lg:border-r lg:border-blue-300 lg:px-6 lg:first:pl-2">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600 sm:h-16 sm:w-16">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M5 16 3 21l5-2"/><path d="M12 3c4.5-2 8-1 9-1 0 1 1 4.5-1 9-1.2 2.8-4 5-7 6l-4-4c1-3 3.2-5.8 6-7"/><path d="m9 15-3 3M14 10h.01"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-bold text-blue-700">Our Mission</h3>
                                <p class="mt-1 text-sm leading-5 text-slate-700">Make air travel simple, reliable, and enjoyable for everyone.</p>
                            </div>
                        </article>
                        <article class="flex items-center gap-4 lg:border-r lg:border-blue-300 lg:px-6">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600 sm:h-16 sm:w-16">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-bold text-blue-700">Our Vision</h3>
                                <p class="mt-1 text-sm leading-5 text-slate-700">Be a trusted place to compare and book journeys worldwide.</p>
                            </div>
                        </article>
                        <article class="flex items-center gap-4 lg:px-6 lg:pr-2">
                            <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-blue-100 text-blue-600 sm:h-16 sm:w-16">
                                <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="m8 12 2.5 2.5a2 2 0 0 0 2.8 0l4.2-4.2"/><path d="m2 12 5-5 4 4"/><path d="m22 12-5-5-3 3"/><path d="m7 17-2 2M4 14l-2 2M17 17l2 2M20 14l2 2"/>
                                </svg>
                            </span>
                            <div>
                                <h3 class="font-bold text-blue-700">Our Values</h3>
                                <p class="mt-1 text-sm leading-5 text-slate-700">Customer first, transparency, and continuous improvement.</p>
                            </div>
                        </article>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endif
@endsection
