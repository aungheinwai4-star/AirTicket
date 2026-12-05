<?php

namespace App\Http\Controllers\Web;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PassengerManagementController
{
    private const SESSION_KEY = 'admin_demo_passengers';
    private const STATUSES = ['Active', 'Suspended'];

    public function index(Request $request): View
    {
        return $this->passengerList($request, false);
    }

    public function search(Request $request): View
    {
        return $this->passengerList($request, true);
    }

    public function show(Request $request): View
    {
        $passenger = $this->findPassenger($request, (string) $request->route('passenger'));

        return view('dashboard.passengers.show', [
            'passenger' => $passenger,
            'activities' => $passenger['activity'],
        ]);
    }

    public function create(): View
    {
        return view('dashboard.passengers.form', ['passenger' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate($this->passengerRules());
        $passengers = $this->passengers($request);
        do {
            $id = 'PAX-'.Str::upper(Str::random(6));
        } while (isset($passengers[$id]));

        $passengers[$id] = $this->normalizePassenger($validated, [
            'id' => $id,
            'registered' => now()->toDateString(),
            'totalBookings' => 0,
            'bookings' => [],
            'activity' => [[
                'event' => 'Passenger profile created',
                'date' => now()->toAtomString(),
            ]],
        ]);
        $request->session()->put(self::SESSION_KEY, $passengers);

        return redirect()->route('role.passengers.show', ['passenger' => $id])
            ->with('status', 'Passenger added successfully.');
    }

    public function edit(Request $request): View
    {
        return view('dashboard.passengers.form', [
            'passenger' => $this->findPassenger($request, (string) $request->route('passenger')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $id = (string) $request->route('passenger');
        $existing = $this->findPassenger($request, $id);
        $validated = $request->validate($this->passengerRules());
        $passengers = $this->passengers($request);
        $updated = $this->normalizePassenger($validated, $existing);
        $updated['activity'][] = [
            'event' => 'Passenger information updated',
            'date' => now()->toAtomString(),
        ];
        $passengers[$id] = $updated;
        $request->session()->put(self::SESSION_KEY, $passengers);

        return redirect()->route('role.passengers.show', ['passenger' => $id])
            ->with('status', 'Passenger information updated.');
    }

    public function history(Request $request): View
    {
        return view('dashboard.passengers.history', [
            'passenger' => $this->findPassenger($request, (string) $request->route('passenger')),
        ]);
    }

    public function status(Request $request): View
    {
        return view('dashboard.passengers.status', [
            'passenger' => $this->findPassenger($request, (string) $request->route('passenger')),
        ]);
    }

    public function updateStatus(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(self::STATUSES)],
        ]);
        $id = (string) $request->route('passenger');
        $passenger = $this->findPassenger($request, $id);
        $passenger['status'] = $validated['status'];
        $passenger['activity'][] = [
            'event' => 'Customer account status updated to '.$validated['status'],
            'date' => now()->toAtomString(),
        ];
        $passengers = $this->passengers($request);
        $passengers[$id] = $passenger;
        $request->session()->put(self::SESSION_KEY, $passengers);

        return redirect()->route('role.passengers.status', ['passenger' => $id])
            ->with('status', 'Customer account status updated.');
    }

    private function passengerList(Request $request, bool $advanced): View
    {
        $filters = Validator::make($request->query(), [
            'search' => ['nullable', 'string', 'max:100'],
            'name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'string', 'max:150'],
            'nationality' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'registered' => ['nullable', 'date'],
            'sort' => ['nullable', Rule::in(['name', 'newest', 'oldest'])],
        ])->validate();

        $passengers = collect($this->passengers($request));
        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $passengers = $passengers->filter(fn (array $passenger): bool => str_contains(
                mb_strtolower($passenger['name'].' '.$passenger['email'], 'UTF-8'),
                mb_strtolower($search, 'UTF-8')
            ));
        }

        foreach (['name' => 'name', 'email' => 'email', 'nationality' => 'nationality'] as $filter => $field) {
            $value = trim((string) ($filters[$filter] ?? ''));
            if ($value !== '') {
                $passengers = $passengers->filter(fn (array $passenger): bool => str_contains(
                    mb_strtolower($passenger[$field], 'UTF-8'),
                    mb_strtolower($value, 'UTF-8')
                ));
            }
        }
        if (($filters['status'] ?? '') !== '') {
            $passengers = $passengers->where('status', $filters['status']);
        }
        if (($filters['registered'] ?? '') !== '') {
            $passengers = $passengers->where('registered', $filters['registered']);
        }

        $sort = $filters['sort'] ?? 'name';
        $passengers = match ($sort) {
            'newest' => $passengers->sortByDesc('registered'),
            'oldest' => $passengers->sortBy('registered'),
            default => $passengers->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE),
        };

        return view('dashboard.passengers.index', [
            'passengers' => $passengers->values(),
            'filters' => $filters,
            'advanced' => $advanced,
            'nationalities' => collect($this->passengers($request))
                ->pluck('nationality')
                ->unique()
                ->sort()
                ->values(),
        ]);
    }

    private function findPassenger(Request $request, string $id): array
    {
        $passenger = $this->passengers($request)[$id] ?? null;
        abort_if($passenger === null, 404);

        return $passenger;
    }

