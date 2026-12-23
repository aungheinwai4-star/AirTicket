<?php

namespace App\Services;

use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\SeatLayout;
use App\Models\SeatLayoutCabin;
use App\Models\SeatLayoutMap;
use App\Models\SeatManagementHistory;
use App\Models\SeatRule;
use App\Models\MasterDataItem;
use App\Repositories\SeatManagementRepository;
use App\Support\SeatClassColors;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SeatManagement
{
    private const DUPLICATE_LAYOUT_MESSAGE = 'A seat layout already exists for this airline, aircraft, and cabin class.';
    private const TYPES = ['Unavailable', 'Exit Row'];
    private const CONDITIONS = ['Window Seats', 'Aisle Seats', 'Exit Row Seats'];
    private const STANDARD_CABINS = [
        'first' => ['first_row' => 1, 'last_row' => 5, 'columns' => ['A', 'B', 'C'], 'aisle_after' => 2],
        'business' => ['first_row' => 1, 'last_row' => 5, 'columns' => ['A', 'B', 'C', 'D'], 'aisle_after' => 2],
        'economy' => ['first_row' => 1, 'last_row' => 30, 'columns' => ['A', 'B', 'C', 'D', 'E', 'F'], 'aisle_after' => 3],
    ];

    public function __construct(private SeatManagementRepository $repository) {}

    public function layoutRules(?int $ignoreId = null): array
    {
        $currentLayout = $ignoreId === null ? null : SeatLayout::query()->find($ignoreId);
        $currentCabins = $currentLayout?->cabins ?? [];
        $allowedCabinIds = $this->cabinOptions($currentCabins)->pluck('id')->all();

        return [
            'aircraft_id' => ['required', 'integer', 'exists:aircraft,id'],
            'layout_name' => ['required', 'string', 'max:120'],
            'total_seats' => [
                'required',
                'integer',
                'between:1,600',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $cabinIds = array_map('intval', (array) request()->input('cabins', []));
                    $expected = $this->standardSeatCount($this->cabinLabels($cabinIds));

                    if ($expected !== null && (int) $value !== $expected) {
                        $fail("This standard cabin layout must have exactly {$expected} seats.");
                    }
                },
            ],
            'cabins' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail) use ($currentLayout): void {
                    $aircraftId = (int) request()->input('aircraft_id');
                    $cabinIds = array_values(array_unique(array_map('intval', (array) $value)));

                    $standardTypes = collect($this->cabinLabels($cabinIds))
                        ->map(fn (string $cabin): ?string => $this->standardCabinType($cabin))
                        ->filter()
                        ->unique()
                        ->values();
                    $currentCabins = $currentLayout === null
                        ? []
                        : array_values(array_unique(array_map('intval', $currentLayout->cabins ?? [])));
                    $submittedCabins = $cabinIds;
                    sort($currentCabins);
                    sort($submittedCabins);
                    $isExistingCombination = $currentLayout !== null
                        && (int) $currentLayout->aircraft_id === $aircraftId
                        && $currentCabins === $submittedCabins;

                    if ($standardTypes->count() > 1 && ! $isExistingCombination) {
                        $fail('Create a separate seat layout for each standard cabin class.');
                    }

                    if ($currentLayout !== null && (int) $currentLayout->aircraft_id === $aircraftId) {
                        $cabinIds = array_values(array_diff($cabinIds, $currentLayout->cabins));
                    }

                    if ($this->hasDuplicateCabinCombination($aircraftId, $cabinIds, $currentLayout?->getKey())) {
                        $fail(self::DUPLICATE_LAYOUT_MESSAGE);
                    }
                },
            ],
            'cabins.*' => ['required', 'integer', Rule::in($allowedCabinIds)],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function ruleRules(): array
    {
        $ruleId = request()->route('rule');
        $currentRule = $ruleId === null ? null : SeatRule::query()->find((int) $ruleId);
        $allowedCabinIds = $this->cabinOptions(
            $currentRule === null ? [] : [(int) $currentRule->seat_class_id]
        )->pluck('id')->all();

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('seat_rules', 'name')->ignore(request()->route('rule'))],
            'seat_class_id' => ['required', 'integer', Rule::in($allowedCabinIds)],
            'action' => ['required', Rule::in(['Allow', 'Restrict'])],
            'description' => ['required', 'string', 'max:500'],
            'conditions' => ['required', 'array', 'min:1'],
            'conditions.*' => ['required', Rule::in(self::CONDITIONS)],
        ];
    }

    public function dashboardData(): array
    {
        $layouts = $this->repository->layouts()->get();
        $popular = $layouts->groupBy(fn ($layout) => $layout->aircraft?->model ?? 'Unknown aircraft')
            ->map(fn ($items, $name) => ['name' => $name, 'layouts' => $items->count(), 'seats' => $items->sum('total_seats')])
            ->sortByDesc('seats')->take(4)->values();

        return [
            'totalAircraft' => $this->repository->aircraftOptions()->count(),
            'totalLayouts' => $layouts->count(),
            'activeLayouts' => $layouts->where('status', 'Active')->count(),
            'inactiveLayouts' => $layouts->where('status', 'Inactive')->count(),
            'popularAircraft' => $popular,
        ];
    }

    public function indexData(array $filters): array
    {
        $filters = Validator::make($filters, [
            'search' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', 'integer', 'exists:airlines,id'],
            'aircraft_type' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['Active', 'Inactive'])],
        ])->validate();
        $query = $this->repository->layouts();
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(fn ($q) => $q->where('layout_name', 'like', "%{$search}%")
                ->orWhereHas('aircraft', fn ($a) => $a->where('model', 'like', "%{$search}%")
                    ->orWhere('aircraft_code', 'like', "%{$search}%")
                    ->orWhereHas('airline', fn ($l) => $l->where('name', 'like', "%{$search}%"))));
        }
        if (!empty($filters['airline'])) $query->whereHas('aircraft', fn ($q) => $q->where('airline_id', $filters['airline']));
        if (!empty($filters['aircraft_type'])) $query->whereHas('aircraft', fn ($q) => $q->where('model', $filters['aircraft_type']));
        if (!empty($filters['status'])) $query->where('status', $filters['status']);

        return [
            'layouts' => $query->orderByDesc('created_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($layout) => $this->serializeLayout($layout)),
            'filters' => $filters,
            'airlines' => $this->repository->aircraftOptions()->pluck('airline')->filter()->unique('id')->values(),
            'aircraftTypes' => $this->repository->aircraftOptions()->pluck('model')->unique()->values(),
            'statuses' => ['Active', 'Inactive'],
        ];
    }

    public function layoutFormData(?int $id = null): array
    {
        $layout = $id === null ? null : $this->layoutData($id);

        return [
            'layout' => $layout,
            'aircraft' => $this->repository->aircraftOptions(),
            'cabins' => $this->cabinOptions($layout['cabin_ids'] ?? []),
            'existingCabinCombinations' => $this->existingCabinCombinations($id),
        ];
    }

    public function createLayout(array $data): SeatLayout
    {
        try {
            return DB::transaction(function () use ($data) {
                $aircraft = Aircraft::query()->with('airline')->findOrFail($data['aircraft_id']);
                $layout = SeatLayout::query()->create($this->normalizeLayout($data));
                $this->createCabinAssignments($layout, $aircraft->airline_id);
                $layout->seatMap()->create(['seat_map' => $this->buildSeatMap($layout->total_seats, $this->cabinLabels($layout->cabins))]);
                $this->record('Added seat layout', $aircraft->model, $layout->layout_name, $layout);
                $layout->setAttribute(
                    'inventory_generation_report',
                    $this->generateInventoryForAircraft((int) $layout->aircraft_id)
                );

                return $layout;
            });
        } catch (QueryException $exception) {
            $this->throwDuplicateLayoutValidation($exception);
        }
    }

    public function updateLayout(int $id, array $data): SeatLayout
    {
        try {
            return DB::transaction(function () use ($id, $data) {
                $layout = SeatLayout::query()->with(['aircraft.airline', 'seatMap'])->findOrFail($id);
                $oldName = $layout->layout_name;
                $oldAircraft = $layout->aircraft?->model;
                $oldAircraftId = (int) $layout->aircraft_id;
                $oldCabins = $layout->cabins;
                $layout->fill($this->normalizeLayout($data));
                $changedMap = $layout->isDirty(['total_seats', 'cabins']);
                $aircraftChanged = $layout->isDirty('aircraft_id');
                $cabinsChanged = $layout->isDirty('cabins');
                if ($aircraftChanged || $cabinsChanged) {
                    $this->assertLayoutClassChangeIsSafe(
                        $oldAircraftId,
                        $oldCabins,
                        $layout->cabins,
                        array_keys((array) ($layout->seatMap?->seat_map ?? [])),
                        $aircraftChanged
                    );
                }
                $layout->save();

                if ($aircraftChanged || $cabinsChanged) {
                    $this->syncCabinAssignments($layout, $oldAircraftId, $oldCabins);
                }

                if ($changedMap) $layout->seatMap()->updateOrCreate([], ['seat_map' => $this->buildSeatMap($layout->total_seats, $this->cabinLabels($layout->cabins))]);
                $layout->load('aircraft');
                $this->record('Updated seat layout', $layout->aircraft?->model ?? $oldAircraft, $oldName.' → '.$layout->layout_name, $layout);
                $layout->setAttribute(
                    'inventory_generation_report',
                    $this->generateInventoryForAircraft((int) $layout->aircraft_id)
                );

                return $layout;
            });
        } catch (QueryException $exception) {
            $this->throwDuplicateLayoutValidation($exception);
        }
    }

    public function layoutData(int $id): array
    {
        return $this->serializeLayout($this->repository->layouts()->findOrFail($id));
    }

    public function mapData(int $id, ?int $flightId = null): array
    {
        $layout = $this->repository->layouts()->findOrFail($id);
        $data = $this->serializeLayout($layout);
        $definition = $this->mapDefinition($layout, $data);
        $map = $definition['map'];
        $classMap = $definition['class_map'];
        $isFirstClass = $this->isFirstClassOnlyLabels($data['cabins']);
        $isBusiness = $this->isBusinessOnlyLabels($data['cabins']);

        if ($definition['is_full_standard']) {
            $data['cabins'] = $definition['cabins'];
            $data['cabin_ids'] = $definition['cabin_ids'];
            $data['total_seats'] = count($map);
        }

        /** @var \Illuminate\Database\Eloquent\Collection<int, Flight> $flights */
        $flights = Flight::query()
            ->where('aircraft_id', $layout->aircraft_id)
            ->where('departure_datetime', '>', now())
            ->whereHas('status', fn ($query) => $query
                ->where('key', 'scheduled')
                ->where('is_active', true)
                ->whereHas('category', fn ($category) => $category
                    ->where('key', 'flight-status')))
            ->with([
                'departureAirport:id,airport_code',
                'arrivalAirport:id,airport_code',
            ])
            ->orderBy('departure_datetime')
            ->get(['id', 'flight_number', 'departure_airport_id', 'arrival_airport_id', 'departure_datetime']);
        /** @var Flight|null $selectedFlight */
        $selectedFlight = $flightId === null
            ? $flights->first()
            : $flights->firstWhere('id', $flightId);

        abort_unless($flightId === null || $selectedFlight !== null, 404);

        if ($selectedFlight !== null) {
            foreach ($map as $seatNumber => $seatType) {
                if ($seatType === 'Unavailable' && isset($classMap[$seatNumber])) {
                    $map[$seatNumber] = $classMap[$seatNumber];
                }
            }
        }
        $data['seat_map'] = $map;

        $flightSeats = [];
        if ($selectedFlight !== null) {
            $classIdsByLabel = $this->seatClassIdsByLabel();
            $singleCabinId = count($layout->cabins ?? []) === 1
                ? (int) $layout->cabins[0]
                : null;
            /** @var \Illuminate\Database\Eloquent\Collection<int, FlightSeat> $flightSeatRows */
            $flightSeatRows = $this->flightSeatQuery($selectedFlight->getKey())->get();

            foreach ($flightSeatRows as $flightSeat) {
                $seatNumber = $flightSeat->aircraftSeat?->seat_number;
                if (! is_string($seatNumber)) {
                    continue;
                }

                $expectedClassId = $this->seatClassIdForLabel(
                    $classMap[$seatNumber] ?? null,
                    $classIdsByLabel
                ) ?? $singleCabinId;

                if (
                    $expectedClassId !== null
                    && (int) $flightSeat->aircraftSeat->seat_class_id !== $expectedClassId
                ) {
                    continue;
                }

                $flightSeats[$seatNumber] = $flightSeat;
            }
        }
        $seatStates = [];
        $now = now();

        foreach ($map as $seatNumber => $seatType) {
            $flightSeat = $flightSeats[$seatNumber] ?? null;

            if ($selectedFlight === null && $seatType === 'Unavailable') {
                $seatStates[$seatNumber] = 'blocked';
                continue;
            }

            if ($selectedFlight === null) {
                $seatStates[$seatNumber] = 'available';
                continue;
            }

            if ($flightSeat === null) {
                $seatStates[$seatNumber] = 'blocked';
                continue;
            }

            $seatStates[$seatNumber] = $this->seatState($flightSeat, $now);
        }

        return [
            'layout' => $data,
            'seatRows' => $this->seatRowsForMap($map),
            'seatSections' => $this->seatSectionsForMap($map, $classMap),
            'seatColumns' => $definition['is_full_standard']
                ? ['A', 'B', 'C', 'D', 'E', 'F']
                : ($isFirstClass
                    ? ['A', 'B', 'C']
                    : ($isBusiness ? ['A', 'B', 'C', 'D'] : ['A', 'B', 'C', 'D', 'E', 'F'])),
            'is_first_class' => $isFirstClass,
            'is_business_class' => $isBusiness,
            'is_standard_aircraft_layout' => $definition['is_standard'],
            'seatClassMap' => $classMap,
            'seatTypes' => array_values(array_unique(array_merge($data['cabins'], self::TYPES))),
            'seatTypeColors' => $this->seatTypeColors($data['cabin_ids']),
            'emergencyExitRows' => $data['total_seats'] > 24 ? [12, 13] : [],
            'initialSeatType' => in_array('Economy', $data['cabins'], true) ? 'Economy' : ($data['cabins'][0] ?? 'Unavailable'),
            'flights' => $flights,
            'selectedFlight' => $selectedFlight,
            'selectedFlightId' => $selectedFlight?->getKey(),
            'seatStates' => $seatStates,
        ];
    }

    public function seatDetail(int $layoutId, int $flightId, string $seatNumber): array
    {
        $layout = $this->repository->layouts()->findOrFail($layoutId);
        $definition = $this->mapDefinition($layout, $this->serializeLayout($layout));
        $map = $definition['map'];
        abort_unless(array_key_exists($seatNumber, $map), 404);

        $flight = Flight::query()
            ->whereKey($flightId)
            ->where('aircraft_id', $layout->aircraft_id)
            ->where('departure_datetime', '>', now())
            ->whereHas('status', fn ($query) => $query
                ->where('key', 'scheduled')
                ->where('is_active', true)
                ->whereHas('category', fn ($category) => $category
                    ->where('key', 'flight-status')))
            ->first();
        abort_unless($flight !== null, 404);

        if ($map[$seatNumber] === 'Unavailable') {
            return ['seat_number' => $seatNumber, 'status' => 'blocked'];
        }

        $classIdsByLabel = $this->seatClassIdsByLabel();
        $expectedClassId = $this->seatClassIdForLabel(
            $definition['class_map'][$seatNumber] ?? null,
            $classIdsByLabel
        ) ?? (count($layout->cabins ?? []) === 1 ? (int) $layout->cabins[0] : null);
        $flightSeat = $this->flightSeatQuery($flight->getKey())
            ->whereHas('aircraftSeat', function ($query) use ($seatNumber, $expectedClassId): void {
                $query->where('seat_number', $seatNumber);

                if ($expectedClassId !== null) {
                    $query->where('seat_class_id', $expectedClassId);
                }
            })
            ->first();

        if ($flightSeat === null) {
            return ['seat_number' => $seatNumber, 'status' => 'blocked'];
        }

        $status = $this->seatState($flightSeat, now());
        if ($status === 'available' || $status === 'blocked') {
            return ['seat_number' => $seatNumber, 'status' => $status];
        }

        $detail = [
            'seat_number' => $seatNumber,
            'status' => $status,
            'cabin' => $flightSeat->aircraftSeat?->seatClass?->label
                ?: $flightSeat->aircraftSeat?->seatClass?->value,
        ];

        if ($status === 'held') {
            $hold = $flightSeat->seatHold;
            $holdUser = $hold?->user;
            $passenger = $hold?->bookingPassenger;
            $booking = $passenger?->booking;

            return array_merge($detail, [
                'customer_name' => $holdUser !== null
                    ? $this->fullName($holdUser)
                    : $this->fullName($passenger),
                'customer_email' => $holdUser?->email
                    ?: $passenger?->email
                    ?: $booking?->contact_email,
                'customer_phone' => $passenger?->phone
                    ?: $this->bookingPhone($booking),
                'hold_expires_at' => $hold?->expires_at?->getTimestamp()
                    ? $hold->expires_at->getTimestamp() * 1000
                    : null,
            ]);
        }

        $bookingSeat = $flightSeat->bookingSeats->first();
        $passenger = $bookingSeat?->passenger;
        $booking = $passenger?->booking;

        return array_merge($detail, [
            'passenger_name' => $this->fullName($passenger),
            'booking_customer_name' => $booking?->user !== null
                ? $this->fullName($booking->user)
                : null,
            'customer_email' => $booking?->contact_email
                ?: $passenger?->email,
            'customer_phone' => $this->bookingPhone($booking)
                ?: $passenger?->phone,
        ]);
    }

    public function saveMap(int $id, array $submitted, ?int $flightId = null): array
    {
        $layout = $this->repository->layouts()->findOrFail($id);
        $data = $this->serializeLayout($layout);
        $definition = $this->mapDefinition($layout, $data);
        $flight = null;

        if ($flightId !== null) {
            $flight = Flight::query()
                ->whereKey($flightId)
                ->where('aircraft_id', $layout->aircraft_id)
                ->where('departure_datetime', '>', now())
                ->whereHas('status', fn ($query) => $query
                    ->where('key', 'scheduled')
                    ->where('is_active', true)
                    ->whereHas('category', fn ($category) => $category
                        ->where('key', 'flight-status')))
                ->first();

            if ($flight === null) {
                throw ValidationException::withMessages([
                    'flight_id' => 'The selected flight does not belong to this seat layout.',
                ]);
            }
        }

        $allowed = array_values(array_unique(array_merge($definition['cabins'], self::TYPES)));
        $validated = Validator::make(['seat_map' => $submitted], [
            'seat_map' => ['required', 'array'], 'seat_map.*' => ['required', Rule::in($allowed)],
        ])->validate()['seat_map'];
        $expected = array_keys($definition['map']); $actual = array_keys($validated); sort($expected); sort($actual);
        if ($expected !== $actual) throw ValidationException::withMessages(['seat_map' => 'The submitted seat map does not match this layout.']);
        $this->assertCabinAssignments($validated, $definition['class_map'], $definition['is_standard']);
        $this->assertProtectedSeatsUnchanged(
            $layout,
            $definition['map'],
            $validated,
            $flightId,
            $definition['class_map']
        );
        return DB::transaction(function () use ($layout, $validated, $definition, $flightId) {
            $layoutMap = $validated;
            if ($flightId !== null) {
                $layoutMap = $definition['map'];
                foreach ($validated as $seatNumber => $seatLabel) {
                    if ($seatLabel !== 'Unavailable') {
                        $layoutMap[$seatNumber] = $seatLabel;
                    }
                }
            }
            $this->persistAircraftSeatMap($layout, $layoutMap);
            $report = $this->generateInventoryForAircraft((int) $layout->aircraft_id);

            if ($flightId !== null) {
                $this->syncMapToInventory($layout, $validated, $flightId, $definition['class_map']);
            }

            $this->record('Updated seat map', $layout->aircraft?->model, $layout->layout_name, $layout);

            return $report;
        });
    }

    /**
     * Create missing inventory for active layouts and aircraft seats without changing existing flight-seat statuses.
     *
     * @return array{applicable_flight_count:int,generated_count:int,preserved_count:int,flights:array<int,string>}
     */
    public function generateInventoryForAircraft(int $aircraftId, ?int $flightId = null): array
    {
        return DB::transaction(function () use ($aircraftId, $flightId): array {
            $layouts = SeatLayout::query()
                ->where('aircraft_id', $aircraftId)
                ->where('status', 'Active')
                ->with('seatMap')
                ->get();
            $classIdsByLabel = $this->seatClassIdsByLabel();
            $blockedSeatKeys = [];

            foreach ($layouts as $layout) {
                $data = $this->serializeLayout($layout);
                $definition = $this->mapDefinition($layout, $data);
                $this->syncMapToInventory(
                    $layout,
                    $definition['map'],
                    null,
                    $definition['class_map']
                );

                foreach ($definition['map'] as $seatNumber => $seatLabel) {
                    if ($seatLabel !== 'Unavailable') {
                        continue;
                    }

                    $classId = $this->seatClassIdForLabel(
                        $definition['class_map'][$seatNumber] ?? null,
                        $classIdsByLabel
                    ) ?? (count($layout->cabins ?? []) === 1 ? (int) $layout->cabins[0] : null);

                    if ($classId !== null) {
                        $blockedSeatKeys[$classId.':'.$seatNumber] = true;
                    }
                }
            }

            $aircraftSeats = AircraftSeat::query()
                ->where('aircraft_id', $aircraftId)
                ->where('is_active', true)
                ->get(['id', 'seat_class_id', 'seat_number']);

            if ($flightId !== null) {
                $flightQuery = Flight::query()
                    ->whereKey($flightId)
                    ->where('aircraft_id', $aircraftId);
                if (! $flightQuery->exists()) {
                    throw ValidationException::withMessages([
                        'flight_id' => 'The selected flight does not belong to this aircraft.',
                    ]);
                }
            } else {
                $flightQuery = Flight::query()
                    ->where('aircraft_id', $aircraftId)
                    ->where('departure_datetime', '>', now())
                    ->whereHas('status', fn ($query) => $query
                        ->where('key', 'scheduled')
                        ->where('is_active', true)
                        ->whereHas('category', fn ($category) => $category
                            ->where('key', 'flight-status')));
            }

            $flights = $flightQuery
                ->orderBy('departure_datetime')
                ->get(['id', 'flight_number']);

            if ($flights->isEmpty() || $aircraftSeats->isEmpty()) {
                return [
                    'applicable_flight_count' => $flights->count(),
                    'generated_count' => 0,
                    'preserved_count' => 0,
                    'flights' => $flights->pluck('flight_number')->all(),
                ];
            }

            $flightIds = $flights->pluck('id')->all();
            $aircraftSeatIds = $aircraftSeats->pluck('id')->all();
            $existingSeats = FlightSeat::query()
                ->whereIn('flight_id', $flightIds)
                ->whereIn('aircraft_seat_id', $aircraftSeatIds)
                ->get(['flight_id', 'aircraft_seat_id']);
            $existingKeys = [];
            foreach ($existingSeats as $existingSeat) {
                $existingKeys[$existingSeat->flight_id.':'.$existingSeat->aircraft_seat_id] = true;
            }

            $missingRows = [];
            $now = now();
            foreach ($flights as $flight) {
                foreach ($aircraftSeats as $aircraftSeat) {
                    $key = $flight->getKey().':'.$aircraftSeat->getKey();
                    if (isset($existingKeys[$key])) {
                        continue;
                    }

                    $seatKey = $aircraftSeat->seat_class_id.':'.$aircraftSeat->seat_number;
                    $missingRows[] = [
                        'flight_id' => $flight->getKey(),
                        'aircraft_seat_id' => $aircraftSeat->getKey(),
                        'status_id' => null,
                        'created_at' => $now,
                        'updated_at' => $now,
                        '_blocked' => isset($blockedSeatKeys[$seatKey]),
                    ];
                }
            }

            $generatedCount = 0;
            if ($missingRows !== []) {
                $hasBlockedSeats = collect($missingRows)->contains(
                    fn (array $row): bool => $row['_blocked']
                );
                $availableStatusId = MasterDataItem::query()
                    ->where('key', 'available')
                    ->whereHas('category', fn ($query) => $query->where('key', 'flight-seat-status'))
                    ->value('id');
                $blockedStatusId = $hasBlockedSeats
                    ? MasterDataItem::query()
                        ->where('key', 'blocked')
                        ->whereHas('category', fn ($query) => $query->where('key', 'flight-seat-status'))
                        ->value('id')
                    : null;

                if (! $availableStatusId || ($hasBlockedSeats && ! $blockedStatusId)) {
                    throw ValidationException::withMessages([
                        'seat_map' => 'Flight seat statuses are missing from master data.',
                    ]);
                }

                $rows = array_map(function (array $row) use ($availableStatusId, $blockedStatusId): array {
                    $row['status_id'] = $row['_blocked'] ? $blockedStatusId : $availableStatusId;
                    unset($row['_blocked']);

                    return $row;
                }, $missingRows);

                foreach (array_chunk($rows, 500) as $chunk) {
                    $generatedCount += DB::table('flight_seats')->insertOrIgnore($chunk);
                }
            }

            $preservedCount = $existingSeats->count();
            if ($generatedCount > 0) {
                $this->record(
                    'Generated flight seat inventory',
                    Aircraft::query()->whereKey($aircraftId)->value('model'),
                    "{$generatedCount} new flight seat records across ".$flights->pluck('flight_number')->implode(', '),
                    $layouts->first()
                );
            }

            return [
                'applicable_flight_count' => $flights->count(),
                'generated_count' => $generatedCount,
                'preserved_count' => $preservedCount,
                'flights' => $flights->pluck('flight_number')->all(),
            ];
        });
    }

    private function assertLayoutClassChangeIsSafe(
        int $oldAircraftId,
        array $oldCabins,
        array $newCabins,
        array $seatNumbers,
        bool $aircraftChanged
    ): void {
        $affectedCabins = $aircraftChanged
            ? $oldCabins
            : array_values(array_diff($oldCabins, $newCabins));

        if ($affectedCabins === [] || $seatNumbers === []) {
            return;
        }

        $protectedSeatExists = FlightSeat::query()
            ->whereHas('aircraftSeat', fn ($query) => $query
                ->where('aircraft_id', $oldAircraftId)
                ->whereIn('seat_class_id', $affectedCabins)
                ->whereIn('seat_number', $seatNumbers))
            ->where(function ($query): void {
                $query->whereHas('bookingSeats')
                    ->orWhereHas('seatHold', fn ($hold) => $hold->where('expires_at', '>', now()))
                    ->orWhereHas('status', fn ($status) => $status
                        ->whereIn('key', ['held', 'booked'])
                        ->whereHas('category', fn ($category) => $category
                            ->where('key', 'flight-seat-status')));
            })
            ->exists();

        if ($protectedSeatExists) {
            throw ValidationException::withMessages([
                'cabins' => 'A cabin class cannot be removed or reassigned while its seats are booked or held.',
            ]);
        }
    }

    private function assertProtectedSeatsUnchanged(
        SeatLayout $layout,
        array $existingMap,
        array $submitted,
        ?int $flightId,
        array $classMap
    ): void {
        $classIdsByLabel = $this->seatClassIdsByLabel();
        $changedSeats = [];

        foreach ($submitted as $seatNumber => $seatLabel) {
            $existingLabel = $existingMap[$seatNumber] ?? null;
            $changed = $flightId === null
                ? $seatLabel !== $existingLabel
                : ($seatLabel === 'Unavailable'
                    ? $existingLabel !== 'Unavailable'
                    : $seatLabel !== $existingLabel);

            if ($changed) {
                $changedSeats[] = [
                    'number' => $seatNumber,
                    'class_id' => $this->seatClassIdForLabel(
                        $classMap[$seatNumber] ?? null,
                        $classIdsByLabel
                    ),
                ];
            }
        }

        if ($changedSeats === []) {
            return;
        }

        $protectedSeat = FlightSeat::query()
            ->whereHas('aircraftSeat', function ($query) use ($layout, $changedSeats): void {
                $query->where('aircraft_id', $layout->aircraft_id)
                    ->where(function ($seatQuery) use ($changedSeats): void {
                        foreach ($changedSeats as $seat) {
                            $seatQuery->orWhere(function ($match) use ($seat): void {
                                $match->where('seat_number', $seat['number']);

                                if ($seat['class_id'] !== null) {
                                    $match->where('seat_class_id', $seat['class_id']);
                                }
                            });
                        }
                    });
            })
            ->when($flightId !== null, fn ($query) => $query->where('flight_id', $flightId))
            ->where(function ($query): void {
                $query->whereHas('bookingSeats')
                    ->orWhereHas('seatHold', fn ($hold) => $hold->where('expires_at', '>', now()))
                    ->orWhereHas('status', fn ($status) => $status
                        ->whereIn('key', ['held', 'booked'])
                        ->whereHas('category', fn ($category) => $category
                            ->where('key', 'flight-seat-status')));
            })
            ->exists();

        if ($protectedSeat) {
            throw ValidationException::withMessages([
                'seat_map' => 'Held and booked seats cannot be changed.',
            ]);
        }
    }

    public function resetUnavailableSeats(int $layoutId, int $flightId): void
    {
        $layout = $this->repository->layouts()->findOrFail($layoutId);
        $flight = Flight::query()
            ->whereKey($flightId)
            ->where('aircraft_id', $layout->aircraft_id)
            ->where('departure_datetime', '>', now())
            ->whereHas('status', fn ($query) => $query
                ->where('key', 'scheduled')
                ->where('is_active', true)
                ->whereHas('category', fn ($category) => $category
                    ->where('key', 'flight-status')))
            ->first();

        if ($flight === null) {
            throw ValidationException::withMessages([
                'flight_id' => 'The selected flight does not belong to this seat layout.',
            ]);
        }

        $availableStatus = MasterDataItem::query()->where('key', 'available')
            ->whereHas('category', fn ($q) => $q->where('key', 'flight-seat-status'))
            ->value('id');

        if (! $availableStatus) {
            throw ValidationException::withMessages([
                'seat_map' => 'Flight seat statuses are missing from master data.',
            ]);
        }

        $definition = $this->mapDefinition($layout, $this->serializeLayout($layout));
        $classIdsByLabel = $this->seatClassIdsByLabel();
        $layoutSeatsByClass = [];

        foreach ($definition['map'] as $seatNumber => $seatLabel) {
            $classId = $this->seatClassIdForLabel(
                $definition['class_map'][$seatNumber] ?? null,
                $classIdsByLabel
            );

            if ($classId !== null) {
                $layoutSeatsByClass[$classId][] = $seatNumber;
            }
        }

        DB::transaction(function () use ($flightId, $availableStatus, $layout, $layoutSeatsByClass): void {
            $flightSeats = FlightSeat::query()
                ->where('flight_id', $flightId)
                ->whereHas('aircraftSeat', function ($query) use ($layout, $layoutSeatsByClass): void {
                    $query->where('aircraft_id', $layout->aircraft_id)
                        ->where(function ($seatQuery) use ($layoutSeatsByClass): void {
                            foreach ($layoutSeatsByClass as $classId => $seatNumbers) {
                                $seatQuery->orWhere(function ($match) use ($classId, $seatNumbers): void {
                                    $match->where('seat_class_id', $classId)
                                        ->whereIn('seat_number', $seatNumbers);
                                });
                            }
                        });
                })
                ->whereHas('status', fn ($query) => $query
                    ->where('key', 'blocked')
                    ->whereHas('category', fn ($category) => $category
                        ->where('key', 'flight-seat-status')))
                ->withCount('bookingSeats')
                ->get();

            foreach ($flightSeats as $flightSeat) {
                if (
                    $flightSeat->booking_seats_count > 0
                    || $flightSeat->seatHold()->where('expires_at', '>', now())->exists()
                ) {
                    continue;
                }

                $flightSeat->update(['status_id' => $availableStatus]);
            }
        });
    }

    /** Sync saved map seats to existing inventory without deleting aircraft or flight seat records. */
    private function syncMapToInventory(
        SeatLayout $layout,
        array $seatMap,
        ?int $flightId,
        array $classMap
    ): void
    {
        $classesByLabel = $this->seatClassIdsByLabel();
        $hasExitRow = in_array('Exit Row', $seatMap, true);
        $exitRowType = $hasExitRow
            ? MasterDataItem::query()->where('key', 'exit-row')
                ->whereHas('category', fn ($query) => $query->where('key', 'seat-type'))->value('id')
            : null;
        $seatRows = [];
        $classIds = [];
        $seatNumbers = [];
        foreach ($seatMap as $seatNumber => $seatLabel) {
            preg_match('/^(\d+)([A-Z]+)$/', (string) $seatNumber, $parts);
            $row = (int) ($parts[1] ?? 0);
            $column = $parts[2] ?? '';
            $classId = $this->seatClassIdForLabel($classMap[$seatNumber] ?? null, $classesByLabel)
                ?? (count($layout->cabins ?? []) === 1 ? (int) $layout->cabins[0] : null);
            if (! $classId) throw ValidationException::withMessages(['seat_map' => "Seat {$seatNumber} has no cabin class."]);
            $classIds[] = $classId;
            $seatNumbers[] = $seatNumber;
            $seatRows[$classId.':'.$seatNumber] = [
                'aircraft_id' => $layout->aircraft_id,
                'seat_class_id' => $classId,
                'seat_number' => $seatNumber,
                'row_number' => $row,
                'seat_column' => $column,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $existingSeats = AircraftSeat::query()
            ->where('aircraft_id', $layout->aircraft_id)
            ->whereIn('seat_class_id', array_values(array_unique($classIds)))
            ->whereIn('seat_number', array_values(array_unique($seatNumbers)))
            ->get(['seat_class_id', 'seat_number', 'seat_type_id']);
        $existingSeatTypes = [];
        foreach ($existingSeats as $existingSeat) {
            $existingSeatTypes[$existingSeat->seat_class_id.':'.$existingSeat->seat_number] = $existingSeat->seat_type_id;
        }

        foreach ($seatMap as $seatNumber => $seatLabel) {
            $classId = $this->seatClassIdForLabel($classMap[$seatNumber] ?? null, $classesByLabel)
                ?? (count($layout->cabins ?? []) === 1 ? (int) $layout->cabins[0] : null);
            $key = $classId.':'.$seatNumber;
            $seatRows[$key]['seat_type_id'] = $seatLabel === 'Exit Row'
                ? ($exitRowType ?? $existingSeatTypes[$key] ?? null)
                : ($existingSeatTypes[$key] ?? null);
        }

        if ($seatRows !== []) {
            AircraftSeat::query()->upsert(
                array_values($seatRows),
                ['aircraft_id', 'seat_class_id', 'seat_number'],
                ['row_number', 'seat_column', 'seat_type_id', 'updated_at']
            );
        }

        if ($flightId === null) {
            return;
        }

        $blockedSeatsByClass = [];
        foreach ($seatMap as $seatNumber => $seatLabel) {
            if ($seatLabel !== 'Unavailable') {
                continue;
            }

            $classId = $this->seatClassIdForLabel($classMap[$seatNumber] ?? null, $classesByLabel)
                ?? (count($layout->cabins ?? []) === 1 ? (int) $layout->cabins[0] : null);
            if ($classId !== null) {
                $blockedSeatsByClass[$classId][] = $seatNumber;
            }
        }

        if ($blockedSeatsByClass === []) {
            return;
        }

        $blockedStatusId = MasterDataItem::query()->where('key', 'blocked')
            ->whereHas('category', fn ($query) => $query->where('key', 'flight-seat-status'))->value('id');
        if (! $blockedStatusId) {
            throw ValidationException::withMessages([
                'seat_map' => 'Flight seat statuses are missing from master data.',
            ]);
        }

        $aircraftSeatIds = AircraftSeat::query()
            ->where('aircraft_id', $layout->aircraft_id)
            ->where(function ($query) use ($blockedSeatsByClass): void {
                foreach ($blockedSeatsByClass as $classId => $seatNumbers) {
                    $query->orWhere(function ($match) use ($classId, $seatNumbers): void {
                        $match->where('seat_class_id', $classId)->whereIn('seat_number', $seatNumbers);
                    });
                }
            })
            ->pluck('id');

        if ($aircraftSeatIds->isNotEmpty()) {
            FlightSeat::query()
                ->where('flight_id', $flightId)
                ->whereIn('aircraft_seat_id', $aircraftSeatIds)
                ->whereHas('status', fn ($query) => $query
                    ->where('key', 'available')
                    ->whereHas('category', fn ($category) => $category
                        ->where('key', 'flight-seat-status')))
                ->whereDoesntHave('bookingSeats')
                ->whereDoesntHave('seatHold', fn ($query) => $query->where('expires_at', '>', now()))
                ->update(['status_id' => $blockedStatusId]);
        }
    }

    private function seatClassIdsByLabel(): array
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'seat-class'))
            ->get(['id', 'key', 'value', 'label'])
            ->flatMap(fn (MasterDataItem $item) => collect([$item->key, $item->value, $item->label])
                ->filter()
                ->mapWithKeys(fn (string $label) => [mb_strtolower(trim($label)) => (int) $item->getKey()]))
            ->all();
    }

    private function seatClassIdForLabel(?string $label, array $classIdsByLabel): ?int
    {
        if ($label === null) {
            return null;
        }

        $classId = $classIdsByLabel[mb_strtolower(trim($label))] ?? null;

        return $classId === null ? null : (int) $classId;
    }

    private function mapDefinition(SeatLayout $layout, array $data): array
    {
        $map = $data['seat_map'];
        $isFullStandard = $this->isFullStandardLayout($layout, $data['cabins'], $data['total_seats']);
        $isSingleStandard = count($data['cabins']) === 1
            && $this->standardCabinType($data['cabins'][0] ?? null) !== null;

        if ($isSingleStandard) {
            $classMap = array_fill_keys(array_keys($map), $data['cabins'][0]);
        } elseif ($isFullStandard) {
            $classMap = $this->continuousStandardSeatMap($data['cabins']) ?? $map;
        } else {
            $classMap = $this->buildSeatMap($data['total_seats'], $data['cabins']);
        }

        return [
            'map' => $map,
            'class_map' => $classMap,
            'cabins' => $data['cabins'],
            'cabin_ids' => $data['cabin_ids'],
            'is_full_standard' => $isFullStandard,
            'is_standard' => $isSingleStandard || $isFullStandard,
            'layouts' => collect([$layout]),
        ];
    }

    private function persistAircraftSeatMap(SeatLayout $layout, array $map): void
    {
        $layout->seatMap()->updateOrCreate([], ['seat_map' => $map]);
    }

    private function assertCabinAssignments(array $map, array $classMap, bool $isStandard): void
    {
        if (! $isStandard) {
            return;
        }

        $classIdsByLabel = $this->seatClassIdsByLabel();
        foreach ($map as $seatNumber => $seatLabel) {
            if ($seatLabel === 'Unavailable' || $seatLabel === 'Exit Row') {
                continue;
            }

            $expectedClassId = $this->seatClassIdForLabel($classMap[$seatNumber] ?? null, $classIdsByLabel);
            $selectedClassId = $this->seatClassIdForLabel($seatLabel, $classIdsByLabel);
            if ($expectedClassId === null || $selectedClassId !== $expectedClassId) {
                throw ValidationException::withMessages([
                    'seat_map' => "Seat {$seatNumber} must remain in its configured cabin class.",
                ]);
            }
        }
    }

    private function standardSeatCount(array $cabins): ?int
    {
        if ($cabins === []) {
            return null;
        }

        $count = 0;
        foreach ($cabins as $cabin) {
            $type = $this->standardCabinType($cabin);
            if ($type === null) {
                return null;
            }

            $definition = self::STANDARD_CABINS[$type];
            $count += ($definition['last_row'] - $definition['first_row'] + 1)
                * count($definition['columns']);
        }

        return $count;
    }

    private function usesStandardLayout(SeatLayout $layout, array $cabins): bool
    {
        $seatCount = $this->standardSeatCount($cabins);

        if ($seatCount === null) {
            return false;
        }

        if (count($cabins) === 1) {
            return $this->isFirstClassOnlyLabels($cabins)
                || (int) $layout->total_seats === $seatCount;
        }

        return $this->isFullStandardLayout($layout, $cabins, (int) $layout->total_seats);
    }

    private function isFullStandardLayout(SeatLayout $layout, array $cabins, int $totalSeats): bool
    {
        $types = collect($cabins)
            ->map(fn (string $cabin): ?string => $this->standardCabinType($cabin))
            ->filter()
            ->unique();

        return $types->count() === count(self::STANDARD_CABINS)
            && $this->standardSeatCount($cabins) === 215
            && $totalSeats === 215;
    }

    private function standardCabinType(?string $cabin): ?string
    {
        if ($this->isFirstClassCabin($cabin)) {
            return 'first';
        }
        if ($this->isBusinessCabin($cabin)) {
            return 'business';
        }
        if ($this->isEconomyCabin($cabin)) {
            return 'economy';
        }

        return null;
    }

    private function seatSectionsForMap(array $map, array $classMap): array
    {
        $classIdsByLabel = $this->seatClassIdsByLabel();
        $seatClasses = [];
        foreach ($map as $seatNumber => $seatLabel) {
            if (! preg_match('/^(\d+)([A-Z]+)$/i', (string) $seatNumber, $parts)) {
                continue;
            }
            $classLabel = $classMap[$seatNumber] ?? $seatLabel;
            $row = (int) $parts[1];
            $column = strtoupper($parts[2]);
            $seatClasses[$classLabel][$row][$column] = $seatNumber;
        }

        $orderedLabels = [];
        foreach (array_keys(self::STANDARD_CABINS) as $type) {
            foreach (array_keys($seatClasses) as $label) {
                if ($this->standardCabinType($label) === $type) {
                    $orderedLabels[] = $label;
                }
            }
        }
        foreach (array_keys($seatClasses) as $label) {
            if (! \in_array($label, $orderedLabels, true)) {
                $orderedLabels[] = $label;
            }
        }

        $sections = [];
        foreach ($orderedLabels as $label) {
            $type = $this->standardCabinType($label);
            $definition = $type === null ? null : self::STANDARD_CABINS[$type];
            $rowsForCabin = $seatClasses[$label];
            ksort($rowsForCabin);
            $columns = $definition['columns'] ?? collect($rowsForCabin)
                ->flatMap(fn (array $row) => array_keys($row))
                ->unique()
                ->sort()
                ->values()
                ->all();
            $rows = [];

            foreach ($rowsForCabin as $rowNumber => $rowSeats) {
                $seats = [];
                foreach ($columns as $column) {
                    if (isset($rowSeats[$column])) {
                        $seats[$column] = $rowSeats[$column];
                    }
                }
                $rows[] = ['number' => (int) $rowNumber, 'seats' => $seats];
            }

            $sections[] = [
                'label' => $label,
                'columns' => $columns,
                'aisle_after' => $definition['aisle_after'] ?? (int) ceil(count($columns) / 2),
                'seat_count' => collect($rows)->sum(fn (array $row): int => count($row['seats'])),
                'rows' => $rows,
                'class_id' => $this->seatClassIdForLabel($label, $classIdsByLabel),
            ];
        }

        return $sections;
    }

    public function deleteLayout(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            $layout = $this->repository->layouts()->lockForUpdate()->findOrFail($id);

            if ($this->layoutHasPaidBookingSeats($layout)) {
                return false;
            }

            $this->record('Deleted seat layout', $layout->aircraft?->model, $layout->layout_name, $layout);
            $layout->delete();

            return true;
        });
    }

    private function layoutHasPaidBookingSeats(SeatLayout $layout): bool
    {
        $cabinIds = $layout->cabins ?? [];

        if ($cabinIds === []) {
            return false;
        }

        return FlightSeat::query()
            ->whereHas('flight', fn (Builder $query) => $query
                ->withTrashed()
                ->where('aircraft_id', $layout->aircraft_id))
            ->whereHas('aircraftSeat', fn (Builder $query) => $query
                ->where('aircraft_id', $layout->aircraft_id)
                ->whereIn('seat_class_id', $cabinIds))
            ->whereHas('bookingSeats.passenger.booking.payments', fn (Builder $query) => $query
                ->whereHas('paymentStatus', fn (Builder $statusQuery) => $statusQuery
                    ->where('key', 'paid')
                    ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                        ->where('key', 'payment-status'))))
            ->exists();
    }

    public function rules(): array
    {
        return $this->repository->rules()->get()->map(fn ($rule) => $this->serializeRule($rule))->all();
    }

    public function ruleFormData(?int $id = null): array
    {
        $rule = $id === null ? null : $this->serializeRule($this->repository->rules()->findOrFail($id));

        return [
            'rule' => $rule,
            'cabins' => $this->cabinOptions($rule === null ? [] : [(int) $rule['seat_class_id']]),
            'ruleTypes' => ['Allow', 'Restrict'], 'conditions' => self::CONDITIONS,
        ];
    }

    private function cabinOptions(array $preservedIds = [])
    {
        $options = $this->repository->cabinOptions();

        if ($preservedIds === []) {
            return $options;
        }

        $preserved = MasterDataItem::query()
            ->whereIn('id', $preservedIds)
            ->whereHas('category', fn ($query) => $query->where('key', 'seat-class'))
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);

        return $options->concat($preserved)->unique('id')->values();
    }

    public function createRule(array $data): SeatRule
    {
        return DB::transaction(function () use ($data) {
            $rule = SeatRule::query()->create($this->normalizeRule($data));
            $this->record('Added seat rule', 'All aircraft', $rule->name);
            return $rule;
        });
    }

    public function updateRule(int $id, array $data): SeatRule
    {
        return DB::transaction(function () use ($id, $data) {
            $rule = SeatRule::query()->findOrFail($id); $oldName = $rule->name;
            $rule->update($this->normalizeRule($data));
            $this->record('Updated seat rule', 'All aircraft', $oldName.' → '.$rule->name);
            return $rule;
        });
    }

    public function deleteRule(int $id): void
    {
        DB::transaction(function () use ($id) {
            $rule = SeatRule::query()->findOrFail($id);
            $this->record('Deleted seat rule', 'All aircraft', $rule->name);
            $rule->delete();
        });
    }

    public function history(): array
    {
        return SeatManagementHistory::query()->with('user')->latest('created_at')->limit(100)->get()->map(fn ($entry) => [
            'date' => $entry->created_at->toDateTimeString(),
            'user' => $entry->user?->first_name ? trim($entry->user->first_name.' '.$entry->user->last_name) : ($entry->user?->name ?? 'Deleted user'),
            'action' => $entry->action, 'aircraft' => $entry->aircraft ?? 'All aircraft', 'details' => $entry->details,
        ])->all();
    }

    public function statusRows(): array
    {
        return $this->repository->layouts()->orderBy('layout_name')->get()->map(fn ($layout) => $this->serializeLayout($layout))->all();
    }

    public function updateStatuses(array $statuses): void
    {
        DB::transaction(function () use ($statuses) {
            foreach ($statuses as $id => $status) {
                $layout = $this->repository->layouts()->findOrFail((int) $id);
                if ($layout->status === $status) continue;
                $previous = $layout->status; $layout->update(['status' => $status]);
                $this->record('Changed layout status to '.$status, $layout->aircraft?->model, $layout->layout_name.' ('.$previous.' → '.$status.')', $layout);
            }
        });
    }

    private function normalizeLayout(array $data): array
    {
        $cabins = array_values(array_unique(array_map('intval', $data['cabins'])));
        $labels = $this->cabinLabels($cabins);
        $standardSeatCount = $this->standardSeatCount($labels);

        return [
            'aircraft_id' => (int) $data['aircraft_id'], 'layout_name' => trim($data['layout_name']),
            'total_seats' => $standardSeatCount ?? (int) $data['total_seats'], 'cabins' => $cabins,
            'status' => $data['status'],
        ];
    }

    private function existingCabinCombinations(?int $ignoreId): array
    {
        return SeatLayout::query()
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->get(['aircraft_id', 'cabins'])
            ->groupBy('aircraft_id')
            ->map(fn ($layouts) => $layouts
                ->flatMap(fn ($layout) => array_map('intval', $layout->cabins))
                ->unique()
                ->values()
                ->all())
            ->all();
    }

    private function hasDuplicateCabinCombination(int $aircraftId, array $cabinIds, ?int $ignoreId): bool
    {
        if ($aircraftId < 1 || $cabinIds === []) {
            return false;
        }

        $cabinIds = array_map('intval', $cabinIds);

        return SeatLayout::query()
            ->where('aircraft_id', $aircraftId)
            ->when($ignoreId !== null, fn ($query) => $query->where('id', '!=', $ignoreId))
            ->get(['cabins'])
            ->contains(fn ($layout) => array_intersect($cabinIds, array_map('intval', $layout->cabins)) !== []);
    }

    private function createCabinAssignments(SeatLayout $layout, int $airlineId): void
    {
        foreach ($layout->cabins as $cabinId) {
            SeatLayoutCabin::query()->create([
                'seat_layout_id' => $layout->id,
                'airline_id' => $airlineId,
                'aircraft_id' => $layout->aircraft_id,
                'cabin_id' => (int) $cabinId,
            ]);
        }
    }

    private function syncCabinAssignments(SeatLayout $layout, int $oldAircraftId, array $oldCabins): void
    {
        $newAircraftId = (int) $layout->aircraft_id;
        $newCabins = array_map('intval', $layout->cabins);

        if ($oldAircraftId !== $newAircraftId) {
            SeatLayoutCabin::query()->where('seat_layout_id', $layout->id)->delete();
            $aircraft = Aircraft::query()->findOrFail($newAircraftId);
            $this->createCabinAssignments($layout, (int) $aircraft->airline_id);
            return;
        }

        $oldCabins = array_map('intval', $oldCabins);
        $removedCabins = array_diff($oldCabins, $newCabins);
        $addedCabins = array_diff($newCabins, $oldCabins);

        if ($removedCabins !== []) {
            SeatLayoutCabin::query()
                ->where('seat_layout_id', $layout->id)
                ->whereIn('cabin_id', $removedCabins)
                ->delete();
        }

        if ($addedCabins !== []) {
            $aircraft = Aircraft::query()->findOrFail($newAircraftId);
            $layout->cabins = array_values($addedCabins);
            $this->createCabinAssignments($layout, (int) $aircraft->airline_id);
            $layout->cabins = $newCabins;
        }
    }

    private function throwDuplicateLayoutValidation(QueryException $exception): never
    {
        $message = strtolower($exception->getMessage());

        if (str_contains($message, 'seat_layout_cabins')
            && (str_contains($message, 'duplicate') || str_contains($message, 'unique'))) {
            throw ValidationException::withMessages([
                'cabins' => [self::DUPLICATE_LAYOUT_MESSAGE],
            ]);
        }

        throw $exception;
    }

    private function flightSeatQuery(int $flightId): Builder
    {
        return FlightSeat::query()
            ->with([
                'aircraftSeat:id,seat_number,is_active,seat_class_id',
                'aircraftSeat.seatClass:id,value,label',
                'status:id,key,is_active,master_data_category_id',
                'status.category:id,key',
                'seatHold:id,flight_seat_id,user_id,booking_passenger_id,expires_at',
                'seatHold.user:id,first_name,middle_name,last_name,email',
                'seatHold.bookingPassenger:id,booking_id,first_name,last_name,email,phone',
                'seatHold.bookingPassenger.booking:id,user_id,contact_email,contact_phone_country_code,contact_phone',
                'bookingSeats:id,flight_seat_id,booking_passenger_id,released_at',
                'bookingSeats.passenger:id,booking_id,first_name,last_name,email,phone',
                'bookingSeats.passenger.booking:id,user_id,contact_email,contact_phone_country_code,contact_phone',
                'bookingSeats.passenger.booking.user:id,first_name,middle_name,last_name,email',
            ])
            ->where('flight_id', $flightId);
    }

    private function seatState(FlightSeat $flightSeat, $now): string
    {
        $status = $flightSeat->status;
        $hasActiveHold = $flightSeat->seatHold?->expires_at?->isAfter($now) ?? false;
        $isBooked = $status?->key === 'booked' || $flightSeat->bookingSeats->isNotEmpty();
        $isAvailable = $status?->key === 'available'
            && $status?->is_active
            && $status?->category?->key === 'flight-seat-status'
            && $flightSeat->aircraftSeat?->is_active;

        return $isBooked
            ? 'booked'
            : ($hasActiveHold ? 'held' : ($isAvailable ? 'available' : 'blocked'));
    }

    private function fullName($model): ?string
    {
        if ($model === null) {
            return null;
        }

        $name = trim(implode(' ', array_filter([
            $model->first_name ?? null,
            $model->middle_name ?? null,
            $model->last_name ?? null,
        ])));

        return $name !== '' ? $name : null;
    }

    private function bookingPhone($booking): ?string
    {
        if ($booking === null) {
            return null;
        }

        $phone = trim(($booking->contact_phone_country_code ?? '').' '.($booking->contact_phone ?? ''));

        return $phone !== '' ? $phone : null;
    }

    private function normalizeRule(array $data): array
    {
        return ['name' => trim($data['name']), 'seat_class_id' => (int) $data['seat_class_id'], 'action' => $data['action'],
            'description' => trim($data['description']), 'conditions' => array_values(array_unique($data['conditions']))];
    }

    private function serializeLayout(SeatLayout $layout): array
    {
        $layout->loadMissing(['aircraft.airline', 'seatMap']);
        $cabins = $this->cabinLabels($layout->cabins ?? []);
        $usesStandardLayout = $this->usesStandardLayout($layout, $cabins);
        $standardSeatCount = $this->standardSeatCount($cabins);
        $seatMap = $layout->seatMap?->seat_map;
        if ($this->isFirstClassOnlyLabels($cabins)) {
            $baseMap = $this->buildSeatMap(15, $cabins);
            $seatMap = array_replace($baseMap, array_intersect_key($seatMap ?? [], $baseMap));
        } elseif ($seatMap === null) {
            $seatMap = $this->buildSeatMap($layout->total_seats, $cabins);
        }

        return [
            'id' => $layout->id, 'aircraft_id' => $layout->aircraft_id, 'airline' => $layout->aircraft?->airline?->name ?? '—',
            'aircraft_type' => $layout->aircraft?->model ?? '—', 'aircraft_code' => $layout->aircraft?->aircraft_code ?? '—',
            'layout_name' => $layout->layout_name,
            'total_seats' => $usesStandardLayout ? $standardSeatCount : $layout->total_seats,
            'cabins' => $cabins,
            'cabin_ids' => $layout->cabins ?? [], 'status' => $layout->status,
            'seat_map' => $seatMap,
            'created_at' => $layout->created_at,
        ];
    }

    private function serializeRule(SeatRule $rule): array
    {
        $rule->loadMissing('seatClass');
        return ['id' => $rule->id, 'name' => $rule->name, 'applicable_class' => $rule->seatClass?->label ?: $rule->seatClass?->value,
            'seat_class_id' => $rule->seat_class_id, 'buy_type' => $rule->action, 'action' => $rule->action,
            'description' => $rule->description, 'conditions' => $rule->conditions ?? []];
    }

    private function cabinLabels(array $ids): array
    {
        return MasterDataItem::query()->whereIn('id', $ids)->orderBy('sort_order')->get(['id', 'value', 'label'])
            ->map(fn ($item) => $item->label ?: $item->value)->all();
    }

    private function seatTypeColors(array $cabinIds): array
    {
        $colors = [];
        $cabins = MasterDataItem::query()
            ->whereIn('id', $cabinIds)
            ->whereHas('category', fn ($query) => $query->where('key', 'seat-class'))
            ->get(['id', 'key', 'value', 'label']);

        foreach ($cabins as $cabin) {
            $color = SeatClassColors::forKey($cabin->key);
            $color = ['background' => $color, 'color' => $color];
            foreach (array_unique([$cabin->label, $cabin->value]) as $name) {
                if (is_string($name) && $name !== '') {
                    $colors[$name] = $color;
                }
            }
        }

        $colors['Unavailable'] = ['background' => 'linear-gradient(145deg, #e2e8f0, #94a3b8)', 'color' => '#334155'];
        $colors['Exit Row'] = ['background' => 'linear-gradient(145deg, #fb7185, #dc2626)', 'color' => '#b91c1c'];

        return $colors;
    }

    private function buildSeatMap(int $total, array $cabins): array
    {
        $standardMap = $this->standardSeatMap($cabins);
        $standardSeatCount = $this->standardSeatCount($cabins);

        if (
            $standardMap !== null
            && ($total === $standardSeatCount || $this->isFirstClassOnlyLabels($cabins))
        ) {
            return $standardMap;
        }

        if ($standardSeatCount === 215 && $total === 215) {
            return $this->continuousStandardSeatMap($cabins) ?? [];
        }

        $firstClassCabin = collect($cabins)->first(
            fn (string $cabin): bool => $this->isFirstClassCabin($cabin)
        );
        $businessCabin = collect($cabins)->first(
            fn (string $cabin): bool => $this->isBusinessCabin($cabin)
        );
        $economyCabin = collect($cabins)->first(
            fn (string $cabin): bool => $this->isEconomyCabin($cabin)
        );
        $map = []; $columns = ['A', 'B', 'C', 'D', 'E', 'F'];
        for ($i = 0; $i < $total; $i++) {
            $row = intdiv($i, 6) + 1; $column = $columns[$i % 6];
            $type = $economyCabin ?? ($cabins[0] ?? 'Unavailable');
            if ($row === 1 && $firstClassCabin !== null) $type = $firstClassCabin;
            elseif ($row <= 5 && $businessCabin !== null) $type = $businessCabin;
            $map[$row.$column] = $type;
        }
        return $map;
    }

    private function standardSeatMap(array $cabins): ?array
    {
        if ($cabins === []) {
            return null;
        }

        $labelsByType = [];
        foreach ($cabins as $cabin) {
            $type = $this->standardCabinType($cabin);
            if ($type === null) {
                return null;
            }
            $labelsByType[$type] = $cabin;
        }

        if (count($labelsByType) !== 1) {
            return null;
        }

        $map = [];
        foreach (self::STANDARD_CABINS as $type => $definition) {
            if (! isset($labelsByType[$type])) {
                continue;
            }
            foreach (range($definition['first_row'], $definition['last_row']) as $row) {
                foreach ($definition['columns'] as $column) {
                    $map[$row.$column] = $labelsByType[$type];
                }
            }
        }

        return $map;
    }

    private function continuousStandardSeatMap(array $cabins): ?array
    {
        $labelsByType = [];
        foreach ($cabins as $cabin) {
            $type = $this->standardCabinType($cabin);
            if ($type === null) {
                return null;
            }
            $labelsByType[$type] = $cabin;
        }

        if (count($labelsByType) !== count(self::STANDARD_CABINS)) {
            return null;
        }

        $map = [];
        $rowOffset = 0;
        foreach (self::STANDARD_CABINS as $type => $definition) {
            foreach (range($definition['first_row'], $definition['last_row']) as $row) {
                foreach ($definition['columns'] as $column) {
                    $map[($row + $rowOffset).$column] = $labelsByType[$type];
                }
            }
            $rowOffset += $definition['last_row'] - $definition['first_row'] + 1;
        }

        return $map;
    }

    private function seatRowsForMap(array $map): array
    {
        $rows = [];
        foreach (array_keys($map) as $seatNumber) {
            if (! preg_match('/^(\d+)([A-Z]+)$/i', (string) $seatNumber, $parts)) {
                continue;
            }
            $rows[(int) $parts[1]][] = $seatNumber;
        }

        ksort($rows);

        foreach ($rows as &$seats) {
            usort($seats, fn (string $left, string $right): int => strnatcasecmp(
                preg_replace('/^\d+/', '', $left),
                preg_replace('/^\d+/', '', $right)
            ));
        }
        unset($seats);

        return array_map(
            fn (int $rowNumber, array $seats): array => [
                'number' => $rowNumber,
                'seats' => $seats,
            ],
            array_keys($rows),
            array_values($rows)
        );
    }

    private function isFirstClassOnlyLabels(array $cabins): bool
    {
        return count($cabins) === 1
            && $this->isFirstClassCabin($cabins[0] ?? null);
    }

    private function isBusinessOnlyLabels(array $cabins): bool
    {
        return count($cabins) === 1
            && $this->isBusinessCabin($cabins[0] ?? null);
    }

    private function isBusinessCabin(?string $cabin): bool
    {
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $cabin));

        return \in_array($normalized, ['business', 'businessclass'], true);
    }

    private function isEconomyCabin(?string $cabin): bool
    {
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $cabin));

        return \in_array($normalized, ['economy', 'economyclass'], true);
    }

    private function isFirstClassCabin(?string $cabin): bool
    {
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $cabin));

        return \in_array($normalized, ['first', 'firstclass'], true);
    }

    private function record(string $action, ?string $aircraft, string $details, ?SeatLayout $layout = null): void
    {
        $user = auth()->user();
        SeatManagementHistory::query()->create([
            'user_id' => $user?->id, 'seat_layout_id' => $layout?->id, 'action' => $action,
            'aircraft' => $aircraft, 'details' => $details,
        ]);
    }
}
