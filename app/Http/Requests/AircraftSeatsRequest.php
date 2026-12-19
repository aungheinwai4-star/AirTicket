<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AircraftSeatsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'aircraft_id' => ['required', 'integer', 'exists:aircraft,id'],
            'seat_class_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'seat_number' => [
                'required',
                'string',
                'max:10',
                Rule::unique('aircraft_seats', 'seat_number')
                    ->where(fn ($query) => $query
                        ->where('aircraft_id', $this->input('aircraft_id'))
                        ->where('seat_class_id', $this->input('seat_class_id')))
                    ->ignore($this->routeRecordId('aircraftSeat', 'aircraft_seat', 'id')),
            ],
            'row_number' => ['nullable', 'integer'],
            'seat_column' => ['nullable', 'string', 'max:5'],
            'seat_type_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
