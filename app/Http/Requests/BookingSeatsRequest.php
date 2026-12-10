<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingSeatsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'booking_passenger_id' => ['required', 'integer', 'exists:booking_passengers,id'],
            'flight_seat_id' => ['required', 'integer', 'exists:flight_seats,id'],
            'fare_id' => ['required', 'integer', 'exists:fares,id'],
        ];
    }
}
