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

    public function __construct(private SeatManagementRepository $repository) {}

    public function layoutRules(?int $ignoreId = null): array
    {
        return [
            'aircraft_id' => ['required', 'integer', 'exists:aircraft,id'],
            'layout_name' => ['required', 'string', 'max:120'],
            'total_seats' => [
                'required',
                'integer',
                'between:1,600',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $cabinIds = array_map('intval', (array) request()->input('cabins', []));

                    if ($this->isFirstClassOnly($cabinIds) && (int) $value !== 15) {
                        $fail('A First Class layout must have exactly 15 seats.');
                    }
                },
            ],
            'cabins' => [
                'required',
                'array',
                'min:1',
                function (string $attribute, mixed $value, Closure $fail) use ($ignoreId): void {
                    $aircraftId = (int) request()->input('aircraft_id');
                    $cabinIds = array_map('intval', (array) $value);
                    $currentLayout = $ignoreId === null
                        ? null
                        : SeatLayout::query()->find($ignoreId);

                    if ($currentLayout !== null && (int) $currentLayout->aircraft_id === $aircraftId) {
                        $cabinIds = array_values(array_diff($cabinIds, $currentLayout->cabins));
                    }

                    if ($this->hasDuplicateCabinCombination($aircraftId, $cabinIds, $ignoreId)) {
                        $fail(self::DUPLICATE_LAYOUT_MESSAGE);
                    }
                },
            ],
            'cabins.*' => ['required', 'integer', Rule::in($this->repository->cabinOptions()->modelKeys())],
            'status' => ['required', Rule::in(['Active', 'Inactive'])],
        ];
    }

    public function ruleRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('seat_rules', 'name')->ignore(request()->route('rule'))],
            'seat_class_id' => ['required', 'integer', Rule::in($this->repository->cabinOptions()->modelKeys())],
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
            'layouts' => $query->orderBy('layout_name')->get()->map(fn ($layout) => $this->serializeLayout($layout)),
            'filters' => $filters,
            'airlines' => $this->repository->aircraftOptions()->pluck('airline')->filter()->unique('id')->values(),
            'aircraftTypes' => $this->repository->aircraftOptions()->pluck('model')->unique()->values(),
            'statuses' => ['Active', 'Inactive'],
        ];
    }

    public function layoutFormData(?int $id = null): array
    {
        return [
            'layout' => $id === null ? null : $this->layoutData($id),
            'aircraft' => $this->repository->aircraftOptions(),
            'cabins' => $this->repository->cabinOptions(),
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
                $layout->save();

                if ($aircraftChanged || $cabinsChanged) {
                    $this->syncCabinAssignments($layout, $oldAircraftId, $oldCabins);
                }

                if ($changedMap) $layout->seatMap()->updateOrCreate([], ['seat_map' => $this->buildSeatMap($layout->total_seats, $this->cabinLabels($layout->cabins))]);
                $layout->load('aircraft');
                $this->record('Updated seat layout', $layout->aircraft?->model ?? $oldAircraft, $oldName.' → '.$layout->layout_name, $layout);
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
        $layoutMap = $data['seat_map'];
        $isFirstClass = $this->isFirstClassOnlyLabels($data['cabins']);
        $isBusiness = $this->isBusinessOnlyLabels($data['cabins']);
        $map = $isFirstClass
            ? $this->normalizeFirstClassMap($layoutMap, true)
            : ($isBusiness
                ? $this->normalizeBusinessMap($layoutMap, true)
                : $layoutMap);
        $data['seat_map'] = $map;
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
            $map = array_map(
                fn ($seatType): string => $seatType === 'Unavailable'
                    ? ($data['cabins'][0] ?? 'Unavailable')
                    : $seatType,
                $map
            );
            $data['seat_map'] = $map;
        }

        $flightSeats = [];
        if ($selectedFlight !== null) {
            /** @var \Illuminate\Database\Eloquent\Collection<int, FlightSeat> $flightSeatRows */
            $flightSeatRows = $this->flightSeatQuery($selectedFlight->getKey())->get();

            foreach ($flightSeatRows as $flightSeat) {
                $seatNumber = $flightSeat->aircraftSeat?->seat_number;
                if (is_string($seatNumber)) {
                    $flightSeats[$seatNumber] = $flightSeat;
                }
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
            'seatRows' => $this->seatRowsForMap($layoutMap, $isFirstClass, $isBusiness),
            'seatColumns' => $isFirstClass
                ? ['A', 'B', 'C']
                : ($isBusiness
                    ? ['A', 'B', 'C', 'D']
                    : ['A', 'B', 'C', 'D', 'E', 'F']),
            'is_first_class' => $isFirstClass,
            'is_business_class' => $isBusiness,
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
        $map = $this->serializeLayout($layout)['seat_map'];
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

        $flightSeat = $this->flightSeatQuery($flight->getKey())
            ->whereHas('aircraftSeat', fn ($query) => $query
                ->where('seat_number', $seatNumber))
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

    public function saveMap(int $id, array $submitted, ?int $flightId = null): void
    {
        $layout = $this->repository->layouts()->findOrFail($id);
        $data = $this->serializeLayout($layout);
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

        $allowed = array_values(array_unique(array_merge($data['cabins'], self::TYPES)));
        $validated = Validator::make(['seat_map' => $submitted], [
            'seat_map' => ['required', 'array'], 'seat_map.*' => ['required', Rule::in($allowed)],
        ])->validate()['seat_map'];
        $expected = array_keys($data['seat_map']); $actual = array_keys($validated); sort($expected); sort($actual);
        if ($expected !== $actual) throw ValidationException::withMessages(['seat_map' => 'The submitted seat map does not match this layout.']);
        $this->assertProtectedSeatsUnchanged($layout, $data['seat_map'], $validated, $flightId);
        DB::transaction(function () use ($layout, $validated, $data, $flightId) {
            $layoutSeatMap = $data['seat_map'];
            if ($flightId !== null) {
                foreach ($validated as $seatNumber => $seatLabel) {
                    if ($seatLabel !== 'Unavailable') {
                        $layoutSeatMap[$seatNumber] = $seatLabel;
                    }
                }
            } else {
                $layoutSeatMap = $validated;
            }
            $layout->seatMap()->updateOrCreate([], ['seat_map' => $layoutSeatMap]);
            $this->syncMapToInventory($layout, $validated, $flightId);
            $this->record('Updated seat map', $layout->aircraft?->model, $layout->layout_name, $layout);
        });
    }

    private function assertProtectedSeatsUnchanged(
        SeatLayout $layout,
        array $existingMap,
        array $submitted,
        ?int $flightId
    ): void {
        $changedSeats = [];

        foreach ($submitted as $seatNumber => $seatLabel) {
            $existingLabel = $existingMap[$seatNumber] ?? null;
            $changed = $flightId === null
                ? $seatLabel !== $existingLabel
                : ($seatLabel === 'Unavailable'
                    ? $existingLabel !== 'Unavailable'
                    : $seatLabel !== $existingLabel);

            if ($changed) {
                $changedSeats[] = $seatNumber;
            }
        }

        if ($changedSeats === []) {
            return;
        }

        $protectedSeat = FlightSeat::query()
            ->whereHas('aircraftSeat', fn ($query) => $query
                ->where('aircraft_id', $layout->aircraft_id)
                ->whereIn('seat_number', $changedSeats))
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

        DB::transaction(function () use ($flightId, $availableStatus): void {
            $flightSeats = FlightSeat::query()
                ->where('flight_id', $flightId)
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
    private function syncMapToInventory(SeatLayout $layout, array $seatMap, ?int $flightId): void
    {
        $classes = MasterDataItem::query()->whereHas('category', fn ($q) => $q->where('key', 'seat-class'))
            ->get(['id', 'key', 'value', 'label']);
        $classesByLabel = $classes->flatMap(fn ($item) => collect([$item->key, $item->value, $item->label])
            ->filter()->mapWithKeys(fn ($label) => [mb_strtolower(trim($label)) => $item->id]));
        $exitRowType = MasterDataItem::query()->where('key', 'exit-row')
            ->whereHas('category', fn ($q) => $q->where('key', 'seat-type'))->value('id');
        $availableStatus = MasterDataItem::query()->where('key', 'available')
            ->whereHas('category', fn ($q) => $q->where('key', 'flight-seat-status'))->value('id');
        $blockedStatus = MasterDataItem::query()->where('key', 'blocked')
            ->whereHas('category', fn ($q) => $q->where('key', 'flight-seat-status'))->value('id');
        if (! $availableStatus || ! $blockedStatus) {
            throw ValidationException::withMessages(['seat_map' => 'Flight seat statuses are missing from master data.']);
        }

        foreach ($seatMap as $seatNumber => $seatLabel) {
            if ($seatLabel === 'Unavailable') continue;
            preg_match('/^(\d+)([A-Z]+)$/', (string) $seatNumber, $parts);
            $row = (int) ($parts[1] ?? 0);
            $column = $parts[2] ?? '';
            $aircraftSeat = AircraftSeat::query()->firstOrNew([
                'aircraft_id' => $layout->aircraft_id, 'seat_number' => $seatNumber,
            ]);
            $classId = $classesByLabel[mb_strtolower(trim($seatLabel))] ?? $aircraftSeat->seat_class_id ?? $layout->cabins[0] ?? null;
            if (! $classId) throw ValidationException::withMessages(['seat_map' => "Seat {$seatNumber} has no cabin class."]);
            if ($aircraftSeat->exists && (int) $aircraftSeat->seat_class_id !== (int) $classId) {
                $protectedInventory = $aircraftSeat->flightSeats()
                    ->where(fn ($q) => $q->whereHas('bookingSeats')
                        ->orWhereHas('seatHold', fn ($hold) => $hold->where('expires_at', '>', now())));
                if ($flightId !== null) {
                    $protectedInventory->where('flight_id', $flightId);
                }
                $hasProtectedInventory = $protectedInventory->exists();
                if ($hasProtectedInventory) {
                    throw ValidationException::withMessages(['seat_map' => "Seat {$seatNumber} has bookings or an active hold and its cabin cannot be changed."]);
                }
            }
            $aircraftSeat->fill([
                'seat_class_id' => $classId, 'row_number' => $row, 'seat_column' => $column,
                'seat_type_id' => $seatLabel === 'Exit Row' ? ($exitRowType ?? $aircraftSeat->seat_type_id) : $aircraftSeat->seat_type_id,
                'is_active' => true,
            ])->save();

            if ($flightId !== null) {
                $flightSeat = FlightSeat::query()->firstOrNew([
                    'flight_id' => $flightId, 'aircraft_seat_id' => $aircraftSeat->id,
                ]);
                if (! $flightSeat->exists) $flightSeat->status_id = $availableStatus;
                elseif (
                    (int) $flightSeat->status_id === (int) $blockedStatus
                    && ! $flightSeat->bookingSeats()->exists()
                    && ! $flightSeat->seatHold()->where('expires_at', '>', now())->exists()
                ) {
                    $flightSeat->status_id = $availableStatus;
                }
                $flightSeat->save();
            }
        }

        foreach ($seatMap as $seatNumber => $seatLabel) {
            if ($seatLabel !== 'Unavailable') continue;
            $aircraftSeat = AircraftSeat::query()->where('aircraft_id', $layout->aircraft_id)
                ->where('seat_number', $seatNumber)->first();
            if (! $aircraftSeat) continue;
            if ($flightId === null) continue;
            $flightSeat = $aircraftSeat->flightSeats()
                ->where('flight_id', $flightId)
                ->withCount('bookingSeats')
                ->first();
            if ($flightSeat !== null) {
                if ($flightSeat->booking_seats_count > 0 || $flightSeat->seatHold()->where('expires_at', '>', now())->exists()) {
                    throw ValidationException::withMessages(['seat_map' => "Seat {$seatNumber} is booked or held and cannot be made unavailable."]);
                }
                $flightSeat->update(['status_id' => $blockedStatus]);
            }
        }
    }

    public function deleteLayout(int $id): void
    {
        DB::transaction(function () use ($id) {
            $layout = $this->repository->layouts()->findOrFail($id);
            $this->record('Deleted seat layout', $layout->aircraft?->model, $layout->layout_name, $layout);
            $layout->delete();
        });
    }

    public function rules(): array
    {
        return $this->repository->rules()->get()->map(fn ($rule) => $this->serializeRule($rule))->all();
    }

    public function ruleFormData(?int $id = null): array
    {
        return [
            'rule' => $id === null ? null : $this->serializeRule($this->repository->rules()->findOrFail($id)),
            'cabins' => $this->repository->cabinOptions(),
            'ruleTypes' => ['Allow', 'Restrict'], 'conditions' => self::CONDITIONS,
        ];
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
        $isFirstClass = $this->isFirstClassOnly($cabins);

        return [
            'aircraft_id' => (int) $data['aircraft_id'], 'layout_name' => trim($data['layout_name']),
            'total_seats' => $isFirstClass ? 15 : (int) $data['total_seats'], 'cabins' => $cabins,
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
        $isFirstClass = $this->isFirstClassOnlyLabels($cabins);
        $isBusiness = $this->isBusinessOnlyLabels($cabins);
        $seatMap = $layout->seatMap?->seat_map ?? $this->buildSeatMap($layout->total_seats, $cabins);

        if ($isFirstClass) {
            $seatMap = $this->normalizeFirstClassMap($seatMap, true);
        } elseif ($isBusiness) {
            $seatMap = $this->normalizeBusinessMap($seatMap, true);
        }

        return [
            'id' => $layout->id, 'aircraft_id' => $layout->aircraft_id, 'airline' => $layout->aircraft?->airline?->name ?? '—',
            'aircraft_type' => $layout->aircraft?->model ?? '—', 'aircraft_code' => $layout->aircraft?->aircraft_code ?? '—',
            'layout_name' => $layout->layout_name,
            'total_seats' => $isFirstClass ? 15 : ($isBusiness ? 20 : $layout->total_seats),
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
        $palette = [
            'economy' => ['background' => 'linear-gradient(145deg, #60a5fa, #2563eb)', 'color' => '#ffffff'],
            'premium-economy' => ['background' => 'linear-gradient(145deg, #67e8f9, #0891b2)', 'color' => '#083344'],
            'business' => ['background' => 'linear-gradient(145deg, #a78bfa, #6d28d9)', 'color' => '#ffffff'],
            'first' => ['background' => 'linear-gradient(145deg, #fcd34d, #f59e0b)', 'color' => '#451a03'],
        ];
        $colors = [];
        $cabins = MasterDataItem::query()
            ->whereIn('id', $cabinIds)
            ->whereHas('category', fn ($query) => $query->where('key', 'seat-class'))
            ->get(['id', 'key', 'value', 'label']);

        foreach ($cabins as $cabin) {
            $color = $palette[$cabin->key] ?? ['background' => 'linear-gradient(145deg, #94a3b8, #475569)', 'color' => '#ffffff'];
            foreach (array_unique([$cabin->label, $cabin->value]) as $name) {
                if (is_string($name) && $name !== '') {
                    $colors[$name] = $color;
                }
            }
        }

        $colors['Unavailable'] = ['background' => 'linear-gradient(145deg, #e2e8f0, #94a3b8)', 'color' => '#334155'];
        $colors['Exit Row'] = ['background' => 'linear-gradient(145deg, #fb7185, #dc2626)', 'color' => '#ffffff'];

        return $colors;
    }

    private function buildSeatMap(int $total, array $cabins): array
    {
        if ($this->isFirstClassOnlyLabels($cabins)) {
            $map = [];

            foreach (range(1, 5) as $row) {
                foreach (['A', 'B', 'C'] as $column) {
                    $map[$row.$column] = 'First Class';
                }
            }

            return $map;
        }

        if ($this->isBusinessOnlyLabels($cabins)) {
            $map = [];

            foreach (range(1, 5) as $row) {
                foreach (['A', 'B', 'C', 'D'] as $column) {
                    $map[$row.$column] = 'Business Class';
                }
            }

            return $map;
        }

        $map = []; $columns = ['A', 'B', 'C', 'D', 'E', 'F'];
        for ($i = 0; $i < $total; $i++) {
            $row = intdiv($i, 6) + 1; $column = $columns[$i % 6];
            $type = in_array('Economy', $cabins, true) ? 'Economy' : ($cabins[0] ?? 'Unavailable');
            if ($row === 1 && in_array('First Class', $cabins, true)) $type = 'First Class';
            elseif ($row <= 5 && in_array('Business', $cabins, true)) $type = 'Business';
            $map[$row.$column] = $type;
        }
        return $map;
    }

    private function normalizeFirstClassMap(array $map, bool $isFirstClass): array
    {
        if (! $isFirstClass) {
            return $map;
        }

        $baseMap = $this->buildSeatMap(15, ['First Class']);
        $normalized = array_replace(
            $baseMap,
            array_intersect_key($map, $baseMap)
        );

        return $normalized;
    }

    private function normalizeBusinessMap(array $map, bool $isBusiness): array
    {
        if (! $isBusiness) {
            return $map;
        }

        $baseMap = $this->buildSeatMap(20, ['Business']);

        return array_replace(
            $baseMap,
            array_intersect_key($map, $baseMap)
        );
    }

    private function seatRowsForMap(array $map, bool $isFirstClass, bool $isBusiness): array
    {
        if ($isBusiness) {
            return array_chunk(array_keys($map), 4);
        }

        if (! $isFirstClass) {
            return array_chunk(array_keys($map), 6);
        }

        $rows = [];

        foreach (range(1, 5) as $row) {
            $rows[] = [
                $row.'A',
                $row.'B',
                $row.'C',
            ];
        }

        return $rows;
    }

    private function isFirstClassOnly(array $cabinIds): bool
    {
        if (count($cabinIds) !== 1) {
            return false;
        }

        return $this->isFirstClassOnlyLabels($this->cabinLabels($cabinIds));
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
