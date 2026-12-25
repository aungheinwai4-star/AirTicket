<?php

namespace App\Services;

use App\Models\AddOn;
use App\Models\Booking;
use App\Models\BookingAddOn;
use App\Models\BookingLeg;
use App\Models\BookingPassenger;
use App\Models\MasterDataItem;
use App\Models\SeatHold;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerAddOnSelection
{
    public function __construct(
        private CustomerBookingAccess $bookingAccess,
        private Bookings $bookingService
    ) {}

    public function canAccessBooking(?User $user, int $bookingId, ?string $guestToken = null): bool
    {
        return $this->bookingAccess->canAccess($user, $bookingId, $guestToken);
    }

    public function pageData(?User $user, int $bookingId, ?string $guestToken = null): array
    {
        $booking = $this->findBooking($user, $bookingId, $guestToken);
        $addons = $this->availableAddOns($booking);
        $passengers = $booking->passengers;
        $prices = [];

        foreach ($passengers as $passenger) {
            $fare = $passenger->bookingLegFares->first()?->fare;
            $prices[$passenger->getKey()] = $addons
                ->filter(fn (array $addon): bool => $this->availableForPassenger($addon, $fare))
                ->values();
        }

        return ['booking' => $this->checkoutData($booking)] + [
            'addonsByPassenger' => $prices,
        ];
    }

    public function saveSelection(?User $user, int $bookingId, array $selections, ?string $guestToken = null): Booking
    {
        return DB::transaction(function () use ($user, $bookingId, $selections, $guestToken): Booking {
            $booking = $this->findBooking($user, $bookingId, $guestToken, true);
            $available = $this->availableAddOns($booking)->keyBy('id');
            $passengers = $booking->passengers->keyBy(fn (BookingPassenger $passenger): int => (int) $passenger->getKey());
            $statusId = MasterDataItem::query()
                ->whereHas('category', fn ($query) => $query->where('key', 'status'))
                ->where('key', 'active')->value('id');

            if (! $statusId) {
                throw ValidationException::withMessages(['addons' => 'An active status is required to save add-ons.']);
            }

            foreach ($selections as $passengerId => $items) {
                if (! $passengers->has((int) $passengerId) || ! is_array($items)) {
                    throw ValidationException::withMessages(['addons' => 'Select add-ons for passengers in this booking.']);
                }

                $fare = $passengers->get((int) $passengerId)->bookingLegFares->first()?->fare;
                foreach ($items as $addonId => $quantity) {
                    $quantity = filter_var($quantity, FILTER_VALIDATE_INT);
                    $addon = $available->get((int) $addonId);
                    if ($quantity === false || $quantity < 1 || $quantity > 10 || ! $addon
                        || ! $this->availableForPassenger($addon, $fare)) {
                        throw ValidationException::withMessages([
                            'addons' => 'One or more selected add-ons are no longer available.',
                        ]);
                    }
                }
            }

            BookingAddOn::query()
                ->whereIn('booking_passenger_id', $passengers->modelKeys())
                ->delete();

            foreach ($selections as $passengerId => $items) {
                foreach ($items as $addonId => $quantity) {
                    $addon = $available->get((int) $addonId);
                    $unitPrice = (float) $addon['price'];
                    $passengers->get((int) $passengerId)->bookingAddOns()->create([
                        'add_on_id' => (int) $addonId,
                        'currency_id' => $booking->currency_id,
                        'status_id' => $statusId,
                        'quantity' => (int) $quantity,
                        'unit_price' => $unitPrice,
                        'total_price' => $unitPrice * (int) $quantity,
                    ]);
                }
            }

            return $this->bookingService->refreshTotalAmount($booking)->refresh();
        });
    }

    public function checkoutDataForCustomer(?User $user, int $bookingId, ?string $guestToken = null): array
    {
        return $this->checkoutData($this->findBooking($user, $bookingId, $guestToken));
    }

    public function confirmationDataForCustomer(User $user, int $bookingId): array
    {
        $booking = $this->bookingAccess->find($user, $bookingId);
        abort_unless($booking, 404);

        return $this->checkoutData($booking);
    }

    private function findBooking(?User $user, int $bookingId, ?string $guestToken = null, bool $lock = false): Booking
    {
        $booking = $this->bookingAccess->find($user, $bookingId, $guestToken, $lock);
        abort_unless($booking, 404);
        if (
            $booking->status?->key !== 'pending'
            || $booking->status?->category?->key !== 'booking-status'
            || $booking->payments->isNotEmpty()
        ) {
            throw ValidationException::withMessages([
                'booking' => 'Add-ons can only be selected for an unpaid pending booking.',
            ]);
        }

        return $booking->load([
            'currency', 'legs.flight.airline', 'legs.flight.departureAirport.address',
            'legs.flight.arrivalAirport.address', 'passengers.bookingLegFares.fare.seatClass',
            'passengers.bookingAddOns.addOn', 'passengers.bookingAddOns.currency',
            'passengers.bookingAddOns.status',
        ]);
    }

    private function availableAddOns(Booking $booking)
    {
        $leg = $booking->legs->firstWhere('direction', 'outbound') ?? $booking->legs->first();
        $flight = $leg?->flight;
        abort_unless($flight, 404);
        $serviceDate = $flight->departure_datetime->toDateString();

        return AddOn::query()->with([
            'type:id,value,label', 'currency:id,value', 'media',
            'availabilityRule.cabins:id,key,value,label', 'priceRules.status.category',
        ])->where('is_active', true)
            ->whereHas('status', fn ($query) => $query->where('key', 'active')->whereHas('category', fn ($category) => $category->where('key', 'status')))
            ->where(fn ($query) => $query->whereNull('airline_id')->orWhere('airline_id', $flight->airline_id))
            ->orderBy('name')->get()->map(function (AddOn $addon) use ($booking, $flight, $serviceDate): array {
                if ((int) $addon->currency_id !== (int) $booking->currency_id) {
                    return [];
                }

                $priceRule = $addon->priceRules
                    ->filter(fn ($rule): bool => (int) $rule->airline_id === (int) $flight->airline_id
                        && $rule->status?->key === 'active'
                        && $rule->status?->category?->key === 'status'
                        && $rule->effective_from?->toDateString() <= $serviceDate
                        && ($rule->effective_to === null || $rule->effective_to->toDateString() >= $serviceDate))
                    ->sortByDesc('effective_from')->first();

                return [
                    'id' => (int) $addon->getKey(), 'name' => $addon->name,
                    'description' => $addon->description ?? '', 'type' => $addon->type?->value ?? $addon->type?->label ?? 'Optional service',
                    'price' => (float) ($priceRule?->price ?? $addon->price),
                    'currency' => $addon->currency?->value ?? $booking->currency?->value ?? 'USD',
                    'image' => $addon->media->first()?->url,
                    'cabins' => $addon->availabilityRule?->cabins?->pluck('id')->map(fn ($id) => (int) $id)->all(),
                    'promo_fares' => (bool) ($addon->availabilityRule?->promo_fares ?? false),
                ];
            })->filter()->values();
    }

    private function availableForPassenger(array $addon, $fare): bool
    {
        if (! $fare) return false;
        if ($addon['cabins'] !== null && ! in_array((int) $fare->seat_class_id, $addon['cabins'], true)) return false;
        if ($fare->is_promotional && ! $addon['promo_fares']) return false;
        return true;
    }

    private function checkoutData(Booking $booking): array
    {
        $booking->loadMissing([
            'status', 'currency', 'legs.flight.airline', 'legs.flight.departureAirport.address',
            'legs.flight.arrivalAirport.address', 'passengers.bookingLegFares.fare.seatClass',
            'passengers.bookingAddOns.addOn', 'passengers.bookingAddOns.currency',
            'passengers.seatHolds.flightSeat.aircraftSeat', 'passengers.seatHolds.flightSeat.flight',
            'passengers.bookingSeats.flightSeat.aircraftSeat', 'passengers.bookingSeats.flightSeat.flight',
        ]);
        $seatHold = SeatHold::query()
            ->whereHas('bookingPassenger', fn ($query) => $query
                ->where('booking_id', $booking->getKey()))
            ->where('expires_at', '>', now())
            ->orderBy('expires_at')
            ->first(['expires_at']);
        $legs = $booking->legs;
        $outbound = $legs->firstWhere('direction', 'outbound') ?? $legs->first();
        $flight = $outbound->flight;
        $firstFare = $booking->passengers->first()?->bookingLegFares->first()?->fare;
        $from = $flight->departureAirport?->airport_code ?? '';
        $to = $flight->arrivalAirport?->airport_code ?? '';
        $baseFare = (float) $booking->passengers->sum(fn ($passenger) => $passenger->bookingLegFares->sum('total_fare'));
        $addOnTotal = (float) $booking->passengers->sum(fn ($passenger) => $passenger->bookingAddOns->sum('total_price'));
        $directionByFlightId = $legs->mapWithKeys(fn (BookingLeg $leg): array => [
            (int) $leg->flight_id => ucfirst($leg->direction),
        ]);
        $passengers = $booking->passengers->values()->map(function ($passenger, $index) use ($booking, $directionByFlightId): array {
            $selectedSeats = collect();

            $passenger->bookingSeats
                ->whereNull('released_at')
                ->each(fn ($bookingSeat) => $selectedSeats->push($bookingSeat));
            $passenger->seatHolds
                ->where('expires_at', '>', now())
                ->each(fn ($seatHold) => $selectedSeats->push($seatHold));

            $seats = $selectedSeats
                ->unique(fn ($seat): int => (int) $seat->flight_seat_id)
                ->map(function ($seat) use ($directionByFlightId, $booking): array {
                    $flightSeat = $seat->flightSeat;
                    $flight = $flightSeat?->flight;

                    return [
                        'seat_number' => $flightSeat?->aircraftSeat?->seat_number ?? 'Seat',
                        'flight_number' => $flight?->flight_number ?? 'Flight',
                        'direction' => $directionByFlightId->get((int) ($flightSeat?->flight_id), 'Flight'),
                        'seat_price' => (float) ($seat->seat_price ?? 0),
                        'currency' => $booking->currency?->value ?? 'USD',
                    ];
                })
                ->sortBy(fn (array $seat): string => $seat['direction'].' '.$seat['seat_number'])
                ->values()
                ->all();

            return [
                'id' => (int) $passenger->getKey(), 'number' => $index + 1,
                'type' => ucfirst($passenger->passenger_type ?? 'adult'),
                'name' => trim(($passenger->first_name ?? '').' '.($passenger->last_name ?? '')),
                'addons' => $passenger->bookingAddOns->map(fn ($item): array => [
                    'id' => (int) $item->add_on_id, 'name' => $item->addOn?->name ?? 'Add-on', 'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price, 'total_price' => (float) $item->total_price,
                    'currency' => $item->currency?->value ?? $booking->currency?->value ?? 'USD',
                ])->all(),
                'seats' => $seats,
                'addOnTotal' => (float) $passenger->bookingAddOns->sum('total_price'),
            ];
        })->all();
        $fromName = $flight->departureAirport?->display_name ?? $flight->departureAirport?->name ?? $from;
        $toName = $flight->arrivalAirport?->display_name ?? $flight->arrivalAirport?->name ?? $to;
        $departure = $flight->departure_datetime;
        $arrival = $flight->arrival_datetime;
        $returnLeg = $legs->firstWhere('direction', 'return');
        $itinerary = $legs->map(function (BookingLeg $leg): array {
            $legFlight = $leg->flight;
            $legDeparture = $legFlight->departure_datetime;
            $legArrival = $legFlight->arrival_datetime;
            $from = $legFlight->departureAirport?->airport_code ?? '';
            $to = $legFlight->arrivalAirport?->airport_code ?? '';

            return [
                'direction' => $leg->direction,
                'date' => $legDeparture->toDateString(),
                'from' => $from,
                'to' => $to,
                'from_label' => $legFlight->departureAirport?->display_name
                    ?? $legFlight->departureAirport?->name
                    ?? $from,
                'to_label' => $legFlight->arrivalAirport?->display_name
                    ?? $legFlight->arrivalAirport?->name
                    ?? $to,
                'airline' => $legFlight->airline?->name ?? '',
                'flight_number' => $legFlight->flight_number,
                'departure' => $legDeparture->format('H:i'),
                'arrival' => $legArrival->format('H:i'),
                'duration' => $legDeparture->diffForHumans($legArrival, true),
            ];
        })->values()->all();

        $total = (float) $this->bookingService->calculateTotalAmount($booking);
        $seatTotal = max(0, $total - $baseFare - $addOnTotal);

        return [
            'id' => (int) $booking->getKey(), 'booking_reference' => $booking->booking_reference,
            'status' => $booking->status?->key,
            'currency' => $booking->currency?->value ?? 'USD',
            'flightSearch' => [
                'from' => $from, 'to' => $to, 'depart_date' => $departure->toDateString(),
                'return_date' => $returnLeg?->flight?->departure_datetime?->toDateString(),
                'trip_type' => $returnLeg ? 'round_trip' : 'one_way',
                'cabin' => $firstFare?->seatClass?->value ?? 'Economy',
            ],
            'flight' => [
                'id' => $flight->getKey(), 'airline' => $flight->airline?->name ?? '',
                'flight_number' => $flight->flight_number, 'departure' => $departure->format('H:i'),
                'arrival' => $arrival->format('H:i'), 'duration' => $departure->diffForHumans($arrival, true),
            ],
            'itinerary' => $itinerary,
            'airportLabels' => [$from => $fromName, $to => $toName],
            'seatHoldExpiresAt' => $seatHold?->expires_at
                ? $seatHold->expires_at->getTimestamp() * 1000
                : null,
            'passengers' => $passengers, 'passengerSummary' => $booking->passengers->count().' '.\Illuminate\Support\Str::plural('Passenger', $booking->passengers->count()),
            'baseFare' => $baseFare, 'addOnTotal' => $addOnTotal, 'seatTotal' => $seatTotal,
            'total' => $total,
            'cabin_baggage_kg' => (float) ($firstFare?->cabin_baggage_kg ?? 7),
            'checked_baggage_kg' => (float) ($firstFare?->checked_baggage_kg ?? 20),
            'bookingQuery' => ['booking_id' => $booking->getKey()],
        ];
    }
}
