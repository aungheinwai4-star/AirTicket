<?php

namespace App\Services;

use App\Contracts\BookingPassengerInterface;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\Country;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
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
                'booking:id,user_id,flight_id,status_id,booking_reference,pnr,booked_at,contact_email,contact_phone',
                'booking.flight:id,flight_number',
                'booking.status:id,key,value,label',
                'gender:id,value,label',
            ])
            ->withCount(['bookingSeats', 'bookingAddOns']);

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'booking_id' => ['nullable', 'integer', 'exists:bookings,id'],
            'status' => ['nullable', 'string', 'max:50'],
            'sort' => ['nullable', Rule::in(['name', 'newest', 'oldest'])],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $passengerQuery) use ($search): void {
                $passengerQuery->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('passport_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn (Builder $bookingQuery) => $bookingQuery
                        ->where('booking_reference', 'like', "%{$search}%")
                        ->orWhere('pnr', 'like', "%{$search}%")
                        ->orWhere('contact_email', 'like', "%{$search}%")
                        ->orWhere('contact_phone', 'like', "%{$search}%")
                        ->orWhereHas('flight', fn (Builder $flightQuery) => $flightQuery
                            ->where('flight_number', 'like', "%{$search}%")));
            });
        }

        if (! empty($filters['booking_id'])) {
            $query->where('booking_id', $filters['booking_id']);
        }

        if (! empty($filters['status'])) {
            $query->whereHas('booking.status', fn (Builder $statusQuery) => $statusQuery
                ->where('key', $filters['status']));
        }

        $sort = $filters['sort'] ?? 'newest';
        if ($sort === 'name') {
            $query->orderBy('last_name')->orderBy('first_name');
        } else {
            $query->orderBy('created_at', $sort === 'newest' ? 'desc' : 'asc');
        }

        $passengers = $query->paginate(15)->withQueryString();
        $passengers->getCollection()->each(fn (BookingPassenger $passenger) => $this->addCalculatedDetails($passenger));

        return $passengers;
    }

    public function getIndexData(): array
    {
        return ['bookings' => $this->bookingOptions(), 'statuses' => $this->bookingStatuses()];
    }

    public function getFormData(?BookingPassenger $passenger = null): array
    {
        return [
            'bookings' => $this->bookingOptions(),
            'genders' => $this->masterDataOptions('gender', $passenger?->gender_id),
            'titles' => $this->titleOptions($passenger?->title),
            'countries' => Country::query()->orderBy('name')->get(['iso2', 'name']),
        ];
    }

    public function create(array $data): Model
    {
        $data = $this->normalizeForStorage($data);
        $this->validateReferences($data);

        return parent::create($data);
    }

    public function update(int $id, array $data): Model
    {
        /** @var BookingPassenger $passenger */
        $passenger = $this->repository->findById($id);
        $data = $this->normalizeForStorage($data);
        $this->validateReferences($data, $passenger);

        if ((int) $passenger->booking_id !== (int) $data['booking_id']
            && ($passenger->bookingSeats()->exists() || $passenger->bookingAddOns()->exists()
                || $passenger->bookingLegFares()->exists() || $passenger->seatHolds()->exists())) {
            throw ValidationException::withMessages([
                'booking_id' => 'A passenger with assigned seats, fares, or add-ons cannot be moved to another booking.',
            ]);
        }

        return parent::update($id, $data);
    }

    public function findById(int $id): BookingPassenger
    {
        /** @var BookingPassenger $passenger */
        $passenger = parent::findById($id);
        $passenger->load([
            'booking.flight', 'booking.status', 'booking.user', 'gender',
            'bookingSeats', 'bookingAddOns', 'bookingLegFares',
        ]);

        return $this->addCalculatedDetails($passenger);
    }

    public function bookingHistory(BookingPassenger $passenger): Collection
    {
        $query = BookingPassenger::query();
        $passportNumber = trim((string) $passenger->passport_number);

        if ($passportNumber !== '') {
            $query->where('passport_number', $passportNumber);
        } else {
            $firstName = trim((string) $passenger->first_name);
            $lastName = trim((string) $passenger->last_name);
            $email = trim((string) ($passenger->email ?: $passenger->booking?->contact_email));
            $phone = trim((string) ($passenger->phone ?: $passenger->booking?->contact_phone));

            if ($email !== '' || $phone !== '') {
                $query->where('first_name', $firstName)->where('last_name', $lastName)
                    ->where(function (Builder $identityQuery) use ($email, $phone): void {
                        if ($email !== '') {
                            $identityQuery->where('email', $email)
                                ->orWhereHas('booking', fn (Builder $bookingQuery) => $bookingQuery->where('contact_email', $email));
                        }
                        if ($phone !== '') {
                            $method = $email !== '' ? 'orWhere' : 'where';
                            $identityQuery->{$method}('phone', $phone)
                                ->orWhereHas('booking', fn (Builder $bookingQuery) => $bookingQuery->where('contact_phone', $phone));
                        }
                    });
            } else {
                $query->whereKey($passenger->getKey());
            }
        }

        return $query->with([
            'booking:id,user_id,flight_id,status_id,booking_reference,pnr,booked_at,contact_email,contact_phone',
            'booking.flight:id,flight_number', 'booking.status:id,key,value,label',
        ])->get()
            ->each(fn (BookingPassenger $record) => $this->addCalculatedDetails($record))
            ->sortByDesc(fn (BookingPassenger $record) => $record->booking?->booked_at)
            ->values();
    }

    public function delete(int $id): bool
    {
        /** @var BookingPassenger $passenger */
        $passenger = $this->repository->findById($id);

        if ($passenger->bookingSeats()->exists() || $passenger->bookingAddOns()->exists()
            || $passenger->bookingLegFares()->exists() || $passenger->seatHolds()->exists()) {
            throw ValidationException::withMessages([
                'passenger' => 'A passenger with linked seats, fares, add-ons, or seat holds cannot be deleted.',
            ]);
        }

        return parent::delete($id);
    }

    private function bookingOptions()
    {
        return Booking::query()->with(['flight:id,flight_number'])
            ->orderByDesc('booked_at')->orderByDesc('id')
            ->get(['id', 'flight_id', 'booking_reference', 'pnr', 'booked_at']);
    }

    private function bookingStatuses()
    {
        return MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'booking-status'))
            ->orderBy('sort_order')->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function titleOptions(?string $selectedKey = null)
    {
        return MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', 'passenger-title'))
            ->where(function (Builder $query) use ($selectedKey): void {
                $query->where('is_active', true);
                if ($selectedKey !== null) $query->orWhere('key', $selectedKey);
            })
            ->orderBy('sort_order')->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function masterDataOptions(string $categoryKey, ?int $selectedId = null)
    {
        return MasterDataItem::query()
            ->whereHas('category', fn (Builder $query) => $query->where('key', $categoryKey))
            ->where(function (Builder $query) use ($selectedId): void {
                $query->where('is_active', true);
                if ($selectedId !== null) $query->orWhere('id', $selectedId);
            })
            ->orderBy('sort_order')->orderBy('value')
            ->get(['id', 'key', 'value', 'label']);
    }

    private function validateReferences(array $data, ?BookingPassenger $current = null): void
    {
        if (! Booking::query()->whereKey($data['booking_id'])->exists()) {
            throw ValidationException::withMessages(['booking_id' => 'The selected booking is not available.']);
        }

        if (! empty($data['gender_id'])) {
            $validGender = MasterDataItem::query()->whereKey($data['gender_id'])
                ->whereHas('category', fn (Builder $query) => $query->where('key', 'gender'))
                ->where(fn (Builder $query) => $query->where('is_active', true)
                    ->when($current?->gender_id, fn (Builder $query, int $id) => $query->orWhere('id', $id)))
                ->exists();
            if (! $validGender) throw ValidationException::withMessages(['gender_id' => 'Choose an active passenger gender.']);
        }

        if (! empty($data['title'])) {
            $validTitle = MasterDataItem::query()->where('key', $data['title'])
                ->whereHas('category', fn (Builder $query) => $query->where('key', 'passenger-title'))
                ->where('is_active', true)->exists();
            if (! $validTitle && $current?->title !== $data['title']) {
                throw ValidationException::withMessages(['title' => 'Choose an active passenger title.']);
            }
        }
    }

    private function normalizeForStorage(array $data): array
    {
        $data['has_no_given_name'] = (bool) ($data['has_no_given_name'] ?? false);
        $data['first_name'] = $data['has_no_given_name'] ? '' : trim((string) ($data['first_name'] ?? ''));
        $data['last_name'] = trim($data['last_name']);
        foreach (['title', 'passport_number', 'passport_issue_place', 'nationality', 'phone', 'email'] as $field) {
            $data[$field] = isset($data[$field]) && trim((string) $data[$field]) !== '' ? trim((string) $data[$field]) : null;
        }
        return $data;
    }

    private function addCalculatedDetails(BookingPassenger $passenger): BookingPassenger
    {
        $name = trim((string) $passenger->first_name.' '.(string) $passenger->last_name);
        $passenger->setAttribute('full_name', $name !== '' ? $name : (string) $passenger->last_name);
        $passenger->setAttribute('age', $passenger->date_of_birth?->age);
        return $passenger;
    }
}
