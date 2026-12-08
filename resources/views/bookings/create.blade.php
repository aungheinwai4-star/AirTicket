@extends('layouts.admin-dashboard')

@section('title', 'Create Booking')
@section('description', 'Create a database-backed flight booking.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Create booking"
        description="Create a booking record and calculate its total from attached seats and add-ons."
        :back-url="route('role.booking-records.index')"
        back-label="Back to booking records"
    />
    <x-crud.panel>
        <form action="{{ route('role.booking-records.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('bookings._form')
            <x-crud.form-actions
                :cancel-url="route('role.booking-records.index')"
                submit-label="Create booking"
                loading-label="Creating booking"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
