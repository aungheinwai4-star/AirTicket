@extends('layouts.public')

@section('title', 'Seat Selection')

@section('content')
<form
    method="POST"
    action="{{ route('flights.seats.store') }}"
    x-data="{
        activeLeg: {{ $legs->first()->getKey() }},
        activePassenger: {{ $passengers->first()->getKey() }},
        selectedSeats: @js($initialSelections),
        requiredSeats: {{ $passengers->count() }},
        legIds: @js($legs->pluck('id')->all()),
        passengerIds: @js($passengers->pluck('id')->all()),
        passengerLabels: @js($passengers->mapWithKeys(fn ($passenger) => [
            (int) $passenger->getKey() => trim(
                ($passenger->first_name ?: $passenger->last_name).' '.
                ($passenger->first_name ? $passenger->last_name : '')
            ),
        ])->all()),
        isSelected(legId, passengerId, seatId) {
            const selection = (this.selectedSeats[legId] || {})[passengerId];
            return selection && Number(selection.id) === Number(seatId);
        },
        isSeatSelected(legId, seatId) {
            return Object.values(this.selectedSeats[legId] || {}).some(selection =>
                Number(selection.id) === Number(seatId)
            );
        },
        seatTaken(legId, seatId) {
            return Object.entries(this.selectedSeats[legId] || {}).some(([passengerId, selection]) =>
                Number(passengerId) !== Number(this.activePassenger)
                && Number(selection.id) === Number(seatId)
            );
        },
        hasPrice(priceMap) {
            return priceMap[this.activePassenger] !== null
                && priceMap[this.activePassenger] !== undefined;
        },
        priceFor(priceMap) {
            return priceMap[this.activePassenger] ?? '0.00';
        },
        toggleSeat(legId, seatId, label, priceMap) {
            const selections = this.selectedSeats[legId] || {};
            const current = selections[this.activePassenger];

            if (current && Number(current.id) === Number(seatId)) {
                delete selections[this.activePassenger];
                this.selectedSeats[legId] = selections;
                return;
            }

            if (!this.seatTaken(legId, seatId) && this.hasPrice(priceMap)) {
                selections[this.activePassenger] = {
                    id: seatId,
                    label,
                    price: this.priceFor(priceMap)
                };
                this.selectedSeats[legId] = selections;
                this.activePassenger = this.nextPassengerId(legId);
            }
        },
        selectionCount(legId) {
            return Object.keys(this.selectedSeats[legId] || {}).length;
        },
        currentSelections(legId) {
            return Object.entries(this.selectedSeats[legId] || {}).map(([passengerId, selection]) => ({
                passengerId,
                ...selection
            }));
        },
        seatsSummary(legId) {
            return this.currentSelections(legId)
                .map(selection => selection.label)
                .join(', ');
        },
        nextPassengerId(legId) {
            const selections = this.selectedSeats[legId] || {};
            return this.passengerIds.find(passengerId =>
                selections[passengerId] === undefined
            ) ?? this.activePassenger;
        },
        allSeatsSelected() {
            return this.legIds.every(legId => this.selectionCount(legId) === this.requiredSeats);
        }
    }"
