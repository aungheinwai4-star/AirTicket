<?php

namespace App\Services;

use App\Contracts\SeatHoldInterface;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\SeatHold;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SeatHolds extends Common
{
    public function __construct(
        SeatHoldInterface $seatHolds,
        private Bookings $bookings
    )
    {
        parent::__construct($seatHolds);
    }

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'user:id,first_name,middle_name,last_name,email',
            'bookingPassenger:id,booking_id,first_name,last_name,email,phone',
            'flightSeat:id,flight_id,aircraft_seat_id,status_id',
            'flightSeat.flight:id,flight_number,departure_datetime',
            'flightSeat.aircraftSeat:id,seat_class_id,seat_number',
            'flightSeat.aircraftSeat.seatClass:id,value,label',
        ]);

        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'flight_id' => ['nullable', 'integer', 'exists:flights,id'],
            'status' => ['nullable', 'in:active,expired'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(function (Builder $query) use ($search): void {
                $query->whereHas('user', fn (Builder $userQuery) => $userQuery
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('middle_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                    ->orWhereHas('bookingPassenger', fn (Builder $passengerQuery) => $passengerQuery
                        ->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%"))
                    ->orWhereHas('flightSeat', fn (Builder $seatQuery) => $seatQuery
                        ->whereHas('flight', fn (Builder $flightQuery) => $flightQuery
                            ->where('flight_number', 'like', "%{$search}%"))
                        ->orWhereHas('aircraftSeat', fn (Builder $aircraftSeatQuery) => $aircraftSeatQuery
                            ->where('seat_number', 'like', "%{$search}%")));
            });
        }

        if (! empty($filters['flight_id'])) {
            $query->whereHas('flightSeat', fn (Builder $seatQuery) => $seatQuery
                ->where('flight_id', $filters['flight_id']));
        }

        if (($filters['status'] ?? null) === 'active') {
            $query->where('expires_at', '>', now());
        } elseif (($filters['status'] ?? null) === 'expired') {
            $query->where('expires_at', '<=', now());
        }

        $holds = $query->orderByDesc('expires_at')->paginate(15)->withQueryString();
        $holds->getCollection()->each(fn (SeatHold $hold) => $this->addCalculatedState($hold));

        return $holds;
    }

    public function getIndexData(): array
    {
        return [
            'flights' => $this->flightOptions(),
        ];
    }

    public function getFormData(?SeatHold $seatHold = null): array
    {
        return [
            'users' => $this->userOptions(),
            'flightSeats' => $this->flightSeatOptions($seatHold),
        ];
    }

    public function create(array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $flightSeat = $this->availableFlightSeat((int) $data['flight_seat_id']);
            $this->validateExpiry($data['expires_at']);
            $this->validateNoExistingHold($flightSeat);

            $existingHold = $flightSeat->seatHold()->lockForUpdate()->first();

            if ($existingHold !== null) {
                return $this->repository->update(
                    (int) $existingHold->getKey(),
                    $this->withoutCustomerSelectionData($data)
                );
            }

            return parent::create($data);
        });
    }

    public function update(int $id, array $data): Model
    {
        return DB::transaction(function () use ($id, $data): Model {
            /** @var SeatHold $current */
            $current = $this->repository->query()
                ->with('bookingPassenger.booking')
                ->lockForUpdate()
                ->findOrFail($id);
            $booking = $current->bookingPassenger?->booking;
            $flightSeat = $this->availableFlightSeat((int) $data['flight_seat_id']);
            $this->validateExpiry($data['expires_at']);
            $this->validateNoExistingHold($flightSeat, $current);

            $existingHold = $flightSeat->seatHold()->lockForUpdate()->first();

            if (
                $existingHold !== null
                && (int) $existingHold->getKey() !== (int) $current->getKey()
            ) {
                $existingHold->delete();
            }

            if (
                $current->booking_passenger_id !== null
                && (
                    (int) $current->flight_seat_id !== (int) $data['flight_seat_id']
                    || (array_key_exists('user_id', $data)
                        && (int) ($current->user_id ?? 0) !== (int) $data['user_id'])
                )
            ) {
                if ($current->user_id === null && (int) $current->flight_seat_id !== (int) $data['flight_seat_id']) {
                    throw ValidationException::withMessages([
                        'flight_seat_id' => 'A guest booking seat hold cannot be reassigned to another seat.',
                    ]);
                }

                $data = $this->withoutCustomerSelectionData($data);
            }

            /** @var SeatHold $updatedHold */
            $updatedHold = parent::update($id, $data);

            if ($booking !== null) {
                $this->bookings->refreshTotalAmount($booking);
            }

            return $updatedHold;
        });
    }

    public function findById(int $id): SeatHold
    {
        /** @var SeatHold $seatHold */
        $seatHold = parent::findById($id);
        $seatHold->load([
            'user',
            'bookingPassenger:id,booking_id,first_name,last_name,email,phone',
            'flightSeat.flight.airline',
            'flightSeat.aircraftSeat.aircraft',
            'flightSeat.aircraftSeat.seatClass',
            'flightSeat.status',
        ]);

        return $this->addCalculatedState($seatHold);
    }

    public function delete(int $id): bool
    {
        return DB::transaction(function () use ($id): bool {
            /** @var SeatHold $seatHold */
            $seatHold = $this->repository->query()
                ->with('bookingPassenger.booking')
                ->lockForUpdate()
                ->findOrFail($id);
            $booking = $seatHold->bookingPassenger?->booking;
            $deleted = parent::delete($id);

            if ($deleted && $booking !== null) {
                $this->bookings->refreshTotalAmount($booking);
            }

            return $deleted;
        });
    }

    private function flightOptions()
    {
        return Flight::query()
            ->orderByDesc('departure_datetime')
            ->get(['id', 'flight_number', 'departure_datetime']);
    }

    private function userOptions()
    {
        return User::query()
            ->orderBy('email')
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'email']);
    }

    private function flightSeatOptions(?SeatHold $seatHold = null)
    {
        return FlightSeat::query()
            ->where(function (Builder $query) use ($seatHold): void {
                $query->where(function (Builder $available): void {
                    $available->whereHas('status', fn (Builder $statusQuery) => $statusQuery
                        ->where('key', 'available')
                        ->where('is_active', true)
                        ->whereHas('category', fn (Builder $categoryQuery) => $categoryQuery
                            ->where('key', 'flight-seat-status')))
                        ->whereDoesntHave('bookingSeats')
                        ->whereDoesntHave('seatHold', fn (Builder $hold) => $hold
                            ->where('expires_at', '>', now()));
                });

                if ($seatHold !== null) {
                    $query->orWhere('id', $seatHold->flight_seat_id);
                }
            })
            ->with([
                'flight:id,flight_number,departure_datetime',
                'aircraftSeat:id,seat_class_id,seat_number',
                'aircraftSeat.seatClass:id,value,label',
            ])
            ->orderByDesc('flight_id')
            ->orderBy('aircraft_seat_id')
            ->get(['id', 'flight_id', 'aircraft_seat_id', 'status_id']);
    }

    private function availableFlightSeat(int $id): FlightSeat
    {
        /** @var FlightSeat|null $flightSeat */
        $flightSeat = FlightSeat::query()
            ->with('status')
            ->lockForUpdate()
            ->find($id);

        $status = $flightSeat?->status;
        $isAvailable = $status
            && $status->is_active
            && $status->key === 'available'
            && $status->category?->key === 'flight-seat-status';

        if (! $flightSeat || ! $isAvailable) {
            throw ValidationException::withMessages([
                'flight_seat_id' => 'Only available flight seats can be held.',
            ]);
        }

        if ($flightSeat->bookingSeats()->exists()) {
            throw ValidationException::withMessages([
                'flight_seat_id' => 'A flight seat with a booking assignment cannot be held.',
            ]);
        }

        return $flightSeat;
    }

    private function validateNoExistingHold(FlightSeat $flightSeat, ?SeatHold $current = null): void
    {
        $hasAnotherHold = $flightSeat->seatHold()
            ->where('expires_at', '>', now())
            ->when($current, fn ($query) => $query->where('id', '!=', $current->getKey()))
            ->exists();

        if ($hasAnotherHold) {
            throw ValidationException::withMessages([
                'flight_seat_id' => 'The selected flight seat already has a hold. Remove the existing hold before reassigning it.',
            ]);
        }
    }

    private function withoutCustomerSelectionData(array $data): array
    {
        return array_merge($data, [
            'booking_passenger_id' => null,
            'fare_id' => null,
            'currency_id' => null,
            'base_fare' => null,
            'tax_amount' => null,
            'service_fee' => null,
            'seat_price' => null,
        ]);
    }

    private function validateExpiry(string $expiresAt): void
    {
        if (! \Illuminate\Support\Carbon::parse($expiresAt)->isFuture()) {
            throw ValidationException::withMessages([
                'expires_at' => 'The hold expiration must be in the future.',
            ]);
        }
    }

    private function addCalculatedState(SeatHold $seatHold): SeatHold
    {
        $remainingSeconds = $seatHold->expires_at->getTimestamp() - now()->getTimestamp();
        $isActive = $remainingSeconds > 0;

        $seatHold->setAttribute('is_active_hold', $isActive);
        $seatHold->setAttribute('remaining_seconds', max(0, $remainingSeconds));
        $seatHold->setAttribute('hold_status', $isActive ? 'Active' : 'Expired');

        return $seatHold;
    }
}
