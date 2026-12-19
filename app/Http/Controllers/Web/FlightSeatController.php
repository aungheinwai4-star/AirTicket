<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\FlightSeats;

class FlightSeatController extends Controller
{
    public function __construct(private FlightSeats $flightSeats)
    {
        parent::__construct($this->flightSeats);
    }

    public function index()
    {
        $modelClass = $this->flightSeats->getModelInstance()::class;
        $this->authorize('viewAny', $modelClass);

        $data = array_merge(
            ['flightseats' => $this->flightSeats->allByRole(current_role() ?? 'guest')],
            $this->flightSeats->getIndexData()
        );

        return $this->isApiRequest()
            ? $this->apiResponse($this->formatModelData($data))
            : view($this->getBladePath(), $data);
    }

    public function createPage()
    {
        $model = $this->flightSeats->getModelInstance();
        $this->authorize('create', $model::class);

        return view($this->getBladePath(), $this->flightSeats->getFormData());
    }

    public function editPage($flightSeat = null)
    {
        $flightSeat = request()->route('flightSeat') ?? $flightSeat;

        abort_if($flightSeat === null, 404);

        $seat = $this->flightSeats->findById((int) $flightSeat);
        $this->authorize('update', $seat);

        return view($this->getBladePath(), array_merge(
            ['data' => $seat],
            $this->flightSeats->getFormData($seat)
        ));
    }

    public function show($flightSeat = null)
    {
        $flightSeat = request()->route('flightSeat') ?? $flightSeat;

        return parent::show($flightSeat);
    }

    public function destroy($flightSeat = null)
    {
        $flightSeat = request()->route('flightSeat') ?? $flightSeat;

        return parent::destroy($flightSeat);
    }

    protected function getBladePath(?string $override = null): string
    {
        $view = parent::getBladePath($override);

        return str_starts_with($view, 'role.seats.')
            ? substr($view, \strlen('role.seats.'))
            : $view;
    }
}
