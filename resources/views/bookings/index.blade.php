@extends('layouts.admin-dashboard')

@section('title', 'Booking Records')
@section('description', 'Manage database-backed flight bookings.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Booking Records</h2>
            <p class="mt-1 text-sm text-slate-500">Database-backed bookings and calculated totals.</p>
        </div>
        @can('create', \App\Models\Booking::class)
            <a class="btn-primary" href="{{ route('role.booking-records.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Create booking
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <div class="surface-card overflow-hidden">
        @if ($bookings->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[60rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Reference / PNR</th>
                            <th class="px-5 py-3.5 font-medium">Customer</th>
                            <th class="px-5 py-3.5 font-medium">Flight</th>
                            <th class="px-5 py-3.5 font-medium">Status</th>
                            <th class="px-5 py-3.5 font-medium">Total</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($bookings as $booking)
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <a class="font-mono text-sm font-semibold text-blue-700 hover:underline"
                                       href="{{ route('role.booking-records.show', ['id' => $booking->id]) }}">
                                        {{ $booking->booking_reference }}
                                    </a>
                                    <p class="mt-0.5 text-xs text-slate-500">PNR: {{ $booking->pnr ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $booking->user?->name ?: $booking->user?->email ?: '—' }}
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $booking->flight?->flight_number ?: '—' }}
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $booking->flight?->airline?->name ?: '—' }}</p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $booking->status?->label ?: $booking->status?->value ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm font-semibold text-slate-900">
                                    {{ $booking->currency?->value }} {{ number_format((float) $booking->total_amount, 2) }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button"
                                           href="{{ route('role.booking-records.show', ['id' => $booking->id]) }}"
                                           aria-label="View booking {{ $booking->booking_reference }}">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $booking)
                                            <x-crud.edit-button
                                                :href="route('role.booking-records.edit', ['id' => $booking->id])"
                                                label="Edit booking"
                                            />
                                        @endcan
                                        @can('delete', $booking)
                                            <x-crud.delete-button
                                                :action="route('role.booking-records.destroy', ['id' => $booking->id])"
                                                title="Delete booking?"
                                                :message="'Delete booking ' . $booking->booking_reference . '? Bookings with passengers or payments must be cancelled instead.'"
                                                :aria-label="'Delete booking ' . $booking->booking_reference"
                                            />
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($bookings->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $bookings->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="ticket"
                title="No booking records yet"
                description="Create the first database-backed booking record."
            >
                @can('create', \App\Models\Booking::class)
                    <a class="btn-primary" href="{{ route('role.booking-records.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> Create booking
                    </a>
                @endcan
            </x-crud.empty-state>
        @endif
    </div>
</section>
@endsection
