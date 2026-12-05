@extends('layouts.admin-dashboard')

@section('title', 'Manage Airline Status')

@section('content')
<section class="space-y-5" aria-labelledby="airline-status-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airlines.index') }}" class="hover:text-blue-700">Airline Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Manage Status</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header>
        <h1 id="airline-status-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="plane" class="h-6 w-6 text-blue-600" />Manage Airline Status</h1>
        <p class="mt-1 text-sm text-slate-500">Activate or deactivate an airline.</p>
    </header>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[650px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Airline Name</th><th class="px-4 py-3">IATA Code</th><th class="px-4 py-3">Current Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($airlines as $airline)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $airline['name'] }}</td>
                            <td class="px-4 py-3.5">{{ $airline['iata_code'] }}</td>
                            <td class="px-4 py-3.5"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $airline['status'] === 'Active', 'bg-rose-100 text-rose-800' => $airline['status'] === 'Inactive'])>{{ $airline['status'] }}</span></td>
                            <td class="px-4 py-3.5 text-right">
                                <form method="POST" action="{{ route('role.airlines.status.update', ['airline' => $airline['id']]) }}">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="{{ $airline['status'] === 'Active' ? 'Inactive' : 'Active' }}">
                                    <button type="submit" class="inline-flex min-h-9 items-center justify-center rounded-lg bg-blue-600 px-4 text-xs font-semibold text-white hover:bg-blue-700">{{ $airline['status'] === 'Active' ? 'Deactivate' : 'Activate' }}</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="flex justify-end"><a href="{{ route('role.airlines.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Airlines</a></div>
</section>
@endsection
