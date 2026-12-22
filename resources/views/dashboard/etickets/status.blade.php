@extends('layouts.admin-dashboard')

@section('title', 'Manage E-Ticket Status')

@section('content')
<section class="space-y-5" aria-labelledby="eticket-status-heading">
    @include('dashboard.etickets.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.etickets.index') }}" class="hover:text-blue-700">E-Ticket Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Ticket Status</span>
    </nav>

    <header>
        <h1 id="eticket-status-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Manage Ticket Status</h1>
        <p class="mt-1 text-sm text-slate-500">Update an e-ticket's validity and add an optional note to the status history.</p>
    </header>

    <div class="grid items-start gap-5 xl:grid-cols-[1.4fr_0.8fr]">
        <form method="POST" action="{{ route('role.etickets.status.update') }}" class="space-y-4 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
            @csrf
            @method('PUT')
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-sm font-semibold text-slate-700">Ticket Number / PNR / Booking Reference <span class="text-rose-600">*</span>
                    <input name="pnr" value="{{ old('pnr', $pnr) }}" required maxlength="100" placeholder="Enter ticket number or booking reference..." class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal uppercase focus:border-blue-500 focus:ring-blue-500">
                    @error('pnr')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
                </label>
                <label class="text-sm font-semibold text-slate-700">Status <span class="text-rose-600">*</span>
                    <select name="status" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                        @foreach ($statuses as $status)
                            <option value="{{ $status }}" @selected(old('status', $ticket['status'] ?? 'Active') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                </label>
            </div>
            @if ($ticket)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-lg bg-blue-50 px-4 py-3">
                    <div>
                        <p class="text-xs text-slate-500">Selected passenger</p>
                        <p class="mt-0.5 text-sm font-semibold text-[#18315d]">{{ $ticket['passenger'] }} · {{ $ticket['flight'] }}</p>
                    </div>
                    <span class="rounded-full bg-white px-2.5 py-1 text-xs font-semibold text-slate-700">Current: {{ $ticket['status'] }}</span>
                </div>
            @elseif ($matchingTickets->isNotEmpty())
                <div class="space-y-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
                    <p role="status">Multiple e-tickets match this booking. Choose the passenger ticket whose status you want to update.</p>
                    <ul class="space-y-2">
                        @foreach ($matchingTickets as $matchingTicket)
                            <li>
                                <a href="{{ route('role.etickets.status', ['pnr' => $matchingTicket['reference']]) }}" class="font-semibold text-blue-700 underline hover:text-blue-800">
                                    {{ $matchingTicket['passenger'] }} — {{ $matchingTicket['reference'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @elseif ($pnr !== '')
                <p role="status" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">No e-ticket was found for ticket number, PNR, or booking reference {{ $pnr }}. Check the reference and try again.</p>
            @endif
            <label class="block text-sm font-semibold text-slate-700">Remarks <span class="font-normal text-slate-400">(Optional)</span>
                <textarea name="remarks" rows="4" maxlength="500" placeholder="Add a note about this status change..." class="mt-1.5 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">{{ old('remarks') }}</textarea>
                @error('remarks')<span class="mt-1 block text-xs text-rose-700">{{ $message }}</span>@enderror
            </label>
            <div class="flex justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('role.etickets.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-600 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Update Status</button>
            </div>
        </form>

        <aside class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
            <h2 class="font-bold text-[#18315d]">Status Types</h2>
            <p class="mt-1 text-xs text-slate-500">Use these statuses consistently across all issued tickets.</p>
            <dl class="mt-4 space-y-3">
                @foreach ([
                    ['name' => 'Active', 'description' => 'Ticket is valid and can be used.', 'tone' => 'bg-emerald-500', 'text' => 'text-emerald-800'],
                    ['name' => 'Used', 'description' => 'Ticket has been used for travel.', 'tone' => 'bg-amber-500', 'text' => 'text-amber-800'],
                    ['name' => 'Cancelled', 'description' => 'Ticket has been cancelled.', 'tone' => 'bg-rose-500', 'text' => 'text-rose-800'],
                    ['name' => 'Refunded', 'description' => 'Ticket has been refunded.', 'tone' => 'bg-violet-500', 'text' => 'text-violet-800'],
                ] as $statusType)
                    <div class="flex gap-3 rounded-lg bg-slate-50 p-3">
                        <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $statusType['tone'] }}"></span>
                        <div>
                            <dt class="text-sm font-semibold {{ $statusType['text'] }}">{{ $statusType['name'] }}</dt>
                            <dd class="mt-0.5 text-xs leading-5 text-slate-500">{{ $statusType['description'] }}</dd>
                        </div>
                    </div>
                @endforeach
            </dl>
        </aside>
    </div>
</section>
@endsection
