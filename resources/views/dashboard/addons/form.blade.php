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
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('local')->temporaryUrl($addon['image'], now()->addHours(2)) }}" alt="{{ $addon['name'] }}" class="mb-4 h-24 w-24 rounded-lg object-cover">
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
            <label class="text-sm font-semibold text-slate-700">Code <span class="text-rose-600">*</span>
                <input name="code" value="{{ old('code', $addon['code'] ?? '') }}" required maxlength="50" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. EXTRA-BAGGAGE">
            </label>
            <label class="text-sm font-semibold text-slate-700">Price <span class="text-rose-600">*</span>
                <input type="number" name="price" value="{{ old('price', $addon['price'] ?? '') }}" required min="0" max="999999" step="0.01" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="0.00">
            </label>
            <label class="text-sm font-semibold text-slate-700">Type <span class="text-rose-600">*</span>
                <select name="add_on_type_id" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    <option value="">Select type</option>
                    @foreach ($types->filter(fn ($type) =>
                        in_array(\Illuminate\Support\Str::slug($type->label ?? ''), ['meal-selection', 'extra-baggage'], true)
                        || in_array(\Illuminate\Support\Str::slug($type->value), ['meal', 'extra-baggage'], true)
                    ) as $type)
                        <option value="{{ $type->id }}" @selected((string) old('add_on_type_id', $addon['type_id'] ?? '') === (string) $type->id)>{{ $type->label ?: $type->value }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Status <span class="text-rose-600">*</span>
                <select name="status_id" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($statuses as $status)
                        <option value="{{ $status->id }}" @selected((string) old('status_id', $addon['status_id'] ?? '') === (string) $status->id)>{{ $status->label ?: $status->value }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Currency <span class="text-rose-600">*</span>
                <select name="currency_id" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    @foreach ($currencies as $currency)
                        <option value="{{ $currency->id }}" @selected((string) old('currency_id', $addon['currency_id'] ?? '') === (string) $currency->id)>{{ $currency->value }} — {{ $currency->label }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700">Airline
                <select name="airline_id" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                    <option value="">All airlines</option>
                    @foreach ($airlines as $airline)
                        <option value="{{ $airline->id }}" @selected((string) old('airline_id', $addon['airline_id'] ?? '') === (string) $airline->id)>{{ $airline->name }} ({{ $airline->airline_code }})</option>
                    @endforeach
                </select>
            </label>
            <label class="text-sm font-semibold text-slate-700 sm:col-span-2">Description
                <textarea name="description" rows="2" maxlength="2000" class="mt-1.5 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Describe this service">{{ old('description', $addon['description'] ?? '') }}</textarea>
            </label>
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
