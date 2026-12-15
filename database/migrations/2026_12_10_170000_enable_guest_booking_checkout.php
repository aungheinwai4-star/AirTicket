<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
            $table->string('guest_access_token', 64)->nullable()->unique()->after('user_id');
        });

        Schema::table('seat_holds', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('seat_holds', function (Blueprint $table): void {
            $table->foreignId('user_id')->nullable(false)->change();
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropUnique(['guest_access_token']);
            $table->dropColumn('guest_access_token');
            $table->foreignId('user_id')->nullable(false)->change();
        });
    }
};
