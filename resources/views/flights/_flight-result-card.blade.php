@php
    $fare = $flight->fares->first();
    $currencyId = (string) ($fare?->currency_id ?? '');
    $canBook = (bool) $flight->is_bookable;
    $isOneWayOutbound = $direction === 'outbound' && $flightSearch['trip_type'] === 'one_way';
    $passengerDetailsUrl = route('flights.passenger-details', array_merge($flightSearch, [
        'outbound_flight_id' => $flight->id,
    ]));
    $unavailableReasons = [];
    if (! $fare) {
        $unavailableReasons[] = 'No active fare is configured for this cabin.';
    }
    if ((int) $flight->available_seats_count < $requiredSeats) {
        $unavailableReasons[] = 'Not enough available seats for the selected passengers.';
    }

    $airlineMedia = $flight->airline->media->first();
    $airlineLogo = null;

    if ($airlineMedia && \Illuminate\Support\Facades\Storage::disk('private')->exists($airlineMedia->url)) {
        $mimeType = $airlineMedia->mime_type
            ?: \Illuminate\Support\Facades\Storage::disk('private')->mimeType($airlineMedia->url)
            ?: 'application/octet-stream';
        $airlineLogo = 'data:'.$mimeType.';base64,'.base64_encode(
            \Illuminate\Support\Facades\Storage::disk('private')->get($airlineMedia->url)
        );
    }
@endphp
<article class="grid items-center gap-3 rounded-2xl border border-transparent bg-white px-4 py-4 shadow-[0_8px_24px_rgba(27,72,125,0.06)] transition hover:border-sky-200 sm:grid-cols-[minmax(190px,1.3fr)_minmax(64px,.45fr)_minmax(110px,.65fr)_minmax(64px,.45fr)_minmax(112px,.85fr)_auto] sm:gap-4 sm:px-6">
    <div class="flex min-w-0 items-center gap-3">
        @if ($airlineLogo)
            <img
                src="{{ $airlineLogo }}"
                alt="{{ $flight->airline->name }} logo"
                class="h-11 w-11 shrink-0 rounded-2xl bg-sky-50 object-contain p-1"
            >
        @else
            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sm font-extrabold text-[#0757b9]">{{ $flight->airline->airline_code }}</span>
        @endif
        <div class="min-w-0">
            <h3 class="truncate text-sm font-bold text-slate-900">{{ $flight->airline->name }}</h3>
            <p class="mt-0.5 text-xs text-slate-500">Flight {{ $flight->flight_number }} · {{ $flight->available_seats_count }} seats available</p>
        </div>
    </div>
    <div class="text-center">
        <p class="text-xl font-extrabold leading-none text-slate-900">{{ $flight->departure_datetime->format('H:i') }}</p>
        <p class="mt-1 text-xs font-semibold text-slate-500">{{ $flight->departureAirport->airport_code }}</p>
    </div>
    <div class="flex items-center justify-center gap-1.5 text-center">
        <div class="min-w-0 flex-1">
            <p class="text-[10px] text-slate-400">{{ $flight->duration_label }}</p>
            <div class="mt-2 flex items-center">
                <span class="h-2 w-2 shrink-0 rounded-full bg-sky-400"></span>
                <span class="h-px flex-1 bg-sky-300"></span>
                <svg class="h-3.5 w-3.5 shrink-0 text-[#1265d8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 12 8-2 8-7 2 2-6 8 2 8-2 1-5-7-5-1z"/></svg>
            </div>
        </div>
    </div>
    <div class="text-center">
        <p class="text-xl font-extrabold leading-none text-slate-900">{{ $flight->arrival_datetime->format('H:i') }}</p>
        <p class="mt-1 text-xs font-semibold text-slate-500">{{ $flight->arrivalAirport->airport_code }}</p>
    </div>
    <div class="flex items-center justify-between gap-3 sm:block sm:text-right">
        @if ($fare)
            <p class="text-[11px] text-slate-400">{{ $fare->seatClass->label ?? $fare->seatClass->value }} · per passenger</p>
            <p class="text-2xl font-extrabold leading-none text-[#1265d8]">{{ $fare->currency->value }} {{ number_format((float) $fare->total_fare, 2) }}</p>
        @else
            <p class="text-sm font-semibold text-slate-500">Price unavailable</p>
        @endif
    </div>
    @if ($fare)
        <div class="sm:col-span-6 rounded-xl border border-sky-100 bg-sky-50/60 px-4 py-3">
            <p class="text-xs font-bold uppercase tracking-wide text-[#0b347b]">Included baggage allowance <span class="normal-case tracking-normal text-slate-500">(free)</span></p>
            <div class="mt-1 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-700">
                <span><strong>Cabin Baggage:</strong> {{ rtrim(rtrim(number_format((float) $fare->cabin_baggage_kg, 2), '0'), '.') }} kg</span>
                <span><strong>Checked Baggage:</strong> {{ rtrim(rtrim(number_format((float) $fare->checked_baggage_kg, 2), '0'), '.') }} kg</span>
            </div>
        </div>
    @endif
    @if ($isOneWayOutbound)
        @if ($canBook)
            <a
                href="{{ $passengerDetailsUrl }}"
                class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#1265d8] px-5 text-sm font-bold text-white shadow-lg shadow-blue-900/10 transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-blue-200"
            >Select Flight</a>
        @else
            <button type="button" aria-disabled="true" disabled class="inline-flex min-h-11 cursor-not-allowed items-center justify-center rounded-xl bg-slate-300 px-5 text-sm font-bold text-slate-600">Select Flight</button>
        @endif
    @elseif ($direction === 'outbound')
        <button
            type="button"
            @click="selectOutbound('{{ $flight->id }}', '{{ $currencyId }}')"
            :aria-pressed="outboundFlightId === '{{ $flight->id }}'"
            :class="outboundFlightId === '{{ $flight->id }}' ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-[#1265d8] hover:bg-blue-800'"
            aria-disabled="{{ $canBook ? 'false' : 'true' }}"
            @disabled(! $canBook)
            class="inline-flex min-h-11 items-center justify-center rounded-xl px-5 text-sm font-bold text-white shadow-lg shadow-blue-900/10 transition disabled:cursor-not-allowed disabled:opacity-40"
        >
            @if ($canBook)
                <span x-text="outboundFlightId === '{{ $flight->id }}' ? 'Selected' : 'Select Flight'"></span>
            @else
                <span>Select Flight</span>
            @endif
        </button>
    @else
        <button
            type="button"
            @click="selectReturn('{{ $flight->id }}', '{{ $currencyId }}')"
            :aria-pressed="returnFlightId === '{{ $flight->id }}'"
            :class="returnFlightId === '{{ $flight->id }}' ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-[#1265d8] hover:bg-blue-800'"
            aria-disabled="{{ $canBook ? 'false' : 'true' }}"
            @disabled(! $canBook)
            class="inline-flex min-h-11 items-center justify-center rounded-xl px-5 text-sm font-bold text-white shadow-lg shadow-blue-900/10 transition disabled:cursor-not-allowed disabled:opacity-40"
        >
            @if ($canBook)
                <span x-text="returnFlightId === '{{ $flight->id }}' ? 'Selected' : 'Select Flight'"></span>
            @else
                <span>Select Flight</span>
            @endif
        </button>
    @endif
    @if ($unavailableReasons)
        <p role="status" class="text-xs leading-5 text-amber-700 sm:col-span-6">
            {{ implode(' ', $unavailableReasons) }}
        </p>
    @endif
</article>
