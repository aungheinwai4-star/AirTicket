<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\BookingSeats;
use Illuminate\View\View;

class BookingSeatManagementController extends Controller
{
    public function __construct(private BookingSeats $bookingSeats)
    {
        parent::__construct($this->bookingSeats);
    }

    public function createPage(): View
    {
        $model = $this->bookingSeats->getModelInstance();
        $this->authorize('create', $model::class);

        $passengerId = request()->integer('booking_passenger_id') ?: null;
        $bookingId = request()->integer('booking_id') ?: null;

        return view($this->getBladePath(), $this->bookingSeats->getFormData(null, $passengerId, $bookingId));
    }

    public function editPage($id = null): View
    {
        $id = request()->route('id') ?? $id;
        abort_if($id === null, 404);

        $bookingSeat = $this->bookingSeats->findById((int) $id);
        $this->authorize('update', $bookingSeat);

        return view($this->getBladePath(), array_merge(
            ['data' => $bookingSeat],
            $this->bookingSeats->getFormData($bookingSeat)
        ));
    }

    protected function getBladePath(?string $override = null): string
    {
        $routeName = $override ?? request()->route()->getName();
        $action = preg_replace('/^role\.booking-seats\./', '', $routeName);

        return 'dashboard.booking-seats.'.$action;
    }

    protected function generateResponse(array $data = [], ?string $message = null)
    {
        if ($this->isApiRequest()) {
            return parent::generateResponse($data, $message);
        }

        return redirect()->route('role.booking-seats.index', [
            'roleSlug' => request()->route('roleSlug'),
        ])->with('success', $message);
    }
}
