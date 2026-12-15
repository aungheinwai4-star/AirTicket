<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerAddOnSelection;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingReviewController extends Controller
{
    public function __invoke(Request $request, CustomerAddOnSelection $customerAddOns): View
    {
        $data = $request->validate(['booking_id' => ['required', 'integer', 'min:1']]);
        $user = $request->user();
        $booking = $customerAddOns->checkoutDataForCustomer(
            $user instanceof User ? $user : null,
            (int) $data['booking_id'],
            $request->session()->get('customer_booking_token')
        );

        return view('flights.booking-review', [
            'booking' => $booking,
            'bookingQuery' => $booking['bookingQuery'],
        ]);
    }
}
