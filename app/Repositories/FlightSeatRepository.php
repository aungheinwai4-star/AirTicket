<?php

namespace App\Repositories;

use App\Contracts\FlightSeatInterface;

class FlightSeatRepository extends BaseRepository implements FlightSeatInterface
{
    public function __construct()
    {
        parent::__construct('FlightSeat');
    }
}
