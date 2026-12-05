@extends('layouts.admin-dashboard')

@section('title', 'Customer Booking History')

@section('content')
<section class="space-y-5" aria-labelledby="passenger-history-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.passengers.index') }}" class="hover:text-blue-700">Customer Management</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.passengers.show', ['passenger' => $passenger['id']]) }}" class="hover:text-blue-700">Customer Details</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Booking History</span>
    </nav>
    <header>
        <h1 id="passenger-history-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Customer Booking History</h1>
    </header>
    <div class="grid gap-5 lg:grid-cols-[minmax(190px,.55fr)_minmax(0,1.7fr)]">
        <aside class="flex flex-col items-center self-start rounded-xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            @include('dashboard.passengers.avatar')
            <h2 class="mt-3 font-bold text-[#18315d]">{{ $passenger['name'] }}</h2>
            <p class="mt-5 text-xs font-semibold uppercase tracking-wide text-slate-500">Total Bookings</p>
            <p class="mt-1 text-2xl font-extrabold text-blue-700">{{ $passenger['totalBookings'] }}</p>
        </aside>
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[690px] border-collapse text-left text-sm">
                    <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                        <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Booking Ref</th><th class="px-4 py-3">Flight</th><th class="px-4 py-3">From → To</th><th class="px-4 py-3">Booking Date</th><th class="px-4 py-3">Status</th></tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($passenger['bookings'] as $booking)
                            <tr class="text-slate-700 hover:bg-slate-50">
                                <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                                <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $booking['reference'] }}</td>
                                <td class="px-4 py-3.5">{{ $booking['flight'] }}</td>
                                <td class="px-4 py-3.5">{{ $booking['route'] }}</td>
                                <td class="whitespace-nowrap px-4 py-3.5">{{ \Illuminate\Support\Carbon::parse($booking['date'])->format('M d, Y') }}</td>
                                <td class="px-4 py-3.5">
                                    <span @class([
                                        'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                        'bg-emerald-100 text-emerald-800' => $booking['status'] === 'Confirmed',
                                        'bg-rose-100 text-rose-800' => $booking['status'] === 'Cancelled',
                                        'bg-amber-100 text-amber-800' => !in_array($booking['status'], ['Confirmed', 'Cancelled'], true),
                                    ])>{{ $booking['status'] }}</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-12 text-center text-sm text-slate-500">No booking history is available for this customer.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <footer class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">Demo booking history · Live booking data is not connected.</footer>
        </div>
    </div>
    <div class="flex justify-end">
        <a href="{{ route('role.passengers.show', ['passenger' => $passenger['id']]) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Customer Details</a>
    </div>
</section>
@endsection
