<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingSeatsRequest;
use App\Models\BookingSeat;
use App\Services\BookingSeats;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class BookingSeatController extends Controller
{
    public function __construct(private BookingSeats $bookingSeats)
    {
        parent::__construct($this->bookingSeats);
    }

    public function listRecords(): View
    {
        $this->authorize('viewAny', BookingSeat::class);

        return view('booking-seats.index', array_merge(
            ['bookingSeats' => $this->bookingSeats->allByRole(current_role() ?? 'guest')],
            $this->bookingSeats->getIndexData()
        ));
    }

    public function createRecord(): View
    {
        $this->authorize('create', BookingSeat::class);

        return view('booking-seats.create', $this->bookingSeats->getFormData());
    }

    public function saveRecord(BookingSeatsRequest $request): RedirectResponse
    {
        $this->authorize('create', BookingSeat::class);
        $bookingSeat = $this->bookingSeats->create($request->validated());

        return redirect()->route('role.booking-seats.show', ['id' => $bookingSeat->getKey()])
            ->with('success', 'Booking seat assigned successfully.');
    }

    public function viewRecord(int $id): View
    {
        $bookingSeat = $this->bookingSeats->findById($id);
        $this->authorize('view', $bookingSeat);

        return view('booking-seats.show', ['bookingSeat' => $bookingSeat]);
    }

    public function editRecord(int $id): View
    {
        $bookingSeat = $this->bookingSeats->findById($id);
        $this->authorize('update', $bookingSeat);

        return view('booking-seats.edit', array_merge(
            ['bookingSeat' => $bookingSeat],
            $this->bookingSeats->getFormData($bookingSeat)
        ));
    }

    public function updateRecord(BookingSeatsRequest $request, int $id): RedirectResponse
    {
        $bookingSeat = $this->bookingSeats->findById($id);
        $this->authorize('update', $bookingSeat);
        $this->bookingSeats->update($id, $request->validated());

        return redirect()->route('role.booking-seats.show', ['id' => $id])
            ->with('success', 'Booking seat updated successfully.');
    }

    public function deleteRecord(int $id): RedirectResponse
    {
        $bookingSeat = $this->bookingSeats->findById($id);
        $this->authorize('delete', $bookingSeat);
        $this->bookingSeats->delete($id);

        return redirect()->route('role.booking-seats.index')
            ->with('success', 'Booking seat deleted successfully.');
    }
}
