<?php

namespace Tests\Feature;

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

    public function test_aircraft_management_lists_searches_and_shows_details(): void
    {
        $this->actingAs($this->createAircraftManager())
            ->get(route('role.aircraft.index', ['roleSlug' => 'aircraft-manager']))
            ->assertOk()
            ->assertSee('Aircraft List')
            ->assertSee('Boeing 737-800')
            ->assertSee(route('role.aircraft.index', ['roleSlug' => 'aircraft-manager']), false)
            ->assertDontSee('aircraftMenuOpen');

        $this->get(route('role.aircraft.search', [
            'roleSlug' => 'aircraft-manager',
            'name' => 'Boeing',
            'status' => 'Active',
        ]))
            ->assertOk()
            ->assertSee('Boeing 737-800')
            ->assertDontSee('Airbus A350-900');

        $this->get(route('role.aircraft.show', [
            'roleSlug' => 'aircraft-manager',
            'aircraft' => 'XY-1234',
        ]))
            ->assertOk()
            ->assertSee('Aircraft Details')
            ->assertSee('Myanmar Airways International')
            ->assertSee('5,765 km');

        $this->get(route('role.aircraft.create', ['roleSlug' => 'aircraft-manager']))
            ->assertOk()
            ->assertSee('Add New Aircraft')
            ->assertSee('Upload Image');

        $this->get(route('role.aircraft.edit', [
            'roleSlug' => 'aircraft-manager',
            'aircraft' => 'XY-1234',
        ]))
            ->assertOk()
            ->assertSee('Edit Aircraft');

        $this->get(route('role.aircraft.status', ['roleSlug' => 'aircraft-manager']))
            ->assertOk()
            ->assertSee('Manage Aircraft Status')
            ->assertSee('Deactivate');
    }

    public function test_aircraft_can_be_created_updated_status_managed_and_deleted(): void
    {
        Storage::fake('public');
        $this->actingAs($this->createAircraftManager());

        $this->post(route('role.aircraft.store', ['roleSlug' => 'aircraft-manager']), [
            'name' => 'Sample Jet 100',
            'model' => 'SJ100',
            'airline' => 'Myanmar Airways International',
            'aircraft_type' => 'Narrowbody',
            'registration_number' => 'N1234',
            'total_seats' => 150,
            'status' => 'Active',
            'manufacturer' => 'Sample Aircraft Co.',
            'range' => '4,000 km',
            'cruise_speed' => '800 km/h',
            'website' => 'https://sample.example',
            'image' => UploadedFile::fake()->image('aircraft.png'),
        ])
            ->assertRedirect(route('role.aircraft.show', [
                'roleSlug' => 'aircraft-manager',
                'aircraft' => 'N1234',
            ]));

        $this->assertCount(1, Storage::disk('public')->allFiles('aircraft'));
        $this->put(route('role.aircraft.status.update', [
            'roleSlug' => 'aircraft-manager',
            'aircraft' => 'N1234',
        ]), ['status' => 'Inactive'])
            ->assertRedirect(route('role.aircraft.status', ['roleSlug' => 'aircraft-manager']))
            ->assertSessionHas('status', 'Aircraft status updated.');

        $this->put(route('role.aircraft.update', [
            'roleSlug' => 'aircraft-manager',
            'aircraft' => 'N1234',
        ]), [
            'name' => 'Sample Jet 100 Updated',
            'model' => 'SJ100',
            'airline' => 'Myanmar Airways International',
            'aircraft_type' => 'Narrowbody',
            'registration_number' => 'N5678',
            'total_seats' => 155,
            'status' => 'Active',
            'manufacturer' => 'Sample Aircraft Co.',
            'range' => '4,100 km',
            'cruise_speed' => '805 km/h',
            'website' => 'https://sample.example',
        ])
            ->assertRedirect(route('role.aircraft.show', [
                'roleSlug' => 'aircraft-manager',
                'aircraft' => 'N5678',
            ]));

        $this->get(route('role.aircraft.delete.confirm', [
            'roleSlug' => 'aircraft-manager',
            'aircraft' => 'N5678',
        ]))
            ->assertOk()
            ->assertSee('id="delete-aircraft-button"', false)
            ->assertSee('value="DELETE"', false);

        $this->delete(route('role.aircraft.destroy', [
            'roleSlug' => 'aircraft-manager',
            'aircraft' => 'N5678',
        ]))
            ->assertRedirect(route('role.aircraft.index', ['roleSlug' => 'aircraft-manager']))
            ->assertSessionHas('status', 'Aircraft deleted successfully.');

        $this->assertCount(0, Storage::disk('public')->allFiles('aircraft'));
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
}
