@props([
    'name' => 'image',
    'label' => 'Image',
    'accept' => 'image/jpeg,image/png,image/webp',
    'currentUrl' => null,
    'currentName' => null,
    'hint' => 'JPEG, PNG, or WebP. Maximum file size: 2 MB.',
])

<div {{ $attributes->class(['space-y-1.5']) }}>
    @if ($currentUrl)
        <img src="{{ $currentUrl }}" alt="{{ $currentName ?: $label }}" class="mb-3 h-20 w-20 rounded-lg border border-slate-200 object-cover">
        @if ($currentName)
            <p class="text-xs text-slate-500">Current file: {{ $currentName }}</p>
        @endif
    @endif
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>
    <input
        id="{{ $name }}"
        name="{{ $name }}"
        type="file"
        accept="{{ $accept }}"
        class="input-control"
    >
    @if ($hint)
        <p class="text-xs text-slate-500">{{ $hint }}</p>
    @endif
    <x-input-error :messages="$errors->get($name)" />
</div>
