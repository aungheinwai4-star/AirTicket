<?php

namespace App\Repositories;

use App\Contracts\FlightSeatInterface;
use App\Models\FlightSeat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class FlightSeatRepository extends BaseRepository implements FlightSeatInterface
{
    public function __construct()
    {
        parent::__construct('FlightSeat');
    }

    public function forCustomerSeatMap(int $flightId): Collection
    {
        return $this->customerSeatQuery()
            ->where('flight_id', $flightId)
            ->whereHas('aircraftSeat', fn (Builder $seat) => $seat->where('is_active', true))
            ->get();
    }

    public function findForCustomerSelection(int $flightSeatId): ?FlightSeat
    {
        /** @var FlightSeat|null $flightSeat */
        $flightSeat = $this->customerSeatQuery()
            ->whereKey($flightSeatId)
            ->lockForUpdate()
            ->first();

        return $flightSeat;
    }

    private function customerSeatQuery(): Builder
    {
        return $this->query()->with([
            'flight:id,airline_id,departure_airport_id,arrival_airport_id,status_id,flight_number,departure_datetime,arrival_datetime',
            'flight.airline:id,name,airline_code',
            'flight.departureAirport:id,airport_code,name',
            'flight.arrivalAirport:id,airport_code,name',
            'flight.status:id,key,is_active,master_data_category_id',
            'flight.status.category:id,key',
            'flight.fares:id,flight_id,seat_class_id,currency_id,base_fare,tax_amount,service_fee,total_fare,is_active,is_promotional',
            'flight.fares.seatClass:id,key,value,label,is_active,master_data_category_id',
            'flight.fares.seatClass.category:id,key',
            'flight.fares.currency:id,key,value,label,is_active,master_data_category_id',
            'flight.fares.currency.category:id,key',
            'aircraftSeat:id,seat_class_id,seat_number,row_number,seat_column,seat_type_id,is_active',
            'aircraftSeat.seatClass:id,key,value,label,is_active,master_data_category_id',
            'aircraftSeat.seatClass.category:id,key',
            'aircraftSeat.seatType:id,key,value,label,master_data_category_id',
            'aircraftSeat.seatType.category:id,key',
            'status:id,key,is_active,master_data_category_id',
            'status.category:id,key',
            'seatHold:id,flight_seat_id,user_id,booking_passenger_id,fare_id,currency_id,base_fare,tax_amount,service_fee,seat_price,expires_at',
            'seatHold.bookingPassenger:id,booking_id,first_name,last_name',
            'bookingSeats:id,flight_seat_id,booking_passenger_id',
        ]);
    }
}
