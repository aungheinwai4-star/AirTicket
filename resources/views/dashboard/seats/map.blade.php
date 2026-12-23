@extends('layouts.admin-dashboard')

@section('title', 'Design Seat Map')
@section('compact-admin-header', 'true')

@section('content')
@php
    $seatCounts = array_count_values($seatClassMap);
@endphp
<section class="space-y-2 seat-map-reference" aria-labelledby="seat-map-heading">
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    @php
        $inventoryReport = session('inventory_generation');
    @endphp
    @if ($inventoryReport)
        <div role="status" class="rounded-lg border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900">
            <p class="font-semibold">
                Seat inventory synchronized for {{ $inventoryReport['applicable_flight_count'] }} applicable flight(s):
                {{ $inventoryReport['generated_count'] }} new seat record(s) generated and
                {{ $inventoryReport['preserved_count'] }} existing record(s) preserved.
            </p>
            @if ($inventoryReport['flights'] !== [])
                <p class="mt-1">Flights: {{ implode(', ', $inventoryReport['flights']) }}</p>
            @else
                <p class="mt-1">No upcoming scheduled flights currently use this aircraft.</p>
            @endif
        </div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="seat-map-heading" class="flex items-center gap-3 text-2xl font-bold tracking-tight text-[#122b56]">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-blue-500 text-white shadow-md shadow-blue-500/20">
                    <x-icon name="plane" class="h-6 w-6" />
                </span>
                Seat Map
            </h1>
            <p class="mt-0.5 pl-10 text-xs text-slate-500">Design and configure seat map</p>
        </div>
    </header>

    <div class="mx-auto w-full max-w-[1280px]">
        @if ($flights->isNotEmpty())
            <form method="GET" action="{{ route('role.seats.map', ['layout' => $layout['id']]) }}" class="mb-3 flex flex-wrap items-end gap-3 rounded-xl border border-blue-100 bg-white p-3 shadow-sm">
                <label for="seat-map-flight" class="min-w-[220px] flex-1 text-xs font-bold text-slate-600">
                    Live flight seat status
                    <select id="seat-map-flight" name="flight_id" class="mt-1 min-h-10 w-full rounded-lg border-slate-300 text-sm font-semibold text-slate-800 focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($flights as $flight)
                            <option value="{{ $flight->getKey() }}" @selected((int) $selectedFlightId === (int) $flight->getKey())>
                                {{ $flight->flight_number }} · {{ $flight->departureAirport?->airport_code }} → {{ $flight->arrivalAirport?->airport_code }} · {{ $flight->departure_datetime->format('d M Y H:i') }}
                            </option>
                        @endforeach
                    </select>
                </label>
                <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-blue-200 bg-blue-50 px-4 text-sm font-semibold text-blue-800 transition hover:bg-blue-100">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 7v5h-5"/><path d="M4 17v-5h5"/><path d="M5.6 9a7 7 0 0 1 11.6-2L20 12M4 12l2.8 5a7 7 0 0 0 11.6-2"/></svg>
                    Refresh Seat Status
                </button>
            </form>
        @else
            <p role="status" class="mb-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                No upcoming scheduled flights use this aircraft. The map shows the saved layout preview.
            </p>
        @endif

        <form
            method="POST"
            action="{{ route('role.seats.map.save', ['layout' => $layout['id']]) }}"
            x-data="{
                currentSeatType: @js($initialSeatType),
                seatMap: @js($layout['seat_map']),
                seatClassMap: @js($seatClassMap),
                seatStates: @js($seatStates),
                isStandardSeatLayout: @js($is_standard_aircraft_layout),
                hasSelectedFlight: @js($selectedFlight !== null),
                selectedFlightId: @js($selectedFlightId),
                detailsUrl: @js(route('role.seats.map.seat-details', ['layout' => $layout['id'], 'seat' => '__SEAT__'])),
                activeSeat: null,
                detail: null,
                detailLoading: false,
                detailError: null,
                detailRequestId: 0,
                closeTimer: null,
                holdCountdownTimer: null,
                holdSecondsRemaining: null,
                popoverStyle: {},
                resetDialogOpen: false,
                openResetDialog() {
                    if (!this.selectedFlightId) return;
                    this.resetDialogOpen = true;
                },
                confirmReset() {
                    const form = this.$el.closest('form');
                    form.elements.reset_unavailable.value = '1';
                    form.requestSubmit();
                },
                seatCount(type) { return Object.values(this.seatClassMap).filter(value => value === type).length; },
                seatState(seat) {
                    if (this.seatMap[seat] === 'Unavailable') return 'blocked';
                    if (this.hasSelectedFlight) return this.seatStates[seat] || 'blocked';
                    return this.seatMap[seat] === 'Unavailable' ? 'blocked' : 'available';
                },
                setSeatType(seat) {
                    if (['held', 'booked'].includes(this.seatState(seat))) return;
                    this.seatMap[seat] = this.isStandardSeatLayout
                        ? (this.seatMap[seat] === 'Unavailable' ? this.seatClassMap[seat] : 'Unavailable')
                        : this.currentSeatType;
                    if (this.hasSelectedFlight) {
                        this.seatStates[seat] = this.seatMap[seat] === 'Unavailable'
                            ? 'blocked'
                            : 'available';
                    }
                },
                cancelClose() { clearTimeout(this.closeTimer); this.closeTimer = null; },
                scheduleClose() { this.cancelClose(); this.closeTimer = setTimeout(() => this.closeSeatDetails(), 150); },
                closeSeatDetails() {
                    this.cancelClose();
                    if (this.holdCountdownTimer !== null) {
                        window.clearInterval(this.holdCountdownTimer);
                        this.holdCountdownTimer = null;
                    }
                    this.holdSecondsRemaining = null;
                    this.detailRequestId++;
                    this.activeSeat = null;
                    this.detail = null;
                    this.detailLoading = false;
                    this.detailError = null;
                },
                positionPopover(target) {
                    const rect = target.getBoundingClientRect();
                    const width = 288;
                    const left = Math.max(8, Math.min(rect.left, window.innerWidth - width - 8));
                    const below = rect.bottom + 8;
                    const fitsBelow = below + 320 < window.innerHeight;
                    this.popoverStyle = {
                        left: left + 'px',
                        top: (fitsBelow ? below : Math.max(8, rect.top - 8)) + 'px',
                        transform: fitsBelow ? 'none' : 'translateY(-100%)'
                    };
                },
                updateHoldCountdown() {
                    const expiresAt = Number(this.detail?.hold_expires_at);
                    if (!Number.isFinite(expiresAt) || expiresAt <= 0) {
                        this.holdSecondsRemaining = null;
                        return;
                    }

                    this.holdSecondsRemaining = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
                    if (this.holdSecondsRemaining === 0 && this.holdCountdownTimer !== null) {
                        window.clearInterval(this.holdCountdownTimer);
                        this.holdCountdownTimer = null;
                    }
                },
                startHoldCountdown() {
                    if (this.holdCountdownTimer !== null) {
                        window.clearInterval(this.holdCountdownTimer);
                        this.holdCountdownTimer = null;
                    }
                    this.updateHoldCountdown();
                    if (this.holdSecondsRemaining > 0) {
                        this.holdCountdownTimer = window.setInterval(() => this.updateHoldCountdown(), 1000);
                    }
                },
                holdCountdownLabel() {
                    const seconds = this.holdSecondsRemaining ?? 0;
                    return Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
                },
                async showSeatDetails(seat, event) {
                    const state = this.seatState(seat);
                    if (!['held', 'booked'].includes(state) || !this.selectedFlightId) return;
                    this.cancelClose();
                    if (this.holdCountdownTimer !== null) {
                        window.clearInterval(this.holdCountdownTimer);
                        this.holdCountdownTimer = null;
                    }
                    this.holdSecondsRemaining = null;
                    this.activeSeat = seat;
                    this.detail = null;
                    this.detailError = null;
                    this.detailLoading = true;
                    this.positionPopover(event.currentTarget);
                    const requestId = ++this.detailRequestId;
                    const url = this.detailsUrl.replace('__SEAT__', encodeURIComponent(seat)) + '?flight_id=' + encodeURIComponent(this.selectedFlightId);
                    try {
                        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
                        if (!response.ok) throw new Error('Request failed');
                        const payload = await response.json();
                        if (requestId === this.detailRequestId) {
                            this.detail = payload;
                            this.startHoldCountdown();
                        }
                    } catch (error) {
                        if (requestId === this.detailRequestId) this.detailError = 'Unable to load seat details.';
                    } finally {
                        if (requestId === this.detailRequestId) this.detailLoading = false;
                    }
                }
            }"
            class="space-y-2"
        >
            @csrf
            @method('PUT')
            @if ($selectedFlightId !== null)
                <input type="hidden" name="flight_id" value="{{ $selectedFlightId }}">
            @endif
            <input type="hidden" name="reset_unavailable" value="0">
            <div class="seat-map-summary-grid grid gap-2">
                <div class="seat-map-stat-card flex min-h-12 min-w-0 items-center gap-2 rounded-xl border px-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                        <x-icon name="plane" class="h-4 w-4" />
                    </span>
                    <span class="truncate text-sm font-bold text-slate-700">{{ $layout['aircraft_type'] }}</span>
                </div>
                <div class="seat-map-stat-card flex min-h-12 min-w-0 items-center gap-2 rounded-xl border px-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-100 text-indigo-700">
                        <x-icon name="seat" class="h-4 w-4" />
                    </span>
                    <span class="truncate text-sm font-bold text-slate-700"><span x-text="Object.keys(seatMap).length">{{ number_format($layout['total_seats']) }}</span> Seats</span>
                </div>
                @foreach ($layout['cabins'] as $cabin)
                    <div class="seat-map-stat-card flex min-h-12 min-w-0 items-center gap-2 rounded-xl border px-3">
                        <span class="h-3.5 w-3.5 shrink-0 rounded-full ring-4 ring-white shadow-sm" style="background: {{ ($seatTypeColors[$cabin] ?? $seatTypeColors['Unavailable'])['background'] }}"></span>
                        <span class="min-w-0 truncate text-sm font-bold text-slate-700">{{ $cabin }}: <span x-text="seatCount(@js($cabin))">{{ $seatCounts[$cabin] ?? 0 }}</span></span>
                    </div>
                @endforeach
            </div>

            <div class="seat-map-workspace grid gap-3">
                <div class="seat-map-panel rounded-3xl border p-2 sm:p-4">
                    <div class="seat-map-aircraft-shell relative isolate overflow-hidden rounded-[2rem] p-3 sm:p-5">
                        <div class="seat-map-wing-overlay pointer-events-none absolute inset-x-0 top-[24%] h-[48%]" aria-hidden="true"></div>
                        <div class="seat-map-aircraft-content relative z-10 mx-auto w-full max-w-[760px]">
                            <header class="flex items-center justify-between gap-3 px-2 pb-3 text-[#142f72]">
                                <h2 class="flex items-center gap-2 text-sm font-extrabold">
                                    <svg class="h-5 w-5 text-blue-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 3h3v7H6V5a2 2 0 0 1 1-2ZM5 11h14v4a2 2 0 0 1-2 2h-1v4h-2v-4h-4v4H8v-4H7a2 2 0 0 1-2-2v-4Z"/></svg>
                                    Seat Map
                                </h2>
                                <div class="flex flex-col items-center text-[10px] font-bold leading-tight text-blue-900">
                                    <svg class="h-5 w-5 text-blue-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 14 7-7 7 7"/></svg>
                                    <span>Front of Aircraft</span>
                                </div>
                            </header>
                            <div class="seat-map-cabin-shell mx-auto w-full max-w-[720px] border-x-[7px] border-t-[7px] px-3 pb-4 pt-5 shadow-[inset_0_8px_24px_rgba(59,130,246,0.08)] sm:px-5">
                                <div class="seat-map-cabin-scroll">
                                    @foreach ($seatSections as $section)
                                        @php
                                            $aisleAfter = $section['aisle_after'];
                                            $seatColumnCount = count($section['columns']);
                                            $isFirstClassSection = str_contains(strtolower((string) $section['label']), 'first');
                                            $seatGridColumns = $isFirstClassSection
                                                ? "2rem repeat({$seatColumnCount}, 2.5rem)"
                                                : "2rem repeat({$aisleAfter}, 2.5rem) 1.25rem repeat(" . ($seatColumnCount - $aisleAfter) . ", 2.5rem)";
                                            $sectionRows = $section['rows'];
                                            $sectionFirstRow = $sectionRows[0]['number'] ?? null;
                                            $sectionLastRow = $sectionRows[count($sectionRows) - 1]['number'] ?? null;
                                        @endphp
                                        <section class="mb-5 last:mb-0" aria-label="{{ $section['label'] }} cabin">
                                            <header class="mb-2 flex flex-wrap items-baseline justify-between gap-2 border-b border-blue-100 pb-2">
                                                <h3 class="text-sm font-extrabold text-[#142f72]">{{ $section['label'] }}</h3>
                                                <p class="text-xs font-semibold text-slate-500">{{ $section['seat_count'] }} seats · Rows {{ $sectionFirstRow }}–{{ $sectionLastRow }}</p>
                                            </header>
                                            <div
                                                @class([
                                                    'seat-map-grid mx-auto w-fit justify-items-center px-3 py-3' => $isFirstClassSection,
                                                    'seat-map-grid mx-auto w-fit justify-items-center px-3 py-1' => !$isFirstClassSection,
                                                ])
                                                role="grid"
                                                aria-label="{{ $section['label'] }} seat layout"
                                                style="grid-template-columns: {{ $seatGridColumns }}; column-gap: {{ $isFirstClassSection ? '1.25rem' : '.75rem' }}; row-gap: {{ $isFirstClassSection ? '1.75rem' : '.5rem' }}"
                                            >
                                                <span aria-hidden="true"></span>
                                                @foreach ($section['columns'] as $columnIndex => $column)
                                                    <span class="w-10 pb-1 text-center text-xs font-extrabold uppercase text-[#142f72]">{{ $column }}</span>
                                                    @if (!$isFirstClassSection && $columnIndex + 1 === $aisleAfter)
                                                        <span class="seat-map-aisle" aria-hidden="true"></span>
                                                    @endif
                                                @endforeach
                                                @foreach ($sectionRows as $row)
                                                    @php($rowNumber = $row['number'])
                                                    <span @class([
                                                        'flex items-center justify-center rounded text-xs font-bold',
                                                        'bg-emerald-100 text-emerald-700' => in_array($rowNumber, $emergencyExitRows, true),
                                                        'text-[#142f72]' => !in_array($rowNumber, $emergencyExitRows, true),
                                                    ]) aria-label="Row {{ $rowNumber }}{{ in_array($rowNumber, $emergencyExitRows, true) ? ', emergency exit row' : '' }}">{{ $rowNumber }}</span>
                                                    @foreach ($section['columns'] as $columnIndex => $column)
                                                        @php($seat = $row['seats'][$column] ?? null)
                                                        @if ($seat !== null)
                                                            <div class="relative" @mouseenter="showSeatDetails('{{ $seat }}', $event)" @mouseleave="scheduleClose()">
                                                    <button
                                                        type="button"
                                                        @click="setSeatType('{{ $seat }}')"
                                                        data-seat="{{ $seat }}"
                                                        data-seat-type="{{ $layout['seat_map'][$seat] }}"
                                                        :data-seat-type="seatMap['{{ $seat }}']"
                                                        data-seat-state="{{ $seatStates[$seat] ?? 'blocked' }}"
                                                        :data-seat-state="seatState('{{ $seat }}')"
                                                        :disabled="['held', 'booked'].includes(seatState('{{ $seat }}'))"
                                                        :aria-disabled="['held', 'booked'].includes(seatState('{{ $seat }}'))"
                                                        :aria-label="'Seat {{ $seat }}: ' + seatMap['{{ $seat }}'] + ', ' + seatState('{{ $seat }}')"
                                                        :aria-describedby="activeSeat === '{{ $seat }}' ? 'seat-detail-tooltip' : null"
                                                        :title="'Seat {{ $seat }} · ' + seatMap['{{ $seat }}'] + ' · ' + seatState('{{ $seat }}')"
                                                        :style="seatState('{{ $seat }}') === 'held'
                                                            ? 'height: 2.25rem; width: 2.5rem; background: linear-gradient(180deg, #38bdf8 0%, #2563eb 100%); border-color: #1d4ed8; color: #ffffff; box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05); transform: none; filter: none'
                                                            : (seatState('{{ $seat }}') === 'booked'
                                                                ? 'height: 2.25rem; width: 2.5rem; background: linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%); border-color: #94a3b8; color: #475569; box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05); transform: none; filter: none'
                                                                : (seatState('{{ $seat }}') === 'blocked'
                                                                    ? 'height: 2.25rem; width: 2.5rem; background: repeating-linear-gradient(135deg, #dbeafe 0px, #dbeafe 5px, #bfdbfe 5px, #bfdbfe 10px); border-color: #bfdbfe; color: #3b82f6; box-shadow: none; transform: none; filter: none'
                                                                    : 'height: 2.25rem; width: 2.5rem; background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); border-color: #cbd5e1; color: {{ ($seatTypeColors[$layout['seat_map'][$seat]] ?? $seatTypeColors['Unavailable'])['color'] }}; box-shadow: 0 1px 2px 0 rgb(0 0 0 / 0.05); transform: none; filter: none'))"
                                                        :class="['held', 'booked'].includes(seatState('{{ $seat }}')) ? 'cursor-not-allowed' : 'hover:border-blue-500'"
                                                        class="seat-map-seat flex items-center justify-center rounded-lg transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed"
                                                    >
                                                        <svg x-show="seatState('{{ $seat }}') === 'held'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                                        <svg x-show="seatState('{{ $seat }}') === 'booked'" class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                                        <svg x-show="seatState('{{ $seat }}') === 'available'" class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v7H7V5ZM5 10h14v5a2 2 0 0 1-2 2h-1v3h-2v-3h-4v3H8v-3H7a2 2 0 0 1-2-2v-5Z"/></svg>
                                                    </button>
                                                    <input type="hidden" name="seat_map[{{ $seat }}]" x-model="seatMap['{{ $seat }}']">
                                                            </div>
                                                        @else
                                                            <span aria-hidden="true"></span>
                                                        @endif
                                                        @if (!$isFirstClassSection && $columnIndex + 1 === $aisleAfter)
                                                            <span class="seat-map-aisle" aria-hidden="true"></span>
                                                        @endif
                                                    @endforeach
                                                @endforeach
                                            </div>
                                        </section>
                                    @endforeach
                                </div>
                            </div>
                            <footer class="flex items-center justify-center gap-2 pt-3 text-[10px] font-bold text-[#142f72]">
                                <svg class="h-4 w-4 text-blue-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
                                Rear of Aircraft
                                <svg class="h-4 w-4 text-blue-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7 10 5 5 5-5"/></svg>
                            </footer>
                        </div>
                    </div>
                </div>

                <aside class="space-y-4 lg:sticky lg:top-24 lg:self-start">
                    <section class="rounded-3xl border border-blue-100 bg-white p-5 shadow-[0_8px_24px_rgba(27,72,125,0.08)]">
                        <h2 class="flex items-center gap-2 text-sm font-extrabold text-[#142f72]">
                            <svg class="h-5 w-5 shrink-0 text-blue-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="12" r="10"/><path d="M12 10.5a1 1 0 0 1 1 1V17a1 1 0 1 1-2 0v-5.5a1 1 0 0 1 1-1ZM12 7a1.25 1.25 0 1 1 0 2.5A1.25 1.25 0 0 1 12 7Z" fill="white"/></svg>
                            Seat Legend
                            <span class="sr-only">Live Seat Status</span>
                        </h2>
                        <ul class="mt-4 space-y-3 text-sm text-slate-700">
                        <li class="flex items-center gap-3">
                            <span class="seat-map-status-swatch seat-map-status-available">
                                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v7H7V5ZM5 10h14v5a2 2 0 0 1-2 2h-1v3h-2v-3h-4v3H8v-3H7a2 2 0 0 1-2-2v-5Z"/></svg>
                            </span>
                            Available
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="seat-map-status-swatch seat-map-status-held">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                            </span>
                            Held
                        </li>
                        <li class="flex items-center gap-3">
                            <span class="seat-map-status-swatch seat-map-status-booked">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                            </span>
                            Booked
                        </li>
                        <li>
                            <button
                                type="button"
                                @click="currentSeatType = 'Unavailable'"
                                :aria-pressed="currentSeatType === 'Unavailable'"
                                :class="currentSeatType === 'Unavailable'
                                    ? 'border-blue-300 bg-blue-50 text-blue-800 shadow-[inset_3px_0_#3b82f6,0_3px_8px_rgba(37,99,235,0.08)]'
                                    : 'border-transparent text-slate-700 hover:bg-slate-50 hover:text-blue-700'"
                                class="flex min-h-11 w-full items-center gap-3 rounded-lg border px-2 text-left transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"
                            >
                                <span class="seat-map-status-swatch seat-map-status-blocked"></span>
                                Unavailable
                            </button>
                        </li>
                        </ul>
                    </section>
                </aside>
            </div>

            <div
                id="seat-detail-tooltip"
                x-show="activeSeat !== null"
                x-bind:style="popoverStyle"
                @mouseenter="cancelClose()"
                @mouseleave="scheduleClose()"
                @keydown.escape.window="closeSeatDetails()"
                role="tooltip"
                aria-live="polite"
                class="fixed z-[80] w-72 rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-700 shadow-xl"
            >
                <p x-show="detailLoading" role="status" class="text-slate-500">Loading seat details…</p>
                <p x-show="detailError" role="alert" x-text="detailError" class="text-rose-700"></p>
                <div x-show="detail !== null && !detailLoading">
                    <div class="mb-3 flex items-start justify-between gap-3 border-b border-slate-100 pb-2">
                        <p class="text-base font-bold text-slate-900">Seat <span x-text="detail?.seat_number"></span></p>
                        <span
                            x-text="detail?.status === 'held' ? (holdSecondsRemaining === 0 ? 'Expired' : 'Held') : 'Booked'"
                            :class="holdSecondsRemaining === 0 ? 'bg-slate-100 text-slate-600' : 'bg-blue-50 text-blue-700'"
                            class="rounded-full px-2 py-1 text-xs font-bold"
                        ></span>
                    </div>
                    <dl class="space-y-2">
                        <div x-show="detail?.customer_name">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Customer Name</dt>
                            <dd x-text="detail?.customer_name" class="font-medium text-slate-900"></dd>
                        </div>
                        <div x-show="detail?.passenger_name">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Passenger Name</dt>
                            <dd x-text="detail?.passenger_name" class="font-medium text-slate-900"></dd>
                        </div>
                        <div x-show="detail?.booking_customer_name">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Booking Customer</dt>
                            <dd x-text="detail?.booking_customer_name" class="font-medium text-slate-900"></dd>
                        </div>
                        <div x-show="detail?.customer_email">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Customer Email</dt>
                            <dd x-text="detail?.customer_email" class="break-all font-medium text-slate-900"></dd>
                        </div>
                        <div x-show="detail?.customer_phone">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Customer Phone</dt>
                            <dd x-text="detail?.customer_phone" class="font-medium text-slate-900"></dd>
                        </div>
                        <div x-show="detail?.status === 'held' && holdSecondsRemaining !== null" class="mt-3 rounded-lg border border-blue-200 bg-blue-50 px-3 py-2">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-blue-700">Hold time remaining</dt>
                            <dd class="mt-1 font-mono text-base font-bold tabular-nums text-blue-900">
                                <time aria-live="off" x-text="holdCountdownLabel()">--:--</time>
                            </dd>
                        </div>
                        <div x-show="detail?.cabin">
                            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Cabin/Class</dt>
                            <dd x-text="detail?.cabin" class="font-medium text-slate-900"></dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <button type="button" @click="openResetDialog()" :disabled="!selectedFlightId" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50 disabled:cursor-not-allowed disabled:opacity-50"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/><path d="M3 3v5h5"/></svg>Reset</button>
                <button type="submit" class="seat-map-primary-action inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-blue-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h12l4 4v14H3V3h2Z"/><path d="M7 3v6h10V3M7 21v-8h10v8"/></svg>Save Layout</button>
            </div>

            <div
                x-show="resetDialogOpen"
                x-cloak
                x-on:keydown.escape.window="resetDialogOpen = false"
                class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/35 p-4 backdrop-blur-[2px]"
                role="dialog"
                aria-modal="true"
                aria-labelledby="reset-unavailable-title"
            >
                <div x-on:click.outside="resetDialogOpen = false" class="w-full max-w-sm rounded-2xl bg-white p-5 shadow-[0_20px_60px_rgba(15,23,42,0.24)] sm:p-6">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-amber-600">
                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 9v4M12 17h.01"/>
                            <path d="M10.3 3.8 2.4 17.4A2 2 0 0 0 4.1 20h15.8a2 2 0 0 0 1.7-2.6L13.7 3.8a2 2 0 0 0-3.4 0Z"/>
                        </svg>
                    </div>
                    <div class="mt-4 text-center">
                        <h2 id="reset-unavailable-title" class="text-xl font-extrabold tracking-tight text-slate-900">Reset unavailable seats?</h2>
                        <p class="mt-3 text-sm leading-6 text-slate-600">All admin-created unavailable seats for the selected flight will become available. Booked seats and active customer holds will not be changed.</p>
                    </div>
                    <div class="mt-6 grid grid-cols-2 gap-3">
                        <button type="button" @click="resetDialogOpen = false" class="min-h-11 rounded-xl border border-slate-300 bg-white px-5 text-sm font-bold text-slate-700 transition hover:bg-slate-50">Cancel</button>
                        <button type="button" @click="confirmReset()" class="min-h-11 rounded-xl bg-blue-600 px-5 text-sm font-bold text-white shadow-[0_8px_18px_rgba(37,99,235,0.25)] transition hover:bg-blue-700">OK</button>
                    </div>
                </div>
            </div>
        </form>
    </div>
</section>
@endsection
