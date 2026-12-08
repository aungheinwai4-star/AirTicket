<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Airports;

class AirportController extends Controller
{
    public function __construct(private Airports $airports)
    {
        parent::__construct($this->airports);
    }

    protected function getBladePath(?string $override = null): string
    {
        $view = parent::getBladePath($override);

        return str_starts_with($view, 'role.')
            ? substr($view, \strlen('role.'))
            : $view;
    }
}
