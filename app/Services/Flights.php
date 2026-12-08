<?php

namespace App\Services;

use App\Contracts\FlightInterface;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Airline;
use App\Models\Flight;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class Flights extends Common
{
    public function __construct(FlightInterface $flights)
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

    public function create(array $data): Model
    {
        $this->validateFlightReferences($data);

        return parent::create($data);
    }

    public function update(int $id, array $data): Model
    {
        $this->validateFlightReferences($data);

        return parent::update($id, $data);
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
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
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

    private function validateFlightReferences(array $data): void
    {
        $matchesAirline = Aircraft::query()
            ->whereKey($data['aircraft_id'])
            ->where('airline_id', $data['airline_id'])
            ->exists();

        if (! $matchesAirline) {
            throw ValidationException::withMessages([
                'aircraft_id' => 'The selected aircraft must belong to the selected airline.',
            ]);
        }

        $isFlightStatus = MasterDataItem::query()
            ->whereKey($data['status_id'])
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->exists();

        if (! $isFlightStatus) {
            throw ValidationException::withMessages([
                'status_id' => 'The selected item must be a flight status.',
            ]);
        }
    }
}
