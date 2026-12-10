<?php

namespace App\Repositories;

use App\Contracts\AirportInterface;
use Illuminate\Database\Eloquent\Collection;

class AirportRepository extends BaseRepository implements AirportInterface
{
    public function __construct()
    {
        parent::__construct('Airport');
    }

    public function activeForCustomerSearch(): Collection
    {
        return $this->query()
            ->whereHas('status', static fn ($status) => $status
                ->where('key', 'active')
                ->whereHas('category', static fn ($category) => $category
                    ->where('key', 'status')))
            ->with('address:id,country_id,state_id,district_id,township_id,ward_id,street_id')
            ->orderBy('name')
            ->get(['id', 'address_id', 'airport_code', 'name']);
    }
}
