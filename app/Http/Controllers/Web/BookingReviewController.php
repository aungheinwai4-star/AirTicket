<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingReviewController extends Controller
{
    public function __invoke(Request $request): View
    {
        $booking = $request->session()->get('flight_checkout');
        abort_unless(\is_array($booking), 404);

        return view('flights.booking-review', [
            'booking' => $booking,
            'bookingQuery' => array_merge(
                $booking['flightSearch'],
                ['flight' => $booking['flight']['id']]
            ),
        ]);
    }
}