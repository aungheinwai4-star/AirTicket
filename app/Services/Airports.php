<?php

namespace App\Services;

use App\Contracts\AirportInterface;
use App\Models\Address;
use App\Models\Airport;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class Airports extends Common
{
    public function __construct(private AirportInterface $airport)
    {
        parent::__construct($airport);
    }

    public function activeForCustomerSearch(): Collection
    {
        return $this->airport->activeForCustomerSearch();
    }

    public function create(array $data): Model
    {
        $location = Arr::pull($data, 'location');

        return DB::transaction(function () use ($data, $location): Model {
            // The address row must exist before the airport because airports require address_id.
            $address = $this->createAirportAddress($location);
            $airport = parent::create(array_merge($data, ['address_id' => $address->id]));

            $address->forceFill(['addressable_id' => $airport->getKey()])->save();

            return $airport;
        });
    }

    public function update(int $id, array $data): Model
    {
        $location = Arr::pull($data, 'location');

        return DB::transaction(function () use ($id, $data, $location): Model {
            $airport = $this->findById($id);
            $address = $airport->address;

            if (
                $address
                && $address->addressable_type === Airport::class
                && (int) $address->addressable_id === $airport->getKey()
                && ! Airport::query()
                    ->where('address_id', $address->id)
                    ->where('id', '!=', $airport->getKey())
                    ->exists()
            ) {
                $address->update($location);
            } else {
                $address = $this->createAirportAddress($location, $airport->getKey());
                $data['address_id'] = $address->id;
            }

            return parent::update($id, $data);
        });
    }

    private function createAirportAddress(array $location, int $airportId = 0): Address
    {
        $address = new Address();
        $address->forceFill(array_merge(
            Arr::only($location, [
                'country_id',
                'state_id',
                'district_id',
                'address_line_1',
                'address_line_2',
                'building_name',
                'unit_number',
                'postal_code',
                'landmark',
            ]),
            [
                'addressable_type' => Airport::class,
                'addressable_id' => $airportId,
            ]
        ));
        $address->save();

        return $address;
    }
}
