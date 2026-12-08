<?php

namespace App\Services;

use App\Contracts\BookingPassengerInterface;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class BookingPassengers extends Common
{
    public function __construct(BookingPassengerInterface $bookingPassengers)
    {
        parent::__construct($bookingPassengers);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()
            ->with([
                'booking:id,flight_id,booking_reference,pnr',
                'booking.flight:id,flight_number',
                'gender:id,value,label',
            ])
            ->withCount(['bookingSeats', 'bookingAddOns']);

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('passport_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn (Builder $bookingQuery) => $bookingQuery
                        ->where('booking_reference', 'like', "%{$search}%")
                        ->orWhere('pnr', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['booking_id'])) {
            $query->where('booking_id', $filters['booking_id']);
        }

        $passengers = $query
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(15)
            ->withQueryString();

        $passengers->getCollection()->each(fn (BookingPassenger $passenger) => $this->addCalculatedDetails($passenger));

        return $passengers;
    }

    public function getIndexData(): array
    {
        return [
            'bookings' => $this->bookingOptions(),
        ];
    }

    public function getFormData(?BookingPassenger $passenger = null): array
    {
        return [
            'bookings' => $this->bookingOptions(),
            'genders' => $this->genderOptions($passenger?->gender_id),
        ];
    }

    public function create(array $data): Model
    {
        $this->validateReferences($data);

        return parent::create($data);
    }

    public function update(int $id, array $data): Model
    {
        /** @var BookingPassenger $passenger */
        $passenger = $this->repository->findById($id);
        $this->validateReferences($data, $passenger);

        if (
            (int) $passenger->booking_id !== (int) $data['booking_id']
            && ($passenger->bookingSeats()->exists() || $passenger->bookingAddOns()->exists())
        ) {
            throw ValidationException::withMessages([
                'booking_id' => 'A passenger with assigned seats or add-ons cannot be moved to another booking.',
            ]);
        }

        return parent::update($id, $data);
    }

    public function findById(int $id): BookingPassenger
    {
        /** @var BookingPassenger $passenger */
        $passenger = parent::findById($id);
        $passenger->load([
            'booking.flight',
            'booking.user',
            'gender',
            'bookingSeats',
            'bookingAddOns',
        ]);

        return $this->addCalculatedDetails($passenger);
    }

    public function delete(int $id): bool
    {
        /** @var BookingPassenger $passenger */
        $passenger = $this->repository->findById($id);

        if ($passenger->bookingSeats()->exists() || $passenger->bookingAddOns()->exists()) {
            throw ValidationException::withMessages([
                'booking_passenger' => 'Passengers with assigned seats or add-ons cannot be deleted.',
            ]);
        }

        return parent::delete($id);
    }

    private function bookingOptions()
    {
        return Booking::query()
            ->with([
                'flight:id,flight_number',
                'user:id,first_name,last_name,email',
            ])
            ->orderByDesc('booked_at')
            ->orderByDesc('id')
            ->get(['id', 'user_id', 'flight_id', 'booking_reference', 'pnr', 'booked_at']);
    }

    private function genderOptions(?int $selectedId = null)
    {
        return MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'gender'))
            ->where(function (Builder $query) use ($selectedId): void {
                $query->where('is_active', true);

                if ($selectedId !== null) {
                    $query->orWhere('id', $selectedId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function validateReferences(array $data, ?BookingPassenger $current = null): void
    {
        if (! Booking::query()->whereKey($data['booking_id'])->exists()) {
            throw ValidationException::withMessages([
                'booking_id' => 'The selected booking is not available.',
            ]);
        }

        if (empty($data['gender_id'])) {
            return;
        }

        $isValidGender = MasterDataItem::query()
            ->whereKey($data['gender_id'])
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'gender'))
            ->where(function (Builder $query) use ($current): void {
                $query->where('is_active', true);

                if ($current?->gender_id !== null) {
                    $query->orWhere('id', $current->gender_id);
                }
            })
            ->exists();

        if (! $isValidGender) {
            throw ValidationException::withMessages([
                'gender_id' => 'The selected item must be an active passenger gender.',
            ]);
        }
    }

    private function addCalculatedDetails(BookingPassenger $passenger): BookingPassenger
    {
        $firstName = (string) $passenger->getAttribute('first_name');
        $lastName = (string) $passenger->getAttribute('last_name');
        $passenger->setAttribute('full_name', trim($firstName.' '.$lastName));
        $passenger->setAttribute('age', $passenger->date_of_birth?->age);

        return $passenger;
    }
}
