<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\AddOnManagementController;
use App\Http\Controllers\Web\FareManagementController;
use App\Http\Controllers\Web\SeatManagementController;
use App\Http\Controllers\Web\FlightManagementController;
use App\Http\Controllers\Web\BookingManagementController;
use App\Http\Controllers\Web\ETicketManagementController;
use App\Http\Controllers\Web\AirlineManagementController;
use App\Http\Controllers\Web\AircraftManagementController;
use App\Http\Controllers\Web\AirportManagementController;
use App\Http\Controllers\Web\PassengerManagementController;
use App\Http\Controllers\Web\FlightSearchController;
use App\Http\Controllers\Web\AddOnsController;
use App\Http\Controllers\Web\BookingReviewController;
use App\Http\Controllers\Web\PassengerDetailsController;
use App\Http\Controllers\Web\SeatSelectionController;
use App\Http\Controllers\Web\MessageController;
use App\Http\Controllers\Web\MasterDataCategoryController;
use App\Http\Controllers\Web\MasterDataItemController;
use App\Http\Controllers\Web\AirlineController;
use App\Http\Controllers\Web\PaymentController;
use App\Http\Controllers\Web\PaymentManagementController;
use App\Http\Controllers\Web\PermissionController;
use App\Http\Controllers\Web\RoleController;
use App\Http\Controllers\Web\UserController;
use App\Support\AdminDashboardAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Web\AddressController;
use App\Http\Controllers\Web\AddressLocationController;

Route::get('/', FlightSearchController::class)->name('home');
Route::get('/flights/passenger-details', PassengerDetailsController::class)
    ->name('flights.passenger-details');
Route::get('/flights/seats', SeatSelectionController::class)
    ->name('flights.seats');
Route::get('/flights/add-ons', AddOnsController::class)
    ->name('flights.add-ons');
Route::post('/flights/add-ons', [AddOnsController::class, 'store'])
    ->name('flights.add-ons.store');
Route::get('/flights/booking-review', BookingReviewController::class)
    ->name('flights.booking-review');

Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'can:access-admin-dashboard'])
    ->name('dashboard');

Route::post('/active-role', function (Request $request) {
    $validated = $request->validate([
        'role_id' => ['required', 'integer'],
    ]);
    $role = AdminDashboardAccess::assignedRoles($request->user())
        ->firstWhere('id', (int) $validated['role_id']);

    abort_unless($role, 403);

    $request->session()->put('active_role_id', $role->getKey());

    return redirect()->route('role.dashboard', [
        'roleSlug' => AdminDashboardAccess::slugFor($role),
    ]);
})->middleware('auth')->name('active-role.update');

