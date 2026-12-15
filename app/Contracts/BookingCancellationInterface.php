<?php

namespace App\Contracts;

use App\Models\BookingCancellation;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface BookingCancellationInterface extends BaseInterface
{
    public function allWithRelations(array $filters = []): LengthAwarePaginator;

    public function findForAdmin(int $cancellationId): ?BookingCancellation;

    public function hasForBooking(int $bookingId): bool;

    public function hasOpenRequestForPassengers(array $passengerIds): bool;

    public function statusId(string $status): ?int;

    public function findForCustomer(int $cancellationId, int $userId): ?BookingCancellation;
}
