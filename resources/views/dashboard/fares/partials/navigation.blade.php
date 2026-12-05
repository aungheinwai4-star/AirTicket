@if (session('status'))
    <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <p class="font-semibold">Please correct the following:</p>
        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<nav class="flex flex-wrap gap-2 border-b border-slate-200 pb-4" aria-label="Fare management sections">
    @foreach ([
        ['label' => 'Overview', 'route' => 'role.fares.dashboard', 'active' => request()->routeIs('role.fares.dashboard')],
        ['label' => 'Fare List', 'route' => 'role.fares.index', 'active' => request()->routeIs('role.fares.index', 'role.fares.create', 'role.fares.edit', 'role.fares.show', 'role.fares.delete.confirm')],
        ['label' => 'Rules', 'route' => 'role.fares.rules', 'active' => request()->routeIs('role.fares.rules*')],
        ['label' => 'Discounts', 'route' => 'role.fares.discounts', 'active' => request()->routeIs('role.fares.discounts*')],
        ['label' => 'Seasonal Pricing', 'route' => 'role.fares.seasons', 'active' => request()->routeIs('role.fares.seasons*')],
        ['label' => 'Taxes & Fees', 'route' => 'role.fares.taxes', 'active' => request()->routeIs('role.fares.taxes*')],
        ['label' => 'Fare Status', 'route' => 'role.fares.status', 'active' => request()->routeIs('role.fares.status*')],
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
