<?php

namespace App\Services;

use App\Contracts\FlightSeatInterface;
use App\Models\AircraftSeat;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FlightSeats extends Common
{
    public function __construct(FlightSeatInterface $flightSeats)
    {
        parent::__construct($flightSeats);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'flight:id,airline_id,aircraft_id,departure_airport_id,arrival_airport_id,flight_number,departure_datetime',
            'flight.airline:id,name,airline_code',
            'flight.aircraft:id,aircraft_code,model',
            'flight.departureAirport:id,airport_code,name',
            'flight.arrivalAirport:id,airport_code,name',
            'aircraftSeat:id,aircraft_id,seat_class_id,seat_number',
            'aircraftSeat.aircraft:id,aircraft_code,model',
            'aircraftSeat.seatClass:id,value,label',
            'status:id,value,label,key,master_data_category_id',
            'seatHold:id,flight_seat_id,expires_at',
        ])->withCount('bookingSeats');

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'flight_id' => ['nullable', 'integer', 'exists:flights,id'],
            'status_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->whereHas('flight', fn (Builder $flightQuery) => $flightQuery
                    ->where('flight_number', 'like', "%{$search}%"))
                    ->orWhereHas('aircraftSeat', fn (Builder $seatQuery) => $seatQuery
                        ->where('seat_number', 'like', "%{$search}%"))
                    ->orWhereHas('flight.airline', fn (Builder $airlineQuery) => $airlineQuery
                        ->where('name', 'like', "%{$search}%"));
            });
        }

        foreach (['flight_id', 'status_id'] as $filter) {
            if (isset($filters[$filter]) && $filters[$filter] !== '') {
                $query->where($filter, $filters[$filter]);
            }
        }

        $flightSeats = $query
            ->orderByDesc('flight_id')
            ->orderBy('aircraft_seat_id')
            ->paginate(15)
            ->withQueryString();

        foreach ($flightSeats as $flightSeat) {
            $this->addCalculatedState($flightSeat);
        }

        return $flightSeats;
    }

    public function getIndexData(): array
    {
        return [
            'flights' => $this->flightOptions(),
            'statuses' => $this->statusOptions(),
        ];
    }

    public function getFormData(?FlightSeat $flightSeat = null): array
    {
        return [
            'flights' => $this->flightOptions(),
            'aircraftSeats' => $this->aircraftSeatOptions($flightSeat),
            'statuses' => $this->statusOptions($flightSeat?->status_id, true),
        ];
    }

    public function create(array $data): Model
    {
        $this->validateReferences($data);

        $availableStatusId = MasterDataItem::query()
            ->where('key', 'available')
            ->where('is_active', true)
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'flight-seat-status'))
            ->value('id');

        if (! $availableStatusId) {
            throw ValidationException::withMessages([
                'status_id' => 'The available flight seat status is missing.',
            ]);
        }

        $data['status_id'] = $availableStatusId;

        return parent::create($data);
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Model {
            /** @var FlightSeat $flightSeat */
            $flightSeat = $this->repository->query()->lockForUpdate()->findOrFail($id);
            $this->validateReferences($data, $flightSeat);
            $existingHold = $flightSeat->seatHold()->lockForUpdate()->first();
            $assignmentChanged = false;

            foreach (['flight_id', 'aircraft_seat_id', 'status_id'] as $field) {
                $assignmentChanged = $assignmentChanged
                    || (int) $data[$field] !== (int) $flightSeat->{$field};
            }

            if ($existingHold && ! $existingHold->expires_at->isFuture() && $assignmentChanged) {
                $existingHold->delete();
            }

            return parent::update($id, $data);
        });
    }

    public function findById(int $id): FlightSeat
    {
        $flightSeat = parent::findById($id);
        $flightSeat->load([
            'flight.airline',
            'flight.aircraft',
            'flight.departureAirport',
            'flight.arrivalAirport',
            'aircraftSeat.aircraft',
            'aircraftSeat.seatClass',
            'status',
            'seatHold',
        ]);
        $flightSeat->loadCount('bookingSeats');

        return $this->addCalculatedState($flightSeat);
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            /** @var FlightSeat $flightSeat */
            $flightSeat = $this->repository->query()->lockForUpdate()->findOrFail($id);
            $existingHold = $flightSeat->seatHold()->lockForUpdate()->first();

            if (
                $flightSeat->bookingSeats()->exists()
                || $existingHold && $existingHold->expires_at->isFuture()
            ) {
                throw ValidationException::withMessages([
                    'flight_seat' => 'This flight seat has booking or active hold records and cannot be deleted.',
                ]);
            }

            $existingHold?->delete();

            return parent::delete($id);
        });
    }

    private function flightOptions()
    {
        return Flight::query()
            ->with([
                'airline:id,name,airline_code',
                'aircraft:id,aircraft_code,model',
                'departureAirport:id,airport_code,name',
                'arrivalAirport:id,airport_code,name',
            ])
            ->orderByDesc('departure_datetime')
            ->get([
                'id',
                'airline_id',
                'aircraft_id',
                'departure_airport_id',
                'arrival_airport_id',
                'flight_number',
                'departure_datetime',
            ]);
    }

    private function aircraftSeatOptions(?FlightSeat $flightSeat = null)
    {
        return AircraftSeat::query()
            ->where(function (Builder $query) use ($flightSeat): void {
                $query->where('is_active', true);

                if ($flightSeat) {
                    $query->orWhere('id', $flightSeat->aircraft_seat_id);
                }
            })
            ->with([
                'aircraft:id,aircraft_code,model',
                'seatClass:id,value,label',
            ])
            ->orderBy('aircraft_id')
            ->orderBy('row_number')
            ->orderBy('seat_column')
            ->orderBy('seat_number')
            ->get(['id', 'aircraft_id', 'seat_class_id', 'seat_number', 'is_active']);
    }

    private function statusOptions(?int $selectedId = null, bool $forForm = false)
    {
        return MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'flight-seat-status'))
            ->where(function (Builder $query) use ($selectedId, $forForm): void {
                if ($forForm) {
                    $query->where('is_active', true)
                        ->whereIn('key', ['available', 'blocked']);
                } else {
                    $query->where('is_active', true);
                }

                if ($selectedId !== null) {
                    $query->orWhere('id', $selectedId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function validateReferences(array $data, ?FlightSeat $current = null): void
    {
        $flight = Flight::query()->find($data['flight_id']);

        if (! $flight) {
            throw ValidationException::withMessages([
                'flight_id' => 'The selected flight is not available.',
            ]);
        }

        $aircraftSeat = AircraftSeat::query()->find($data['aircraft_seat_id']);

        if (! $aircraftSeat) {
            throw ValidationException::withMessages([
                'aircraft_seat_id' => 'The selected aircraft seat is not available.',
            ]);
        }

        $isCurrentAssignment = $current
            && (int) $current->flight_id === (int) $flight->id
            && (int) $current->aircraft_seat_id === (int) $aircraftSeat->id;

        if (! $aircraftSeat->is_active && ! $isCurrentAssignment) {
            throw ValidationException::withMessages([
                'aircraft_seat_id' => 'Only active aircraft seats can be assigned to a flight.',
            ]);
        }

        if ((int) $aircraftSeat->aircraft_id !== (int) $flight->aircraft_id) {
            throw ValidationException::withMessages([
                'aircraft_seat_id' => 'The selected seat must belong to the aircraft assigned to this flight.',
            ]);
        }

        $status = MasterDataItem::query()
            ->whereKey($data['status_id'])
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'flight-seat-status'))
            ->first();

        if (! $status) {
            throw ValidationException::withMessages([
                'status_id' => 'The selected item must be a flight seat status.',
            ]);
        }

        $isExistingStatus = $current && (int) $current->status_id === (int) $status->id;

        if ((! $status->is_active || ! in_array($status->key, ['available', 'blocked'], true))
            && ! $isExistingStatus) {
            throw ValidationException::withMessages([
                'status_id' => 'Only active available or blocked statuses can be assigned here.',
            ]);
        }

        $hasActiveHold = $current
            && $current->seatHold()->where('expires_at', '>', now())->exists();

        if ($current && ($current->bookingSeats()->exists() || $hasActiveHold)) {
            foreach (['flight_id', 'aircraft_seat_id', 'status_id'] as $field) {
                if ((int) $data[$field] !== (int) $current->{$field}) {
                    throw ValidationException::withMessages([
                        $field => 'This assignment cannot be changed while booking or hold records exist.',
                    ]);
                }
            }
        }
    }

    private function addCalculatedState(FlightSeat $flightSeat): FlightSeat
    {
        if (! $flightSeat->relationLoaded('seatHold')) {
            $flightSeat->load('seatHold');
        }

        $hold = $flightSeat->seatHold;
        $flightSeat->setAttribute(
            'has_active_hold',
            $hold !== null && $hold->expires_at->isFuture()
        );
        $flightSeat->setAttribute('has_seat_hold_record', $hold !== null);

        return $flightSeat;
    }
}
