<?php

namespace App\Repositories;

use App\Contracts\BookingCancellationInterface;
use App\Models\BookingCancellation;
use App\Models\MasterDataItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class BookingCancellationRepository extends BaseRepository implements BookingCancellationInterface
{
    public function __construct()
    {
        parent::__construct('BookingCancellation');
    }

    public function allWithRelations(array $filters = []): LengthAwarePaginator
    {
        $query = $this->query()->with([
                'booking:id,booking_reference,pnr,user_id,flight_id,status_id',
                'booking.user:id,first_name,middle_name,last_name,email',
                'booking.flight:id,airline_id,flight_number,departure_datetime',
                'booking.flight.airline:id,name',
                'cancelledBy:id,first_name,middle_name,last_name,email',
                'status:id,key,label,value',
                'passengers.passenger:id,booking_id,first_name,last_name',
            ])
            ->orderByDesc('requested_at')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $where) use ($search): void {
                $where->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('booking', fn (Builder $booking) => $booking
                        ->where('booking_reference', 'like', "%{$search}%")
                        ->orWhere('pnr', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['status'])) {
            $query->whereHas('status', fn (Builder $status) => $status
                ->where('key', $filters['status'])
                ->whereHas('category', fn (Builder $category) => $category
                    ->where('key', 'cancellation-status')));
        }

        if (! empty($filters['airline_id'])) {
            $airlineId = (int) $filters['airline_id'];
            $query->where(function (Builder $where) use ($airlineId): void {
                $where->whereHas('booking.flight', fn (Builder $flight) => $flight
                    ->where('airline_id', $airlineId))
                    ->orWhereHas('booking.legs.flight', fn (Builder $flight) => $flight
                        ->where('airline_id', $airlineId));
            });
        }

        if (! empty($filters['date_from'])) {
            $query->whereDate('requested_at', '>=', $filters['date_from']);
        }

        if (! empty($filters['date_to'])) {
            $query->whereDate('requested_at', '<=', $filters['date_to']);
        }

        return $query->paginate(15)->withQueryString();
    }

    public function findForAdmin(int $cancellationId): ?BookingCancellation
    {
        /** @var BookingCancellation|null $cancellation */
        $cancellation = $this->query()
            ->with([
                'booking.user',
                'booking.currency',
                'booking.flight.airline',
                'booking.flight.departureAirport',
                'booking.flight.arrivalAirport',
                'booking.legs.flight.airline',
                'booking.legs.flight.departureAirport',
                'booking.legs.flight.arrivalAirport',
                'cancelledBy',
                'approvedBy',
                'rejectedBy',
                'status',
                'passengers.passenger.bookingSeats.flightSeat.aircraftSeat',
                'passengers.passenger.bookingSeats.ticket.ticketStatus',
                'refunds.payment.paymentMethod',
                'refunds.payment.currency',
                'refunds.status',
                'auditLogs.user',
            ])
            ->find($cancellationId);

        return $cancellation;
    }

    public function hasForBooking(int $bookingId): bool
    {
        return $this->query()->where('booking_id', $bookingId)->exists();
    }

    public function hasOpenRequestForPassengers(array $passengerIds): bool
    {
        return \App\Models\BookingCancellationPassenger::query()
            ->whereIn('booking_passenger_id', $passengerIds)
            ->where(function (Builder $passenger): void {
                $passenger->whereNotNull('cancelled_at')
                    ->orWhereHas('cancellation.status', fn (Builder $status) => $status
                        ->whereIn('key', ['pending-review', 'approved'])
                        ->whereHas('category', fn (Builder $category) => $category
                            ->where('key', 'cancellation-status')));
            })
            ->exists();
    }

    public function statusId(string $status): ?int
    {
        $id = MasterDataItem::query()
            ->where('key', $status)
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('key', 'cancellation-status'))
            ->value('id');

        return $id === null ? null : (int) $id;
    }

    public function findForCustomer(int $cancellationId, int $userId): ?BookingCancellation
    {
        /** @var BookingCancellation|null $cancellation */
        return $this->query()
            ->with([
                'booking',
                'status',
                'passengers.passenger',
                'refunds.payment.paymentMethod',
                'refunds.status',
            ])
            ->whereKey($cancellationId)
            ->whereHas('booking', fn ($query) => $query->where('user_id', $userId))
            ->first();
    }
}
