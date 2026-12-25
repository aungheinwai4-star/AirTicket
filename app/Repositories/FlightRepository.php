<?php

namespace App\Repositories;

use App\Contracts\FlightInterface;
use Illuminate\Database\Eloquent\Collection;

class FlightRepository extends BaseRepository implements FlightInterface
{
    public function __construct()
    {
        parent::__construct('Flight');
    }

    public function allByRole(string $role)
    {
        $query = $this->model->newQuery();
        $this->applyDefaultSelects($query);

        $page = request()->get('page', 1);

        return $query
            ->orderBy('created_at', 'desc')
            ->orderBy($this->model->getKeyName(), 'desc')
            ->paginate(10, ['*'], 'page', $page);
    }

    public function searchCustomerFlights(array $criteria): Collection
    {
        $query = $this->query()
            ->whereHas('departureAirport', fn ($airport) => $airport
                ->where('airport_code', $criteria['from']))
            ->whereHas('arrivalAirport', fn ($airport) => $airport
                ->where('airport_code', $criteria['to']))
            ->whereBetween('departure_datetime', $criteria['departure_window'])
            ->where('departure_datetime', '>', now())
            // Older flight records used the general active status category.
            ->where(function ($query): void {
                $query->whereHas('status', static fn ($status) => $status
                    ->where('key', 'scheduled')
                    ->where('is_active', true)
                    ->whereHas('category', static fn ($category) => $category
                        ->where('key', 'flight-status')))
                    ->orWhereHas('status', static fn ($status) => $status
                        ->where('key', 'active')
                        ->where('is_active', true)
                        ->whereHas('category', static fn ($category) => $category
                            ->where('key', 'status')));
            })
            ->whereHas('airline.status', static fn ($status) => $status
                ->where('key', 'active')
                ->whereHas('category', static fn ($category) => $category
                    ->where('key', 'status')))
            ->whereHas('departureAirport.status', static fn ($status) => $status
                ->where('key', 'active')
                ->whereHas('category', static fn ($category) => $category
                    ->where('key', 'status')))
            ->whereHas('arrivalAirport.status', static fn ($status) => $status
                ->where('key', 'active')
                ->whereHas('category', static fn ($category) => $category
                    ->where('key', 'status')))
            ->with([
                'airline' => fn ($airline) => $airline
                    ->select('id', 'name', 'airline_code')
                    ->with('media'),
                'departureAirport:id,airport_code,name',
                'arrivalAirport:id,airport_code,name',
                'fares' => fn ($fare) => $fare
                    ->where('is_active', true)
                    ->whereHas('seatClass', fn ($seatClass) => $seatClass
                        ->where('key', $criteria['seat_class_key'])
                        ->where('is_active', true)
                        ->whereHas('category', fn ($category) => $category
                            ->where('key', 'seat-class')))
                    ->whereHas('currency', fn ($currency) => $currency
                        ->where('is_active', true)
                        ->whereHas('category', fn ($category) => $category
                            ->where('key', 'currency')))
                    ->with([
                        'seatClass:id,key,value,label',
                        'currency:id,key,value,label',
                    ]),
            ])
            ->withCount(['flightSeats as available_seats_count' => fn ($seat) => $seat
                ->whereHas('status', fn ($status) => $status
                    ->where('key', 'available')
                    ->where('is_active', true)
                    ->whereHas('category', fn ($category) => $category
                        ->where('key', 'flight-seat-status')))
                ->whereHas('aircraftSeat', fn ($aircraftSeat) => $aircraftSeat
                    ->where('is_active', true)
                    ->whereHas('seatClass', fn ($seatClass) => $seatClass
                        ->where('key', $criteria['seat_class_key'])
                        ->whereHas('category', fn ($category) => $category
                            ->where('key', 'seat-class'))))
                ->whereDoesntHave('bookingSeats')
                ->whereDoesntHave('seatHold', fn ($hold) => $hold
                    ->where('expires_at', '>', now()))]);
        if (! empty($criteria['airline_code'])) {
            $query->whereHas('airline', fn ($airline) => $airline
                ->where('airline_code', $criteria['airline_code']));
        }

        if ($criteria['sort'] === 'price') {
            $farePrice = \App\Models\Fare::query()
                ->select('total_fare')
                ->whereColumn('fares.flight_id', 'flights.id')
                ->where('is_active', true)
                ->whereHas('seatClass', fn ($seatClass) => $seatClass
                    ->where('key', $criteria['seat_class_key'])
                    ->where('is_active', true))
                ->whereHas('currency', fn ($currency) => $currency
                    ->where('is_active', true)
                    ->whereHas('category', fn ($category) => $category
                        ->where('key', 'currency')))
                ->limit(1);

            $query
                ->orderByRaw(
                    'CASE WHEN ('.$farePrice->toSql().') IS NULL THEN 1 ELSE 0 END',
                    $farePrice->getBindings()
                )
                ->orderBy($farePrice);
        } else {
            $query->orderBy('departure_datetime');
        }

        return $query->orderBy('id')->get([
            'id',
            'airline_id',
            'departure_airport_id',
            'arrival_airport_id',
            'flight_number',
            'departure_datetime',
            'arrival_datetime',
        ]);
    }
}
