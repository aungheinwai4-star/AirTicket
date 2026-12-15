@extends('layouts.admin-dashboard')

@section('title', 'E-Ticket Details')

@section('content')
<section class="space-y-5" aria-labelledby="eticket-details-heading">
    @include('dashboard.etickets.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.etickets.index') }}" class="hover:text-blue-700">E-Ticket Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">E-Ticket Details</span>
    </nav>

    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1 id="eticket-details-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">E-Ticket Details</h1>
            <p class="mt-1 text-sm text-slate-500">PNR: <span class="font-semibold text-slate-700">{{ $ticket['reference'] }}</span></p>
        </div>
        <div class="flex flex-wrap gap-2">
            @can('manage flights')
                <a href="{{ route('role.etickets.edit', ['id' => $ticket['id']]) }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit E-Ticket</a>
                <form method="POST" action="{{ route('role.etickets.destroy', ['id' => $ticket['id']]) }}" onsubmit="return confirm('Delete this e-ticket?');">
                    @csrf @method('DELETE')
                    <button type="submit" class="inline-flex min-h-10 items-center rounded-lg border border-rose-200 bg-white px-4 text-sm font-semibold text-rose-700 hover:bg-rose-50">Delete</button>
                </form>
            @endcan
            <a href="{{ route('role.etickets.index') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="arrow-left" class="h-4 w-4" />Back to List</a>
        </div>
    </header>

    <div class="grid items-start gap-5 lg:grid-cols-[minmax(230px,0.9fr)_minmax(300px,1.15fr)_minmax(180px,0.6fr)]">
        <div>@include('dashboard.etickets.partials.card', ['ticket' => $ticket])</div>

        <div class="space-y-5">
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="border-b border-slate-100 pb-3 font-bold text-[#18315d]">Passenger Information</h2>
                <dl class="mt-4 space-y-3 text-sm">
                    <div class="flex gap-3"><dt class="w-20 shrink-0 text-slate-500">Name</dt><dd class="font-semibold text-slate-800">{{ $ticket['passenger'] }}</dd></div>
                    <div class="flex gap-3"><dt class="w-20 shrink-0 text-slate-500">Passport</dt><dd class="font-medium text-slate-700">{{ $ticket['passport_number'] }}</dd></div>
                    <div class="flex gap-3"><dt class="w-20 shrink-0 text-slate-500">Gender</dt><dd class="font-medium text-slate-700">{{ $ticket['gender'] }}</dd></div>
                    <div class="flex gap-3"><dt class="w-20 shrink-0 text-slate-500">Email</dt><dd class="break-all font-medium text-slate-700">{{ $ticket['email'] }}</dd></div>
                    <div class="flex gap-3"><dt class="w-20 shrink-0 text-slate-500">Phone</dt><dd class="font-medium text-slate-700">{{ $ticket['phone'] }}</dd></div>
                </dl>
            </article>
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <h2 class="border-b border-slate-100 pb-3 font-bold text-[#18315d]">Flight Information</h2>
                <dl class="mt-4 grid gap-3 text-sm sm:grid-cols-2">
                    <div><dt class="text-slate-500">Airline</dt><dd class="mt-1 font-semibold text-slate-800">{{ $ticket['airline'] }}</dd></div>
                    <div><dt class="text-slate-500">Flight</dt><dd class="mt-1 font-semibold text-slate-800">{{ $ticket['flight'] }}</dd></div>
                    <div class="sm:col-span-2"><dt class="text-slate-500">Route</dt><dd class="mt-1 font-semibold text-slate-800">{{ $ticket['route'] }}</dd></div>
                    <div><dt class="text-slate-500">Date</dt><dd class="mt-1 font-semibold text-slate-800">{{ \Illuminate\Support\Carbon::parse($ticket['issue_date'])->format('M d, Y') }}</dd></div>
                    <div><dt class="text-slate-500">Seat</dt><dd class="mt-1 font-semibold text-slate-800">{{ $ticket['seat'] }}</dd></div>
                </dl>
            </article>
        </div>

        <aside class="rounded-xl border border-slate-200 bg-white p-4 shadow-sm">
            <h2 class="font-bold text-[#18315d]">Actions</h2>
            <div class="mt-4 space-y-2">
                <a href="{{ route('role.etickets.download', ['ticket' => $ticket['reference']]) }}" class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg bg-blue-600 px-3 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="download" class="h-4 w-4" />Download E-Ticket</a>
                <a href="{{ route('role.etickets.print', ['ticket' => $ticket['reference']]) }}" class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="ticket" class="h-4 w-4" />Print E-Ticket</a>
                <a href="{{ route('role.etickets.status', ['pnr' => $ticket['reference']]) }}" class="inline-flex min-h-10 w-full items-center justify-center gap-2 rounded-lg border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="settings" class="h-4 w-4" />Manage Status</a>
            </div>
            <div class="mt-4 rounded-lg bg-slate-50 p-3">
                <p class="text-xs text-slate-500">Total amount</p>
                <p class="mt-1 text-lg font-bold text-[#18315d]">{{ $ticket['currency'] }} {{ number_format($ticket['total_amount'], 2) }}</p>
            </div>
        </aside>
    </div>
</section>
@endsection
