@extends('layouts.admin-dashboard')

@section('title', 'Cancellation Management')

@section('content')
<section class="space-y-5" aria-labelledby="cancellations-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Cancellation Management</span>
    </nav>

    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 id="cancellations-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Cancellation Management</h1>
            <p class="mt-1 text-sm text-slate-500">Review customer and administrator cancellation requests before changing tickets or releasing seats.</p>
        </div>
        <a href="{{ route('role.cancellation-policies.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-blue-200 bg-white px-4 text-sm font-semibold text-blue-700 shadow-sm hover:bg-blue-50">
            Manage cancellation policies
        </a>
    </header>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
    @endif

    <form method="GET" class="grid gap-2 rounded-xl border border-slate-200 bg-white p-2.5 shadow-sm sm:grid-cols-2 lg:grid-cols-8">
        <label class="relative block sm:col-span-2 lg:col-span-2">
            <span class="sr-only">Search cancellations</span>
            <svg class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <circle cx="11" cy="11" r="7"/>
                <path d="m20 20-4-4"/>
            </svg>
            <input name="search" value="{{ $filters['search'] ?? '' }}" placeholder="Cancellation or booking reference" class="min-h-9 w-full rounded-lg border-slate-200 bg-white pl-9 text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label>
            <span class="sr-only">Status</span>
            <select name="status" class="min-h-9 w-full rounded-lg border-slate-200 bg-white text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All statuses</option>
                @foreach (['pending-review' => 'Pending Review', 'approved' => 'Approved', 'rejected' => 'Rejected', 'completed' => 'Completed'] as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['status'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="sr-only">Airline</span>
            <select name="airline_id" class="min-h-9 w-full rounded-lg border-slate-200 bg-white text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
                <option value="">All airlines</option>
                @foreach ($airlines as $airline)
                    <option value="{{ $airline->id }}" @selected((string) ($filters['airline_id'] ?? '') === (string) $airline->id)>{{ $airline->name }}</option>
                @endforeach
            </select>
        </label>
        <label>
            <span class="sr-only">From date</span>
            <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" aria-label="From date" class="min-h-9 w-full rounded-lg border-slate-200 bg-white text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </label>
        <label>
            <span class="sr-only">To date</span>
            <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" aria-label="To date" class="min-h-9 w-full rounded-lg border-slate-200 bg-white text-sm shadow-sm focus:border-blue-500 focus:ring-blue-500">
        </label>
        <div class="flex items-center gap-2 sm:col-span-2 lg:col-span-2">
            <button type="submit" class="inline-flex min-h-9 items-center justify-center rounded-lg bg-blue-700 px-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800">Apply</button>
            <a href="{{ route('role.cancellations.index') }}" class="inline-flex min-h-9 items-center justify-center whitespace-nowrap rounded-lg border border-slate-200 bg-white px-3 text-sm font-semibold text-slate-700 shadow-sm transition hover:bg-slate-50">Clear filters</a>
        </div>
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-4 py-3">Cancellation</th>
                        <th class="px-4 py-3">Booking / Passenger</th>
                        <th class="px-4 py-3">Airline / Flight</th>
                        <th class="px-4 py-3">Reason</th>
                        <th class="px-4 py-3">Fee / Refund</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Requested</th>
                        <th class="px-4 py-3">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($cancellations as $cancellation)
                        @php
                            $booking = $cancellation->booking;
                            $flight = $booking->flight;
                            $statusKey = $cancellation->status?->key ?: 'unknown';
                            $badgeClass = match ($statusKey) {
                                'completed' => 'bg-emerald-100 text-emerald-800',
                                'approved' => 'bg-blue-100 text-blue-800',
                                'rejected' => 'bg-rose-100 text-rose-800',
                                'pending-review' => 'bg-amber-100 text-amber-800',
                                default => 'bg-slate-100 text-slate-700',
                            };
                        @endphp
                        <tr>
                            <td class="whitespace-nowrap px-4 py-3 font-mono font-semibold text-slate-800">{{ $cancellation->reference ?: 'CAN'.$cancellation->id }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                <div class="font-semibold">{{ $booking->pnr ?: $booking->booking_reference }}</div>
                                <div class="text-xs text-slate-500">{{ $cancellation->passengers->map(fn ($item) => trim(($item->passenger?->first_name ?? '').' '.($item->passenger?->last_name ?? '')))->filter()->join(', ') ?: $booking->user?->email ?: '—' }}</div>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                <div>{{ $flight?->airline?->name ?: '—' }}</div>
                                <div class="text-xs text-slate-500">{{ $flight?->flight_number ?: 'Multiple flights' }}</div>
                            </td>
                            <td class="max-w-xs px-4 py-3 text-slate-700">{{ $cancellation->reason }}</td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-700">
                                <div>{{ number_format((float) $cancellation->cancellation_fee, 2) }} fee</div>
                                <div class="text-xs text-slate-500">{{ number_format((float) $cancellation->refund_amount, 2) }} refund</div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $badgeClass }}">{{ $cancellation->status?->label ?: 'Unknown' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3 text-slate-600">{{ $cancellation->requested_at?->format('M d, Y H:i') ?: '—' }}</td>
                            <td class="whitespace-nowrap px-4 py-3">
                                <a class="font-semibold text-blue-700 hover:underline" href="{{ route('role.cancellations.show', ['cancellation' => $cancellation->id]) }}">Review</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-10 text-center text-slate-500">No cancellation requests match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $cancellations->links() }}</div>
    </div>
</section>
@endsection
