<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FaresRequest extends FormRequest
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
            'seat_class_id' => [
                'required',
                'integer',
                'exists:master_data_items,id',
                Rule::unique('fares', 'seat_class_id')
                    ->where(fn ($query) => $query->where('flight_id', $this->input('flight_id')))
                    ->ignore($this->routeRecordId('fare', 'id')),
            ],
            'currency_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'base_fare' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'tax_amount' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'service_fee' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'total_fare' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'is_promotional' => ['sometimes', 'boolean'],
            'cabin_baggage_kg' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
            'checked_baggage_kg' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0', 'max:999999'],
        ];
    }
}
