<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Illuminate\Support\Str;

class FareManagementController
{
    private const FARES_KEY = 'admin_demo_fares';
    private const RULES_KEY = 'admin_demo_fare_rules';
    private const DISCOUNTS_KEY = 'admin_demo_fare_discounts';
    private const SEASONS_KEY = 'admin_demo_fare_seasons';
    private const TAXES_KEY = 'admin_demo_fare_taxes';
    private const HISTORY_KEY = 'admin_demo_fare_history';
    private const STATUSES = ['Active', 'Inactive'];
    private const AIRLINES = [
        'Myanmar Airways International',
        'Thai Airways',
        'Singapore Airlines',
        'Qatar Airways',
        'Emirates',
    ];
    private const ROUTES = [
        'RGN → BKK',
        'RGN → SIN',
        'RGN → DXB',
        'RGN → DOH',
        'RGN → KUL',
    ];
    private const CABINS = ['Economy', 'Business', 'First Class'];

    public function dashboard(Request $request): View
    {
        $fares = collect($this->fares($request));
        $popularRoutes = $fares
            ->groupBy('route')
            ->map(fn ($items, string $route): array => [
                'route' => $route,
                'fares' => $items->count(),
                'price' => $items->min('total_price'),
            ])
            ->sortByDesc('fares')
            ->take(4)
            ->values();

        return view('dashboard.fares.dashboard', [
            'totalFares' => $fares->count(),
            'activeFares' => $fares->where('status', 'Active')->count(),
            'inactiveFares' => $fares->where('status', 'Inactive')->count(),
            'totalRevenue' => $fares->sum('revenue'),
            'popularRoutes' => $popularRoutes,
        ]);
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', Rule::in(self::AIRLINES)],
            'route' => ['nullable', Rule::in(self::ROUTES)],
            'class' => ['nullable', Rule::in(self::CABINS)],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
        $fares = collect($this->fares($request));
        $search = mb_strtolower(trim((string) ($filters['search'] ?? '')), 'UTF-8');

        if ($search !== '') {
            $fares = $fares->filter(fn (array $fare): bool => str_contains(
                mb_strtolower($fare['airline'].' '.$fare['route'].' '.$fare['class'], 'UTF-8'),
                $search
            ));
        }

        foreach (['airline', 'route', 'class'] as $field) {
            if (!empty($filters[$field])) {
                $fares = $fares->where($field, $filters[$field]);
            }
        }
        if (!empty($filters['date_from'])) {
            $fares = $fares->filter(fn (array $fare): bool => $fare['effective_date'] >= $filters['date_from']);
        }
        if (!empty($filters['date_to'])) {
            $fares = $fares->filter(fn (array $fare): bool => $fare['effective_date'] <= $filters['date_to']);
        }

        return view('dashboard.fares.index', [
            'fares' => $fares->values(),
            'filters' => $filters,
            'airlines' => self::AIRLINES,
            'routes' => self::ROUTES,
            'cabins' => self::CABINS,
        ]);
    }

    public function create(): View
    {
        return $this->fareForm(null);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->fareValidation());
        $fares = $this->fares($request);
        $fare = $this->normalizeFare($validated, [
            'id' => Str::slug($validated['airline'].'-'.$validated['route'].'-'.$validated['class']).'-'.Str::lower(Str::random(5)),
            'created_at' => now()->toDateString(),
            'bookings' => 0,
            'revenue' => 0,
        ]);
        $fares[$fare['id']] = $fare;
        $request->session()->put(self::FARES_KEY, $fares);
        $this->recordHistory($request, 'Created fare', $this->fareLabel($fare));

