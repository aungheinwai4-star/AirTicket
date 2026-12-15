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
        $id = $this->routeRecordId('ticket', 'id');

        return [
            'booking_seat_id' => [
                'required',
                'integer',
                Rule::exists('booking_seats', 'id'),
            ],
            'ticket_status_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->whereIn('master_data_category_id', function ($category) {
                        $category->select('id')->from('master_data_categories')->where('key', 'ticket-status');
                    })),
            ],
            'ticket_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('tickets', 'ticket_number')->ignore($id),
            ],
            'issued_at' => ['nullable', 'date'],
        ];
    }
}
