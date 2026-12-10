<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->foreignId('seat_class_id')->constrained('master_data_items')->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('master_data_items')->restrictOnDelete();
            $table->decimal('base_fare', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_fee', 12, 2)->default(0);
            $table->decimal('total_fare', 12, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['flight_id', 'seat_class_id'], 'fares_flight_seat_class_unique');
            $table->index('currency_id');
            $table->index('is_active');
        });

        if (DB::getDriverName() !== 'sqlite') {
            DB::statement(
                'ALTER TABLE fares ADD CONSTRAINT fares_total_matches_components_check CHECK (total_fare = base_fare + tax_amount + service_fee)'
            );
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fares');
    }
};
