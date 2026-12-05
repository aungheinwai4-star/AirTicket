@extends('layouts.admin-dashboard')

@php($editing = $aircraft !== null)

@section('title', $editing ? 'Edit Aircraft' : 'Add Aircraft')

@section('content')
<section class="space-y-5" aria-labelledby="aircraft-form-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.aircraft.index') }}" class="hover:text-blue-700">Aircraft Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $editing ? 'Edit Aircraft' : 'Add Aircraft' }}</span>
    </nav>
    <header>
        <h1 id="aircraft-form-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="plane" class="h-6 w-6 text-blue-600" />{{ $editing ? 'Edit Aircraft' : 'Add New Aircraft' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $editing ? 'Update aircraft information.' : 'Register a new aircraft in the system.' }}</p>
    </header>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('role.aircraft.update', ['aircraft' => $aircraft['id']]) : route('role.aircraft.store') }}" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-[minmax(190px,.65fr)_minmax(0,1.35fr)] sm:p-7">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="flex min-h-56 flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 p-5 text-center">
            @if ($editing && $aircraft['image'])
                <img src="{{ asset('storage/'.$aircraft['image']) }}" alt="{{ $aircraft['name'] }}" class="mb-4 h-32 w-full rounded-lg object-cover">
            @else
                <span class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 text-blue-700"><x-icon name="plane" class="h-8 w-8" /></span>
            @endif
            <label for="aircraft-image" class="cursor-pointer text-sm font-bold text-[#18315d]">{{ $editing && $aircraft['image'] ? 'Change Image' : 'Upload Image' }}</label>
            <span class="mt-1 text-xs text-slate-500">PNG or JPG · Max 2 MB</span>
            <input id="aircraft-image" type="file" name="image" accept=".png,.jpg,.jpeg,image/png,image/jpeg" class="mt-3 block w-full text-xs text-slate-600 file:mr-2 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
            @error('image')<span class="mt-2 text-xs text-rose-600">{{ $message }}</span>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Airline <span class="text-rose-600">*</span>
                <select name="airline" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select Airline</option>
                    @foreach ($airlines as $airline)
                        <option value="{{ $airline }}" @selected(old('airline', $aircraft['airline'] ?? '') === $airline)>{{ $airline }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Aircraft Type <span class="text-rose-600">*</span>
                <select name="aircraft_type" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($aircraftTypes as $type)
                        <option value="{{ $type }}" @selected(old('aircraft_type', $aircraft['aircraft_type'] ?? 'Widebody') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Aircraft Name <span class="text-rose-600">*</span>
                <input name="name" value="{{ old('name', $aircraft['name'] ?? '') }}" required maxlength="120" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. Boeing 737-800">
            </label>
            <label class="text-sm font-semibold text-slate-700">Total Seats <span class="text-rose-600">*</span>
                <input type="number" name="total_seats" value="{{ old('total_seats', $aircraft['total_seats'] ?? '') }}" required min="1" max="1000" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. 180">
            </label>
            <label class="text-sm font-semibold text-slate-700">Aircraft Model <span class="text-rose-600">*</span>
                <input name="model" value="{{ old('model', $aircraft['model'] ?? '') }}" required maxlength="80" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. B737-800">
            </label>
            <label class="text-sm font-semibold text-slate-700">Status
                <select name="status" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach (['Active', 'Inactive'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $aircraft['status'] ?? 'Active') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Registration Number <span class="text-rose-600">*</span>
                <input name="registration_number" value="{{ old('registration_number', $aircraft['registration_number'] ?? '') }}" required maxlength="20" pattern="[A-Za-z0-9-]+" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. XY-1234">
            </label>
            <div class="flex flex-wrap justify-end gap-3 sm:col-span-2">
                <a href="{{ $editing ? route('role.aircraft.show', ['aircraft' => $aircraft['id']]) : route('role.aircraft.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="reset" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 bg-slate-50 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-100">Reset</button>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />{{ $editing ? 'Update Aircraft' : 'Save Aircraft' }}</button>
            </div>
        </div>
    </form>
</section>
@endsection
