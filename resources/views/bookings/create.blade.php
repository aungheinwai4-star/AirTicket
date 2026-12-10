@extends('layouts.admin-dashboard')

@section('title', 'Create Booking')
@section('description', 'Create a booking record using existing customers, flights, and master data.')

@section('content')
<div class="mx-auto w-full max-w-5xl">
    <x-crud.page-heading title="Create booking" description="Add a booking record to the database." :back-url="route('role.bookings.index')" back-label="Back to bookings" />
    <x-crud.panel>
        <form action="{{ route('role.bookings.store') }}" method="POST" class="space-y-4">
            @csrf
            @include('bookings._form')
            <x-crud.form-actions :cancel-url="route('role.bookings.index')" submit-label="Create booking" loading-label="Creating booking" />
        </form>
    </x-crud.panel>
</div>
@endsection
