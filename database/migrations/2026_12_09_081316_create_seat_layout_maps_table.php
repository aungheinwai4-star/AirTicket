<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('seat_layout_maps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seat_layout_id')->unique()->constrained('seat_layouts')->cascadeOnDelete();
            $table->json('seat_map');
            $table->timestamps();
        });
    }

    public function down(): void { Schema::dropIfExists('seat_layout_maps'); }
};
