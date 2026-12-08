@extends('layouts.admin-dashboard')

@section('title', 'Airports')
@section('description', 'Manage airports available in the booking system.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Airport catalog</h2>
            <p class="mt-1 text-sm text-slate-500">Manage airport codes, locations, and operational status.</p>
        </div>
        @can('create', \App\Models\Airport::class)
            <a class="btn-primary" href="{{ route('role.airports.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Add airport
            </a>
        @endcan
    </div>

    @include('airports.partials.results', ['airports' => $airports])
</section>
@endsection
