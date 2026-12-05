<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FlightsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'airline_id' => ['required', 'integer', 'exists:airlines,id'],
            'aircraft_id' => ['required', 'integer', 'exists:aircraft,id'],
            'departure_airport_id' => [
                'required',
                'integer',
                'different:arrival_airport_id',
                'exists:airports,id',
            ],
            'arrival_airport_id' => ['required', 'integer', 'exists:airports,id'],
            'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'flight_number' => [
                'required',
                'string',
                'max:20',
                Rule::unique('flights', 'flight_number')
                    ->where(fn ($query) => $query
                        ->where('airline_id', $this->input('airline_id'))
                        ->where('departure_datetime', $this->input('departure_datetime')))
                    ->ignore($this->routeRecordId('flight', 'id')),
            ],
            'departure_datetime' => ['required', 'date'],
            'arrival_datetime' => ['required', 'date', 'after:departure_datetime'],
        ];
    }
}
