@php
    $departureDate = \Illuminate\Support\Carbon::parse($flightSearch['depart_date']);
    $passengerSummary = $flightSearch['adults'].' '.\Illuminate\Support\Str::plural('Adult', $flightSearch['adults']);
    if ($flightSearch['children'] > 0) {
        $passengerSummary .= ' • '.$flightSearch['children'].' '.\Illuminate\Support\Str::plural('Child', $flightSearch['children']);
    }
    if ($flightSearch['infants'] > 0) {
        $passengerSummary .= ' • '.$flightSearch['infants'].' '.\Illuminate\Support\Str::plural('Infant', $flightSearch['infants']);
    }
    $requiredSeats = (int) $flightSearch['adults'] + (int) $flightSearch['children'];
    $resultQuery = $flightSearch;
    $seatClass = $seatClasses->firstWhere('key', $flightSearch['cabin']);
    $dateWindowStart = \Illuminate\Support\Carbon::parse($flightSearch['date_window_start'] ?? $flightSearch['depart_date']);
    $dateSearchUrl = function ($date, $windowStart = null) use ($departureDate, $dateWindowStart, $flightSearch, $resultQuery): string {
        $query = array_merge($resultQuery, ['depart_date' => $date->toDateString()]);
        $query['date_window_start'] = ($windowStart ?? $dateWindowStart)->toDateString();

        if ($flightSearch['trip_type'] === 'round_trip') {
            $dayOffset = (int) $departureDate->diffInDays($date, false);
            $query['return_date'] = \Illuminate\Support\Carbon::parse($flightSearch['return_date'])
                ->addDays($dayOffset)
                ->toDateString();
        }

        return route('home', $query).'#results';
    };
    $previousDate = $departureDate->copy()->subDay();
    $nextDate = $departureDate->copy()->addDay();
    $previousWindowStart = $previousDate->lessThan($dateWindowStart)
        ? $dateWindowStart->copy()->subDay()
        : $dateWindowStart;
    $nextWindowStart = $nextDate->greaterThan($dateWindowStart->copy()->addDays(4))
        ? $dateWindowStart->copy()->addDay()
        : $dateWindowStart;
    $canNavigateToPreviousDate = $previousDate->greaterThanOrEqualTo(today());
@endphp

