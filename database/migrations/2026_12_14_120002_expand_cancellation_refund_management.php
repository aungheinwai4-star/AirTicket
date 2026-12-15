<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_cancellations', function (Blueprint $table): void {
            $table->index('booking_id');
        });

        Schema::table('booking_cancellations', function (Blueprint $table): void {
            $table->dropUnique('booking_cancellations_booking_id_unique');
            $table->string('reference', 40)->nullable()->unique();
            $table->string('source', 20)->default('customer');
            $table->foreignId('status_id')->nullable()->after('cancelled_by')
                ->constrained('master_data_items')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('requested_at')->nullable()->after('reason');
            $table->dateTime('approved_at')->nullable();
            $table->dateTime('rejected_at')->nullable();
            $table->string('rejection_reason', 500)->nullable();
            $table->decimal('cancellation_fee', 12, 2)->default(0);
            $table->decimal('refund_amount', 12, 2)->default(0);
            $table->json('calculation_snapshot')->nullable();
        });

        Schema::table('booking_cancellations', function (Blueprint $table): void {
            $table->dateTime('cancelled_at')->nullable()->change();
        });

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

        Schema::create('cancellation_policies', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('airline_id')->constrained('airlines')->restrictOnDelete();
            $table->foreignId('fare_id')->nullable()->constrained('fares')->nullOnDelete();
            $table->foreignId('seat_class_id')->nullable()
                ->constrained('master_data_items')->nullOnDelete();
            $table->foreignId('currency_id')->nullable()
                ->constrained('master_data_items')->nullOnDelete();
            $table->unsignedInteger('minimum_hours_before_departure')->default(0);
            $table->boolean('refundable_base_fare')->default(false);
            $table->boolean('refundable_taxes')->default(true);
            $table->boolean('refundable_service_fees')->default(false);
            $table->boolean('refundable_seat_fees')->default(false);
            $table->boolean('refundable_add_ons')->default(false);
            $table->boolean('airline_initiated_full_refund')->default(true);
            $table->string('fee_type', 20)->default('fixed');
            $table->decimal('fee_amount', 12, 2)->default(0);
            $table->dateTime('effective_from')->nullable();
            $table->dateTime('effective_until')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(
                ['airline_id', 'is_active', 'effective_from', 'effective_until'],
                'cancellation_policies_airline_effective_idx'
            );
            $table->index(['fare_id', 'seat_class_id']);
        });

        Schema::table('booking_seats', function (Blueprint $table): void {
            $table->dateTime('released_at')->nullable()->index();
        });

        Schema::table('refunds', function (Blueprint $table): void {
            $table->string('stripe_status', 40)->nullable();
        });

        Schema::create('refund_attempts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refund_id')->constrained('refunds')->restrictOnDelete();
            $table->unsignedInteger('attempt_number');
            $table->string('idempotency_key', 255)->unique();
            $table->string('gateway_refund_id', 150)->nullable()->index();
            $table->string('status', 30);
            $table->string('gateway_status', 40)->nullable();
            $table->json('gateway_response')->nullable();
            $table->text('failure_reason')->nullable();
            $table->dateTime('requested_at');
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['refund_id', 'attempt_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_attempts');

        Schema::table('refunds', function (Blueprint $table): void {
            $table->dropColumn('stripe_status');
        });

        Schema::table('booking_seats', function (Blueprint $table): void {
            $table->dropColumn('released_at');
        });

        Schema::dropIfExists('cancellation_policies');
        Schema::dropIfExists('booking_cancellation_passengers');

        Schema::table('booking_cancellations', function (Blueprint $table): void {
            $table->dropForeign(['status_id']);
            $table->dropForeign(['approved_by']);
            $table->dropForeign(['rejected_by']);
            $table->dropUnique(['reference']);
            $table->dropIndex(['booking_id']);
            $table->dropColumn([
                'reference',
                'source',
                'status_id',
                'approved_by',
                'rejected_by',
                'requested_at',
                'approved_at',
                'rejected_at',
                'rejection_reason',
                'cancellation_fee',
                'refund_amount',
                'calculation_snapshot',
            ]);
            $table->unique('booking_id');
        });

        Schema::table('booking_cancellations', function (Blueprint $table): void {
            $table->dateTime('cancelled_at')->nullable(false)->change();
        });
    }
};