Route::middleware(['auth', 'resolve.role.dashboard', 'share.active.role'])
    ->prefix('{roleSlug}')
    ->where(['roleSlug' => '[A-Za-z0-9][A-Za-z0-9-]*'])
    ->name('role.')
    ->group(function () {
        Route::get('/dashboard', DashboardController::class)
            ->middleware('verified')
            ->name('dashboard');

        Route::prefix('seat-management')
            ->name('seats.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(SeatManagementController::class)
            ->group(function () {
                Route::get('/', 'dashboard')->name('dashboard');
                Route::get('/layouts', 'index')->name('index');
                Route::get('/layouts/create', 'create')->name('create');
                Route::post('/layouts', 'store')->name('store');
                Route::get('/layouts/{layout}/map', 'map')->name('map');
                Route::put('/layouts/{layout}/map', 'saveMap')->name('map.save');
                Route::get('/layouts/{layout}/edit', 'edit')->name('edit');
                Route::put('/layouts/{layout}', 'update')->name('update');
                Route::get('/layouts/{layout}/delete', 'confirmDelete')->name('delete.confirm');
                Route::delete('/layouts/{layout}', 'destroy')->name('destroy');
                Route::get('/layouts/{layout}', 'show')->name('show');
                Route::get('/rules', 'rules')->name('rules');
                Route::get('/rules/create', 'createRule')->name('rules.create');
                Route::post('/rules', 'storeRule')->name('rules.store');
                Route::get('/rules/{rule}/edit', 'editRule')->name('rules.edit');
                Route::put('/rules/{rule}', 'updateRule')->name('rules.update');
                Route::delete('/rules/{rule}', 'destroyRule')->name('rules.destroy');
                Route::get('/history', 'history')->name('history');
                Route::get('/status', 'status')->name('status');
                Route::put('/status', 'updateStatus')->name('status.update');
            });

        Route::prefix('add-ons')
            ->name('addons.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(AddOnManagementController::class)
            ->group(function () {
                Route::get('/', 'dashboard')->name('dashboard');
                Route::get('/list', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/pricing', 'pricing')->name('pricing');
                Route::post('/pricing', 'storePriceRule')->name('pricing.store');
                Route::delete('/pricing/{rule}', 'destroyPriceRule')->name('pricing.destroy');
                Route::get('/rules', 'rules')->name('rules');
                Route::get('/{addon}/rules', 'editRules')->name('rules.edit');
                Route::put('/{addon}/rules', 'updateRules')->name('rules.update');
                Route::get('/history', 'history')->name('history');
                Route::get('/status', 'status')->name('status');
                Route::put('/status', 'updateStatus')->name('status.update');
                Route::get('/{addon}/edit', 'edit')->name('edit');
                Route::put('/{addon}', 'update')->name('update');
                Route::get('/{addon}/delete', 'confirmDelete')->name('delete.confirm');
                Route::delete('/{addon}', 'destroy')->name('destroy');
                Route::get('/{addon}', 'show')->name('show');
            });

        Route::prefix('fare-management')
            ->name('fares.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(FareManagementController::class)
            ->group(function () {
                Route::get('/', 'dashboard')->name('dashboard');
                Route::get('/list', 'index')->name('index');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/rules', 'rules')->name('rules');
                Route::put('/rules', 'updateRules')->name('rules.update');
                Route::get('/discounts', 'discounts')->name('discounts');
                Route::post('/discounts', 'storeDiscount')->name('discounts.store');
                Route::delete('/discounts/{discount}', 'destroyDiscount')->name('discounts.destroy');
                Route::get('/seasonal-pricing', 'seasonalPricing')->name('seasons');
                Route::post('/seasonal-pricing', 'storeSeason')->name('seasons.store');
                Route::delete('/seasonal-pricing/{season}', 'destroySeason')->name('seasons.destroy');
                Route::get('/tax-fees', 'taxes')->name('taxes');
                Route::post('/tax-fees', 'storeTax')->name('taxes.store');
                Route::delete('/tax-fees/{tax}', 'destroyTax')->name('taxes.destroy');
                Route::get('/status', 'status')->name('status');
                Route::put('/status', 'updateStatus')->name('status.update');
                Route::get('/{fare}/edit', 'edit')->name('edit');
                Route::put('/{fare}', 'update')->name('update');
                Route::get('/{fare}/delete', 'confirmDelete')->name('delete.confirm');
                Route::delete('/{fare}', 'destroy')->name('destroy');
                Route::get('/{fare}', 'show')->name('show');
            });

        Route::prefix('flights')
            ->name('flights.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(FlightManagementController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{flight}/edit', 'edit')->name('edit');
                Route::put('/{flight}', 'update')->name('update');
                Route::get('/{flight}/status', 'status')->name('status');
                Route::put('/{flight}/status', 'updateStatus')->name('status.update');
                Route::get('/{flight}/bookings', 'bookings')->name('bookings');
                Route::get('/{flight}', 'show')->name('show');
            });

        Route::prefix('bookings')
            ->name('bookings.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(BookingManagementController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/history', 'history')->name('history');
                Route::get('/{booking}/status', 'status')->name('status');
                Route::put('/{booking}/status', 'updateStatus')->name('status.update');
                Route::get('/{booking}/print', 'print')->name('print');
                Route::get('/{booking}/download', 'download')->name('download');
                Route::get('/{booking}', 'show')->name('show');
            });

        Route::prefix('e-tickets')
            ->name('etickets.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(ETicketManagementController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/details', 'lookup')->name('lookup');
                Route::post('/details', 'lookupByReference')->name('lookup.submit');
                Route::get('/status', 'status')->name('status');
                Route::put('/status', 'updateStatus')->name('status.update');
                Route::get('/{ticket}/download', 'download')->name('download');
                Route::get('/{ticket}/print', 'print')->name('print');
                Route::get('/{ticket}', 'show')->name('show');
            });

        Route::prefix('payments')
            ->name('payments.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(PaymentManagementController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/history', 'history')->name('history');
                Route::get('/verify', 'verify')->name('verify');
                Route::post('/verify', 'updateVerification')->name('verify.update');
                Route::get('/status', 'status')->name('status');
                Route::put('/status', 'updateStatus')->name('status.update');
                Route::get('/export', 'export')->name('export');
                Route::get('/{payment}', 'show')->name('show');
            });

        Route::prefix('passengers')
            ->name('passengers.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(PassengerManagementController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/{passenger}/history', 'history')->name('history');
                Route::get('/{passenger}/edit', 'edit')->name('edit');
                Route::get('/{passenger}/status', 'status')->name('status');
                Route::put('/{passenger}/status', 'updateStatus')->name('status.update');
                Route::put('/{passenger}', 'update')->name('update');
                Route::get('/{passenger}', 'show')->name('show');
            });

        Route::prefix('airlines')
            ->name('airlines.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(AirlineManagementController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/status', 'status')->name('status');
                Route::get('/{airline}/edit', 'edit')->name('edit');
                Route::put('/{airline}', 'update')->name('update');
                Route::put('/{airline}/status', 'updateStatus')->name('status.update');
                Route::get('/{airline}/delete', 'confirmDelete')->name('delete.confirm');
                Route::delete('/{airline}', 'destroy')->name('destroy');
                Route::get('/{airline}', 'show')->name('show');
            });

        Route::prefix('aircraft')
            ->name('aircraft.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(AircraftManagementController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/status', 'status')->name('status');
                Route::get('/{aircraft}/edit', 'edit')->name('edit');
                Route::put('/{aircraft}', 'update')->name('update');
                Route::put('/{aircraft}/status', 'updateStatus')->name('status.update');
                Route::get('/{aircraft}/delete', 'confirmDelete')->name('delete.confirm');
                Route::delete('/{aircraft}', 'destroy')->name('destroy');
                Route::get('/{aircraft}', 'show')->name('show');
            });

        Route::prefix('airports')
            ->name('airports.')
            ->middleware(['verified', 'can:manage flights'])
            ->controller(AirportManagementController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/search', 'search')->name('search');
                Route::get('/create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('/status', 'status')->name('status');
                Route::get('/{airport}/edit', 'edit')->name('edit');
                Route::put('/{airport}', 'update')->name('update');
                Route::put('/{airport}/status', 'updateStatus')->name('status.update');
                Route::get('/{airport}/delete', 'confirmDelete')->name('delete.confirm');
                Route::delete('/{airport}', 'destroy')->name('destroy');
                Route::get('/{airport}', 'show')->name('show');
            });

        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile');
        Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
        Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
        Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

        Route::prefix('two-factor')
            ->name('twofactor.')
            ->group(function () {
                Route::get('/setup', [TwoFactorController::class, 'setup'])->name('setup');
                Route::post('/enable', [TwoFactorController::class, 'enable'])->name('enable');
                Route::post('/disable', [TwoFactorController::class, 'disable'])->name('disable');
            });

        Route::prefix('users')
            ->name('users.')
            ->middleware('can:manage users')
            ->group(function () {
                Route::get('/', [UserController::class, 'index'])->name('index');
                Route::get('/create', [UserController::class, 'create'])->name('create');
                Route::post('/', [UserController::class, 'store'])->name('store');
                Route::get('/{user}', [UserController::class, 'show'])->name('show');
                Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
                Route::put('/{user}', [UserController::class, 'update'])->name('update');
                Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('roles')
            ->name('roles.')
            ->middleware('can:manage roles')
            ->group(function () {
                Route::get('/', [RoleController::class, 'index'])->name('index');
                Route::get('/create', [RoleController::class, 'create'])->name('create');
                Route::post('/', [RoleController::class, 'store'])->name('store');
                Route::get('/{role}/edit', [RoleController::class, 'edit'])->name('edit');
                Route::put('/{role}', [RoleController::class, 'update'])->name('update');
                Route::delete('/{role}', [RoleController::class, 'destroy'])->name('destroy');
            });

        Route::prefix('permissions')
            ->name('permissions.')
            ->middleware('can:manage permissions')
            ->group(function () {
                Route::get('/', [PermissionController::class, 'index'])->name('index');
                Route::get('/create', [PermissionController::class, 'create'])->name('create');
                Route::post('/', [PermissionController::class, 'store'])->name('store');
                Route::get('/{permission}/edit', [PermissionController::class, 'edit'])->name('edit');
                Route::put('/{permission}', [PermissionController::class, 'update'])->name('update');
                Route::delete('/{permission}', [PermissionController::class, 'destroy'])->name('destroy');
            });
    });


