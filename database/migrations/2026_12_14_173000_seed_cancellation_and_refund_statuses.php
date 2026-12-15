<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categories = [
            [
                'key' => 'refund-status',
                'name' => 'Refund Status',
                'description' => 'Customer refund request and processing statuses.',
                'sort_order' => 15,
                'items' => [
                    ['pending-review', 'Pending Review'],
                    ['pending', 'Pending'],
                    ['processing', 'Processing'],
                    ['completed', 'Completed'],
                    ['failed', 'Failed'],
                    ['cancelled', 'Cancelled'],
                    ['rejected', 'Rejected'],
                ],
            ],
            [
                'key' => 'cancellation-status',
                'name' => 'Cancellation Status',
                'description' => 'Customer and administrator cancellation request statuses.',
                'sort_order' => 16,
                'items' => [
                    ['pending-review', 'Pending Review'],
                    ['approved', 'Approved'],
                    ['rejected', 'Rejected'],
                    ['completed', 'Completed'],
                ],
            ],
        ];

        foreach ($categories as $category) {
            $categoryId = DB::table('master_data_categories')
                ->where('key', $category['key'])
                ->value('id');

            if ($categoryId === null) {
                $now = now();
                $categoryId = DB::table('master_data_categories')->insertGetId([
                    'key' => $category['key'],
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'sort_order' => $category['sort_order'],
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            foreach ($category['items'] as $index => [$key, $label]) {
                $now = now();
                DB::table('master_data_items')->insertOrIgnore([
                    'master_data_category_id' => $categoryId,
                    'key' => $key,
                    'value' => $label,
                    'label' => $label,
                    'description' => null,
                    'sort_order' => $index + 1,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        // These status rows may be referenced by saved cancellation and refund records.
    }
};
