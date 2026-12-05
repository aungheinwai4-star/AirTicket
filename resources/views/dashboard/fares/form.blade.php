@extends('layouts.admin-dashboard')

@section('title', $fare ? 'Edit Fare' : 'Add New Fare')

@section('content')
<section class="space-y-5" aria-labelledby="fare-form-heading">
    @include('dashboard.fares.partials.navigation')

    <header>
        <h1 id="fare-form-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">{{ $fare ? 'Edit Fare' : 'Add New Fare' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $fare ? 'Update fare details and pricing for this route.' : 'Enter a route, cabin class, and price to create a fare.' }}</p>
    </header>

    <form method="POST" action="{{ $fare ? route('role.fares.update', ['fare' => $fare['id']]) : route('role.fares.store') }}" class="space-y-5">
        @csrf
        @if ($fare)
            @method('PUT')
        @endif
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="font-bold text-[#18315d]">Fare Information</h2>
            <p class="mt-1 text-xs text-slate-500">Choose the airline and journey this fare applies to.</p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <label class="text-sm font-semibold text-slate-700">Airline <span class="text-rose-600">*</span>
                    <select name="airline" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                        <option value="" disabled @selected(old('airline', $fare['airline'] ?? '') === '')>Choose an airline</option>
                        @foreach ($airlines as $airline)
                            <option value="{{ $airline }}" @selected(old('airline', $fare['airline'] ?? '') === $airline)>{{ $airline }}</option>
                        @endforeach
                    </select>
                    @error('airline')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-slate-700">Route <span class="text-rose-600">*</span>
                    <select name="route" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                        <option value="" disabled @selected(old('route', $fare['route'] ?? '') === '')>Choose a route</option>
                        @foreach ($routes as $route)
                            <option value="{{ $route }}" @selected(old('route', $fare['route'] ?? '') === $route)>{{ $route }}</option>
                        @endforeach
                    </select>
                    @error('route')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-slate-700">Cabin Class <span class="text-rose-600">*</span>
                    <select name="class" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($cabins as $cabin)
                            <option value="{{ $cabin }}" @selected(old('class', $fare['class'] ?? 'Economy') === $cabin)>{{ $cabin }}</option>
                        @endforeach
                    </select>
                    @error('class')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
            </div>
        </article>

        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <h2 class="font-bold text-[#18315d]">Pricing & Availability</h2>
            <p class="mt-1 text-xs text-slate-500">Set the fare components and the dates when this price is available.</p>
            <div class="mt-5 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                <label class="text-sm font-semibold text-slate-700">Base Fare (USD) <span class="text-rose-600">*</span>
                    <input type="number" name="base_fare" value="{{ old('base_fare', $fare['base_fare'] ?? '') }}" required min="0" max="999999" step="0.01" placeholder="0.00" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @error('base_fare')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-slate-700">Tax & Fees (USD) <span class="text-rose-600">*</span>
                    <input type="number" name="tax_fee" value="{{ old('tax_fee', $fare['tax_fee'] ?? '') }}" required min="0" max="999999" step="0.01" placeholder="0.00" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @error('tax_fee')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-slate-700">Status <span class="text-rose-600">*</span>
                    <select name="status" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                        @foreach (['Active', 'Inactive'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $fare['status'] ?? 'Active') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                    @error('status')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-slate-700">Effective From <span class="text-rose-600">*</span>
                    <input type="date" name="effective_date" value="{{ old('effective_date', $fare['effective_date'] ?? now()->toDateString()) }}" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @error('effective_date')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-slate-700">Expires On
                    <input type="date" name="expires_date" value="{{ old('expires_date', $fare['expires_date'] ?? '') }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @error('expires_date')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
            </div>
        </article>

        <div class="flex flex-wrap justify-end gap-2">
            <a href="{{ $fare ? route('role.fares.show', ['fare' => $fare['id']]) : route('role.fares.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />{{ $fare ? 'Save Changes' : 'Create Fare' }}</button>
        </div>
    </form>
</section>
@endsection
