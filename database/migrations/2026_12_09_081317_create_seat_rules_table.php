<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('seat_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 120)->unique();
            $table->foreignId('seat_class_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('action', 20);
            $table->string('description', 500);
            $table->json('conditions');
            $table->timestamps();
            $table->index(['seat_class_id', 'action']);
        });
    }

    public function down(): void { Schema::dropIfExists('seat_rules'); }
};
