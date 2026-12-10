@extends('layouts.admin-dashboard')

@php($editing = $rule !== null)

@section('title', $editing ? 'Edit Seat Rule' : 'Add Seat Rule')

@section('content')
<section class="mx-auto max-w-4xl space-y-5" aria-labelledby="seat-rule-form-heading">
    @include('dashboard.seats.partials.navigation')

    <header>
        <h1 id="seat-rule-form-heading" class="text-2xl font-bold tracking-tight text-[#122b56]">{{ $editing ? 'Edit Seat Rule' : 'Add Seat Rule' }}</h1>
        <p class="mt-1 text-sm text-slate-500">Set selection rules and restrictions for passenger seat choices.</p>
    </header>

    <form method="POST" action="{{ $editing ? route('role.seats.rules.update', ['rule' => $rule['id']]) : route('role.seats.rules.store') }}" class="grid gap-5 rounded-xl border border-slate-200 bg-white p-5 shadow-sm sm:grid-cols-2 sm:p-7">
        @csrf
        @if ($editing) @method('PUT') @endif
        <label class="text-sm font-semibold text-slate-700">Rule Name <span class="text-rose-600">*</span>
            <input name="name" value="{{ old('name', $rule['name'] ?? '') }}" required maxlength="120" class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="e.g. Window Seat Preference">
        </label>
        <label class="text-sm font-semibold text-slate-700">Applicable Class <span class="text-rose-600">*</span>
            <select name="applicable_class" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach ($cabins as $cabin)
                    <option value="{{ $cabin->id }}" @selected((string) old('seat_class_id', $rule['seat_class_id'] ?? ($cabins->first()?->id ?? '')) === (string) $cabin->id)>{{ $cabin->label ?: $cabin->value }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Rule Type <span class="text-rose-600">*</span>
            <select name="action" required class="mt-1.5 min-h-10 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500">
                @foreach ($ruleTypes as $ruleType)
                    <option value="{{ $ruleType }}" @selected(old('action', $rule['action'] ?? 'Allow') === $ruleType)>{{ $ruleType }}</option>
                @endforeach
            </select>
        </label>
        <label class="text-sm font-semibold text-slate-700">Description <span class="text-rose-600">*</span>
            <textarea name="description" rows="2" required maxlength="500" class="mt-1.5 w-full rounded-lg border-slate-200 text-sm font-normal focus:border-blue-500 focus:ring-blue-500" placeholder="Describe the seat selection rule">{{ old('description', $rule['description'] ?? '') }}</textarea>
        </label>
        <fieldset class="sm:col-span-2">
            <legend class="text-sm font-semibold text-slate-700">Conditions <span class="text-rose-600">*</span></legend>
            <div class="mt-2 flex flex-wrap gap-4">
                @php($selectedConditions = old('conditions', $rule['conditions'] ?? []))
                @foreach ($conditions as $condition)
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="conditions[]" value="{{ $condition }}" @checked(in_array($condition, $selectedConditions, true)) class="rounded border-slate-300 text-blue-600 focus:ring-blue-500">
                        {{ $condition }}
                    </label>
                @endforeach
            </div>
        </fieldset>
        <div class="flex flex-wrap justify-end gap-3 sm:col-span-2">
            <a href="{{ route('role.seats.rules') }}" class="inline-flex min-h-10 items-center justify-center rounded-lg border border-slate-200 px-5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Cancel</a>
            <button type="submit" class="inline-flex min-h-10 items-center gap-2 rounded-lg bg-blue-600 px-5 text-sm font-semibold text-white hover:bg-blue-700"><x-icon name="check" class="h-4 w-4" />{{ $editing ? 'Save Rule' : 'Create Rule' }}</button>
        </div>
    </form>
</section>
@endsection
