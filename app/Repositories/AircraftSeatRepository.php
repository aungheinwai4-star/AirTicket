<?php

namespace App\Repositories;

use App\Contracts\AircraftSeatInterface;

class AircraftSeatRepository extends BaseRepository implements AircraftSeatInterface
{
    public function __construct()
    {
        parent::__construct('AircraftSeat');
    }
}
