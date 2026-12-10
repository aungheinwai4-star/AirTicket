<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_legs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->cascadeOnDelete();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->string('direction', 10);
            $table->unsignedSmallInteger('sequence')->default(1);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(
                ['booking_id', 'direction', 'sequence'],
                'booking_legs_booking_direction_sequence_unique'
            );
            $table->index('flight_id');
        });

        DB::table('bookings')
            ->select(['id', 'flight_id'])
            ->orderBy('id')
            ->chunk(500, function ($bookings): void {
                $legs = $bookings->map(fn ($booking): array => [
                    'booking_id' => $booking->id,
                    'flight_id' => $booking->flight_id,
                    'direction' => 'outbound',
                    'sequence' => 1,
                ])->all();

                if ($legs !== []) {
                    DB::table('booking_legs')->insert($legs);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_legs');
    }
};
