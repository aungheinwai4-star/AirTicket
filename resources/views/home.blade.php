@extends('layouts.public')

@section('title', 'Home')

@section('content')
@if ($flightSearch)
    @include('flights.search-results')
@else
<div class="overflow-hidden bg-[#eff6fc]">
    <section class="relative bg-gradient-to-b from-sky-300 via-sky-400 to-blue-700 pb-14 pt-12 sm:pt-16 lg:pb-16">
        <div class="mx-auto grid max-w-[1344px] items-center gap-10 px-6 lg:grid-cols-[1.05fr_0.95fr] lg:px-10">
            <div class="max-w-2xl">
                <h1 class="text-4xl font-extrabold leading-[1.05] tracking-tight text-[#082c59] sm:text-5xl lg:text-[3.8rem]">
                    Book Your Next Flight<br class="hidden sm:block"> with Ease
                </h1>
                <p class="mt-5 max-w-xl text-base leading-7 text-[#173c65] sm:text-lg sm:leading-[1.75rem]">
                    Discover the world with our multi-airline booking platform. Compare fares, manage trips, and fly seamlessly with leading global carriers.
                </p>
            </div>
            <div class="overflow-hidden rounded-[26px] border-4 border-white/60 shadow-xl">
                <img
                    src="https://images.unsplash.com/photo-1436491865332-7a61a109cc05?auto=format&fit=crop&w=1400&q=85"
                    alt="Passenger airplane flying above the clouds"
                    class="h-56 w-full object-cover sm:h-72 lg:h-[320px]"
                >
            </div>
        </div>

        @php
            $airportCodes = $airports->pluck('airport_code')->all();
            $airportLabels = $airports->mapWithKeys(fn ($airport) => [
                $airport->airport_code => $airport->display_name,
            ])->all();
            $defaultFrom = in_array('RGN', $airportCodes, true) ? 'RGN' : ($airportCodes[0] ?? '');
            $defaultTo = in_array('NPT', $airportCodes, true) && $defaultFrom !== 'NPT'
                ? 'NPT'
                : (collect($airportCodes)->first(fn ($code) => $code !== $defaultFrom) ?? '');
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
            cabin: 'Economy',
            from: @js($fromCode),
            to: @js($toCode),
            departDate: @js($departDate),
            returnDate: @js($returnDate),
            airportLabels: @js($airportLabels),
            cityName(code) { return this.airportLabels[code] || '' },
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
        class="relative z-10 mx-auto -mb-28 mt-10 max-w-[1232px] scroll-mt-[76px] px-4 sm:px-6 lg:-mb-28 lg:px-0"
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
                            <span class="mt-0.5 text-[13px] font-medium leading-5 tracking-[0.1em] text-[#111827]" x-text="cityName(from)">{{ $airportLabels[$fromCode] ?? 'Select airport' }}</span>
                            <select name="from" x-model="from" aria-label="Departure city" required class="absolute inset-0 h-full w-full cursor-pointer opacity-0 focus:outline-none">
                                <option value="">Select departure airport</option>
                                @foreach ($airports as $airport)
                                    <option value="{{ $airport->airport_code }}" @selected($fromCode === $airport->airport_code)>{{ $airport->display_name }} ({{ $airport->airport_code }})</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="relative flex h-[68px] min-w-0 flex-col justify-center rounded-lg border border-slate-200 bg-white px-4 transition focus-within:border-blue-400">
                            <span class="text-[26px] font-semibold leading-none text-[#0b3c83]" x-text="to">{{ $toCode }}</span>
                            <span class="mt-0.5 text-[13px] font-medium leading-5 tracking-[0.1em] text-[#111827]" x-text="cityName(to)">{{ $airportLabels[$toCode] ?? 'Select airport' }}</span>
                            <select name="to" x-model="to" aria-label="Destination city" required class="absolute inset-0 h-full w-full cursor-pointer opacity-0 focus:outline-none">
                                <option value="">Select destination airport</option>
                                @foreach ($airports as $airport)
                                    <option value="{{ $airport->airport_code }}" @selected($toCode === $airport->airport_code)>{{ $airport->display_name }} ({{ $airport->airport_code }})</option>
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
                        <div id="passenger-picker" x-cloak x-show="passengerOpen" x-transition.origin.top.right role="dialog" aria-label="Passengers and cabin" class="absolute right-0 top-full z-30 mt-3 w-[min(90vw,540px)] max-w-[calc(100vw-2rem)] overflow-hidden rounded-2xl border border-slate-200 bg-white text-slate-900 shadow-2xl shadow-slate-900/15">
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
                                <template x-for="option in ['Economy', 'Business', 'First Class']" :key="option">
                                    <button type="button" @click="cabin = option" :aria-pressed="cabin === option" :class="cabin === option ? 'bg-slate-200/80' : 'bg-white hover:bg-slate-50'" class="flex w-full items-center justify-between border-t border-slate-100 px-6 py-3.5 text-left text-base font-medium text-slate-900 transition">
                                        <span x-text="option"></span>
                                        <svg x-cloak x-show="cabin === option" class="h-5 w-5 text-[#0b315f]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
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

    <section aria-label="Available airlines" class="mx-auto max-w-[1232px] px-4 pb-14 pt-36 sm:px-6 lg:px-0">
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5 lg:gap-4">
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
                <div class="flex min-h-[128px] flex-col items-center justify-center rounded-2xl bg-white px-4 py-4 text-center shadow-sm">
                    @if ($logoDataUri)
                        <img
                            src="{{ $logoDataUri }}"
                            alt="{{ $airline->name }} logo"
                            class="mb-2 h-12 w-12 object-contain"
                            loading="lazy"
                        >
                    @else
                        <span class="mb-2 flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-400" aria-label="No airline logo">
                            {{ $airline->airline_code }}
                        </span>
                    @endif
                    <span class="text-sm font-bold text-slate-700">{{ $airline->name }}</span>
                    <span class="mt-1 text-xs font-semibold tracking-wider text-slate-400">{{ $airline->airline_code }}</span>
                </div>
            @empty
                <p class="col-span-full rounded-2xl bg-white px-4 py-6 text-center text-sm text-slate-500 shadow-sm">
                    No active airlines are available right now.
                </p>
            @endforelse
        </div>
    </section>

    <section id="flights" class="mx-auto max-w-[1232px] scroll-mt-[76px] px-4 pb-16 sm:px-6 lg:px-0">
        <p class="text-xs font-bold uppercase tracking-[0.16em] text-sky-600">Curated Routes</p>
        <h2 class="mt-2 text-3xl font-extrabold tracking-tight text-[#102f58] sm:text-[2.4rem]">
            Popular Flights from {{ $airportLabels[$defaultFrom] ?? 'our airports' }}
        </h2>
        @php
            $destinations = [
                ['name' => 'Singapore', 'code' => 'SIN', 'fare' => '298', 'image' => 'photo-1525625293386-3f8f99389edd'],
                ['name' => 'Denpasar Bali', 'code' => 'DPS', 'fare' => '438', 'image' => 'photo-1537996194471-e657df975ab4'],
                ['name' => 'Kuala Lumpur', 'code' => 'KUL', 'fare' => '392', 'image' => 'photo-1596422846543-75c6fc197f07'],
                ['name' => 'Penang', 'code' => 'PEN', 'fare' => '403', 'image' => 'photo-1512453979798-5ea266f8880c'],
                ['name' => 'Jakarta', 'code' => 'CGK', 'fare' => '458', 'image' => 'photo-1538970272646-f61fabb3a8a2'],
                ['name' => 'Bangkok', 'code' => 'BKK', 'fare' => '677', 'image' => 'photo-1508009603885-50cf7c579365'],
                ['name' => 'Manila', 'code' => 'MNL', 'fare' => '683', 'image' => 'photo-1518509562904-e7ef99cdcc86'],
                ['name' => 'Phuket', 'code' => 'HKT', 'fare' => '693', 'image' => 'photo-1530789253388-582c481c54b0'],
            ];
            $destinations = array_values(array_filter(
                $destinations,
                fn ($destination) => $destination['code'] !== $defaultFrom
                    && in_array($destination['code'], $airportCodes, true)
            ));
        @endphp
        @if (count($destinations))
            <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($destinations as $destination)
                    @php($destinationName = $airportLabels[$destination['code']] ?? $destination['name'])
                <a
                    href="{{ route('home', ['destination' => $destination['code']]) }}#flight-search"
                    aria-label="Search flights from {{ $airportLabels[$defaultFrom] ?? 'airport' }} to {{ $destinationName }}"
                    class="group relative isolate flex min-h-[330px] overflow-hidden rounded-xl bg-slate-800 text-left shadow-lg transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-sky-500 focus-visible:ring-offset-2 sm:min-h-[390px]"
                >
                    <img
                        src="https://images.unsplash.com/{{ $destination['image'] }}?auto=format&fit=crop&w=900&q=85"
                        alt="{{ $destinationName }} city view"
                        loading="lazy"
                        class="absolute inset-0 -z-20 h-full w-full object-cover transition duration-500 group-hover:scale-105"
                    >
                    <div class="absolute inset-0 -z-10 bg-gradient-to-t from-slate-950/90 via-slate-950/15 to-transparent"></div>
                    <div class="mt-auto p-6 text-white">
                        <h3 class="text-2xl font-extrabold">{{ $destinationName }}</h3>
                        <p class="mt-1 font-medium">Economy</p>
                        <p class="mt-2 text-xl font-extrabold">From USD {{ $destination['fare'] }}</p>
                    </div>
                </a>
                @endforeach
            </div>
        @else
            <p class="mt-4 text-sm text-slate-600">Add active airports to show available destination routes.</p>
        @endif
    </section>

    <section id="benefits" class="mx-auto max-w-[1232px] px-4 pb-14 sm:px-6 lg:px-0">
        <div class="grid gap-8 rounded-[28px] border border-sky-100 bg-white px-7 py-9 shadow-sm sm:grid-cols-2 sm:px-10 lg:grid-cols-3 lg:gap-10">
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Multi-Airline Flexibility</h2>
                <p class="mt-1 text-base leading-6 text-slate-500">Compare leading carriers in one unified search.</p>
            </div>
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">Gold Member Rewards</h2>
                <p class="mt-1 text-base leading-6 text-slate-500">Earn AIRNOVA Miles on every booking.</p>
            </div>
            <div>
                <h2 class="text-lg font-bold tracking-tight text-slate-900">24/7 Concierge Support</h2>
                <p class="mt-1 text-base leading-6 text-slate-500">Travel specialists are available around the clock.</p>
            </div>
        </div>
    </section>
</div>
@endif
@endsection
