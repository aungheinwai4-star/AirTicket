@extends('layouts.admin-dashboard')

@section('title', 'Add Booking Passenger')
@section('description', 'Add passenger details to a booking.')

@section('content')
<section class="mx-auto max-w-3xl space-y-5">
    <x-crud.page-heading
        title="Add booking passenger"
        description="Enter the passenger details and select their booking."
        :back-url="route('role.booking-passengers.index')"
        back-label="Back to booking passengers"
    />

    @if ($bookings->isEmpty())
        <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Create a booking record before adding passengers.
        </div>
    @endif

    <form method="POST" action="{{ route('role.booking-passengers.store') }}" class="surface-card space-y-6 p-6">
        @csrf
        @include('booking-passengers._form', ['passenger' => null])
        <div class="flex justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('role.booking-passengers.index') }}" class="btn-secondary">Cancel</a>
            <button type="submit" class="btn-primary" @disabled($bookings->isEmpty())>Create passenger</button>
        </div>
    </form>
</section>
@endsection
