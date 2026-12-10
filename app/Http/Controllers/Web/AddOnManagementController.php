<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AddOns;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddOnManagementController extends Controller
{
    public function __construct(private AddOns $addOns)
    {
        parent::__construct($this->addOns);
    }

    public function dashboard(Request $request): View
    {
        return view('dashboard.addons.dashboard', $this->addOns->dashboardData());
    }

    public function index(): View
    {
        $addons = $this->addOns->allByRole(current_role() ?? 'guest');
        $addons->getCollection()->transform(fn ($addon) => $this->addOns->formatAddon($addon));

        return view('dashboard.addons.index', [
            'addons' => $addons,
            'filters' => request()->only(['search', 'type', 'status']),
            ...$this->addOns->getIndexData(),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.addons.form', [
            'addon' => null,
            ...$this->addOns->formOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        return parent::store($request);
    }

    public function show($id): View
    {
        $addon = $this->findAddon((int) request()->route('addon'));

        return view('dashboard.addons.show', [
            'addon' => $addon,
            'rules' => $this->addOns->rulesFor($addon['id']),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.addons.form', [
            'addon' => $this->findAddon((int) $request->route('addon')),
            ...$this->addOns->formOptions(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        return parent::update($request);
    }

    public function confirmDelete(Request $request): View
    {
        return view('dashboard.addons.delete', [
            'addon' => $this->findAddon((int) $request->route('addon')),
        ]);
    }

    public function destroy($id = null): RedirectResponse
    {
        return parent::destroy((int) request()->route('addon'));
    }

    public function pricing(Request $request): View
    {
        return view('dashboard.addons.pricing', [
            'addons' => $this->addonMap(),
            'priceRules' => $this->addOns->priceRules()->all(),
            'airlines' => $this->addOns->formOptions()['airlines'],
            'statuses' => $this->addOns->formOptions()['statuses'],
        ]);
    }

    public function storePriceRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'add_on_id' => ['required', 'integer', 'exists:add_ons,id'],
            'airline_id' => ['required', 'integer', 'exists:airlines,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999'],
            'effective_from' => ['required', 'date'],
            'effective_to' => ['nullable', 'date', 'after_or_equal:effective_from'],
            'status_id' => ['required', $this->addOns->masterDataCategoryRule('status')],
        ]);
        $this->addOns->createPriceRule($validated);

        return redirect()->route('role.addons.pricing')
            ->with('status', 'Airline price rule added.');
    }

    public function destroyPriceRule(Request $request): RedirectResponse
    {
        $this->addOns->deletePriceRule((int) $request->route('rule'));

        return redirect()->route('role.addons.pricing')
            ->with('status', 'Airline price rule deleted.');
    }

    public function rules(Request $request): View
    {
        $addons = $this->addOns->managementAddons();

        return view('dashboard.addons.rules', [
            'addons' => $addons,
            'rulesByAddon' => $addons->mapWithKeys(
                fn (array $addon): array => [$addon['id'] => $this->addOns->rulesFor($addon['id'])]
            ),
        ]);
    }

    public function editRules(Request $request): View
    {
        $addon = $this->findAddon((int) $request->route('addon'));

        return view('dashboard.addons.rules-form', [
            'addon' => $addon,
            'rules' => $this->addOns->rulesFor($addon['id']),
            'cabins' => $this->addOns->formOptions()['cabins'],
        ]);
    }

    public function updateRules(Request $request): RedirectResponse
    {
        $addonId = (int) $request->route('addon');
        $validated = $request->validate([
            'cabins' => ['required', 'array', 'min:1'],
            'cabins.*' => ['required', 'integer', $this->addOns->masterDataCategoryRule('seat-class')],
            'promo_fares' => ['sometimes', 'boolean'],
        ]);
        $this->addOns->updateRules($addonId, $validated);

        return redirect()->route('role.addons.rules')
            ->with('status', 'Add-on rules updated.');
    }

    public function history(Request $request): View
    {
        return view('dashboard.addons.history', [
            'history' => $this->addOns->history(),
        ]);
    }

    public function status(Request $request): View
    {
        return view('dashboard.addons.status', [
            'addons' => $this->addOns->managementAddons()->all(),
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate(['statuses' => ['required', 'array'], 'statuses.*' => ['required', 'string', 'max:100']]);
        $this->addOns->updateStatuses($validated['statuses']);

        return redirect()->route('role.addons.status')
            ->with('status', 'Add-on statuses saved.');
    }

    private function addonMap(): array
    {
        return $this->addOns->managementAddons()->keyBy('id')->all();
    }

    private function findAddon(int $id): array
    {
        return $this->addOns->formatAddon($this->addOns->findById($id));
    }
}
