<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface AirportInterface extends BaseInterface
{
    public function activeForCustomerSearch(): Collection;
}
