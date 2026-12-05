<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Airlines;

class AirlineController extends Controller
{
    public function __construct(private Airlines $airlines)
    {
        parent::__construct($this->airlines);
    }
}
