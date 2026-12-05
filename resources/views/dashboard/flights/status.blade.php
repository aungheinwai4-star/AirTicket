@extends('layouts.admin-dashboard')

@section('title', 'Manage Flight Status')

@section('content')
<section class="space-y-5" aria-labelledby="flight-status-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.flights.index') }}" class="hover:text-blue-700">Flight Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Manage Flight Status</span>
    </nav>
    <header>
        <h1 id="flight-status-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="plane" class="h-6 w-6 text-blue-600" /> Manage Flight Status
        </h1>
    </header>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <div class="grid gap-5 lg:grid-cols-[minmax(220px,.65fr)_minmax(0,1.35fr)]">
        <div class="flex min-h-[260px] flex-col items-center justify-center rounded-xl bg-gradient-to-br from-sky-300 via-blue-500 to-blue-800 p-8 text-white shadow-sm">
            <span class="flex h-24 w-24 items-center justify-center rounded-full bg-white/15"><x-icon name="plane" class="h-16 w-16 rotate-[-12deg]" /></span>
            <p class="mt-4 text-lg font-bold">{{ $flight['flight_no'] }}</p>
            <p class="text-sm text-blue-100">{{ $flight['airline'] }}</p>
        </div>
        <form method="POST" action="{{ route('role.flights.status.update', ['flight' => $flight['id']]) }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @method('PUT')
            <p class="text-sm text-slate-600"><span class="font-bold text-slate-800">Flight No.:</span> {{ $flight['flight_no'] }} <span class="mx-3 text-slate-300">|</span><span class="font-bold text-slate-800">Current Status:</span> {{ $flight['status'] }}</p>
            <fieldset class="mt-7">
                <legend class="text-base font-bold text-[#18315d]">Select New Status</legend>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach (['Active' => 'emerald', 'Inactive' => 'amber', 'Suspended' => 'rose'] as $status => $tone)
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="{{ $status }}" @checked(old('status', $flight['status']) === $status) class="peer sr-only">
                            <span @class([
                                'flex min-h-12 items-center justify-center rounded-lg border px-3 text-sm font-bold transition peer-focus:ring-2 peer-focus:ring-blue-500',
                                'border-emerald-200 bg-emerald-50 text-emerald-800 peer-checked:border-emerald-500 peer-checked:bg-emerald-100' => $tone === 'emerald',
                                'border-amber-200 bg-amber-50 text-amber-800 peer-checked:border-amber-500 peer-checked:bg-amber-100' => $tone === 'amber',
                                'border-rose-200 bg-rose-50 text-rose-800 peer-checked:border-rose-500 peer-checked:bg-rose-100' => $tone === 'rose',
                            ])>{{ $status }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="mt-6 block text-sm font-bold text-[#18315d]">
                Reason (Optional)
                <textarea name="reason" rows="3" maxlength="500" class="mt-2 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter reason...">{{ old('reason', $flight['status_reason'] ?? '') }}</textarea>
            </label>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <a href="{{ route('role.flights.show', ['flight' => $flight['id']]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">Update Status</button>
            </div>
        </form>
    </div>
</section>
@endsection
