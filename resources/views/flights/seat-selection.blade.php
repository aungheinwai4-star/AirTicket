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
        <div class="flex flex-wrap items-center justify-between gap-3 bg-[#0b347b] px-5 py-3.5 text-xs font-semibold text-white sm:px-8 lg:px-16">
            <p>Booking {{ $booking->booking_reference }} <span class="px-1">•</span> {{ $passengers->count() }} {{ \Illuminate\Support\Str::plural('passenger', $passengers->count()) }}</p>
            <p>{{ $booking->currency->value }} <span class="px-1">•</span> Total fare {{ number_format((float) $booking->total_amount, 2) }}</p>
        </div>
        <div class="px-5 py-5 sm:px-8 lg:px-16">
            @if (session('status'))
                <p role="status" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</p>
            @endif
            @if ($errors->any())
                <div role="alert" class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif

            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h1 class="text-2xl font-extrabold text-[#0b315f] sm:text-3xl">Select your seats</h1>
                    <p class="mt-1 text-xs text-slate-500">Select exactly {{ $passengers->count() }} seats for each itinerary leg. Selected seats are held for 15 minutes.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="min-h-[calc(100vh-250px)] bg-[#eff6fc] px-4 pb-12 pt-5 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-[1180px] space-y-5">
            <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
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

                <div class="grid gap-5 p-4 sm:p-5 lg:grid-cols-[280px_minmax(0,1fr)]">
                    <aside class="space-y-4">
                        <section class="rounded-xl border border-blue-100 bg-gradient-to-br from-white to-blue-50/50 p-4">
                            <h2 class="text-[10px] font-extrabold uppercase tracking-wide text-slate-500">Assigning seat to</h2>
                            <div class="mt-3 flex flex-wrap gap-2">
                                @foreach ($passengers as $passenger)
                                    <button
                                        type="button"
                                        @click="activePassenger = {{ $passenger->getKey() }}"
                                        :aria-pressed="Number(activePassenger) === {{ $passenger->getKey() }}"
                                        :class="Number(activePassenger) === {{ $passenger->getKey() }} ? 'border-blue-700 bg-blue-600 text-white ring-2 ring-blue-200' : 'border-blue-300 bg-blue-50 text-blue-800'"
                                        class="rounded-lg border px-2.5 py-2 text-[10px] font-semibold transition"
                                    >
                                        {{ $passenger->first_name ?: $passenger->last_name }}
                                        {{ $passenger->first_name ? $passenger->last_name : '' }}
                                    </button>
                                @endforeach
                            </div>
                            <div class="mt-4">
                                <h2 class="text-[10px] font-extrabold uppercase tracking-wide text-slate-500">Current selection</h2>
                                <div class="mt-2 space-y-2" aria-live="polite">
                                    <p
                                        x-show="selectionCount(activeLeg) === 0"
                                        class="rounded-lg border border-dashed border-blue-200 px-3 py-2 text-[10px] text-slate-500"
                                    >No seats selected</p>
                                    <template x-for="selection in currentSelections(activeLeg)" :key="selection.passengerId">
                                        <button
                                            type="button"
                                            data-current-selection
                                            :aria-label="`Seat ${selection.label} for ${passengerLabels[selection.passengerId] || 'passenger'}`"
                                            @click="activePassenger = Number(selection.passengerId)"
                                            :class="Number(activePassenger) === Number(selection.passengerId) ? 'ring-2 ring-blue-200' : ''"
                                            class="flex w-full items-center justify-center rounded-lg border border-blue-700 bg-blue-600 px-3 py-2 text-center text-white transition"
                                        >
                                            <span
                                                class="text-xs font-bold text-white"
                                                x-text="selection.label"
                                            ></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </section>

                        <section class="rounded-xl border border-slate-200 bg-white p-4">
                            <h2 class="text-[11px] font-extrabold uppercase tracking-wide text-slate-800">Seat prices</h2>
                            <p class="mt-2 text-[11px] leading-5 text-slate-600">
                                Prices are calculated from the active fare for each seat class. Any amount shown is the upgrade above your booked fare.
                            </p>
                            <p class="mt-3 rounded-lg bg-slate-50 px-3 py-2 text-[10px] font-semibold text-slate-600">
                                {{ $booking->currency->value }} {{ $booking->currency->label }}
                            </p>
                        </section>
                    </aside>

                    <div class="min-w-0 space-y-4">
                        @foreach ($legs as $leg)
                            @php
                                $legMap = $seatMaps[$leg->getKey()];
                                $flight = $leg->flight;
                            @endphp
                            <section
                                x-show="Number(activeLeg) === {{ $leg->getKey() }}"
                                role="tabpanel"
                                class="overflow-hidden rounded-xl border border-slate-200 bg-white"
                            >
                                <header class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 bg-gradient-to-r from-white to-blue-50/50 px-4 py-3.5 sm:px-5">
                                    <div>
                                        <p class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">{{ ucfirst($leg->direction) }} flight</p>
                                        <h2 class="mt-1 text-sm font-bold text-slate-900">
                                            {{ $flight->departureAirport->airport_code }}
                                            <span class="px-1 text-[#1265d8]">✈</span>
                                            {{ $flight->arrivalAirport->airport_code }}
                                        </h2>
                                        <p class="mt-1 text-[11px] text-slate-500">
                                            {{ $flight->flight_number }} · {{ $flight->airline->name }} · {{ $flight->departure_datetime->format('d M Y, H:i') }}
                                        </p>
                                    </div>
                                    <span class="rounded-full border border-blue-100 bg-blue-50 px-3 py-1.5 text-[10px] font-extrabold uppercase tracking-wide text-blue-800">
                                        {{ $flight->departureAirport->airport_code }} – {{ $flight->arrivalAirport->airport_code }}
                                    </span>
                                </header>

                                @if ($legMap['rows']->isEmpty())
                                    <p class="p-5 text-sm text-slate-500">No aircraft seats are configured for this flight.</p>
                                @else
                                    <div class="max-h-[560px] space-y-3 overflow-auto p-4 sm:p-5">
                                        <h3 class="text-sm font-bold text-slate-900">Seat map</h3>
                                        @foreach ($legMap['rows'] as $row)
                                            <div class="flex flex-wrap items-center gap-2 rounded-lg border border-slate-100 bg-slate-50/50 p-3">
                                                <span class="w-8 shrink-0 text-center text-xs font-semibold text-slate-500">{{ $row['number'] }}</span>
                                                @foreach ($row['seats'] as $seat)
                                                    @php
                                                        $seatLabel = $seat->aircraftSeat->seat_number;
                                                        $seatClassLabel = $seat->aircraftSeat->seatClass->label;
                                                        $seatTypeLabel = $seat->aircraftSeat->seatType?->label;
                                                    @endphp
                                                    <button
                                                        type="button"
                                                        @click="toggleSeat({{ $leg->getKey() }}, {{ $seat->getKey() }}, @js($seatLabel), @js($seat->customer_seat_prices))"
                                                        :disabled="{{ $seat->customer_selectable ? 'false' : 'true' }} || !hasPrice(@js($seat->customer_seat_prices)) || (seatTaken({{ $leg->getKey() }}, {{ $seat->getKey() }}) && !isSelected({{ $leg->getKey() }}, activePassenger, {{ $seat->getKey() }}))"
                                                        :aria-pressed="isSeatSelected({{ $leg->getKey() }}, {{ $seat->getKey() }})"
                                                        :class="isSeatSelected({{ $leg->getKey() }}, {{ $seat->getKey() }}) ? 'border-blue-700 bg-blue-600 text-white' : ({{ $seat->customer_selectable ? 'true' : 'false' }} ? 'border-emerald-200 bg-emerald-50 text-slate-800 hover:border-emerald-500' : 'cursor-not-allowed border-slate-200 bg-slate-100 text-slate-400')"
                                                        class="flex min-w-[78px] flex-col items-center rounded-lg border px-2 py-2 text-[10px] font-semibold transition"
                                                        aria-label="Seat {{ $seatLabel }}, {{ $seatClassLabel }}{{ $seatTypeLabel ? ', '.$seatTypeLabel : '' }}"
                                                    >
                                                        <span>{{ $seatLabel }}</span>
                                                        <span class="mt-0.5 text-[9px] font-medium opacity-80">{{ $seatClassLabel }}</span>
                                                        <span class="mt-0.5 text-[9px] font-medium opacity-80">{{ $seatTypeLabel ?: 'Seat' }}</span>
                                                        <span class="mt-1 text-[9px] font-bold">
                                                            {{ $booking->currency->value }}
                                                            <span x-text="hasPrice(@js($seat->customer_seat_prices)) ? priceFor(@js($seat->customer_seat_prices)) : '—'"></span>
                                                        </span>
                                                    </button>
                                                @endforeach
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </section>
                        @endforeach
                    </div>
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
