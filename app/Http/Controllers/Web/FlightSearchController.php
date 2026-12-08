<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Airline;
use App\Models\Airport;
use App\Services\DemoFlightSchedule;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FlightSearchController extends Controller
{
    public function __invoke(Request $request): View
    {
        $airports = Airport::query()
            ->activeForBooking()
            ->orderBy('name')
            ->get(['id', 'airport_code', 'name']);
        $airportCodes = $airports->pluck('airport_code')->all();
        $query = $request->query();
        $hasSearch = collect(['from', 'to', 'depart_date'])->contains(
            fn (string $key): bool => array_key_exists($key, $query)
        );

        if (! $hasSearch) {
            $selectionValidator = Validator::make($query, [
                'destination' => ['sometimes', 'string', Rule::in($airportCodes)],
            ]);

            if ($selectionValidator->fails()) {
                return view('home', $this->homeViewData([
                    'flightSearch' => null,
                    'errors' => $selectionValidator->errors(),
                    'selectedDestination' => null,
                ], $airports));
            }

            return view('home', $this->homeViewData([
                'flightSearch' => null,
                'selectedDestination' => $selectionValidator->validated()['destination'] ?? null,
            ], $airports));
        }

        $validator = Validator::make($query, [
            'from' => ['required', 'string', Rule::in($airportCodes)],
            'to' => ['required', 'string', Rule::in($airportCodes), 'different:from'],
            'depart_date' => ['required', 'date', 'after_or_equal:today'],
            'return_date' => ['nullable', 'required_if:trip_type,round_trip', 'date', 'after_or_equal:depart_date'],
            'trip_type' => ['required', 'in:one_way,round_trip'],
            'adults' => ['required', 'integer', 'min:1', 'max:9'],
            'children' => ['required', 'integer', 'min:0', 'max:8'],
            'infants' => ['required', 'integer', 'min:0', 'max:8'],
            'cabin' => ['required', 'in:Economy,Business,First Class'],
            'airline' => ['sometimes', 'in:all,UB,K7'],
            'sort' => ['sometimes', 'in:price,departure'],
        ]);
        $validator->after(function ($validator) use ($query): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $passengers = (int) $query['adults'] + (int) $query['children'] + (int) $query['infants'];
            if ($passengers > 9) {
                $validator->errors()->add('adults', 'A maximum of 9 passengers can be booked at once.');
            }
            if ((int) $query['infants'] > (int) $query['adults']) {
                $validator->errors()->add('infants', 'Each infant must travel with an adult.');
            }
        });

        if ($validator->fails()) {
            return view('home', $this->homeViewData([
                'flightSearch' => null,
                'errors' => $validator->errors(),
            ], $airports));
        }

        $flightSearch = array_merge([
            'airline' => 'all',
            'sort' => 'price',
        ], $validator->validated());

        $demoFlights = array_values(DemoFlightSchedule::all());

        if ($flightSearch['airline'] !== 'all') {
            $demoFlights = array_values(array_filter(
                $demoFlights,
                fn (array $flight): bool => $flight['code'] === $flightSearch['airline']
            ));
        }

        usort($demoFlights, function (array $first, array $second) use ($flightSearch): int {
            return $flightSearch['sort'] === 'departure'
                ? strcmp($first['departure'], $second['departure'])
                : $first['price'] <=> $second['price'];
        });

        return view('home', $this->homeViewData([
            'flightSearch' => $flightSearch,
            'demoFlights' => $demoFlights,
        ], $airports));
    }

    private function homeViewData(array $data, Collection $airports): array
    {
        return array_merge($data, [
            'airports' => $airports,
            'availableAirlines' => Airline::query()
                ->whereHas('status', static fn ($status) => $status
                    ->where('key', 'active')
                    ->whereHas('category', static fn ($category) => $category->where('key', 'status')))
                ->with('media')
                ->orderBy('name')
                ->get(['id', 'name', 'airline_code']),
        ]);
    }
}
