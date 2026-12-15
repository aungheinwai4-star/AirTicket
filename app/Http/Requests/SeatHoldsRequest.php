<?php

namespace App\Http\Requests;

use App\Http\Requests\Concerns\ResolvesRouteRecordId;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SeatHoldsRequest extends FormRequest
{
    use ResolvesRouteRecordId;

    public function authorize(): bool
    {
        return $this->user()?->can('manage flights') ?? false;
    }

    public function rules(): array
    {
        return [
            'flight_seat_id' => [
                'required',
                'integer',
                'exists:flight_seats,id',
                Rule::unique('seat_holds', 'flight_seat_id')->ignore($this->routeRecordId('seatHold', 'seat_hold', 'id')),
            ],
            'user_id' => [
                Rule::requiredIf(fn (): bool => ! $this->isGuestHold()),
                'nullable',
                'integer',
                'exists:users,id',
            ],
            'expires_at' => ['required', 'date', 'after:now'],
        ];
    }

    private function isGuestHold(): bool
    {
        $id = $this->routeRecordId('seatHold', 'seat_hold', 'id');

        if ($id === null) {
            return false;
        }

        return \App\Models\SeatHold::query()
            ->whereKey($id)
            ->whereNull('user_id')
            ->whereNotNull('booking_passenger_id')
            ->exists();
    }
}
