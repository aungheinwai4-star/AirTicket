<?php

namespace App\Repositories;

use App\Contracts\AirlineInterface;

class AirlineRepository extends BaseRepository implements AirlineInterface
{
    public function __construct()
    {
        parent::__construct('Airline');
    }
}
