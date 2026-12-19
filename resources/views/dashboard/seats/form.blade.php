@extends('layouts.admin-dashboard')

@php
    $editing = $layout !== null;
@endphp

@section('title', $editing ? 'Edit Seat Layout' : 'Add Seat Layout')

@section('content')
@php
    $defaultCabin = $cabins->first(fn ($cabin) => (string) $cabin->key === 'economy');
    $defaultCabins = $defaultCabin !== null ? [(string) $defaultCabin->id] : [];
    $economyCabinId = $defaultCabin !== null ? (string) $defaultCabin->id : '';
    $economyDefaultSeatCount = old('total_seats') !== null
        ? (int) old('total_seats')
        : (!$editing ? 180 : null);
    $premiumEconomyCabin = $cabins->first(fn ($cabin) => (string) $cabin->key === 'premium-economy');
    $premiumEconomyCabinId = $premiumEconomyCabin !== null ? (string) $premiumEconomyCabin->id : '';
    $businessCabin = $cabins->first(fn ($cabin) => (string) $cabin->key === 'business');
    $businessCabinId = $businessCabin !== null ? (string) $businessCabin->id : '';
    $firstCabin = $cabins->first(fn ($cabin) => (string) $cabin->key === 'first');
    $firstCabinId = $firstCabin !== null ? (string) $firstCabin->id : '';
    $selectedCabins = array_map('strval', old('cabins', $layout['cabin_ids'] ?? $defaultCabins));
    $seatCounts = array_count_values($layout['seat_map'] ?? []);
    $initialCounts = [];

    foreach ($cabins as $cabin) {
        $cabinLabel = $cabin->label ?: $cabin->value;
        $initialCounts[(string) $cabin->id] = (int) ($seatCounts[$cabinLabel] ?? 0);
    }

    if (!$editing) {
        foreach ($initialCounts as $cabinId => $count) {
            $initialCounts[$cabinId] = 0;
        }

        if ($defaultCabin !== null && in_array((string) $defaultCabin->id, $selectedCabins, true)) {
            $initialCounts[(string) $defaultCabin->id] = old('total_seats') !== null
                ? (int) old('total_seats')
                : 180;
        }

        if ($firstCabin !== null) {
            $initialCounts[(string) $firstCabin->id] = 15;
        }

        if ($premiumEconomyCabin !== null) {
            $initialCounts[(string) $premiumEconomyCabin->id] = 25;
        }

        if ($businessCabin !== null) {
            $initialCounts[(string) $businessCabin->id] = 20;
        }
    }
