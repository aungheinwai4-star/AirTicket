<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_seat_id')->unique()->constrained('booking_seats')->restrictOnDelete();
            $table->foreignId('ticket_status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('ticket_number', 50)->unique();
            $table->dateTime('issued_at')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->index('ticket_status_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
