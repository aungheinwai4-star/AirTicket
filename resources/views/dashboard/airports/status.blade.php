@extends('layouts.admin-dashboard')

@section('title', 'Manage Airport Status')

@section('content')
<section class="space-y-5" aria-labelledby="airport-status-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airports.index') }}" class="hover:text-blue-700">Airport Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Manage Status</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header>
        <h1 id="airport-status-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]"><x-icon name="map-pin" class="h-6 w-6 text-blue-600" />Manage Airport Status</h1>
        <p class="mt-1 text-sm text-slate-500">Activate or deactivate an airport.</p>
    </header>
    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[650px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">#</th><th class="px-4 py-3">Airport Name</th><th class="px-4 py-3">IATA Code</th><th class="px-4 py-3">Status</th><th class="px-4 py-3 text-right">Action</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($airports as $airport)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 text-slate-500">{{ $loop->iteration }}</td>
                            <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $airport['name'] }}</td>
                            <td class="px-4 py-3.5">{{ $airport['iata_code'] }}</td>
                            <td class="px-4 py-3.5"><span @class(['inline-flex rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800' => $airport['status'] === 'Active', 'bg-rose-100 text-rose-800' => $airport['status'] === 'Inactive'])>{{ $airport['status'] }}</span></td>
                            <td class="px-4 py-3.5 text-right">
                                <form method="POST" action="{{ route('role.airports.status.update', ['airport' => $airport['id']]) }}" class="inline-flex">
                                    @csrf
                                    @method('PUT')
                                    <input type="hidden" name="status" value="{{ $airport['status'] === 'Active' ? 'Inactive' : 'Active' }}">
                                    <button type="submit" class="relative inline-flex h-6 w-11 items-center rounded-full transition {{ $airport['status'] === 'Active' ? 'bg-blue-600' : 'bg-slate-300' }}" aria-label="{{ $airport['status'] === 'Active' ? 'Deactivate' : 'Activate' }} {{ $airport['name'] }}">
                                        <span class="inline-block h-4 w-4 transform rounded-full bg-white shadow transition {{ $airport['status'] === 'Active' ? 'translate-x-6' : 'translate-x-1' }}"></span>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <footer class="border-t border-slate-100 px-4 py-3 text-xs text-slate-500">Showing {{ count($airports) }} demo airports</footer>
    </div>
    <div class="flex justify-end"><a href="{{ route('role.airports.index') }}" class="inline-flex min-h-10 items-center rounded-lg border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50">Back to Airports</a></div>
</section>
@endsection
