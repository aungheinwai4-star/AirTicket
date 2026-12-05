<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('aircraft', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airline_id')->constrained('airlines')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('aircraft_code', 50)->unique();
            $table->string('model', 100);
            $table->string('manufacturer', 100)->nullable();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index('airline_id');
            $table->index('status_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aircraft');
    }
};
