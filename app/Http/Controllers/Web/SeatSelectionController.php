<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\DemoFlightSchedule;
use App\Services\DemoSeatMap;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class SeatSelectionController extends Controller
{
    public function __invoke(Request $request): View
    {
        $schedule = DemoFlightSchedule::all();
        $query = $request->query();
        $validator = Validator::make($query, [
            'flight' => ['required', 'string', 'in:'.implode(',', array_keys($schedule))],
            'from' => ['required', 'string', 'in:RGN,MDL,NPT,BKK,SIN,KUL,DPS,PEN,CGK,MNL,HKT'],
            'to' => ['required', 'string', 'in:RGN,MDL,NPT,BKK,SIN,KUL,DPS,PEN,CGK,MNL,HKT', 'different:from'],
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

            if ((int) $query['adults'] + (int) $query['children'] + (int) $query['infants'] > 9) {
                $validator->errors()->add('adults', 'A maximum of 9 passengers can be booked at once.');
            }
            if ((int) $query['infants'] > (int) $query['adults']) {
                $validator->errors()->add('infants', 'Each infant must travel with an adult.');
            }
        });

        abort_if($validator->fails(), 404);

        $validated = $validator->validated();
        $flightSearch = array_merge([
            'airline' => 'all',
            'sort' => 'price',
        ], array_diff_key($validated, ['flight' => true]));
        $passengerTypes = array_merge(
            array_fill(0, (int) $flightSearch['adults'], 'Adult'),
            array_fill(0, (int) $flightSearch['children'], 'Child'),
            array_fill(0, (int) $flightSearch['infants'], 'Infant')
        );
        $passengers = array_map(
            fn (string $type, int $index): array => [
                'name' => 'Passenger '.($index + 1),
                'type' => $type,
            ],
            $passengerTypes,
            array_keys($passengerTypes)
        );

        return view('flights.seat-selection', [
            'flight' => $schedule[$validated['flight']],
            'flightSearch' => $flightSearch,
            'passengers' => $passengers,
            'seatColumns' => $flightSearch['cabin'] === 'First Class'
                ? DemoSeatMap::firstClassColumns()
                : DemoSeatMap::columns(),
            'seatRows' => $flightSearch['cabin'] === 'First Class'
                ? DemoSeatMap::firstClassRows()
                : DemoSeatMap::rows(),
        ]);
    }
}
