@extends('layouts.admin-dashboard')

@php($editing = $addon !== null)

@section('title', $editing ? 'Edit Add-on' : 'Add Add-on')

@section('content')
<section class="space-y-5" aria-labelledby="addon-form-heading">
    @include('dashboard.addons.partials.navigation')

    <header>
        <h1 id="addon-form-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">{{ $editing ? 'Edit Add-on' : 'Add New Add-on' }}</h1>
        <p class="mt-1 text-sm text-slate-500">{{ $editing ? 'Update add-on details and availability.' : 'Create an optional service for your passengers.' }}</p>
    </header>

    <form method="POST" enctype="multipart/form-data" action="{{ $editing ? route('role.addons.update', ['addon' => $addon['id']]) : route('role.addons.store') }}" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm lg:grid-cols-[minmax(190px,.65fr)_minmax(0,1.35fr)] sm:p-7">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="flex min-h-56 flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-200 bg-slate-50 p-5 text-center">
            @if ($editing && $addon['image'])
                <img src="{{ asset('storage/'.$addon['image']) }}" alt="{{ $addon['name'] }}" class="mb-4 h-24 w-24 rounded-lg object-cover">
            @else
                <span class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-blue-100 text-blue-700"><x-icon name="package-plus" class="h-8 w-8" /></span>
            @endif
            <label for="addon-image" class="cursor-pointer text-sm font-bold text-[#18315d]">{{ $editing ? 'Change Add-on Image' : 'Upload Image' }}</label>
            <span class="mt-1 text-xs text-slate-500">PNG or JPG · Max 2 MB</span>
            <input id="addon-image" type="file" name="image" accept=".png,.jpg,.jpeg,image/png,image/jpeg" class="mt-3 block w-full text-xs text-slate-600 file:mr-2 file:rounded-md file:border-0 file:bg-blue-50 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-blue-700">
            @error('image')<span class="mt-2 text-xs text-rose-600">{{ $message }}</span>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <label class="text-sm font-semibold text-slate-700">Add-on Name <span class="text-rose-600">*</span>
                <input name="name" value="{{ old('name', $addon['name'] ?? '') }}" required maxlength="120" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. Extra Baggage (23kg)">
            </label>
            <label class="text-sm font-semibold text-slate-700">Price (USD) <span class="text-rose-600">*</span>
                <input type="number" name="price" value="{{ old('price', $addon['price'] ?? '') }}" required min="0" max="999999" step="0.01" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="0.00">
            </label>
            <label class="text-sm font-semibold text-slate-700">Type <span class="text-rose-600">*</span>
                <select name="type" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select type</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(old('type', $addon['type'] ?? '') === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Status <span class="text-rose-600">*</span>
                <select name="status" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach (['Active', 'Inactive'] as $status)
                        <option value="{{ $status }}" @selected(old('status', $addon['status'] ?? 'Active') === $status)>{{ $status }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Description
                <textarea name="description" rows="2" maxlength="500" class="mt-1.5 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Describe this service">{{ old('description', $addon['description'] ?? '') }}</textarea>
            </label>
            <fieldset class="sm:col-span-2">
                <legend class="text-sm font-semibold text-slate-700">Applicable Airlines <span class="text-rose-600">*</span></legend>
                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                    @php($selectedAirlines = old('airlines', $addon['airlines'] ?? []))
                    @foreach ($airlines as $airline)
                        <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm text-slate-700">
                            <input type="checkbox" name="airlines[]" value="{{ $airline }}" @checked(in_array($airline, $selectedAirlines, true)) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                            {{ $airline }}
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <div class="flex flex-wrap justify-end gap-3 sm:col-span-2">
                <a href="{{ $editing ? route('role.addons.show', ['addon' => $addon['id']]) : route('role.addons.index') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">
                    <x-icon name="check" class="h-4 w-4" />{{ $editing ? 'Update Add-on' : 'Save Add-on' }}
                </button>
            </div>
        </div>
    </form>
</section>
@endsection
