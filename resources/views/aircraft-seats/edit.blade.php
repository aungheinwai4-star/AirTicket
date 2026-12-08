@extends('layouts.admin-dashboard')

@section('title', 'Edit Aircraft Seat')
@section('description', 'Update an aircraft seat.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    @include('dashboard.seats.partials.navigation')
    <x-crud.page-heading
        title="Edit aircraft seat"
        description="Update the seat assignment and details."
        :back-url="route('role.seats.aircraft-seats.index')"
        back-label="Back to aircraft seats"
    />
    <x-crud.panel>
        <form action="{{ route('role.seats.aircraft-seats.update', ['aircraftSeat' => $data->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('aircraft-seats._form', ['data' => $data])
            <x-crud.form-actions
                :cancel-url="route('role.seats.aircraft-seats.index')"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
