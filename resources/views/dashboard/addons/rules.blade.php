@extends('layouts.admin-dashboard')

@section('title', 'Add-on Rules')

@section('content')
<section class="space-y-5" aria-labelledby="addon-rules-heading">
    @include('dashboard.addons.partials.navigation')

    <header>
        <h1 id="addon-rules-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Add-on Rules</h1>
        <p class="mt-1 text-sm text-slate-500">Set cabin and promotional fare availability for each service.</p>
    </header>

    <div class="grid gap-4 lg:grid-cols-2">
        @forelse ($addons as $addon)
            @php($rules = $rulesByAddon[$addon['id']])
            <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="font-bold text-[#18315d]">{{ $addon['name'] }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ $addon['type'] }}</p>
                    </div>
                    <a href="{{ route('role.addons.rules.edit', ['addon' => $addon['id']]) }}" class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-slate-200 px-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                        <x-icon name="pencil" class="h-4 w-4" />Edit Rules
                    </a>
                </div>
                <dl class="mt-4 space-y-3 border-t border-slate-100 pt-4 text-sm">
                    <div><dt class="text-xs text-slate-500">Available for cabins</dt><dd class="mt-1 font-medium text-slate-700">{{ implode(', ', $rules['cabin_labels']) }}</dd></div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-600">Available on promotional fares</dt>
                        <dd class="font-semibold {{ $rules['promo_fares'] ? 'text-emerald-700' : 'text-slate-500' }}">{{ $rules['promo_fares'] ? 'Yes' : 'No' }}</dd>
                    </div>
                </dl>
            </article>
        @empty
            <p class="rounded-xl border border-slate-200 bg-white px-5 py-10 text-center text-sm text-slate-500 lg:col-span-2">Create an add-on before configuring rules.</p>
        @endforelse
    </div>
</section>
@endsection
