<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('add_on_price_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('add_on_id')->constrained('add_ons')->cascadeOnDelete();
            $table->foreignId('airline_id')->constrained('airlines')->restrictOnDelete();
            $table->decimal('price', 12, 2);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->foreignId('status_id')->constrained('master_data_items')->restrictOnDelete();
            $table->timestamps();
            $table->index(['add_on_id', 'airline_id']);
        });

        Schema::create('add_on_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('add_on_id')->unique()->constrained('add_ons')->cascadeOnDelete();
            $table->boolean('promo_fares')->default(false);
            $table->timestamps();
        });

        Schema::create('add_on_rule_cabins', function (Blueprint $table) {
            $table->id();
            $table->foreignId('add_on_rule_id')->constrained('add_on_rules')->cascadeOnDelete();
            $table->foreignId('seat_class_id')->constrained('master_data_items')->restrictOnDelete();
            $table->unique(['add_on_rule_id', 'seat_class_id']);
        });

        Schema::create('add_on_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('add_on_id')->nullable()->constrained('add_ons')->nullOnDelete();
            $table->string('add_on_name', 150);
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 255);
            $table->timestamps();
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('add_on_histories');
        Schema::dropIfExists('add_on_rule_cabins');
        Schema::dropIfExists('add_on_rules');
        Schema::dropIfExists('add_on_price_rules');
    }
};
