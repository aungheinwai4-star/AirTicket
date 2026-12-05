<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FlightSeatsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'flight_id' => ['required', 'integer', 'exists:flights,id'],
            'aircraft_seat_id' => [
                'required',
                'integer',
                'exists:aircraft_seats,id',
                Rule::unique('flight_seats', 'aircraft_seat_id')
                    ->where(fn ($query) => $query->where('flight_id', $this->input('flight_id')))
                    ->ignore($this->routeRecordId('flightSeat', 'flight_seat', 'id')),
            ],
            'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
        ];
    }
}
