<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airline_id')->constrained('airlines')->restrictOnDelete();
            $table->foreignId('aircraft_id')->constrained('aircraft')->restrictOnDelete();
            $table->foreignId('departure_airport_id')->constrained('airports')->restrictOnDelete();
            $table->foreignId('arrival_airport_id')->constrained('airports')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('flight_number', 20);
            $table->dateTime('departure_datetime');
            $table->dateTime('arrival_datetime');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->unique(
                ['airline_id', 'flight_number', 'departure_datetime'],
                'flights_airline_number_departure_unique'
            );
            $table->index(
                ['departure_airport_id', 'arrival_airport_id', 'departure_datetime'],
                'flights_route_departure_index'
            );
            $table->index('aircraft_id');
            $table->index('status_id');
            $table->index('departure_datetime');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE flights ADD CONSTRAINT flights_airports_differ_check CHECK (departure_airport_id <> arrival_airport_id)'
            );
            DB::statement(
                'ALTER TABLE flights ADD CONSTRAINT flights_arrival_after_departure_check CHECK (arrival_datetime > departure_datetime)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('flights');
    }
};
