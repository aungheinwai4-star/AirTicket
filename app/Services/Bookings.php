<?php

namespace App\Services;

use App\Contracts\BookingInterface;
use App\Contracts\SeatHoldInterface;
use App\Models\Booking;
use App\Models\BookingAddOn;
use App\Models\BookingLegFare;
use App\Models\BookingSeat;
use App\Models\Flight;
use App\Models\MasterDataItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class Bookings extends Common
{
    public function __construct(
        private BookingInterface $bookingRepository,
        private BookingLegs $bookingLegs,
        private BookingLegFares $bookingLegFares,
        private SeatHoldInterface $seatHolds
    ) {
        parent::__construct($this->bookingRepository);
    }

    public function forCustomer(int $userId): LengthAwarePaginator
    {
        return $this->bookingRepository->query()
            ->where('user_id', $userId)
            ->with([
                'status:id,master_data_category_id,key,value,label',
                'currency:id,key,value,label',
                'legs:id,booking_id,flight_id,direction,sequence',
                'legs.flight:id,airline_id,departure_airport_id,arrival_airport_id,flight_number,departure_datetime,arrival_datetime',
                'legs.flight.airline:id,name',
                'legs.flight.departureAirport:id,airport_code,name',
                'legs.flight.arrivalAirport:id,airport_code,name',
                'passengers:id,booking_id,first_name,last_name',
                'payments:id,booking_id,payment_method_id,payment_status_id',
                'payments.paymentMethod:id,label,value',
                'payments.paymentStatus:id,key,label,value',
            ])
            ->orderByDesc('booked_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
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
            $this->bookingLegs->syncPrimaryFlight($booking);

            return $this->refreshTotalAmount($booking);
        });
    }

    public function claimGuestBooking(int $bookingId, string $guestToken, User $user): bool
    {
        return DB::transaction(function () use ($bookingId, $guestToken, $user): bool {
            /** @var Booking|null $booking */
            $booking = $this->bookingRepository->findForGuest($bookingId, $guestToken, true);

            if (
                ! $booking
                || $booking->status?->key !== 'pending'
                || $booking->status?->category?->key !== 'booking-status'
                || $booking->payments->isNotEmpty()
            ) {
                return false;
            }

            $booking->forceFill([
                'user_id' => $user->getKey(),
                'contact_email' => $user->email,
                'guest_access_token' => null,
            ])->save();

            return true;
        });
    }

    public function update(int $id, array $data): Model
    {
        $this->validateReferences($data);
        /** @var Booking $existingBooking */
        $existingBooking = $this->repository->findById($id);
        if (
            (int) $existingBooking->flight_id !== (int) $data['flight_id']
            && ($existingBooking->passengers()->exists() || $existingBooking->payments()->exists())
        ) {
            throw ValidationException::withMessages([
                'flight_id' => 'The primary flight cannot be changed after passengers or payments have been added.',
            ]);
        }
        $isCancelled = $this->isCancelledStatus((int) $data['status_id']);
        $data['cancelled_at'] = $isCancelled
            ? ($existingBooking->cancelled_at ?? now())
            : null;

        return DB::transaction(function () use ($id, $data): Booking {
            /** @var Booking $booking */
            $booking = parent::update($id, $data);
            $this->bookingLegs->syncPrimaryFlight($booking);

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

    public function allByRole(?string $role = null)
    {
        $query = $this->repository->query()->with([
            'user:id,first_name,middle_name,last_name,email',
            'flight:id,airline_id,departure_airport_id,arrival_airport_id,flight_number,departure_datetime',
            'flight.airline:id,name,airline_code',
            'flight.departureAirport:id,airport_code,name',
            'flight.arrivalAirport:id,airport_code,name',
            'status:id,key,value,label',
            'currency:id,key,value,label',
            'passengers:id,booking_id,first_name,last_name,email,phone',
            'payments.paymentMethod:id,label,value',
        ]);
        $filters = request()->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'pnr' => ['nullable', 'string', 'max:100'],
            'passenger' => ['nullable', 'string', 'max:100'],
            'airline' => ['nullable', 'string', 'max:100'],
            'flight' => ['nullable', 'string', 'max:30'],
            'status' => ['nullable', 'string', 'max:50'],
            'date' => ['nullable', 'date'],
        ]);

        if (! empty($filters['search'])) {
            $search = trim($filters['search']);
            $query->where(fn (Builder $q) => $q
                ->where('booking_reference', 'like', "%{$search}%")
                ->orWhere('pnr', 'like', "%{$search}%")
                ->orWhereHas('user', fn (Builder $u) => $u
                    ->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"))
                ->orWhereHas('flight', fn (Builder $f) => $f
                    ->where('flight_number', 'like', "%{$search}%")
                    ->orWhereHas('airline', fn (Builder $a) => $a->where('name', 'like', "%{$search}%"))));
        }

        if (! empty($filters['pnr'])) {
            $value = trim($filters['pnr']);
            $query->where(fn (Builder $q) => $q
                ->where('booking_reference', 'like', "%{$value}%")
                ->orWhere('pnr', 'like', "%{$value}%"));
        }
        if (! empty($filters['passenger'])) {
            $value = trim($filters['passenger']);
            $query->where(fn (Builder $q) => $q->whereHas('user', fn (Builder $u) => $u
                ->where('first_name', 'like', "%{$value}%")
                ->orWhere('last_name', 'like', "%{$value}%"))
                ->orWhereHas('passengers', fn (Builder $p) => $p
                    ->where('first_name', 'like', "%{$value}%")
                    ->orWhere('last_name', 'like', "%{$value}%")));
        }
        if (! empty($filters['airline'])) {
            $value = trim($filters['airline']);
            $query->whereHas('flight.airline', fn (Builder $q) => $q->where('name', 'like', "%{$value}%"));
        }
        if (! empty($filters['flight'])) {
            $value = trim($filters['flight']);
            $query->whereHas('flight', fn (Builder $q) => $q->where('flight_number', 'like', "%{$value}%"));
        }
        if (! empty($filters['status'])) {
            $status = $filters['status'];
            $query->whereHas('status', fn (Builder $q) => $q
                ->where('value', $status)->orWhere('label', $status)->orWhere('key', $status));
        }
        if (! empty($filters['date'])) {
            $query->whereDate('booked_at', $filters['date']);
        }

        return $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();
    }

    public function findForAdmin(string $reference): Booking
    {
        return $this->repository->findForAdmin($reference);
    }

    public function adminRecord(Booking $booking): array
    {
        $passenger = $booking->passengers->first();
        $user = $booking->user;
        $flight = $booking->flight;
        $paymentMethods = $booking->payments
            ->map(fn ($payment) => $payment->display_method)
            ->filter()->unique()->implode(', ');
        $bookingPhone = trim(($booking->contact_phone_country_code ?? '').' '.($booking->contact_phone ?? ''));
        $passengers = $booking->passengers->map(fn ($passenger) => [
            'name' => trim($passenger->first_name.' '.$passenger->last_name) ?: '—',
            'email' => $passenger->email ?: $booking->contact_email ?: $user?->email ?: '—',
            'phone' => $passenger->phone ?: $bookingPhone ?: '—',
            'seats' => $passenger->relationLoaded('bookingSeats')
                ? $passenger->bookingSeats->map(fn ($bookingSeat) => [
                'flight' => $bookingSeat->flightSeat?->flight?->flight_number ?: 'Flight',
                'seat' => $bookingSeat->flightSeat?->aircraftSeat?->seat_number ?: '—',
                ])->values()
                : collect(),
        ])->values();
        if ($passengers->isEmpty()) {
            $passengers = collect([[
                'name' => $user?->name ?: '—',
                'email' => $booking->contact_email ?: $user?->email ?: '—',
                'phone' => trim(($booking->contact_phone_country_code ?? '').' '.($booking->contact_phone ?? '')) ?: '—',
                'seats' => collect(),
            ]]);
        }

        return [
            'id' => $booking->getKey(),
            'reference' => $booking->pnr ?: $booking->booking_reference,
            'booking_reference' => $booking->booking_reference,
            'passenger' => $passenger
                ? trim($passenger->first_name.' '.$passenger->last_name)
                : ($user?->name ?: '—'),
            'passengers' => $passengers,
            'email' => $booking->contact_email ?: $passenger?->email ?: $user?->email ?: '—',
            'phone' => $bookingPhone
                ?: ($passenger?->phone ?: '—'),
            'airline' => $flight?->airline?->name ?: '—',
            'flight' => $flight?->flight_number ?: '—',
            'date' => optional($booking->booked_at)->toDateString() ?: $booking->created_at?->toDateString() ?: now()->toDateString(),
            'flight_date' => optional($flight?->departure_datetime)->toDateString() ?: '—',
            'status' => $booking->status?->label ?: $booking->status?->value ?: 'Unknown',
            'status_id' => $booking->status_id,
            'amount' => (float) $booking->total_amount,
            'currency' => $booking->currency?->value ?: '',
            'payment' => $paymentMethods ?: '—',
            'route' => trim(($flight?->departureAirport?->name ?: $flight?->departureAirport?->airport_code ?: '—')
                .' → '.($flight?->arrivalAirport?->name ?: $flight?->arrivalAirport?->airport_code ?: '—')),
            'departure' => optional($flight?->departure_datetime)->format('h:i A') ?: '—',
        ];
    }

    public function updateStatusByReference(string $reference, string $status): Booking
    {
        $booking = $this->findForAdmin($reference);
        $statusItem = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'booking-status'))
            ->where(fn ($query) => $query->where('key', $status)
                ->orWhere('value', $status)->orWhere('label', $status))
            ->firstOrFail();

        $booking->status_id = $statusItem->getKey();
        $booking->cancelled_at = $statusItem->key === 'cancelled'
            ? ($booking->cancelled_at ?? now())
            : null;
        $booking->save();

        return $booking->refresh();
    }

    public function getFormData(?Booking $booking = null): array
    {
        $users = User::query()
            ->orderBy('email')
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'email']);
        $flights = Flight::query()
            ->with(['airline:id,name,airline_code', 'departureAirport:id,airport_code', 'arrivalAirport:id,airport_code'])
            ->orderByDesc('departure_datetime')
            ->get(['id', 'airline_id', 'flight_number', 'departure_datetime']);
        $statuses = $this->getStatusOptions($booking?->status_id);
        $currencies = $this->masterDataOptions('currency', $booking?->currency_id);

        return compact('users', 'flights', 'statuses', 'currencies');
    }

    public function calculateTotalAmount(Booking $booking): string
    {
        $seats = BookingSeat::query()
            ->whereHas('passenger', fn ($query) => $query->where('booking_id', $booking->getKey()));
        $addOns = BookingAddOn::query()
            ->whereHas('passenger', fn ($query) => $query->where('booking_id', $booking->getKey()));
        $legFares = $this->bookingLegFares->forBooking((int) $booking->getKey());
        $seatHolds = $this->seatHolds->forBooking((int) $booking->getKey(), true)
            ->filter(fn ($hold): bool => $hold->seat_price !== null);

        if (
            (clone $seats)->where('currency_id', '!=', $booking->currency_id)->exists()
            || (clone $addOns)->where('currency_id', '!=', $booking->currency_id)->exists()
            || $legFares->contains(fn (BookingLegFare $fare): bool =>
                (int) $fare->currency_id !== (int) $booking->currency_id)
            || $seatHolds->contains(fn ($hold): bool =>
                (int) $hold->currency_id !== (int) $booking->currency_id)
        ) {
            throw ValidationException::withMessages([
                'currency_id' => 'All fares, seats, and add-ons in a booking must use the booking currency.',
            ]);
        }

        $seatTotalCents = $this->amountInCents((clone $seats)->sum('seat_price'))
            + $seatHolds->sum(
                fn ($hold): int => $this->amountInCents($hold->seat_price)
            );
        $fareTotalCents = $legFares->sum(
            fn (BookingLegFare $fare): int => $this->amountInCents($fare->total_fare)
        );
        $addOnTotalCents = $this->amountInCents((clone $addOns)->sum('total_price'));
        $totalCents = $fareTotalCents + $seatTotalCents + $addOnTotalCents;

        return \sprintf('%d.%02d', intdiv($totalCents, 100), $totalCents % 100);
    }

    public function refreshTotalAmount(Booking $booking): Booking
    {
        $booking->forceFill([
            'total_amount' => $this->calculateTotalAmount($booking),
        ])->save();

        return $booking;
    }

    public function getIndexData(): array
    {
        return ['statuses' => $this->getStatusOptions()];
    }

    public function getStatusOptions(?int $selectedId = null)
    {
        return $this->masterDataOptions('booking-status', $selectedId);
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
