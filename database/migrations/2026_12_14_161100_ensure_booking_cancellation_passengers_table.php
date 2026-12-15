<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('booking_cancellation_passengers')) {
            Schema::create('booking_cancellation_passengers', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_cancellation_id')
                    ->constrained('booking_cancellations')->restrictOnDelete();
                $table->foreignId('booking_passenger_id')
                    ->constrained('booking_passengers')->restrictOnDelete();
                $table->decimal('cancellation_fee', 12, 2)->default(0);
                $table->decimal('refund_amount', 12, 2)->default(0);
                $table->json('calculation_snapshot')->nullable();
                $table->dateTime('cancelled_at')->nullable();
                $table->timestamps();

                $table->unique(
                    ['booking_cancellation_id', 'booking_passenger_id'],
                    'booking_cancellation_passengers_unique'
                );
                $table->index(
                    ['booking_passenger_id', 'cancelled_at'],
                    'booking_cancel_passenger_cancelled_idx'
                );
            });
        }

        if (! Schema::hasIndex(
            'booking_cancellation_passengers',
            'booking_cancel_passenger_cancelled_idx'
        )) {
            Schema::table('booking_cancellation_passengers', function (Blueprint $table): void {
                $table->index(
                    ['booking_passenger_id', 'cancelled_at'],
                    'booking_cancel_passenger_cancelled_idx'
                );
            });
        }
    }

    public function down(): void
    {
        // This repair migration may be the only migration that created this table on an existing database.
        // Keep its records if this migration is rolled back.
    }
};
