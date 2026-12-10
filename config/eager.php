<?php

return [
    'models' => [
    App\Models\User::class => [
        'roles' => ['label' => 'name'],
        'media' => ['label' => 'url'],
        'clientProfiles' => ['label' => 'id'],
        'eager_load' => [
            'roles:id,name,guard_name',
            'roles.permissions:id,name,guard_name',
            'media:id,mediable_id,mediable_type,url',
            'clientProfiles:id,user_id,organization_id',
            'clientProfiles.organization:id,name',
        ],
    ],

    App\Models\Role::class => [
        'permissions' => ['label' => 'name'],
        'users' => ['label' => 'name'],
        'eager_load' => [
            'permissions:id,name,guard_name',
            'users:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\Permission::class => [
        'roles' => ['label' => 'name'],
        'eager_load' => [
            'roles:id,name,guard_name',
        ],
    ],

    App\Models\Organization::class => [
        'clientProfiles' => ['label' => 'user.name'],
        'eager_load' => [
            'clientProfiles:id,user_id,organization_id',
            'clientProfiles.user:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\ClientProfile::class => [
        'user' => ['label' => 'name'],
        'organization' => ['label' => 'name'],
        'eager_load' => [
            'user:id,first_name,middle_name,last_name,email',
            'organization:id,name',
        ],
    ],

    App\Models\Media::class => [
        'mediable' => ['label' => 'id'],
        'eager_load' => ['mediable'],
    ],

    App\Models\Message::class => [
        'eager_load' => [],
    ],

    App\Models\CommonTable::class => [
        'eager_load' => [],
    ],

    App\Models\MasterDataCategory::class => [
        'items' => ['label' => 'value'],
        'eager_load' => [
            'items:id,master_data_category_id,key,value,label,is_active,sort_order',
        ],
    ],

    App\Models\MasterDataItem::class => [
        'category' => ['label' => 'name'],
        'eager_load' => [
            'category:id,key,name',
        ],
    ],

    App\Models\Airline::class => [
        'status' => ['label' => 'value'],
        'eager_load' => [
            'status:id,key,value,label',
            'media:id,mediable_id,mediable_type,url,original_filename,mime_type,size,uploaded_at',
        ],
    ],

    App\Models\Airport::class => [
        'status' => ['label' => 'value'],
        'address' => ['label' => 'address_line_1'],
        'eager_load' => [
            'status:id,key,value,label',
            'address:id,country_id,state_id,district_id,township_id,ward_id,street_id,address_line_1,address_line_2,building_name,unit_number,postal_code,landmark,latitude,longitude',
            'address.country:id,iso2,name',
            'address.state:id,country_id,name,name_local',
            'address.district:id,state_id,name,name_local',
            'address.township:id,district_id,name,name_local',
            'address.ward:id,township_id,name,name_local,postal_code',
            'address.street:id,township_id,ward_id,name,name_local',
            'media:id,mediable_id,mediable_type,url,original_filename,mime_type,size,uploaded_at',
        ],
    ],

    App\Models\Aircraft::class => [
        'airline' => ['label' => 'name'],
        'status' => ['label' => 'value'],
        'eager_load' => [
            'airline:id,name,airline_code',
            'status:id,key,value,label',
            'media:id,mediable_id,mediable_type,url,original_filename,mime_type,size,uploaded_at',
        ],
    ],

    App\Models\AircraftSeat::class => [
        'aircraft' => ['label' => 'aircraft_code'],
        'seatClass' => ['label' => 'value'],
        'seatType' => ['label' => 'value'],
        'eager_load' => [
            'aircraft:id,airline_id,status_id,aircraft_code,model',
            'seatClass:id,key,value,label',
            'seatType:id,key,value,label',
        ],
    ],

    App\Models\Flight::class => [
        'airline' => ['label' => 'name'],
        'aircraft' => ['label' => 'aircraft_code'],
        'departureAirport' => ['label' => 'name'],
        'arrivalAirport' => ['label' => 'name'],
        'status' => ['label' => 'value'],
        'eager_load' => [
            'airline:id,name,airline_code',
            'aircraft:id,airline_id,aircraft_code,model',
            'departureAirport:id,address_id,airport_code,name',
            'departureAirport.address:id,country_id,state_id,district_id,township_id,address_line_1,postal_code',
            'arrivalAirport:id,address_id,airport_code,name',
            'arrivalAirport.address:id,country_id,state_id,district_id,township_id,address_line_1,postal_code',
            'status:id,key,value,label',
            'media:id,mediable_id,mediable_type,url,original_filename,mime_type,size,uploaded_at',
        ],
    ],

    App\Models\FlightSeat::class => [
        'flight' => ['label' => 'flight_number'],
        'aircraftSeat' => ['label' => 'seat_number'],
        'status' => ['label' => 'value'],
        'eager_load' => [
            'flight:id,airline_id,aircraft_id,departure_airport_id,arrival_airport_id,status_id,flight_number,departure_datetime,arrival_datetime',
            'aircraftSeat:id,aircraft_id,seat_class_id,seat_number,row_number,seat_column',
            'aircraftSeat.seatClass:id,key,value,label',
            'status:id,key,value,label',
            'seatHold:id,flight_seat_id,user_id,expires_at',
        ],
    ],

    App\Models\Fare::class => [
        'flight' => ['label' => 'flight_number'],
        'seatClass' => ['label' => 'value'],
        'currency' => ['label' => 'value'],
        'eager_load' => [
            'flight:id,airline_id,departure_airport_id,arrival_airport_id,flight_number,departure_datetime',
            'flight.airline:id,name,airline_code',
            'flight.departureAirport:id,airport_code,name',
            'flight.arrivalAirport:id,airport_code,name',
            'seatClass:id,key,value,label',
            'currency:id,key,value,label',
        ],
    ],

    App\Models\Booking::class => [
        'user' => ['label' => 'email'],
        'flight' => ['label' => 'flight_number'],
        'status' => ['label' => 'value'],
        'currency' => ['label' => 'value'],
        'eager_load' => [
            'user:id,first_name,middle_name,last_name,email',
            'flight:id,airline_id,aircraft_id,departure_airport_id,arrival_airport_id,status_id,flight_number,departure_datetime,arrival_datetime',
            'flight.airline:id,name,airline_code',
            'flight.departureAirport:id,address_id,airport_code,name',
            'flight.arrivalAirport:id,address_id,airport_code,name',
            'status:id,key,value,label',
            'currency:id,key,value,label',
            'passengers:id,booking_id,gender_id,first_name,last_name,date_of_birth,passport_number',
            'passengers.gender:id,key,value,label',
            'payments:id,booking_id,payment_method_id,payment_status_id,currency_id,amount,paid_at',
            'payments.paymentMethod:id,key,value,label',
            'payments.paymentStatus:id,key,value,label',
            'payments.currency:id,key,value,label',
        ],
    ],

    App\Models\BookingPassenger::class => [
        'booking' => ['label' => 'booking_reference'],
        'gender' => ['label' => 'value'],
        'eager_load' => [
            'booking:id,user_id,flight_id,status_id,currency_id,booking_reference,pnr',
            'gender:id,key,value,label',
            'bookingSeats:id,booking_passenger_id,flight_seat_id,fare_id,currency_id,seat_price',
            'bookingSeats.flightSeat:id,flight_id,aircraft_seat_id,status_id',
            'bookingSeats.flightSeat.aircraftSeat:id,aircraft_id,seat_number,row_number,seat_column',
            'bookingAddOns:id,booking_passenger_id,add_on_id,currency_id,status_id,quantity,unit_price,total_price',
            'bookingAddOns.addOn:id,name,code',
        ],
    ],

    App\Models\BookingSeat::class => [
        'passenger' => ['label' => 'first_name'],
        'flightSeat' => ['label' => 'aircraftSeat.seat_number'],
        'fare' => ['label' => 'total_fare'],
        'currency' => ['label' => 'value'],
        'eager_load' => [
            'passenger:id,booking_id,first_name,last_name',
            'flightSeat:id,flight_id,aircraft_seat_id,status_id',
            'flightSeat.aircraftSeat:id,aircraft_id,seat_class_id,seat_number,row_number,seat_column',
            'fare:id,flight_id,seat_class_id,currency_id,total_fare',
            'currency:id,key,value,label',
            'ticket:id,booking_seat_id,ticket_status_id,ticket_number,issued_at',
        ],
    ],

    App\Models\SeatHold::class => [
        'flightSeat' => ['label' => 'aircraftSeat.seat_number'],
        'user' => ['label' => 'email'],
        'eager_load' => [
            'flightSeat:id,flight_id,aircraft_seat_id,status_id',
            'flightSeat.aircraftSeat:id,aircraft_id,seat_number,row_number,seat_column',
            'user:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\Payment::class => [
        'booking' => ['label' => 'booking_reference'],
        'paymentMethod' => ['label' => 'value'],
        'paymentStatus' => ['label' => 'value'],
        'currency' => ['label' => 'value'],
        'eager_load' => [
            'booking:id,user_id,flight_id,booking_reference,pnr',
            'paymentMethod:id,key,value,label',
            'paymentStatus:id,key,value,label',
            'currency:id,key,value,label',
        ],
    ],

    App\Models\Ticket::class => [
        'bookingSeat' => ['label' => 'passenger.first_name'],
        'ticketStatus' => ['label' => 'value'],
        'eager_load' => [
            'bookingSeat:id,booking_passenger_id,flight_seat_id,fare_id,currency_id',
            'bookingSeat.passenger:id,booking_id,first_name,last_name',
            'ticketStatus:id,key,value,label',
        ],
    ],

    App\Models\AuditLog::class => [
        'user' => ['label' => 'email'],
        'eager_load' => [
            'user:id,first_name,middle_name,last_name,email',
        ],
    ],

    App\Models\AddOn::class => [
        'airline' => ['label' => 'name'],
        'type' => ['label' => 'value'],
        'currency' => ['label' => 'value'],
        'status' => ['label' => 'value'],
        'eager_load' => [
            'airline:id,name,airline_code',
            'type:id,key,value,label',
            'currency:id,key,value,label',
            'status:id,key,value,label',
            'media:id,mediable_id,mediable_type,url,original_filename,mime_type,size,uploaded_at',
        ],
    ],

    App\Models\BookingAddOn::class => [
        'passenger' => ['label' => 'first_name'],
        'addOn' => ['label' => 'name'],
        'currency' => ['label' => 'value'],
        'status' => ['label' => 'value'],
        'eager_load' => [
            'passenger:id,booking_id,first_name,last_name',
            'addOn:id,airline_id,add_on_type_id,currency_id,status_id,name,code,price',
            'currency:id,key,value,label',
            'status:id,key,value,label',
        ],
    ],
    ],
];
