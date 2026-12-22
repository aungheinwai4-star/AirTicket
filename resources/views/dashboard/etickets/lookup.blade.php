@extends('layouts.admin-dashboard')

@section('title', 'Ticket Details')

@section('content')
<section class="space-y-5" aria-labelledby="eticket-lookup-heading">
    @include('dashboard.etickets.partials.navigation')

    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.etickets.index') }}" class="hover:text-blue-700">E-Ticket Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Ticket Details</span>
    </nav>

    <header>
        <h1 id="eticket-lookup-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Find Ticket Details</h1>
        <p class="mt-1 text-sm text-slate-500">Enter a ticket number, booking PNR, or booking reference. If the booking has multiple passengers, you can choose the correct ticket from the matching results.</p>
    </header>

    <form method="POST" action="{{ route('role.etickets.lookup.submit') }}" class="max-w-3xl rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        @csrf
        <label for="ticket-pnr" class="text-sm font-semibold text-slate-700">Ticket Number / PNR / Booking Reference <span class="text-rose-600">*</span></label>
        <div class="mt-2 flex flex-col gap-2 sm:flex-row">
            <input id="ticket-pnr" name="pnr" value="{{ old('pnr') }}" required maxlength="100" placeholder="e.g. SJ2026117001 or PNR-TICKET-1001" class="min-h-11 min-w-0 flex-1 rounded-lg border-slate-200 text-sm uppercase focus:border-blue-500 focus:ring-blue-500">
            <button type="submit" class="inline-flex min-h-11 items-center justify-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="search" class="h-4 w-4" />Find E-Ticket</button>
        </div>
        <p class="mt-2 text-xs text-slate-500">You can also open ticket details using the view button on the E-Ticket List.</p>
    </form>

    <a href="{{ route('role.etickets.index') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-blue-700 hover:text-blue-800"><x-icon name="arrow-left" class="h-4 w-4" />Back to E-Ticket List</a>
</section>
@endsection
