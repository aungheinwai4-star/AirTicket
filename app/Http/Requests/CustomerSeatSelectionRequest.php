<?php

namespace App\Http\Requests;

use App\Models\User;
use App\Services\CustomerSeatSelection;
use Illuminate\Foundation\Http\FormRequest;

class CustomerSeatSelectionRequest extends FormRequest
{
    public function authorize(CustomerSeatSelection $customerSeatSelection): bool
    {
        $user = $this->user();
        $bookingId = $this->input('booking_id');

        return is_numeric($bookingId)
            && $customerSeatSelection->canAccessBooking(
                $user instanceof User ? $user : null,
                (int) $bookingId,
                $this->session()->get('customer_booking_token')
            );
    }

    public function rules(): array
    {
        return [
            'booking_id' => ['required', 'integer', 'min:1'],
            'selections' => ['sometimes', 'array'],
            'selections.*' => ['array'],
            'selections.*.*' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function customer(): ?User
    {
        $user = $this->user();
        return $user instanceof User ? $user : null;
    }

    public function guestToken(): ?string
    {
        $token = $this->session()->get('customer_booking_token');
        return is_string($token) ? $token : null;
    }
}