@endphp
<section class="space-y-5" aria-labelledby="seat-form-heading">
    @include('dashboard.seats.partials.navigation')

    <header class="flex items-center gap-4">
        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-gradient-to-br from-blue-600 to-blue-500 text-white shadow-lg shadow-blue-500/20">
            <x-icon name="seat" class="h-7 w-7" />
        </span>
        <div>
            <h1 id="seat-form-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">{{ $editing ? 'Edit Seat Layout' : 'Add Seat Layout' }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $editing ? 'Update the aircraft layout details.' : 'Create a professional seat layout for your aircraft.' }}</p>
        </div>
    </header>

    <form
        method="POST"
        action="{{ $editing ? route('role.seats.update', ['layout' => $layout['id']]) : route('role.seats.store') }}"
        x-data="{
            selectedCabins: @js($selectedCabins),
            counts: @js($initialCounts),
            economyCabinId: @js($economyCabinId),
            economyDefaultSeatCount: @js($economyDefaultSeatCount),
            premiumEconomyCabinId: @js($premiumEconomyCabinId),
            businessCabinId: @js($businessCabinId),
            firstCabinId: @js($firstCabinId),
            currentCabins: @js(array_map('intval', $layout['cabin_ids'] ?? [])),
            currentAircraftId: @js((string) ($layout['aircraft_id'] ?? '')),
            existingCabinCombinations: @js($existingCabinCombinations),
            duplicateMessage: '',
            ensureExclusiveSelection() {
                if (this.selectedCabins.length > 1) {
                    this.selectedCabins = [this.selectedCabins[0]];
                }

                if (this.selectedCabins.length === 1) {
                    const selectedCabinId = this.selectedCabins[0];
                    Object.keys(this.counts).forEach(cabinId => {
                        if (cabinId !== selectedCabinId) this.counts[cabinId] = 0;
                    });
                }
            },
            cabinDisabled(cabinId) {
                return this.selectedCabins.length === 1
                    && !this.selectedCabins.includes(String(cabinId));
            },
            ensureEconomyDefault() {
                if (
                    this.economyCabinId !== ''
                    && this.economyDefaultSeatCount !== null
                    && this.selectedCabins.includes(this.economyCabinId)
                ) {
                    this.counts[this.economyCabinId] = this.economyDefaultSeatCount;
                }
            },
            ensurePremiumEconomyDefault() {
                if (
                    this.premiumEconomyCabinId !== ''
                    && this.selectedCabins.includes(this.premiumEconomyCabinId)
                ) {
                    this.counts[this.premiumEconomyCabinId] = 25;
                }
            },
            ensureBusinessDefault() {
                if (
                    this.businessCabinId !== ''
                    && this.selectedCabins.includes(this.businessCabinId)
                ) {
                    this.counts[this.businessCabinId] = 20;
                }
            },
            ensureFirstDefault() {
                if (
                    this.firstCabinId !== ''
                    && this.selectedCabins.includes(this.firstCabinId)
                ) {
                    this.counts[this.firstCabinId] = 15;
                }
            },
            handleCabinChange(cabinId, cabinKey, checked) {
                cabinId = String(cabinId);

                if (checked) {
                    this.selectedCabins = [cabinId];
                    if (cabinKey === 'premium-economy') this.counts[cabinId] = 25;
                    if (cabinKey === 'business') this.counts[cabinId] = 20;
                    if (cabinKey === 'first') this.counts[cabinId] = 15;
                } else {
                    this.selectedCabins = [];
                    this.counts[cabinId] = 0;
                }

                this.ensureExclusiveSelection();
                this.validateDuplicate();
            },
            changeSeatCount(cabinId, delta) {
                cabinId = String(cabinId);
                if (!this.selectedCabins.includes(cabinId)) return;

                this.counts[cabinId] = Math.max(0, Number(this.counts[cabinId] || 0) + delta);
            },
            totalSeats() {
                return this.selectedCabins.reduce(
                    (total, cabinId) => total + Number(this.counts[cabinId] || 0),
                    0
                );
            },
            validateDuplicate() {
                const aircraftId = String(this.$refs.aircraft.value);
                const selected = this.selectedCabins.map(String);
                const current = this.currentCabins.map(String);
                const candidates = aircraftId === this.currentAircraftId
                    ? selected.filter(cabinId => !current.includes(cabinId))
                    : selected;
                const existing = (this.existingCabinCombinations[aircraftId] || []).map(String);

                if (candidates.some(cabinId => existing.includes(cabinId))) {
                    this.duplicateMessage = 'A seat layout already exists for this airline, aircraft, and cabin class.';
                    return false;
                }

                this.duplicateMessage = '';
                return true;
            }
        }"
        x-init="ensureExclusiveSelection(); ensureEconomyDefault(); ensurePremiumEconomyDefault(); ensureBusinessDefault(); ensureFirstDefault(); $watch('selectedCabins', () => { ensureExclusiveSelection(); ensureEconomyDefault(); ensurePremiumEconomyDefault(); ensureBusinessDefault(); ensureFirstDefault(); })"
        @submit="if (!validateDuplicate()) $event.preventDefault()"
        class="space-y-6 rounded-2xl border border-slate-200/80 bg-white p-4 shadow-[0_20px_60px_-35px_rgba(15,23,42,0.35)] sm:p-6"
    >
        @csrf
        @if ($editing) @method('PUT') @endif
        <input type="hidden" name="total_seats" x-bind:value="totalSeats()">

        <div class="grid gap-5 lg:grid-cols-[minmax(0,1.35fr)_minmax(240px,.65fr)]">
            <section class="rounded-2xl border border-slate-200 bg-slate-50/50 p-5">
                <header class="mb-5 flex items-center gap-3">
                    <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-blue-100 text-blue-700">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5" aria-hidden="true"><path d="M4 5h16M4 12h16M4 19h16"/><path d="M8 3v4M16 10v4M12 17v4"/></svg>
                    </span>
                    <div>
                        <h2 class="font-bold text-[#18315d]">Layout Details</h2>
                        <p class="text-xs text-slate-500">Define the aircraft and layout information.</p>
                    </div>
                </header>
                <div class="grid gap-4 sm:grid-cols-2">
                    <label class="text-sm font-semibold text-slate-700">Aircraft <span class="text-rose-600">*</span>
                        <select name="aircraft_id" x-ref="aircraft" @change="validateDuplicate()" required class="mt-2 min-h-11 w-full rounded-xl border-slate-200 bg-white px-3 text-sm font-normal shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100">
                            <option value="">Select aircraft</option>
                            @foreach ($aircraft as $aircraftOption)
                                <option value="{{ $aircraftOption->id }}" @selected((string) old('aircraft_id', $layout['aircraft_id'] ?? '') === (string) $aircraftOption->id)>{{ $aircraftOption->aircraft_code }} — {{ $aircraftOption->model }} ({{ $aircraftOption->airline?->name }})</option>
                            @endforeach
                        </select>
                    </label>
                    <label class="text-sm font-semibold text-slate-700">Layout Name <span class="text-rose-600">*</span>
                        <input name="layout_name" value="{{ old('layout_name', $layout['layout_name'] ?? '') }}" required maxlength="120" class="mt-2 min-h-11 w-full rounded-xl border-slate-200 bg-white px-3 text-sm font-normal shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100" placeholder="e.g. A320 Standard">
                    </label>
                    <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Status
                        <select name="status" class="mt-2 min-h-11 w-full rounded-xl border-slate-200 bg-white px-3 text-sm font-normal shadow-sm outline-none transition focus:border-blue-500 focus:ring-4 focus:ring-blue-100 sm:max-w-xs">
                            @foreach (['Active', 'Inactive'] as $status)
                                <option value="{{ $status }}" @selected(old('status', $layout['status'] ?? 'Active') === $status)>{{ $status }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
            </section>
            <aside class="relative flex min-h-64 flex-col items-center justify-center overflow-hidden rounded-2xl border border-blue-100 bg-gradient-to-br from-[#edf6ff] via-white to-[#dcecff] p-6 text-center">
                <span class="absolute -right-10 -top-10 h-28 w-28 rounded-full bg-blue-200/40"></span>
                <span class="absolute -bottom-12 -left-12 h-32 w-32 rounded-full bg-indigo-200/30"></span>
                <span class="relative flex h-20 w-20 items-center justify-center rounded-2xl bg-white text-blue-600 shadow-lg shadow-blue-200/60"><x-icon name="plane" class="h-11 w-11" /></span>
                <p class="relative mt-4 text-base font-bold text-[#18315d]">Seat Layout Preview</p>
                <p class="relative mt-1 max-w-xs text-sm leading-6 text-slate-500">Configure the cabin classes below, then continue to the seat map designer.</p>
            </aside>
        </div>

        <fieldset class="rounded-2xl border border-blue-100 bg-gradient-to-b from-white to-blue-50/40 p-4 sm:p-5">
            <legend class="sr-only">Cabin Classes</legend>
            <div class="flex items-center gap-3">
                <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-blue-600 to-blue-500 text-white shadow-md shadow-blue-500/20">
                    <x-icon name="seat" class="h-6 w-6" />
                </span>
                <div>
                    <h2 class="text-lg font-bold tracking-tight text-[#122b56]">Cabin Class Configuration</h2>
                    <p class="mt-0.5 text-xs text-slate-500">Choose the available cabin classes and set their seat counts.</p>
                </div>
            </div>

            <div class="mt-4 grid gap-3 md:grid-cols-2">
                @foreach ($cabins as $cabin)
                    @php
                        $cabinKey = (string) $cabin->key;
                        $cabinLabel = $cabin->label ?: $cabin->value;
                        $cabinDescriptions = [
                            'economy' => 'Standard economy seating for most passengers.',
                            'premium-economy' => 'More comfort for your journey.',
                            'business' => 'Premium business seating.',
                            'first' => 'The ultimate travel experience.',
                        ];
                        $cabinDescription = $cabinDescriptions[$cabinKey] ?? 'Configure seats for this cabin class.';
                    @endphp
                    <label
                        :class="cabinDisabled('{{ $cabin->id }}')
                            ? 'pointer-events-none opacity-60 cursor-not-allowed border-slate-200 bg-slate-50'
                            : (selectedCabins.includes('{{ $cabin->id }}')
                                ? 'border-blue-500 bg-blue-50/90 shadow-[0_8px_24px_rgba(37,99,235,0.12)]'
                                : 'border-slate-200 bg-white hover:border-blue-300 hover:shadow-sm')"
                        :aria-disabled="cabinDisabled('{{ $cabin->id }}')"
                        @click="if (cabinDisabled('{{ $cabin->id }}')) $event.preventDefault()"
                        class="flex flex-wrap items-center gap-3 rounded-xl border p-3 transition duration-200"
                    >
                        <input
                            type="checkbox"
                            name="cabins[]"
                            value="{{ $cabin->id }}"
                            x-model="selectedCabins"
                            @change="handleCabinChange('{{ $cabin->id }}', '{{ $cabinKey }}', $event.target.checked)"
                            :disabled="cabinDisabled('{{ $cabin->id }}')"
                            class="h-5 w-5 rounded-md border-slate-300 text-blue-600 focus:ring-blue-500"
                        >
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-blue-100 text-blue-700">
                            <x-icon name="seat" class="h-6 w-6" />
                        </span>
                        <span class="min-w-[150px] flex-1">
                            <span class="block text-sm font-bold text-[#18315d]">{{ $cabinLabel }}</span>
                            <span class="mt-0.5 block text-xs leading-4 text-slate-500">{{ $cabinDescription }}</span>
                        </span>
                        @if (in_array($cabinKey, ['economy', 'premium-economy', 'business', 'first'], true))
                            <span class="ml-auto flex h-8 min-w-16 items-center justify-center rounded-lg border border-blue-100 bg-blue-50 px-3 text-sm font-bold text-[#18315d]">
                                <span x-text="counts['{{ $cabin->id }}']">{{ $initialCounts[(string) $cabin->id] }}</span>
                            </span>
                        @else
                            <span class="ml-auto flex items-center gap-1 rounded-lg border border-blue-100 bg-white p-1 shadow-sm" @click.stop>
                                <button
                                    type="button"
                                    @click="changeSeatCount('{{ $cabin->id }}', -1)"
                                    :disabled="!selectedCabins.includes('{{ $cabin->id }}')"
                                    class="flex h-7 w-7 items-center justify-center rounded-md text-base font-bold text-blue-600 disabled:cursor-not-allowed disabled:text-slate-300"
                                    aria-label="Decrease {{ $cabinLabel }} seats"
                                >−</button>
                                <input
                                    type="number"
                                    min="0"
                                    max="600"
                                    x-model.number="counts['{{ $cabin->id }}']"
                                    @change="ensureExclusiveSelection()"
                                    :disabled="!selectedCabins.includes('{{ $cabin->id }}')"
                                    class="h-8 w-14 rounded-md border-0 bg-blue-50 text-center text-sm font-bold text-[#18315d] focus:ring-blue-500 disabled:text-slate-400"
                                    aria-label="{{ $cabinLabel }} seat count"
                                >
                                <button
                                    type="button"
                                    @click="changeSeatCount('{{ $cabin->id }}', 1)"
                                    :disabled="!selectedCabins.includes('{{ $cabin->id }}')"
                                    class="flex h-7 w-7 items-center justify-center rounded-md text-base font-bold text-blue-600 disabled:cursor-not-allowed disabled:text-slate-300"
                                    aria-label="Increase {{ $cabinLabel }} seats"
                                >+</button>
                            </span>
                        @endif
                    </label>
                @endforeach
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-blue-100 bg-gradient-to-r from-blue-50 to-indigo-50 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-white text-blue-600 shadow-sm">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-6 w-6" aria-hidden="true">
                            <rect x="4" y="2" width="16" height="20" rx="2"/><path d="M8 6h2m4 0h2M8 10h2m4 0h2M8 14h2m4 0h2M8 18h2m4 0h2"/>
                        </svg>
                    </span>
                    <div>
                        <p class="font-bold text-[#18315d]">Total Configured Seats</p>
                        <p class="text-sm text-slate-500">Total seats selected from the cabin classes above.</p>
                    </div>
                </div>
                <p class="text-3xl font-extrabold text-blue-600"><span x-text="totalSeats()">0</span> <span class="text-base">Seats</span></p>
            </div>
        </fieldset>

        <p
            x-show="duplicateMessage"
            x-text="duplicateMessage"
            role="alert"
            class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-700"
        ></p>

        <div class="flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ $editing ? route('role.seats.show', ['layout' => $layout['id']]) : route('role.seats.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-full border border-slate-300 px-6 text-sm font-semibold text-slate-700 hover:border-blue-400 hover:bg-blue-50">Cancel</a>
            @if ($editing)
                <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-blue-600 px-6 text-sm font-semibold text-white shadow-md shadow-blue-500/20 hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Save Layout</button>
            @else
                <button type="submit" class="inline-flex min-h-11 items-center gap-2 rounded-full bg-blue-600 px-6 text-sm font-semibold text-white shadow-md shadow-blue-500/20 hover:bg-blue-700">Next: Design Seat Map <x-icon name="arrow-right" class="h-4 w-4" /></button>
            @endif
        </div>
    </form>
</section>
@endsection
