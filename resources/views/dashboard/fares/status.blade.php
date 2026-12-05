@extends('layouts.admin-dashboard')

@section('title', 'Fare Status Management')

@section('content')
<section class="space-y-5" aria-labelledby="fare-status-heading">
    @include('dashboard.fares.partials.navigation')

    <header>
        <h1 id="fare-status-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Fare Status Management</h1>
        <p class="mt-1 text-sm text-slate-500">Turn fares on or off, then save your changes when ready.</p>
    </header>

    <form method="POST" action="{{ route('role.fares.status.update') }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PUT')
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Airline & Route</th><th class="px-4 py-3">Cabin Class</th><th class="px-4 py-3">Fare</th><th class="px-4 py-3">Current Status</th><th class="px-4 py-3 text-right">Availability</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($fares as $fare)
                        <tr class="text-slate-700 hover:bg-slate-50" x-data="{ enabled: @js($fare['status'] === 'Active') }">
                            <td class="px-4 py-3.5"><p class="font-semibold text-[#18315d]">{{ $fare['airline'] }}</p><p class="mt-0.5 text-xs text-slate-500">{{ $fare['route'] }}</p></td>
                            <td class="px-4 py-3.5">{{ $fare['class'] }}</td>
                            <td class="px-4 py-3.5 font-semibold">${{ number_format($fare['total_price'], 2) }}</td>
                            <td class="px-4 py-3.5"><span x-text="enabled ? 'Active' : 'Inactive'" :class="enabled ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700'" class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold">{{ $fare['status'] }}</span></td>
                            <td class="px-4 py-3.5 text-right">
                                <input type="hidden" name="statuses[{{ $fare['id'] }}]" value="{{ $fare['status'] }}" :value="enabled ? 'Active' : 'Inactive'">
                                <button type="button" @click="enabled = !enabled" :aria-checked="enabled" role="switch" aria-label="Toggle availability for {{ $fare['airline'] }} {{ $fare['route'] }}" :class="enabled ? 'bg-blue-600' : 'bg-slate-300'" class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">
                                    <span :class="enabled ? 'translate-x-6' : 'translate-x-1'" class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition-transform"></span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-slate-500">No fares are available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex justify-end border-t border-slate-100 px-4 py-3">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Save Status Changes</button>
        </footer>
    </form>
</section>
@endsection
