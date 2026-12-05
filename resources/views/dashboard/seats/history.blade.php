@extends('layouts.admin-dashboard')

@section('title', 'Seat History')

@section('content')
<section class="space-y-5" aria-labelledby="seat-history-heading">
    @include('dashboard.seats.partials.navigation')

    <header>
        <h1 id="seat-history-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Seat History</h1>
        <p class="mt-1 text-sm text-slate-500">Track seat layout and rule changes.</p>
    </header>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Date &amp; Time</th><th class="px-4 py-3">Admin</th><th class="px-4 py-3">Action</th><th class="px-4 py-3">Aircraft</th><th class="px-4 py-3">Details</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($history as $entry)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="whitespace-nowrap px-4 py-3.5">{{ \Illuminate\Support\Carbon::parse($entry['date'])->format('Y-m-d H:i') }}</td>
                            <td class="px-4 py-3.5">{{ $entry['user'] }}</td>
                            <td class="px-4 py-3.5 font-medium">{{ $entry['action'] }}</td>
                            <td class="px-4 py-3.5">{{ $entry['aircraft'] }}</td>
                            <td class="px-4 py-3.5">{{ $entry['details'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-slate-500">No seat management activity recorded yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">Showing {{ count($history) }} recent changes</footer>
    </div>
</section>
@endsection
