@extends('layouts.admin-dashboard')

@section('title', 'Assign Flight Seats')
@section('description', 'Assign aircraft seats to a scheduled flight.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    @include('dashboard.seats.partials.navigation')
    <x-crud.page-heading
        title="Assign flight seats"
        description="Choose a flight, a seat from its assigned aircraft, and an initial status."
        :back-url="route('role.seats.flight-seats.index')"
        back-label="Back to flight seats"
    />
    <x-crud.panel>
        <form action="{{ route('role.seats.flight-seats.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('flight-seats._form')
            <x-crud.form-actions
                :cancel-url="route('role.seats.flight-seats.index')"
                submit-label="Assign seat"
                loading-label="Assigning seat"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
