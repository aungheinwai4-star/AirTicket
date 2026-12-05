<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class AirlineManagementController
{
    private const SESSION_KEY = 'admin_demo_airlines';
    private const STATUSES = ['Active', 'Inactive'];

    public function index(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
        ])->validate();
        $airlines = collect($this->airlines($request));
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query = mb_strtolower($search, 'UTF-8');
            $airlines = $airlines->filter(fn (array $airline): bool => str_contains(
                mb_strtolower($airline['name'].' '.$airline['iata_code'].' '.$airline['country'], 'UTF-8'),
                $query
            ));
        }

        return view('dashboard.airlines.index', [
            'airlines' => $airlines->values(),
            'filters' => $filters,
        ]);
    }

    public function search(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'name' => ['nullable', 'string', 'max:100'],
            'iata_code' => ['nullable', 'string', 'max:3'],
            'country' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ])->validate();

        $airlines = collect($this->airlines($request));
        foreach (['name', 'iata_code', 'country'] as $field) {
            $value = trim((string) ($filters[$field] ?? ''));
            if ($value !== '') {
                $airlines = $airlines->filter(fn (array $airline): bool => str_contains(
                    mb_strtolower($airline[$field], 'UTF-8'),
                    mb_strtolower($value, 'UTF-8')
                ));
            }
        }
        if (($filters['status'] ?? '') !== '') {
            $airlines = $airlines->where('status', $filters['status']);
        }

        return view('dashboard.airlines.search', [
            'airlines' => $airlines->values(),
            'filters' => $filters,
            'countries' => collect($this->airlines($request))->pluck('country')->unique()->sort()->values(),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.airlines.form', ['airline' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->airlineRules());
        $airlines = $this->airlines($request);
        if ($this->iataCodeExists($airlines, $validated['iata_code'])) {
            return back()->withErrors(['iata_code' => 'This IATA code is already registered.'])->withInput();
        }

        $id = strtoupper($validated['iata_code']);
        $airline = $this->normalizeAirline($validated, ['id' => $id]);
        $airline['logo'] = $this->storeLogo($request);
        $airlines[$id] = $airline;
        $request->session()->put(self::SESSION_KEY, $airlines);

        return redirect()->route('role.airlines.show', ['airline' => $id])
            ->with('status', 'Airline added successfully.');
    }

    public function show(Request $request): View
    {
        return view('dashboard.airlines.show', [
            'airline' => $this->findAirline($request, (string) $request->route('airline')),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.airlines.form', [
            'airline' => $this->findAirline($request, (string) $request->route('airline')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $id = (string) $request->route('airline');
        $existing = $this->findAirline($request, $id);
        $validated = $request->validate($this->airlineRules());
        $airlines = $this->airlines($request);
        if ($this->iataCodeExists($airlines, $validated['iata_code'], $id)) {
            return back()->withErrors(['iata_code' => 'This IATA code is already registered.'])->withInput();
        }

        $updated = $this->normalizeAirline($validated, $existing);
        $updated['logo'] = $existing['logo'] ?? null;
        if ($request->hasFile('logo')) {
            $updated['logo'] = $this->storeLogo($request);
            if (!empty($existing['logo'])) {
                Storage::disk('public')->delete($existing['logo']);
            }
        }
        $newId = strtoupper($validated['iata_code']);
        $updated['id'] = $newId;
        unset($airlines[$id]);
        $airlines[$newId] = $updated;
        $request->session()->put(self::SESSION_KEY, $airlines);

        return redirect()->route('role.airlines.show', ['airline' => $newId])
            ->with('status', 'Airline information updated.');
    }

    public function status(Request $request): View
    {
        return view('dashboard.airlines.status', [
            'airlines' => $this->airlines($request),
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $id = (string) $request->route('airline');
        $this->findAirline($request, $id);
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
        $airlines = $this->airlines($request);
        $airlines[$id]['status'] = $validated['status'];
        $request->session()->put(self::SESSION_KEY, $airlines);

        return redirect()->route('role.airlines.status')
            ->with('status', 'Airline status updated.');
    }

    public function confirmDelete(Request $request): View
    {
        return view('dashboard.airlines.delete', [
            'airline' => $this->findAirline($request, (string) $request->route('airline')),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $id = (string) $request->route('airline');
        $airline = $this->findAirline($request, $id);
        $airlines = $this->airlines($request);
        unset($airlines[$id]);
        $request->session()->put(self::SESSION_KEY, $airlines);
        if (!empty($airline['logo'])) {
            Storage::disk('public')->delete($airline['logo']);
        }

        return redirect()->route('role.airlines.index')
            ->with('status', 'Airline deleted successfully.');
    }

    private function airlineRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'iata_code' => ['required', 'string', 'regex:/^[A-Za-z]{2,3}$/'],
            'website' => ['nullable', 'url', 'max:255'],
            'country' => ['required', 'string', 'max:100'],
            'contact' => ['nullable', 'string', 'max:50'],
            'description' => ['nullable', 'string', 'max:500'],
            'founded_year' => ['nullable', 'integer', 'between:1900,'.now()->year],
            'headquarters' => ['nullable', 'string', 'max:120'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    private function normalizeAirline(array $validated, array $existing): array
    {
        return array_merge($existing, [
            'name' => trim($validated['name']),
            'iata_code' => strtoupper(trim($validated['iata_code'])),
            'website' => trim((string) ($validated['website'] ?? '')),
            'country' => trim($validated['country']),
            'contact' => trim((string) ($validated['contact'] ?? '')),
            'description' => trim((string) ($validated['description'] ?? '')),
            'founded_year' => $validated['founded_year'] ?? null,
            'headquarters' => trim((string) ($validated['headquarters'] ?? '')),
            'status' => $validated['status'],
        ]);
    }

    private function storeLogo(Request $request): ?string
    {
        if (!$request->hasFile('logo')) {
            return null;
        }

        $path = $request->file('logo')->store('airlines', 'public');
        if ($path === false) {
            throw new RuntimeException('Unable to store the airline logo.');
        }

        return $path;
    }

    private function iataCodeExists(array $airlines, string $code, ?string $exceptId = null): bool
    {
        $code = strtoupper($code);

        foreach ($airlines as $id => $airline) {
            if ($id !== $exceptId && strtoupper($airline['iata_code']) === $code) {
                return true;
            }
        }

        return false;
    }

    private function findAirline(Request $request, string $id): array
    {
        $airline = $this->airlines($request)[$id] ?? null;
        abort_if($airline === null, 404);

        return $airline;
    }

    private function airlines(Request $request): array
    {
        return $request->session()->get(self::SESSION_KEY, [
            'MAI' => [
                'id' => 'MAI', 'name' => 'Myanmar Airways International', 'iata_code' => 'MAI',
                'website' => 'https://www.maiair.com', 'country' => 'Myanmar', 'contact' => '+95 1 230 1234',
                'description' => 'National airline of Myanmar.', 'founded_year' => 1993,
                'headquarters' => 'Yangon, Myanmar', 'status' => 'Active', 'logo' => null,
            ],
            'AK' => [
                'id' => 'AK', 'name' => 'AirAsia', 'iata_code' => 'AK',
                'website' => 'https://www.airasia.com', 'country' => 'Malaysia', 'contact' => '+60 3 8660 4333',
                'description' => 'Low-cost airline serving destinations across Asia.', 'founded_year' => 1993,
                'headquarters' => 'Sepang, Malaysia', 'status' => 'Active', 'logo' => null,
            ],
            'SQ' => [
                'id' => 'SQ', 'name' => 'Singapore Airlines', 'iata_code' => 'SQ',
                'website' => 'https://www.singaporeair.com', 'country' => 'Singapore', 'contact' => '+65 6223 8888',
                'description' => 'Flag carrier of Singapore.', 'founded_year' => 1947,
                'headquarters' => 'Singapore', 'status' => 'Active', 'logo' => null,
            ],
            'TG' => [
                'id' => 'TG', 'name' => 'Thai Airways', 'iata_code' => 'TG',
                'website' => 'https://www.thaiairways.com', 'country' => 'Thailand', 'contact' => '+66 2 356 1111',
                'description' => 'Flag carrier of Thailand.', 'founded_year' => 1960,
                'headquarters' => 'Bangkok, Thailand', 'status' => 'Inactive', 'logo' => null,
            ],
            'QR' => [
                'id' => 'QR', 'name' => 'Qatar Airways', 'iata_code' => 'QR',
                'website' => 'https://www.qatarairways.com', 'country' => 'Qatar', 'contact' => '+974 4022 6000',
                'description' => 'Flag carrier of Qatar.', 'founded_year' => 1993,
                'headquarters' => 'Doha, Qatar', 'status' => 'Active', 'logo' => null,
            ],
        ]);
    }
}
