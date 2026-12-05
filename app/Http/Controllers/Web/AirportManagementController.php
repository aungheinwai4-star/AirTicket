<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AirportManagementController
{
    private const SESSION_KEY = 'admin_demo_airports';
    private const COUNTRIES = ['Myanmar', 'Thailand', 'Singapore', 'Malaysia', 'U.A.E.', 'Qatar'];
    private const STATUSES = ['Active', 'Inactive'];

    public function index(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
        ])->validate();
        $airports = collect($this->airports($request));
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query = mb_strtolower($search, 'UTF-8');
            $airports = $airports->filter(fn (array $airport): bool => str_contains(
                mb_strtolower(implode(' ', [$airport['name'], $airport['iata_code'], $airport['icao_code'], $airport['country'], $airport['city']]), 'UTF-8'),
                $query
            ));
        }

        $allAirports = collect($this->airports($request));

        return view('dashboard.airports.index', [
            'airports' => $airports->values(),
            'filters' => $filters,
            'summary' => [
                'total' => $allAirports->count(),
                'active' => $allAirports->where('status', 'Active')->count(),
                'inactive' => $allAirports->where('status', 'Inactive')->count(),
                'countries' => $allAirports->pluck('country')->unique()->count(),
            ],
        ]);
    }

    public function search(Request $request): View
    {
        $filters = Validator::make($request->query(), [
            'name' => ['nullable', 'string', 'max:120'],
            'iata_code' => ['nullable', 'string', 'max:3'],
            'icao_code' => ['nullable', 'string', 'max:4'],
            'country' => ['nullable', Rule::in(self::COUNTRIES)],
            'status' => ['nullable', Rule::in(self::STATUSES)],
        ])->validate();
        $airports = collect($this->airports($request));
        foreach (['name', 'iata_code', 'icao_code'] as $field) {
            $value = trim((string) ($filters[$field] ?? ''));
            if ($value !== '') {
                $airports = $airports->filter(fn (array $airport): bool => str_contains(
                    mb_strtolower($airport[$field], 'UTF-8'),
                    mb_strtolower($value, 'UTF-8')
                ));
            }
        }
        foreach (['country', 'status'] as $field) {
            if (($filters[$field] ?? '') !== '') {
                $airports = $airports->where($field, $filters[$field]);
            }
        }

        return view('dashboard.airports.search', [
            'airports' => $airports->values(),
            'filters' => $filters,
            'countries' => self::COUNTRIES,
        ]);
    }

    public function create(): View
    {
        return view('dashboard.airports.form', [
            'airport' => null,
            'countries' => self::COUNTRIES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->airportRules());
        $airports = $this->airports($request);
        $duplicate = $this->duplicateCode($airports, $validated['iata_code'], $validated['icao_code']);
        if ($duplicate !== null) {
            return back()->withErrors([$duplicate => 'This airport code is already in use.'])->withInput();
        }

        $id = strtoupper($validated['iata_code']);
        $airports[$id] = $this->normalizeAirport($validated, ['id' => $id]);
        $request->session()->put(self::SESSION_KEY, $airports);

        return redirect()->route('role.airports.show', ['airport' => $id])
            ->with('status', 'Airport added successfully.');
    }

    public function show(Request $request): View
    {
        return view('dashboard.airports.show', [
            'airport' => $this->findAirport($request, (string) $request->route('airport')),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.airports.form', [
            'airport' => $this->findAirport($request, (string) $request->route('airport')),
            'countries' => self::COUNTRIES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $id = (string) $request->route('airport');
        $existing = $this->findAirport($request, $id);
        $validated = $request->validate($this->airportRules());
        $airports = $this->airports($request);
        $duplicate = $this->duplicateCode($airports, $validated['iata_code'], $validated['icao_code'], $id);
        if ($duplicate !== null) {
            return back()->withErrors([$duplicate => 'This airport code is already in use.'])->withInput();
        }

        $newId = strtoupper($validated['iata_code']);
        $updated = $this->normalizeAirport($validated, $existing);
        $updated['id'] = $newId;
        unset($airports[$id]);
        $airports[$newId] = $updated;
        $request->session()->put(self::SESSION_KEY, $airports);

        return redirect()->route('role.airports.show', ['airport' => $newId])
            ->with('status', 'Airport information updated.');
    }

    public function status(Request $request): View
    {
        return view('dashboard.airports.status', ['airports' => $this->airports($request)]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $id = (string) $request->route('airport');
        $this->findAirport($request, $id);
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
        $airports = $this->airports($request);
        $airports[$id]['status'] = $validated['status'];
        $request->session()->put(self::SESSION_KEY, $airports);

        return redirect()->route('role.airports.status')
            ->with('status', 'Airport status updated.');
    }

    public function confirmDelete(Request $request): View
    {
        return view('dashboard.airports.delete', [
            'airport' => $this->findAirport($request, (string) $request->route('airport')),
        ]);
    }

    public function destroy(Request $request): RedirectResponse
    {
        $id = (string) $request->route('airport');
        $this->findAirport($request, $id);
        $airports = $this->airports($request);
        unset($airports[$id]);
        $request->session()->put(self::SESSION_KEY, $airports);

        return redirect()->route('role.airports.index')
            ->with('status', 'Airport deleted successfully.');
    }

    private function airportRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'city' => ['required', 'string', 'max:100'],
            'iata_code' => ['required', 'string', 'regex:/^[A-Za-z]{3}$/'],
            'icao_code' => ['required', 'string', 'regex:/^[A-Za-z]{4}$/'],
            'country' => ['required', Rule::in(self::COUNTRIES)],
            'address' => ['required', 'string', 'max:255'],
            'status' => ['required', Rule::in(self::STATUSES)],
        ];
    }

    private function normalizeAirport(array $validated, array $existing): array
    {
        return array_merge($existing, [
            'name' => trim($validated['name']),
            'city' => trim($validated['city']),
            'iata_code' => strtoupper(trim($validated['iata_code'])),
            'icao_code' => strtoupper(trim($validated['icao_code'])),
            'country' => $validated['country'],
            'address' => trim($validated['address']),
            'status' => $validated['status'],
        ]);
    }

    private function duplicateCode(array $airports, string $iata, string $icao, ?string $exceptId = null): ?string
    {
        $iata = strtoupper($iata);
        $icao = strtoupper($icao);
        foreach ($airports as $id => $airport) {
            if ($id === $exceptId) {
                continue;
            }
            if (strtoupper($airport['iata_code']) === $iata) {
                return 'iata_code';
            }
            if (strtoupper($airport['icao_code']) === $icao) {
                return 'icao_code';
            }
        }

        return null;
    }

    private function findAirport(Request $request, string $id): array
    {
        $airport = $this->airports($request)[$id] ?? null;
        abort_if($airport === null, 404);

        return $airport;
    }

    private function airports(Request $request): array
    {
        return $request->session()->get(self::SESSION_KEY, [
            'RGN' => [
                'id' => 'RGN', 'name' => 'Yangon International Airport', 'iata_code' => 'RGN', 'icao_code' => 'VYYY',
                'country' => 'Myanmar', 'city' => 'Yangon', 'address' => 'Mingaladon Township, Yangon', 'status' => 'Active',
            ],
            'BKK' => [
                'id' => 'BKK', 'name' => 'Bangkok Suvarnabhumi Airport', 'iata_code' => 'BKK', 'icao_code' => 'VTBS',
                'country' => 'Thailand', 'city' => 'Bangkok', 'address' => '999 Bangna-Trad Road, Samut Prakan', 'status' => 'Active',
            ],
            'SIN' => [
                'id' => 'SIN', 'name' => 'Singapore Changi Airport', 'iata_code' => 'SIN', 'icao_code' => 'WSSS',
                'country' => 'Singapore', 'city' => 'Singapore', 'address' => 'Airport Boulevard, Singapore', 'status' => 'Active',
            ],
            'KUL' => [
                'id' => 'KUL', 'name' => 'Kuala Lumpur International Airport', 'iata_code' => 'KUL', 'icao_code' => 'WMKK',
                'country' => 'Malaysia', 'city' => 'Sepang', 'address' => 'Jalan KLIA, Sepang', 'status' => 'Active',
            ],
            'DXB' => [
                'id' => 'DXB', 'name' => 'Dubai International Airport', 'iata_code' => 'DXB', 'icao_code' => 'OMDB',
                'country' => 'U.A.E.', 'city' => 'Dubai', 'address' => 'Airport Road, Dubai', 'status' => 'Active',
            ],
        ]);
    }
}
