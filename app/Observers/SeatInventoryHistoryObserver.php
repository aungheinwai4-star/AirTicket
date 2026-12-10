<?php

namespace App\Observers;

use App\Models\FlightSeat;
use App\Models\AircraftSeat;
use App\Models\SeatHold;
use App\Models\SeatManagementHistory;
use Illuminate\Database\Eloquent\Model;

class SeatInventoryHistoryObserver
{
    public function created(Model $model): void { $this->record($model, 'Created'); }
    public function updated(Model $model): void { $this->record($model, 'Updated'); }
    public function deleted(Model $model): void { $this->record($model, 'Deleted'); }

    private function record(Model $model, string $verb): void
    {
        // The layout save already creates one concise map-history entry for its batch sync.
        if (request()->routeIs('*.map.save')) return;
        $user = auth()->user();
        if ($model instanceof AircraftSeat) {
            $model->loadMissing('aircraft');
            $aircraft = $model->aircraft?->model ?? 'Unknown aircraft';
            $details = "Aircraft seat {$model->seat_number}; record {$model->getKey()}";
            $entity = 'aircraft seat';
        } elseif ($model instanceof SeatHold) {
            $model->loadMissing('flightSeat.flight.aircraft');
            $flightSeat = $model->flightSeat;
            $seatNumber = $flightSeat?->aircraftSeat?->seat_number ?? 'unknown seat';
            $flight = $flightSeat?->flight;
            $aircraft = $flight?->aircraft?->model ?? 'Unknown aircraft';
            $entity = 'seat hold';
            $details = "Flight {$flight?->flight_number}; seat {$seatNumber}; record {$model->getKey()}";
        } elseif ($model instanceof FlightSeat) {
            $model->loadMissing('flight.aircraft', 'aircraftSeat');
            $flightSeat = $model;
            $seatNumber = $flightSeat->aircraftSeat?->seat_number ?? 'unknown seat';
            $flight = $flightSeat->flight;
            $aircraft = $flight?->aircraft?->model ?? 'Unknown aircraft';
            $entity = 'flight seat';
            $details = "Flight {$flight?->flight_number}; seat {$seatNumber}; record {$model->getKey()}";
        } else {
            return;
        }
        SeatManagementHistory::query()->create([
            'user_id' => $user?->id,
            'action' => "{$verb} {$entity}",
            'aircraft' => $aircraft,
            'details' => mb_substr(trim($details), 0, 500),
        ]);
    }
}