// Dynamic Master Data CRUD.
// Permission is assigned to roles through the existing RBAC system.
// Keep these routes outside the {roleSlug} group because the generic
// parent controller reads the first route parameter as the resource ID.
Route::middleware(['auth', 'share.active.role', 'can:manage master data'])->group(function () {
    Route::prefix('master-data-categories')
        ->name('master-data-categories.')
        ->group(function () {
            Route::get('/create', [MasterDataCategoryController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataCategoryController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataCategoryController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataCategoryController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataCategoryController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataCategoryController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataCategoryController::class, 'destroy'])->name('destroy');
        });

    Route::prefix('master-data-items')
        ->name('master-data-items.')
        ->group(function () {
            Route::get('/create', [MasterDataItemController::class, 'createPage'])->name('create');
            Route::get('/', [MasterDataItemController::class, 'index'])->name('index');
            Route::get('/{id}', [MasterDataItemController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [MasterDataItemController::class, 'editPage'])->name('edit');
            Route::post('/', [MasterDataItemController::class, 'store'])->name('store');
            Route::put('/{id}', [MasterDataItemController::class, 'update'])->name('update');
            Route::delete('/{id}', [MasterDataItemController::class, 'destroy'])->name('destroy');
        });
});

Route::middleware(['auth', 'share.active.role', 'can:manage flights'])->group(function () {
    Route::prefix('airlines')
        ->name('airlines.')
        ->group(function () {
            Route::get('/create', [AirlineController::class, 'createPage'])->name('create');
            Route::get('/', [AirlineController::class, 'index'])->name('index');
            Route::get('/{id}', [AirlineController::class, 'show'])->name('show');
            Route::get('/{id}/edit', [AirlineController::class, 'editPage'])->name('edit');
            Route::post('/', [AirlineController::class, 'store'])->name('store');
            Route::put('/{id}', [AirlineController::class, 'update'])->name('update');
            Route::delete('/{id}', [AirlineController::class, 'destroy'])->name('destroy');
        });
});

Route::get('/profile/image/{user}', [ProfileController::class, 'image'])
    ->middleware('auth')
    ->name('profile.image');

Route::middleware(['auth', 'share.active.role'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/image', [ProfileController::class, 'updateImage'])->name('profile.image.update');
    Route::delete('/profile/image', [ProfileController::class, 'deleteImage'])->name('profile.image.delete');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

foreach ([
    'users' => 'manage users',
    'roles' => 'manage roles',
    'permissions' => 'manage permissions',
] as $resource => $permission) {
    Route::any("/{$resource}/{path?}", function (Request $request, ?string $path = null) use ($resource) {
        $role = AdminDashboardAccess::activeRole($request->user());
        abort_unless($role, 403);

        $suffix = $path === null || $path === ''
            ? ''
            : '/'.implode('/', array_map('rawurlencode', explode('/', trim($path, '/'))));
        $target = '/'.AdminDashboardAccess::slugFor($role)."/{$resource}{$suffix}";
        $query = $request->getQueryString();

        return redirect()->to($query ? "{$target}?{$query}" : $target, 307);
    })
        ->where('path', '.*')
        ->middleware(['auth', 'share.active.role', "can:{$permission}"])
        ->name("legacy.{$resource}");
}

Route::prefix('messages')
    ->name('messages.')
    ->middleware(['auth', 'can:manage messages'])
    ->group(function () {
        Route::get('/', [MessageController::class, 'index'])->name('index');
        Route::get('/create', [MessageController::class, 'create'])->name('create');
        Route::post('/', [MessageController::class, 'store'])->name('store');
        Route::get('/{message}/edit', [MessageController::class, 'edit'])->name('edit');
        Route::put('/{message}', [MessageController::class, 'update'])->name('update');
        Route::delete('/{message}/{key}', [MessageController::class, 'destroy'])->name('destroy');
    });

Route::get('/payment/select', [PaymentController::class, 'showPaymentForm'])->name('payment.select');
Route::post('/payment/demo-confirmation', [PaymentController::class, 'confirmDemoBooking'])->name('payment.demo-confirmation');
Route::get('/payment/confirmation', [PaymentController::class, 'showDemoConfirmation'])->name('payment.confirmation');
Route::get('/payment/confirmation/e-ticket', [PaymentController::class, 'downloadDemoETicket'])->name('payment.demo-ticket');

Route::middleware('auth')->group(function () {
    Route::post('/payment/process', [PaymentController::class, 'processPayment'])->name('payment.process');
    Route::get('/payment/success', [PaymentController::class, 'paymentSuccess'])->name('payment.success');
    Route::get('/payment/cancel', [PaymentController::class, 'paymentCancel'])->name('payment.cancel');
});

Route::middleware('auth')->group(function () {
    Route::resource('addresses', AddressController::class)
        ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);

    Route::prefix('address-locations')->name('address-locations.')->group(function () {
        Route::get('/countries/{country}/states', [AddressLocationController::class, 'states'])
            ->name('states');

        Route::get('/states/{state}/districts', [AddressLocationController::class, 'districts'])
            ->name('districts');

        Route::get('/districts/{district}/townships', [AddressLocationController::class, 'townships'])
            ->name('townships');

        Route::get('/townships/{township}/wards', [AddressLocationController::class, 'wards'])
            ->name('wards');
    });
});

require __DIR__.'/auth.php';