        return redirect()->route('role.fares.show', ['fare' => $fare['id']])
            ->with('status', 'Fare created successfully.');
    }

    public function show(Request $request): View
    {
        return view('dashboard.fares.show', [
            'fare' => $this->findFare($request, (string) $request->route('fare')),
        ]);
    }

    public function edit(Request $request): View
    {
        return $this->fareForm($this->findFare($request, (string) $request->route('fare')));
    }

    public function update(Request $request): RedirectResponse
    {
        $id = (string) $request->route('fare');
        $existing = $this->findFare($request, $id);
        $validated = $request->validate($this->fareValidation());
        $updated = $this->normalizeFare($validated, $existing);
        $fares = $this->fares($request);
        $fares[$id] = $updated;
        $request->session()->put(self::FARES_KEY, $fares);
        $this->recordHistory($request, 'Updated fare', $this->fareLabel($updated));

        return redirect()->route('role.fares.show', ['fare' => $id])
            ->with('status', 'Fare updated successfully.');
    }

    public function confirmDelete(Request $request): View
    {
        return view('dashboard.fares.delete', [
            'fare' => $this->findFare($request, (string) $request->route('fare')),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $id = (string) $request->route('fare');
        $fare = $this->findFare($request, $id);
        $fares = $this->fares($request);
        unset($fares[$id]);
        $request->session()->put(self::FARES_KEY, $fares);
        $this->recordHistory($request, 'Deleted fare', $this->fareLabel($fare));

        return redirect()->route('role.fares.index')
            ->with('status', 'Fare deleted successfully.');
    }

    public function rules(Request $request): View
    {
        return view('dashboard.fares.rules', [
            'rules' => $request->session()->get(self::RULES_KEY, $this->defaultRules()),
        ]);
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'baggage_allowance' => ['required', 'integer', 'between:0,200'],
            'extra_baggage_fee' => ['required', 'numeric', 'between:0,999999'],
            'refund_policy' => ['required', Rule::in(['Refundable with fee', 'Fully refundable', 'Non-refundable'])],
            'refund_fee' => ['required', 'numeric', 'between:0,999999'],
            'change_policy' => ['required', Rule::in(['Changes allowed', 'Changes allowed with restrictions', 'Changes not allowed'])],
            'change_fee' => ['required', 'numeric', 'between:0,999999'],
            'other_rules' => ['nullable', 'string', 'max:1000'],
        ]);
        $validated['baggage_allowance'] = (int) $validated['baggage_allowance'];
        $validated['extra_baggage_fee'] = (float) $validated['extra_baggage_fee'];
        $validated['refund_fee'] = (float) $validated['refund_fee'];
        $validated['change_fee'] = (float) $validated['change_fee'];
        $validated['other_rules'] = trim((string) ($validated['other_rules'] ?? ''));
        $request->session()->put(self::RULES_KEY, $validated);
        $this->recordHistory($request, 'Updated fare rules', 'Fare rules');

        return redirect()->route('role.fares.rules')
            ->with('status', 'Fare rules saved successfully.');
    }

    public function discounts(Request $request): View
    {
        return view('dashboard.fares.discounts', [
            'discounts' => $this->discountsData($request),
        ]);
    }

    public function storeDiscount(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['Percentage', 'Fixed Amount'])],
            'value' => ['required', 'numeric', 'min:0', $request->input('type') === 'Percentage' ? 'max:100' : 'max:999999'],
            'applies_to' => ['required', Rule::in(['All Routes', 'Selected Routes'])],
            'status' => ['required', Rule::in(self::STATUSES)],
            'valid_until' => ['nullable', 'date'],
        ]);
        $discounts = $this->discountsData($request);
        $discount = array_merge($validated, [
            'id' => Str::slug($validated['name']).'-'.Str::lower(Str::random(5)),
            'value' => (float) $validated['value'],
        ]);
        $discounts[$discount['id']] = $discount;
        $request->session()->put(self::DISCOUNTS_KEY, $discounts);
        $this->recordHistory($request, 'Added discount', $discount['name']);

        return redirect()->route('role.fares.discounts')
            ->with('status', 'Discount added successfully.');
    }

    public function destroyDiscount(Request $request): RedirectResponse
    {
        $id = (string) $request->route('discount');
        $discounts = $this->discountsData($request);
        $discount = $discounts[$id] ?? null;
        abort_if($discount === null, 404);
        unset($discounts[$id]);
        $request->session()->put(self::DISCOUNTS_KEY, $discounts);
        $this->recordHistory($request, 'Deleted discount', $discount['name']);

        return redirect()->route('role.fares.discounts')
            ->with('status', 'Discount deleted successfully.');
    }

    public function seasonalPricing(Request $request): View
    {
        return view('dashboard.fares.seasons', [
            'seasons' => $this->seasonsData($request),
        ]);
    }

    public function storeSeason(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'season_type' => ['required', 'string', 'max:80'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'adjustment' => ['required', 'numeric', 'between:-100,500'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
        $seasons = $this->seasonsData($request);
        $season = array_merge($validated, [
            'id' => Str::slug($validated['season_type'].'-'.$validated['start_date']).'-'.Str::lower(Str::random(5)),
            'adjustment' => (float) $validated['adjustment'],
        ]);
        $seasons[$season['id']] = $season;
        $request->session()->put(self::SEASONS_KEY, $seasons);
        $this->recordHistory($request, 'Added seasonal pricing', $season['season_type']);

        return redirect()->route('role.fares.seasons')
            ->with('status', 'Seasonal pricing saved successfully.');
    }

    public function destroySeason(Request $request): RedirectResponse
    {
        $id = (string) $request->route('season');
        $seasons = $this->seasonsData($request);
        $season = $seasons[$id] ?? null;
        abort_if($season === null, 404);
        unset($seasons[$id]);
        $request->session()->put(self::SEASONS_KEY, $seasons);
        $this->recordHistory($request, 'Deleted seasonal pricing', $season['season_type']);

        return redirect()->route('role.fares.seasons')
            ->with('status', 'Seasonal pricing deleted.');
    }

    public function taxes(Request $request): View
    {
        return view('dashboard.fares.taxes', [
            'taxes' => $this->taxesData($request),
        ]);
    }

    public function storeTax(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(['Percentage', 'Fixed Amount'])],
            'description' => ['required', 'string', 'max:250'],
            'amount' => ['required', 'numeric', 'min:0', $request->input('type') === 'Percentage' ? 'max:100' : 'max:999999'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
        $taxes = $this->taxesData($request);
        $tax = array_merge($validated, [
            'id' => Str::slug($validated['name']).'-'.Str::lower(Str::random(5)),
            'amount' => (float) $validated['amount'],
        ]);
        $taxes[$tax['id']] = $tax;
        $request->session()->put(self::TAXES_KEY, $taxes);
        $this->recordHistory($request, 'Added tax or fee', $tax['name']);

        return redirect()->route('role.fares.taxes')
            ->with('status', 'Tax or fee added successfully.');
    }

    public function destroyTax(Request $request): RedirectResponse
    {
        $id = (string) $request->route('tax');
        $taxes = $this->taxesData($request);
        $tax = $taxes[$id] ?? null;
        abort_if($tax === null, 404);
        unset($taxes[$id]);
        $request->session()->put(self::TAXES_KEY, $taxes);
        $this->recordHistory($request, 'Deleted tax or fee', $tax['name']);

        return redirect()->route('role.fares.taxes')
            ->with('status', 'Tax or fee deleted.');
    }

    public function status(Request $request): View
    {
        return view('dashboard.fares.status', [
            'fares' => $this->fares($request),
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', Rule::in(self::STATUSES)],
        ]);
        $fares = $this->fares($request);

        foreach ($validated['statuses'] as $id => $status) {
            abort_unless(isset($fares[$id]), 404);
            if ($fares[$id]['status'] !== $status) {
                $fares[$id]['status'] = $status;
                $this->recordHistory($request, 'Changed fare status to '.$status, $this->fareLabel($fares[$id]));
            }
        }

        $request->session()->put(self::FARES_KEY, $fares);

        return redirect()->route('role.fares.status')
            ->with('status', 'Fare statuses saved successfully.');
    }

    private function fareForm(?array $fare): View
    {
        return view('dashboard.fares.form', [
            'fare' => $fare,
            'airlines' => self::AIRLINES,
            'routes' => self::ROUTES,
            'cabins' => self::CABINS,
        ]);
    }

    private function fareValidation(): array
    {
        return [
            'airline' => ['required', Rule::in(self::AIRLINES)],
            'route' => ['required', Rule::in(self::ROUTES)],
            'class' => ['required', Rule::in(self::CABINS)],
            'base_fare' => ['required', 'numeric', 'between:0,999999'],
            'tax_fee' => ['required', 'numeric', 'between:0,999999'],
            'effective_date' => ['required', 'date'],
            'expires_date' => ['nullable', 'date', 'after_or_equal:effective_date'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ];
    }

    private function normalizeFare(array $validated, array $existing): array
    {
        $baseFare = (float) $validated['base_fare'];
        $taxFee = (float) $validated['tax_fee'];

        return array_merge($existing, [
            'airline' => $validated['airline'],
            'route' => $validated['route'],
            'class' => $validated['class'],
            'base_fare' => $baseFare,
            'tax_fee' => $taxFee,
            'total_price' => $baseFare + $taxFee,
            'effective_date' => $validated['effective_date'],
            'expires_date' => $validated['expires_date'] ?? null,
            'status' => $validated['status'],
        ]);
    }

    private function fares(Request $request): array
    {
        return $request->session()->get(self::FARES_KEY, [
            'fare-mai-economy' => [
                'id' => 'fare-mai-economy', 'airline' => self::AIRLINES[0], 'route' => self::ROUTES[0],
                'class' => 'Economy', 'base_fare' => 150, 'tax_fee' => 30, 'total_price' => 180,
                'effective_date' => '2026-12-01', 'expires_date' => '2026-12-31', 'status' => 'Active',
                'bookings' => 420, 'revenue' => 31200,
            ],
            'fare-thai-business' => [
                'id' => 'fare-thai-business', 'airline' => self::AIRLINES[1], 'route' => self::ROUTES[1],
                'class' => 'Business', 'base_fare' => 450, 'tax_fee' => 50, 'total_price' => 500,
                'effective_date' => '2026-12-01', 'expires_date' => '2026-12-31', 'status' => 'Active',
                'bookings' => 310, 'revenue' => 27900,
            ],
            'fare-singapore-first' => [
                'id' => 'fare-singapore-first', 'airline' => self::AIRLINES[2], 'route' => self::ROUTES[1],
                'class' => 'First Class', 'base_fare' => 750, 'tax_fee' => 80, 'total_price' => 830,
                'effective_date' => '2026-12-01', 'expires_date' => '2026-12-31', 'status' => 'Active',
                'bookings' => 180, 'revenue' => 31100,
            ],
            'fare-qatar-economy' => [
                'id' => 'fare-qatar-economy', 'airline' => self::AIRLINES[3], 'route' => self::ROUTES[3],
                'class' => 'Economy', 'base_fare' => 320, 'tax_fee' => 50, 'total_price' => 370,
                'effective_date' => '2026-12-01', 'expires_date' => '2026-12-31', 'status' => 'Active',
                'bookings' => 260, 'revenue' => 17100,
            ],
            'fare-emirates-business' => [
                'id' => 'fare-emirates-business', 'airline' => self::AIRLINES[4], 'route' => self::ROUTES[2],
                'class' => 'Business', 'base_fare' => 500, 'tax_fee' => 60, 'total_price' => 560,
                'effective_date' => '2026-12-01', 'expires_date' => '2026-12-31', 'status' => 'Inactive',
                'bookings' => 190, 'revenue' => 10700,
            ],
        ]);
    }

    private function defaultRules(): array
    {
        return [
            'baggage_allowance' => 30,
            'extra_baggage_fee' => 50,
            'refund_policy' => 'Refundable with fee',
            'refund_fee' => 50,
            'change_policy' => 'Changes allowed',
            'change_fee' => 30,
            'other_rules' => 'All fares are subject to the operating airline\'s terms and conditions.',
        ];
    }

    private function discountsData(Request $request): array
    {
        return $request->session()->get(self::DISCOUNTS_KEY, [
            'summer-sale' => [
                'id' => 'summer-sale', 'name' => 'Summer Sale', 'type' => 'Percentage',
                'value' => 10, 'applies_to' => 'All Routes', 'valid_until' => '2026-12-31', 'status' => 'Active',
            ],
            'student-discount' => [
                'id' => 'student-discount', 'name' => 'Student Discount', 'type' => 'Percentage',
                'value' => 15, 'applies_to' => 'Selected Routes', 'valid_until' => '2027-03-31', 'status' => 'Active',
            ],
            'group-booking' => [
                'id' => 'group-booking', 'name' => 'Group Booking', 'type' => 'Fixed Amount',
                'value' => 30, 'applies_to' => 'Selected Routes', 'valid_until' => null, 'status' => 'Active',
            ],
        ]);
    }

    private function seasonsData(Request $request): array
    {
        return $request->session()->get(self::SEASONS_KEY, [
            'peak-season-2026' => [
                'id' => 'peak-season-2026', 'season_type' => 'Peak Season', 'start_date' => '2026-12-01',
                'end_date' => '2026-12-31', 'adjustment' => 20, 'status' => 'Active',
            ],
            'low-season-2027' => [
                'id' => 'low-season-2027', 'season_type' => 'Low Season', 'start_date' => '2027-02-01',
                'end_date' => '2027-03-31', 'adjustment' => -10, 'status' => 'Active',
            ],
        ]);
    }

    private function taxesData(Request $request): array
    {
        return $request->session()->get(self::TAXES_KEY, [
            'airport-tax' => [
                'id' => 'airport-tax', 'name' => 'Airport Tax', 'type' => 'Fixed Amount',
                'description' => 'Airport passenger service tax.', 'amount' => 25, 'status' => 'Active',
            ],
            'fuel-surcharge' => [
                'id' => 'fuel-surcharge', 'name' => 'Fuel Surcharge', 'type' => 'Fixed Amount',
                'description' => 'Fuel cost adjustment.', 'amount' => 15, 'status' => 'Active',
            ],
            'service-fee' => [
                'id' => 'service-fee', 'name' => 'Service Fee', 'type' => 'Percentage',
                'description' => 'Booking service charge.', 'amount' => 5, 'status' => 'Active',
            ],
        ]);
    }

    private function findFare(Request $request, string $id): array
    {
        $fare = $this->fares($request)[$id] ?? null;
        abort_if($fare === null, 404);

        return $fare;
    }

    private function fareLabel(array $fare): string
    {
        return $fare['airline'].' · '.$fare['route'].' · '.$fare['class'];
    }

    private function recordHistory(Request $request, string $action, string $detail): void
    {
        $history = $request->session()->get(self::HISTORY_KEY, []);
        array_unshift($history, [
            'date' => now()->toDateTimeString(),
            'user' => $request->user()->first_name ?: $request->user()->name,
            'action' => $action,
            'detail' => $detail,
        ]);
        $request->session()->put(self::HISTORY_KEY, \array_slice($history, 0, 100));
    }
}
