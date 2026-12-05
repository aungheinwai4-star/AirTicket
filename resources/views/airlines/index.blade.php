@extends('layouts.admin-dashboard')

@section('title', 'Airlines')
@section('description', 'Manage airlines available in the booking system.')

@section('content')
<section class="space-y-5">
    <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
        <div>
            <h2 class="text-lg font-semibold tracking-tight text-slate-900">Airline catalog</h2>
            <p class="mt-1 text-sm text-slate-500">Manage airline names, codes, and operational status.</p>
        </div>
        @can('create', \App\Models\Airline::class)
            <a class="btn-primary" href="{{ route('role.airlines.create') }}">
                <x-icon name="plus" class="h-4 w-4" /> Add airline
            </a>
        @endcan
    </div>

    @include('airlines.partials.results', ['airlines' => $airlines])
</section>
@endsection
