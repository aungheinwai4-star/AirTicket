<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fares', function (Blueprint $table): void {
            $table->decimal('cabin_baggage_kg', 8, 2)->default(7);
            $table->decimal('checked_baggage_kg', 8, 2)->default(20);
        });
    }

    public function down(): void
    {
        Schema::table('fares', function (Blueprint $table): void {
            $table->dropColumn(['cabin_baggage_kg', 'checked_baggage_kg']);
        });
    }
};
