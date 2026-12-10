<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\CustomerSeatSelection;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;

class CustomerSeatSelectionRequest extends FormRequest
{
    public function authorize(CustomerSeatSelection $customerSeatSelection): bool
    {
        $user = $this->user();
        $bookingId = $this->input('booking_id');

        return $user instanceof User
            && is_numeric($bookingId)
            && $customerSeatSelection->canAccessBooking($user, (int) $bookingId);
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', 'min:1'],
            'skip_seats' => ['sometimes', 'boolean'],
            'selections' => ['sometimes', 'array'],
            'selections.*' => ['array'],
            'selections.*.*' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function customer(): User
    {
        $user = $this->user();

        if (! $user instanceof User) {
            throw new AuthorizationException;
        }

        return $user;
    }
}
