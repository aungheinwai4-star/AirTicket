@extends('layouts.admin-dashboard')

@section('title', 'Manage Passenger Account Status')

@section('content')
<section class="space-y-5" aria-labelledby="passenger-status-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.passengers.index') }}" class="hover:text-blue-700">Passenger Management</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.passengers.show', ['passenger' => $passenger['id']]) }}" class="hover:text-blue-700">Passenger Details</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Account Status</span>
    </nav>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif

    <h1 id="passenger-status-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Manage Passenger Account Status</h1>

    <div class="grid gap-5 lg:grid-cols-[minmax(190px,.55fr)_minmax(0,1.7fr)]">
        <aside class="flex flex-col items-center self-start rounded-xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            @include('dashboard.passengers.avatar')
            <h2 class="mt-3 font-bold text-[#18315d]">{{ $passenger['name'] }}</h2>
            <span @class([
                'mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                'bg-emerald-100 text-emerald-800' => $passenger['status'] === 'Active',
                'bg-rose-100 text-rose-800' => $passenger['status'] === 'Suspended',
            ])>{{ $passenger['status'] }}</span>
        </aside>

        <form
            method="POST"
            action="{{ route('role.passengers.status.update', ['passenger' => $passenger['id']]) }}"
            class="rounded-xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8"
            x-data="{ isActive: @js($passenger['status'] === 'Active') }"
        >
            @csrf
            @method('PUT')
            <h2 class="text-lg font-bold text-[#18315d]">Account Status</h2>
            <p class="mt-1 text-sm text-slate-500">Activate or suspend this passenger's account.</p>

            <div class="mt-6 flex flex-wrap items-center gap-3">
                <button
                    type="button"
                    role="switch"
                    :aria-checked="isActive.toString()"
                    aria-label="Passenger account active"
                    @click="isActive = !isActive"
                    class="relative inline-flex h-7 w-12 items-center rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2"
                    :class="isActive ? 'bg-emerald-500' : 'bg-slate-300'"
                >
                    <span class="inline-block h-5 w-5 rounded-full bg-white shadow transition-transform" :class="isActive ? 'translate-x-6' : 'translate-x-1'"></span>
                </button>
                <span class="text-sm font-semibold text-slate-800" x-text="isActive ? 'Active' : 'Suspended'">{{ $passenger['status'] }}</span>
                <input type="hidden" name="status" :value="isActive ? 'Active' : 'Suspended'">
            </div>

            <div class="mt-3 rounded-lg bg-slate-50 p-4 text-sm text-slate-600">
                <p x-show="isActive">This passenger can use their account and make bookings.</p>
                <p x-show="!isActive">This passenger will not be able to use their account while suspended.</p>
            </div>

            <div class="mt-7 flex flex-wrap justify-end gap-3">
                <a href="{{ route('role.passengers.show', ['passenger' => $passenger['id']]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">Update Status</button>
            </div>
        </form>
    </div>
</section>
@endsection
