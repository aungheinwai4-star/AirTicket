<?php

namespace App\Services;

use App\Contracts\AircraftInterface;
use App\Models\AircraftSeat;
use Illuminate\Database\Eloquent\Model;

class Aircraft extends Common
{
    public function __construct(AircraftInterface $aircraft)
    {
        parent::__construct($aircraft);
    }

    public function getIndexData(): array
    {
        $seatCapacityByAircraftId = AircraftSeat::query()
            ->where('is_active', true)
            ->selectRaw('aircraft_id, COUNT(*) AS aggregate')
            ->groupBy('aircraft_id')
            ->pluck('aggregate', 'aircraft_id')
            ->map(static fn ($count): int => (int) $count)
            ->all();

        return ['seatCapacityByAircraftId' => $seatCapacityByAircraftId];
    }

    public function findById(int $id): Model
    {
        $aircraft = parent::findById($id);
        $aircraft->setAttribute(
            'seat_capacity',
            $aircraft->seats()->where('is_active', true)->count()
        );

        return $aircraft;
    }
}
