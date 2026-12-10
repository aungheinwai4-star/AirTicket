<?php

namespace App\Http\Requests;

class FlightSelectionRequest extends FlightSearchRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'outbound_flight_id' => ['required', 'integer', 'exists:flights,id'],
            'return_flight_id' => ['nullable', 'integer', 'exists:flights,id'],
        ]);
    }
}
