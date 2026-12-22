<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $categoryId = DB::table('master_data_categories')
            ->where('key', 'payment-method')
            ->value('id');

        if (! $categoryId) {
            return;
        }

        DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->whereIn('key', ['stripe-card', 'mobile-wallet'])
            ->update(['is_active' => false, 'updated_at' => now()]);

        DB::table('master_data_items')
            ->where('master_data_category_id', $categoryId)
            ->where('key', 'bank-transfer')
            ->whereNotExists(function ($query): void {
                $query->select(DB::raw(1))
                    ->from('payments')
                    ->whereColumn('payments.payment_method_id', 'master_data_items.id');
            })
            ->delete();
    }

    public function down(): void
    {
        // Seeded inactive methods and removed bank transfer are not restored.
    }
};
