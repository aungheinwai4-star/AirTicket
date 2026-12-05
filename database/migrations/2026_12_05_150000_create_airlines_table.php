<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('airlines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('airline_code', 3)->unique();
            $table->text('description')->nullable();
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index('status_id');
            $table->index('name');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('airlines');
    }
};
