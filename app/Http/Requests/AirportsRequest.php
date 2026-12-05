<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AirportsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'address_id' => ['required', 'integer', 'exists:addresses,id'],
            'airport_code' => [
                'required',
                'string',
                'size:3',
                Rule::unique('airports', 'airport_code')->ignore($this->routeRecordId('airport', 'id')),
            ],
            'name' => ['required', 'string', 'max:150'],
            'latitude' => ['nullable', 'numeric', 'decimal:0,7', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'decimal:0,7', 'between:-180,180'],
            'timezone' => ['required', 'string', 'timezone', 'max:100'],
            'description' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
