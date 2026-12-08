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
            'location' => ['required', 'array'],
            'location.country_id' => ['required', 'integer', 'exists:countries,id'],
            'location.state_id' => [
                'nullable',
                'integer',
                Rule::exists('states', 'id')->where('country_id', $this->input('location.country_id')),
            ],
            'location.district_id' => [
                'nullable',
                'integer',
                Rule::exists('districts', 'id')->where('state_id', $this->input('location.state_id')),
            ],
            'location.address_line_1' => ['required', 'string', 'max:255'],
            'location.address_line_2' => ['nullable', 'string', 'max:255'],
            'location.building_name' => ['nullable', 'string', 'max:255'],
            'location.unit_number' => ['nullable', 'string', 'max:50'],
            'location.postal_code' => ['nullable', 'string', 'max:20'],
            'location.landmark' => ['nullable', 'string', 'max:255'],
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
