@extends('layouts.admin-dashboard')

@php($editing = $layout !== null)

@section('title', $editing ? 'Edit Seat Layout' : 'Add Seat Layout')

@section('content')
<section class="space-y-5" aria-labelledby="seat-form-heading">
    @include('dashboard.seats.partials.navigation')

    <header>
        <h1 id="seat-form-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="seat" class="h-6 w-6 text-blue-600" />{{ $editing ? 'Edit Seat Layout' : 'Add Seat Layout' }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">{{ $editing ? 'Update the aircraft layout details.' : 'Create a new seat layout for an aircraft.' }}</p>
    </header>

    <form method="POST" action="{{ $editing ? route('role.seats.update', ['layout' => $layout['id']]) : route('role.seats.store') }}" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-[minmax(0,1.3fr)_minmax(220px,.7fr)] sm:p-7">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Airline <span class="text-rose-600">*</span>
                <select name="airline" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($airlines as $airline)
                        <option value="{{ $airline }}" @selected(old('airline', $layout['airline'] ?? '') === $airline)>{{ $airline }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Aircraft Type <span class="text-rose-600">*</span>
                <select name="aircraft_type" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($aircraftTypes as $type)
                        <option value="{{ $type }}" @selected(old('aircraft_type', $layout['aircraft_type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Layout Name <span class="text-rose-600">*</span>
                <input name="layout_name" value="{{ old('layout_name', $layout['layout_name'] ?? '') }}" required maxlength="120" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. A320 Standard">
            </label>
            <label class="text-sm font-semibold text-slate-700">Total Seats <span class="text-rose-600">*</span>
                <input type="number" name="total_seats" value="{{ old('total_seats', $layout['total_seats'] ?? '') }}" required min="1" max="600" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. 180">
            </label>
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Status
                <select name="status" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500 sm:max-w-xs">
                    @foreach (['Active', 'Inactive'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $layout['status'] ?? 'Active') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <fieldset class="sm:col-span-2">
                <legend class="text-sm font-semibold text-slate-700">Cabin Classes <span class="text-rose-600">*</span></legend>
                <div class="mt-2 flex flex-wrap gap-4">
                    @php($selectedCabins = old('cabins', $layout['cabins'] ?? ['Economy']))
                    @foreach ($cabins as $cabin)
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="checkbox" name="cabins[]" value="{{ $cabin }}" @checked(in_array($cabin, $selectedCabins, true)) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            {{ $cabin }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="flex flex-wrap justify-end gap-3 sm:col-span-2">
                <a href="{{ $editing ? route('role.seats.show', ['layout' => $layout['id']]) : route('role.seats.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                @if ($editing)
                    <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Save Layout</button>
                @else
                    <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">Next: Design Seat Map <x-icon name="arrow-right" class="h-4 w-4" /></button>
                @endif
            </div>
        </div>
        <aside class="flex min-h-64 flex-col items-center justify-center rounded-xl border border-slate-200 bg-gradient-to-b from-slate-50 to-blue-50 p-5 text-center">
            <span class="flex h-20 w-20 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm"><x-icon name="plane" class="h-12 w-12" /></span>
            <p class="mt-4 font-bold text-[#18315d]">Seat Layout Preview</p>
            <p class="mt-1 max-w-xs text-sm text-slate-500">After saving these details, continue to the seat map designer to assign cabin and availability types.</p>
        </aside>
    </form>
</section>
@endsection
