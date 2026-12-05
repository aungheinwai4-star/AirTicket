<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bookings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('flight_id')->constrained('flights')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('booking_reference', 30)->unique();
            $table->string('pnr', 20)->nullable()->unique();
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->dateTime('booked_at')->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('user_id');
            $table->index('flight_id');
            $table->index('status_id');
            $table->index('booked_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
    }
};
