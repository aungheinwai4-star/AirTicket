@extends('layouts.admin-dashboard')

@section('title', 'Airline Details')

@section('content')
<section class="space-y-5" aria-labelledby="airline-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airlines.index') }}" class="hover:text-blue-700">Airline Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Airline Details</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header class="flex flex-wrap items-center justify-between gap-3">
        <h1 id="airline-details-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="plane" class="h-6 w-6 text-blue-600" />Airline Details</h1>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('role.airlines.edit', ['airline' => $airline['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="pencil" class="h-4 w-4" />Edit Airline</a>
            <a href="{{ route('role.airlines.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Airlines</a>
        </div>
    </header>
    <div class="grid gap-5 xl:grid-cols-[minmax(240px,.75fr)_minmax(0,1.5fr)]">
        <article class="flex flex-col items-center justify-center rounded-xl border border-slate-200 bg-white p-7 text-center shadow-sm">
            @if ($airline['logo'])
                <img src="{{ asset('storage/'.$airline['logo']) }}" alt="{{ $airline['name'] }} logo" class="h-24 w-24 rounded-full object-contain p-3">
            @else
                <span class="flex h-24 w-24 items-center justify-center rounded-full bg-blue-50 p-5 text-blue-700" aria-hidden="true"><x-icon name="plane" class="h-full w-full" /></span>
            @endif
            <h2 class="mt-4 text-xl font-bold text-[#18315d]">{{ $airline['name'] }}</h2>
            <p class="mt-1 font-semibold text-slate-500">({{ $airline['iata_code'] }})</p>
            <span @class([
                'mt-3 inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                'bg-emerald-100 text-emerald-800' => $airline['status'] === 'Active',
                'bg-rose-100 text-rose-800' => $airline['status'] === 'Inactive',
            ])>{{ $airline['status'] }}</span>
        </article>
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-[#18315d]">Airline Information</h2>
            <dl class="mt-2 grid gap-x-6 text-sm sm:grid-cols-[minmax(130px,.55fr)_minmax(0,1.45fr)]">
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">IATA Code</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $airline['iata_code'] }}</dd>
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Website</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">@if ($airline['website'])<a href="{{ $airline['website'] }}" target="_blank" rel="noopener noreferrer" class="break-all text-blue-700 hover:underline">{{ $airline['website'] }}</a>@else Not provided @endif</dd>
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Country</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $airline['country'] }}</dd>
                <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Contact</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $airline['contact'] ?: 'Not provided' }}</dd>
                <dt class="py-3 font-semibold text-slate-500">Description</dt><dd class="py-3 font-medium text-slate-800">{{ $airline['description'] ?: 'Not provided' }}</dd>
            </dl>
        </article>
    </div>
    <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        <h2 class="border-b border-slate-100 pb-3 text-base font-bold text-[#18315d]">Additional Information</h2>
        <dl class="grid gap-4 pt-4 text-sm sm:grid-cols-2">
            <div class="flex items-start gap-3"><x-icon name="calendar-days" class="mt-0.5 h-5 w-5 shrink-0 text-blue-600" /><div><dt class="font-semibold text-slate-500">Founded</dt><dd class="mt-1 font-medium text-slate-800">{{ $airline['founded_year'] ?: 'Not provided' }}</dd></div></div>
            <div class="flex items-start gap-3"><x-icon name="map-pin" class="mt-0.5 h-5 w-5 shrink-0 text-blue-600" /><div><dt class="font-semibold text-slate-500">Headquarters</dt><dd class="mt-1 font-medium text-slate-800">{{ $airline['headquarters'] ?: 'Not provided' }}</dd></div></div>
        </dl>
    </article>
</section>
@endsection
