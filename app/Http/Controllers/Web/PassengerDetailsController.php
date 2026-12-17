<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FlightSelectionRequest;
use App\Http\Requests\PassengerBookingRequest;
use App\Models\Booking;
use App\Models\User;
use App\Services\Countries;
use App\Services\CustomerBookingAccess;
use App\Services\CustomerBookingIntake;
use App\Services\Flights;
use App\Services\MasterDataItems;
use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PassengerDetailsController extends Controller
{
    public function __invoke(
        FlightSelectionRequest $request,
        Flights $flights,
        MasterDataItems $masterDataItems,
        Countries $countries,
        CustomerBookingAccess $bookingAccess
    ): View {
        $validated = $request->validated();
        $selectedFlights = $flights->selectedCustomerFlights($validated, false);
        $savedBooking = $this->findPendingBooking($request, $bookingAccess, $validated);
        $savedPassengers = $savedBooking?->passengers->sortBy('id')->values();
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
            'savedBooking' => $savedBooking,
            'savedPassengers' => $savedPassengers,
            'titleOptions' => $masterDataItems->activeForCategory('passenger-title'),
            'genderOptions' => $masterDataItems->activeForCategory('gender'),
            'countries' => $countries->customerOptions(),
        ]);
    }

    public function savePassengerDetails(
        PassengerBookingRequest $request,
        CustomerBookingIntake $customerBookingIntake,
        CustomerBookingAccess $bookingAccess
    ): RedirectResponse {
        $data = $request->validated();
        $savedBooking = $this->findPendingBooking($request, $bookingAccess, $data);
        $user = $request->user();
        if ($savedBooking) {
            $booking = $customerBookingIntake->updatePassengerDetails($savedBooking, $data);
        } else {
            $guestToken = $user instanceof User ? null : Str::random(64);
            $booking = $customerBookingIntake->create(
                $user instanceof User ? $user : null,
                $data,
                $guestToken
            );
            $request->session()->put('customer_booking_id', $booking->getKey());
            if ($guestToken) {
                $request->session()->put('customer_booking_token', $guestToken);
            } else {
                $request->session()->forget('customer_booking_token');
            }
        }
        $search = array_diff_key($data, [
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

    private function findPendingBooking(
        Request $request,
        CustomerBookingAccess $bookingAccess,
        array $data
    ): ?Booking {
        if (! $request->filled('booking_id')) {
            return null;
        }

        $bookingId = $request->integer('booking_id');
        abort_unless($bookingId > 0, 404);

        $user = $request->user();
        $token = $request->session()->get('customer_booking_token');
        $booking = $bookingAccess->find(
            $user instanceof User ? $user : null,
            $bookingId,
            \is_string($token) ? $token : null
        );
        abort_unless(
            $booking
                && $booking->status?->key === 'pending'
                && $booking->status?->category?->key === 'booking-status'
                && $booking->payments->isEmpty(),
            404
        );

        $booking->loadMissing(['legs', 'passengers.gender']);
        $legs = $booking->legs->keyBy('direction');
        $outboundLeg = $legs->get('outbound');
        $returnLeg = $legs->get('return');
        $returnFlightId = $data['return_flight_id'] ?? null;
        $returnFlightMatches = $returnFlightId === null
            ? $returnLeg === null
            : $returnLeg && (int) $returnLeg->flight_id === (int) $returnFlightId;
        $passengerCountsMatch = $booking->passengers->where('passenger_type', 'adult')->count() === (int) $data['adults']
            && $booking->passengers->where('passenger_type', 'child')->count() === (int) $data['children']
            && $booking->passengers->where('passenger_type', 'infant')->count() === (int) $data['infants'];

        abort_unless(
            $outboundLeg
                && (int) $outboundLeg->flight_id === (int) $data['outbound_flight_id']
                && $returnFlightMatches
                && $passengerCountsMatch,
            404
        );

        return $booking;
    }
}
