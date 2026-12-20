<?php

namespace Database\Seeders;

use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use Illuminate\Database\Seeder;
use RuntimeException;

class MasterDataItemSeeder extends Seeder
{
    public function run(): void
    {
        $items = [

            // ==========================================
            // GENERAL STATUS
            // Airlines, Airports, Aircraft, Add-ons
            // ==========================================

            'status' => [
                ['key' => 'active', 'value' => 'Active', 'label' => 'Active'],
                ['key' => 'inactive', 'value' => 'Inactive', 'label' => 'Inactive'],
            ],

            // ==========================================
            // ACCOUNT STATUS
            // ==========================================

            'account-status' => [
                ['key' => 'active', 'value' => 'Active', 'label' => 'Active'],
                ['key' => 'inactive', 'value' => 'Inactive', 'label' => 'Inactive'],
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'suspended', 'value' => 'Suspended', 'label' => 'Suspended'],
            ],

            // ==========================================
            // FLIGHT STATUS
            // ==========================================

            'flight-status' => [
                ['key' => 'scheduled', 'value' => 'Scheduled', 'label' => 'Scheduled'],
                ['key' => 'boarding', 'value' => 'Boarding', 'label' => 'Boarding'],
                ['key' => 'departed', 'value' => 'Departed', 'label' => 'Departed'],
                ['key' => 'arrived', 'value' => 'Arrived', 'label' => 'Arrived'],
                ['key' => 'delayed', 'value' => 'Delayed', 'label' => 'Delayed'],
                ['key' => 'cancelled', 'value' => 'Cancelled', 'label' => 'Cancelled'],
            ],

            // ==========================================
            // FLIGHT SEAT STATUS
            // ==========================================

            'flight-seat-status' => [
                ['key' => 'available', 'value' => 'Available', 'label' => 'Available'],
                ['key' => 'held', 'value' => 'Held', 'label' => 'Temporarily Reserved'],
                ['key' => 'booked', 'value' => 'Booked', 'label' => 'Booked'],
                ['key' => 'blocked', 'value' => 'Blocked', 'label' => 'Blocked'],
            ],

            // ==========================================
            // BOOKING STATUS
            // ==========================================

            'booking-status' => [
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'confirmed', 'value' => 'Confirmed', 'label' => 'Confirmed'],
                ['key' => 'cancelled', 'value' => 'Cancelled', 'label' => 'Cancelled'],
                ['key' => 'expired', 'value' => 'Expired', 'label' => 'Expired'],
            ],

            // ==========================================
            // PAYMENT STATUS
            // ==========================================

