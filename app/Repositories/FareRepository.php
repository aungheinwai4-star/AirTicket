<?php

namespace App\Repositories;

use App\Contracts\FareInterface;

class FareRepository extends BaseRepository implements FareInterface
{
    public function __construct()
    {
        parent::__construct('Fare');
    }
}
