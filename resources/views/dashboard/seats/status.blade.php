@extends('layouts.admin-dashboard')

@section('title', 'Seat Layout Status')

@section('content')
<section class="space-y-5" aria-labelledby="seat-status-heading">
    @include('dashboard.seats.partials.navigation')

    <header>
        <h1 id="seat-status-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Manage Seat Layout Status</h1>
        <p class="mt-1 text-sm text-slate-500">Activate or deactivate seat layouts, then save your changes.</p>
    </header>

    <form method="POST" action="{{ route('role.seats.status.update') }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
        @csrf
        @method('PUT')
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] border-collapse text-left text-sm">
                <thead class="bg-blue-50 text-xs font-bold uppercase tracking-wide text-[#31476d]">
                    <tr><th class="px-4 py-3">Layout Name</th><th class="px-4 py-3">Airline</th><th class="px-4 py-3">Aircraft Type</th><th class="px-4 py-3">Current Status</th><th class="px-4 py-3">Set Status</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($layouts as $layout)
                        <tr class="text-slate-700 hover:bg-slate-50">
                            <td class="px-4 py-3.5 font-semibold text-[#18315d]">{{ $layout['layout_name'] }}</td>
                            <td class="px-4 py-3.5">{{ $layout['airline'] }}</td>
                            <td class="px-4 py-3.5">{{ $layout['aircraft_type'] }}</td>
                            <td class="px-4 py-3.5">{{ $layout['status'] }}</td>
                            <td class="px-4 py-3.5">
                                <label class="sr-only" for="layout-status-{{ $layout['id'] }}">Status for {{ $layout['layout_name'] }}</label>
                                <select id="layout-status-{{ $layout['id'] }}" name="statuses[{{ $layout['id'] }}]" class="min-h-9 rounded-lg border-slate-200 text-sm focus:border-blue-500 focus:ring-blue-500">
                                    @foreach (['Active', 'Inactive'] as $status)
                                        <option value="{{ $status }}" @selected(old('statuses.'.$layout['id'], $layout['status']) === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-4 py-12 text-center text-sm text-slate-500">No seat layouts are available.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <footer class="flex justify-end border-t border-slate-100 px-4 py-3">
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Save Changes</button>
        </footer>
    </form>
</section>
@endsection
