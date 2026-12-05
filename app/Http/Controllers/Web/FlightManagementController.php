<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FlightManagementController
{
    private const SESSION_KEY = 'admin_demo_flights';

    private const AIRLINES = [
        'Singapore Airlines',
        'Emirates',
        'Qatar Airways',
        'ANA',
        'British Airways',
        'SriLankan Airlines',
    ];

    public function index(Request $request): View
    {
        $flights = collect($this->flights($request));
        $search = trim((string) $request->query('flight_no', $request->query('search', '')));
        $airline = (string) $request->query('airline', '');
        $status = (string) $request->query('status', '');
        $from = trim((string) $request->query('from', ''));
        $to = trim((string) $request->query('to', ''));
        $departureDate = (string) $request->query('departure_date', '');

        if ($search !== '') {
            $flights = $flights->filter(fn (array $flight): bool => Str::contains(
                Str::lower(implode(' ', [$flight['flight_no'], $flight['airline']])),
                Str::lower($search)
            ));
        }

        if ($airline !== '') {
            $flights = $flights->where('airline', $airline);
        }

        if ($status !== '') {
            $flights = $flights->where('status', $status);
        }

        if ($from !== '') {
            $flights = $flights->filter(fn (array $flight): bool => Str::contains(
                Str::lower($flight['from']),
                Str::lower($from)
            ));
        }

        if ($to !== '') {
            $flights = $flights->filter(fn (array $flight): bool => Str::contains(
                Str::lower($flight['to']),
                Str::lower($to)
            ));
        }

        if ($departureDate !== '') {
            $flights = $flights->filter(
                fn (array $flight): bool => substr($flight['departure'], 0, 10) === $departureDate
            );
        }

        return view('dashboard.flights.index', [
            'flights' => $flights->values(),
            'airlines' => self::AIRLINES,
            'filters' => compact('search', 'airline', 'status', 'from', 'to', 'departureDate'),
        ]);
    }

    public function search(Request $request): View
    {
        return view('dashboard.flights.search', [
            'airlines' => self::AIRLINES,
            'filters' => $request->only(['flight_no', 'airline', 'from', 'to', 'departure_date', 'status']),
        ]);
    }

    public function create(): View
    {
        return view('dashboard.flights.form', [
            'flight' => null,
            'airlines' => self::AIRLINES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->flightRules());
        $flightId = $this->flightId($validated['flight_no']);
        $flights = $this->flights($request);

        if (isset($flights[$flightId])) {
            return back()->withErrors(['flight_no' => 'This flight number already exists.'])->withInput();
        }

        $flights[$flightId] = $this->normalizeFlight($validated);
        $request->session()->put(self::SESSION_KEY, $flights);

        return redirect()->route('role.flights.show', ['flight' => $flightId])
            ->with('status', 'Flight added successfully.');
    }

    public function show(Request $request): View
    {
        return view('dashboard.flights.show', [
            'flight' => $this->findFlight($request, (string) $request->route('flight')),
        ]);
    }

    public function edit(Request $request): View
    {
        return view('dashboard.flights.form', [
            'flight' => $this->findFlight($request, (string) $request->route('flight')),
            'airlines' => self::AIRLINES,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $flight = (string) $request->route('flight');
        $existing = $this->findFlight($request, $flight);
        $validated = $request->validate($this->flightRules());
        $flights = $this->flights($request);
        $flights[$flight] = $this->normalizeFlight($validated, $existing);
        $request->session()->put(self::SESSION_KEY, $flights);

        return redirect()->route('role.flights.show', ['flight' => $flight])
            ->with('status', 'Flight information updated.');
    }

    public function status(Request $request): View
    {
        return view('dashboard.flights.status', [
            'flight' => $this->findFlight($request, (string) $request->route('flight')),
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $flight = (string) $request->route('flight');
        $record = $this->findFlight($request, $flight);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['Active', 'Inactive', 'Suspended'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $flights = $this->flights($request);
        $flights[$flight]['status'] = $validated['status'];
        $flights[$flight]['status_reason'] = $validated['reason'] ?? null;
        $request->session()->put(self::SESSION_KEY, $flights);

        return redirect()->route('role.flights.show', ['flight' => $record['id']])
            ->with('status', 'Flight status updated.');
    }

    public function bookings(Request $request): View
    {
        $flight = (string) $request->route('flight');
        $bookings = collect([
            ['id' => 'BK001234', 'passenger' => 'Aung Hein Wai', 'seat' => '12A', 'date' => '2026-11-17', 'status' => 'Confirmed'],
            ['id' => 'BK001235', 'passenger' => 'May Thazin', 'seat' => '14C', 'date' => '2026-11-17', 'status' => 'Confirmed'],
            ['id' => 'BK001236', 'passenger' => 'Ko Zaw Min', 'seat' => '16D', 'date' => '2026-11-16', 'status' => 'Confirmed'],
        ]);
        $from = (string) $request->query('from', '');
        $to = (string) $request->query('to', '');

        if ($from !== '') {
            $bookings = $bookings->where('date', '>=', $from);
        }

        if ($to !== '') {
            $bookings = $bookings->where('date', '<=', $to);
        }

        return view('dashboard.flights.bookings', [
            'flight' => $this->findFlight($request, $flight),
            'bookings' => $bookings->values(),
        ]);
    }

    private function flightRules(): array
    {
        return [
            'flight_no' => ['required', 'string', 'max:12', 'regex:/^[A-Za-z0-9 -]+$/'],
            'airline' => ['required', Rule::in(self::AIRLINES)],
            'from' => ['required', 'string', 'max:80'],
            'to' => ['required', 'string', 'max:80', 'different:from'],
            'departure' => ['required', 'date'],
            'arrival' => ['required', 'date', 'after:departure'],
            'status' => ['required', Rule::in(['Active', 'Inactive', 'Suspended'])],
            'aircraft' => ['required', 'string', 'max:80'],
            'economy' => ['required', 'integer', 'min:0'],
            'business' => ['required', 'integer', 'min:0'],
            'first_class' => ['required', 'integer', 'min:0'],
        ];
    }

    private function normalizeFlight(array $validated, ?array $existing = null): array
    {
        $id = $existing['id'] ?? $this->flightId($validated['flight_no']);

        return [
            'id' => $id,
            'flight_no' => strtoupper(trim($validated['flight_no'])),
            'airline' => $validated['airline'],
            'from' => trim($validated['from']),
            'to' => trim($validated['to']),
            'departure' => $validated['departure'],
            'arrival' => $validated['arrival'],
            'status' => $validated['status'],
            'aircraft' => trim($validated['aircraft']),
            'economy' => (int) $validated['economy'],
            'business' => (int) $validated['business'],
            'first_class' => (int) $validated['first_class'],
            'bookings' => $existing['bookings'] ?? 0,
        ];
    }

    private function findFlight(Request $request, string $id): array
    {
        $flights = $this->flights($request);
        $flight = $flights[$id] ?? null;
        abort_if($flight === null, 404);

        return $flight;
    }

    private function flightId(string $flightNumber): string
    {
        return strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $flightNumber));
    }

    private function flights(Request $request): array
    {
        return $request->session()->get(self::SESSION_KEY, [
            'SQ978' => ['id' => 'SQ978', 'flight_no' => 'SQ978', 'airline' => 'Singapore Airlines', 'from' => 'Singapore (SIN)', 'to' => 'Bangkok (BKK)', 'departure' => '2026-11-20T10:30', 'arrival' => '2026-11-20T12:45', 'status' => 'Active', 'aircraft' => 'Boeing 787', 'economy' => 240, 'business' => 40, 'first_class' => 20, 'bookings' => 86],
            'EK348' => ['id' => 'EK348', 'flight_no' => 'EK348', 'airline' => 'Emirates', 'from' => 'Dubai (DXB)', 'to' => 'Singapore (SIN)', 'departure' => '2026-11-20T12:45', 'arrival' => '2026-11-20T20:10', 'status' => 'Active', 'aircraft' => 'Airbus A380', 'economy' => 300, 'business' => 42, 'first_class' => 14, 'bookings' => 72],
            'QR721' => ['id' => 'QR721', 'flight_no' => 'QR721', 'airline' => 'Qatar Airways', 'from' => 'Doha (DOH)', 'to' => 'Singapore (SIN)', 'departure' => '2026-11-21T14:20', 'arrival' => '2026-11-21T21:15', 'status' => 'Active', 'aircraft' => 'Boeing 777', 'economy' => 280, 'business' => 36, 'first_class' => 8, 'bookings' => 64],
            'NH203' => ['id' => 'NH203', 'flight_no' => 'NH203', 'airline' => 'ANA', 'from' => 'Tokyo (NRT)', 'to' => 'Singapore (SIN)', 'departure' => '2026-11-21T16:10', 'arrival' => '2026-11-21T22:30', 'status' => 'Active', 'aircraft' => 'Boeing 787', 'economy' => 210, 'business' => 38, 'first_class' => 10, 'bookings' => 58],
            'BA215' => ['id' => 'BA215', 'flight_no' => 'BA215', 'airline' => 'British Airways', 'from' => 'London (LHR)', 'to' => 'Singapore (SIN)', 'departure' => '2026-11-22T18:00', 'arrival' => '2026-11-23T14:20', 'status' => 'Active', 'aircraft' => 'Airbus A350', 'economy' => 260, 'business' => 42, 'first_class' => 12, 'bookings' => 91],
            'UL403' => ['id' => 'UL403', 'flight_no' => 'UL403', 'airline' => 'SriLankan Airlines', 'from' => 'Colombo (CMB)', 'to' => 'Singapore (SIN)', 'departure' => '2026-11-22T20:15', 'arrival' => '2026-11-23T04:05', 'status' => 'Active', 'aircraft' => 'Airbus A330', 'economy' => 240, 'business' => 28, 'first_class' => 0, 'bookings' => 43],
        ]);
    }
}