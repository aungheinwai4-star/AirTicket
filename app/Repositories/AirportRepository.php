<?php

namespace App\Repositories;

use App\Contracts\AirportInterface;

class AirportRepository extends BaseRepository implements AirportInterface
{
    public function __construct()
    {
        parent::__construct('Airport');
    }
}
