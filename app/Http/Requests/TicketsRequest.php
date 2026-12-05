<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TicketsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'booking_seat_id' => [
                'required',
                'integer',
                'exists:booking_seats,id',
                Rule::unique('tickets', 'booking_seat_id')->ignore($this->routeRecordId('ticket', 'id')),
            ],
            'ticket_status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'ticket_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tickets', 'ticket_number')->ignore($this->routeRecordId('ticket', 'id')),
            ],
            'issued_at' => ['nullable', 'date'],
        ];
    }
}
