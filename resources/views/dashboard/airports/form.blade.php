@extends('layouts.admin-dashboard')

@php($editing = $airport !== null)

@section('title', $editing ? 'Edit Airport' : 'Add Airport')

@section('content')
<section class="space-y-5" aria-labelledby="airport-form-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airports.index') }}" class="hover:text-blue-700">Airport Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $editing ? 'Edit Airport' : 'Add Airport' }}</span>
    </nav>
    <header>
        <h1 id="airport-form-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="map-pin" class="h-6 w-6 text-blue-600" />{{ $editing ? 'Edit Airport' : 'Add Airport' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $editing ? 'Update airport information.' : 'Enter airport information.' }}</p>
    </header>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" action="{{ $editing ? route('role.airports.update', ['airport' => $airport['id']]) : route('role.airports.store') }}" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-[minmax(190px,.65fr)_minmax(0,1.35fr)] sm:p-7">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="flex min-h-56 items-center justify-center overflow-hidden rounded-xl bg-sky-50 p-5">
            <span class="flex h-28 w-28 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm"><x-icon name="map-pin" class="h-14 w-14" /></span>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Airport Name <span class="text-rose-600">*</span>
                <input name="name" value="{{ old('name', $airport['name'] ?? '') }}" required maxlength="120" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. Yangon International Airport">
            </label>
            <label class="text-sm font-semibold text-slate-700">City <span class="text-rose-600">*</span>
                <input name="city" value="{{ old('city', $airport['city'] ?? '') }}" required maxlength="100" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. Yangon">
            </label>
            <label class="text-sm font-semibold text-slate-700">IATA Code <span class="text-rose-600">*</span>
                <input name="iata_code" value="{{ old('iata_code', $airport['iata_code'] ?? '') }}" required maxlength="3" pattern="[A-Za-z]{3}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. RGN">
            </label>
            <label class="text-sm font-semibold text-slate-700">Address <span class="text-rose-600">*</span>
                <input name="address" value="{{ old('address', $airport['address'] ?? '') }}" required maxlength="255" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Township, City">
            </label>
            <label class="text-sm font-semibold text-slate-700">ICAO Code <span class="text-rose-600">*</span>
                <input name="icao_code" value="{{ old('icao_code', $airport['icao_code'] ?? '') }}" required maxlength="4" pattern="[A-Za-z]{4}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. VYYY">
            </label>
            <label class="text-sm font-semibold text-slate-700">Country <span class="text-rose-600">*</span>
                <select name="country" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select Country</option>
                    @foreach ($countries as $country)
                        <option value="{{ $country }}" @selected(old('country', $airport['country'] ?? '') === $country)>{{ $country }}</option>
                    @endforeach
                </select>
            </label>
            <label class="flex items-center gap-3 text-sm font-semibold text-slate-700 sm:col-span-2">
                <input type="hidden" name="status" value="Inactive">
                <input type="checkbox" name="status" value="Active" @checked(old('status', $airport['status'] ?? 'Active') === 'Active') class="h-5 w-5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                <span>Active</span>
            </label>
            <div class="flex flex-wrap justify-end gap-3 sm:col-span-2">
                <a href="{{ $editing ? route('role.airports.show', ['airport' => $airport['id']]) : route('role.airports.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back</a>
                <button type="reset" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-slate-50 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-100">Reset</button>
                <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />{{ $editing ? 'Update Airport' : 'Save Airport' }}</button>
            </div>
        </div>
    </form>
</section>
@endsection
