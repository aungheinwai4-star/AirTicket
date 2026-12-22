<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\BookingLeg;
use App\Models\BookingPassenger;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CustomerBookingIntake
{
    public function __construct(
        private Bookings $bookings,
        private BookingPassengers $bookingPassengers,
        private BookingLegs $bookingLegs,
        private BookingLegFares $bookingLegFares,
        private Flights $flights,
        private MasterDataItems $masterDataItems
    ) {}

    public function create(?User $user, array $data, ?string $guestToken = null): Booking
    {
        if (! $user && ! $guestToken) {
            throw ValidationException::withMessages(['booking' => 'A guest checkout session is required.']);
        }

        return DB::transaction(function () use ($user, $data, $guestToken): Booking {
            $selectedFlights = $this->flights->selectedCustomerFlights($data, false);
            $outboundFare = $selectedFlights['outbound']->fares->first();
            if (! $outboundFare) {
                throw ValidationException::withMessages([
                    'outbound_flight_id' => 'The selected departure flight has no active fare configured.',
                ]);
            }
            $pendingStatus = $this->masterDataItems->findActiveByCategoryAndKey('booking-status', 'pending');

            if (! $pendingStatus) {
                throw ValidationException::withMessages([
                    'booking' => 'An active pending booking status is required.',
                ]);
            }

            $contact = $data['contact'];
            $hasNoMobile = filter_var($contact['no_mobile'] ?? false, FILTER_VALIDATE_BOOLEAN);
            /** @var Booking $booking */
            $booking = $this->bookings->create([
                'user_id' => $user?->getKey(),
                'guest_access_token' => $user ? null : hash('sha256', (string) $guestToken),
                'flight_id' => $selectedFlights['outbound']->getKey(),
                'status_id' => $pendingStatus->getKey(),
                'currency_id' => $outboundFare->currency_id,
                'booking_reference' => 'BK'.Str::upper((string) Str::ulid()),
                'contact_email' => $user?->email,
                'contact_phone_country_code' => $hasNoMobile ? null : ($contact['phone_country_code'] ?? null),
                'contact_phone' => $hasNoMobile ? null : ($contact['phone'] ?? null),
                'contact_updates' => $contact['updates'] ?? 'sms',
                'marketing_opt_in' => filter_var($contact['marketing'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'has_no_mobile' => $hasNoMobile,
            ]);

            $itinerary = [
                [
                    'flight_id' => $selectedFlights['outbound']->getKey(),
                    'direction' => 'outbound',
                    'sequence' => 1,
                ],
            ];

            if (isset($selectedFlights['return'])) {
                $itinerary[] = [
                    'flight_id' => $selectedFlights['return']->getKey(),
                    'direction' => 'return',
                    'sequence' => 1,
                ];
            }

            $this->bookingLegs->syncItinerary($booking, $itinerary);
            /** @var \Illuminate\Database\Eloquent\Collection<int, BookingLeg> $bookingLegs */
            $bookingLegs = $this->bookingLegs->forBooking($booking);
            $passengers = $data['passengers'];
            $this->validatePassengerCount($data, $passengers);

            foreach (array_values($passengers) as $index => $passengerData) {
                $passengerType = $this->passengerTypeForIndex($data, $index);
                $this->validatePassengerAge($passengerData, $passengerType, $data['depart_date']);
                $gender = $this->masterDataItems->findActiveByCategoryAndKey('gender', $passengerData['gender']);

                if (! $gender) {
                    throw ValidationException::withMessages([
                        "passengers.{$index}.gender" => 'The selected passenger gender is no longer available.',
                    ]);
                }

                $hasNoGivenName = filter_var(
                    $passengerData['has_no_given_name'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );
                /** @var BookingPassenger $passenger */
                $passenger = $this->bookingPassengers->create([
                    'booking_id' => $booking->getKey(),
                    'gender_id' => $gender->getKey(),
                    'title' => $passengerData['title'] ?? null,
                    'has_no_given_name' => $hasNoGivenName,
                    'passenger_type' => $passengerType,
                    'first_name' => $hasNoGivenName ? '' : trim($passengerData['first_name']),
                    'last_name' => trim($passengerData['last_name']),
                    'date_of_birth' => $passengerData['date_of_birth'],
                    'passport_number' => $passengerData['passport_number'] ?? null,
                    'passport_issue_place' => $passengerData['passport_issue_place'] ?? null,
                    'passport_expiry' => $passengerData['passport_expiry'] ?? null,
                    'nationality' => $passengerData['nationality'] ?? null,
                ]);

                foreach ($bookingLegs as $leg) {
                    $direction = (string) $leg->getAttribute('direction');
                    if (! \array_key_exists($direction, $selectedFlights)) {
                        throw ValidationException::withMessages([
                            'itinerary' => 'A booking fare could not be matched to its itinerary leg.',
                        ]);
                    }

                    $fare = $selectedFlights[$direction]->fares->first();
                    $this->bookingLegFares->createForPassengerAndLeg($passenger, $leg, $fare);
                }
            }

            $this->bookings->refreshTotalAmount($booking);

            return $booking->load(['flight', 'legs.flight', 'passengers']);
        });
    }

    public function updatePassengerDetails(Booking $booking, array $data): Booking
    {
        return DB::transaction(function () use ($booking, $data): Booking {
            $passengers = $booking->passengers()->orderBy('id')->get();
            $this->validatePassengerCount($data, $data['passengers']);

            if ($passengers->count() !== \count($data['passengers'])) {
                throw ValidationException::withMessages([
                    'passengers' => 'The booking passenger list no longer matches this form.',
                ]);
            }

            $contact = $data['contact'];
            $hasNoMobile = filter_var($contact['no_mobile'] ?? false, FILTER_VALIDATE_BOOLEAN);
            $booking->forceFill([
                'contact_phone_country_code' => $hasNoMobile ? null : ($contact['phone_country_code'] ?? null),
                'contact_phone' => $hasNoMobile ? null : ($contact['phone'] ?? null),
                'contact_updates' => $contact['updates'] ?? 'sms',
                'marketing_opt_in' => filter_var($contact['marketing'] ?? false, FILTER_VALIDATE_BOOLEAN),
                'has_no_mobile' => $hasNoMobile,
            ])->save();

            foreach (array_values($data['passengers']) as $index => $passengerData) {
                $passenger = $passengers->get($index);
                $passengerType = $this->passengerTypeForIndex($data, $index);
                if ($passenger->passenger_type !== $passengerType) {
                    throw ValidationException::withMessages([
                        'passengers' => 'The booking passenger types no longer match this form.',
                    ]);
                }
                $this->validatePassengerAge($passengerData, $passengerType, $data['depart_date']);
                $gender = $this->masterDataItems->findActiveByCategoryAndKey(
                    'gender',
                    $passengerData['gender']
                );

                if (! $gender) {
                    throw ValidationException::withMessages([
                        "passengers.{$index}.gender" => 'The selected passenger gender is no longer available.',
                    ]);
                }

                $hasNoGivenName = filter_var(
                    $passengerData['has_no_given_name'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );
                $passenger->forceFill([
                    'gender_id' => $gender->getKey(),
                    'title' => $passengerData['title'] ?? null,
                    'has_no_given_name' => $hasNoGivenName,
                    'passenger_type' => $passengerType,
                    'first_name' => $hasNoGivenName ? '' : trim((string) $passengerData['first_name']),
                    'last_name' => trim($passengerData['last_name']),
                    'date_of_birth' => $passengerData['date_of_birth'],
                    'passport_number' => $passengerData['passport_number'] ?? null,
                    'passport_issue_place' => $passengerData['passport_issue_place'] ?? null,
                    'passport_expiry' => $passengerData['passport_expiry'] ?? null,
                    'nationality' => $passengerData['nationality'] ?? null,
                ])->save();
            }

            return $booking->load(['flight', 'legs.flight', 'passengers']);
        });
    }

    private function validatePassengerCount(array $data, array $passengers): void
    {
        $expected = (int) $data['adults'] + (int) $data['children'] + (int) $data['infants'];

        if (\count($passengers) !== $expected) {
            throw ValidationException::withMessages([
                'passengers' => 'Enter passenger details for every traveler in the search.',
            ]);
        }
    }

    private function passengerTypeForIndex(array $data, int $index): string
    {
        $adultCount = (int) $data['adults'];
        $childCount = (int) $data['children'];

        if ($index < $adultCount) {
            return 'adult';
        }

        if ($index < $adultCount + $childCount) {
            return 'child';
        }

        return 'infant';
    }

    private function validatePassengerAge(array $passenger, string $type, string $departureDate): void
    {
        $age = Carbon::parse($passenger['date_of_birth'])
            ->diffInYears(Carbon::parse($departureDate));
        $valid = match ($type) {
            'adult' => $age >= 12,
            'child' => $age >= 2 && $age < 12,
            'infant' => $age < 2,
            default => false,
        };

        if (! $valid) {
            throw ValidationException::withMessages([
                'passengers' => 'Passenger ages must match the selected adult, child, and infant counts.',
            ]);
        }
    }
}
