<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Str;
use RuntimeException;

class AddOnManagementController
{
    private const ADDONS_KEY = 'admin_demo_addons';
    private const PRICES_KEY = 'admin_demo_addon_prices';
    private const RULES_KEY = 'admin_demo_addon_rules';
    private const HISTORY_KEY = 'admin_demo_addon_history';
    private const STATUSES = ['Active', 'Inactive'];
    private const TYPES = ['Baggage', 'Seat', 'Meal', 'Insurance', 'Service'];
    private const CABINS = ['Economy', 'Business', 'First Class'];
    private const AIRLINES = [
        'Myanmar Airways International',
        'AirAsia',
        'Singapore Airlines',
        'Thai Airways',
        'Qatar Airways',
    ];

    public function dashboard(Request $request): View
    {
        $addons = collect($this->addons($request));

        return view('dashboard.addons.dashboard', [
            'totalAddons' => $addons->count(),
            'activeAddons' => $addons->where('status', 'Active')->count(),
            'inactiveAddons' => $addons->where('status', 'Inactive')->count(),
            'totalBookings' => $addons->max('bookings') ?? 0,
            'popularAddons' => $addons->sortByDesc('bookings')->take(4)->values(),
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'type' => ['nullable', Rule::in(self::TYPES)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ]);
        $addons = collect($this->addons($request));
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')), 'UTF-8');

        if ($search !== '') {
            $addons = $addons->filter(fn (array $addon): bool => str_contains(
                mb_strtolower($addon['name'].' '.$addon['type'], 'UTF-8'),
                $search
            ));
        }
        if (!empty($filters['type'])) {
            $addons = $addons->where('type', $filters['type']);
        }
        if (!empty($filters['status'])) {
            $addons = $addons->where('status', $filters['status']);
        }

        return view('dashboard.addons.index', [
            'addons' => $addons->values(),
            'filters' => $filters,
            'types' => self::TYPES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.addons.form', [
            'addon' => null,
            'types' => self::TYPES,
            'airlines' => self::AIRLINES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->addonRules());
        $addons = $this->addons($request);
        $id = Str::slug($validated['name']).'-'.Str::lower(Str::random(5));
        $addon = $this->normalizeAddon($validated, [
            'id' => $id,
            'image' => $this->storeImage($request),
            'bookings' => 0,
            'created_at' => now()->toDateString(),
        ]);
        $addons[$id] = $addon;
        $request->session()->put(self::ADDONS_KEY, $addons);
        $this->recordHistory($request, 'Added add-on', $addon['name']);

        return redirect()->route('role.addons.show', ['addon' => $id])
            ->with('status', 'Add-on created successfully.');
    }

    public function show(Request $request): View
    {
        $addon = $this->findAddon($request, (string) $request->route('addon'));

        return view('dashboard.addons.show', [
            'addon' => $addon,
            'rules' => $this->rulesFor($request, $addon['id']),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.addons.form', [
            'addon' => $this->findAddon($request, (string) $request->route('addon')),
            'types' => self::TYPES,
            'airlines' => self::AIRLINES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $id = (string) $request->route('addon');
        $existing = $this->findAddon($request, $id);
        $validated = $request->validate($this->addonRules());
        $updated = $this->normalizeAddon($validated, $existing);

        if ($request->hasFile('image')) {
            $updated['image'] = $this->storeImage($request);
            if (!empty($existing['image'])) {
                Storage::disk('public')->delete($existing['image']);
            }
        }

        $addons = $this->addons($request);
        $addons[$id] = $updated;
        $request->session()->put(self::ADDONS_KEY, $addons);
        $this->recordHistory($request, 'Updated add-on', $updated['name']);

        return redirect()->route('role.addons.show', ['addon' => $id])
            ->with('status', 'Add-on updated successfully.');
    }

    public function confirmDelete(Request $request): View
    {
        return view('dashboard.addons.delete', [
            'addon' => $this->findAddon($request, (string) $request->route('addon')),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $id = (string) $request->route('addon');
        $addon = $this->findAddon($request, $id);
        $addons = $this->addons($request);
        unset($addons[$id]);
        $request->session()->put(self::ADDONS_KEY, $addons);

        $prices = $this->priceRules($request);
        $request->session()->put(
            self::PRICES_KEY,
            array_filter($prices, fn (array $rule): bool => $rule['addon_id'] !== $id)
        );
        $rules = $request->session()->get(self::RULES_KEY, []);
        unset($rules[$id]);
        $request->session()->put(self::RULES_KEY, $rules);

        if (!empty($addon['image'])) {
            Storage::disk('public')->delete($addon['image']);
        }
        $this->recordHistory($request, 'Deleted add-on', $addon['name']);

        return redirect()->route('role.addons.index')
            ->with('status', 'Add-on deleted successfully.');
    }

    public function pricing(Request $request): View
    {
        return view('dashboard.addons.pricing', [
            'addons' => $this->addons($request),
            'priceRules' => $this->priceRules($request),
            'airlines' => self::AIRLINES,
            'statuses' => self::STATUSES,
        ]);
    }

    public function storePriceRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'addon_id' => ['required', Rule::in(array_keys($this->addons($request)))],
            'airline' => ['required', Rule::in(self::AIRLINES)],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
        $prices = $this->priceRules($request);
        $validated['id'] = (string) Str::uuid();
        $prices[] = $validated;
        $request->session()->put(self::PRICES_KEY, $prices);
        $addonName = $this->findAddon($request, $validated['addon_id'])['name'];
        $this->recordHistory($request, 'Added airline price rule', $addonName);

        return redirect()->route('role.addons.pricing')
            ->with('status', 'Airline price rule added.');
    }

    public function destroyPriceRule(Request $request): RedirectResponse
    {
        $ruleId = (string) $request->route('rule');
        $prices = $this->priceRules($request);
        $rule = collect($prices)->firstWhere('id', $ruleId);
        abort_if($rule === null, 404);

        $request->session()->put(
            self::PRICES_KEY,
            array_values(array_filter($prices, fn (array $price): bool => $price['id'] !== $ruleId))
        );
        $addonName = $this->addons($request)[$rule['addon_id']]['name'] ?? 'Add-on';
        $this->recordHistory($request, 'Deleted airline price rule', $addonName);

        return redirect()->route('role.addons.pricing')
            ->with('status', 'Airline price rule deleted.');
    }

    public function rules(Request $request): View
    {
        $addons = $this->addons($request);

        return view('dashboard.addons.rules', [
            'addons' => $addons,
            'rulesByAddon' => collect($addons)->mapWithKeys(
                fn (array $addon): array => [$addon['id'] => $this->rulesFor($request, $addon['id'])]
            ),
        ]);
    }

    public function editRules(Request $request): View
    {
        $addon = $this->findAddon($request, (string) $request->route('addon'));

        return view('dashboard.addons.rules-form', [
            'addon' => $addon,
            'rules' => $this->rulesFor($request, $addon['id']),
            'cabins' => self::CABINS,
        ]);
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $addon = $this->findAddon($request, (string) $request->route('addon'));
        $validated = $request->validate([
            'cabins' => ['required', 'array', 'min:1'],
            'cabins.*' => ['required', Rule::in(self::CABINS)],
            'promo_fares' => ['sometimes', 'boolean'],
        ]);
        $rules = $request->session()->get(self::RULES_KEY, []);
        $rules[$addon['id']] = [
            'cabins' => array_values(array_unique($validated['cabins'])),
            'promo_fares' => (bool) ($validated['promo_fares'] ?? false),
        ];
        $request->session()->put(self::RULES_KEY, $rules);
        $this->recordHistory($request, 'Updated add-on rules', $addon['name']);

        return redirect()->route('role.addons.rules')
            ->with('status', 'Add-on rules updated.');
    }

    public function history(Request $request): View
    {
        return view('dashboard.addons.history', [
            'history' => $request->session()->get(self::HISTORY_KEY, []),
        ]);
    }

    public function status(Request $request): View
    {
        return view('dashboard.addons.status', [
            'addons' => $this->addons($request),
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', Rule::in(self::STATUSES)],
        ]);
        $addons = $this->addons($request);

        foreach ($validated['statuses'] as $id => $status) {
            abort_unless(isset($addons[$id]), 404);
            if ($addons[$id]['status'] !== $status) {
                $addons[$id]['status'] = $status;
                $this->recordHistory($request, 'Changed status to '.$status, $addons[$id]['name']);
            }
        }

        $request->session()->put(self::ADDONS_KEY, $addons);

        return redirect()->route('role.addons.status')
            ->with('status', 'Add-on statuses saved.');
    }

    private function addonRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::in(self::TYPES)],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'description' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'airlines' => ['required', 'array', 'min:1'],
            'airlines.*' => ['required', Rule::in(self::AIRLINES)],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    private function normalizeAddon(array $validated, array $existing): array
    {
        return array_merge($existing, [
            'name' => trim($validated['name']),
            'type' => $validated['type'],
            'price' => (float) $validated['price'],
            'description' => trim((string) ($validated['description'] ?? '')),
            'status' => $validated['status'],
            'airlines' => array_values(array_unique($validated['airlines'])),
        ]);
    }

    private function storeImage(Request $request): ?string
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('add-ons', 'public');
        if ($path === false) {
            throw new RuntimeException('Unable to store the add-on image.');
        }

        return $path;
    }

    private function addons(Request $request): array
    {
        return $request->session()->get(self::ADDONS_KEY, [
            'extra-baggage' => [
                'id' => 'extra-baggage', 'name' => 'Extra Baggage (23kg)', 'type' => 'Baggage',
                'price' => 30, 'description' => 'Add extra baggage for your journey.',
                'status' => 'Active', 'airlines' => self::AIRLINES, 'image' => null,
                'bookings' => 12450, 'created_at' => '2026-01-10',
            ],
            'seat-selection' => [
                'id' => 'seat-selection', 'name' => 'Seat Selection', 'type' => 'Seat',
                'price' => 15, 'description' => 'Choose your preferred seat before departure.',
                'status' => 'Active', 'airlines' => self::AIRLINES, 'image' => null,
                'bookings' => 10230, 'created_at' => '2026-01-10',
            ],
            'meal-selection' => [
                'id' => 'meal-selection', 'name' => 'Meal Selection', 'type' => 'Meal',
                'price' => 12, 'description' => 'Choose a meal for your flight.',
                'status' => 'Active', 'airlines' => self::AIRLINES, 'image' => null,
                'bookings' => 8760, 'created_at' => '2026-01-10',
            ],
            'travel-insurance' => [
                'id' => 'travel-insurance', 'name' => 'Travel Insurance', 'type' => 'Insurance',
                'price' => 20, 'description' => 'Travel protection for your trip.',
                'status' => 'Active', 'airlines' => self::AIRLINES, 'image' => null,
                'bookings' => 6340, 'created_at' => '2026-01-10',
            ],
            'priority-boarding' => [
                'id' => 'priority-boarding', 'name' => 'Priority Boarding', 'type' => 'Service',
                'price' => 10, 'description' => 'Board the aircraft ahead of general boarding.',
                'status' => 'Inactive', 'airlines' => self::AIRLINES, 'image' => null,
                'bookings' => 5210, 'created_at' => '2026-01-10',
            ],
        ]);
    }

    private function priceRules(Request $request): array
    {
        return $request->session()->get(self::PRICES_KEY, [
            [
                'id' => 'price-rule-1', 'addon_id' => 'extra-baggage',
                'airline' => 'Myanmar Airways International', 'price' => 30,
                'effective_from' => '2026-01-01', 'effective_to' => '2026-12-31', 'status' => 'Active',
            ],
            [
                'id' => 'price-rule-2', 'addon_id' => 'extra-baggage',
                'airline' => 'Thai Airways', 'price' => 35,
                'effective_from' => '2026-01-01', 'effective_to' => '2026-12-31', 'status' => 'Active',
            ],
            [
                'id' => 'price-rule-3', 'addon_id' => 'seat-selection',
                'airline' => 'Singapore Airlines', 'price' => 15,
                'effective_from' => '2026-01-01', 'effective_to' => '2026-12-31', 'status' => 'Active',
            ],
        ]);
    }

    private function rulesFor(Request $request, string $addonId): array
    {
        return $request->session()->get(self::RULES_KEY, [])[$addonId] ?? [
            'cabins' => self::CABINS,
            'promo_fares' => false,
        ];
    }

    private function findAddon(Request $request, string $id): array
    {
        $addon = $this->addons($request)[$id] ?? null;
        abort_if($addon === null, 404);

        return $addon;
    }

    private function recordHistory(Request $request, string $action, string $addonName): void
    {
        $history = $request->session()->get(self::HISTORY_KEY, []);
        array_unshift($history, [
            'date' => now()->toDateTimeString(),
            'user' => $request->user()->first_name ?: $request->user()->name,
            'action' => $action,
            'addon' => $addonName,
        ]);
        $request->session()->put(self::HISTORY_KEY, array_slice($history, 0, 100));
    }
}
