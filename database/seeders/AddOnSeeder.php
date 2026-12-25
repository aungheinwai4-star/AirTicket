<?php

namespace Database\Seeders;

use App\Models\AddOn;
use App\Models\BookingAddOn;
use Illuminate\Database\Seeder;

class AddOnSeeder extends Seeder
{
    private const UNWANTED_CODES = [
        'EXTRA-BAGGAGE-23KG',
        'SEAT-SELECTION',
        'MEAL-SELECTION',
        'TRAVEL-INSURANCE',
        'PRIORITY-BOARDING',
    ];

    public function run(): void
    {
        $inactiveStatusId = \App\Models\MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->where('key', 'inactive')
            ->value('id');

        foreach (AddOn::withTrashed()->whereIn('code', self::UNWANTED_CODES)->get() as $addOn) {
            if (BookingAddOn::where('add_on_id', $addOn->id)->exists()) {
                $addOn->is_active = false;
                if ($inactiveStatusId) {
                    $addOn->status_id = $inactiveStatusId;
                }
                $addOn->save();

                continue;
            }

            if (! $addOn->trashed()) {
                $addOn->delete();
            }
        }
    }
}
