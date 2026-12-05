<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_passenger_id')->constrained('booking_passengers')->restrictOnDelete();
            $table->foreignId('flight_seat_id')->constrained('flight_seats')->restrictOnDelete();
            $table->foreignId('fare_id')->constrained('fares')->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('master_data_items')->restrictOnDelete();
            $table->decimal('base_fare', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_fee', 12, 2)->default(0);
            $table->decimal('seat_price', 12, 2);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(
                ['booking_passenger_id', 'flight_seat_id'],
                'booking_seats_passenger_flight_seat_unique'
            );
            $table->index('flight_seat_id');
            $table->index('fare_id');
            $table->index('currency_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_seats');
    }
};
