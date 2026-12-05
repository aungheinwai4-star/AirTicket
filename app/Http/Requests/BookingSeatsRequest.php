<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingSeatsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'booking_passenger_id' => ['required', 'integer', 'exists:booking_passengers,id'],
            'flight_seat_id' => [
                'required',
                'integer',
                'exists:flight_seats,id',
                Rule::unique('booking_seats', 'flight_seat_id')
                    ->where(fn ($query) => $query->where('booking_passenger_id', $this->input('booking_passenger_id')))
                    ->ignore($this->routeRecordId('bookingSeat', 'booking_seat', 'id')),
            ],
            'fare_id' => ['required', 'integer', 'exists:fares,id'],
            'currency_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'base_fare' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'tax_amount' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'service_fee' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'seat_price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ];
    }
}
