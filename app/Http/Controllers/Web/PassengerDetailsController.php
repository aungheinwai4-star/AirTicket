<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FlightSelectionRequest;
use App\Http\Requests\PassengerBookingRequest;
use App\Services\Countries;
use App\Services\CustomerBookingIntake;
use App\Services\Flights;
use App\Services\MasterDataItems;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PassengerDetailsController extends Controller
{
    public function __invoke(
        FlightSelectionRequest $request,
        Flights $flights,
        MasterDataItems $masterDataItems,
        Countries $countries
    ): View {
        $validated = $request->validated();
        $selectedFlights = $flights->selectedCustomerFlights($validated, false);
        $passengers = array_merge(
            array_fill(0, (int) $validated['adults'], 'Adult'),
            array_fill(0, (int) $validated['children'], 'Child'),
            array_fill(0, (int) $validated['infants'], 'Infant')
        );
        $flightSearch = array_diff_key($validated, [
            'outbound_flight_id' => true,
            'return_flight_id' => true,
        ]);

        return view('flights.passenger-details', [
            'selectedFlights' => $selectedFlights,
            'flightSearch' => $flightSearch,
            'passengers' => $passengers,
            'titleOptions' => $masterDataItems->activeForCategory('passenger-title'),
            'genderOptions' => $masterDataItems->activeForCategory('gender'),
            'countries' => $countries->customerOptions(),
        ]);
    }

    public function savePassengerDetails(
        PassengerBookingRequest $request,
        CustomerBookingIntake $customerBookingIntake
    ): RedirectResponse {
        $user = $request->user();
        $guestToken = $user instanceof User ? null : Str::random(64);
        $booking = $customerBookingIntake->create(
            $user instanceof User ? $user : null,
            $request->validated(),
            $guestToken
        );
        $request->session()->put('customer_booking_id', $booking->getKey());
        if ($guestToken) {
            $request->session()->put('customer_booking_token', $guestToken);
        } else {
            $request->session()->forget('customer_booking_token');
        }
        $search = array_diff_key($request->validated(), [
            'passengers' => true,
            'contact' => true,
            'outbound_flight_id' => true,
            'return_flight_id' => true,
        ]);

        return redirect()->route('flights.seats', array_merge($search, [
            'booking_id' => $booking->getKey(),
            'flight' => Str::replace(' ', '', $booking->flight->flight_number),
        ]))->with('status', 'Passenger details and booking fares were saved.');
    }
}
