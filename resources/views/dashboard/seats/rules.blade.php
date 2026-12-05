@extends('layouts.admin-dashboard')

@section('title', 'Seat Rules')

@section('content')
<section class="space-y-5" aria-labelledby="seat-rules-heading">
    @include('dashboard.seats.partials.navigation')

    <header class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 id="seat-rules-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Seat Rules</h1>
            <p class="mt-1 text-sm text-slate-500">Configure seat selection conditions and restrictions.</p>
        </div>
        <a href="{{ route('role.seats.rules.create') }}" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-4 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="plus" class="h-4 w-4" />Add Seat Rule</a>
    </header>

    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($rules as $rule)
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-[#18315d]">{{ $rule['name'] }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ $rule['applicable_class'] }} · {{ $rule['buy_type'] }}</p>
                    </div>
                    <div class="flex gap-1.5">
                        <a href="{{ route('role.seats.rules.edit', ['rule' => $rule['id']]) }}" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-blue-50 text-blue-700 hover:bg-blue-100" aria-label="Edit {{ $rule['name'] }}"><x-icon name="pencil" class="h-4 w-4" /></a>
                        <form method="POST" action="{{ route('role.seats.rules.destroy', ['rule' => $rule['id']]) }}" onsubmit="return confirm('Delete this seat rule?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="inline-flex h-8 w-8 items-center justify-center rounded-md bg-rose-50 text-rose-700 hover:bg-rose-100" aria-label="Delete {{ $rule['name'] }}"><x-icon name="trash-2" class="h-4 w-4" /></button>
                        </form>
                    </div>
                </div>
                <p class="mt-4 text-sm text-slate-600">{{ $rule['description'] }}</p>
                <div class="mt-4 border-t border-slate-100 pt-3">
                    <p class="text-xs font-semibold text-slate-500">Conditions</p>
                    <div class="mt-2 flex flex-wrap gap-2">
                        @foreach ($rule['conditions'] as $condition)
                            <span class="rounded-full bg-blue-50 px-2.5 py-1 text-xs font-medium text-blue-700">{{ $condition }}</span>
                        @endforeach
                    </div>
                </div>
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500 lg:col-span-2">No seat rules have been added.</p>
        @endforelse
    </div>
</section>
@endsection
