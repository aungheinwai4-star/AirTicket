@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'isRequired' => false,
    'hint' => null,
    'rows' => 4,
])

@php($hasError = $errors->has($name))

<div {{ $attributes->class(['space-y-2']) }}>
    <label for="{{ $name }}" class="field-label">
        {{ $label }}
        @if ($isRequired)
            <span class="ml-1 text-rose-600" aria-hidden="true">*</span>
            <span class="sr-only">(required)</span>
        @endif
    </label>

    @if ($type === 'textarea')
        <textarea
            id="{{ $name }}"
            name="{{ $name }}"
            rows="{{ $rows }}"
            @class([
                'input-control min-h-32 resize-y',
                'border-rose-300 focus:border-rose-500 focus:ring-rose-500/15' => $hasError,
            ])
            @if ($hasError) aria-invalid="true" @endif
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            {{ $attributes->except(['class', 'required']) }}
        >{{ old($name, $value) }}</textarea>
    @else
        <input
            id="{{ $name }}"
            name="{{ $name }}"
            type="{{ $type }}"
            @class([
                'input-control',
                'border-rose-300 focus:border-rose-500 focus:ring-rose-500/15' => $hasError,
            ])
            @if ($hasError) aria-invalid="true" @endif
            value="{{ old($name, $value) }}"
            @if ($placeholder) placeholder="{{ $placeholder }}" @endif
            {{ $attributes->except(['class', 'required']) }}
        >
    @endif

    @if ($hint)
        <p class="text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
    @endif

    <x-input-error :messages="$errors->get($name)" />
</div>
