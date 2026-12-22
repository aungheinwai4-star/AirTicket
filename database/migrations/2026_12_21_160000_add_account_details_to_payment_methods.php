<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('master_data_items', function (Blueprint $table) {
            $table->string('account_number', 100)->nullable()->after('description');
            $table->string('account_holder_name', 255)->nullable()->after('account_number');
            $table->string('image_path', 255)->nullable()->after('account_holder_name');
        });
    }

    public function down(): void
    {
        Schema::table('master_data_items', function (Blueprint $table) {
            $table->dropColumn(['account_number', 'account_holder_name', 'image_path']);
        });
    }
};
