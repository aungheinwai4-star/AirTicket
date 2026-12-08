@extends('layouts.admin-dashboard')

@section('title', 'Ticket Records')
@section('description', 'Manage database-backed flight tickets.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Ticket Records</h2>
            <p class="mt-1 text-sm text-slate-500">Database-backed ticket issuance and status records.</p>
        </div>
        @can('create', \App\Models\Ticket::class)
            <a class="btn-primary" href="{{ route('role.ticket-records.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Create ticket
            </a>
        @endcan
    </div>

    @if (session('success'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('success') }}
        </div>
    @endif

    <form method="GET" action="{{ route('role.ticket-records.index') }}" class="surface-card grid gap-3 p-4 sm:grid-cols-3">
        <div class="sm:col-span-2">
            <label for="search" class="sr-only">Search tickets</label>
            <input id="search" name="search" type="search" value="{{ request('search') }}" class="input-control" placeholder="Search ticket number, passenger, booking, flight, or seat">
        </div>
        <div>
            <label for="ticket_status_id" class="sr-only">Ticket status</label>
            <select id="ticket_status_id" name="ticket_status_id" class="input-control">
                <option value="">All statuses</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->id }}" @selected((string) request('ticket_status_id') === (string) $status->id)>
                        {{ $status->label ?: $status->value }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex gap-2 sm:col-span-3">
            <button type="submit" class="btn-primary">Filter tickets</button>
            <a href="{{ route('role.ticket-records.index') }}" class="btn-secondary">Clear</a>
        </div>
    </form>

    <div class="surface-card overflow-hidden">
        @if ($tickets->isNotEmpty())
            <div class="overflow-x-auto">
                <table class="w-full min-w-[62rem] text-left">
                    <thead>
                        <tr class="table-heading border-b border-slate-100">
                            <th class="px-5 py-3.5 font-medium">Ticket number</th>
                            <th class="px-5 py-3.5 font-medium">Passenger / booking</th>
                            <th class="px-5 py-3.5 font-medium">Flight / seat</th>
                            <th class="px-5 py-3.5 font-medium">Status</th>
                            <th class="px-5 py-3.5 font-medium">Issued at</th>
                            <th class="px-5 py-3.5 text-right font-medium">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($tickets as $ticket)
                            @php($statusKey = $ticket->ticketStatus?->key)
                            <tr class="transition-colors hover:bg-slate-50/70">
                                <td class="px-5 py-4">
                                    <a class="font-mono text-sm font-semibold text-blue-700 hover:underline"
                                       href="{{ route('role.ticket-records.show', ['id' => $ticket->id]) }}">
                                        {{ $ticket->ticket_number }}
                                    </a>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $ticket->bookingSeat?->passenger?->first_name }} {{ $ticket->bookingSeat?->passenger?->last_name }}
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        {{ $ticket->bookingSeat?->passenger?->booking?->booking_reference ?: '—' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $ticket->bookingSeat?->flightSeat?->flight?->flight_number ?: '—' }}
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        Seat {{ $ticket->bookingSeat?->flightSeat?->aircraftSeat?->seat_number ?: '—' }}
                                    </p>
                                </td>
                                <td class="px-5 py-4 text-sm text-slate-700">
                                    {{ $ticket->ticketStatus?->label ?: $ticket->ticketStatus?->value ?: '—' }}
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-sm text-slate-700">
                                    {{ $ticket->issued_at?->format('Y-m-d H:i') ?: '—' }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="flex items-center justify-end gap-1.5">
                                        <a class="icon-button"
                                           href="{{ route('role.ticket-records.show', ['id' => $ticket->id]) }}"
                                           aria-label="View ticket {{ $ticket->ticket_number }}">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                        @can('update', $ticket)
                                            @if ($statusKey === 'issued')
                                                <x-crud.edit-button
                                                    :href="route('role.ticket-records.edit', ['id' => $ticket->id])"
                                                    label="Edit ticket"
                                                />
                                            @endif
                                        @endcan
                                        @can('delete', $ticket)
                                            @if ($statusKey !== 'issued')
                                                <x-crud.delete-button
                                                    :action="route('role.ticket-records.destroy', ['id' => $ticket->id])"
                                                    title="Delete ticket record?"
                                                    :message="'Delete ticket ' . $ticket->ticket_number . '? Issued tickets cannot be deleted.'"
                                                    :aria-label="'Delete ticket ' . $ticket->ticket_number"
                                                />
                                            @endif
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @if ($tickets->hasPages())
                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    {{ $tickets->links() }}
                </div>
            @endif
        @else
            <x-crud.empty-state
                icon="ticket"
                title="No ticket records found"
                description="Create a ticket for a fully paid booking seat, or adjust your filters."
            >
                @can('create', \App\Models\Ticket::class)
                    <a class="btn-primary" href="{{ route('role.ticket-records.create') }}">
                        <x-icon name="plus" class="h-4 w-4" /> Create ticket
                    </a>
                @endcan
            </x-crud.empty-state>
        @endif
    </div>
</section>
@endsection
