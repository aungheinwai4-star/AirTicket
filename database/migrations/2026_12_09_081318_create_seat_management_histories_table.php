<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('seat_management_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('seat_layout_id')->nullable()->constrained('seat_layouts')->nullOnDelete();
            $table->string('action', 160);
            $table->string('aircraft', 180)->nullable();
            $table->string('details', 500);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->nullable();
            $table->index('created_at');
        });
    }

    public function down(): void { Schema::dropIfExists('seat_management_histories'); }
};
