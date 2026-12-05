@extends('layouts.admin-dashboard')

@php($editing = $airline !== null)

@section('title', $editing ? 'Edit Airline' : 'Add Airline')

@section('content')
<section class="space-y-5" aria-labelledby="airline-form-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airlines.index') }}" class="hover:text-blue-700">Airline Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $editing ? 'Edit Airline' : 'Add Airline' }}</span>
    </nav>
    <header>
        <h1 id="airline-form-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="plane" class="h-6 w-6 text-blue-600" />{{ $editing ? 'Edit Airline' : 'Add New Airline' }}
        </h1>
        <p class="mt-1 text-sm text-slate-500">{{ $editing ? 'Update the airline profile and contact details.' : 'Register a new airline in the system.' }}</p>
    </header>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            <p class="font-semibold">Please correct the following:</p>
            <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('role.airlines.update', ['airline' => $airline['id']]) : route('role.airlines.store') }}" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-[minmax(190px,.65fr)_minmax(0,1.35fr)] sm:p-7">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="flex min-h-56 flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 p-5 text-center">
            @if ($editing && $airline['logo'])
                <img src="{{ asset('storage/'.$airline['logo']) }}" alt="{{ $airline['name'] }} logo" class="mb-4 h-20 w-20 rounded-lg object-contain">
            @else
                <span class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 text-blue-700">
                    <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5"/><path d="M20 16.5v2A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-2"/></svg>
                </span>
            @endif
            <label for="airline-logo" class="cursor-pointer text-sm font-bold text-[#18315d]">{{ $editing && $airline['logo'] ? 'Change Airline Logo' : 'Upload Airline Logo' }}</label>
            <span class="mt-1 text-xs text-slate-500">PNG or JPG · Max 2 MB</span>
            <input id="airline-logo" type="file" name="logo" accept=".png,.jpg,.jpeg,image/png,image/jpeg" class="mt-3 block w-full text-xs text-slate-600 file:mr-2 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
            @error('logo')<span class="mt-2 text-xs text-rose-600">{{ $message }}</span>@enderror
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Airline Name <span class="text-rose-600">*</span>
                <input name="name" value="{{ old('name', $airline['name'] ?? '') }}" required maxlength="120" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter airline name">
            </label>
            <label class="text-sm font-semibold text-slate-700">IATA Code <span class="text-rose-600">*</span>
                <input name="iata_code" value="{{ old('iata_code', $airline['iata_code'] ?? '') }}" required maxlength="3" pattern="[A-Za-z]{2,3}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. MAI">
            </label>
            <label class="text-sm font-semibold text-slate-700">Website
                <input type="url" name="website" value="{{ old('website', $airline['website'] ?? '') }}" maxlength="255" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="https://www.example.com">
            </label>
            <label class="text-sm font-semibold text-slate-700">Country <span class="text-rose-600">*</span>
                <input name="country" value="{{ old('country', $airline['country'] ?? '') }}" required maxlength="100" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Country">
            </label>
            <label class="text-sm font-semibold text-slate-700">Contact Number
                <input name="contact" value="{{ old('contact', $airline['contact'] ?? '') }}" maxlength="50" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="+95 1 234 5678">
            </label>
            <label class="text-sm font-semibold text-slate-700">Founded Year
                <input type="number" name="founded_year" value="{{ old('founded_year', $airline['founded_year'] ?? '') }}" min="1900" max="{{ now()->year }}" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. 1993">
            </label>
            <label class="text-sm font-semibold text-slate-700">Headquarters
                <input name="headquarters" value="{{ old('headquarters', $airline['headquarters'] ?? '') }}" maxlength="120" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="City, Country">
            </label>
            <label class="text-sm font-semibold text-slate-700">Status
                <select name="status" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach (['Active', 'Inactive'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $airline['status'] ?? 'Active') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Description
                <textarea name="description" rows="2" maxlength="500" class="mt-1.5 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Brief airline description">{{ old('description', $airline['description'] ?? '') }}</textarea>
            </label>
            <div class="flex flex-wrap justify-end gap-3 sm:col-span-2">
                <a href="{{ $editing ? route('role.airlines.show', ['airline' => $airline['id']]) : route('role.airlines.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />{{ $editing ? 'Update Airline' : 'Save Airline' }}</button>
            </div>
        </div>
    </form>
</section>
@endsection
