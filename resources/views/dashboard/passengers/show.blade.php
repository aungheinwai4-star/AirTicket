@extends('layouts.admin-dashboard')

@section('title', 'Customer Details')

@section('content')
@php($activityTab = request('tab') === 'activity')
<section class="space-y-5" aria-labelledby="passenger-details-heading">
    <nav class="text-xs font-medium text-slate-500" aria-label="Breadcrumb">
        <a href="{{ route('role.dashboard') }}" class="hover:text-blue-700">Dashboard</a>
        <span class="mx-1.5">›</span><a href="{{ route('role.passengers.index') }}" class="hover:text-blue-700">Customer Management</a>
        <span class="mx-1.5">›</span><span class="text-slate-700">{{ $activityTab ? 'Account Activity' : 'Customer Details' }}</span>
    </nav>
    @if (session('status'))
        <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
    @endif
    <header>
        <h1 id="passenger-details-heading" class="flex items-center gap-2 text-2xl font-bold tracking-tight text-[#122b56]">
            <x-icon name="user-round" class="h-6 w-6 text-blue-600" />{{ $activityTab ? 'Account Activity' : 'Customer Details' }}
        </h1>
    </header>
    <div class="grid gap-5 lg:grid-cols-[minmax(210px,.7fr)_minmax(0,1.8fr)]">
        <aside class="flex flex-col items-center rounded-xl border border-slate-200 bg-white p-6 text-center shadow-sm">
            @include('dashboard.passengers.avatar')
            <h2 class="mt-3 text-lg font-bold text-[#18315d]">{{ $passenger['name'] }}</h2>
            <span @class([
                'mt-2 inline-flex rounded-full px-3 py-1 text-xs font-semibold',
                'bg-emerald-100 text-emerald-800' => $passenger['status'] === 'Active',
                'bg-rose-100 text-rose-800' => $passenger['status'] === 'Suspended',
            ])>{{ $passenger['status'] }}</span>
            <div class="mt-4 space-y-2 text-left text-xs text-slate-600">
                <p class="flex items-center gap-2 break-all"><x-icon name="mail" class="h-4 w-4 shrink-0 text-blue-600" />{{ $passenger['email'] }}</p>
                <p class="flex items-center gap-2"><x-icon name="phone" class="h-4 w-4 shrink-0 text-blue-600" />{{ $passenger['phone'] }}</p>
                <p class="flex items-center gap-2"><x-icon name="map-pin" class="h-4 w-4 shrink-0 text-blue-600" />{{ $passenger['nationality'] }}</p>
            </div>
            <a href="{{ route('role.passengers.edit', ['passenger' => $passenger['id']]) }}" class="mt-5 inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="pencil" class="h-4 w-4" />Edit Information</a>
            <a href="{{ route('role.passengers.status', ['passenger' => $passenger['id']]) }}" class="mt-2 inline-flex min-h-10 items-center gap-2 rounded-lg border border-slate-200 px-4 text-sm font-semibold text-slate-700 hover:bg-slate-50"><x-icon name="settings" class="h-4 w-4" />Account Status</a>
        </aside>

        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm">
            <nav class="flex flex-wrap border-b border-slate-200 px-4" aria-label="Customer details">
                <a href="{{ route('role.passengers.show', ['passenger' => $passenger['id']]) }}" @class(['border-b-2 px-3 py-4 text-sm font-semibold', 'border-blue-600 text-blue-700' => !$activityTab, 'border-transparent text-slate-500 hover:text-blue-700' => $activityTab])>Personal Information</a>
                <a href="{{ route('role.passengers.history', ['passenger' => $passenger['id']]) }}" class="border-b-2 border-transparent px-3 py-4 text-sm font-semibold text-slate-500 hover:text-blue-700">Booking History</a>
                <a href="{{ route('role.passengers.show', ['passenger' => $passenger['id'], 'tab' => 'activity']) }}" @class(['border-b-2 px-3 py-4 text-sm font-semibold', 'border-blue-600 text-blue-700' => $activityTab, 'border-transparent text-slate-500 hover:text-blue-700' => !$activityTab])>Account Activity</a>
            </nav>
            @if ($activityTab)
                @if (count($activities) > 0)
                    <ol class="divide-y divide-slate-100 px-5">
                        @foreach ($activities as $activity)
                            <li class="flex flex-wrap items-start justify-between gap-2 py-4 text-sm">
                                <span class="font-medium text-slate-800">{{ $activity['event'] }}</span>
                                <time class="text-xs text-slate-500" datetime="{{ $activity['date'] }}">{{ \Illuminate\Support\Carbon::parse($activity['date'])->format('M d, Y H:i') }}</time>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <p class="p-6 text-sm text-slate-500">No account activity recorded.</p>
                @endif
            @else
                <dl class="grid gap-x-6 px-5 py-5 text-sm sm:grid-cols-[minmax(130px,.7fr)_minmax(0,1.3fr)]">
                    <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Full Name</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $passenger['name'] }}</dd>
                    <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Email</dt><dd class="break-all border-b border-slate-100 py-3 font-medium text-slate-800">{{ $passenger['email'] }}</dd>
                    <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Phone</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $passenger['phone'] }}</dd>
                    <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Country</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ $passenger['nationality'] }}</dd>
                    <dt class="border-b border-slate-100 py-3 font-semibold text-slate-500">Date of Birth</dt><dd class="border-b border-slate-100 py-3 font-medium text-slate-800">{{ \Illuminate\Support\Carbon::parse($passenger['date_of_birth'])->format('Y-m-d') }}</dd>
                    <dt class="py-3 font-semibold text-slate-500">Address</dt><dd class="py-3 font-medium text-slate-800">{{ $passenger['address'] ?: 'Not provided' }}</dd>
                </dl>
            @endif
        </div>
    </div>
</section>
@endsection
