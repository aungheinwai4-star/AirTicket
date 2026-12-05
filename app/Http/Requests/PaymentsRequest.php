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
        return [
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'payment_method_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'payment_status_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'currency_id' => ['required', 'integer', 'exists:master_data_items,id'],
            'transaction_reference' => [
                'nullable',
                'string',
                'max:100',
                Rule::unique('payments', 'transaction_reference')->ignore($this->routeRecordId('payment', 'id')),
            ],
            'gateway_name' => ['nullable', 'string', 'max:100'],
            'gateway_transaction_id' => [
                'nullable',
                'string',
                'max:150',
                Rule::unique('payments', 'gateway_transaction_id')
                    ->where(fn ($query) => $query->where('gateway_name', $this->input('gateway_name')))
                    ->ignore($this->routeRecordId('payment', 'id')),
            ],
            'failure_reason' => ['nullable', 'string', 'max:2000'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0'],
            'paid_at' => ['nullable', 'date'],
        ];
    }
}
