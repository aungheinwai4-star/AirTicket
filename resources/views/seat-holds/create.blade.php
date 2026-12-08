@extends('layouts.admin-dashboard')

@section('title', 'Create Seat Hold')
@section('description', 'Temporarily reserve an available flight seat.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5">
    @include('dashboard.seats.partials.navigation')

    <x-crud.page-heading
        title="Create seat hold"
        description="Temporarily hold an available seat for a customer."
        :back-url="route('role.seats.holds.index')"
        back-label="Back to seat holds"
    />

    <form method="POST" action="{{ route('role.seats.holds.store') }}" class="surface-card space-y-6 p-6">
        @csrf
        @include('seat-holds._form', ['seatHold' => null])
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('role.seats.holds.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($flightSeats->isEmpty() || $users->isEmpty())>Create hold</button>
        </div>
    </form>
</section>
@endsection
