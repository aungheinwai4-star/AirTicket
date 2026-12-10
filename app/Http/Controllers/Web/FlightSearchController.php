<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\FlightSearchRequest;
use App\Services\Airlines;
use App\Services\Airports;
use App\Services\Flights;
use App\Services\MasterDataItems;
use Illuminate\View\View;

class FlightSearchController extends Controller
{
    public function __invoke(
        FlightSearchRequest $request,
        Flights $flights,
        Airports $airports,
        Airlines $airlines,
        MasterDataItems $masterDataItems
    ): View {
        $airportOptions = $airports->activeForCustomerSearch();
        $airlineOptions = $airlines->activeForCustomerSearch();
        $seatClasses = $masterDataItems->activeForCategory('seat-class');
        $homeData = [
            'airports' => $airportOptions,
            'airportLabels' => $airportOptions->mapWithKeys(
                fn ($airport) => [$airport->airport_code => $airport->display_name]
            )->all(),
            'availableAirlines' => $airlineOptions,
            'seatClasses' => $seatClasses,
            'flightSearch' => null,
            'selectedDestination' => $request->validated()['destination'] ?? null,
        ];

        if (! $request->hasSearch()) {
            return view('home', $homeData);
        }

        $flightSearch = array_merge([
            'airline' => 'all',
            'sort' => 'price',
        ], $request->validated());
        $seatedPassengers = (int) $flightSearch['adults'] + (int) $flightSearch['children'];
        $airlineCode = $flightSearch['airline'] === 'all' ? null : $flightSearch['airline'];

        $outboundFlights = $flights->searchCustomerFlights(
            $flightSearch['from'],
            $flightSearch['to'],
            $flightSearch['depart_date'],
            $flightSearch['cabin'],
            $seatedPassengers,
            $airlineCode,
            $flightSearch['sort']
        );
        $returnFlights = $flightSearch['trip_type'] === 'round_trip'
            ? $flights->searchCustomerFlights(
                $flightSearch['to'],
                $flightSearch['from'],
                $flightSearch['return_date'],
                $flightSearch['cabin'],
                $seatedPassengers,
                $airlineCode,
                $flightSearch['sort']
            )
            : collect();

        return view('home', array_merge($homeData, [
            'flightSearch' => $flightSearch,
            'outboundFlights' => $outboundFlights,
            'returnFlights' => $returnFlights,
        ]));
    }
}
