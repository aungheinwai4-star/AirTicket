<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $genderCategoryId = DB::table('master_data_categories')
            ->where('key', 'gender')
            ->value('id');

        if (!$genderCategoryId) {
            return;
        }

        DB::table('master_data_items')
            ->where('master_data_category_id', $genderCategoryId)
            ->whereIn('key', ['other', 'prefer-not-to-say'])
            ->delete();
    }

    public function down(): void
    {
        $genderCategoryId = DB::table('master_data_categories')
            ->where('key', 'gender')
            ->value('id');

        if (!$genderCategoryId) {
            return;
        }

        DB::table('master_data_items')->insertOrIgnore([
            [
                'master_data_category_id' => $genderCategoryId,
                'key' => 'other',
                'value' => 'Other',
                'label' => 'Other',
                'description' => null,
                'sort_order' => 3,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'master_data_category_id' => $genderCategoryId,
                'key' => 'prefer-not-to-say',
                'value' => 'Prefer not to say',
                'label' => 'Prefer not to say',
                'description' => null,
                'sort_order' => 4,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }
};
