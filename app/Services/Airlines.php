<?php

namespace App\Services;

use App\Contracts\AirlineInterface;

class Airlines extends Common
{
    public function __construct(AirlineInterface $airline)
    {
        parent::__construct($airline);
    }
}
