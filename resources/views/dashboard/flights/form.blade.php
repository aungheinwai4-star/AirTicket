@extends('layouts.admin-dashboard')

@php($isEdit = $flight !== null)

@section('title', $isEdit ? 'Edit Flight' : 'Add Flight')

@section('content')
<section class="space-y-5" aria-labelledby="flight-form-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.flights.index') }}" class="hover:text-blue-700">Flight Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $isEdit ? 'Edit Flight Information' : 'Add Flight' }}</span>
    </nav>
    <header>
        <h1 id="flight-form-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="pencil" class="h-6 w-6 text-blue-600" /> {{ $isEdit ? 'Edit Flight Information' : 'Add Flight' }}
        </h1>
    </header>

    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please correct the highlighted flight information.</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <form method="POST" action="{{ $isEdit ? route('role.flights.update', ['flight' => $flight['id']]) : route('role.flights.store') }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @if ($isEdit) @method('PUT') @endif
        <div class="grid gap-5 md:grid-cols-2">
            <label class="block text-sm font-semibold text-slate-700">
                Flight No.
                <input name="flight_no" value="{{ old('flight_no', $flight['flight_no'] ?? '') }}" required class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                Airline
                <select name="airline" required class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($airlines as $airline)
                        <option value="{{ $airline }}" @selected(old('airline', $flight['airline'] ?? '') === $airline)>{{ $airline }}</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                From
                <input name="from" value="{{ old('from', $flight['from'] ?? '') }}" required placeholder="City (IATA)" class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                To
                <input name="to" value="{{ old('to', $flight['to'] ?? '') }}" required placeholder="City (IATA)" class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                Departure Date &amp; Time
                <input type="datetime-local" name="departure" value="{{ old('departure', isset($flight['departure']) ? \Illuminate\Support\Carbon::parse($flight['departure'])->format('Y-m-d\TH:i') : '') }}" required class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                Arrival Date &amp; Time
                <input type="datetime-local" name="arrival" value="{{ old('arrival', isset($flight['arrival']) ? \Illuminate\Support\Carbon::parse($flight['arrival'])->format('Y-m-d\TH:i') : '') }}" required class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                Aircraft
                <input name="aircraft" value="{{ old('aircraft', $flight['aircraft'] ?? '') }}" required class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
            </label>
            <label class="block text-sm font-semibold text-slate-700">
                Status
                <select name="status" required class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach (['Active', 'Inactive', 'Suspended'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $flight['status'] ?? 'Active') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <fieldset class="mt-6">
            <legend class="text-sm font-bold text-slate-800">Seat Configuration</legend>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                @foreach (['economy' => 'Economy', 'business' => 'Business', 'first_class' => 'First Class'] as $field => $label)
                    <label class="block text-sm font-medium text-slate-600">
                        {{ $label }} seats
                        <input type="number" min="0" name="{{ $field }}" value="{{ old($field, $flight[$field] ?? 0) }}" required class="mt-2 min-h-11 w-full rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="mt-7 flex flex-wrap justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ $isEdit ? route('role.flights.show', ['flight' => $flight['id']]) : route('role.flights.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">{{ $isEdit ? 'Update Flight' : 'Add Flight' }}</button>
        </div>
    </form>
    <p class="text-xs text-slate-500">Changes in this preview are stored in your session and are not connected to a live flights database.</p>
</section>
@endsection
