<?php

namespace App\Services;

use App\Contracts\FlightInterface;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Airline;
use App\Models\Flight;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Flights extends Common
{
    public function __construct(
        private FlightInterface $flights,
        private SeatManagement $seatManagement
    )
    {
        parent::__construct($flights);
    }

    public function allByRole(?string $role = null)
    {
        $flights = parent::allByRole($role);

        $flights->getCollection()->each(
            fn (Flight $flight): Flight => $this->addDuration($flight)
        );

        return $flights;
    }

    public function findById(int $id): Flight
    {
        return $this->addDuration(parent::findById($id));
    }

    public function searchCustomerFlights(
        string $from,
        string $to,
        string $date,
        string $seatClassKey,
        int $requiredSeats,
        ?string $airlineCode,
        string $sort
    ): Collection {
        $flights = $this->flights->searchCustomerFlights([
            'from' => $from,
            'to' => $to,
            'departure_window' => [
                Carbon::parse($date)->startOfDay(),
                Carbon::parse($date)->endOfDay(),
            ],
            'seat_class_key' => $seatClassKey,
            'required_seats' => $requiredSeats,
            'airline_code' => $airlineCode,
            'sort' => $sort,
        ]);

        return $flights->each(function (Flight $flight) use ($requiredSeats): void {
            $this->addDuration($flight);
            $flight->setAttribute(
                'is_bookable',
                (int) $flight->getAttribute('available_seats_count') >= $requiredSeats
                    && $flight->fares->isNotEmpty()
            );
        })->values();
    }

    public function selectedCustomerFlights(array $criteria, bool $requireBookable = true): array
    {
        $seatedPassengers = (int) $criteria['adults'] + (int) $criteria['children'];
        $airlineCode = ($criteria['airline'] ?? 'all') === 'all'
            ? null
            : $criteria['airline'];

        $outboundFlight = $this->searchCustomerFlights(
            $criteria['from'],
            $criteria['to'],
            $criteria['depart_date'],
            $criteria['cabin'],
            $seatedPassengers,
            $airlineCode,
            $criteria['sort'] ?? 'price'
        )->firstWhere('id', (int) $criteria['outbound_flight_id']);

        if (! $outboundFlight || ($requireBookable && ! $outboundFlight->is_bookable)) {
            throw ValidationException::withMessages([
                'outbound_flight_id' => 'The selected departure flight is no longer available for booking.',
            ]);
        }

        $selected = ['outbound' => $outboundFlight];

        if (($criteria['trip_type'] ?? 'one_way') === 'round_trip' && ! empty($criteria['return_flight_id'])) {
            $returnFlight = $this->searchCustomerFlights(
                $criteria['to'],
                $criteria['from'],
                $criteria['return_date'],
                $criteria['cabin'],
                $seatedPassengers,
                $airlineCode,
                $criteria['sort'] ?? 'price'
            )->firstWhere('id', (int) $criteria['return_flight_id']);

            if (! $returnFlight || ($requireBookable && ! $returnFlight->is_bookable)) {
                throw ValidationException::withMessages([
                    'return_flight_id' => 'The selected return flight is no longer available for booking.',
                ]);
            }

            $outboundFare = $outboundFlight->fares->first();
            $returnFare = $returnFlight->fares->first();

            if ((int) $outboundFare->currency_id !== (int) $returnFare->currency_id) {
                throw ValidationException::withMessages([
                    'return_flight_id' => 'Outbound and return fares must use the same currency.',
                ]);
            }

            $selected['return'] = $returnFlight;
        }

        return $selected;
    }

    public function create(array $data): Model
    {
        $hasReturnFlight = (bool) ($data['has_return_flight'] ?? false);
        unset($data['has_return_flight']);

        if (! $hasReturnFlight) {
            $this->validateFlightReferences($data);

            return DB::transaction(function () use ($data): Model {
                $flight = parent::create($data);
                $this->seatManagement->generateInventoryForAircraft(
                    (int) $flight->getAttribute('aircraft_id'),
                    (int) $flight->getKey()
                );

                return $flight;
            });
        }

        $returnFlight = [
            'airline_id' => $data['airline_id'],
            'aircraft_id' => $data['return_aircraft_id'],
            'departure_airport_id' => $data['arrival_airport_id'],
            'arrival_airport_id' => $data['departure_airport_id'],
            'status_id' => $data['return_status_id'],
            'flight_number' => $data['return_flight_number'],
            'departure_datetime' => $data['return_departure_datetime'],
            'arrival_datetime' => $data['return_arrival_datetime'],
        ];
        unset(
            $data['return_flight_number'],
            $data['return_aircraft_id'],
            $data['return_status_id'],
            $data['return_departure_datetime'],
            $data['return_arrival_datetime']
        );

        $this->validateFlightReferences($data);
        $this->validateFlightReferences($returnFlight, 'return_');

        return DB::transaction(function () use ($data, $returnFlight): Model {
            $outboundFlight = parent::create($data);
            $return = parent::create($returnFlight);
            $this->seatManagement->generateInventoryForAircraft(
                (int) $outboundFlight->getAttribute('aircraft_id'),
                (int) $outboundFlight->getKey()
            );
            $this->seatManagement->generateInventoryForAircraft(
                (int) $return->getAttribute('aircraft_id'),
                (int) $return->getKey()
            );

            return $outboundFlight;
        });
    }

    public function update(int $id, array $data): Model
    {
        $this->validateFlightReferences($data);

        return DB::transaction(function () use ($id, $data): Model {
            $flight = Flight::query()->lockForUpdate()->findOrFail($id);
            if (
                (int) $data['aircraft_id'] !== (int) $flight->aircraft_id
                && $flight->flightSeats()->exists()
            ) {
                throw ValidationException::withMessages([
                    'aircraft_id' => 'The aircraft cannot be changed after seat inventory has been generated.',
                ]);
            }

            $updated = parent::update($id, $data);
            $this->seatManagement->generateInventoryForAircraft(
                (int) $updated->getAttribute('aircraft_id'),
                (int) $updated->getKey()
            );

            return $updated;
        });
    }

    public function getFormData(?Flight $flight = null): array
    {
        $isActiveStatus = static fn ($query) => $query
            ->where('key', 'active')
            ->whereHas('category', fn ($category) => $category->where('key', 'status'));

        $airlines = Airline::query()
            ->where(function ($query) use ($flight, $isActiveStatus) {
                $query->whereHas('status', $isActiveStatus);

                if ($flight) {
                    $query->orWhere('id', $flight->airline_id);
                }
            })
            ->orderBy('name')
            ->get(['id', 'name', 'airline_code']);

        $aircraft = Aircraft::query()
            ->where(function ($query) use ($flight, $isActiveStatus) {
                $query->whereHas('status', $isActiveStatus);

                if ($flight) {
                    $query->orWhere('id', $flight->aircraft_id);
                }
            })
            ->orderBy('model')
            ->get(['id', 'airline_id', 'aircraft_code', 'model']);

        $airports = Airport::query()
            ->where(function ($query) use ($flight, $isActiveStatus) {
                $query->whereHas('status', $isActiveStatus);

                if ($flight) {
                    $query->orWhereIn('id', [
                        $flight->departure_airport_id,
                        $flight->arrival_airport_id,
                    ]);
                }
            })
            ->orderBy('name')
            ->get(['id', 'airport_code', 'name']);

        $statuses = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'flight-status'))
            ->where(function ($query) use ($flight) {
                $query->where('is_active', true);

                if ($flight) {
                    $query->orWhere('id', $flight->status_id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);

        return compact('airlines', 'aircraft', 'airports', 'statuses');
    }

    private function addDuration(Flight $flight): Flight
    {
        $durationMinutes = (int) $flight->departure_datetime->diffInMinutes(
            $flight->arrival_datetime
        );

        $flight->setAttribute('duration_minutes', $durationMinutes);
        $flight->setAttribute(
            'duration_label',
            \sprintf('%dh %02dm', intdiv($durationMinutes, 60), $durationMinutes % 60)
        );

        return $flight;
    }

    private function validateFlightReferences(array $data, string $fieldPrefix = ''): void
    {
        $matchesAirline = Aircraft::query()
            ->whereKey($data['aircraft_id'])
            ->where('airline_id', $data['airline_id'])
            ->exists();

        if (! $matchesAirline) {
            throw ValidationException::withMessages([
                $fieldPrefix.'aircraft_id' => 'The selected aircraft must belong to the selected airline.',
            ]);
        }

        $isFlightStatus = MasterDataItem::query()
            ->whereKey($data['status_id'])
            ->whereHas('category', fn ($query) => $query->where('key', 'flight-status'))
            ->exists();

        if (! $isFlightStatus) {
            throw ValidationException::withMessages([
                $fieldPrefix.'status_id' => 'The selected item must be a flight status.',
            ]);
        }
    }
}
