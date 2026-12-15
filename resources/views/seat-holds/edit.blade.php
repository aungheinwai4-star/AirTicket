@extends('layouts.admin-dashboard')

@section('title', 'Edit Seat Hold')
@section('description', 'Change the customer or expiration of a seat hold.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5">
    @include('dashboard.seats.partials.navigation')

    <x-crud.page-heading
        title="Edit seat hold"
        description="Change the held seat, customer, or expiration."
        :back-url="route('role.seats.holds.show', ['id' => $seatHold->id])"
        back-label="Back to seat hold"
    />

    <form method="POST" action="{{ route('role.seats.holds.update', ['id' => $seatHold->id]) }}" class="surface-card space-y-6 p-6">
        @csrf
        @method('PUT')
        @include('seat-holds._form')
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('role.seats.holds.show', ['id' => $seatHold->id]) }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($flightSeats->isEmpty() || ($seatHold->user_id !== null && $users->isEmpty()))>Save changes</button>
        </div>
    </form>
</section>
@endsection
