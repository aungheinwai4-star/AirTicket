<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;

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
            'add_on_type_id' => ['required', 'integer', $this->masterDataItemInCategory('add-on-type')],
            'currency_id' => ['required', 'integer', $this->masterDataItemInCategory('currency')],
            'status_id' => ['required', 'integer', $this->masterDataItemInCategory('status')],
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
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ];
    }

    private function masterDataItemInCategory(string $key): \Illuminate\Validation\Rules\Exists
    {
        return Rule::exists('master_data_items', 'id')->where(fn ($query) =>
            $query->whereIn('master_data_category_id', DB::table('master_data_categories')->select('id')->where('key', $key))
        );
    }
}
