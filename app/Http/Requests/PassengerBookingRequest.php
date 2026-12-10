<?php

namespace App\Http\Requests;

use App\Services\MasterDataItems;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PassengerBookingRequest extends FlightSelectionRequest
{
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'passengers' => ['required', 'array', 'min:1', 'max:9'],
            'passengers.*' => ['required', 'array'],
            'passengers.*.title' => [
                'nullable',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ($value !== null && $value !== ''
                        && ! app(MasterDataItems::class)->findActiveByCategoryAndKey('passenger-title', (string) $value)) {
                        $fail("Select a valid passenger title for {$attribute}.");
                    }
                },
            ],
            'passengers.*.has_no_given_name' => ['sometimes', 'boolean'],
            'passengers.*.first_name' => ['nullable', 'string', 'max:100'],
            'passengers.*.last_name' => ['required', 'string', 'max:100'],
            'passengers.*.date_of_birth' => ['required', 'date', 'before:depart_date'],
            'passengers.*.gender' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! app(MasterDataItems::class)->findActiveByCategoryAndKey('gender', (string) $value)) {
                        $fail("Select a valid passenger gender for {$attribute}.");
                    }
                },
            ],
            'passengers.*.nationality' => ['nullable', 'string', 'exists:countries,iso2'],
            'passengers.*.passport_number' => ['nullable', 'string', 'max:50'],
            'passengers.*.passport_issue_place' => ['nullable', 'string', 'max:100'],
            'passengers.*.passport_expiry' => ['nullable', 'date', 'after:today'],
            'contact' => ['required', 'array'],
            'contact.email' => ['nullable', 'email', 'max:150'],
            'contact.phone_country_code' => ['nullable', 'string', 'max:10'],
            'contact.phone' => ['nullable', 'string', 'max:30'],
            'contact.no_mobile' => ['sometimes', 'boolean'],
            'contact.marketing' => ['sometimes', 'boolean'],
            'contact.updates' => ['required', Rule::in(['sms', 'whatsapp'])],
        ]);
    }

    public function withValidator(Validator $validator): void
    {
        parent::withValidator($validator);

        $validator->after(function (Validator $validator): void {
            $expected = (int) $this->input('adults', 0)
                + (int) $this->input('children', 0)
                + (int) $this->input('infants', 0);
            if (\count((array) $this->input('passengers', [])) !== $expected) {
                $validator->errors()->add('passengers', 'Enter details for every traveler in the search.');
            }

            foreach ((array) $this->input('passengers', []) as $index => $passenger) {
                if (
                    empty($passenger['first_name'])
                    && ! filter_var($passenger['has_no_given_name'] ?? false, FILTER_VALIDATE_BOOLEAN)
                ) {
                    $validator->errors()->add(
                        "passengers.{$index}.first_name",
                        'Enter a given name or indicate that the passport has no given name.'
                    );
                }
            }
        });
    }
}
