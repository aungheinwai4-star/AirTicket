@extends('layouts.admin-dashboard')

@section('title', 'Fare Details')

@section('content')
<section class="space-y-5" aria-labelledby="fare-details-heading">
    @include('dashboard.fares.partials.navigation')

    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <p class="text-xs font-bold uppercase tracking-[0.16em] text-blue-700">Fare details</p>
            <h1 id="fare-details-heading" class="mt-1 text-2xl font-bold tracking-tight text-[#122b56]">{{ $fare['airline'] }}</h1>
            <p class="mt-1 text-sm text-slate-500">{{ $fare['route'] }} <span class="mx-1 text-slate-300">•</span> {{ $fare['class'] }}</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('role.fares.edit', ['fare' => $fare['id']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="pencil" class="h-4 w-4" />Edit Fare</a>
            <a href="{{ route('role.fares.index') }}" class="inline-flex min-h-10 items-center rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">Back to List</a>
        </div>
    </header>

    <div class="grid gap-5 lg:grid-cols-[1.25fr_0.75fr]">
        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            <div class="flex items-start justify-between gap-3 border-b border-slate-100 pb-5">
                <div class="flex items-center gap-3">
                    <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-50 text-blue-700"><x-icon name="plane" class="h-6 w-6" /></span>
                    <div>
                        <h2 class="font-bold text-[#18315d]">{{ $fare['route'] }}</h2>
                        <p class="mt-1 text-sm text-slate-500">{{ $fare['airline'] }}</p>
                    </div>
                </div>
                <span @class([
                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                    'bg-emerald-100 text-emerald-800' => $fare['status'] === 'Active',
                    'bg-slate-100 text-slate-700' => $fare['status'] === 'Inactive',
                ])>{{ $fare['status'] }}</span>
            </div>

            <dl class="mt-5 grid gap-x-6 gap-y-5 sm:grid-cols-2">
                <div><dt class="text-xs font-medium text-slate-500">Cabin Class</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $fare['class'] }}</dd></div>
                <div><dt class="text-xs font-medium text-slate-500">Effective From</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $fare['effective_date'] }}</dd></div>
                <div><dt class="text-xs font-medium text-slate-500">Expires On</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ $fare['expires_date'] ?: 'No expiry date' }}</dd></div>
                <div><dt class="text-xs font-medium text-slate-500">Bookings</dt><dd class="mt-1 text-sm font-semibold text-slate-800">{{ number_format($fare['bookings']) }}</dd></div>
            </dl>
        </article>

        <article class="rounded-xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-5 shadow-sm sm:p-6">
            <h2 class="font-bold text-[#18315d]">Price Breakdown</h2>
            <dl class="mt-5 space-y-4 text-sm">
                <div class="flex items-center justify-between gap-3"><dt class="text-slate-600">Base fare</dt><dd class="font-semibold text-slate-800">${{ number_format($fare['base_fare'], 2) }}</dd></div>
                <div class="flex items-center justify-between gap-3"><dt class="text-slate-600">Taxes & fees</dt><dd class="font-semibold text-slate-800">${{ number_format($fare['tax_fee'], 2) }}</dd></div>
                <div class="flex items-center justify-between gap-3 border-t border-blue-100 pt-4"><dt class="font-bold text-[#18315d]">Total price</dt><dd class="text-xl font-bold text-blue-700">${{ number_format($fare['total_price'], 2) }}</dd></div>
            </dl>
            <p class="mt-5 rounded-lg bg-white/80 p-3 text-xs leading-5 text-slate-500">Displayed fare is per passenger and may be subject to applicable airline terms.</p>
        </article>
    </div>
</section>
@endsection
