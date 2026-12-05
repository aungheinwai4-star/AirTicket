@if (session('status'))
    <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <p class="font-semibold">Please correct the following:</p>
        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<nav class="flex flex-wrap gap-2 border-b border-slate-200 pb-4" aria-label="Add-on management sections">
    @foreach ([
        ['label' => 'Overview', 'route' => 'role.addons.dashboard', 'active' => request()->routeIs('role.addons.dashboard')],
        ['label' => 'Add-ons List', 'route' => 'role.addons.index', 'active' => request()->routeIs('role.addons.index', 'role.addons.show', 'role.addons.create', 'role.addons.edit', 'role.addons.delete.confirm')],
        ['label' => 'Pricing', 'route' => 'role.addons.pricing', 'active' => request()->routeIs('role.addons.pricing*')],
        ['label' => 'Rules', 'route' => 'role.addons.rules', 'active' => request()->routeIs('role.addons.rules*')],
        ['label' => 'History', 'route' => 'role.addons.history', 'active' => request()->routeIs('role.addons.history')],
        ['label' => 'Status', 'route' => 'role.addons.status', 'active' => request()->routeIs('role.addons.status*')],
    ] as $section)
        <a
            href="{{ route($section['route']) }}"
            @class([
                'inline-flex min-h-9 items-center rounded-lg px-3 text-sm font-semibold transition-colors',
                'bg-blue-600 text-white' => $section['active'],
                'bg-white text-slate-600 ring-1 ring-inset ring-slate-200 hover:bg-slate-50' => !$section['active'],
            ])
            @if ($section['active']) aria-current="page" @endif
        >{{ $section['label'] }}</a>
    @endforeach
</nav>
