@extends('layouts.admin-dashboard')

@section('title', 'Create Flight')
@section('description', 'Add a scheduled flight.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Create flight"
        description="Enter the airline, route, aircraft, schedule, and status."
        :back-url="route('role.flights.index')"
        back-label="Back to flights"
    />
    <x-crud.panel>
        <form action="{{ route('role.flights.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('flights._form')
            <x-crud.form-actions
                :cancel-url="route('role.flights.index')"
                submit-label="Create flight"
                loading-label="Creating flight"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
