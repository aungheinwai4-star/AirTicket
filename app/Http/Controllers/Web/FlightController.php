<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Flights;

class FlightController extends Controller
{
    public function __construct(private Flights $flights)
    {
        parent::__construct($this->flights);
    }

    public function createPage()
    {
        $model = $this->flights->getModelInstance();
        $this->authorize('create', $model::class);

        return view($this->getBladePath(), $this->flights->getFormData());
    }

    public function editPage($id = null)
    {
        $id = request()->route('id') ?? $id;

        abort_if($id === null, 404);

        $flight = $this->flights->findById((int) $id);
        $this->authorize('update', $flight);

        return view($this->getBladePath(), array_merge(
            ['data' => $flight],
            $this->flights->getFormData($flight)
        ));
    }

    protected function getBladePath(?string $override = null): string
    {
        $view = parent::getBladePath($override);

        return str_starts_with($view, 'role.')
            ? substr($view, \strlen('role.'))
            : $view;
    }
}
