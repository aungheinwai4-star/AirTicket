<?php

namespace Database\Seeders;

use App\Models\AddOn;
use App\Models\MasterDataItem;
use Illuminate\Database\Seeder;
use RuntimeException;

class AddOnSeeder extends Seeder
{
    public function run(): void
    {
        $typeIds = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'add-on-type'))
            ->pluck('id', 'key');
        $currencyId = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'currency'))
            ->where('key', 'USD')->value('id');
        $statuses = MasterDataItem::query()
            ->whereHas('category', fn ($query) => $query->where('key', 'status'))
            ->pluck('id', 'key');

        if (! $currencyId || ! isset($statuses['active'], $statuses['inactive'])) {
            throw new RuntimeException('Seed currencies and statuses before add-ons.');
        }

        $defaults = [
            ['code' => 'EXTRA-BAGGAGE-23KG', 'name' => 'Extra Baggage (23kg)', 'type' => 'extra-baggage', 'price' => 30, 'description' => 'Add extra baggage for your journey.', 'status' => 'active'],
            ['code' => 'SEAT-SELECTION', 'name' => 'Seat Selection', 'type' => 'seat-selection', 'price' => 15, 'description' => 'Choose your preferred seat before departure.', 'status' => 'active'],
            ['code' => 'MEAL-SELECTION', 'name' => 'Meal Selection', 'type' => 'meal', 'price' => 12, 'description' => 'Choose a meal for your flight.', 'status' => 'active'],
            ['code' => 'TRAVEL-INSURANCE', 'name' => 'Travel Insurance', 'type' => 'travel-insurance', 'price' => 20, 'description' => 'Travel protection for your trip.', 'status' => 'active'],
            ['code' => 'PRIORITY-BOARDING', 'name' => 'Priority Boarding', 'type' => 'priority-boarding', 'price' => 10, 'description' => 'Board the aircraft ahead of general boarding.', 'status' => 'inactive'],
        ];

        foreach ($defaults as $default) {
            if (! isset($typeIds[$default['type']])) {
                throw new RuntimeException("Missing add-on type '{$default['type']}'.");
            }

            $addOn = AddOn::withTrashed()->firstOrCreate(
                ['code' => $default['code']],
                [
                    'name' => $default['name'],
                    'add_on_type_id' => $typeIds[$default['type']],
                    'currency_id' => $currencyId,
                    'status_id' => $statuses[$default['status']],
                    'description' => $default['description'],
                    'price' => $default['price'],
                    'is_active' => $default['status'] === 'active',
                ]
            );

            if ($addOn->trashed()) {
                $addOn->restore();
            }
        }
    }
}
