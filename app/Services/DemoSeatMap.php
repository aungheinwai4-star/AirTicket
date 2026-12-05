<?php

namespace App\Services;

class DemoSeatMap
{
    private const COLUMNS = ['A', 'B', 'C', 'D', 'E', 'G', 'H', 'J', 'K'];

    private const FIRST_CLASS_COLUMNS = ['A', 'D', 'F', 'K'];

    private const FIRST_CLASS_AVAILABLE_SEATS = [
        14 => ['A', 'D'],
        15 => ['K'],
        16 => self::FIRST_CLASS_COLUMNS,
        17 => ['D', 'F'],
        18 => self::FIRST_CLASS_COLUMNS,
        20 => self::FIRST_CLASS_COLUMNS,
        21 => self::FIRST_CLASS_COLUMNS,
    ];

    private const FORWARD_SEATS = [
        41 => ['A', 'K'],
        42 => ['A', 'G', 'K'],
        43 => ['A', 'B', 'E', 'H', 'J'],
        44 => ['A', 'B', 'C', 'E'],
        45 => ['A', 'B', 'C', 'E', 'G', 'H', 'J'],
        46 => self::COLUMNS,
        47 => self::COLUMNS,
    ];

    private const STANDARD_SEATS = [
        48 => ['B', 'E'],
        49 => ['C'],
        50 => ['B', 'G'],
        51 => ['B', 'G', 'J'],
        52 => ['J'],
        53 => ['E'],
        54 => ['G'],
        56 => [],
        57 => ['B', 'E', 'G', 'H', 'J'],
        58 => ['C', 'E', 'G', 'J'],
        59 => ['E'],
        60 => ['G'],
        61 => ['E', 'G'],
        62 => ['B', 'E', 'G', 'H', 'J'],
        63 => ['B', 'C'],
        64 => ['C', 'E', 'G'],
        65 => ['C', 'E', 'G'],
        66 => ['C', 'E', 'G', 'H'],
        67 => ['C', 'E', 'G', 'H', 'J'],
        68 => ['B', 'C', 'E', 'G', 'H', 'J'],
        69 => ['B', 'C', 'E', 'G', 'H', 'J'],
        70 => ['B', 'C', 'D', 'E', 'G'],
    ];

    public static function columns(): array
    {
        return self::COLUMNS;
    }

    public static function firstClassColumns(): array
    {
        return self::FIRST_CLASS_COLUMNS;
    }

    public static function firstClassRows(): array
    {
        $rows = [];

        foreach ([11, 12, 14, 15, 16, 17, 18, 19, 20, 21] as $number) {
            $seats = [];

            foreach (self::FIRST_CLASS_COLUMNS as $column) {
                $available = \in_array($column, self::FIRST_CLASS_AVAILABLE_SEATS[$number] ?? [], true);
                $seats[$column] = [
                    'label' => $number.$column,
                    'status' => $available ? 'available' : 'unavailable',
                    'price' => 0,
                ];
            }

            $rows[] = [
                'number' => $number,
                'seats' => $seats,
            ];
        }

        return $rows;
    }

    public static function rows(): array
    {
        $rows = [];

        foreach (range(41, 70) as $number) {
            $seats = [];

            foreach (self::COLUMNS as $column) {
                if ($number === 55 && in_array($column, ['H', 'J'], true)) {
                    $status = 'extra';
                } elseif ($number === 55 && in_array($column, ['D', 'E'], true)) {
                    $status = 'standard';
                } elseif (in_array($column, self::FORWARD_SEATS[$number] ?? [], true)) {
                    $status = 'forward';
                } elseif (in_array($column, self::STANDARD_SEATS[$number] ?? [], true)) {
                    $status = 'standard';
                } else {
                    $status = 'unavailable';
                }

                $seats[$column] = [
                    'label' => $number.$column,
                    'status' => $status,
                    'price' => match ($status) {
                        'extra' => 30,
                        'forward' => 20,
                        default => 0,
                    },
                ];
            }

            $rows[] = [
                'number' => $number,
                'seats' => $seats,
            ];
        }

        return $rows;
    }
}
