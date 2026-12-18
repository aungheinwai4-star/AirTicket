<?php

namespace App\Http\Requests;

class FlightSelectionRequest extends FlightSearchRequest
{
    public function hasSearch(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'outbound_flight_id' => ['required', 'integer', 'exists:flights,id'],
            'return_flight_id' => [
                'nullable',
                'required_if:trip_type,round_trip',
                'integer',
                'exists:flights,id',
                'different:outbound_flight_id',
            ],
        ]);
    }
}
