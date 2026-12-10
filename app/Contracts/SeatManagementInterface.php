<?php

namespace App\Contracts;

use Illuminate\Support\Collection;

interface SeatManagementInterface extends BaseInterface
{
    public function aircraftOptions(): Collection;
    public function cabinOptions(): Collection;
    public function seatTypeOptions(): Collection;
}
