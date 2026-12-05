@extends('layouts.admin-dashboard')

@section('title', 'Manage Booking Status')

@section('content')
<section class="space-y-5" aria-labelledby="booking-status-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.bookings.index') }}" class="hover:text-blue-700">Booking Management</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.bookings.show', ['booking' => $booking['reference']]) }}" class="hover:text-blue-700">Booking Details</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">Manage Status</span>
    </nav>
    <h1 id="booking-status-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Manage Booking Status</h1>
    @if ($errors->any())
        <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">{{ $errors->first() }}</div>
    @endif
    <div class="grid gap-5 lg:grid-cols-[minmax(220px,.7fr)_minmax(0,1.3fr)]">
        <aside class="flex min-h-[250px] flex-col items-center justify-center rounded-xl bg-gradient-to-br from-sky-300 via-blue-500 to-blue-800 p-8 text-center text-white shadow-sm">
            <x-icon name="ticket" class="h-14 w-14" />
            <p class="mt-4 text-lg font-bold">{{ $booking['reference'] }}</p>
            <p class="text-sm text-blue-100">{{ $booking['passenger'] }} · {{ $booking['flight'] }}</p>
            <p class="mt-3 rounded-full bg-white/20 px-3 py-1 text-sm font-semibold">Current: {{ $booking['status'] }}</p>
        </aside>
        <form method="POST" action="{{ route('role.bookings.status.update', ['booking' => $booking['reference']]) }}" class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
            @csrf
            @method('PUT')
            <fieldset>
                <legend class="text-base font-bold text-[#18315d]">Select New Status</legend>
                <div class="mt-3 grid gap-3 sm:grid-cols-2">
                    @foreach ($statuses as $status)
                        <label class="cursor-pointer">
                            <input type="radio" name="status" value="{{ $status }}" @checked(old('status', $booking['status']) === $status) class="peer sr-only">
                            <span class="flex min-h-12 items-center justify-center rounded-lg border border-slate-200 px-3 text-sm font-bold text-slate-700 transition peer-checked:border-blue-500 peer-checked:bg-blue-50 peer-checked:text-blue-800 peer-focus:ring-2 peer-focus:ring-blue-500">{{ $status }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
            <label class="mt-6 block text-sm font-bold text-[#18315d]">Reason (Optional)
                <textarea name="reason" rows="3" maxlength="500" class="mt-2 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Add a note to the booking history...">{{ old('reason') }}</textarea>
            </label>
            <div class="mt-6 flex flex-wrap justify-end gap-3">
                <a href="{{ route('role.bookings.show', ['booking' => $booking['reference']]) }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
                <button type="submit" class="inline-flex min-h-10 items-center justify-center rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700">Update Status</button>
            </div>
        </form>
    </div>
</section>
@endsection
