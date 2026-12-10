<?php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class BookingPassengersRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['has_no_given_name' => $this->boolean('has_no_given_name')]);
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', 'exists:bookings,id'],
            'gender_id' => ['nullable', 'integer', 'exists:master_data_items,id'],
            'title' => ['nullable', 'string', 'max:30'],
            'has_no_given_name' => ['sometimes', 'boolean'],
            'passenger_type' => ['required', Rule::in(['adult', 'child', 'infant'])],
            'first_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'date_of_birth' => ['required', 'date', 'before:today'],
            'passport_number' => ['nullable', 'string', 'max:50'],
            'passport_issue_place' => ['nullable', 'string', 'max:100'],
            'passport_expiry' => ['nullable', 'date'],
            'nationality' => ['nullable', 'string', 'exists:countries,iso2'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (trim((string) $this->input('first_name')) === '' && ! $this->boolean('has_no_given_name')) {
                $validator->errors()->add('first_name', 'Enter a given name or indicate that the passenger has no given name.');
            }
        });
    }
}