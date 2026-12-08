<?php

namespace App\Repositories;

use App\Contracts\FlightInterface;

class FlightRepository extends BaseRepository implements FlightInterface
{
    public function __construct()
    {
        parent::__construct('Flight');
    }
}
