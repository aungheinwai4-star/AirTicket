<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Airport;
use App\Services\DemoFlightSchedule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AddOnsController extends Controller
{
    private const BAGGAGE_OPTIONS = [
        'none' => ['label' => 'No extra baggage', 'price' => 0],
        '15kg' => ['label' => '15 kg', 'price' => 37.5],
        '20kg' => ['label' => '20 kg', 'price' => 50],
        '25kg' => ['label' => '25 kg', 'price' => 62.5],
    ];

    public function __invoke(Request $request): View
    {
        $booking = $this->bookingData($request->query());
        $checkout = $request->session()->get('flight_checkout');
        $selectedBaggage = \is_array($checkout)
            && ($checkout['bookingKey'] ?? null) === $booking['bookingKey']
                ? ($checkout['baggageSelections'] ?? array_fill(0, $booking['passengerCount'], 'none'))
                : array_fill(0, $booking['passengerCount'], 'none');

        return view('flights.add-ons', $booking + [
            'baggageOptions' => self::BAGGAGE_OPTIONS,
            'baggagePrices' => array_map(
                fn (array $option): float|int => $option['price'],
                self::BAGGAGE_OPTIONS
            ),
            'selectedBaggage' => $selectedBaggage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $booking = $this->bookingData($request->query());

        if ($request->boolean('skip_addons')) {
            $request->validate([
                'skip_addons' => ['required', 'accepted'],
            ]);
            $selectedBaggage = array_fill(0, $booking['passengerCount'], 'none');
        } else {
            $validated = $request->validate([
                'baggage' => ['required', 'array', 'size:'.$booking['passengerCount']],
                'baggage.*' => ['required', 'string', 'in:'.implode(',', array_keys(self::BAGGAGE_OPTIONS))],
            ]);

            $selectionIndices = array_keys($validated['baggage']);
            sort($selectionIndices);
            if ($selectionIndices !== range(0, $booking['passengerCount'] - 1)) {
                throw ValidationException::withMessages([
                    'baggage' => 'Choose an option for each passenger.',
                ]);
            }

            $selectedBaggage = [];
            foreach (range(0, $booking['passengerCount'] - 1) as $index) {
                $selectedBaggage[] = $validated['baggage'][$index];
            }
        }

        $baggageTotal = 0;
        $passengers = [];
        foreach ($selectedBaggage as $index => $selection) {
            $option = self::BAGGAGE_OPTIONS[$selection];
            $baggageTotal += $option['price'];
            $passengers[] = [
                'number' => $index + 1,
                'type' => $booking['passengers'][$index],
                'baggage' => $option['label'],
                'baggagePrice' => $option['price'],
            ];
        }

        $request->session()->put('flight_checkout', [
            'bookingKey' => $booking['bookingKey'],
            'flight' => $booking['flight'],
            'flightSearch' => $booking['flightSearch'],
            'airportLabels' => $booking['airportLabels'],
            'passengerSummary' => $booking['passengerSummary'],
            'baseFare' => $booking['totalFare'],
            'baggageTotal' => $baggageTotal,
            'total' => $booking['totalFare'] + $baggageTotal,
            'passengers' => $passengers,
            'baggageSelections' => $selectedBaggage,
        ]);

        return redirect()->route('flights.booking-review');
    }

    private function bookingData(array $query): array
    {
        $schedule = DemoFlightSchedule::all();
        $airportCodes = Airport::query()->activeForBooking()->pluck('airport_code')->all();
        $validator = Validator::make($query, [
            'flight' => ['required', 'string', 'in:'.implode(',', array_keys($schedule))],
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
        $passengerSummary = $flightSearch['adults'].' '.\Illuminate\Support\Str::plural('Adult', $flightSearch['adults']);
        if ($flightSearch['children'] > 0) {
            $passengerSummary .= ' • '.$flightSearch['children'].' '.\Illuminate\Support\Str::plural('Child', $flightSearch['children']);
        }
        if ($flightSearch['infants'] > 0) {
            $passengerSummary .= ' • '.$flightSearch['infants'].' '.\Illuminate\Support\Str::plural('Infant', $flightSearch['infants']);
        }
        $bookingQuery = array_merge($flightSearch, ['flight' => $validated['flight']]);
        $bookingKey = hash('sha256', implode('|', [
            $validated['flight'],
            $flightSearch['from'],
            $flightSearch['to'],
            $flightSearch['depart_date'],
            $flightSearch['return_date'] ?? '',
            $flightSearch['trip_type'],
            $flightSearch['adults'],
            $flightSearch['children'],
            $flightSearch['infants'],
            $flightSearch['cabin'],
        ]));
        $passengers = array_merge(
            array_fill(0, (int) $flightSearch['adults'], 'Adult'),
            array_fill(0, (int) $flightSearch['children'], 'Child'),
            array_fill(0, (int) $flightSearch['infants'], 'Infant')
        );

        return [
            'flight' => $schedule[$validated['flight']],
            'flightSearch' => $flightSearch,
            'airportLabels' => Airport::query()
                ->activeForBooking()
                ->whereIn('airport_code', [$flightSearch['from'], $flightSearch['to']])
                ->get(['id', 'address_id', 'airport_code', 'name'])
                ->mapWithKeys(fn (Airport $airport) => [$airport->airport_code => $airport->display_name])
                ->all(),
            'passengerCount' => \count($passengers),
            'passengerSummary' => $passengerSummary,
            'bookingQuery' => $bookingQuery,
            'bookingKey' => $bookingKey,
            'passengers' => $passengers,
            'totalFare' => $schedule[$validated['flight']]['price'] * \count($passengers),
        ];
    }
}
