<?php

namespace App\Services;

use App\Contracts\AirlineInterface;
use Illuminate\Database\Eloquent\Collection;

class Airlines extends Common
{
    public function __construct(private AirlineInterface $airline)
    {
        parent::__construct($airline);
    }

    public function activeForCustomerSearch(): Collection
    {
        return $this->airline->activeForCustomerSearch();
    }
}
