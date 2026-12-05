<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AddOnsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'airline_id' => ['nullable', 'integer', 'exists:airlines,id'],
            'add_on_type_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'currency_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'name' => ['required', 'string', 'max:150'],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('add_ons', 'code')->ignore($this->routeRecordId('addon', 'addOn', 'id')),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'price' => ['sometimes', 'numeric', 'decimal:0,2', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
