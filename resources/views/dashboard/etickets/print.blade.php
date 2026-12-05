@extends('layouts.admin-dashboard')

@section('title', 'Print E-Ticket')

@section('content')
<section class="space-y-5" aria-labelledby="eticket-print-heading">
    @include('dashboard.etickets.partials.navigation')

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="eticket-print-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Download / Print E-Ticket</h1>
            <p class="mt-1 text-sm text-slate-500">Preview the ticket before printing or downloading the PDF.</p>
        </div>
        <div class="flex gap-2">
            <a href="{{ route('role.etickets.download', ['ticket' => $ticket['reference']]) }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="download" class="h-4 w-4" />Download PDF</a>
            <button type="button" x-data @click="window.print()" class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="ticket" class="h-4 w-4" />Print</button>
        </div>
    </header>
    <div id="eticket-print-content" class="mx-auto max-w-xl">
        @include('dashboard.etickets.partials.card', ['ticket' => $ticket])
    </div>
</section>
<style>
    @media print {
        body * { visibility: hidden; }
        #eticket-print-content, #eticket-print-content * { visibility: visible; }
        #eticket-print-content { position: absolute; left: 0; top: 0; width: 100%; max-width: none; border: 0; box-shadow: none; }
    }
</style>
@endsection
