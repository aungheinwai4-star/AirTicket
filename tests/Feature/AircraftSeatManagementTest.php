<?php

namespace Tests\Feature;

use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airline;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AircraftSeatManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_aircraft_seats_can_be_created_updated_listed_and_deleted(): void
    {
        $user = $this->createSeatManager();
        $references = $this->createSeatReferences();
        $this->actingAs($user);
        $role = ['roleSlug' => 'seat-manager'];

        $this->get(route('role.seats.aircraft-seats.create', $role))
            ->assertOk()
            ->assertSee('Add aircraft seat')
            ->assertSee('name="seat_number"', false);

        $this->post(route('role.seats.aircraft-seats.store', $role), [
            'aircraft_id' => $references['aircraft']->id,
            'seat_class_id' => $references['seatClass']->id,
            'seat_type_id' => $references['seatType']->id,
            'seat_number' => '12a',
            'is_active' => '1',
        ])
            ->assertRedirect(route('role.seats.aircraft-seats.index', $role))
            ->assertSessionHasNoErrors();

        $seat = AircraftSeat::query()->where('aircraft_id', $references['aircraft']->id)->firstOrFail();
        $this->assertSame('12A', $seat->seat_number);
        $this->assertSame(12, $seat->row_number);
        $this->assertSame('A', $seat->seat_column);

        $this->post(route('role.seats.aircraft-seats.store', $role), [
            'aircraft_id' => $references['aircraft']->id,
            'seat_class_id' => $references['seatClass']->id,
            'seat_number' => '12a',
            'is_active' => '1',
        ])
            ->assertSessionHasErrors('seat_number');

        $this->get(route('role.seats.aircraft-seats.show', $role + ['aircraftSeat' => $seat->id]))
            ->assertOk()
            ->assertSee('Aircraft seat details')
            ->assertSee('Flight assignments');

        $this->put(route('role.seats.aircraft-seats.update', $role + ['aircraftSeat' => $seat->id]), [
            'aircraft_id' => $references['aircraft']->id,
            'seat_class_id' => $references['seatClass']->id,
            'seat_type_id' => $references['seatType']->id,
            'seat_number' => '13c',
            'is_active' => '0',
        ])
            ->assertRedirect(route('role.seats.aircraft-seats.index', $role))
            ->assertSessionHasNoErrors();

        $seat->refresh();
        $this->assertSame('13C', $seat->seat_number);
        $this->assertSame(13, $seat->row_number);
        $this->assertSame('C', $seat->seat_column);
        $this->assertFalse($seat->is_active);

        $this->get(route('role.seats.aircraft-seats.index', $role))
            ->assertOk()
            ->assertSee('Aircraft Seat Inventory')
            ->assertSee('13C');

        $this->delete(route('role.seats.aircraft-seats.destroy', $role + ['aircraftSeat' => $seat->id]))
            ->assertRedirect(route('role.seats.aircraft-seats.index', $role))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('aircraft_seats', ['id' => $seat->id]);
    }

    public function test_aircraft_seat_routes_require_the_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'seat-reader', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.seats.aircraft-seats.index', ['roleSlug' => 'seat-reader']))
            ->assertForbidden();
    }

    public function test_aircraft_can_have_the_same_seat_number_in_different_cabins(): void
    {
        $user = $this->createSeatManager();
        $references = $this->createSeatReferences();
        $businessClass = $this->createMasterDataItem('seat-class', 'business', 'Business');
        $role = ['roleSlug' => 'seat-manager'];

        $this->actingAs($user)
            ->post(route('role.seats.aircraft-seats.store', $role), [
                'aircraft_id' => $references['aircraft']->getKey(),
                'seat_class_id' => $references['seatClass']->getKey(),
                'seat_number' => '1A',
                'is_active' => '1',
            ])
            ->assertRedirect(route('role.seats.aircraft-seats.index', $role))
            ->assertSessionHasNoErrors();

        $this->post(route('role.seats.aircraft-seats.store', $role), [
            'aircraft_id' => $references['aircraft']->getKey(),
            'seat_class_id' => $businessClass->getKey(),
            'seat_number' => '1A',
            'is_active' => '1',
        ])
            ->assertRedirect(route('role.seats.aircraft-seats.index', $role))
            ->assertSessionHasNoErrors();

        $this->assertSame(
            2,
            AircraftSeat::query()
                ->where('aircraft_id', $references['aircraft']->getKey())
                ->where('seat_number', '1A')
                ->count()
        );
    }

    private function createSeatManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'seat-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createSeatReferences(): array
    {
        $statusCategory = MasterDataCategory::create([
            'key' => 'status',
            'name' => 'Status',
            'is_active' => true,
        ]);
        $status = MasterDataItem::create([
            'master_data_category_id' => $statusCategory->id,
            'key' => 'active',
            'value' => 'Active',
            'label' => 'Active',
            'is_active' => true,
        ]);
        $seatClass = $this->createMasterDataItem('seat-class', 'economy', 'Economy');
        $seatType = $this->createMasterDataItem('seat-type', 'window', 'Window');
        $airline = Airline::create([
            'status_id' => $status->id,
            'name' => 'Example Airways',
            'airline_code' => 'EXA',
        ]);
        $aircraft = Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $status->id,
            'aircraft_code' => 'EX-001',
            'model' => 'Example Jet',
        ]);

        return compact('aircraft', 'seatClass', 'seatType');
    }

    private function createMasterDataItem(string $categoryKey, string $key, string $value): MasterDataItem
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => $categoryKey],
            ['name' => $value, 'is_active' => true]
        );

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => $value,
            'label' => $value,
            'is_active' => true,
        ]);
    }
}
