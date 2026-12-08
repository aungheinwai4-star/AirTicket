<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingPassengersRequest;
use App\Models\BookingPassenger;
use App\Services\BookingPassengers;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookingPassengerController extends Controller
{
    public function __construct(private BookingPassengers $bookingPassengers)
    {
        parent::__construct($this->bookingPassengers);
    }

    public function listRecords(): View
    {
        $this->authorize('viewAny', BookingPassenger::class);

        return view('booking-passengers.index', array_merge(
            [
                'bookingPassengers' => $this->bookingPassengers->allByRole(current_role() ?? 'guest'),
            ],
            $this->bookingPassengers->getIndexData()
        ));
    }

    public function createRecord(): View
    {
        $this->authorize('create', BookingPassenger::class);

        return view('booking-passengers.create', $this->bookingPassengers->getFormData());
    }

    public function saveRecord(BookingPassengersRequest $request): RedirectResponse
    {
        $this->authorize('create', BookingPassenger::class);
        $passenger = $this->bookingPassengers->create($request->validated());

        return redirect()->route('role.booking-passengers.show', ['id' => $passenger->getKey()])
            ->with('success', 'Booking passenger created successfully.');
    }

    public function viewRecord(int $id): View
    {
        $passenger = $this->bookingPassengers->findById($id);
        $this->authorize('view', $passenger);

        return view('booking-passengers.show', ['passenger' => $passenger]);
    }

    public function editRecord(int $id): View
    {
        $passenger = $this->bookingPassengers->findById($id);
        $this->authorize('update', $passenger);

        return view('booking-passengers.edit', array_merge(
            ['passenger' => $passenger],
            $this->bookingPassengers->getFormData($passenger)
        ));
    }

    public function updateRecord(BookingPassengersRequest $request, int $id): RedirectResponse
    {
        $passenger = $this->bookingPassengers->findById($id);
        $this->authorize('update', $passenger);
        $this->bookingPassengers->update($id, $request->validated());

        return redirect()->route('role.booking-passengers.show', ['id' => $id])
            ->with('success', 'Booking passenger updated successfully.');
    }

    public function deleteRecord(int $id): RedirectResponse
    {
        $passenger = $this->bookingPassengers->findById($id);
        $this->authorize('delete', $passenger);
        $this->bookingPassengers->delete($id);

        return redirect()->route('role.booking-passengers.index')
            ->with('success', 'Booking passenger deleted successfully.');
    }
}
