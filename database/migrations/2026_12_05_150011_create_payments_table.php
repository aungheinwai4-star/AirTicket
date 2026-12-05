<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('bookings')->restrictOnDelete();
            $table->foreignId('payment_method_id')->constrained('master_data_items')->restrictOnDelete();
            $table->foreignId('payment_status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('transaction_reference', 100)->nullable()->unique();
            $table->string('gateway_name', 100)->nullable();
            $table->string('gateway_transaction_id', 150)->nullable();
            $table->text('failure_reason')->nullable();
            $table->decimal('amount', 12, 2);
            $table->dateTime('paid_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('booking_id');
            $table->index('payment_status_id');
            $table->index('payment_method_id');
            $table->index('currency_id');
            $table->unique(
                ['gateway_name', 'gateway_transaction_id'],
                'payments_gateway_transaction_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
