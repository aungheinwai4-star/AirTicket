<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BookingAddOnsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'booking_passenger_id' => ['required', 'integer', 'exists:booking_passengers,id'],
            'add_on_id' => ['required', 'integer', 'exists:add_ons,id'],
            'currency_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'quantity' => ['sometimes', 'integer', 'min:1'],
            'unit_price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'total_price' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
        ];
    }
}
