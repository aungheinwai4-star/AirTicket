<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BookingsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'marketing_opt_in' => $this->boolean('marketing_opt_in'),
            'has_no_mobile' => $this->boolean('has_no_mobile'),
        ]);
    }

    public function rules(): array
    {
        $id = $this->routeRecordId('booking', 'id');

        return [
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'flight_id' => ['required', 'integer', 'exists:flights,id'],
            'status_id' => [
                'required', 'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->whereIn('master_data_category_id', function ($category) {
                        $category->select('id')->from('master_data_categories')->where('key', 'booking-status');
                    })),
            ],
            'currency_id' => [
                'required', 'integer',
                Rule::exists('master_data_items', 'id')->where(fn ($query) => $query
                    ->whereIn('master_data_category_id', function ($category) {
                        $category->select('id')->from('master_data_categories')->where('key', 'currency');
                    })),
            ],
            'booking_reference' => [
                'required', 'string', 'max:30',
                Rule::unique('bookings', 'booking_reference')->ignore($id),
            ],
            'pnr' => ['nullable', 'string', 'max:20', Rule::unique('bookings', 'pnr')->ignore($id)],
            'contact_email' => ['nullable', 'email', 'max:150'],
            'contact_phone_country_code' => ['nullable', 'string', 'max:10'],
            'contact_phone' => ['nullable', 'string', 'max:30'],
            'contact_updates' => ['nullable', Rule::in(['email', 'sms', 'whatsapp', 'both', 'none'])],
            'marketing_opt_in' => ['sometimes', 'boolean'],
            'has_no_mobile' => ['sometimes', 'boolean'],
        ];
    }
}
