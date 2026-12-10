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
        abort_unless($user instanceof User, 403);

        return view('flights.add-ons', $customerAddOns->pageData($user, (int) $data['booking_id']));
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
        abort_unless($user instanceof User, 403);

        $booking = $customerAddOns->saveSelection(
            $user,
            (int) $data['booking_id'],
            $request->boolean('skip_addons') ? [] : ($data['selections'] ?? [])
        );
        $request->session()->put('customer_booking_id', $booking->getKey());

        return redirect()->route('flights.booking-review', ['booking_id' => $booking->getKey()]);
    }
}
