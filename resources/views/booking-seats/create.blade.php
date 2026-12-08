@extends('layouts.admin-dashboard')

@section('title', 'Assign Booking Seat')
@section('description', 'Assign a flight seat to a passenger booking.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5">
    <x-crud.page-heading
        title="Assign booking seat"
        description="Select the passenger, an available seat, and the matching fare."
        :back-url="route('role.booking-seats.index')"
        back-label="Back to booking seats"
    />

    <form method="POST" action="{{ route('role.booking-seats.store') }}" class="surface-card space-y-6 p-6">
        @csrf
        @include('booking-seats._form', ['bookingSeat' => null])
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('role.booking-seats.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($passengers->isEmpty() || $flightSeats->isEmpty() || $fares->isEmpty())>Assign seat</button>
        </div>
    </form>
</section>
@endsection
