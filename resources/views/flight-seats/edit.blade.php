@extends('layouts.admin-dashboard')

@section('title', 'Edit Flight Seat')
@section('description', 'Update a flight seat assignment.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    @include('dashboard.seats.partials.navigation')
    <x-crud.page-heading
        title="Edit flight seat"
        description="Update the assignment and status. Reservation-managed statuses cannot be changed here."
        :back-url="route('role.seats.flight-seats.index')"
        back-label="Back to flight seats"
    />
    <x-crud.panel>
        <form action="{{ route('role.seats.flight-seats.update', ['flightSeat' => $data->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('flight-seats._form', ['data' => $data])
            <x-crud.form-actions
                :cancel-url="route('role.seats.flight-seats.index')"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
