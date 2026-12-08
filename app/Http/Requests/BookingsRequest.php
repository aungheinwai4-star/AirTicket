<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'flight_id' => ['required', 'integer', 'exists:flights,id'],
            'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'currency_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'booking_reference' => [
                'required',
                'string',
                'max:30',
                Rule::unique('bookings', 'booking_reference')->ignore($this->routeRecordId('id')),
            ],
            'pnr' => [
                'nullable',
                'string',
                'max:20',
                Rule::unique('bookings', 'pnr')->ignore($this->routeRecordId('id')),
            ],
            'booked_at' => ['nullable', 'date'],
        ];
    }
}
