<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use Illuminate\View\View;

class SeatManagementController
{
    private const LAYOUTS_KEY = 'admin_demo_seat_layouts';
    private const RULES_KEY = 'admin_demo_seat_rules';
    private const HISTORY_KEY = 'admin_demo_seat_history';
    private const STATUSES = ['Active', 'Inactive'];
    private const AIRLINES = [
        'Myanmar Airways International',
        'Thai Airways',
        'Singapore Airlines',
        'Qatar Airways',
        'Emirates',
    ];
    private const AIRCRAFT_TYPES = [
        'Airbus A320',
        'Boeing 737',
        'Airbus A350',
        'Boeing 787',
        'Airbus A380',
    ];
    private const CABINS = ['Economy', 'Business', 'First Class'];
    private const SEAT_TYPES = ['Economy', 'Business', 'First Class', 'Unavailable', 'Exit Row'];
    private const RULE_TYPES = ['Allow', 'Restrict'];
    private const CONDITIONS = ['Window Seats', 'Aisle Seats', 'Exit Row Seats'];
    private const SEAT_COLUMNS = ['A', 'B', 'C', 'D', 'E', 'F'];

    public function dashboard(Request $request): View
    {
        $layouts = collect($this->seatLayouts($request));
        $popularAircraft = $layouts
            ->groupBy('aircraft_type')
            ->map(fn ($items, string $type): array => [
                'name' => $type,
                'layouts' => $items->count(),
                'seats' => $items->sum('total_seats'),
            ])
            ->sortByDesc('seats')
            ->take(4)
            ->values();

        return view('dashboard.seats.dashboard', [
            'totalAircraft' => $layouts->pluck('aircraft_type')->unique()->count(),
            'totalLayouts' => $layouts->count(),
            'activeLayouts' => $layouts->where('status', 'Active')->count(),
            'inactiveLayouts' => $layouts->where('status', 'Inactive')->count(),
            'popularAircraft' => $popularAircraft,
        ]);
    }

    public function index(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', Rule::in(self::AIRLINES)],
            'aircraft_type' => ['nullable', Rule::in(self::AIRCRAFT_TYPES)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ])->validate();
        $layouts = collect($this->seatLayouts($request));
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')), 'UTF-8');

        if ($search !== '') {
            $layouts = $layouts->filter(fn (array $layout): bool => str_contains(
                mb_strtolower(implode(' ', [
                    $layout['airline'],
                    $layout['aircraft_type'],
                    $layout['layout_name'],
                ]), 'UTF-8'),
                $search
            ));
        }
        foreach (['airline', 'aircraft_type', 'status'] as $field) {
            if (!empty($filters[$field])) {
                $layouts = $layouts->where($field, $filters[$field]);
            }
        }

        return view('dashboard.seats.index', [
            'layouts' => $layouts->values(),
            'filters' => $filters,
            'airlines' => self::AIRLINES,
            'aircraftTypes' => self::AIRCRAFT_TYPES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.seats.form', [
            'layout' => null,
            'airlines' => self::AIRLINES,
            'aircraftTypes' => self::AIRCRAFT_TYPES,
            'cabins' => self::CABINS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->layoutRules());
        $layouts = $this->seatLayouts($request);
        $id = Str::slug($validated['layout_name']).'-'.Str::lower(Str::random(5));
        $layout = $this->normalizeLayout($validated, [
            'id' => $id,
            'seat_map' => $this->buildSeatMap((int) $validated['total_seats'], $validated['cabins']),
            'created_at' => now()->toDateString(),
        ]);
        $layouts[$id] = $layout;
        $request->session()->put(self::LAYOUTS_KEY, $layouts);
        $this->recordHistory($request, 'Added seat layout', $layout);

        return redirect()->route('role.seats.map', ['layout' => $id])
            ->with('status', 'Seat layout created. Design its seat map to continue.');
    }

