@extends('layouts.admin-dashboard')

@section('title', $advanced ? 'Search & Filter Bookings' : 'Booking List')

@section('content')
<section class="space-y-5" aria-labelledby="bookings-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Booking Management</span>
        @if ($advanced)<span class="mx-1.5">›</span><span class="text-slate-700">Search &amp; Filter Bookings</span>@endif
    </nav>

    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="bookings-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
                <x-icon name="ticket" class="h-6 w-6 text-blue-600" />{{ $advanced ? 'Search & Filter Bookings' : 'Booking List' }}
            </h1>
            <p class="mt-1 text-sm text-slate-500">Find a booking, review its details, and manage its status.</p>
        </div>
        @can('create', \App\Models\Booking::class)
            <a href="{{ route('role.bookings.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700">
                <x-icon name="plus" class="h-4 w-4" /> Create booking
            </a>
        @endcan
        @if (!$advanced)
            <a href="{{ route('role.bookings.search') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                <x-icon name="search" class="h-4 w-4" /> Search &amp; Filter
            </a>
        @endif
    </header>

    <form method="GET" action="{{ $advanced ? route('role.bookings.search') : route('role.bookings.index') }}" @class([
        'grid gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-sm',
        'sm:grid-cols-2 xl:grid-cols-4' => $advanced,
        'sm:grid-cols-[minmax(0,2fr)_minmax(150px,1fr)_minmax(170px,1fr)_auto]' => !$advanced,
    ])>
        @if ($advanced)
            <label class="text-xs font-semibold text-slate-600">PNR / Booking Reference
                <input name="pnr" value="{{ $filters['pnr'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter PNR...">
            </label>
            <label class="text-xs font-semibold text-slate-600">Passenger Name
                <input name="passenger" value="{{ $filters['passenger'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter name...">
            </label>
            <label class="text-xs font-semibold text-slate-600">Airline
                <input name="airline" value="{{ $filters['airline'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Any airline">
            </label>
            <label class="text-xs font-semibold text-slate-600">Flight Number
                <input name="flight" value="{{ $filters['flight'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Enter flight number...">
            </label>
        @else
            <label class="relative block sm:col-span-1 sm:flex sm:items-end">
                <span class="sr-only">Search bookings</span>
                <x-icon name="search" class="absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
                <input name="search" value="{{ $filters['search'] ?? '' }}" class="min-h-10 w-full rounded-lg border-slate-200 pl-9 text-sm focus:border-blue-500 focus:ring-blue-500" placeholder="Search by PNR, passenger, airline, or flight...">
            </label>
        @endif
        <label class="text-xs font-semibold text-slate-600">Status
            <select name="status" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal text-slate-700 focus:border-blue-500 focus:ring-blue-500">
                <option value="">All Statuses</option>
                @foreach ($statuses as $status)
                    @php($statusLabel = $status->label ?: $status->value)
                    <option value="{{ $statusLabel }}" @selected(($filters['status'] ?? '') === $statusLabel)>{{ $statusLabel }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-xs font-semibold text-slate-600">Booking Date
            <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="mt-1 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
        </label>
        @if ($advanced)
            <div class="flex items-end gap-2 sm:col-span-2 xl:col-span-4">
                <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
                <a href="{{ route('role.bookings.search') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        @else
            <div class="flex items-end">
                <button type="submit" class="inline-flex min-h-10 items-center justify-center gap-2 whitespace-nowrap rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Search</button>
            </div>
        @endif
    </form>

    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[850px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr>
                        <th class="px-4 py-3">#</th><th class="px-4 py-3">PNR</th><th class="px-4 py-3">Passenger</th>
                        <th class="px-4 py-3">Airline</th><th class="px-4 py-3">Flight</th><th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3">Booking Date</th><th class="px-4 py-3 text-right">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($bookings as $index => $booking)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $index + 1 }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-semibold text-[#18315d]">{{ $booking['reference'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $booking['passenger'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $booking['airline'] }}</td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ $booking['flight'] }}</td>
                            <td class="px-4 py-3.5">
                                <span @class([
                                    'inline-flex rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-100 text-emerald-800' => $booking['status'] === 'Confirmed',
                                    'bg-amber-100 text-amber-800' => $booking['status'] === 'Pending',
                                    'bg-rose-100 text-rose-800' => $booking['status'] === 'Cancelled',
                                    'bg-violet-100 text-violet-800' => $booking['status'] === 'Refunded',
                                ])>{{ $booking['status'] }}</span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">{{ \Illuminate\Support\Carbon::parse($booking['date'])->format('M d, Y') }}</td>
                            <td class="px-4 py-3.5 text-right">
                                <div class="inline-flex items-center gap-2">
                                <a href="{{ route('role.bookings.show', ['booking' => $booking['reference']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="View booking {{ $booking['reference'] }}" title="View booking">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>
                                @can('manage flights')
                                    <a href="{{ route('role.bookings.edit', ['id' => $booking['id']]) }}" class="inline-flex h-8 items-center rounded-md border border-slate-200 px-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                                @endcan
                                @can('manage flights')
                                    <form method="POST" action="{{ route('role.bookings.destroy', ['id' => $booking['id']]) }}" onsubmit="return confirm('Delete this booking? Bookings with passengers or payments cannot be deleted.');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="inline-flex h-8 items-center rounded-md border border-rose-200 px-2 text-xs font-semibold text-rose-700 hover:bg-rose-50">Delete</button>
                                    </form>
                                @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="px-4 py-12 text-center text-sm text-slate-500">No bookings match these filters. Try changing your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-slate-100 px-4 py-3 text-xs text-slate-500">
            <span>Showing {{ $bookings->count() }} of {{ $bookings->total() }} bookings</span>
            {{ $bookings->links() }}
        </footer>
    </div>
</section>
@endsection
