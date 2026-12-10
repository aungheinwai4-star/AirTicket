<?php

namespace App\Contracts;

use App\Models\SeatHold;
use Illuminate\Database\Eloquent\Collection;

interface SeatHoldInterface extends BaseInterface
{
    public function forBooking(int $bookingId, bool $activeOnly = false): Collection;

    public function deleteForBooking(int $bookingId): int;

    public function findForFlightSeatForUpdate(int $flightSeatId): ?SeatHold;
}