    public function show(Request $request): View
    {
        return view('dashboard.seats.show', [
            'layout' => $this->findLayout($request, (string) $request->route('layout')),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.seats.form', [
            'layout' => $this->findLayout($request, (string) $request->route('layout')),
            'airlines' => self::AIRLINES,
            'aircraftTypes' => self::AIRCRAFT_TYPES,
            'cabins' => self::CABINS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $id = (string) $request->route('layout');
        $existing = $this->findLayout($request, $id);
        $validated = $request->validate($this->layoutRules());
        $updated = $this->normalizeLayout($validated, $existing);

        if ((int) $existing['total_seats'] !== (int) $updated['total_seats']
            || $existing['cabins'] !== $updated['cabins']) {
            $updated['seat_map'] = $this->buildSeatMap((int) $updated['total_seats'], $updated['cabins']);
        }

        $layouts = $this->seatLayouts($request);
        $layouts[$id] = $updated;
        $request->session()->put(self::LAYOUTS_KEY, $layouts);
        $this->recordHistory($request, 'Updated seat layout', $updated);

        return redirect()->route('role.seats.show', ['layout' => $id])
            ->with('status', 'Seat layout updated.');
    }

    public function map(Request $request): View
    {
        $layout = $this->findLayout($request, (string) $request->route('layout'));
        $seatTypes = array_merge($layout['cabins'], array_diff(self::SEAT_TYPES, self::CABINS));

        return view('dashboard.seats.map', [
            'layout' => $layout,
            'seatRows' => $seatRows = array_chunk(array_keys($layout['seat_map']), count(self::SEAT_COLUMNS)),
            'seatColumns' => self::SEAT_COLUMNS,
            'seatTypes' => $seatTypes,
            'emergencyExitRows' => $layout['total_seats'] > 24 ? [12, 13] : [],
            'initialSeatType' => in_array('Economy', $layout['cabins'], true)
                ? 'Economy'
                : $layout['cabins'][0],
        ]);
    }

    public function saveMap(Request $request): RedirectResponse
    {
        $id = (string) $request->route('layout');
        $layout = $this->findLayout($request, $id);
        $allowedSeatTypes = array_merge($layout['cabins'], array_diff(self::SEAT_TYPES, self::CABINS));
        $validated = $request->validate([
            'seat_map' => ['required', 'array'],
            'seat_map.*' => ['required', Rule::in($allowedSeatTypes)],
        ]);
        $expectedSeats = array_keys($layout['seat_map']);
        $submittedSeats = array_keys($validated['seat_map']);
        sort($expectedSeats);
        sort($submittedSeats);

        if ($expectedSeats !== $submittedSeats) {
            throw ValidationException::withMessages([
                'seat_map' => 'The submitted seat map does not match this layout.',
            ]);
        }

        $layout['seat_map'] = $validated['seat_map'];
        $layouts = $this->seatLayouts($request);
        $layouts[$id] = $layout;
        $request->session()->put(self::LAYOUTS_KEY, $layouts);
        $this->recordHistory($request, 'Updated seat map', $layout);

        return redirect()->route('role.seats.show', ['layout' => $id])
            ->with('status', 'Seat map saved successfully.');
    }

    public function confirmDelete(Request $request): View
    {
        return view('dashboard.seats.delete', [
            'layout' => $this->findLayout($request, (string) $request->route('layout')),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $id = (string) $request->route('layout');
        $layout = $this->findLayout($request, $id);
        $layouts = $this->seatLayouts($request);
        unset($layouts[$id]);
        $request->session()->put(self::LAYOUTS_KEY, $layouts);
        $this->recordHistory($request, 'Deleted seat layout', $layout);

        return redirect()->route('role.seats.index')
            ->with('status', 'Seat layout deleted.');
    }

    public function rules(Request $request): View
    {
        return view('dashboard.seats.rules', [
            'rules' => $this->seatRules($request),
        ]);
    }

    public function createRule(): View
    {
        return view('dashboard.seats.rule-form', [
            'rule' => null,
            'cabins' => self::CABINS,
            'ruleTypes' => self::RULE_TYPES,
            'conditions' => self::CONDITIONS,
        ]);
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->seatRuleValidation());
        $rules = $this->seatRules($request);
        $id = Str::slug($validated['name']).'-'.Str::lower(Str::random(5));
        $rule = $this->normalizeRule($validated, ['id' => $id]);
        $rules[$id] = $rule;
        $request->session()->put(self::RULES_KEY, $rules);
        $this->recordHistory($request, 'Added seat rule', ['aircraft_type' => 'All aircraft']);

        return redirect()->route('role.seats.rules')
            ->with('status', 'Seat rule created.');
    }

    public function editRule(Request $request): View
    {
        return view('dashboard.seats.rule-form', [
            'rule' => $this->findRule($request, (string) $request->route('rule')),
            'cabins' => self::CABINS,
            'ruleTypes' => self::RULE_TYPES,
            'conditions' => self::CONDITIONS,
        ]);
    }

    public function updateRule(Request $request): RedirectResponse
    {
        $id = (string) $request->route('rule');
        $existing = $this->findRule($request, $id);
        $validated = $request->validate($this->seatRuleValidation());
        $rule = $this->normalizeRule($validated, $existing);
        $rules = $this->seatRules($request);
        $rules[$id] = $rule;
        $request->session()->put(self::RULES_KEY, $rules);
        $this->recordHistory($request, 'Updated seat rule', ['aircraft_type' => 'All aircraft']);

        return redirect()->route('role.seats.rules')
            ->with('status', 'Seat rule updated.');
    }

    public function destroyRule(Request $request): RedirectResponse
    {
        $id = (string) $request->route('rule');
        $rule = $this->findRule($request, $id);
        $rules = $this->seatRules($request);
        unset($rules[$id]);
        $request->session()->put(self::RULES_KEY, $rules);
        $this->recordHistory($request, 'Deleted seat rule: '.$rule['name'], ['aircraft_type' => 'All aircraft']);

        return redirect()->route('role.seats.rules')
            ->with('status', 'Seat rule deleted.');
    }

    public function history(Request $request): View
    {
        return view('dashboard.seats.history', [
            'history' => $request->session()->get(self::HISTORY_KEY, []),
        ]);
    }

    public function status(Request $request): View
    {
        return view('dashboard.seats.status', [
            'layouts' => $this->seatLayouts($request),
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', Rule::in(self::STATUSES)],
        ]);
        $layouts = $this->seatLayouts($request);

        foreach ($validated['statuses'] as $id => $status) {
            abort_unless(isset($layouts[$id]), 404);
            if ($layouts[$id]['status'] !== $status) {
                $layouts[$id]['status'] = $status;
                $this->recordHistory($request, 'Changed layout status to '.$status, $layouts[$id]);
            }
        }

        $request->session()->put(self::LAYOUTS_KEY, $layouts);

        return redirect()->route('role.seats.status')
            ->with('status', 'Seat layout statuses saved.');
    }

    private function layoutRules(): array
    {
        return [
            'airline' => ['required', Rule::in(self::AIRLINES)],
            'aircraft_type' => ['required', Rule::in(self::AIRCRAFT_TYPES)],
            'layout_name' => ['required', 'string', 'max:120'],
            'total_seats' => ['required', 'integer', 'between:1,600'],
            'cabins' => ['required', 'array', 'min:1'],
            'cabins.*' => ['required', Rule::in(self::CABINS)],
            'status' => ['required', Rule::in(self::STATUSES)],
        ];
    }

    private function seatRuleValidation(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'applicable_class' => ['required', Rule::in(self::CABINS)],
            'buy_type' => ['required', Rule::in(self::RULE_TYPES)],
            'description' => ['required', 'string', 'max:500'],
            'conditions' => ['required', 'array', 'min:1'],
            'conditions.*' => ['required', Rule::in(self::CONDITIONS)],
        ];
    }

    private function normalizeLayout(array $validated, array $existing): array
    {
        return array_merge($existing, [
            'airline' => $validated['airline'],
            'aircraft_type' => $validated['aircraft_type'],
            'layout_name' => trim($validated['layout_name']),
            'total_seats' => (int) $validated['total_seats'],
            'cabins' => array_values(array_unique($validated['cabins'])),
            'status' => $validated['status'],
        ]);
    }

    private function normalizeRule(array $validated, array $existing): array
    {
        return array_merge($existing, [
            'name' => trim($validated['name']),
            'applicable_class' => $validated['applicable_class'],
            'buy_type' => $validated['buy_type'],
            'description' => trim($validated['description']),
            'conditions' => array_values(array_unique($validated['conditions'])),
        ]);
    }

    private function buildSeatMap(int $totalSeats, array $cabins): array
    {
        $map = [];
        for ($seatNumber = 0; $seatNumber < $totalSeats; $seatNumber++) {
            $row = intdiv($seatNumber, count(self::SEAT_COLUMNS)) + 1;
            $column = self::SEAT_COLUMNS[$seatNumber % count(self::SEAT_COLUMNS)];
            $seatType = 'Economy';

            if ($row === 1 && in_array('First Class', $cabins, true)) {
                $seatType = 'First Class';
            } elseif ($row <= 5 && in_array('Business', $cabins, true)) {
                $seatType = 'Business';
            } elseif (!in_array('Economy', $cabins, true)) {
                $seatType = $cabins[0];
            }

            $map[$row.$column] = $seatType;
        }

        return $map;
    }

    private function seatLayouts(Request $request): array
    {
        $defaultCabins = self::CABINS;

        return $request->session()->get(self::LAYOUTS_KEY, [
            'layout-a320-standard' => [
                'id' => 'layout-a320-standard',
                'airline' => 'Myanmar Airways International',
                'aircraft_type' => 'Airbus A320',
                'layout_name' => 'A320 Standard',
                'total_seats' => 180,
                'cabins' => $defaultCabins,
                'status' => 'Active',
                'created_at' => '2026-01-10',
                'seat_map' => $this->buildSeatMap(180, $defaultCabins),
            ],
            'layout-b737-standard' => [
                'id' => 'layout-b737-standard',
                'airline' => 'Thai Airways',
                'aircraft_type' => 'Boeing 737',
                'layout_name' => 'B737 Standard',
                'total_seats' => 160,
                'cabins' => $defaultCabins,
                'status' => 'Active',
                'created_at' => '2026-01-11',
                'seat_map' => $this->buildSeatMap(160, $defaultCabins),
            ],
            'layout-a350-premium' => [
                'id' => 'layout-a350-premium',
                'airline' => 'Singapore Airlines',
                'aircraft_type' => 'Airbus A350',
                'layout_name' => 'A350 Premium',
                'total_seats' => 300,
                'cabins' => $defaultCabins,
                'status' => 'Active',
                'created_at' => '2026-01-12',
                'seat_map' => $this->buildSeatMap(300, $defaultCabins),
            ],
            'layout-b787-luxury' => [
                'id' => 'layout-b787-luxury',
                'airline' => 'Qatar Airways',
                'aircraft_type' => 'Boeing 787',
                'layout_name' => 'B787 Luxury',
                'total_seats' => 280,
                'cabins' => $defaultCabins,
                'status' => 'Active',
                'created_at' => '2026-01-13',
                'seat_map' => $this->buildSeatMap(280, $defaultCabins),
            ],
            'layout-a380-standard' => [
                'id' => 'layout-a380-standard',
                'airline' => 'Emirates',
                'aircraft_type' => 'Airbus A380',
                'layout_name' => 'A380 Standard',
                'total_seats' => 500,
                'cabins' => $defaultCabins,
                'status' => 'Inactive',
                'created_at' => '2026-01-14',
                'seat_map' => $this->buildSeatMap(500, $defaultCabins),
            ],
        ]);
    }

    private function seatRules(Request $request): array
    {
        return $request->session()->get(self::RULES_KEY, [
            'window-seat-preference' => [
                'id' => 'window-seat-preference',
                'name' => 'Window Seat Preference',
                'applicable_class' => 'Economy',
                'buy_type' => 'Allow',
                'description' => 'Passengers can select window seats for Economy class.',
                'conditions' => ['Window Seats', 'Aisle Seats', 'Exit Row Seats'],
            ],
        ]);
    }

    private function findLayout(Request $request, string $id): array
    {
        $layout = $this->seatLayouts($request)[$id] ?? null;
        abort_if($layout === null, 404);

        return $layout;
    }

    private function findRule(Request $request, string $id): array
    {
        $rule = $this->seatRules($request)[$id] ?? null;
        abort_if($rule === null, 404);

        return $rule;
    }

    private function recordHistory(Request $request, string $action, array $context): void
    {
        $history = $request->session()->get(self::HISTORY_KEY, []);
        array_unshift($history, [
            'date' => now()->toDateTimeString(),
            'user' => $request->user()->first_name ?: $request->user()->name,
            'action' => $action,
            'aircraft' => $context['aircraft_type'] ?? 'All aircraft',
            'details' => $context['layout_name'] ?? $context['name'] ?? 'Seat configuration',
        ]);
        $request->session()->put(self::HISTORY_KEY, array_slice($history, 0, 100));
    }
}
