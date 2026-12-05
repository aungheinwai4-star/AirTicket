@extends('layouts.admin-dashboard')

@section('title', 'Booking History')

@section('content')
<section class="space-y-5" aria-labelledby="booking-history-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.bookings.index') }}" class="hover:text-blue-700">Booking Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Booking History</span>
    </nav>
    <header>
        <h1 id="booking-history-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Booking History</h1>
        <p class="mt-1 text-sm text-slate-500">Review booking records and status changes.</p>
    </header>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">PNR</th><th class="px-4 py-3">Airline</th><th class="px-4 py-3">Flight</th><th class="px-4 py-3">Date</th><th class="px-4 py-3">Status</th><th class="px-4 py-3">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($bookings as $booking)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3.5 font-semibold">{{ $booking['reference'] }}</td>
                            <td class="px-4 py-3.5">{{ $booking['airline'] }}</td>
                            <td class="px-4 py-3.5">{{ $booking['flight'] }}</td>
                            <td class="px-4 py-3.5">{{ \Illuminate\Support\Carbon::parse($booking['date'])->format('M d, Y') }}</td>
                            <td class="px-4 py-3.5">{{ $booking['status'] }}</td>
                            <td class="px-4 py-3.5"><a class="font-semibold text-blue-700 hover:underline" href="{{ route('role.bookings.show', ['booking' => $booking['reference']]) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <section class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="status-changes-heading">
        <div class="border-b border-slate-100 px-4 py-4">
            <h2 id="status-changes-heading" class="font-bold text-[#18315d]">Recent Status Changes</h2>
        </div>
        @if ($history->isEmpty())
            <p class="px-4 py-8 text-center text-sm text-slate-500">No status changes yet. Updates will be recorded here.</p>
        @else
            <ul class="divide-y divide-slate-100">
                @foreach ($history as $entry)
                    <li class="flex flex-wrap items-start justify-between gap-2 px-4 py-3 text-sm">
                        <div><a href="{{ route('role.bookings.show', ['booking' => $entry['reference']]) }}" class="font-semibold text-blue-700 hover:underline">{{ $entry['reference'] }}</a><span class="mx-2 text-slate-300">·</span><span class="text-slate-700">{{ $entry['details'] }}</span></div>
                        <time class="text-xs text-slate-500" datetime="{{ $entry['date'] }}">{{ \Illuminate\Support\Carbon::parse($entry['date'])->format('M d, Y H:i') }}</time>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>
</section>
@endsection
