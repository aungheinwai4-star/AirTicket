@extends('layouts.admin-dashboard')

@section('title', 'Edit Flight')
@section('description', 'Update this flight schedule.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit flight"
        description="Update the flight route, aircraft, schedule, or status."
        :back-url="route('role.flights.index')"
        back-label="Back to flights"
    />
    <x-crud.panel>
        <form action="{{ route('role.flights.update', ['id' => $data->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('flights._form', ['data' => $data])
            <x-crud.form-actions
                :cancel-url="route('role.flights.index')"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
