<?php

namespace App\Services;

use App\Contracts\FareInterface;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\ValidationException;

class Fares extends Common
{
    public function __construct(FareInterface $fares)
    {
        parent::__construct($fares);
    }

    public function create(array $data): Model
    {
        $this->validateFareReferences($data);
        $data['is_promotional'] = (bool) ($data['is_promotional'] ?? false);
        $data['cabin_baggage_kg'] = $data['cabin_baggage_kg'] ?? 7;
        $data['checked_baggage_kg'] = $data['checked_baggage_kg'] ?? 20;

        return parent::create($this->calculateTotal($data));
    }

    public function update(int $id, array $data): Model
    {
        $this->validateFareReferences($data);

        return parent::update($id, $this->calculateTotal($data));
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'flight:id,airline_id,departure_airport_id,arrival_airport_id,flight_number,departure_datetime',
            'flight.airline:id,name,airline_code',
            'flight.departureAirport:id,airport_code,name',
            'flight.arrivalAirport:id,airport_code,name',
            'seatClass:id,value,label',
            'currency:id,value,label',
        ]);
        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'flight_id' => ['nullable', 'integer', 'exists:flights,id'],
            'seat_class_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'currency_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->whereHas('flight', function (Builder $flightQuery) use ($search): void {
                    $flightQuery->where('flight_number', 'like', "%{$search}%")
                        ->orWhereHas('airline', fn (Builder $airlineQuery) => $airlineQuery
                            ->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('departureAirport', fn (Builder $airportQuery) => $airportQuery
                            ->where('airport_code', 'like', "%{$search}%"))
                        ->orWhereHas('arrivalAirport', fn (Builder $airportQuery) => $airportQuery
                            ->where('airport_code', 'like', "%{$search}%"));
                })->orWhereHas('seatClass', fn (Builder $classQuery) => $classQuery
                    ->where('value', 'like', "%{$search}%"));
            });
        }

        foreach (['flight_id', 'seat_class_id', 'currency_id', 'is_active'] as $filter) {
            if (array_key_exists($filter, $filters) && $filters[$filter] !== '') {
                $query->where($filter, $filters[$filter]);
            }
        }

        return $query->orderByDesc('id')->paginate(10)->withQueryString();
    }

    public function getIndexData(): array
    {
        return $this->getFormData();
    }

    public function getFormData(?Fare $fare = null): array
    {
        $flights = Flight::query()
            ->with([
                'departureAirport:id,airport_code',
                'arrivalAirport:id,airport_code',
            ])
            ->orderBy('departure_datetime')
            ->get([
                'id',
                'departure_airport_id',
                'arrival_airport_id',
                'flight_number',
                'departure_datetime',
            ]);

        $seatClasses = $this->masterDataOptions('seat-class', $fare?->seat_class_id);
        $currencies = $this->masterDataOptions('currency', $fare?->currency_id);

        return compact('flights', 'seatClasses', 'currencies');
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

    private function calculateTotal(array $data): array
    {
        $data['tax_amount'] = $data['tax_amount'] ?? '0.00';
        $data['service_fee'] = $data['service_fee'] ?? '0.00';

        $totalCents = $this->amountInCents($data['base_fare'])
            + $this->amountInCents($data['tax_amount'])
            + $this->amountInCents($data['service_fee']);

        $data['total_fare'] = \sprintf(
            '%d.%02d',
            intdiv($totalCents, 100),
            $totalCents % 100
        );

        return $data;
    }

    private function amountInCents(string|int|float $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) substr(str_pad($fraction, 2, '0'), 0, 2);
    }

    private function validateFareReferences(array $data): void
    {
        $categories = [
            'seat_class_id' => 'seat-class',
            'currency_id' => 'currency',
        ];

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

        if (! Flight::query()->whereKey($data['flight_id'])->exists()) {
            throw ValidationException::withMessages([
                'flight_id' => 'The selected flight is not available.',
            ]);
        }
    }
}
