<?php

namespace App\Repositories;

use App\Contracts\AircraftInterface;

class AircraftRepository extends BaseRepository implements AircraftInterface
{
    public function __construct()
    {
        parent::__construct('Aircraft');
    }
}
