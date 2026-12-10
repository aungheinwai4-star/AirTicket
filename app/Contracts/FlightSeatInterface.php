<?php

namespace App\Contracts;

use App\Models\FlightSeat;
use Illuminate\Database\Eloquent\Collection;

interface FlightSeatInterface extends BaseInterface
{
    public function forCustomerSeatMap(int $flightId): Collection;

    public function findForCustomerSelection(int $flightSeatId): ?FlightSeat;
}
