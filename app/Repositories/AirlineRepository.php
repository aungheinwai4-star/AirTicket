<?php

namespace App\Repositories;

use App\Contracts\AirlineInterface;
use Illuminate\Database\Eloquent\Collection;

class AirlineRepository extends BaseRepository implements AirlineInterface
{
    public function __construct()
    {
        parent::__construct('Airline');
    }

    public function activeForCustomerSearch(): Collection
    {
        return $this->query()
            ->whereHas('status', static fn ($status) => $status
                ->where('key', 'active')
                ->whereHas('category', static fn ($category) => $category
                    ->where('key', 'status')))
            ->with('media')
            ->orderBy('name')
            ->get(['id', 'name', 'airline_code']);
    }
}
