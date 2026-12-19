<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aircraft_seats', function (Blueprint $table): void {
            $table->dropUnique('aircraft_seats_aircraft_seat_unique');
            $table->unique(
                ['aircraft_id', 'seat_class_id', 'seat_number'],
                'aircraft_seats_aircraft_class_seat_unique'
            );
        });
    }

    public function down(): void
    {
        $duplicateSeatNumbers = DB::table('aircraft_seats')
            ->select('aircraft_id', 'seat_number')
            ->groupBy('aircraft_id', 'seat_number')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicateSeatNumbers) {
            throw new RuntimeException(
                'Cannot restore aircraft seat-number uniqueness while the same seat number exists in multiple cabins.'
            );
        }

        Schema::table('aircraft_seats', function (Blueprint $table): void {
            $table->dropUnique('aircraft_seats_aircraft_class_seat_unique');
            $table->unique(['aircraft_id', 'seat_number'], 'aircraft_seats_aircraft_seat_unique');
        });
    }
};
