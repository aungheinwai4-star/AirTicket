<?php

namespace App\Services;

use App\Contracts\BookingInterface;
use App\Models\Booking;
use App\Models\BookingAddOn;
use App\Models\BookingSeat;
use App\Models\Flight;
use App\Models\MasterDataItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Bookings extends Common
{
    public function __construct(BookingInterface $bookings)
    {
        parent::__construct($bookings);
    }

    public function create(array $data): Model
    {
        $this->validateReferences($data);

        $data['booked_at'] = $data['booked_at'] ?? now();
        $data['cancelled_at'] = $this->isCancelledStatus((int) $data['status_id']) ? now() : null;
        $data['total_amount'] = '0.00';

        return DB::transaction(function () use ($data): Booking {
            /** @var Booking $booking */
            $booking = parent::create($data);

            return $this->refreshTotalAmount($booking);
        });
    }

    public function update(int $id, array $data): Model
    {
        $this->validateReferences($data);
        /** @var Booking $existingBooking */
        $existingBooking = $this->repository->findById($id);
        $isCancelled = $this->isCancelledStatus((int) $data['status_id']);
        $data['cancelled_at'] = $isCancelled
            ? ($existingBooking->cancelled_at ?? now())
            : null;

        return DB::transaction(function () use ($id, $data): Booking {
            /** @var Booking $booking */
            $booking = parent::update($id, $data);

            return $this->refreshTotalAmount($booking);
        });
    }

    public function delete(int $id): bool
    {
        /** @var Booking $booking */
        $booking = $this->repository->findById($id);

        if ($booking->passengers()->exists() || $booking->payments()->exists()) {
            throw ValidationException::withMessages([
                'booking' => 'Bookings with passengers or payments cannot be deleted. Cancel the booking instead.',
            ]);
        }

        return parent::delete($id);
    }

    public function getFormData(?Booking $booking = null): array
    {
        $users = User::query()
            ->orderBy('email')
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'email']);
        $flights = Flight::query()
            ->with(['airline:id,name,airline_code'])
            ->orderByDesc('departure_datetime')
            ->get(['id', 'airline_id', 'flight_number', 'departure_datetime']);
        $statuses = $this->masterDataOptions('booking-status', $booking?->status_id);
        $currencies = $this->masterDataOptions('currency', $booking?->currency_id);

        return compact('users', 'flights', 'statuses', 'currencies');
    }

    public function calculateTotalAmount(Booking $booking): string
    {
        $seats = BookingSeat::query()
            ->whereHas('passenger', fn ($query) => $query->where('booking_id', $booking->getKey()));
        $addOns = BookingAddOn::query()
            ->whereHas('passenger', fn ($query) => $query->where('booking_id', $booking->getKey()));

        if (
            (clone $seats)->where('currency_id', '!=', $booking->currency_id)->exists()
            || (clone $addOns)->where('currency_id', '!=', $booking->currency_id)->exists()
        ) {
            throw ValidationException::withMessages([
                'currency_id' => 'All seats and add-ons in a booking must use the booking currency.',
            ]);
        }

        $seatTotalCents = $this->amountInCents((clone $seats)->sum('seat_price'));
        $addOnTotalCents = $this->amountInCents((clone $addOns)->sum('total_price'));
        $totalCents = $seatTotalCents + $addOnTotalCents;

        return \sprintf('%d.%02d', intdiv($totalCents, 100), $totalCents % 100);
    }

    private function refreshTotalAmount(Booking $booking): Booking
    {
        $booking->forceFill([
            'total_amount' => $this->calculateTotalAmount($booking),
        ])->save();

        return $booking;
    }

    private function masterDataOptions(string $categoryKey, ?int $selectedId)
    {
        return MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', $categoryKey))
            ->where(function ($query) use ($selectedId): void {
                $query->where('is_active', true);

                if ($selectedId !== null) {
                    $query->orWhere('id', $selectedId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function validateReferences(array $data): void
    {
        $categories = [
            'status_id' => 'booking-status',
            'currency_id' => 'currency',
        ];

        foreach ($categories as $field => $categoryKey) {
            $isValidItem = MasterDataItem::query()
                ->whereKey($data[$field])
                ->whereHas('category', fn ($query) => $query->where('key', $categoryKey))
                ->exists();

            if (! $isValidItem) {
                throw ValidationException::withMessages([
                    $field => "The selected item must belong to the {$categoryKey} category.",
                ]);
            }
        }
    }

    private function isCancelledStatus(int $statusId): bool
    {
        return MasterDataItem::query()
            ->whereKey($statusId)
            ->where('key', 'cancelled')
            ->whereHas('category', fn ($query) => $query->where('key', 'booking-status'))
            ->exists();
    }

    private function amountInCents(int|float|string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', (string) $amount, 2), 2, '');

        return (int) $whole * 100 + (int) substr(str_pad($fraction, 2, '0'), 0, 2);
    }
}