    private function passengerRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'nationality' => ['required', 'string', 'max:80'],
            'status' => ['required', Rule::in(self::STATUSES)],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    private function normalizePassenger(array $validated, array $existing): array
    {
        return array_merge($existing, [
            'name' => trim($validated['name']),
            'email' => trim($validated['email']),
            'phone' => trim($validated['phone']),
            'nationality' => trim($validated['nationality']),
            'status' => $validated['status'],
            'date_of_birth' => $validated['date_of_birth'],
            'address' => trim((string) ($validated['address'] ?? '')),
        ]);
    }

    private function passengers(Request $request): array
    {
        return $request->session()->get(self::SESSION_KEY, [
            'PAX1001' => [
                'id' => 'PAX1001', 'name' => 'Aung Hein Wai', 'email' => 'aungheinwai@gmail.com',
                'phone' => '+959 123 456 789', 'nationality' => 'Myanmar', 'status' => 'Active',
                'date_of_birth' => '2000-01-01', 'address' => 'No. 123, Yangon, Myanmar',
                'registered' => '2026-10-10', 'totalBookings' => 12,
                'bookings' => [
                    ['reference' => 'BK001234', 'flight' => 'SQ978', 'route' => 'SIN → BKK', 'date' => '2026-11-17', 'status' => 'Confirmed'],
                    ['reference' => 'BK001233', 'flight' => 'EK348', 'route' => 'SIN → DXB', 'date' => '2026-11-10', 'status' => 'Confirmed'],
                    ['reference' => 'BK001232', 'flight' => 'QR721', 'route' => 'SIN → DOH', 'date' => '2026-11-05', 'status' => 'Cancelled'],
                    ['reference' => 'BK001231', 'flight' => 'NH203', 'route' => 'SIN → NRT', 'date' => '2026-10-28', 'status' => 'Confirmed'],
                    ['reference' => 'BK001230', 'flight' => 'BA215', 'route' => 'SIN → LHR', 'date' => '2026-10-20', 'status' => 'Confirmed'],
                ],
                'activity' => [
                    ['event' => 'Booking confirmed · BK001234', 'date' => '2026-11-17T10:30:00+00:00'],
                    ['event' => 'Passenger information updated', 'date' => '2026-10-25T09:00:00+00:00'],
                    ['event' => 'Passenger account created', 'date' => '2026-10-10T08:00:00+00:00'],
                ],
            ],
            'PAX1002' => [
                'id' => 'PAX1002', 'name' => 'May Thazin', 'email' => 'maythazin@gmail.com',
                'phone' => '+959 987 654 321', 'nationality' => 'Myanmar', 'status' => 'Active',
                'date_of_birth' => '1998-06-15', 'address' => 'No. 22, Mandalay, Myanmar',
                'registered' => '2026-10-12', 'totalBookings' => 8,
                'bookings' => [
                    ['reference' => 'BK001229', 'flight' => 'EK348', 'route' => 'SIN → DXB', 'date' => '2026-11-10', 'status' => 'Confirmed'],
                    ['reference' => 'BK001225', 'flight' => 'SQ978', 'route' => 'SIN → BKK', 'date' => '2026-10-12', 'status' => 'Confirmed'],
                ],
                'activity' => [['event' => 'Passenger account created', 'date' => '2026-10-12T08:00:00+00:00']],
            ],
            'PAX1003' => [
                'id' => 'PAX1003', 'name' => 'Ko Zaw Min', 'email' => 'kozawmin@gmail.com',
                'phone' => '+959 765 432 109', 'nationality' => 'Myanmar', 'status' => 'Active',
                'date_of_birth' => '1995-03-22', 'address' => 'No. 8, Naypyidaw, Myanmar',
                'registered' => '2026-10-14', 'totalBookings' => 5,
                'bookings' => [['reference' => 'BK001224', 'flight' => 'QR721', 'route' => 'SIN → DOH', 'date' => '2026-11-05', 'status' => 'Confirmed']],
                'activity' => [['event' => 'Passenger account created', 'date' => '2026-10-14T08:00:00+00:00']],
            ],
            'PAX1004' => [
                'id' => 'PAX1004', 'name' => 'Thandar Htwe', 'email' => 'thandarhtwe@gmail.com',
                'phone' => '+959 678 901 234', 'nationality' => 'Myanmar', 'status' => 'Active',
                'date_of_birth' => '2001-08-03', 'address' => 'No. 14, Yangon, Myanmar',
                'registered' => '2026-10-15', 'totalBookings' => 3,
                'bookings' => [['reference' => 'BK001221', 'flight' => 'NH203', 'route' => 'SIN → NRT', 'date' => '2026-10-28', 'status' => 'Confirmed']],
                'activity' => [['event' => 'Passenger account created', 'date' => '2026-10-15T08:00:00+00:00']],
            ],
            'PAX1005' => [
                'id' => 'PAX1005', 'name' => 'Min Khant', 'email' => 'minkhant@gmail.com',
                'phone' => '+959 345 678 901', 'nationality' => 'Myanmar', 'status' => 'Suspended',
                'date_of_birth' => '1992-11-19', 'address' => 'No. 18, Yangon, Myanmar',
                'registered' => '2026-10-18', 'totalBookings' => 2,
                'bookings' => [['reference' => 'BK001220', 'flight' => 'BA215', 'route' => 'SIN → LHR', 'date' => '2026-10-20', 'status' => 'Confirmed']],
                'activity' => [['event' => 'Passenger account suspended', 'date' => '2026-11-01T08:00:00+00:00']],
            ],
        ]);
    }
}
