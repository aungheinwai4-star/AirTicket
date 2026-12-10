@extends('layouts.public')

@section('title', 'Add-ons')

@section('content')
@php
    $departureDate = \Illuminate\Support\Carbon::parse($booking['flightSearch']['depart_date']);
    $selectedAddOns = [];
    foreach ($booking['passengers'] as $passenger) {
        $selectedAddOns[$passenger['id']] = collect($passenger['addons'])->mapWithKeys(fn ($addon) => [$addon['id'] => true])->all();
    }
@endphp
<div x-data="{
    privilegesOpen: false,
    selected: @js($selectedAddOns),
    prices: @js(collect($addonsByPassenger)->map(fn ($items) => collect($items)->mapWithKeys(fn ($item) => [$item['id'] => $item['price']])->all())),
    total() {
        return Object.entries(this.selected).reduce((sum, [passengerId, items]) => sum + Object.entries(items || {}).reduce((passengerTotal, [addonId, checked]) => passengerTotal + (checked ? Number(this.prices[passengerId]?.[addonId] || 0) : 0), 0), 0);
    }
}" class="bg-[#f8fafc]">
    <section class="bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 bg-[#0b347b] px-5 py-3 text-xs font-semibold text-white sm:px-8 lg:px-16">
            <p>{{ $booking['flightSearch']['from'] }} - {{ $booking['flightSearch']['to'] }} <span class="px-1">·</span> {{ $booking['passengerSummary'] }}</p>
            <p>{{ $booking['flight']['flight_number'] }} <span class="px-1">·</span> {{ $booking['flight']['airline'] }}</p>
        </div>
        <div class="grid gap-5 px-5 py-5 sm:grid-cols-[1fr_auto] sm:px-8 lg:px-16">
            <div class="grid items-center gap-5 sm:grid-cols-[1fr_80px_1fr]">
                <div><p class="text-[11px] text-slate-500">{{ $booking['flightSearch']['trip_type'] === 'round_trip' ? 'Outbound' : 'One way' }}</p><p class="mt-1 text-xs font-bold text-slate-800">{{ $departureDate->format('d M Y') }}</p><p class="mt-1 text-xl font-extrabold text-[#0b315f]">{{ $booking['flightSearch']['from'] }} {{ $booking['flight']['departure'] }}</p><p class="text-xs text-slate-600">{{ $booking['airportLabels'][$booking['flightSearch']['from']] }}</p></div>
                <div class="flex items-center justify-center text-slate-500"><span class="text-xl text-[#0b315f]">→</span><span class="ml-2 text-[11px] sm:hidden">{{ $booking['flight']['duration'] }}</span></div>
                <div><p class="text-[11px] text-slate-500">{{ $booking['flightSearch']['trip_type'] === 'round_trip' ? 'Return' : '' }}</p><p class="mt-1 text-xs font-bold text-slate-800">{{ $departureDate->format('d M Y') }}</p><p class="mt-1 text-xl font-extrabold text-[#0b315f]">{{ $booking['flightSearch']['to'] }} {{ $booking['flight']['arrival'] }}</p><p class="text-xs text-slate-600">{{ $booking['airportLabels'][$booking['flightSearch']['to']] }}</p></div>
            </div>
            <div class="flex min-w-[230px] items-center justify-between gap-5 border-t border-slate-100 pt-4 sm:border-l sm:border-t-0 sm:pl-6 sm:pt-0">
                <div><p class="text-[11px] text-slate-500">Current booking total</p><p class="mt-1 text-xl font-extrabold text-[#0b315f]">{{ $booking['currency'] }} <span x-text="({{ $booking['total'] }} - {{ $booking['addOnTotal'] }} + total()).toFixed(2)">{{ number_format($booking['total'], 2) }}</span></p></div>
            </div>
        </div>
    </section>

    <form method="POST" action="{{ route('flights.add-ons.store', $booking['bookingQuery']) }}">
        @csrf
        <input type="hidden" name="booking_id" value="{{ $booking['id'] }}">
        <main class="min-h-[calc(100vh-410px)] px-4 pb-14 pt-8 sm:px-8 lg:px-10"><div class="mx-auto max-w-[1320px]">
            <div class="mb-8 flex items-center justify-between gap-4"><a href="{{ route('flights.seats', $booking['bookingQuery']) }}" class="inline-flex items-center gap-2 text-sm font-bold tracking-wider text-[#1265d8] hover:underline"><span aria-hidden="true">‹</span> BACK</a><button type="submit" name="skip_addons" value="1" class="inline-flex items-center gap-2 text-sm font-bold tracking-wider text-[#1265d8] hover:underline"><span aria-hidden="true">›</span> SKIP THIS STEP</button></div>
            <header class="mb-8 flex flex-wrap items-center gap-5"><h1 class="font-serif text-4xl font-medium tracking-tight text-[#0b347b]">Add-ons</h1><button type="button" @click="privilegesOpen = !privilegesOpen" :aria-expanded="privilegesOpen" class="inline-flex min-h-12 items-center gap-2 rounded bg-[#2879d0] px-5 text-sm font-semibold text-white transition hover:bg-[#1763b5]">View Travel Benefits</button></header>
            <div x-cloak x-show="privilegesOpen" x-transition class="mb-8 rounded border border-blue-100 bg-blue-50 px-5 py-4 text-sm text-[#0b347b]" role="status">Customize your journey with optional services available for this flight.</div>
            @error('addons')<p role="alert" class="mb-5 rounded border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700">{{ $message }}</p>@enderror
            @forelse ($booking['passengers'] as $passenger)
                <section class="mb-8" aria-labelledby="passenger-addons-{{ $passenger['id'] }}"><h2 id="passenger-addons-{{ $passenger['id'] }}" class="mb-4 font-serif text-2xl font-medium text-[#0b347b]">Passenger {{ $passenger['number'] }} <span class="text-base">· {{ $passenger['type'] }}</span></h2>
                    @forelse ($addonsByPassenger[$passenger['id']] ?? [] as $addon)
                        <label class="mb-3 flex cursor-pointer flex-wrap items-center justify-between gap-4 rounded bg-white p-5 shadow-md shadow-slate-900/10 transition hover:ring-1 hover:ring-blue-200">
                            <span class="flex min-w-0 items-start gap-3"><input type="checkbox" name="selections[{{ $passenger['id'] }}][{{ $addon['id'] }}]" value="1" x-model="selected['{{ $passenger['id'] }}'][{{ $addon['id'] }}]" class="mt-1 rounded border-slate-300 text-blue-600 focus:ring-blue-500"><span><strong class="block text-[#0b347b]">{{ $addon['name'] }}</strong><span class="mt-1 block text-xs font-semibold uppercase tracking-wide text-blue-600">{{ $addon['type'] }}</span><span class="mt-1 block text-sm text-slate-600">{{ $addon['description'] }}</span></span></span>
                            <span class="whitespace-nowrap text-lg font-extrabold text-[#0b347b]">{{ $addon['currency'] }} {{ number_format($addon['price'], 2) }}</span>
                        </label>
                    @empty
                        <p class="rounded border border-slate-200 bg-white p-5 text-sm text-slate-500">No add-ons are currently available for this passenger.</p>
                    @endforelse
                </section>
            @empty
                <p class="rounded border border-slate-200 bg-white p-6 text-sm text-slate-600">No passengers are attached to this booking.</p>
            @endforelse
            <div class="mt-8 flex flex-wrap items-center justify-between gap-4 rounded bg-white p-5 shadow-sm"><p class="font-semibold text-[#0b347b]">Selected add-ons: {{ $booking['currency'] }} <span x-text="total().toFixed(2)">{{ number_format($booking['addOnTotal'], 2) }}</span></p><button type="submit" class="inline-flex min-h-11 items-center justify-center rounded bg-[#176ae4] px-6 text-sm font-bold text-white transition hover:bg-[#1256bd]">Next: Booking Review</button></div>
        </div></main>
    </form>
</div>
@endsection