            'payment-status' => [
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'processing', 'value' => 'Processing', 'label' => 'Processing'],
                ['key' => 'paid', 'value' => 'Paid', 'label' => 'Paid'],
                ['key' => 'failed', 'value' => 'Failed', 'label' => 'Failed'],
                ['key' => 'cancelled', 'value' => 'Cancelled', 'label' => 'Cancelled'],
                ['key' => 'refunded', 'value' => 'Refunded', 'label' => 'Refunded'],
            ],

            // ==========================================
            // PAYMENT METHOD
            // ==========================================

            'payment-method' => [
                ['key' => 'stripe-card', 'value' => 'Stripe', 'label' => 'Stripe'],
                ['key' => 'bank-transfer', 'value' => 'Bank Transfer', 'label' => 'Bank Transfer'],
                ['key' => 'mobile-wallet', 'value' => 'Mobile Wallet', 'label' => 'Mobile Wallet'],
            ],

            // ==========================================
            // E-TICKET STATUS
            // ==========================================

            'ticket-status' => [
                ['key' => 'issued', 'value' => 'Issued', 'label' => 'Issued'],
                ['key' => 'used', 'value' => 'Used', 'label' => 'Used'],
                ['key' => 'cancelled', 'value' => 'Cancelled', 'label' => 'Cancelled'],
                ['key' => 'refunded', 'value' => 'Refunded', 'label' => 'Refunded'],
            ],

            'refund-status' => [
                ['key' => 'pending-review', 'value' => 'Pending Review', 'label' => 'Pending Review'],
                ['key' => 'pending', 'value' => 'Pending', 'label' => 'Pending'],
                ['key' => 'processing', 'value' => 'Processing', 'label' => 'Processing'],
                ['key' => 'completed', 'value' => 'Completed', 'label' => 'Completed'],
                ['key' => 'failed', 'value' => 'Failed', 'label' => 'Failed'],
                ['key' => 'cancelled', 'value' => 'Cancelled', 'label' => 'Cancelled'],
                ['key' => 'rejected', 'value' => 'Rejected', 'label' => 'Rejected'],
            ],

            'cancellation-status' => [
                ['key' => 'pending-review', 'value' => 'Pending Review', 'label' => 'Pending Review'],
                ['key' => 'approved', 'value' => 'Approved', 'label' => 'Approved'],
                ['key' => 'rejected', 'value' => 'Rejected', 'label' => 'Rejected'],
                ['key' => 'completed', 'value' => 'Completed', 'label' => 'Completed'],
            ],

            // ==========================================
            // SEAT CLASS
            // ==========================================

            'seat-class' => [
                ['key' => 'economy', 'value' => 'Economy', 'label' => 'Economy Class'],
                ['key' => 'business', 'value' => 'Business', 'label' => 'Business Class'],
                ['key' => 'first', 'value' => 'First', 'label' => 'First Class'],
            ],

            // ==========================================
            // SEAT TYPE
            // ==========================================

            'seat-type' => [
                ['key' => 'window', 'value' => 'Window', 'label' => 'Window Seat'],
                ['key' => 'middle', 'value' => 'Middle', 'label' => 'Middle Seat'],
                ['key' => 'aisle', 'value' => 'Aisle', 'label' => 'Aisle Seat'],
                ['key' => 'extra-legroom', 'value' => 'Extra Legroom', 'label' => 'Extra Legroom'],
                ['key' => 'exit-row', 'value' => 'Exit Row', 'label' => 'Exit Row'],
            ],

            // ==========================================
            // CURRENCY
            // ==========================================

            'currency' => [
                ['key' => 'USD', 'value' => 'USD', 'label' => 'US Dollar'],
                ['key' => 'MMK', 'value' => 'MMK', 'label' => 'Myanmar Kyat'],
                ['key' => 'THB', 'value' => 'THB', 'label' => 'Thai Baht'],
                ['key' => 'SGD', 'value' => 'SGD', 'label' => 'Singapore Dollar'],
                ['key' => 'EUR', 'value' => 'EUR', 'label' => 'Euro'],
            ],

            // ==========================================
            // PASSENGER GENDER
            // ==========================================

            'gender' => [
                ['key' => 'male', 'value' => 'Male', 'label' => 'Male'],
                ['key' => 'female', 'value' => 'Female', 'label' => 'Female'],
            ],

            'passenger-title' => [
                ['key' => 'mr', 'value' => 'Mr', 'label' => 'Mr'],
                ['key' => 'ms', 'value' => 'Ms', 'label' => 'Ms'],
                ['key' => 'mrs', 'value' => 'Mrs', 'label' => 'Mrs'],
                ['key' => 'miss', 'value' => 'Miss', 'label' => 'Miss'],
                ['key' => 'master', 'value' => 'Master', 'label' => 'Master'],
                ['key' => 'dr', 'value' => 'Dr', 'label' => 'Dr'],
            ],

            // ==========================================
            // ADD-ON TYPE
            // ==========================================

            'add-on-type' => [
                ['key' => 'meal', 'value' => 'Meal', 'label' => 'Meal Selection'],
                ['key' => 'extra-baggage', 'value' => 'Extra Baggage', 'label' => 'Extra Baggage'],
                ['key' => 'seat-selection', 'value' => 'Seat', 'label' => 'Seat Selection'],
                ['key' => 'priority-boarding', 'value' => 'Priority Boarding', 'label' => 'Priority Boarding'],
                ['key' => 'travel-insurance', 'value' => 'Travel Insurance', 'label' => 'Travel Insurance'],
            ],
        ];

        foreach ($items as $categoryKey => $categoryItems) {
            $category = MasterDataCategory::where('key', $categoryKey)->first();

            if (!$category) {
                throw new RuntimeException(
                    "Master Data Category '{$categoryKey}' does not exist. Run MasterDataCategorySeeder first."
                );
            }

            foreach ($categoryItems as $index => $item) {
                MasterDataItem::firstOrCreate(
                    [
                        'master_data_category_id' => $category->id,
                        'key' => $item['key'],
                    ],
                    [
                        'value' => $item['value'],
                        'label' => $item['label'],
                        'description' => null,
                        'sort_order' => $index + 1,
                        'is_active' => true,
                    ]
                );
            }
        }

        $seatClassCategory = MasterDataCategory::query()->where('key', 'seat-class')->firstOrFail();
        MasterDataItem::query()
            ->where('master_data_category_id', $seatClassCategory->getKey())
            ->where('key', 'premium-economy')
            ->update(['is_active' => false]);
    }
}
