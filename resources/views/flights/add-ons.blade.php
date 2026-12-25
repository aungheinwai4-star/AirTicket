@extends('layouts.public')

@section('title', 'Add-ons')

@section('content')
@php
    $selectedAddOns = [];
    foreach ($booking['passengers'] as $passenger) {
        $selectedAddOns[$passenger['id']] = collect($passenger['addons'])->mapWithKeys(fn ($addon) => [$addon['id'] => true])->all();
    }
    $mealAddonIds = collect($addonsByPassenger)->mapWithKeys(fn ($items, $passengerId) => [
        $passengerId => collect($items)
            ->filter(fn ($addon) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::slug($addon['type']), 'meal'))
            ->pluck('id')
            ->values()
            ->all(),
    ])->all();
@endphp
<div x-data="{
    privilegesOpen: false,
    selected: @js($selectedAddOns),
    prices: @js(collect($addonsByPassenger)->map(fn ($items) => collect($items)->mapWithKeys(fn ($item) => [$item['id'] => $item['price']])->all())),
    mealAddonIds: @js($mealAddonIds),
    total() {
        return Object.entries(this.selected).reduce((sum, [passengerId, items]) => sum + Object.entries(items || {}).reduce((passengerTotal, [addonId, checked]) => passengerTotal + (checked ? Number(this.prices[passengerId]?.[addonId] || 0) : 0), 0), 0);
    },
    hasSelected(passengerId) {
        return Object.values(this.selected[passengerId] || {}).some(Boolean);
    },
    scrollAddonOptions(direction, event) {
        const track = event.currentTarget.parentElement.querySelector('[data-addon-track]');
        const card = track?.firstElementChild;
        if (!track || !card) return;

        const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
        track.scrollBy({ left: direction * (card.getBoundingClientRect().width + gap), behavior: 'smooth' });
    },
    chooseMeal(passengerId, addonId) {
        const passengerSelections = this.selected[passengerId] || {};
        (this.mealAddonIds[passengerId] || []).forEach(id => delete passengerSelections[id]);
        if (addonId) passengerSelections[addonId] = true;
        this.selected[passengerId] = passengerSelections;
        this.mealChoices[passengerId] = addonId ? String(addonId) : '';
    }
}" class="min-h-full bg-[#edf4ff]">
    <div
        data-seat-hold-countdown
        data-hold-expires-at="{{ $booking['seatHoldExpiresAt'] ?? '' }}"
        data-expired-url="{{ route('flights.seat-hold-expired', $booking['bookingQuery'] + ['seat_hold_expired' => 1], false) }}"
        data-seat-selection-url="{{ route('flights.seats', $booking['bookingQuery'] + ['seat_hold_expired' => 1], false) }}"
        class="mx-auto mt-5 flex max-w-[1440px] justify-end sm:mx-6 lg:mx-8"
        style="display:none!important"
        hidden
    >
        <p data-seat-hold-message aria-live="polite" class="sr-only">Complete your booking before the countdown ends.</p>
        <time data-seat-hold-time aria-live="off" aria-label="Seat hold time remaining" class="inline-flex min-w-[5.5rem] items-center justify-center rounded-lg border border-blue-200 bg-blue-50 px-3 py-1.5 font-mono text-xl font-bold tracking-wider tabular-nums text-[#0b347b] shadow-sm">10:00</time>
    </div>
    <x-seat-hold-expiration-modal />
    <form method="POST" action="{{ route('flights.add-ons.store', $booking['bookingQuery']) }}">
        @csrf
        <input type="hidden" name="booking_id" value="{{ $booking['id'] }}">
        <main class="px-4 py-6 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-[1440px]">
                <div class="mb-5 flex items-center justify-between gap-4">
                    <a href="{{ route('flights.seats', $booking['bookingQuery']) }}" class="inline-flex items-center gap-2 text-sm font-bold text-[#1265d8] hover:underline"><span aria-hidden="true">‹</span> Back to seats</a>
                    <button type="submit" name="skip_addons" value="1" class="inline-flex items-center gap-2 text-sm font-bold text-[#1265d8] hover:underline">Skip this step <span aria-hidden="true">›</span></button>
                </div>
                @error('addons')
                    <p role="alert" class="mb-5 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</p>
                @enderror
                <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_320px] xl:grid-cols-[minmax(0,1fr)_360px]">
                    <div class="min-w-0">
                        <header class="mb-5 flex flex-wrap items-center justify-between gap-3 px-1">
                            <div>
                                <h1 class="text-2xl font-extrabold tracking-tight text-[#0b2470] sm:text-3xl">Choose your add-ons</h1>
                            </div>
                            <button type="button" @click="privilegesOpen = !privilegesOpen" :aria-expanded="privilegesOpen" class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-blue-200 bg-white px-4 text-sm font-bold text-[#1265d8] transition hover:bg-blue-50">Travel benefits</button>
                        </header>
                        <div x-cloak x-show="privilegesOpen" x-transition class="mb-4 rounded-2xl border border-blue-100 bg-blue-50 px-5 py-4 text-sm text-[#0b347b]" role="status">Customize your journey with optional services available for this flight.</div>
                        <section class="mb-5 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_8px_24px_rgba(15,48,86,0.06)]" aria-label="Included baggage allowance">
                            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-4 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-blue-50 text-[#1265d8]" aria-hidden="true">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 7V5.75A2.75 2.75 0 0 1 11 3h2a2.75 2.75 0 0 1 2.75 2.75V7M6.5 7h11A1.5 1.5 0 0 1 19 8.5v10A1.5 1.5 0 0 1 17.5 20h-11A1.5 1.5 0 0 1 5 18.5v-10A1.5 1.5 0 0 1 6.5 7Z"/>
                                            <path stroke-linecap="round" d="M9 7v13M15 7v13"/>
                                        </svg>
                                    </span>
                                    <div>
                                        <h2 class="text-sm font-bold text-[#0b347b]">Included Baggage Allowance</h2>
                                        <p class="mt-0.5 text-xs text-slate-500">Included with your fare. No additional payment.</p>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">Free</span>
                            </div>
                            <div class="grid sm:grid-cols-2">
                                <div class="flex items-center justify-between gap-3 px-4 py-3">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Cabin Baggage</p>
                                        <p class="mt-0.5 text-sm text-slate-600">Hand luggage</p>
                                    </div>
                                    <p class="text-lg font-extrabold text-[#0b347b]">{{ rtrim(rtrim(number_format((float) $booking['cabin_baggage_kg'], 2), '0'), '.') }} <span class="text-sm font-bold text-slate-500">kg</span></p>
                                </div>
                                <div class="flex items-center justify-between gap-3 border-t border-slate-100 px-4 py-3 sm:border-l sm:border-t-0">
                                    <div>
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-400">Checked Baggage</p>
                                        <p class="mt-0.5 text-sm text-slate-600">Airport counter</p>
                                    </div>
                                    <p class="text-lg font-extrabold text-[#0b347b]">{{ rtrim(rtrim(number_format((float) $booking['checked_baggage_kg'], 2), '0'), '.') }} <span class="text-sm font-bold text-slate-500">kg</span></p>
                                </div>
                            </div>
                        </section>

                        @forelse ($booking['passengers'] as $passenger)
                            @php
                                $passengerAddons = collect($addonsByPassenger[$passenger['id']] ?? [])->values();
                                $temporaryImageUrl = fn ($path) => empty($path)
                                    ? null
                                    : \Illuminate\Support\Facades\Storage::disk('local')->temporaryUrl($path, now()->addHours(2));
                                $baggageAddons = $passengerAddons
                                    ->filter(fn ($addon) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::slug($addon['type']), 'baggage'))
                                    ->map(function ($addon) use ($temporaryImageUrl) {
                                        $addon['image'] = $temporaryImageUrl($addon['image'] ?? null);

                                        return $addon;
                                    })
                                    ->values();
                                $mealAddons = $passengerAddons
                                    ->filter(fn ($addon) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::slug($addon['type']), 'meal'))
                                    ->map(function ($addon) use ($temporaryImageUrl) {
                                        $addon['image'] = $temporaryImageUrl($addon['image'] ?? null);

                                        return $addon;
                                    })
                                    ->values();
                                $otherAddons = $passengerAddons->reject(fn ($addon) => \Illuminate\Support\Str::contains(\Illuminate\Support\Str::slug($addon['type']), 'baggage') || \Illuminate\Support\Str::contains(\Illuminate\Support\Str::slug($addon['type']), 'meal'))->values();
                            @endphp
                            <section class="mb-4 rounded-[22px] border border-blue-100 bg-white p-4 shadow-[0_5px_16px_rgba(27,72,125,0.08)] sm:p-5" aria-labelledby="passenger-addons-{{ $passenger['id'] }}">
                                <header class="mb-4 flex items-center gap-3 border-b border-blue-100 pb-3">
                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                                        <svg class="h-7 w-7" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="12" cy="7" r="4"/><path d="M4 21a8 8 0 0 1 16 0H4Z"/></svg>
                                    </span>
                                    <h2 id="passenger-addons-{{ $passenger['id'] }}" class="text-lg font-extrabold text-[#0b2470]">Passenger {{ $passenger['number'] }}</h2>
                                    <span class="text-sm font-medium text-blue-700">· {{ $passenger['type'] }}</span>
                                </header>
                                @if ($passengerAddons->isEmpty())
                                    <p class="rounded-2xl border border-dashed border-blue-200 bg-blue-50/40 p-5 text-sm text-slate-500">No add-ons are currently available for this passenger.</p>
                                @else
                                    <div class="grid gap-5 xl:grid-cols-2">
                                        @if ($baggageAddons->isNotEmpty())
                                            <section class="min-w-0">
                                                <div class="mb-3 flex items-center gap-3">
                                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                                                        <svg class="h-7 w-7" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="11" y="12" width="26" height="31" rx="5"/><path d="M18 12V8a6 6 0 0 1 12 0v4M17 20v16M31 20v16M11 35h26"/></svg>
                                                    </span>
                                                    <div class="min-w-0">
                                                        <h3 class="text-base font-extrabold text-[#0b2470]">Extra Baggage</h3>
                                                        <p class="text-xs text-slate-600">{{ $baggageAddons->first()['description'] ?: 'Add more luggage for your trip.' }}</p>
                                                    </div>
                                                </div>
                                                <div class="relative">
                                                    <button
                                                        type="button"
                                                        @click="scrollAddonOptions(-1, $event)"
                                                        aria-label="View previous baggage options"
                                                        class="absolute left-0 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-blue-700 shadow-md ring-1 ring-blue-100 transition hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
                                                    >
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="scrollAddonOptions(1, $event)"
                                                        aria-label="View more baggage options"
                                                        class="absolute right-0 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-blue-700 shadow-md ring-1 ring-blue-100 transition hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
                                                    >
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                                    </button>
                                                    <div data-addon-track class="grid grid-flow-col auto-cols-[85%] gap-3 overflow-hidden px-10 scroll-smooth sm:auto-cols-[calc((100%_-_1rem)/2)] lg:auto-cols-[calc((100%_-_1rem)/2)]">
                                                        @foreach ($baggageAddons as $addon)
                                                            <label class="relative min-w-0 cursor-pointer">
                                                                <input type="checkbox" name="selections[{{ $passenger['id'] }}][{{ $addon['id'] }}]" value="1" x-model="selected['{{ $passenger['id'] }}'][{{ $addon['id'] }}]" aria-label="Select {{ $addon['name'] }} for passenger {{ $passenger['number'] }}" class="peer sr-only">
                                                                <span :class="selected['{{ $passenger['id'] }}'][{{ $addon['id'] }}] ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-blue-100 bg-white hover:border-blue-300'" class="relative flex min-h-[116px] flex-col items-center justify-center rounded-xl border p-2 text-center transition peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500">
                                                                    <span x-show="selected['{{ $passenger['id'] }}'][{{ $addon['id'] }}]" class="absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-white shadow-md">
                                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                                                    </span>
                                                                    @if (! empty($addon['image']))
                                                                        <img src="{{ $addon['image'] }}" alt="" class="mb-1 h-12 w-12 object-contain">
                                                                    @else
                                                                        <svg class="mb-1 h-11 w-11 text-blue-600" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="14" y="13" width="20" height="30" rx="4"/><path d="M19 13V9a5 5 0 0 1 10 0v4M18 21v14M30 21v14"/></svg>
                                                                    @endif
                                                                    <span class="text-xs font-extrabold text-[#0b2470] sm:text-sm">{{ $addon['name'] }}</span>
                                                                    <span class="mt-0.5 text-[11px] font-bold text-[#0b2470]">{{ $addon['currency'] }} {{ number_format($addon['price'], $addon['price'] == floor($addon['price']) ? 0 : 2) }}</span>
                                                                </span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </section>
                                        @endif

                                        @if ($mealAddons->isNotEmpty())
                                            <section class="min-w-0 border-blue-100 xl:border-l xl:pl-5">
                                                <div class="mb-3 flex items-center gap-3">
                                                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600">
                                                        <svg class="h-7 w-7" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 8v13M9 8v8c0 3 2 5 5 5M19 8v8c0 3-2 5-5 5M14 21v19M34 8v32M34 8c-6 5-7 12-7 18h7"/></svg>
                                                    </span>
                                                    <div>
                                                        <h3 class="text-base font-extrabold text-[#0b2470]">Special Meal</h3>
                                                        <p class="text-xs text-slate-600">Choose your meal preference</p>
                                                    </div>
                                                </div>
                                                <div class="relative">
                                                    <button
                                                        type="button"
                                                        @click="scrollAddonOptions(-1, $event)"
                                                        aria-label="View previous meal options"
                                                        class="absolute left-0 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-blue-700 shadow-md ring-1 ring-blue-100 transition hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
                                                    >
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/></svg>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="scrollAddonOptions(1, $event)"
                                                        aria-label="View more meal options"
                                                        class="absolute right-0 top-1/2 z-10 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-blue-700 shadow-md ring-1 ring-blue-100 transition hover:bg-blue-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600"
                                                    >
                                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg>
                                                    </button>
                                                    <div data-addon-track class="grid grid-flow-col auto-cols-[85%] gap-3 overflow-hidden px-10 scroll-smooth sm:auto-cols-[calc((100%_-_1rem)/2)] lg:auto-cols-[calc((100%_-_1rem)/2)]">
                                                        @foreach ($mealAddons as $addon)
                                                            <label class="relative min-w-0 cursor-pointer">
                                                                <input type="checkbox" name="selections[{{ $passenger['id'] }}][{{ $addon['id'] }}]" value="1" x-model="selected['{{ $passenger['id'] }}'][{{ $addon['id'] }}]" @change="chooseMeal('{{ $passenger['id'] }}', $event.target.checked ? '{{ $addon['id'] }}' : '')" aria-label="Select {{ $addon['name'] }} for passenger {{ $passenger['number'] }}" class="peer sr-only">
                                                                <span :class="selected['{{ $passenger['id'] }}'][{{ $addon['id'] }}] ? 'border-blue-500 bg-blue-50 shadow-sm' : 'border-blue-100 bg-white hover:border-blue-300'" class="relative flex min-h-[116px] flex-col items-center justify-center rounded-xl border p-2 text-center transition peer-focus-visible:ring-2 peer-focus-visible:ring-blue-500">
                                                                    <span x-show="selected['{{ $passenger['id'] }}'][{{ $addon['id'] }}]" class="absolute right-2 top-2 flex h-8 w-8 items-center justify-center rounded-full bg-blue-600 text-white shadow-md">
                                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"/></svg>
                                                                    </span>
                                                                    @if (! empty($addon['image']))
                                                                        <img src="{{ $addon['image'] }}" alt="" class="mb-1 h-12 w-12 object-contain">
                                                                    @else
                                                                        <svg class="mb-1 h-11 w-11 text-blue-600" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 8v13M9 8v8c0 3 2 5 5 5M19 8v8c0 3-2 5-5 5M14 21v19M34 8v32M34 8c-6 5-7 12-7 18h7"/></svg>
                                                                    @endif
                                                                    <span class="text-[11px] font-extrabold text-[#0b2470] sm:text-xs">{{ $addon['name'] }}</span>
                                                                    <span class="mt-0.5 text-[11px] font-bold text-[#0b2470]">{{ $addon['currency'] }} {{ number_format($addon['price'], $addon['price'] == floor($addon['price']) ? 0 : 2) }}</span>
                                                                </span>
                                                            </label>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            </section>
                                        @endif
                                    </div>
                                    @if ($otherAddons->isNotEmpty())
                                        <section class="mt-4 border-t border-blue-100 pt-4">
                                            <h3 class="mb-3 text-sm font-extrabold text-[#0b2470]">Other available services</h3>
                                            <div class="grid gap-3 sm:grid-cols-2">
                                                @foreach ($otherAddons as $addon)
                                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-blue-100 bg-blue-50/40 p-3 transition hover:border-blue-300">
                                                        <input type="checkbox" name="selections[{{ $passenger['id'] }}][{{ $addon['id'] }}]" value="1" x-model="selected['{{ $passenger['id'] }}'][{{ $addon['id'] }}]" class="mt-1 h-4 w-4 rounded border-blue-300 text-blue-600 focus:ring-blue-500">
                                                        <span class="min-w-0 flex-1">
                                                            <span class="block text-sm font-bold text-[#0b2470]">{{ $addon['name'] }}</span>
                                                            <span class="mt-1 block text-xs leading-5 text-slate-600">{{ $addon['description'] }}</span>
                                                            <span class="mt-2 block text-sm font-extrabold text-blue-700">{{ $addon['currency'] }} {{ number_format($addon['price'], 2) }}</span>
                                                        </span>
                                                    </label>
                                                @endforeach
                                            </div>
                                        </section>
                                    @endif
                                @endif
                            </section>
                        @empty
                            <p class="rounded-2xl border border-slate-200 bg-white p-6 text-sm text-slate-600">No passengers are attached to this booking.</p>
                        @endforelse
                    </div>

                    <aside class="lg:sticky lg:top-24 lg:mt-[60px]">
                        <section class="overflow-hidden rounded-2xl border border-blue-100 bg-white p-3.5 shadow-[0_6px_18px_rgba(27,72,125,0.08)] sm:p-4" aria-labelledby="addons-summary-title">
                            <h2 id="addons-summary-title" class="mb-3 flex items-center gap-2.5 text-base font-extrabold text-[#0b2470]">
                                <svg class="h-6 w-6 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="5" y="3" width="14" height="18" rx="2"/><path d="M9 3V1h6v2M8 8h8M8 12h8M8 16h5"/></svg>
                                Add-ons Summary
                            </h2>
                            <div class="divide-y divide-blue-100">
                                @foreach ($booking['passengers'] as $passenger)
                                    <section x-show="hasSelected('{{ $passenger['id'] }}')" class="py-3 first:pt-0" aria-label="Passenger {{ $passenger['number'] }} selections">
                                        <h3 class="mb-2 font-extrabold text-[#0b2470]">Passenger {{ $passenger['number'] }}</h3>
                                        @foreach ($addonsByPassenger[$passenger['id']] ?? [] as $addon)
                                            <div x-show="selected['{{ $passenger['id'] }}']?.['{{ $addon['id'] }}']" class="flex items-center gap-2 py-1.5 text-xs">
                                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-blue-50 text-blue-600" aria-hidden="true">
                                                    @if (\Illuminate\Support\Str::contains(\Illuminate\Support\Str::slug($addon['type']), 'meal'))
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M4 2v7a3 3 0 0 0 6 0V2M7 2v20M20 2v20M20 2c-4 3-4 7 0 9"/></svg>
                                                    @else
                                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="6" width="16" height="16" rx="2"/><path d="M9 6V4a3 3 0 0 1 6 0v2M8 11v7M16 11v7"/></svg>
                                                    @endif
                                                </span>
                                                <span class="min-w-0 flex-1 font-semibold text-[#172554]">{{ $addon['name'] }}</span>
                                                <span class="shrink-0 font-bold text-[#0b2470]">{{ $addon['currency'] }} {{ number_format($addon['price'], $addon['price'] == floor($addon['price']) ? 0 : 2) }}</span>
                                            </div>
                                        @endforeach
                                    </section>
                                @endforeach
                            </div>
                            <p x-show="!Object.values(selected).some(items => Object.values(items || {}).some(Boolean))" class="rounded-lg bg-blue-50 px-3 py-3 text-center text-sm text-slate-500">No add-ons selected yet.</p>
                            <div class="mt-3 rounded-xl bg-gradient-to-br from-blue-50 to-blue-100 px-3 py-3 text-center">
                                <p class="text-xs font-semibold text-[#0b2470]">Total Add-ons</p>
                                <p class="mt-0.5 text-xl font-extrabold tracking-tight text-[#0b2470]">{{ $booking['currency'] }} <span x-text="Number.isInteger(total()) ? total().toFixed(0) : total().toFixed(2)">{{ number_format($booking['addOnTotal'], $booking['addOnTotal'] == floor($booking['addOnTotal']) ? 0 : 2) }}</span></p>
                            </div>
                            <button type="submit" class="mt-3 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-blue-600 to-blue-700 px-4 text-sm font-extrabold text-white shadow-md shadow-blue-600/20 transition hover:from-blue-700 hover:to-blue-800">
                                Continue to booking review
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m-6-6 6 6-6 6"/></svg>
                            </button>
                            <p class="mt-2 text-center text-[11px] text-slate-500">Add-ons are selected separately for each passenger.</p>
                        </section>
                    </aside>
                </div>
            </div>
        </main>
    </form>
</div>
@endsection
