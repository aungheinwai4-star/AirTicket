<?php

namespace App\Repositories;

use App\Contracts\CountryInterface;
use Illuminate\Database\Eloquent\Collection;

class CountryRepository extends BaseRepository implements CountryInterface
{
    public function __construct()
    {
        parent::__construct('Country');
    }

    public function customerOptions(): Collection
    {
        return $this->query()
            ->orderBy('name')
            ->get(['id', 'iso2', 'name']);
    }
}
