<?php

namespace Tests\Feature;

use App\Models\Aircraft;
use App\Models\AircraftSeat;
use App\Models\Airline;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Media;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AircraftManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_aircraft_pages_use_role_scoped_routes_and_database_records(): void
    {
        $user = $this->createAircraftManager();
        [$airline, $status, $seatClass] = $this->createAircraftReferences();
        $aircraft = $this->createAircraft($airline, $status);
        $this->createSeat($aircraft, $seatClass, '1A', true);
        $this->createSeat($aircraft, $seatClass, '1B', false);

        $this->actingAs($user)
            ->get('/aircraft/create')
            ->assertNotFound();

        $this->get(route('role.aircraft.index', ['roleSlug' => 'aircraft-manager']))
            ->assertOk()
            ->assertSee('Aircraft catalog')
            ->assertSee('Boeing 737-800')
            ->assertSee('XY-1234')
            ->assertViewHas('seatCapacityByAircraftId', fn (array $seatCapacities): bool => $seatCapacities[$aircraft->id] === 1);

        $this->get(route('role.aircraft.show', [
            'roleSlug' => 'aircraft-manager',
            'id' => $aircraft->id,
        ]))
            ->assertOk()
            ->assertSee('Aircraft details')
            ->assertSee('Myanmar Airways International')
            ->assertSee('Active seat capacity')
            ->assertViewHas('data', fn (Aircraft $record): bool => $record->seat_capacity === 1);

        $this->get(route('role.aircraft.create', ['roleSlug' => 'aircraft-manager']))
            ->assertOk()
            ->assertSee('Create aircraft')
            ->assertSee('name="aircraft_code"', false)
            ->assertSee('name="airline_id"', false)
            ->assertDontSee('required', false);

        $this->get(route('role.aircraft.edit', [
            'roleSlug' => 'aircraft-manager',
            'id' => $aircraft->id,
        ]))
            ->assertOk()
            ->assertSee('Edit aircraft')
            ->assertSee('Boeing 737-800');
    }

    public function test_aircraft_form_validates_and_supports_create_update_and_delete(): void
    {
        Storage::fake('private');
        $user = $this->createAircraftManager();
        [$airline, $status] = $this->createAircraftReferences();
        $this->actingAs($user);

        $this->post(route('role.aircraft.store', ['roleSlug' => 'aircraft-manager']), [])
            ->assertSessionHasErrors(['airline_id', 'status_id', 'aircraft_code', 'model']);

        $this->post(route('role.aircraft.store', ['roleSlug' => 'aircraft-manager']), [
            'airline_id' => $airline->id,
            'status_id' => $status->id,
            'aircraft_code' => 'N1234',
            'model' => 'Sample Jet 100',
            'manufacturer' => 'Sample Aircraft Co.',
            'description' => 'Created through the role-scoped form.',
            'image' => UploadedFile::fake()->image('aircraft.png'),
        ])
            ->assertRedirect(route('role.aircraft.index', ['roleSlug' => 'aircraft-manager']))
            ->assertSessionHasNoErrors();

        $aircraft = Aircraft::query()->where('aircraft_code', 'N1234')->firstOrFail();
        $media = Media::query()
            ->where('mediable_type', Aircraft::class)
            ->where('mediable_id', $aircraft->id)
            ->firstOrFail();

        $this->assertSame('aircraft.png', $media->original_filename);
        Storage::disk('private')->assertExists($media->url);

        $oldImagePath = $media->url;
        $this->put(route('role.aircraft.update', [
            'roleSlug' => 'aircraft-manager',
            'id' => $aircraft->id,
        ]), [
            'airline_id' => $airline->id,
            'status_id' => $status->id,
            'aircraft_code' => 'N5678',
            'model' => 'Sample Jet 100 Updated',
            'manufacturer' => 'Sample Aircraft Co.',
            'description' => 'Updated through the role-scoped form.',
            'image' => UploadedFile::fake()->image('aircraft-updated.png'),
        ])
            ->assertRedirect(route('role.aircraft.index', ['roleSlug' => 'aircraft-manager']))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('aircraft', [
            'id' => $aircraft->id,
            'aircraft_code' => 'N5678',
            'model' => 'Sample Jet 100 Updated',
        ]);

        $media = Media::query()
            ->where('mediable_type', Aircraft::class)
            ->where('mediable_id', $aircraft->id)
            ->firstOrFail();

        $this->assertSame('aircraft-updated.png', $media->original_filename);
        Storage::disk('private')->assertMissing($oldImagePath);
        Storage::disk('private')->assertExists($media->url);

        $this->delete(route('role.aircraft.destroy', [
            'roleSlug' => 'aircraft-manager',
            'id' => $aircraft->id,
        ]))
            ->assertRedirect(route('role.aircraft.index', ['roleSlug' => 'aircraft-manager']))
            ->assertSessionHas('success');

        $this->assertSoftDeleted('aircraft', ['id' => $aircraft->id]);
        Storage::disk('private')->assertMissing($media->url);
    }

    public function test_aircraft_routes_require_the_manage_flights_permission(): void
    {
        $role = Role::create(['name' => 'aircraft-manager', 'guard_name' => 'web']);
        $user = User::factory()->create();
        $user->assignRole($role);

        $this->actingAs($user)
            ->get(route('role.aircraft.index', ['roleSlug' => 'aircraft-manager']))
            ->assertForbidden();
    }

    private function createAircraftManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'aircraft-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function createAircraftReferences(): array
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
        $seatClassCategory = MasterDataCategory::create([
            'key' => 'seat-class',
            'name' => 'Seat class',
            'is_active' => true,
        ]);
        $seatClass = MasterDataItem::create([
            'master_data_category_id' => $seatClassCategory->id,
            'key' => 'economy',
            'value' => 'Economy',
            'label' => 'Economy',
            'is_active' => true,
        ]);
        $airline = Airline::create([
            'status_id' => $status->id,
            'name' => 'Myanmar Airways International',
            'airline_code' => 'MAI',
        ]);

        return [$airline, $status, $seatClass];
    }

    private function createAircraft(Airline $airline, MasterDataItem $status): Aircraft
    {
        return Aircraft::create([
            'airline_id' => $airline->id,
            'status_id' => $status->id,
            'aircraft_code' => 'XY-1234',
            'model' => 'Boeing 737-800',
            'manufacturer' => 'Boeing',
            'description' => 'Sample aircraft.',
        ]);
    }

    private function createSeat(Aircraft $aircraft, MasterDataItem $seatClass, string $seatNumber, bool $isActive): AircraftSeat
    {
        return AircraftSeat::create([
            'aircraft_id' => $aircraft->id,
            'seat_class_id' => $seatClass->id,
            'seat_number' => $seatNumber,
            'is_active' => $isActive,
        ]);
    }
}
