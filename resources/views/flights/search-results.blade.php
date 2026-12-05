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
    $passengerSummary = $flightSearch['adults'].' '.\Illuminate\Support\Str::plural('Adult', $flightSearch['adults']);
    if ($flightSearch['children'] > 0) {
        $passengerSummary .= ' • '.$flightSearch['children'].' '.\Illuminate\Support\Str::plural('Child', $flightSearch['children']);
    }
    if ($flightSearch['infants'] > 0) {
        $passengerSummary .= ' • '.$flightSearch['infants'].' '.\Illuminate\Support\Str::plural('Infant', $flightSearch['infants']);
    }
    $resultQuery = $flightSearch;
@endphp

<section id="results" class="min-h-[calc(100vh-172px)] bg-[#f5f9fc] px-4 pb-8 pt-6 sm:px-6 lg:px-0">
    <div class="mx-auto max-w-[1082px]">
        <div class="flex flex-col gap-4 rounded-2xl border border-sky-100 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div>
                <h1 class="text-lg font-bold text-slate-900 sm:text-xl">
                    {{ $airports[$flightSearch['from']] }} ({{ $flightSearch['from'] }})
                    <span class="px-1 text-slate-500" aria-label="to">→</span>
                    {{ $airports[$flightSearch['to']] }} ({{ $flightSearch['to'] }})
                </h1>
                <p class="mt-1 text-xs text-slate-500 sm:text-sm">
                    {{ $departureDate->format('M j, Y') }} • {{ $passengerSummary }} • {{ $flightSearch['trip_type'] === 'round_trip' ? 'Round Trip' : 'One Way Trip' }} • {{ $flightSearch['cabin'] }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-x-4 gap-y-2 sm:justify-end">
                <label for="airline-filter" class="text-sm font-medium text-slate-700">Filter</label>
                <form method="GET" action="{{ route('home') }}" class="flex flex-wrap items-center gap-3">
                    @foreach ($flightSearch as $key => $value)
                        @if (!in_array($key, ['airline', 'sort'], true))
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <select id="airline-filter" name="airline" aria-label="Filter by airline" class="border-0 bg-transparent py-1 pl-1 pr-7 text-xs text-slate-600 focus:ring-0" @change="$el.form.submit()">
                        <option value="all" @selected($flightSearch['airline'] === 'all')>All Airlines</option>
                        <option value="UB" @selected($flightSearch['airline'] === 'UB')>Myanmar National Airlines</option>
                        <option value="K7" @selected($flightSearch['airline'] === 'K7')>Air KBZ</option>
                    </select>
                    <span class="h-5 border-l border-slate-200"></span>
                    <label for="flight-sort" class="text-sm font-medium text-[#1265d8]">Sort</label>
                    <select id="flight-sort" name="sort" aria-label="Sort flights" class="border-0 bg-transparent py-1 pl-1 pr-7 text-xs text-[#1265d8] focus:ring-0" @change="$el.form.submit()">
                        <option value="price" @selected($flightSearch['sort'] === 'price')>Lowest Price</option>
                        <option value="departure" @selected($flightSearch['sort'] === 'departure')>Earliest Departure</option>
                    </select>
                    <a href="{{ route('home') }}#flight-search" class="inline-flex h-10 items-center gap-2 rounded-lg bg-[#1265d8] px-4 text-sm font-bold text-white transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z"/></svg>
                        Edit Search
                    </a>
                </form>
            </div>
        </div>

        <div class="mt-6 flex items-center justify-center gap-2 sm:gap-3">
            <span class="px-1 text-xl text-sky-500" aria-hidden="true">‹</span>
            @foreach (range(0, 4) as $offset)
                @php $date = $departureDate->copy()->addDays($offset); @endphp
                <a
                    href="{{ route('home', array_merge($resultQuery, ['depart_date' => $date->toDateString()])) }}#results"
                    @class([
                        'flex min-h-[68px] min-w-[61px] items-center justify-center whitespace-nowrap rounded-lg border px-2 text-center transition sm:min-h-[68px] sm:min-w-[85px]',
                        'border-sky-400 bg-sky-100 text-slate-900' => $offset === 0,
                        'border-slate-200 bg-white text-slate-700 hover:border-sky-300' => $offset !== 0,
                    ])
                    @if ($offset === 0) aria-current="date" @endif
                >
                    <span class="text-[10px] font-bold sm:text-xs">{{ $date->format('d M, D') }}</span>
                </a>
            @endforeach
            <span class="px-1 text-xl text-sky-500" aria-hidden="true">›</span>
        </div>

        <div class="mt-4 text-center">
            <p class="inline-flex items-center gap-1 text-xs text-sky-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m12 3 2.4 1.5 2.8-.2 1.1 2.6 2.4 1.5-.8 2.7.8 2.7-2.4 1.5-1.1 2.6-2.8-.2L12 21l-2.4-1.5-2.8.2-1.1-2.6-2.4-1.5.8-2.7-.8-2.7 2.4-1.5 1.1-2.6 2.8.2z"/><path d="m9 12 2 2 4-4"/></svg>
                <a href="#fare-notice" class="underline underline-offset-2">AIRNOVA Transparency Promise</a>
            </p>
            <h2 class="mt-3 text-lg font-bold text-slate-700 sm:text-xl">Select Departure Flight</h2>
        </div>

        <p id="fare-notice" class="mt-4 rounded-lg border border-sky-100 bg-sky-100/70 px-4 py-3 text-center text-xs leading-5 text-sky-700 sm:text-sm">
            Prices are sample demo fares, shown for all selected adults. No live airline inventory or payments are connected.
        </p>

        <p class="mt-3 text-xs text-slate-500">Showing {{ count($demoFlights) }} demo {{ \Illuminate\Support\Str::plural('flight', count($demoFlights)) }}</p>
        <div class="mt-2 space-y-3">
            @forelse ($demoFlights as $flight)
                <article class="grid items-center gap-3 rounded-2xl border border-transparent bg-white px-4 py-4 shadow-[0_8px_24px_rgba(27,72,125,0.06)] transition hover:border-sky-200 sm:grid-cols-[minmax(190px,1.3fr)_minmax(64px,.45fr)_minmax(110px,.65fr)_minmax(64px,.45fr)_minmax(112px,.85fr)_auto] sm:gap-4 sm:px-6">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-sky-50 text-sm font-extrabold text-[#0757b9]">{{ $flight['code'] }}</span>
                        <div class="min-w-0">
                            <h3 class="truncate text-sm font-bold text-slate-900">{{ $flight['airline'] }}</h3>
                            <p class="mt-0.5 text-xs text-slate-500">Flight {{ $flight['flight_number'] }} • {{ $flight['seats'] }} demo seats left</p>
                        </div>
                    </div>
                    <div class="text-center">
                        <p class="text-xl font-extrabold leading-none text-slate-900">{{ $flight['departure'] }}</p>
                        <p class="mt-1 text-xs font-semibold text-slate-500">{{ $flightSearch['from'] }}</p>
                    </div>
                    <div class="flex items-center justify-center gap-1.5 text-center">
                        <div class="min-w-0 flex-1">
                            <p class="text-[10px] text-slate-400">{{ $flight['duration'] }} • Non-stop</p>
                            <div class="mt-2 flex items-center">
                                <span class="h-2 w-2 shrink-0 rounded-full bg-sky-400"></span>
                                <span class="h-px flex-1 bg-sky-300"></span>
                                <svg class="h-3.5 w-3.5 shrink-0 text-[#1265d8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 12 8-2 8-7 2 2-6 8 2 8-2 1-5-7-5-1z"/></svg>
                            </div>
                        </div>
                    </div>
                    <div class="text-center">
                        <p class="text-xl font-extrabold leading-none text-slate-900">{{ $flight['arrival'] }}</p>
                        <p class="mt-1 text-xs font-semibold text-slate-500">{{ $flightSearch['to'] }}</p>
                    </div>
                    <div class="flex items-center justify-between gap-3 sm:block sm:text-right">
                        <p class="text-[11px] text-slate-400">Sample fare • 20 kg checked baggage</p>
                        <p class="text-2xl font-extrabold leading-none text-[#1265d8]">${{ $flight['price'] }}</p>
                    </div>
                    <a href="{{ route('flights.passenger-details', array_merge($flightSearch, ['flight' => $flight['id']])) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#1265d8] px-5 text-sm font-bold text-white shadow-lg shadow-blue-900/10 transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                        Select Flight
                    </a>
                </article>
            @empty
                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center text-sm text-slate-600">
                    No demo flights match this airline filter. Choose another airline to see available sample fares.
                </div>
            @endforelse
        </div>
    </div>
</section>
