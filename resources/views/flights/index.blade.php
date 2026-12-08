@extends('layouts.admin-dashboard')

@section('title', 'Flights')
@section('description', 'Manage scheduled flights.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Flight schedule</h2>
            <p class="mt-1 text-sm text-slate-500">Manage flight routes, aircraft assignments, schedules, and status.</p>
        </div>
        @can('create', \App\Models\Flight::class)
            <a class="btn-primary" href="{{ route('role.flights.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Add flight
            </a>
        @endcan
    </div>

    @include('flights.partials.results', ['flights' => $flights])
</section>
@endsection
