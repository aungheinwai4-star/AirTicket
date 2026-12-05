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

    protected function getBladePath(?string $override = null): string
    {
        $view = parent::getBladePath($override);

        return str_starts_with($view, 'role.')
            ? substr($view, \strlen('role.'))
            : $view;
    }
}
