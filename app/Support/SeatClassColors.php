<?php

namespace App\Support;

final class SeatClassColors
{
    public static function forKey(?string $key): string
    {
        $normalized = strtolower(preg_replace('/[^a-z0-9]+/i', '', (string) $key));

        return match ($normalized) {
            'first', 'firstclass' => '#b45309',
            'business', 'businessclass' => '#0B4F9F',
            'economy', 'economyclass' => '#93C5FD',
            default => '#475569',
        };
    }
}
