@extends('layouts.admin-dashboard')

@section('title', 'Edit Add-on Rules')

@section('content')
<section class="mx-auto max-w-3xl space-y-5" aria-labelledby="edit-addon-rules-heading">
    @include('dashboard.addons.partials.navigation')

    <header>
        <h1 id="edit-addon-rules-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">Edit Add-on Rules</h1>
        <p class="mt-1 text-sm text-slate-500">Configure when <strong>{{ $addon['name'] }}</strong> can be selected.</p>
    </header>

    <form method="POST" action="{{ route('role.addons.rules.update', ['addon' => $addon['id']]) }}" class="space-y-6 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
        @csrf
        @method('PUT')
        <fieldset>
            <legend class="text-sm font-semibold text-slate-700">Available for cabin classes <span class="text-rose-600">*</span></legend>
            <div class="mt-3 grid gap-3 sm:grid-cols-3">
                @foreach ($cabins as $cabin)
                    <label class="flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-3 text-sm text-slate-700">
                        <input type="checkbox" name="cabins[]" value="{{ $cabin->id }}" @checked(in_array((string) $cabin->id, array_map('strval', old('cabins', $rules['cabins'])), true)) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        {{ $cabin->value }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <label class="flex items-start gap-3 rounded-lg border border-slate-200 p-4 text-sm text-slate-700">
            <input type="checkbox" name="promo_fares" value="1" @checked(old('promo_fares', $rules['promo_fares'])) class="mt-0.5 rounded border-slate-300 text-blue-600 focus:ring-blue-500">
            <span><span class="block font-semibold">Allow on promotional fares</span><span class="mt-1 block text-xs text-slate-500">When unchecked, this add-on is unavailable for promotional bookings.</span></span>
        </label>
        <div class="flex justify-end gap-3">
            <a href="{{ route('role.addons.rules') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />Update Rules</button>
        </div>
    </form>
</section>
@endsection
