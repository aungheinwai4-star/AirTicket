<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\CustomerAddOnSelection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AddOnsController extends Controller
{
    public function __invoke(Request $request, CustomerAddOnSelection $customerAddOns): View
    {
        $data = $request->validate(['booking_id' => ['required', 'integer', 'min:1']]);
        $user = $request->user();
        return view('flights.add-ons', $customerAddOns->pageData(
            $user instanceof User ? $user : null,
            (int) $data['booking_id'],
            $request->session()->get('customer_booking_token')
        ));
    }

    public function saveSelection(Request $request, CustomerAddOnSelection $customerAddOns): RedirectResponse
    {
        $data = $request->validate([
            'booking_id' => ['required', 'integer', 'min:1'],
            'selections' => ['sometimes', 'array'],
            'selections.*' => ['array'],
            'selections.*.*' => ['required', 'integer', 'min:1', 'max:10'],
        ]);
        $user = $request->user();
        $booking = $customerAddOns->saveSelection(
            $user instanceof User ? $user : null,
            (int) $data['booking_id'],
            $request->boolean('skip_addons') ? [] : ($data['selections'] ?? []),
            $request->session()->get('customer_booking_token')
        );
        $request->session()->put('customer_booking_id', $booking->getKey());

        return redirect()->route('flights.booking-review', ['booking_id' => $booking->getKey()]);
    }
}
