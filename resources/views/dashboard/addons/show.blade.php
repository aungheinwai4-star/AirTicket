@extends('layouts.admin-dashboard')

@section('title', 'Add-on Details')

@section('content')
<section class="space-y-5" aria-labelledby="addon-details-heading">
    @include('dashboard.addons.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.addons.dashboard') }}" class="hover:text-blue-700">Overview</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.addons.index') }}" class="hover:text-blue-700">Add-ons List</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $addon['name'] }}</span>
    </nav>

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="addon-details-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Add-on Details</h1>
            <p class="mt-1 text-sm text-slate-500">Review service information, rules, and availability.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.addons.edit', ['addon' => $addon['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="pencil" class="h-4 w-4" />Edit Add-on</a>
            <a href="{{ route('role.addons.delete.confirm', ['addon' => $addon['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-rose-200 bg-white px-4 text-sm font-semibold text-rose-700 hover:bg-rose-50"><x-icon name="trash-2" class="h-4 w-4" />Delete</a>
        </div>
    </header>

    <div class="grid gap-5 lg:grid-cols-[minmax(220px,.7fr)_minmax(0,1.3fr)]">
        <div class="flex min-h-64 items-center justify-center rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            @if ($addon['image'])
                <img src="{{ asset('storage/'.$addon['image']) }}" alt="{{ $addon['name'] }}" class="max-h-64 rounded-lg object-contain">
            @else
                <span class="flex h-32 w-32 items-center justify-center rounded-2xl bg-blue-50 text-blue-700"><x-icon name="package-plus" class="h-16 w-16" /></span>
            @endif
        </div>
        <dl class="grid gap-x-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2">
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Add-on Name</dt><dd class="mt-1 font-semibold text-slate-800">{{ $addon['name'] }}</dd></div>
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Type</dt><dd class="mt-1 font-semibold text-slate-800">{{ $addon['type'] }}</dd></div>
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Price</dt><dd class="mt-1 font-semibold text-slate-800">{{ $addon['currency'] }} {{ number_format($addon['price'], 2) }}</dd></div>
            <div class="border-b border-slate-100 py-3"><dt class="text-xs text-slate-500">Status</dt><dd class="mt-1 font-semibold {{ $addon['status'] === 'Active' ? 'text-emerald-700' : 'text-rose-700' }}">{{ $addon['status'] }}</dd></div>
            <div class="border-b border-slate-100 py-3 sm:col-span-2"><dt class="text-xs text-slate-500">Description</dt><dd class="mt-1 text-sm text-slate-700">{{ $addon['description'] ?: 'No description provided.' }}</dd></div>
            <div class="border-b border-slate-100 py-3 sm:col-span-2"><dt class="text-xs text-slate-500">Applicable Airlines</dt><dd class="mt-1 text-sm text-slate-700">{{ implode(', ', $addon['airlines']) }}</dd></div>
            <div class="py-3"><dt class="text-xs text-slate-500">Cabin Availability</dt><dd class="mt-1 text-sm text-slate-700">{{ implode(', ', $rules['cabin_labels']) }}</dd></div>
            <div class="py-3"><dt class="text-xs text-slate-500">Promotional Fares</dt><dd class="mt-1 text-sm text-slate-700">{{ $rules['promo_fares'] ? 'Allowed' : 'Not available' }}</dd></div>
        </dl>
    </div>

    <div class="flex flex-wrap gap-2">
        <a href="{{ route('role.addons.rules.edit', ['addon' => $addon['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit Rules</a>
        <a href="{{ route('role.addons.pricing') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Manage Airline Pricing</a>
        <a href="{{ route('role.addons.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Add-ons</a>
    </div>
</section>
@endsection
