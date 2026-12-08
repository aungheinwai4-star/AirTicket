@if (session('status'))
    <div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('status') }}</div>
@endif
@if ($errors->any())
    <div role="alert" class="rounded-lg border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
        <p class="font-semibold">Please correct the following:</p>
        <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<nav class="flex flex-wrap gap-2 border-b border-slate-200 pb-4" aria-label="Seat management sections">
    @foreach ([
        ['label' => 'Dashboard', 'route' => 'role.seats.dashboard', 'active' => request()->routeIs('role.seats.dashboard')],
        ['label' => 'Seat List', 'route' => 'role.seats.index', 'active' => request()->routeIs('role.seats.index', 'role.seats.show', 'role.seats.create', 'role.seats.edit', 'role.seats.delete.confirm', 'role.seats.map*')],
        ['label' => 'Aircraft Seat Inventory', 'route' => 'role.seats.aircraft-seats.index', 'active' => request()->routeIs('role.seats.aircraft-seats.*')],
        ['label' => 'Flight Seat Inventory', 'route' => 'role.seats.flight-seats.index', 'active' => request()->routeIs('role.seats.flight-seats.*')],
        ['label' => 'Seat Holds', 'route' => 'role.seats.holds.index', 'active' => request()->routeIs('role.seats.holds.*')],
        ['label' => 'Seat Rules', 'route' => 'role.seats.rules', 'active' => request()->routeIs('role.seats.rules*')],
        ['label' => 'Seat History', 'route' => 'role.seats.history', 'active' => request()->routeIs('role.seats.history')],
        ['label' => 'Manage Status', 'route' => 'role.seats.status', 'active' => request()->routeIs('role.seats.status*')],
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
