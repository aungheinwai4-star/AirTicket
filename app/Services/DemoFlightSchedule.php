<?php

namespace App\Services;

class DemoFlightSchedule
{
    public static function all(): array
    {
        return [
            'UB101' => [
                'id' => 'UB101',
                'code' => 'UB',
                'airline' => 'Myanmar National Airlines',
                'flight_number' => 'UB 101',
                'departure' => '07:45',
                'arrival' => '08:40',
                'duration' => '55m',
                'seats' => 8,
                'price' => 72,
            ],
            'K7230' => [
                'id' => 'K7230',
                'code' => 'K7',
                'airline' => 'Air KBZ',
                'flight_number' => 'K7 230',
                'departure' => '10:20',
                'arrival' => '11:15',
                'duration' => '55m',
                'seats' => 5,
                'price' => 84,
            ],
            'UB105' => [
                'id' => 'UB105',
                'code' => 'UB',
                'airline' => 'Myanmar National Airlines',
                'flight_number' => 'UB 105',
                'departure' => '16:10',
                'arrival' => '17:05',
                'duration' => '55m',
                'seats' => 3,
                'price' => 96,
            ],
        ];
    }
}
