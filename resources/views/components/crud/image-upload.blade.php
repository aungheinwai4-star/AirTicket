@props([
    'name' => 'image',
    'label' => 'Image',
    'accept' => 'image/jpeg,image/png,image/webp',
    'currentUrl' => null,
    'currentName' => null,
    'hint' => 'JPEG, PNG, or WebP. Maximum file size: 2 MB.',
])

<div {{ $attributes->class(['space-y-2']) }}>
    <label for="{{ $name }}" class="field-label">{{ $label }}</label>
    <div class="grid gap-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/80 p-3 sm:grid-cols-[auto_minmax(0,1fr)] sm:items-center">
        @if ($currentUrl)
            <div class="flex h-16 w-16 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white p-2 shadow-sm">
                <img src="{{ $currentUrl }}" alt="{{ $currentName ?: $label }}" class="h-full w-full object-contain">
            </div>
        @else
            <div class="flex h-16 w-16 items-center justify-center rounded-xl border border-slate-200 bg-white text-indigo-500 shadow-sm" aria-hidden="true">
                <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6">
                    <rect x="3" y="3" width="18" height="18" rx="3" />
                    <circle cx="8.5" cy="8.5" r="1.5" />
                    <path d="m21 15-5-5L5 21" />
                </svg>
            </div>
        @endif
        <div class="min-w-0 space-y-2">
            @if ($currentName)
                <p class="truncate text-sm font-medium text-slate-700" title="{{ $currentName }}">Current image: {{ $currentName }}</p>
            @else
                <p class="text-sm font-medium text-slate-700">Choose an image to upload</p>
            @endif
            <input
                id="{{ $name }}"
                name="{{ $name }}"
                type="file"
                accept="{{ $accept }}"
                class="block w-full cursor-pointer rounded-lg border border-slate-200 bg-white text-sm text-slate-600 shadow-sm transition file:mr-3 file:cursor-pointer file:border-0 file:border-r file:border-slate-200 file:bg-slate-100 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-200 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500"
            >
            @if ($hint)
                <p class="text-xs leading-relaxed text-slate-500">{{ $hint }}</p>
            @endif
            <x-input-error :messages="$errors->get($name)" />
        </div>
    </div>
</div>
