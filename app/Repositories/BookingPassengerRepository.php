<?php

namespace App\Repositories;

use App\Contracts\BookingPassengerInterface;

class BookingPassengerRepository extends BaseRepository implements BookingPassengerInterface
{
    public function __construct()
    {
        parent::__construct('BookingPassenger');
    }
}
