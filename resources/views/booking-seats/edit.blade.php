@extends('layouts.admin-dashboard')

@section('title', 'Edit Booking Seat')
@section('description', 'Update an assigned seat and fare.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5">
    <x-crud.page-heading
        title="Edit booking seat"
        description="Update the passenger seat assignment. Fare amounts recalculate from the selected fare."
        :back-url="route('role.booking-seats.show', ['id' => $bookingSeat->id])"
        back-label="Back to booking seat"
    />

    <form method="POST" action="{{ route('role.booking-seats.update', ['id' => $bookingSeat->id]) }}" class="surface-card space-y-6 p-6">
        @csrf
        @method('PUT')
        @include('booking-seats._form')
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('role.booking-seats.show', ['id' => $bookingSeat->id]) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($passengers->isEmpty() || $flightSeats->isEmpty() || $fares->isEmpty())>Save changes</button>
        </div>
    </form>
</section>
@endsection
