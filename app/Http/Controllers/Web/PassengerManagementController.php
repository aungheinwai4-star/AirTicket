<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\BookingPassenger;
use App\Services\BookingPassengers;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PassengerManagementController extends Controller
{
    public function __construct(private BookingPassengers $passengers)
    {
        parent::__construct($this->passengers);
    }

    protected function getBladePath(?string $override = null): string
    {
        $routeName = $override ?? request()->route()?->getName();
        $action = $routeName ? substr($routeName, strrpos($routeName, '.') + 1) : 'index';

        return match ($action) {
            'create', 'edit' => 'dashboard.passengers.form',
            'show' => 'dashboard.passengers.show',
            'history' => 'dashboard.passengers.history',
            default => 'dashboard.passengers.index',
        };
    }

    public function index(): View
    {
        $this->authorize('viewAny', BookingPassenger::class);

        return view($this->getBladePath(), array_merge([
            'passengers' => $this->passengers->allByRole(current_role()),
            'filters' => request()->query(),
        ], $this->passengers->getIndexData()));
    }

    public function search(): View
    {
        return $this->index();
    }

    public function createPage(): View
    {
        $this->authorize('create', BookingPassenger::class);

        return view($this->getBladePath(), $this->passengers->getFormData());
    }

    public function editPage($id = null): View
    {
        $id = request()->route('id') ?? $id;
        abort_if($id === null, 404);

        $passenger = $this->passengers->findById((int) $id);
        $this->authorize('update', $passenger);

        return view($this->getBladePath(), array_merge(
            ['data' => $passenger],
            $this->passengers->getFormData($passenger)
        ));
    }

    public function history(Request $request): View
    {
        $passenger = $this->passengers->findById((int) $request->route('id'));
        $this->authorize('view', $passenger);

        return view($this->getBladePath(), [
            'passenger' => $passenger,
            'history' => $this->passengers->bookingHistory($passenger),
        ]);
    }
}