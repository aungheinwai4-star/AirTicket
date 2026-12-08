@extends('layouts.admin-dashboard')

@section('title', 'Edit Booking')
@section('description', 'Update a database-backed flight booking.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading
        title="Edit booking"
        description="Update booking details. The total is recalculated from saved seats and add-ons."
        :back-url="route('role.booking-records.show', ['id' => $booking->id])"
        back-label="Back to booking"
    />
    <x-crud.panel>
        <form action="{{ route('role.booking-records.update', ['id' => $booking->id]) }}" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            @include('bookings._form', ['booking' => $booking])
            <x-crud.form-actions
                :cancel-url="route('role.booking-records.show', ['id' => $booking->id])"
                submit-label="Save changes"
                loading-label="Saving changes"
            />
        </form>
    </x-crud.panel>
</div>
@endsection
