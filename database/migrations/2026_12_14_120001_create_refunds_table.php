<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payment_id')->constrained('payments')->restrictOnDelete();
            $table->foreignId('booking_cancellation_id')->constrained('booking_cancellations')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->decimal('amount', 12, 2)->nullable();
            $table->string('gateway_refund_id', 150)->nullable()->unique();
            $table->text('failure_reason')->nullable();
            $table->dateTime('requested_at');
            $table->dateTime('processed_at')->nullable();
            $table->timestamps();

            $table->index(['payment_id', 'status_id']);
            $table->index('booking_cancellation_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
    }
};
