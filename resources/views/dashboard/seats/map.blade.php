@extends('layouts.admin-dashboard')

@section('title', 'Design Seat Map')
@section('compact-admin-header', 'true')

@section('content')
@php($seatCounts = array_count_values($layout['seat_map']))
<section class="space-y-2 seat-map-reference" aria-labelledby="seat-map-heading">
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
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

    <div class="mx-auto w-full max-w-[1100px]">
        <form
            method="POST"
            action="{{ route('role.seats.map.save', ['layout' => $layout['id']]) }}"
            x-data="{ currentSeatType: @js($initialSeatType), seatMap: @js($layout['seat_map']), seatTypeColors: @js($seatTypeColors), seatCount(type) { return Object.values(this.seatMap).filter(value => value === type).length; }, seatColor(type) { return this.seatTypeColors[type] || this.seatTypeColors['Unavailable']; } }"
            class="space-y-2"
        >
            @csrf
            @method('PUT')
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
                <div class="seat-map-scroll seat-map-panel rounded-2xl border p-5">
                    <div class="w-fit" role="grid" aria-label="Seat layout map">
                        <div class="seat-map-grid">
                                <span aria-hidden="true"></span>
                                @foreach ($seatColumns as $column)
                                    @if ($column === 'D')
                                        <span class="seat-map-aisle" aria-hidden="true"></span>
                                    @endif
                                    <span class="pb-1 text-center text-sm font-bold text-slate-500">{{ $column }}</span>
                                @endforeach
                                @foreach ($seatRows as $rowIndex => $rowSeats)
                                    @php($rowNumber = $rowIndex + 1)
                                    <span @class([
                                        'flex items-center justify-center rounded text-sm font-semibold',
                                        'bg-emerald-100 text-emerald-700' => in_array($rowNumber, $emergencyExitRows, true),
                                        'text-slate-500' => !in_array($rowNumber, $emergencyExitRows, true),
                                    ]) aria-label="Row {{ $rowNumber }}{{ in_array($rowNumber, $emergencyExitRows, true) ? ', emergency exit row' : '' }}">{{ $rowNumber }}</span>
                                    @foreach ($rowSeats as $seat)
                                        @if (str_ends_with($seat, 'D'))
                                            <span class="seat-map-aisle" aria-hidden="true"></span>
                                        @endif
                                        <div class="relative">
                                            @php($seatColor = $seatTypeColors[$layout['seat_map'][$seat]] ?? $seatTypeColors['Unavailable'])
                                            <button
                                                type="button"
                                                @click="seatMap['{{ $seat }}'] = currentSeatType"
                                                data-seat-type="{{ $layout['seat_map'][$seat] }}"
                                                :data-seat-type="seatMap['{{ $seat }}']"
                                                style="background: {{ $seatColor['background'] }}; color: {{ $seatColor['color'] }}"
                                                :style="{ background: seatColor(seatMap['{{ $seat }}']).background, color: seatColor(seatMap['{{ $seat }}']).color }"
                                                :aria-label="'Seat {{ $seat }}: ' + seatMap['{{ $seat }}']"
                                                :title="'Seat {{ $seat }} · ' + seatMap['{{ $seat }}']"
                                                class="seat-map-seat flex items-center justify-center rounded-md shadow-sm transition hover:brightness-95 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
                                            >
                                                <span x-show="seatMap['{{ $seat }}'] === 'Exit Row'" aria-hidden="true">×</span>
                                            </button>
                                            <input type="hidden" name="seat_map[{{ $seat }}]" x-model="seatMap['{{ $seat }}']">
                                        </div>
                                    @endforeach
                                @endforeach
                        </div>
                    </div>
                </div>

                <aside class="seat-map-panel rounded-2xl border p-5">
                    <h2 class="text-base font-bold tracking-tight text-[#18315d]">Seat Legend</h2>
                    <ul class="mt-3 space-y-1.5 text-sm text-slate-700">
                        @foreach ($seatTypes as $type)
                            <li>
                                <button
                                    type="button"
                                    @click="currentSeatType = @js($type)"
                                    :aria-pressed="currentSeatType === @js($type)"
                                    :class="currentSeatType === @js($type) ? 'border-blue-300 bg-blue-50' : 'border-transparent hover:bg-slate-50'"
                                    class="seat-map-legend-option flex min-h-9 w-full items-center gap-3 rounded-lg border border-transparent px-2 text-left transition"
                                >
                                    @if ($type === 'Exit Row')
                                        <span class="flex h-5 w-5 items-center justify-center rounded-sm bg-red-500 text-[10px] font-bold text-white">×</span>
                                    @else
                                        <span class="h-5 w-5 rounded" style="background: {{ ($seatTypeColors[$type] ?? $seatTypeColors['Unavailable'])['background'] }}"></span>
                                    @endif
                                    {{ in_array($type, ['Unavailable', 'Exit Row'], true) ? $type : $type.' Seat' }}
                                </button>
                            </li>
                        @endforeach
                        <li class="flex items-center gap-3 px-2"><span class="flex h-5 w-5 items-center justify-center rounded-sm bg-emerald-500 text-[10px] font-bold text-white">E</span>Emergency Exit</li>
                    </ul>
                </aside>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2">
                <button type="button" @click="seatMap = @js($layout['seat_map'])" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.64-6.36L3 8"/><path d="M3 3v5h5"/></svg>Reset</button>
                <button type="submit" class="seat-map-primary-action inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white transition hover:-translate-y-0.5 hover:bg-blue-700"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 3h12l4 4v14H3V3h2Z"/><path d="M7 3v6h10V3M7 21v-8h10v8"/></svg>Save Layout</button>
            </div>
        </form>
    </div>
</section>
@endsection
