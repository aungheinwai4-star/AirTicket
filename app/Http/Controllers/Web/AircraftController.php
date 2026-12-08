<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Aircraft;

class AircraftController extends Controller
{
    public function __construct(private Aircraft $aircraft)
    {
        parent::__construct($this->aircraft);
    }

    protected function getBladePath(?string $override = null): string
    {
        $view = parent::getBladePath($override);

        return str_starts_with($view, 'role.')
            ? substr($view, \strlen('role.'))
            : $view;
    }
}
