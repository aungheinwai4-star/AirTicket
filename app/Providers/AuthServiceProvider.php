<?php

namespace App\Providers;

use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Booking;
use App\Models\BookingPassenger;
use App\Models\BookingSeat;
use App\Models\AddOn;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\ClientProfile;
use App\Models\CommonTable;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\FlightSeat;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Organization;
use App\Models\Payment;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SeatHold;
use App\Models\Ticket;
use App\Models\User;
use App\Policies\AircraftPolicy;
use App\Policies\AircraftSeatPolicy;
use App\Policies\BookingPolicy;
use App\Policies\BookingPassengerPolicy;
use App\Policies\BookingSeatPolicy;
use App\Policies\AddOnPolicy;
use App\Policies\AirlinePolicy;
use App\Policies\AirportPolicy;
use App\Policies\ClientProfilePolicy;
use App\Policies\CommonTablePolicy;
use App\Policies\FarePolicy;
use App\Policies\FlightPolicy;
use App\Policies\FlightSeatPolicy;
use App\Policies\MasterDataCategoryPolicy;
use App\Policies\MasterDataItemPolicy;
use App\Policies\OrganizationPolicy;
use App\Policies\PaymentPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\RolePolicy;
use App\Policies\SeatHoldPolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use App\Support\AdminDashboardAccess;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        SeatHold::class => SeatHoldPolicy::class,
        Booking::class => BookingPolicy::class,
        BookingPassenger::class => BookingPassengerPolicy::class,
        BookingSeat::class => BookingSeatPolicy::class,
        Permission::class => PermissionPolicy::class,
        Organization::class => OrganizationPolicy::class,
        Payment::class => PaymentPolicy::class,
        Ticket::class => TicketPolicy::class,
        ClientProfile::class => ClientProfilePolicy::class,
        Airline::class => AirlinePolicy::class,
        Airport::class => AirportPolicy::class,
        Aircraft::class => AircraftPolicy::class,
        AircraftSeat::class => AircraftSeatPolicy::class,
        AddOn::class => AddOnPolicy::class,
        Flight::class => FlightPolicy::class,
        FlightSeat::class => FlightSeatPolicy::class,
        Fare::class => FarePolicy::class,
        CommonTable::class => CommonTablePolicy::class,
        MasterDataCategory::class => MasterDataCategoryPolicy::class,
        MasterDataItem::class => MasterDataItemPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        /*
         * Scope permission checks inside role-prefixed dashboards to the
         * selected role plus direct user permissions. This prevents a
         * permission inherited from another assigned role from leaking
         * into the active role's dashboard.
         */
        Gate::before(function (User $user, string $ability): ?bool {
            if (! request()->routeIs('role.*')) {
                return null;
            }

            $activeRole = request()->attributes->get('activeRole');

            if (! $activeRole instanceof Role) {
                return null;
            }

            $isWebPermission = Permission::query()
                ->where('guard_name', 'web')
                ->where('name', $ability)
                ->exists();

            if (! $isWebPermission) {
                return null;
            }

            return $activeRole->hasPermissionTo($ability, 'web')
                || $user->hasDirectPermission($ability);
        });

        Gate::define('access-admin-dashboard', [AdminDashboardAccess::class, 'allows']);
    }
}
