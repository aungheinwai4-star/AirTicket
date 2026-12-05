<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AircraftManagementController
{
    private const SESSION_KEY = 'admin_demo_aircraft';
    private const STATUSES = ['Active', 'Inactive'];
    private const AIRCRAFT_TYPES = ['Narrowbody', 'Widebody', 'Regional Jet', 'Turboprop'];

    public function index(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
        ])->validate();
        $aircraft = collect($this->aircraft($request));
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query = mb_strtolower($search, 'UTF-8');
            $aircraft = $aircraft->filter(fn (array $item): bool => str_contains(
                mb_strtolower(implode(' ', [$item['name'], $item['model'], $item['airline'], $item['registration_number']]), 'UTF-8'),
                $query
            ));
        }

        return view('dashboard.aircraft.index', [
            'aircraft' => $aircraft->values(),
            'filters' => $filters,
        ]);
    }

    public function search(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'name' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', 'string', 'max:120'],
            'aircraft_type' => ['nullable', Rule::in(self::AIRCRAFT_TYPES)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ])->validate();
        $aircraft = collect($this->aircraft($request));
        foreach (['name', 'airline'] as $field) {
            $value = trim((string) ($filters[$field] ?? ''));
            if ($value !== '') {
                $aircraft = $aircraft->filter(fn (array $item): bool => str_contains(
                    mb_strtolower($item[$field], 'UTF-8'),
                    mb_strtolower($value, 'UTF-8')
                ));
            }
        }
        foreach (['aircraft_type', 'status'] as $field) {
            if (($filters[$field] ?? '') !== '') {
                $aircraft = $aircraft->where($field, $filters[$field]);
            }
        }

        return view('dashboard.aircraft.search', [
            'aircraft' => $aircraft->values(),
            'filters' => $filters,
            'airlines' => collect($this->aircraft($request))->pluck('airline')->unique()->sort()->values(),
            'aircraftTypes' => self::AIRCRAFT_TYPES,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.aircraft.form', [
            'aircraft' => null,
            'airlines' => $this->airlineOptions(),
            'aircraftTypes' => self::AIRCRAFT_TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->aircraftRules());
        $aircraft = $this->aircraft($request);
        if ($this->registrationExists($aircraft, $validated['registration_number'])) {
            return back()->withErrors(['registration_number' => 'This registration number is already in use.'])->withInput();
        }

        $id = strtoupper($validated['registration_number']);
        $item = $this->normalizeAircraft($validated, ['id' => $id]);
        $item['image'] = $this->storeImage($request);
        $aircraft[$id] = $item;
        $request->session()->put(self::SESSION_KEY, $aircraft);

        return redirect()->route('role.aircraft.show', ['aircraft' => $id])
            ->with('status', 'Aircraft added successfully.');
    }

    public function show(Request $request): View
    {
        return view('dashboard.aircraft.show', [
            'aircraft' => $this->findAircraft($request, (string) $request->route('aircraft')),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.aircraft.form', [
            'aircraft' => $this->findAircraft($request, (string) $request->route('aircraft')),
            'airlines' => $this->airlineOptions(),
            'aircraftTypes' => self::AIRCRAFT_TYPES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $id = (string) $request->route('aircraft');
        $existing = $this->findAircraft($request, $id);
        $validated = $request->validate($this->aircraftRules());
        $aircraft = $this->aircraft($request);
        if ($this->registrationExists($aircraft, $validated['registration_number'], $id)) {
            return back()->withErrors(['registration_number' => 'This registration number is already in use.'])->withInput();
        }

        $updated = $this->normalizeAircraft($validated, $existing);
        $updated['image'] = $existing['image'] ?? null;
        if ($request->hasFile('image')) {
            $updated['image'] = $this->storeImage($request);
            if (!empty($existing['image'])) {
                Storage::disk('public')->delete($existing['image']);
            }
        }
        $newId = strtoupper($validated['registration_number']);
        $updated['id'] = $newId;
        unset($aircraft[$id]);
        $aircraft[$newId] = $updated;
        $request->session()->put(self::SESSION_KEY, $aircraft);

        return redirect()->route('role.aircraft.show', ['aircraft' => $newId])
            ->with('status', 'Aircraft information updated.');
    }

    public function status(Request $request): View
    {
        return view('dashboard.aircraft.status', ['aircraft' => $this->aircraft($request)]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $id = (string) $request->route('aircraft');
        $this->findAircraft($request, $id);
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
        $aircraft = $this->aircraft($request);
        $aircraft[$id]['status'] = $validated['status'];
        $request->session()->put(self::SESSION_KEY, $aircraft);

        return redirect()->route('role.aircraft.status')
            ->with('status', 'Aircraft status updated.');
    }

    public function confirmDelete(Request $request): View
    {
        return view('dashboard.aircraft.delete', [
            'aircraft' => $this->findAircraft($request, (string) $request->route('aircraft')),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $id = (string) $request->route('aircraft');
        $item = $this->findAircraft($request, $id);
        $aircraft = $this->aircraft($request);
        unset($aircraft[$id]);
        $request->session()->put(self::SESSION_KEY, $aircraft);
        if (!empty($item['image'])) {
            Storage::disk('public')->delete($item['image']);
        }

        return redirect()->route('role.aircraft.index')
            ->with('status', 'Aircraft deleted successfully.');
    }

    private function aircraftRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'model' => ['required', 'string', 'max:80'],
            'airline' => ['required', 'string', 'max:120'],
            'aircraft_type' => ['required', Rule::in(self::AIRCRAFT_TYPES)],
            'registration_number' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9-]+$/'],
            'total_seats' => ['required', 'integer', 'between:1,1000'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'manufacturer' => ['nullable', 'string', 'max:100'],
            'range' => ['nullable', 'string', 'max:50'],
            'cruise_speed' => ['nullable', 'string', 'max:50'],
            'website' => ['nullable', 'url', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    private function normalizeAircraft(array $validated, array $existing): array
    {
        return array_merge($existing, [
            'name' => trim($validated['name']),
            'model' => trim($validated['model']),
            'airline' => trim($validated['airline']),
            'aircraft_type' => $validated['aircraft_type'],
            'registration_number' => strtoupper(trim($validated['registration_number'])),
            'total_seats' => (int) $validated['total_seats'],
            'status' => $validated['status'],
            'manufacturer' => trim((string) ($validated['manufacturer'] ?? '')),
            'range' => trim((string) ($validated['range'] ?? '')),
            'cruise_speed' => trim((string) ($validated['cruise_speed'] ?? '')),
            'website' => trim((string) ($validated['website'] ?? '')),
        ]);
    }

    private function storeImage(Request $request): ?string
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        $path = $request->file('image')->store('aircraft', 'public');
        if ($path === false) {
            throw new RuntimeException('Unable to store the aircraft image.');
        }

        return $path;
    }

    private function registrationExists(array $aircraft, string $registration, ?string $exceptId = null): bool
    {
        $registration = strtoupper($registration);
        foreach ($aircraft as $id => $item) {
            if ($id !== $exceptId && strtoupper($item['registration_number']) === $registration) {
                return true;
            }
        }

        return false;
    }

    private function findAircraft(Request $request, string $id): array
    {
        $item = $this->aircraft($request)[$id] ?? null;
        abort_if($item === null, 404);

        return $item;
    }

    private function airlineOptions(): array
    {
        return [
            'Myanmar Airways International',
            'AirAsia',
            'All Nippon Airways',
            'Singapore Airlines',
            'Qatar Airways',
            'Emirates',
        ];
    }

    private function aircraft(Request $request): array
    {
        return $request->session()->get(self::SESSION_KEY, [
            'XY-1234' => [
                'id' => 'XY-1234', 'name' => 'Boeing 737-800', 'model' => 'B737-800',
                'airline' => 'Myanmar Airways International', 'aircraft_type' => 'Narrowbody',
                'registration_number' => 'XY-1234', 'total_seats' => 180, 'status' => 'Active',
                'manufacturer' => 'Boeing', 'range' => '5,765 km', 'cruise_speed' => '828 km/h',
                'website' => 'https://www.boeing.com', 'image' => null,
            ],
            'HS-5678' => [
                'id' => 'HS-5678', 'name' => 'Airbus A320', 'model' => 'A320',
                'airline' => 'AirAsia', 'aircraft_type' => 'Narrowbody',
                'registration_number' => 'HS-5678', 'total_seats' => 180, 'status' => 'Active',
                'manufacturer' => 'Airbus', 'range' => '6,300 km', 'cruise_speed' => '840 km/h',
                'website' => 'https://www.airbus.com', 'image' => null,
            ],
            'JA-9012' => [
                'id' => 'JA-9012', 'name' => 'Boeing 777-300ER', 'model' => 'B777-300ER',
                'airline' => 'All Nippon Airways', 'aircraft_type' => 'Widebody',
                'registration_number' => 'JA-9012', 'total_seats' => 296, 'status' => 'Active',
                'manufacturer' => 'Boeing', 'range' => '13,649 km', 'cruise_speed' => '905 km/h',
                'website' => 'https://www.boeing.com', 'image' => null,
            ],
            'SQ-3456' => [
                'id' => 'SQ-3456', 'name' => 'Airbus A350-900', 'model' => 'A350-900',
                'airline' => 'Singapore Airlines', 'aircraft_type' => 'Widebody',
                'registration_number' => 'SQ-3456', 'total_seats' => 300, 'status' => 'Inactive',
                'manufacturer' => 'Airbus', 'range' => '15,000 km', 'cruise_speed' => '903 km/h',
                'website' => 'https://www.airbus.com', 'image' => null,
            ],
            'XY-7890' => [
                'id' => 'XY-7890', 'name' => 'Boeing 787-9', 'model' => 'B787-9',
                'airline' => 'Myanmar Airways International', 'aircraft_type' => 'Widebody',
                'registration_number' => 'XY-7890', 'total_seats' => 296, 'status' => 'Active',
                'manufacturer' => 'Boeing', 'range' => '14,010 km', 'cruise_speed' => '903 km/h',
                'website' => 'https://www.boeing.com', 'image' => null,
            ],
        ]);
    }
}
