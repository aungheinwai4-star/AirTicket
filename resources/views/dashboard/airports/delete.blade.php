@extends('layouts.admin-dashboard')

@section('title', 'Delete Airport')

@section('content')
<section class="space-y-5" aria-labelledby="delete-airport-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.airports.index') }}" class="hover:text-blue-700">Airport Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Delete Airport</span>
    </nav>
    <div class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm md:grid-cols-[minmax(180px,.7fr)_minmax(0,1.3fr)] md:items-center md:p-8">
        <div class="flex min-h-48 items-center justify-center rounded-xl bg-sky-50"><span class="flex h-24 w-24 items-center justify-center rounded-full bg-white text-blue-600 shadow-sm"><x-icon name="map-pin" class="h-12 w-12" /></span></div>
        <div class="text-center md:text-left">
            <h1 id="delete-airport-heading" class="flex items-center justify-center gap-2 text-2xl font-bold text-[#122b56] md:justify-start"><x-icon name="map-pin" class="h-6 w-6 text-blue-600" />Delete Airport</h1>
            <p class="mt-3 text-base font-semibold text-slate-800">Are you sure you want to delete this airport?</p>
            <div class="mt-4 rounded-lg border border-rose-200 bg-rose-50 p-4 text-left text-sm text-rose-800">
                <p class="font-bold">This action cannot be undone.</p>
                <p class="mt-1">The airport “{{ $airport['name'] }}” ({{ $airport['iata_code'] }}) will be permanently deleted.</p>
            </div>
            <div class="mt-5 flex flex-wrap justify-center gap-3 md:justify-start">
                <a href="{{ route('role.airports.index') }}" class="btn-secondary min-h-11 px-6"><x-icon name="arrow-left" class="h-4 w-4" />Cancel</a>
                <form method="POST" action="{{ route('role.airports.destroy', ['airport' => $airport['id']]) }}">
                    @csrf
                    @method('DELETE')
                    <button id="delete-airport-button" type="submit" class="btn-danger min-h-11 px-6" style="background-color:#dc2626;border-color:#dc2626;color:#fff"><x-icon name="trash-2" class="h-4 w-4" />Delete Airport</button>
                </form>
            </div>
        </div>
    </div>
</section>
@endsection
