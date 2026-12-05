<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aircraft_seats', function (Blueprint $table) {
            $table->id();
            $table->foreignId('aircraft_id')->constrained('aircraft')->restrictOnDelete();
            $table->foreignId('seat_class_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('seat_number', 10);
            $table->integer('row_number')->nullable();
            $table->string('seat_column', 5)->nullable();
            $table->foreignId('seat_type_id')->nullable()->constrained('master_data_items')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();

            $table->unique(['aircraft_id', 'seat_number'], 'aircraft_seats_aircraft_seat_unique');
            $table->index(['aircraft_id', 'seat_class_id'], 'aircraft_seats_aircraft_class_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aircraft_seats');
    }
};
