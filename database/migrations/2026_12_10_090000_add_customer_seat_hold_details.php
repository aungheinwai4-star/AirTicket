<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seat_holds', function (Blueprint $table): void {
            $table->foreignId('booking_passenger_id')
                ->nullable()
                ->after('user_id')
                ->constrained('booking_passengers')
                ->restrictOnDelete();
            $table->foreignId('fare_id')
                ->nullable()
                ->after('booking_passenger_id')
                ->constrained('fares')
                ->restrictOnDelete();
            $table->foreignId('currency_id')
                ->nullable()
                ->after('fare_id')
                ->constrained('master_data_items')
                ->restrictOnDelete();
            $table->decimal('base_fare', 12, 2)->nullable();
            $table->decimal('tax_amount', 12, 2)->nullable();
            $table->decimal('service_fee', 12, 2)->nullable();
            $table->decimal('seat_price', 12, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('seat_holds', function (Blueprint $table): void {
            $table->dropForeign(['booking_passenger_id']);
            $table->dropForeign(['fare_id']);
            $table->dropForeign(['currency_id']);
            $table->dropColumn([
                'booking_passenger_id',
                'fare_id',
                'currency_id',
                'base_fare',
                'tax_amount',
                'service_fee',
                'seat_price',
            ]);
        });
    }
};
