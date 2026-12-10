<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->string('contact_email', 150)->nullable();
            $table->string('contact_phone_country_code', 10)->nullable();
            $table->string('contact_phone', 30)->nullable();
            $table->string('contact_updates', 20)->nullable();
            $table->boolean('marketing_opt_in')->default(false);
            $table->boolean('has_no_mobile')->default(false);
        });

        Schema::table('booking_passengers', function (Blueprint $table): void {
            $table->string('title', 30)->nullable();
            $table->boolean('has_no_given_name')->default(false);
            $table->string('passenger_type', 10)->nullable();
            $table->string('passport_issue_place', 100)->nullable();
            $table->date('passport_expiry')->nullable();
        });

        Schema::create('booking_leg_fares', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_leg_id')->constrained('booking_legs')->restrictOnDelete();
            $table->foreignId('booking_passenger_id')->constrained('booking_passengers')->restrictOnDelete();
            $table->foreignId('fare_id')->constrained('fares')->restrictOnDelete();
            $table->foreignId('currency_id')->constrained('master_data_items')->restrictOnDelete();
            $table->decimal('base_fare', 12, 2);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_fee', 12, 2)->default(0);
            $table->decimal('total_fare', 12, 2);
            $table->timestamps();

            $table->unique(
                ['booking_leg_id', 'booking_passenger_id'],
                'booking_leg_fares_leg_passenger_unique'
            );
            $table->index('currency_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_leg_fares');

        Schema::table('booking_passengers', function (Blueprint $table): void {
            $table->dropColumn([
                'title',
                'has_no_given_name',
                'passenger_type',
                'passport_issue_place',
                'passport_expiry',
            ]);
        });

        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn([
                'contact_email',
                'contact_phone_country_code',
                'contact_phone',
                'contact_updates',
                'marketing_opt_in',
                'has_no_mobile',
            ]);
        });
    }
};
