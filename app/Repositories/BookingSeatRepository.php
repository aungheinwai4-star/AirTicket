<?php

namespace App\Repositories;

use App\Contracts\BookingSeatInterface;

class BookingSeatRepository extends BaseRepository implements BookingSeatInterface
{
    public function __construct()
    {
        parent::__construct('BookingSeat');
    }
}
