<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AircraftSeats;

class AircraftSeatController extends Controller
{
    public function __construct(private AircraftSeats $aircraftSeats)
    {
        parent::__construct($this->aircraftSeats);
    }

    public function index()
    {
        $modelClass = $this->aircraftSeats->getModelInstance()::class;
        $this->authorize('viewAny', $modelClass);

        $data = array_merge(
            ['aircraftseats' => $this->aircraftSeats->allByRole(current_role() ?? 'guest')],
            $this->aircraftSeats->getIndexData()
        );

        return $this->isApiRequest()
            ? $this->apiResponse($this->formatModelData($data))
            : view($this->getBladePath(), $data);
    }

    public function createPage()
    {
        $model = $this->aircraftSeats->getModelInstance();
        $this->authorize('create', $model::class);

        return view($this->getBladePath(), $this->aircraftSeats->getFormData());
    }

    public function editPage($aircraftSeat = null)
    {
        $aircraftSeat = request()->route('aircraftSeat') ?? $aircraftSeat;

        abort_if($aircraftSeat === null, 404);

        $seat = $this->aircraftSeats->findById((int) $aircraftSeat);
        $this->authorize('update', $seat);

        return view($this->getBladePath(), array_merge(
            ['data' => $seat],
            $this->aircraftSeats->getFormData($seat)
        ));
    }

    public function show($aircraftSeat = null)
    {
        $aircraftSeat = request()->route('aircraftSeat') ?? $aircraftSeat;

        return parent::show($aircraftSeat);
    }

    public function destroy($aircraftSeat = null)
    {
        $aircraftSeat = request()->route('aircraftSeat') ?? $aircraftSeat;

        return parent::destroy($aircraftSeat);
    }

    protected function getBladePath(?string $override = null): string
    {
        $view = parent::getBladePath($override);

        return str_starts_with($view, 'role.seats.')
            ? substr($view, \strlen('role.seats.'))
            : $view;
    }
}
