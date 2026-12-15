<?php

namespace App\Repositories;

use App\Contracts\RefundInterface;
use App\Models\MasterDataItem;
use App\Models\Refund;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class RefundRepository extends BaseRepository implements RefundInterface
{
    public function __construct()
    {
        parent::__construct('Refund');
    }

    public function forCustomer(int $userId): LengthAwarePaginator
    {
        return $this->query()
            ->with([
                'payment.booking',
                'payment.paymentMethod',
                'payment.currency',
                'status',
                'bookingCancellation',
            ])
            ->whereHas('payment.booking', fn ($query) => $query->where('user_id', $userId))
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();
    }

    public function findForCustomer(int $refundId, int $userId): ?Refund
    {
        /** @var Refund|null $refund */
        return $this->query()
            ->with([
                'payment.booking',
                'payment.paymentMethod',
                'payment.currency',
                'status',
                'bookingCancellation',
            ])
            ->whereKey($refundId)
            ->whereHas('payment.booking', fn ($query) => $query->where('user_id', $userId))
            ->first();
    }

    public function forCancellation(int $cancellationId): Collection
    {
        return $this->query()
            ->with(['payment.paymentMethod', 'payment.currency', 'status', 'attempts'])
            ->where('booking_cancellation_id', $cancellationId)
            ->orderBy('id')
            ->get();
    }

    public function forAdmin(array $filters = []): LengthAwarePaginator
    {
        $query = $this->query()
            ->with([
                'payment.booking.user',
                'payment.booking.flight.airline',
                'payment.paymentMethod',
                'payment.currency',
                'status',
                'bookingCancellation',
            ])
            ->orderByDesc('requested_at')
            ->orderByDesc('id');

        if (! empty($filters['search'])) {
            $search = trim((string) $filters['search']);
            $query->where(function (Builder $where) use ($search): void {
                $where->where('gateway_refund_id', 'like', "%{$search}%")
                    ->orWhereHas('bookingCancellation', fn (Builder $cancellation) => $cancellation
                        ->where('reference', 'like', "%{$search}%"))
                    ->orWhereHas('payment.booking', fn (Builder $booking) => $booking
                        ->where('booking_reference', 'like', "%{$search}%")
                        ->orWhere('pnr', 'like', "%{$search}%"));
            });
        }

        if (! empty($filters['status'])) {
            $query->whereHas('status', fn (Builder $status) => $status
                ->where('key', $filters['status'])
                ->whereHas('category', fn (Builder $category) => $category
                    ->where('key', 'refund-status')));
        }

        if (! empty($filters['airline_id'])) {
            $airlineId = (int) $filters['airline_id'];
            $query->whereHas('payment.booking', function (Builder $booking) use ($airlineId): void {
                $booking->whereHas('flight', fn (Builder $flight) => $flight
                    ->where('airline_id', $airlineId))
                    ->orWhereHas('legs.flight', fn (Builder $flight) => $flight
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

    public function findForAdmin(int $refundId): ?Refund
    {
        /** @var Refund|null $refund */
        return $this->query()
            ->with([
                'payment.booking.user',
                'payment.booking.flight.airline',
                'payment.paymentMethod',
                'payment.paymentStatus',
                'payment.currency',
                'status',
                'bookingCancellation.status',
                'attempts',
                'auditLogs.user',
            ])
            ->find($refundId);
    }

    public function pendingReviewStatusId(): ?int
    {
        return $this->statusId('pending-review');
    }

    public function statusId(string $status): ?int
    {
        $id = MasterDataItem::query()
            ->where('key', $status)
            ->where('is_active', true)
            ->whereHas('category', fn ($query) => $query->where('key', 'refund-status'))
            ->value('id');

        return $id === null ? null : (int) $id;
    }
}
