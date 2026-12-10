<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\CustomerSeatSelectionRequest;
use App\Services\CustomerSeatSelection;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SeatSelectionController extends Controller
{
    public function __invoke(
        CustomerSeatSelectionRequest $request,
        CustomerSeatSelection $customerSeatSelection
    ): View {
        $data = $request->validated();

        return view('flights.seat-selection', $customerSeatSelection->pageData(
            $request->customer(),
            (int) $data['booking_id']
        ));
    }

    public function saveSeats(
        CustomerSeatSelectionRequest $request,
        CustomerSeatSelection $customerSeatSelection
    ): RedirectResponse {
        $data = $request->validated();
        $booking = $customerSeatSelection->saveSelection(
            $request->customer(),
            (int) $data['booking_id'],
            filter_var($data['skip_seats'] ?? false, FILTER_VALIDATE_BOOLEAN)
                ? []
                : ($data['selections'] ?? [])
        );

        return redirect()->route('flights.add-ons', [
            'booking_id' => $booking->getKey(),
        ])->with('status', 'Your seat selections have been saved for 15 minutes.');
    }
}
