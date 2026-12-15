<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PaymentsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        $id = $this->routeRecordId('payment', 'id');

        return [
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'payment_method_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->whereIn('master_data_category_id', function ($category) {
                        $category->select('id')->from('master_data_categories')->where('key', 'payment-method');
                    })),
            ],
            'payment_status_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->whereIn('master_data_category_id', function ($category) {
                        $category->select('id')->from('master_data_categories')->where('key', 'payment-status');
                    })),
            ],
            'currency_id' => [
                'required',
                'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->whereIn('master_data_category_id', function ($category) {
                        $category->select('id')->from('master_data_categories')->where('key', 'currency');
                    })),
            ],
            'transaction_reference' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('payments', 'transaction_reference')->ignore($id),
            ],
            'gateway_name' => ['nullable', 'string', 'max:100'],
            'gateway_transaction_id' => [
                'nullable',
                'string',
                'max:150',
                Rule::unique('payments', 'gateway_transaction_id')
                    ->where(fn ($query) => $query->where('gateway_name', $this->input('gateway_name')))
                    ->ignore($id),
            ],
            'failure_reason' => ['nullable', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'min:0', 'max:9999999999.99'],
            'paid_at' => ['nullable', 'date'],
        ];
    }
}