<section id="results" class="min-h-[calc(100vh-172px)] bg-[#f5f9fc] px-4 pb-8 pt-6 sm:px-6 lg:px-0">
    <div class="mx-auto max-w-[1082px]">
        <div class="grid gap-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:grid-cols-[minmax(0,1.1fr)_minmax(0,1fr)] lg:items-center">
            <div class="min-w-0">
                <p class="text-xs font-bold uppercase tracking-[0.16em] text-[#1265d8]">Flight itinerary</p>
                <h1 class="mt-4 flex items-center gap-2 text-slate-900 sm:gap-3">
                    <span class="min-w-0">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">From</span>
                        <span class="mt-1 block text-2xl font-extrabold tracking-tight text-[#0b3c83] sm:text-3xl">{{ $flightSearch['from'] }}</span>
                        <span class="mt-1 block break-words text-xs font-medium leading-4 text-slate-600">{{ $airportLabels[$flightSearch['from']] ?? $flightSearch['from'] }}</span>
                    </span>
                    <span class="flex w-14 shrink-0 items-center text-[#1265d8]" aria-hidden="true">
                        <span class="h-px flex-1 bg-blue-200"></span>
                        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block text-[10px] font-bold uppercase tracking-[0.16em] text-slate-400">To</span>
                        <span class="mt-1 block text-2xl font-extrabold tracking-tight text-[#1265d8] sm:text-3xl">{{ $flightSearch['to'] }}</span>
                        <span class="mt-1 block break-words text-xs font-medium leading-4 text-slate-600">{{ $airportLabels[$flightSearch['to']] ?? $flightSearch['to'] }}</span>
                    </span>
                </h1>
                <div class="mt-4 flex flex-wrap gap-2">
                    <span class="rounded-full bg-slate-50 px-3 py-1.5 text-sm text-slate-600">{{ $departureDate->format('M j, Y') }}</span>
                    <span class="rounded-full bg-slate-50 px-3 py-1.5 text-sm text-slate-600">{{ $passengerSummary }}</span>
                    <span class="rounded-full bg-slate-50 px-3 py-1.5 text-sm text-slate-600">{{ $flightSearch['trip_type'] === 'round_trip' ? 'Round Trip' : 'One Way Trip' }}</span>
                    <span class="rounded-full bg-slate-50 px-3 py-1.5 text-sm text-slate-600">{{ $seatClass?->label ?? $seatClass?->value }}</span>
                </div>
            </div>
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-end">
                <form method="GET" action="{{ route('home') }}" class="grid flex-1 grid-cols-2 gap-3 sm:max-w-[350px]">
                    @foreach ($flightSearch as $key => $value)
                        @if (!in_array($key, ['airline', 'sort'], true))
                            <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                        @endif
                    @endforeach
                    <div class="min-w-0">
                        <label for="airline-filter" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Airline</label>
                        <select id="airline-filter" name="airline" aria-label="Filter by airline" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-sm outline-none transition focus:border-[#1265d8] focus:ring-4 focus:ring-blue-100" @change="$el.form.submit()">
                            <option value="all" @selected($flightSearch['airline'] === 'all')>All Airlines</option>
                            @foreach ($availableAirlines as $airline)
                                <option value="{{ $airline->airline_code }}" @selected($flightSearch['airline'] === $airline->airline_code)>{{ $airline->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="min-w-0">
                        <label for="flight-sort" class="mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500">Sort by</label>
                        <select id="flight-sort" name="sort" aria-label="Sort flights" class="h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm font-medium text-slate-700 shadow-sm outline-none transition focus:border-[#1265d8] focus:ring-4 focus:ring-blue-100" @change="$el.form.submit()">
                            <option value="price" @selected($flightSearch['sort'] === 'price')>Lowest Price</option>
                            <option value="departure" @selected($flightSearch['sort'] === 'departure')>Earliest Departure</option>
                        </select>
                    </div>
                </form>
                <a href="{{ route('home') }}#flight-search" class="inline-flex h-11 shrink-0 items-center justify-center gap-2 rounded-xl bg-[#1265d8] px-5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-800 focus:outline-none focus:ring-4 focus:ring-blue-200">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 20h9M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4Z" />
                    </svg>
                    Edit Search
                </a>
            </div>
        </div>

        <div class="mt-6 flex items-center gap-2 sm:gap-3">
            @if ($canNavigateToPreviousDate)
                <a
                    href="{{ $dateSearchUrl($previousDate, $previousWindowStart) }}"
                    aria-label="Previous day"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-xl font-bold text-slate-700 transition hover:border-sky-300 hover:text-[#1265d8]"
                >&lt;</a>
            @else
                <span
                    aria-label="No earlier dates available"
                    aria-disabled="true"
                    class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-100 bg-slate-50 text-xl font-bold text-slate-300"
                >&lt;</span>
            @endif
            <div class="flex min-w-0 flex-1 items-center gap-2 overflow-x-auto sm:justify-center sm:gap-3">
                @foreach (range(0, 4) as $offset)
                    @php
                        $date = $dateWindowStart->copy()->addDays($offset);
                        $isSelectedDate = $date->isSameDay($departureDate);
                    @endphp
                    <a
                        href="{{ $dateSearchUrl($date, $dateWindowStart) }}"
                        @class([
                            'flex min-h-[68px] min-w-[61px] items-center justify-center whitespace-nowrap rounded-lg border px-2 text-center transition sm:min-h-[68px] sm:min-w-[85px]',
                            'border-2 border-[#1265d8] bg-sky-100 text-slate-900 shadow-sm ring-2 ring-sky-100' => $isSelectedDate,
                            'border-slate-200 bg-white text-slate-700 hover:border-sky-300' => ! $isSelectedDate,
                        ])
                        @if ($isSelectedDate) aria-current="date" @endif
                    >
                        <span class="text-[10px] font-bold sm:text-xs">{{ $date->format('d M, D') }}</span>
                    </a>
                @endforeach
            </div>
            <a
                href="{{ $dateSearchUrl($nextDate, $nextWindowStart) }}"
                aria-label="Next day"
                class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white text-xl font-bold text-slate-700 transition hover:border-sky-300 hover:text-[#1265d8]"
            >&gt;</a>
        </div>

        <div
            x-data="{
                tripType: @js($flightSearch['trip_type']),
                outboundFlightId: '',
                returnFlightId: '',
                outboundCurrencyId: '',
                returnCurrencyId: '',
                selectionMessage: '',
                selectOutbound(flightId, currencyId) {
                    if (this.returnFlightId === flightId) {
                        this.returnFlightId = '';
                        this.returnCurrencyId = '';
                        this.selectionMessage = 'A flight cannot be selected as both the departure and return flight.';
                    } else {
                        this.selectionMessage = '';
                    }

                    this.outboundFlightId = flightId;
                    this.outboundCurrencyId = currencyId;

                    if (this.returnFlightId && this.returnCurrencyId !== currencyId) {
                        this.returnFlightId = '';
                        this.returnCurrencyId = '';
                    }

                    if (this.tripType === 'one_way') {
                        this.submitSelection();
                    }
                },
                selectReturn(flightId, currencyId) {
                    if (! this.outboundFlightId) {
                        this.selectionMessage = 'Please select a departure flight before selecting a return flight.';
                        return;
                    }

                    if (this.outboundFlightId === flightId) {
                        this.selectionMessage = 'A flight cannot be selected as both the departure and return flight.';
                        return;
                    }

                    this.returnFlightId = flightId;
                    this.returnCurrencyId = currencyId;
                    this.selectionMessage = '';

                    if (this.outboundCurrencyId !== currencyId) {
                        this.outboundFlightId = '';
                        this.outboundCurrencyId = '';
                        this.returnFlightId = '';
                        this.returnCurrencyId = '';
                        this.selectionMessage = 'The departure and return flights must use the same currency.';
                        return;
                    }

                    this.submitSelection();
                },
                submitSelection() {
                    this.$nextTick(() => {
                        if (
                            this.outboundFlightId
                            && (this.tripType === 'one_way' || this.returnFlightId)
                        ) {
                            this.$refs.flightSelectionForm.requestSubmit();
                        }
                    });
                }
            }"
            class="mt-5"
        >
            <p class="rounded-lg border border-sky-100 bg-sky-100/70 px-4 py-3 text-center text-xs leading-5 text-sky-700 sm:text-sm">
                Flights matching your route and date are loaded from flight records. Those without a matching fare or enough available seats are shown as unavailable.
            </p>
            <form
                x-ref="flightSelectionForm"
                method="GET"
                action="{{ route('flights.passenger-details') }}"
            >
                @foreach ($flightSearch as $key => $value)
                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                @endforeach
                <input type="hidden" name="outbound_flight_id" x-model="outboundFlightId">
                @if ($flightSearch['trip_type'] === 'round_trip')
                    <input type="hidden" name="return_flight_id" x-model="returnFlightId">
                @endif

                <p
                    x-show="selectionMessage"
                    x-text="selectionMessage"
                    role="alert"
                    class="mt-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm font-medium text-amber-800"
                ></p>

                <section class="mt-6">
                    <div class="mb-3 flex items-end justify-between gap-3">
                        <div>
                            <h2 class="text-lg font-bold text-slate-800 sm:text-xl">Select Departure Flight</h2>
                            <p class="mt-1 text-xs text-slate-500">{{ $departureDate->format('M j, Y') }} · {{ $airportLabels[$flightSearch['from']] ?? $flightSearch['from'] }} to {{ $airportLabels[$flightSearch['to']] ?? $flightSearch['to'] }}</p>
                        </div>
                        <span class="text-xs text-slate-500">{{ $outboundFlights->count() }} {{ \Illuminate\Support\Str::plural('flight', $outboundFlights->count()) }}</span>
                    </div>
                    <div class="space-y-3">
                        @forelse ($outboundFlights as $flight)
                            @include('flights._flight-result-card', ['flight' => $flight, 'direction' => 'outbound', 'requiredSeats' => $requiredSeats])
                        @empty
                            <div class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center text-sm text-slate-600">
                                No scheduled flights match this route and departure date.
                            </div>
                        @endforelse
                    </div>
                </section>

                @if ($flightSearch['trip_type'] === 'round_trip')
                    <section class="mt-7">
                        <div class="mb-3 flex items-end justify-between gap-3">
                            <div>
                                <h2 class="text-lg font-bold text-slate-800 sm:text-xl">Select Return Flight</h2>
                                <p class="mt-1 text-xs text-slate-500">{{ \Illuminate\Support\Carbon::parse($flightSearch['return_date'])->format('M j, Y') }} · {{ $airportLabels[$flightSearch['to']] ?? $flightSearch['to'] }} to {{ $airportLabels[$flightSearch['from']] ?? $flightSearch['from'] }}</p>
                            </div>
                            <span class="text-xs text-slate-500">{{ $returnFlights->count() }} {{ \Illuminate\Support\Str::plural('flight', $returnFlights->count()) }}</span>
                        </div>
                        <div class="space-y-3">
                            @forelse ($returnFlights as $flight)
                                @include('flights._flight-result-card', ['flight' => $flight, 'direction' => 'return', 'requiredSeats' => $requiredSeats])
                            @empty
                                <div class="rounded-2xl border border-slate-200 bg-white px-6 py-10 text-center text-sm text-slate-600">
                                    No scheduled return flights match this route and date.
                                </div>
                            @endforelse
                        </div>
                    </section>
                @endif

            </form>
        </div>
    </div>
</section>
