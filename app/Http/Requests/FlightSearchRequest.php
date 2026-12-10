<?php

namespace App\Http\Requests;

use App\Services\MasterDataItems;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class FlightSearchRequest extends FormRequest
{
    protected function failedValidation(ValidatorContract $validator): void
    {
        if ($this->isMethod('GET') && $this->routeIs('home')) {
            throw new HttpResponseException(
                redirect()->route('home')->withErrors($validator)->withInput()
            );
        }

        parent::failedValidation($validator);
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        if (! $this->hasSearch()) {
            return [
                'destination' => ['sometimes', 'string', 'exists:airports,airport_code'],
            ];
        }

        return [
            'from' => ['required', 'string', 'exists:airports,airport_code'],
            'to' => ['required', 'string', 'different:from', 'exists:airports,airport_code'],
            'depart_date' => ['required', 'date', 'after_or_equal:today'],
            'date_window_start' => ['sometimes', 'date', 'before_or_equal:depart_date'],
            'return_date' => ['nullable', 'required_if:trip_type,round_trip', 'date', 'after_or_equal:depart_date'],
            'trip_type' => ['required', Rule::in(['one_way', 'round_trip'])],
            'adults' => ['required', 'integer', 'min:1', 'max:9'],
            'children' => ['required', 'integer', 'min:0', 'max:8'],
            'infants' => ['required', 'integer', 'min:0', 'max:8'],
            'cabin' => [
                'required',
                'string',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if (! app(MasterDataItems::class)->findActiveByCategoryAndKey('seat-class', (string) $value)) {
                        $fail("The {$attribute} selection must be an active cabin class.");
                    }
                },
            ],
            'airline' => ['sometimes', 'string', 'max:20'],
            'sort' => ['sometimes', Rule::in(['price', 'departure'])],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (! $this->hasSearch() || $validator->errors()->isNotEmpty()) {
                return;
            }

            $passengers = (int) $this->input('adults')
                + (int) $this->input('children')
                + (int) $this->input('infants');

            if ($passengers > 9) {
                $validator->errors()->add('adults', 'A maximum of 9 passengers can be booked at once.');
            }

            if ((int) $this->input('infants') > (int) $this->input('adults')) {
                $validator->errors()->add('infants', 'Each infant must travel with an adult.');
            }

            if (
                $this->filled('date_window_start')
                && Carbon::parse($this->input('depart_date'))
                    ->greaterThan(Carbon::parse($this->input('date_window_start'))->addDays(4))
            ) {
                $validator->errors()->add(
                    'date_window_start',
                    'The date window must include the selected departure date.'
                );
            }
        });
    }

    public function hasSearch(): bool
    {
        return $this->has('from')
            || $this->has('to')
            || $this->has('depart_date');
    }
}
