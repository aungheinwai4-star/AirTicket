<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('add_ons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('airline_id')->nullable()->constrained('airlines')->nullOnDelete();
            $table->foreignId('add_on_type_id')->constrained('master_data_items')->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('master_data_items')->restrictOnDelete();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->string('name', 150);
            $table->string('code', 50)->unique();
            $table->text('description')->nullable();
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->timestamp('deleted_at')->nullable();

            $table->index('airline_id');
            $table->index('add_on_type_id');
            $table->index('currency_id');
            $table->index('status_id');
            $table->index('is_active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('add_ons');
    }
};
