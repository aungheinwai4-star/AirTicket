<?php

namespace App\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface AirlineInterface extends BaseInterface
{
    public function activeForCustomerSearch(): Collection;
}
