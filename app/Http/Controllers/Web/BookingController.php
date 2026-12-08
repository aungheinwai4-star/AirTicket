<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\BookingsRequest;
use App\Models\Booking;
use App\Services\Bookings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function __construct(private Bookings $bookings)
    {
        parent::__construct($this->bookings);
    }

    public function listRecords(): View
    {
        $this->authorize('viewAny', Booking::class);

        return view('bookings.index', [
            'bookings' => $this->bookings->allByRole(current_role() ?? 'guest'),
        ]);
    }

    public function createRecord(): View
    {
        $this->authorize('create', Booking::class);

        return view('bookings.create', $this->bookings->getFormData());
    }

    public function saveRecord(BookingsRequest $request): RedirectResponse
    {
        $booking = $this->bookings->create($request->validated());

        return redirect()->route('role.booking-records.show', ['id' => $booking->getKey()])
            ->with('success', 'Booking created successfully.');
    }

    public function viewRecord(Request $request): View
    {
        $booking = $this->bookings->findById((int) $request->route('id'));
        $this->authorize('view', $booking);

        return view('bookings.show', ['booking' => $booking]);
    }

    public function editRecord(Request $request): View
    {
        $booking = $this->bookings->findById((int) $request->route('id'));
        $this->authorize('update', $booking);

        return view('bookings.edit', array_merge(
            ['booking' => $booking],
            $this->bookings->getFormData($booking)
        ));
    }

    public function updateRecord(BookingsRequest $request): RedirectResponse
    {
        $id = (int) $request->route('id');
        $booking = $this->bookings->findById($id);
        $this->authorize('update', $booking);
        $this->bookings->update($id, $request->validated());

        return redirect()->route('role.booking-records.show', ['id' => $id])
            ->with('success', 'Booking updated successfully.');
    }

    public function deleteRecord(Request $request): RedirectResponse
    {
        $id = (int) $request->route('id');
        $booking = $this->bookings->findById($id);
        $this->authorize('delete', $booking);
        $this->bookings->delete($id);

        return redirect()->route('role.booking-records.index')
            ->with('success', 'Booking deleted successfully.');
    }
}
