<?php

namespace App\Http\Requests;

use App\Services\MasterDataItems;
use Illuminate\Support\Carbon;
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
            'passengers.*.first_name' => ['bail', 'nullable', 'string', 'max:100', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s.\'-]*$/u'],
            'passengers.*.last_name' => ['bail', 'required', 'string', 'max:100', 'regex:/^[\p{L}\p{M}][\p{L}\p{M}\s.\'-]*$/u'],
            'passengers.*.date_of_birth' => ['bail', 'required', 'date', 'before:depart_date'],
            'passengers.*.gender' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! app(MasterDataItems::class)->findActiveByCategoryAndKey('gender', (string) $value)) {
                        $fail("Select a valid passenger gender for {$attribute}.");
                    }
                },
            ],
            'passengers.*.nationality' => ['bail', 'required', 'string', 'exists:countries,iso2'],
            'passengers.*.passport_number' => ['bail', 'required', 'string', 'max:50'],
            'passengers.*.passport_issue_place' => ['bail', 'required', 'string', 'max:100'],
            'passengers.*.passport_expiry' => ['bail', 'required', 'date'],
            'contact' => ['required', 'array'],
            'contact.phone_country_code' => ['bail', 'required_without:contact.no_mobile', 'string', 'max:10', 'regex:/^\+[1-9][0-9]{0,2}$/'],
            'contact.phone' => ['bail', 'required_without:contact.no_mobile', 'string', 'max:30', 'regex:/^[0-9\s().-]+$/'],
            'contact.no_mobile' => ['sometimes', 'boolean'],
            'contact.marketing' => ['sometimes', 'boolean'],
            'contact.updates' => ['sometimes', Rule::in(['sms', 'whatsapp'])],
        ]);
    }

    public function messages(): array
    {
        return [
            'passengers.*.first_name.regex' => 'Please enter a valid first name.',
            'passengers.*.last_name.required' => 'please enter your last name.',
            'passengers.*.last_name.regex' => 'Please enter a valid last name.',
            'passengers.*.date_of_birth.required' => 'Please enter your date of birth.',
            'passengers.*.date_of_birth.date' => 'Please enter your date of birth.',
            'passengers.*.date_of_birth.before' => 'Please enter your date of birth.',
            'passengers.*.nationality.required' => 'Please select your nationality.',
            'passengers.*.nationality.exists' => 'Please select a valid nationality.',
            'passengers.*.passport_number.required' => 'Please enter your passport number.',
            'passengers.*.passport_issue_place.required' => 'Please enter the passport place of issue.',
            'passengers.*.passport_expiry.required' => 'Please enter your passport expiry date.',
            'passengers.*.passport_expiry.date' => 'Please enter a valid passport expiry date.',
            'contact.phone_country_code.required_without' => 'Please enter your country code.',
            'contact.phone_country_code.regex' => 'Please enter a valid country code.',
            'contact.phone.required_without' => 'Please enter your mobile number.',
            'contact.phone.regex' => 'Please enter a valid mobile number.',
        ];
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
                if (! \is_array($passenger)) {
                    continue;
                }

                if (
                    empty($passenger['first_name'])
                    && ! filter_var($passenger['has_no_given_name'] ?? false, FILTER_VALIDATE_BOOLEAN)
                ) {
                    $validator->errors()->add(
                        "passengers.{$index}.first_name",
                        'Please enter your first name.'
                    );
                }

                $expiryKey = "passengers.{$index}.passport_expiry";
                $lastFlightDateKey = $this->input('trip_type') === 'round_trip' ? 'return_date' : 'depart_date';
                $expiryDate = $passenger['passport_expiry'] ?? null;
                $lastFlightDate = $this->input($lastFlightDateKey);
                if (
                    \is_string($expiryDate)
                    && $expiryDate !== ''
                    && \is_string($lastFlightDate)
                    && $lastFlightDate !== ''
                    && ! $validator->errors()->has($expiryKey)
                    && ! $validator->errors()->has($lastFlightDateKey)
                    && Carbon::parse($expiryDate)->lt(Carbon::parse($lastFlightDate))
                ) {
                    $validator->errors()->add(
                        $expiryKey,
                        'Passport expiry date must be on or after the last flight date.'
                    );
                }
            }

            if (! $this->boolean('contact.no_mobile')) {
                $countryCodeKey = 'contact.phone_country_code';
                $phoneKey = 'contact.phone';
                $countryCode = $this->input($countryCodeKey);
                $phone = $this->input($phoneKey);
                if (
                    \is_string($countryCode)
                    && $countryCode !== ''
                    && \is_string($phone)
                    && $phone !== ''
                    && ! $validator->errors()->has($countryCodeKey)
                    && ! $validator->errors()->has($phoneKey)
                ) {
                    $countryDigits = preg_replace('/\D+/', '', $countryCode);
                    $localDigits = preg_replace('/\D+/', '', $phone);
                    if (substr($localDigits, 0, 1) === '0') {
                        $localDigits = substr($localDigits, 1);
                    }

                    $totalDigits = \strlen($countryDigits.$localDigits);
                    if ($totalDigits < 7 || $totalDigits > 15) {
                        $validator->errors()->add($phoneKey, 'Please enter a valid mobile number.');
                    }
                }
            }
        });
    }
}
