<?php

namespace App\Providers;

use App\Contracts\AircraftInterface;
use App\Contracts\AddOnInterface;
use App\Contracts\AircraftSeatInterface;
use App\Contracts\AirlineInterface;
use App\Contracts\AirportInterface;
use App\Contracts\BookingInterface;
use App\Contracts\BookingCancellationInterface;
use App\Contracts\CancellationPolicyInterface;
use App\Contracts\BookingLegInterface;
use App\Contracts\BookingLegFareInterface;
use App\Contracts\BookingPassengerInterface;
use App\Contracts\BookingSeatInterface;
use App\Contracts\ClientProfileInterface;
use App\Contracts\CommonTableInterface;
use App\Contracts\CountryInterface;
use App\Contracts\FareInterface;
use App\Contracts\FlightInterface;
use App\Contracts\FlightSeatInterface;
use App\Contracts\MasterDataCategoryInterface;
use App\Contracts\MasterDataItemInterface;
use App\Contracts\MediaInterface;
use App\Contracts\messageInterface;
use App\Contracts\OrganizationInterface;
use App\Contracts\PaymentInterface;
use App\Contracts\RefundInterface;
use App\Contracts\StripeRefundGatewayInterface;
use App\Contracts\permissionInterface;
use App\Contracts\roleInterface;
use App\Contracts\SeatHoldInterface;
use App\Contracts\TicketInterface;
use App\Contracts\UserInterface;
use App\Repositories\AircraftRepository;
use App\Repositories\AddOnRepository;
use App\Repositories\AircraftSeatRepository;
use App\Repositories\AirlineRepository;
use App\Repositories\AirportRepository;
use App\Repositories\BookingLegRepository;
use App\Repositories\BookingLegFareRepository;
use App\Repositories\BookingPassengerRepository;
use App\Repositories\BookingRepository;
use App\Repositories\BookingCancellationRepository;
use App\Repositories\CancellationPolicyRepository;
use App\Repositories\BookingSeatRepository;
use App\Repositories\ClientProfileRepository;
use App\Repositories\CommonTableRepository;
use App\Repositories\CountryRepository;
use App\Repositories\FareRepository;
use App\Repositories\FlightRepository;
use App\Repositories\FlightSeatRepository;
use App\Repositories\MasterDataCategoryRepository;
use App\Repositories\MasterDataItemRepository;
use App\Repositories\MediaRepository;
use App\Repositories\messageRepository;
use App\Repositories\OrganizationRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\RefundRepository;
use App\Services\StripeRefundGateway;
use App\Repositories\permissionRepository;
use App\Repositories\roleRepository;
use App\Repositories\SeatHoldRepository;
use App\Repositories\TicketRepository;
use App\Repositories\UserRepository;
use App\Services\configFiles;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(roleInterface::class, roleRepository::class);
        $this->app->bind(permissionInterface::class, permissionRepository::class);
        $this->app->bind(UserInterface::class, UserRepository::class);
        $this->app->bind(messageInterface::class, messageRepository::class);
        $this->app->bind(OrganizationInterface::class, OrganizationRepository::class);
        $this->app->bind(ClientProfileInterface::class, ClientProfileRepository::class);
        $this->app->bind(AirlineInterface::class, AirlineRepository::class);
        $this->app->bind(AirportInterface::class, AirportRepository::class);
        $this->app->bind(AircraftInterface::class, AircraftRepository::class);
        $this->app->bind(AddOnInterface::class, AddOnRepository::class);
        $this->app->bind(AircraftSeatInterface::class, AircraftSeatRepository::class);
        $this->app->bind(BookingInterface::class, BookingRepository::class);
        $this->app->bind(BookingCancellationInterface::class, BookingCancellationRepository::class);
        $this->app->bind(CancellationPolicyInterface::class, CancellationPolicyRepository::class);
        $this->app->bind(BookingLegInterface::class, BookingLegRepository::class);
        $this->app->bind(BookingLegFareInterface::class, BookingLegFareRepository::class);
        $this->app->bind(BookingPassengerInterface::class, BookingPassengerRepository::class);
        $this->app->bind(BookingSeatInterface::class, BookingSeatRepository::class);
        $this->app->bind(FlightInterface::class, FlightRepository::class);
        $this->app->bind(FlightSeatInterface::class, FlightSeatRepository::class);
        $this->app->bind(SeatHoldInterface::class, SeatHoldRepository::class);
        $this->app->bind(PaymentInterface::class, PaymentRepository::class);
        $this->app->bind(RefundInterface::class, RefundRepository::class);
        $this->app->bind(StripeRefundGatewayInterface::class, StripeRefundGateway::class);
        $this->app->bind(TicketInterface::class, TicketRepository::class);
        $this->app->bind(FareInterface::class, FareRepository::class);
        $this->app->bind(CommonTableInterface::class, CommonTableRepository::class);
        $this->app->bind(CountryInterface::class, CountryRepository::class);
        $this->app->bind(MasterDataCategoryInterface::class, MasterDataCategoryRepository::class);
        $this->app->bind(MasterDataItemInterface::class, MasterDataItemRepository::class);
        $this->app->bind(MediaInterface::class, MediaRepository::class);
        $this->app->bind(configFiles::class);
    }

    public function boot(): void
    {
        require_once app_path('Support/helpers.php');
    }
}
