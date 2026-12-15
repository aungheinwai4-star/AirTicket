<?php

namespace Database\Seeders;

use App\Models\MasterDataCategory;
use Illuminate\Database\Seeder;

class MasterDataCategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'key' => 'status',
                'name' => 'General Status',
                'description' => 'General active and inactive statuses for airlines, airports, aircraft and add-ons.',
                'sort_order' => 1,
            ],
            [
                'key' => 'account-status',
                'name' => 'Account Status',
                'description' => 'Customer and administrator account statuses.',
                'sort_order' => 2,
            ],
            [
                'key' => 'flight-status',
                'name' => 'Flight Status',
                'description' => 'Flight schedule and operational statuses.',
                'sort_order' => 3,
            ],
            [
                'key' => 'flight-seat-status',
                'name' => 'Flight Seat Status',
                'description' => 'Availability and reservation statuses of flight seats.',
                'sort_order' => 4,
            ],
            [
                'key' => 'booking-status',
                'name' => 'Booking Status',
                'description' => 'Customer flight booking statuses.',
                'sort_order' => 5,
            ],
            [
                'key' => 'payment-status',
                'name' => 'Payment Status',
                'description' => 'Payment transaction statuses, including Stripe payment results.',
                'sort_order' => 6,
            ],
            [
                'key' => 'payment-method',
                'name' => 'Payment Method',
                'description' => 'Payment methods supported by the booking system.',
                'sort_order' => 7,
            ],
            [
                'key' => 'ticket-status',
                'name' => 'E-Ticket Status',
                'description' => 'Electronic ticket issuance and cancellation statuses.',
                'sort_order' => 8,
            ],
            [
                'key' => 'refund-status',
                'name' => 'Refund Status',
                'description' => 'Customer refund request and processing statuses.',
                'sort_order' => 15,
            ],
            [
                'key' => 'cancellation-status',
                'name' => 'Cancellation Status',
                'description' => 'Customer and administrator cancellation request statuses.',
                'sort_order' => 16,
            ],
            [
                'key' => 'seat-class',
                'name' => 'Seat Class',
                'description' => 'Available aircraft and flight seat classes.',
                'sort_order' => 9,
            ],
            [
                'key' => 'seat-type',
                'name' => 'Seat Type',
                'description' => 'Physical seat types and seating positions.',
                'sort_order' => 10,
            ],
            [
                'key' => 'currency',
                'name' => 'Currency',
                'description' => 'Currencies supported for fares, bookings and payments.',
                'sort_order' => 11,
            ],
            [
                'key' => 'gender',
                'name' => 'Gender',
                'description' => 'Passenger gender options.',
                'sort_order' => 12,
            ],
            [
                'key' => 'passenger-title',
                'name' => 'Passenger Title',
                'description' => 'Titles that may appear on passenger travel documents.',
                'sort_order' => 13,
            ],
            [
                'key' => 'add-on-type',
                'name' => 'Add-on Type',
                'description' => 'Optional airline services such as meals and extra baggage.',
                'sort_order' => 14,
            ],
        ];

        foreach ($categories as $category) {
            MasterDataCategory::firstOrCreate(
                ['key' => $category['key']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'sort_order' => $category['sort_order'],
                    'is_active' => true,
                ]
            );
        }
    }
}
