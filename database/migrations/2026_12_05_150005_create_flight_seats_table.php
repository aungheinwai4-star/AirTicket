<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flight_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->foreignId('aircraft_seat_id')->constrained('aircraft_seats')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['flight_id', 'aircraft_seat_id'], 'flight_seats_flight_aircraft_seat_unique');
            $table->index(['flight_id', 'status_id'], 'flight_seats_flight_status_index');
            $table->index('aircraft_seat_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flight_seats');
    }
};
