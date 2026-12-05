<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AirlinesRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:150'],
            'airline_code' => [
                'required',
                'string',
                'size:3',
                Rule::unique('airlines', 'airline_code')->ignore($this->routeRecordId('airline', 'id')),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }
}
