<?php

namespace App\Http\Controllers\Web;

use App\Services\SeatManagement;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;
use Illuminate\Http\RedirectResponse;

class SeatManagementController
{
    public function __construct(private SeatManagement $seats) {}

    public function dashboard(): View
    {
        return view('dashboard.seats.dashboard', $this->seats->dashboardData());
    }

    public function index(Request $request): View
    {
        return view('dashboard.seats.index', $this->seats->indexData($request->query()));
    }

    public function create(): View
    {
        return view('dashboard.seats.form', $this->seats->layoutFormData());
    }

    public function store(Request $request): RedirectResponse
    {
        $layout = $this->seats->createLayout($request->validate($this->seats->layoutRules()));
        $inventoryReport = $layout->getAttribute('inventory_generation_report');

        return redirect()->route('role.seats.map', ['layout' => $layout->id])
            ->with('status', 'Seat layout created. Design its seat map to continue.')
            ->with('inventory_generation', $inventoryReport);
    }

    public function show(): View
    {
        return view('dashboard.seats.show', ['layout' => $this->seats->layoutData($this->layoutId())]);
    }

    public function edit(): View
    {
        return view('dashboard.seats.form', $this->seats->layoutFormData($this->layoutId()));
    }

    public function update(Request $request): RedirectResponse
    {
        $layout = $this->layoutId();
        $updatedLayout = $this->seats->updateLayout($layout, $request->validate($this->seats->layoutRules($layout)));

        return redirect()->route('role.seats.map', ['layout' => $layout])
            ->with('status', 'Seat layout updated.')
            ->with('inventory_generation', $updatedLayout->getAttribute('inventory_generation_report'));
    }

    public function map(Request $request): View
    {
        $filters = $request->validate([
            'flight_id' => ['nullable', 'integer', 'min:1'],
        ]);

        return view('dashboard.seats.map', $this->seats->mapData(
            $this->layoutId(),
            isset($filters['flight_id']) ? (int) $filters['flight_id'] : null
        ));
    }

    public function seatDetails(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'flight_id' => ['required', 'integer', 'min:1'],
        ]);

        return response()->json($this->seats->seatDetail(
            $this->layoutId(),
            (int) $filters['flight_id'],
            (string) request()->route('seat')
        ));
    }

    public function saveMap(Request $request): RedirectResponse
    {
        $layout = $this->layoutId();
        $filters = $request->validate([
            'flight_id' => ['required_if:reset_unavailable,1', 'nullable', 'integer', 'min:1', 'exists:flights,id'],
            'reset_unavailable' => ['nullable', 'boolean'],
        ]);

        if ($request->boolean('reset_unavailable')) {
            $flightId = (int) $filters['flight_id'];
            $this->seats->resetUnavailableSeats($layout, $flightId);

            return redirect()->route('role.seats.map', [
                'layout' => $layout,
                'flight_id' => $flightId,
            ])->with('status', 'Unavailable seats reset successfully.');
        }

        $inventoryReport = $this->seats->saveMap(
            $layout,
            $request->input('seat_map', []),
            isset($filters['flight_id']) ? (int) $filters['flight_id'] : null
        );

        $routeParameters = ['layout' => $layout];
        if (isset($filters['flight_id'])) {
            $routeParameters['flight_id'] = (int) $filters['flight_id'];
        }

        return redirect()->route('role.seats.map', $routeParameters)
            ->with('status', 'Seat map saved successfully.')
            ->with('inventory_generation', $inventoryReport);
    }

    public function confirmDelete(): View
    {
        return view('dashboard.seats.delete', ['layout' => $this->seats->layoutData($this->layoutId())]);
    }

    public function destroy(): RedirectResponse
    {
        if (! $this->seats->deleteLayout($this->layoutId())) {
            return redirect()->route('role.seats.index')
                ->with('error', 'This seat layout cannot be deleted because it has seats assigned to paid bookings.');
        }

        return redirect()->route('role.seats.index')->with('status', 'Seat layout deleted.');
    }

    public function rules(): View
    {
        return view('dashboard.seats.rules', ['rules' => $this->seats->rules()]);
    }

    public function createRule(): View
    {
        return view('dashboard.seats.rule-form', $this->seats->ruleFormData());
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $this->seats->createRule($request->validate($this->seats->ruleRules()));

        return redirect()->route('role.seats.rules')->with('status', 'Seat rule created.');
    }

    public function editRule(): View
    {
        return view('dashboard.seats.rule-form', $this->seats->ruleFormData($this->ruleId()));
    }

    public function updateRule(Request $request): RedirectResponse
    {
        $this->seats->updateRule($this->ruleId(), $request->validate($this->seats->ruleRules()));

        return redirect()->route('role.seats.rules')->with('status', 'Seat rule updated.');
    }

    public function destroyRule(): RedirectResponse
    {
        $this->seats->deleteRule($this->ruleId());

        return redirect()->route('role.seats.rules')->with('status', 'Seat rule deleted.');
    }

    public function history(): View
    {
        return view('dashboard.seats.history', ['history' => $this->seats->history()]);
    }

    public function status(): View
    {
        return view('dashboard.seats.status', ['layouts' => $this->seats->statusRows()]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $this->seats->updateStatuses($request->validate([
            'statuses' => ['required', 'array'],
            'statuses.*' => ['required', 'in:Active,Inactive'],
        ])['statuses']);

        return redirect()->route('role.seats.status')->with('status', 'Seat layout statuses saved.');
    }

    private function layoutId(): int
    {
        return (int) request()->route('layout');
    }

    private function ruleId(): int
    {
        return (int) request()->route('rule');
    }
}