>
    <div
        data-seat-hold-countdown
        data-hold-expires-at="{{ $seatHoldExpiresAt ?? '' }}"
        data-expired-url="{{ route('flights.seat-hold-expired', ['booking_id' => $booking->getKey(), 'seat_hold_expired' => 1], false) }}"
        data-seat-selection-url="{{ route('flights.seats', ['booking_id' => $booking->getKey(), 'seat_hold_expired' => 1], false) }}"
        class="mx-auto mt-5 flex max-w-[1440px] justify-end sm:mx-6 lg:mx-8"
        style="display:none!important"
        hidden
    >
        <p data-seat-hold-message aria-live="polite" class="sr-only">Complete your booking before the countdown ends.</p>
        <time data-seat-hold-time aria-live="off" aria-label="Seat hold time remaining" class="inline-flex min-w-[5.5rem] items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 font-mono text-xl font-bold tracking-wider tabular-nums text-[#0b347b] shadow-sm">10:00</time>
    </div>
    <x-seat-hold-expiration-modal />
    @csrf
    <input type="hidden" name="booking_id" value="{{ $booking->getKey() }}">
    <template x-for="(passengerSelections, legId) in selectedSeats" :key="legId">
        <template x-for="(selection, passengerId) in passengerSelections" :key="passengerId">
            <input
                type="hidden"
                :name="`selections[${legId}][${passengerId}]`"
                :value="selection.id"
            >
        </template>
    </template>

    <section class="bg-white">
        <div class="px-5 py-5 sm:px-8 lg:px-16">
            @if (request()->boolean('seat_hold_expired'))
                <div role="alert" class="mb-4 flex gap-3 rounded-xl border border-amber-300 bg-amber-50 px-4 py-4 text-amber-900 shadow-sm">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-amber-100 text-amber-700">
                        <x-icon name="clock-3" class="h-5 w-5" />
                    </span>
                    <div>
                        <p class="font-bold">Seat Hold Expired</p>
                        <p class="mt-1 text-sm leading-5">Your previous seat is no longer reserved. Please select an available seat again. If your original seat is still available, you can choose it again.</p>
                    </div>
                </div>
            @endif
            @if (session('status'))
                <p role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <a
                href="{{ route('flights.passenger-details', $passengerDetailsParams) }}"
                class="mb-4 inline-flex items-center gap-2 text-sm font-bold text-[#1265d8] hover:underline"
            >
                <span aria-hidden="true">‹</span> Back
            </a>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0b315f] sm:text-3xl">Select your seats</h1>
                    <p class="mt-1 text-xs text-blue-700">Select exactly {{ $passengers->count() }} seats for each itinerary leg. Selected seats are held for 10 minutes.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="min-h-[calc(100vh-250px)] bg-[#eff6fc] px-4 pb-12 pt-5 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-[1440px] space-y-5">
            <article class="overflow-visible rounded-3xl border-0 bg-transparent shadow-none">
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-blue-100 bg-white px-5 py-4 shadow-[0_8px_24px_rgba(27,72,125,0.06)]">
                    <div class="flex flex-wrap gap-2" role="tablist" aria-label="Itinerary legs">
                        @foreach ($legs as $leg)
                            <button
                                type="button"
                                role="tab"
                                :aria-selected="Number(activeLeg) === {{ $leg->getKey() }}"
                                @click="activeLeg = {{ $leg->getKey() }}"
                                :class="Number(activeLeg) === {{ $leg->getKey() }} ? 'border-blue-600 bg-blue-50 text-blue-800' : 'border-slate-200 text-slate-600'"
                                class="rounded-lg border px-3 py-2 text-xs font-bold"
                            >
                                {{ ucfirst($leg->direction) }} · {{ $leg->flight->flight_number }}
                            </button>
                        @endforeach
                    </div>
                    <div class="min-w-[190px] text-right">
                        <p
                            class="text-xs font-semibold text-slate-600"
                            aria-live="polite"
                            x-text="selectionCount(activeLeg) + ' / ' + requiredSeats + ' seats selected'"
                        ></p>
                        <div class="mt-1 h-1.5 overflow-hidden rounded-full bg-slate-200">
                            <div
                                class="h-full rounded-full bg-[#1265d8] transition-all"
                                :style="`width: ${Math.min(100, (selectionCount(activeLeg) / requiredSeats) * 100)}%`"
                            ></div>
                        </div>
                    </div>
                </div>

                <div class="mb-3 flex flex-wrap items-center gap-3 rounded-xl border border-[#dce7f5] bg-white px-3 py-2.5 shadow-[0_8px_20px_rgba(30,64,175,0.05)]">
                    <div class="flex items-center gap-2 text-xs font-extrabold text-[#142f72]">
                        <svg class="h-5 w-5 text-blue-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21a8 8 0 0 1 16 0H4Z"/></svg>
                        Assigning Seat To
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        @foreach ($passengers as $passenger)
                            <button
                                type="button"
                                @click="activePassenger = {{ $passenger->getKey() }}"
                                :aria-pressed="Number(activePassenger) === {{ $passenger->getKey() }}"
                                :class="Number(activePassenger) === {{ $passenger->getKey() }} ? 'border-blue-600 bg-blue-600 text-white shadow-md' : 'border-blue-200 bg-blue-50 text-blue-800'"
                                class="rounded-lg border px-3 py-2 text-xs font-bold transition"
                            >
                                {{ $passenger->first_name ?: $passenger->last_name }}
                                {{ $passenger->first_name ? $passenger->last_name : '' }}
                            </button>
                        @endforeach
                    </div>
                    <div class="ml-auto flex min-w-[180px] items-center justify-end gap-2" aria-live="polite">
                        <span class="text-[10px] font-extrabold text-[#142f72]">Current Selection</span>
                        <p x-show="selectionCount(activeLeg) === 0" class="text-[10px] text-slate-500">No seats selected</p>
                        <template x-for="selection in currentSelections(activeLeg)" :key="selection.passengerId">
                            <button
                                type="button"
                                data-current-selection
                                :aria-label="`Seat ${selection.label} for ${passengerLabels[selection.passengerId] || 'passenger'}`"
                                @click="activePassenger = Number(selection.passengerId)"
                                class="rounded-md border border-blue-700 bg-blue-600 px-2.5 py-1.5 text-[10px] font-bold text-white"
                            >
                                <span x-text="selection.label"></span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="seat-selection-workspace grid items-start gap-3 lg:grid-cols-[220px_minmax(0,1fr)_280px] xl:grid-cols-[240px_minmax(0,1fr)_300px]">
                    <aside class="lg:sticky lg:top-24 lg:self-start">
                        <section class="seat-map-panel rounded-xl border border-[#dce7f5] bg-white p-3 shadow-[0_12px_28px_rgba(30,64,175,0.07)]">
                            <h2 class="flex items-center gap-2 text-sm font-extrabold text-[#142f72]">
                                <svg class="h-5 w-5 shrink-0 text-blue-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <path d="M12 10.5a1 1 0 0 1 1 1V17a1 1 0 1 1-2 0v-5.5a1 1 0 0 1 1-1ZM12 7a1.25 1.25 0 1 1 0 2.5A1.25 1.25 0 0 1 12 7Z" fill="white"/>
                                </svg>
                                Seat Legend
                            </h2>
                            <ul class="mt-3 space-y-2.5">
                                <li class="flex items-center gap-3">
                                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-300 text-[#1e40af] shadow-[0_2px_3px_rgba(15,23,42,0.18)]" style="background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%)" aria-hidden="true">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor"><path d="M7 5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v7H7V5ZM5 10h14v5a2 2 0 0 1-2 2h-1v3h-2v-3h-4v3H8v-3H7a2 2 0 0 1-2-2v-5Z"/></svg>
                                    </span>
                                    <span class="text-sm font-semibold text-[#18315d]">Available</span>
                                </li>
                                <li class="flex items-center gap-3">
                                    <span class="flex h-8 w-9 shrink-0 items-center justify-center rounded-lg border border-blue-700 text-white shadow-[0_2px_3px_rgba(15,23,42,0.2)]" style="background: linear-gradient(180deg, #38bdf8 0%, #2563eb 100%)" aria-hidden="true">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 4 4L19 6"/></svg>
                                    </span>
                                    <span class="text-sm font-semibold text-[#18315d]">Selected</span>
                                </li>
                                <li class="flex items-center gap-3">
                                    <span class="flex h-8 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-400 text-slate-600 shadow-[0_2px_3px_rgba(15,23,42,0.2)]" style="background: linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%)" aria-hidden="true">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                    </span>
                                    <span class="text-sm font-semibold text-[#18315d]">Booked</span>
                                </li>
                                <li class="flex items-center gap-3">
                                    <span class="h-8 w-9 shrink-0 rounded-lg border border-blue-200 shadow-[0_2px_3px_rgba(15,23,42,0.12)]" style="background: repeating-linear-gradient(135deg, #dbeafe 0px, #dbeafe 5px, #bfdbfe 5px, #bfdbfe 10px)" aria-hidden="true"></span>
                                    <span class="text-sm font-semibold text-blue-800">Blocked<br>(Unavailable)</span>
                                </li>
                            </ul>
                        </section>
                    </aside>

                    <div class="min-w-0 space-y-4">
                        @foreach ($legs as $leg)
                            @php
                                $legMap = $seatMaps[$leg->getKey()];
                            @endphp
                            <section
                                x-show="Number(activeLeg) === {{ $leg->getKey() }}"
                                role="tabpanel"
                                class="seat-map-panel overflow-hidden rounded-xl border border-[#dce7f5] bg-white shadow-[0_12px_28px_rgba(30,64,175,0.07)]"
                            >
                                @if ($legMap['rows']->isEmpty())
                                    <p class="p-6 text-sm text-slate-500">No aircraft seats are configured for this flight.</p>
                                @else
                                    @php
                                        $seatColumns = collect($legMap['columns']);
                                        $seatColumnCount = $seatColumns->count();
                                        $isFirstClass = $legMap['is_first_class'];
                                        $isBusinessClass = $legMap['is_business_class'];
                                        $aisleAfter = $isFirstClass ? 2 : (int) ceil($seatColumnCount / 2);
                                        $seatGridColumns = $seatColumnCount <= 1
                                            ? "2rem repeat({$seatColumnCount}, 2.25rem)"
                                            : "2rem repeat({$aisleAfter}, 2.25rem) 1.5rem repeat(" . ($seatColumnCount - $aisleAfter) . ", 2.25rem)";
                                    @endphp
                                    <div class="max-h-[720px] overflow-auto p-3 sm:p-4 [&::-webkit-scrollbar]:hidden" style="scrollbar-width:none">
                                        <div class="seat-map-aircraft-shell relative isolate overflow-hidden rounded-[2rem] border border-blue-100 p-3 shadow-inner sm:p-4" style="background: radial-gradient(ellipse at 50% 4%, #ffffff 0%, #eff6ff 42%, #dbeafe 100%)">
                                            <div class="pointer-events-none absolute inset-x-0 top-[24%] h-[48%] opacity-70" style="clip-path: polygon(0 24%, 39% 0, 50% 30%, 61% 0, 100% 24%, 100% 70%, 58% 48%, 50% 100%, 42% 48%, 0 70%); background: linear-gradient(90deg, #dbeafe 0%, #bfdbfe 42%, #eff6ff 50%, #bfdbfe 58%, #dbeafe 100%)" aria-hidden="true"></div>
                                            <div class="relative z-10 mx-auto w-full max-w-[560px]">
                                                <header class="flex items-center justify-between gap-3 px-2 pb-3 text-[#142f72]">
                                                    <h3 class="flex items-center gap-2 text-sm font-extrabold">
                                                        <svg class="h-5 w-5 text-blue-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 3h3v7H6V5a2 2 0 0 1 1-2ZM5 11h14v4a2 2 0 0 1-2 2h-1v4h-2v-4h-4v4H8v-4H7a2 2 0 0 1-2-2v-4Z"/></svg>
                                                        Seat map
                                                    </h3>
                                                    <div class="flex flex-col items-center text-[10px] font-bold leading-tight text-blue-900">
                                                        <svg class="h-5 w-5 text-blue-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 14 7-7 7 7"/></svg>
                                                        <span>Front of Aircraft</span>
                                                    </div>
                                                </header>
                                                <div class="mx-auto w-full max-w-[520px] rounded-2xl border-x-[7px] border-y-[7px] border-blue-100/90 bg-white/65 px-3 pb-3 pt-5 sm:px-5">
                                                    <div class="mx-auto grid w-fit items-center justify-items-center gap-x-5 gap-y-3 px-2 py-1" style="grid-template-columns: {{ $seatGridColumns }}">
                                                <span aria-hidden="true"></span>
                                                @foreach ($seatColumns as $columnIndex => $column)
                                                    <span class="w-9 justify-self-center text-center text-[11px] font-extrabold uppercase text-[#142f72]">{{ $column }}</span>
                                                    @if ($seatColumnCount > 1 && $columnIndex + 1 === $aisleAfter)
                                                        <span aria-hidden="true"></span>
                                                    @endif
                                                @endforeach

                                                @foreach ($legMap['rows'] as $row)
                                                    <span class="bg-transparent text-center text-xs font-bold !text-[#142f72]">{{ $row['number'] }}</span>
                                                    @foreach ($seatColumns as $columnIndex => $column)
                                                        @php
                                                            $seatEntry = $row['seats']->first(fn ($entry) => $entry['column'] === $column);
                                                            $seat = $seatEntry['seat'] ?? null;
                                                        @endphp
                                                        @if ($seat)
                                                            @php
                                                                $seatLabel = $seat->aircraftSeat->seat_number;
                                                                $seatClassLabel = $seat->aircraftSeat->seatClass->label;
                                                                $seatTypeLabel = $seat->aircraftSeat->seatType?->label;
                                                                $seatClassColor = \App\Support\SeatClassColors::forKey($seat->aircraftSeat->seatClass?->key);
                                                                $seatIsBooked = $seat->status?->key === 'booked' || $seat->bookingSeats->isNotEmpty();
                                                                $seatStateLabel = $seat->customer_selectable
                                                                    ? 'Available'
                                                                    : ($seatIsBooked ? 'Booked' : 'Blocked (Unavailable)');
                                                            @endphp
                                                            <button
                                                                type="button"
                                                                @click="toggleSeat({{ $leg->getKey() }}, {{ $seat->getKey() }}, @js($seatLabel), @js($seat->customer_seat_prices))"
                                                                :disabled="{{ $seat->customer_selectable ? 'false' : 'true' }} || !hasPrice(@js($seat->customer_seat_prices)) || (seatTaken({{ $leg->getKey() }}, {{ $seat->getKey() }}) && !isSelected({{ $leg->getKey() }}, activePassenger, {{ $seat->getKey() }}))"
                                                                :aria-pressed="isSeatSelected({{ $leg->getKey() }}, {{ $seat->getKey() }})"
                                                                :aria-label="'Seat {{ $seatLabel }}, {{ $seatClassLabel }}{{ $seatTypeLabel ? ', '.$seatTypeLabel : '' }}. ' + (isSeatSelected({{ $leg->getKey() }}, {{ $seat->getKey() }}) ? 'Selected' : @js($seatStateLabel)) + '. {{ $booking->currency->value }} ' + (hasPrice(@js($seat->customer_seat_prices)) ? priceFor(@js($seat->customer_seat_prices)) : 'price unavailable')"
                                                                :title="'Seat {{ $seatLabel }} · {{ $seatClassLabel }}'"
                                                                :class="!{{ $seat->customer_selectable ? 'true' : 'false' }} ? 'cursor-not-allowed' : 'hover:border-blue-500'"
                                                                :style="isSeatSelected({{ $leg->getKey() }}, {{ $seat->getKey() }}) ? 'background: linear-gradient(180deg, #38bdf8 0%, #2563eb 100%); border-color: #1d4ed8; color: #ffffff' : ({{ $seat->customer_selectable ? 'true' : 'false' }} ? 'background: linear-gradient(180deg, #ffffff 0%, #f8fafc 100%); border-color: #cbd5e1; color: {{ $seatClassColor }}' : (@js($seatIsBooked) ? 'background: linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%); border-color: #94a3b8; color: #475569' : 'background: repeating-linear-gradient(135deg, #dbeafe 0px, #dbeafe 5px, #bfdbfe 5px, #bfdbfe 10px); border-color: #bfdbfe; color: #3b82f6'))"
                                                                class="mx-auto flex h-9 w-9 items-center justify-center rounded-lg border shadow-[0_2px_5px_rgba(15,23,42,0.1)] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 disabled:cursor-not-allowed"
                                                            >
                                                                <svg x-show="isSeatSelected({{ $leg->getKey() }}, {{ $seat->getKey() }})" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                                                <svg x-show="!isSeatSelected({{ $leg->getKey() }}, {{ $seat->getKey() }}) && @js($seatIsBooked)" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                                                                <svg x-show="!isSeatSelected({{ $leg->getKey() }}, {{ $seat->getKey() }}) && {{ $seat->customer_selectable ? 'true' : 'false' }}" class="h-4 w-4 translate-y-0.5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v7H7V5ZM5 10h14v5a2 2 0 0 1-2 2h-1v3h-2v-3h-4v3H8v-3H7a2 2 0 0 1-2-2v-5Z"/></svg>
                                                            </button>
                                                        @elseif ($isBusinessClass)
                                                            <button
                                                                type="button"
                                                                disabled
                                                                aria-label="Unavailable seat position"
                                                                style="background: repeating-linear-gradient(135deg, #dbeafe 0px, #dbeafe 5px, #bfdbfe 5px, #bfdbfe 10px); border-color: #bfdbfe; color: #3b82f6"
                                                                class="mx-auto flex h-9 w-9 cursor-not-allowed items-center justify-center rounded-lg border shadow-[0_2px_5px_rgba(15,23,42,0.1)]"
                                                            >
                                                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 5a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v7H7V5ZM5 10h14v5a2 2 0 0 1-2 2h-1v3h-2v-3h-4v3H8v-3H7a2 2 0 0 1-2-2v-5Z"/></svg>
                                                            </button>
                                                        @else
                                                            <span aria-hidden="true"></span>
                                                        @endif
                                                        @if ($seatColumnCount > 1 && $columnIndex + 1 === $aisleAfter)
                                                            <span aria-hidden="true"></span>
                                                        @endif
                                                    @endforeach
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
                                @endif
                            </section>
                        @endforeach
                    </div>

                    <aside class="lg:sticky lg:top-24 lg:self-start">
                        <section class="seat-map-panel rounded-xl border border-[#dce7f5] bg-white p-3 shadow-[0_12px_28px_rgba(30,64,175,0.07)]" aria-labelledby="seat-flight-summary-title">
                            <h2 id="seat-flight-summary-title" class="flex items-center gap-2 border-b border-blue-100 pb-2.5 text-sm font-extrabold text-[#142f72]">
                                <svg class="h-5 w-5 shrink-0 text-blue-600" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M21 3.5a1 1 0 0 0-1.1-.2L3.2 10.7a1 1 0 0 0 .1 1.9l6.3 2.1 2.1 6.3a1 1 0 0 0 1.9.1l7.4-16.7a1 1 0 0 0 0-.9ZM12.3 17.4l-1.2-3.6 6.1-6.1-8 5-3.6-1.2 12.1-5.3-5.4 12.2Z"/></svg>
                                Flight Summary
                            </h2>

                            <div class="divide-y divide-blue-100">
                                @foreach ($legs as $leg)
                                    @php
                                        $summaryFlight = $leg->flight;
                                        $summaryFare = $summaryFlight->fares->first();
                                        $isReturn = $leg->direction === 'return';
                                        $summaryAirlineMedia = $summaryFlight->airline->media->first();
                                        $summaryAirlineLogo = null;

                                        if ($summaryAirlineMedia && \Illuminate\Support\Facades\Storage::disk('private')->exists($summaryAirlineMedia->url)) {
                                            $summaryAirlineMimeType = $summaryAirlineMedia->mime_type
                                                ?: \Illuminate\Support\Facades\Storage::disk('private')->mimeType($summaryAirlineMedia->url)
                                                ?: 'application/octet-stream';
                                            $summaryAirlineLogo = 'data:'.$summaryAirlineMimeType.';base64,'.base64_encode(
                                                \Illuminate\Support\Facades\Storage::disk('private')->get($summaryAirlineMedia->url)
                                            );
                                        }
                                    @endphp
                                    <article class="py-2.5 first:pt-2.5 last:pb-0">
                                        <div class="flex items-center justify-between gap-3">
                                            <span class="rounded-full border border-blue-200 bg-blue-50 px-3 py-1.5 text-[10px] font-bold uppercase tracking-wide text-[#1265d8]">
                                                {{ $isReturn ? 'Return flight' : 'Outbound flight' }}
                                            </span>
                                            <span class="text-xs font-semibold text-slate-500">{{ $summaryFlight->departure_datetime->format('D, d M, Y') }}</span>
                                        </div>

                                        <div class="mt-4 flex items-center justify-between gap-2 text-sm font-extrabold text-[#142f72]">
                                            <span class="min-w-0 truncate">{{ $summaryFlight->departureAirport->airport_code }}</span>
                                            <svg class="h-4 w-5 shrink-0 text-blue-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg>
                                            <span class="min-w-0 truncate text-right">{{ $summaryFlight->arrivalAirport->airport_code }}</span>
                                        </div>

                                        <div class="mt-3 flex items-center gap-3">
                                            @if ($summaryAirlineLogo)
                                                <img
                                                    src="{{ $summaryAirlineLogo }}"
                                                    alt="{{ $summaryFlight->airline->name }} logo"
                                                    class="h-11 w-11 shrink-0 rounded-2xl border border-blue-100 bg-white object-contain p-1"
                                                >
                                            @else
                                                <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-sm font-extrabold text-[#0757b9]">
                                                    {{ $summaryFlight->airline->airline_code }}
                                                </span>
                                            @endif
                                            <div class="min-w-0">
                                                <p class="truncate text-sm font-bold text-slate-900">{{ $summaryFlight->airline->name }}</p>
                                                <p class="mt-0.5 text-xs leading-5 text-slate-500">Flight {{ $summaryFlight->flight_number }}</p>
                                                <div class="text-xs leading-5 text-slate-500">
                                                    <p>Cabin baggage: {{ rtrim(rtrim(number_format((float) ($summaryFare?->cabin_baggage_kg ?? 7), 2), '0'), '.') }} kg</p>
                                                    <p>Checked baggage: {{ rtrim(rtrim(number_format((float) ($summaryFare?->checked_baggage_kg ?? 20), 2), '0'), '.') }} kg</p>
                                                    <p>Seat: <span x-text="seatsSummary({{ $leg->getKey() }}) || 'Not selected'"></span></p>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="mt-4 grid grid-cols-[auto_minmax(72px,1fr)_auto] items-center gap-2">
                                            <div class="min-w-0">
                                                <p class="text-xl font-extrabold leading-none tracking-tight text-slate-900">{{ $summaryFlight->departure_datetime->format('H:i') }}</p>
                                                <p class="mt-2 text-xs font-bold text-[#0b315f]">{{ $summaryFlight->departureAirport->airport_code }}</p>
                                            </div>
                                            <div class="flex flex-col items-center">
                                                <span class="mb-2 whitespace-nowrap text-[10px] font-semibold text-slate-500">{{ $summaryFlight->duration_label }}</span>
                                                <div class="flex w-full items-center">
                                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#1265d8]"></span>
                                                    <span class="h-px flex-1 bg-sky-300"></span>
                                                    <svg class="h-4 w-4 shrink-0 text-[#1265d8]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="m3 12 8-2 8-7 2 2-6 8 2 8-2 1-5-7-5-1z"/></svg>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <p class="text-xl font-extrabold leading-none tracking-tight text-slate-900">{{ $summaryFlight->arrival_datetime->format('H:i') }}</p>
                                                <p class="mt-2 text-xs font-bold text-[#0b315f]">{{ $summaryFlight->arrivalAirport->airport_code }}</p>
                                            </div>
                                        </div>

                                        <div class="mt-5 flex items-center justify-between gap-3 rounded-2xl bg-blue-50 px-3 py-3">
                                            <div class="min-w-0">
                                                <p class="flex items-center gap-1.5 text-[10px] font-semibold text-[#1265d8]">
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M7 3h3v7H6V5a2 2 0 0 1 1-2ZM5 11h14v4a2 2 0 0 1-2 2h-1v4h-2v-4h-4v4H8v-4H7a2 2 0 0 1-2-2v-4Z"/></svg>
                                                    Cabin Class
                                                </p>
                                                <p class="mt-0.5 text-xs font-bold text-slate-700">{{ $summaryFare?->seatClass?->label ?? $summaryFare?->seatClass?->value ?? 'Standard' }}</p>
                                            </div>
                                            <div class="min-w-0 text-right">
                                                <p class="text-[10px] font-semibold text-[#1265d8]">Fare per Passenger</p>
                                                <p class="mt-0.5 text-sm font-extrabold text-[#1265d8]">
                                                    {{ $summaryFare?->currency?->value ?? '' }}
                                                    {{ $summaryFare ? number_format((float) $summaryFare->total_fare, 2) : 'Unavailable' }}
                                                </p>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        </section>
                    </aside>
                </div>

                <footer class="flex flex-wrap items-center justify-between gap-4 border-t border-slate-100 px-5 py-4 sm:px-6">
                    <p class="text-[11px] text-slate-500">Select one seat for each passenger on every itinerary leg. Your fare is not charged again for an included seat class.</p>
                    <button
                        type="submit"
                        :disabled="!allSeatsSelected()"
                        class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#1265d8] px-6 text-[11px] font-extrabold tracking-widest text-white shadow-lg shadow-blue-900/10 transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2"
                        :class="!allSeatsSelected() ? 'cursor-not-allowed opacity-60' : ''"
                    >SAVE SEATS &amp; CONTINUE</button>
                </footer>
            </article>
        </div>
    </section>
</form>
@endsection
