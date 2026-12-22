<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Bookings;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerBookingController extends Controller
{
    public function listBookings(Request $request, Bookings $bookings): View
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        return view('customer.bookings.index', [
            'bookings' => $bookings->forCustomer((int) $user->getKey()),
        ]);
    }
}
