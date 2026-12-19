<?php

namespace App\Services;

use App\Contracts\AircraftSeatInterface;
use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\FlightSeat;
use Illuminate\Support\Facades\DB;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class AircraftSeats extends Common
{
    public function __construct(
        AircraftSeatInterface $aircraftSeats,
        private SeatManagement $seatManagement
    )
    {
        parent::__construct($aircraftSeats);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'aircraft:id,airline_id,aircraft_code,model',
            'aircraft.airline:id,name,airline_code',
            'seatClass:id,value,label',
            'seatType:id,value,label',
        ])->withCount('flightSeats');
        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'aircraft_id' => ['nullable', 'integer', 'exists:aircraft,id'],
            'seat_class_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->where('seat_number', 'like', "%{$search}%")
                    ->orWhereHas('aircraft', function (Builder $aircraftQuery) use ($search): void {
                        $aircraftQuery->where('aircraft_code', 'like', "%{$search}%")
                            ->orWhere('model', 'like', "%{$search}%")
                            ->orWhereHas('airline', fn (Builder $airlineQuery) => $airlineQuery
                                ->where('name', 'like', "%{$search}%"));
                    })
                    ->orWhereHas('seatClass', fn (Builder $classQuery) => $classQuery
                        ->where('value', 'like', "%{$search}%"));
            });
        }

        foreach (['aircraft_id', 'seat_class_id', 'is_active'] as $filter) {
            if (array_key_exists($filter, $filters) && $filters[$filter] !== '') {
                $query->where($filter, $filters[$filter]);
            }
        }

        return $query->orderBy('aircraft_id')
            ->orderBy('row_number')
            ->orderBy('seat_column')
            ->orderBy('seat_number')
            ->paginate(15)
            ->withQueryString();
    }

    public function getIndexData(): array
    {
        return $this->getFormData();
    }

    public function getFormData(?AircraftSeat $aircraftSeat = null): array
    {
        $aircraft = Aircraft::query()
            ->where(function ($query) use ($aircraftSeat) {
                $query->whereHas('status', fn ($status) => $status
                    ->where('key', 'active')
                    ->whereHas('category', fn ($category) => $category->where('key', 'status')));

                if ($aircraftSeat) {
                    $query->orWhere('id', $aircraftSeat->aircraft_id);
                }
            })
            ->with('airline:id,name,airline_code')
            ->orderBy('model')
            ->get(['id', 'airline_id', 'aircraft_code', 'model']);

        $seatClasses = $this->masterDataOptions('seat-class', $aircraftSeat?->seat_class_id);
        $seatTypes = $this->masterDataOptions('seat-type', $aircraftSeat?->seat_type_id);

        return compact('aircraft', 'seatClasses', 'seatTypes');
    }

    public function create(array $data): Model
    {
        $this->validateSeatReferences($data);

        return DB::transaction(function () use ($data): Model {
            $seat = parent::create($this->normalizeSeatData($data));
            $this->seatManagement->generateInventoryForAircraft((int) $seat->getAttribute('aircraft_id'));

            return $seat;
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Model {
            $this->validateSeatReferences($data, $id);
            $seat = AircraftSeat::query()->lockForUpdate()->findOrFail($id);
            $newAircraftId = (int) $data['aircraft_id'];
            $newClassId = (int) $data['seat_class_id'];

            if (
                $newAircraftId !== (int) $seat->aircraft_id
                && $seat->flightSeats()->exists()
            ) {
                throw ValidationException::withMessages([
                    'aircraft_id' => 'An aircraft seat assigned to flights cannot be moved to another aircraft.',
                ]);
            }

            if (
                $newClassId !== (int) $seat->seat_class_id
                && FlightSeat::query()
                    ->where('aircraft_seat_id', $seat->getKey())
                    ->where(function ($query): void {
                        $query->whereHas('bookingSeats')
                            ->orWhereHas('seatHold', fn (Builder $hold) => $hold->where('expires_at', '>', now()))
                            ->orWhereHas('status', fn (Builder $status) => $status
                                ->whereIn('key', ['held', 'booked'])
                                ->whereHas('category', fn (Builder $category) => $category
                                    ->where('key', 'flight-seat-status')));
                    })->exists()
            ) {
                throw ValidationException::withMessages([
                    'seat_class_id' => 'The cabin class cannot be changed while this seat is booked or held.',
                ]);
            }

            $updated = parent::update($id, $this->normalizeSeatData($data));
            $this->seatManagement->generateInventoryForAircraft($newAircraftId);

            return $updated;
        });
    }

    public function findById(int $id): AircraftSeat
    {
        $aircraftSeat = parent::findById($id);
        $aircraftSeat->setAttribute(
            'flight_assignment_count',
            $aircraftSeat->flightSeats()->count()
        );

        return $aircraftSeat;
    }

    public function delete(int $id): bool
    {
        $aircraftSeat = $this->repository->findById($id);

        if ($aircraftSeat->flightSeats()->exists()) {
            throw ValidationException::withMessages([
                'aircraft_seat' => 'This seat is assigned to one or more flights and cannot be deleted.',
            ]);
        }

        return parent::delete($id);
    }

    private function masterDataOptions(string $categoryKey, ?int $selectedId)
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', $categoryKey))
            ->where(function ($query) use ($selectedId) {
                $query->where('is_active', true);

                if ($selectedId !== null) {
                    $query->orWhere('id', $selectedId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function normalizeSeatData(array $data): array
    {
        $data['seat_number'] = mb_strtoupper(trim($data['seat_number']), 'UTF-8');

        if (preg_match('/^([1-9]\d*)([A-Z]+)$/', $data['seat_number'], $matches) === 1) {
            $data['row_number'] = (int) $matches[1];
            $data['seat_column'] = $matches[2];
        } else {
            $data['row_number'] = isset($data['row_number']) && $data['row_number'] !== ''
                ? (int) $data['row_number']
                : null;
            $data['seat_column'] = isset($data['seat_column']) && $data['seat_column'] !== ''
                ? mb_strtoupper(trim($data['seat_column']), 'UTF-8')
                : null;
        }

        $data['seat_type_id'] = ($data['seat_type_id'] ?? '') === ''
            ? null
            : (int) $data['seat_type_id'];
        $data['is_active'] = filter_var($data['is_active'] ?? true, FILTER_VALIDATE_BOOLEAN);

        return $data;
    }

    private function validateSeatReferences(array $data, ?int $aircraftSeatId = null): void
    {
        if (! Aircraft::query()->whereKey($data['aircraft_id'])->exists()) {
            throw ValidationException::withMessages([
                'aircraft_id' => 'The selected aircraft is not available.',
            ]);
        }

        $normalizedSeatNumber = mb_strtoupper(trim($data['seat_number']), 'UTF-8');
        $duplicateSeat = AircraftSeat::query()
            ->where('aircraft_id', $data['aircraft_id'])
            ->where('seat_class_id', $data['seat_class_id'])
            ->where('seat_number', $normalizedSeatNumber)
            ->when($aircraftSeatId !== null, fn ($query) => $query->where('id', '!=', $aircraftSeatId))
            ->exists();

        if ($duplicateSeat) {
            throw ValidationException::withMessages([
                'seat_number' => 'This seat number is already assigned to this cabin on the selected aircraft.',
            ]);
        }

        $categories = ['seat_class_id' => 'seat-class'];

        if (! empty($data['seat_type_id'])) {
            $categories['seat_type_id'] = 'seat-type';
        }

        foreach ($categories as $field => $categoryKey) {
            $isValidItem = MasterDataItem::query()
                ->whereKey($data[$field])
                ->whereHas('category', fn ($query) => $query->where('key', $categoryKey))
                ->exists();

            if (! $isValidItem) {
                throw ValidationException::withMessages([
                    $field => "The selected item must belong to the {$categoryKey} category.",
                ]);
            }
        }

        if (isset($data['row_number']) && $data['row_number'] !== '' && (int) $data['row_number'] < 1) {
            throw ValidationException::withMessages([
                'row_number' => 'The row number must be greater than zero.',
            ]);
        }
    }
}
