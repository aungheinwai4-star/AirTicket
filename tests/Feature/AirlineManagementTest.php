<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AirlineManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_airline_management_lists_filters_and_shows_details(): void
    {
        $this->actingAs($this->createAirlineManager())
            ->get(route('role.airlines.index', ['roleSlug' => 'airline-manager']))
            ->assertOk()
            ->assertSee('Airlines List')
            ->assertSee('Myanmar Airways International')
            ->assertSee('Airline Management')
            ->assertSee(route('role.airlines.index', ['roleSlug' => 'airline-manager']), false)
            ->assertDontSee('airlineMenuOpen');

        $this->get(route('role.airlines.search', [
            'roleSlug' => 'airline-manager',
            'iata_code' => 'sq',
            'status' => 'Active',
        ]))
            ->assertOk()
            ->assertSee('Singapore Airlines')
            ->assertDontSee('Thai Airways');

        $this->get(route('role.airlines.show', [
            'roleSlug' => 'airline-manager',
            'airline' => 'MAI',
        ]))
            ->assertOk()
            ->assertSee('Airline Details')
            ->assertSee('National airline of Myanmar.')
            ->assertSee('Yangon, Myanmar');

        $this->get(route('role.airlines.create', ['roleSlug' => 'airline-manager']))
            ->assertOk()
            ->assertSee('Add New Airline')
            ->assertSee('Upload Airline Logo');

        $this->get(route('role.airlines.edit', [
            'roleSlug' => 'airline-manager',
            'airline' => 'MAI',
        ]))
            ->assertOk()
            ->assertSee('Edit Airline')
            ->assertSee('Myanmar Airways International');

        $this->get(route('role.airlines.status', ['roleSlug' => 'airline-manager']))
            ->assertOk()
            ->assertSee('Manage Airline Status')
            ->assertSee('Deactivate');
    }

    public function test_airline_can_be_created_updated_activated_and_deleted(): void
    {
        Storage::fake('public');
        $this->actingAs($this->createAirlineManager());

        $this->post(route('role.airlines.store', ['roleSlug' => 'airline-manager']), [
            'name' => 'Sample Airways',
            'iata_code' => 'ZX',
            'website' => 'https://sample.example',
            'country' => 'Myanmar',
            'contact' => '+95 1 555 1234',
            'description' => 'A sample airline.',
            'founded_year' => 2000,
            'headquarters' => 'Yangon, Myanmar',
            'status' => 'Active',
            'logo' => UploadedFile::fake()->image('sample.png'),
        ])
            ->assertRedirect(route('role.airlines.show', [
                'roleSlug' => 'airline-manager',
                'airline' => 'ZX',
            ]));

        $this->assertCount(1, Storage::disk('public')->allFiles('airlines'));
        $this->get(route('role.airlines.show', [
            'roleSlug' => 'airline-manager',
            'airline' => 'ZX',
        ]))
            ->assertOk()
            ->assertSee('Sample Airways');

        $this->put(route('role.airlines.status.update', [
            'roleSlug' => 'airline-manager',
            'airline' => 'ZX',
        ]), ['status' => 'Inactive'])
            ->assertRedirect(route('role.airlines.status', ['roleSlug' => 'airline-manager']))
            ->assertSessionHas('status', 'Airline status updated.');

        $this->put(route('role.airlines.update', [
            'roleSlug' => 'airline-manager',
            'airline' => 'ZX',
        ]), [
            'name' => 'Sample Airways International',
            'iata_code' => 'ZY',
            'website' => 'https://sample.example',
            'country' => 'Myanmar',
            'contact' => '+95 1 555 1234',
            'description' => 'Updated sample airline.',
            'founded_year' => 2000,
            'headquarters' => 'Yangon, Myanmar',
            'status' => 'Active',
        ])
            ->assertRedirect(route('role.airlines.show', [
                'roleSlug' => 'airline-manager',
                'airline' => 'ZY',
            ]));

        $this->get(route('role.airlines.delete.confirm', [
            'roleSlug' => 'airline-manager',
            'airline' => 'ZY',
        ]))
            ->assertOk()
            ->assertSee('This action cannot be undone.')
            ->assertSee('id="delete-airline-button"', false)
            ->assertSee('value="DELETE"', false)
            ->assertSee(route('role.airlines.destroy', [
                'roleSlug' => 'airline-manager',
                'airline' => 'ZY',
            ]), false);

        $this->delete(route('role.airlines.destroy', [
            'roleSlug' => 'airline-manager',
            'airline' => 'ZY',
        ]))
            ->assertRedirect(route('role.airlines.index', ['roleSlug' => 'airline-manager']))
            ->assertSessionHas('status', 'Airline deleted successfully.');

        $this->assertCount(0, Storage::disk('public')->allFiles('airlines'));
        $this->get(route('role.airlines.show', [
            'roleSlug' => 'airline-manager',
            'airline' => 'ZY',
        ]))->assertNotFound();
    }

    private function createAirlineManager(): User
    {
        $permission = Permission::create(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::create(['name' => 'airline-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
