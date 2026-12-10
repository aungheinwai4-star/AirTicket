<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface FlightInterface extends BaseInterface
{
    public function searchCustomerFlights(array $criteria): Collection;
}
