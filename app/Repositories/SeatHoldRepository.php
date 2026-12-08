<?php

namespace App\Repositories;

use App\Contracts\SeatHoldInterface;

class SeatHoldRepository extends BaseRepository implements SeatHoldInterface
{
    public function __construct()
    {
        parent::__construct('SeatHold');
    }
}
