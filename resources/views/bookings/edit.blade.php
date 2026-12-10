@extends('layouts.admin-dashboard')

@section('title', 'Edit Booking')
@section('description', 'Update booking contact and itinerary details.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading title="Edit booking" description="Update the booking record." :back-url="route('role.bookings.index')" back-label="Back to bookings" />
    <x-crud.panel>
        <form action="{{ route('role.bookings.update', ['id' => $data->id]) }}" method="POST" class="space-y-4">
            @csrf @method('PUT')
            @include('bookings._form', ['data' => $data])
            <x-crud.form-actions :cancel-url="route('role.bookings.index')" submit-label="Save booking" loading-label="Saving booking" />
        </form>
    </x-crud.panel>
</div>
@endsection
