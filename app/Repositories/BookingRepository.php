<?php

namespace App\Repositories;

use App\Contracts\BookingInterface;

class BookingRepository extends BaseRepository implements BookingInterface
{
    public function __construct()
    {
        parent::__construct('Booking');
    }
}
