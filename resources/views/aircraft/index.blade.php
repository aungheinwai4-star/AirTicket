@extends('layouts.admin-dashboard')

@section('title', 'Aircraft')
@section('description', 'Manage aircraft assigned to airlines.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Aircraft catalog</h2>
            <p class="mt-1 text-sm text-slate-500">Manage aircraft records, airline assignments, and active seat capacity.</p>
        </div>
        @can('create', \App\Models\Aircraft::class)
            <a class="btn-primary" href="{{ route('role.aircraft.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Add aircraft
            </a>
        @endcan
    </div>

    @include('aircraft.partials.results', ['aircraft' => $aircraft])
</section>
@endsection
