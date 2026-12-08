@extends('layouts.admin-dashboard')

@section('title', 'Edit Booking Passenger')
@section('description', 'Update passenger details.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5">
    <x-crud.page-heading
        title="Edit booking passenger"
        description="Update passenger contact and identity details."
        :back-url="route('role.booking-passengers.show', ['id' => $passenger->id])"
        back-label="Back to passenger"
    />

    <form method="POST" action="{{ route('role.booking-passengers.update', ['id' => $passenger->id]) }}" class="surface-card space-y-6 p-6">
        @csrf
        @method('PUT')
        @include('booking-passengers._form')
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('role.booking-passengers.show', ['id' => $passenger->id]) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary">Save changes</button>
        </div>
    </form>
</section>
@endsection
