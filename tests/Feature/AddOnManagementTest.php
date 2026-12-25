<?php

namespace Tests\Feature;

use App\Models\AddOn;
use App\Models\AddOnHistory;
use App\Models\AddOnPriceRule;
use App\Models\AddOnRule;
use App\Models\Airline;
use App\Models\MasterDataCategory;
use App\Models\MasterDataItem;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\AddOnSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AddOnManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_addon_seeder_removes_unwanted_defaults_and_is_repeatable(): void
    {
        $typeKeys = ['extra-baggage', 'seat-selection', 'meal', 'travel-insurance', 'priority-boarding'];
        $types = [];
        foreach ($typeKeys as $key) {
            $types[$key] = $this->masterItem('add-on-type', $key, ucfirst($key));
        }
        $currency = $this->masterItem('currency', 'USD', 'US Dollar');
        $active = $this->masterItem('status', 'active', 'Active');
        $this->masterItem('status', 'inactive', 'Inactive');

        $defaults = [
            ['EXTRA-BAGGAGE-23KG', 'Extra Baggage (23kg)', 'extra-baggage', 30],
            ['SEAT-SELECTION', 'Seat Selection', 'seat-selection', 15],
            ['MEAL-SELECTION', 'Meal Selection', 'meal', 12],
            ['TRAVEL-INSURANCE', 'Travel Insurance', 'travel-insurance', 20],
            ['PRIORITY-BOARDING', 'Priority Boarding', 'priority-boarding', 10],
        ];

        foreach ($defaults as [$code, $name, $typeKey, $price]) {
            AddOn::create([
                'code' => $code,
                'name' => $name,
                'add_on_type_id' => $types[$typeKey]->id,
                'currency_id' => $currency->id,
                'status_id' => $active->id,
                'price' => $price,
                'description' => $name,
                'is_active' => true,
            ]);
        }

        (new AddOnSeeder())->run();
        (new AddOnSeeder())->run();

        $this->assertSame(5, AddOn::withTrashed()->count());
        $this->assertSame(0, AddOn::query()->count());
        foreach (array_column($defaults, 0) as $code) {
            $this->assertSoftDeleted('add_ons', ['code' => $code]);
        }
    }

    public function test_addon_management_shows_flat_navigation_and_all_workflow_sections(): void
    {
        $this->actingAs($this->createAddonManager());

        $this->get(route('role.addons.dashboard', ['roleSlug' => 'addon-manager']))
            ->assertOk()
            ->assertSee('Add-Ons Management')
            ->assertSee('Popular Add-ons')
            ->assertSee('ADD-ONS Management')
            ->assertDontSee('Add-ons Dashboard');

        foreach ([
            'role.addons.index' => 'Add-ons List',
            'role.addons.pricing' => 'Airline Pricing',
            'role.addons.rules' => 'Add-on Rules',
            'role.addons.history' => 'Add-on History',
            'role.addons.status' => 'Manage Add-on Status',
            'role.addons.create' => 'Add New Add-on',
        ] as $routeName => $heading) {
            $this->get(route($routeName, ['roleSlug' => 'addon-manager']))
                ->assertOk()
                ->assertSee($heading);
        }
    }

    public function test_addon_crud_and_configuration_are_persisted_in_database(): void
    {
        $references = $this->createReferences();
        $this->actingAs($this->createAddonManager());
        $role = ['roleSlug' => 'addon-manager'];

        $this->post(route('role.addons.store', $role), $this->addonPayload($references, 'LOUNGE-ACCESS'))
            ->assertRedirect(route('role.addons.index', $role))
            ->assertSessionHasNoErrors();

        $addon = AddOn::query()->where('code', 'LOUNGE-ACCESS')->firstOrFail();
        $this->assertDatabaseHas('add_ons', [
            'id' => $addon->id,
            'name' => 'Lounge Access',
            'price' => '25.00',
            'is_active' => true,
        ]);

        $this->get(route('role.addons.edit', $role + ['addon' => $addon->id]))
            ->assertOk()
            ->assertSee('Edit Add-on')
            ->assertSee('Lounge Access');

        $updated = $this->addonPayload($references, 'LOUNGE-ACCESS-PLUS');
        $updated['name'] = 'Lounge Access Plus';
        $updated['price'] = '29.00';
        $updated['description'] = 'Updated lounge access.';
        $this->put(route('role.addons.update', $role + ['addon' => $addon->id]), $updated)
            ->assertRedirect(route('role.addons.index', $role))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('add_ons', [
            'id' => $addon->id,
            'code' => 'LOUNGE-ACCESS-PLUS',
            'name' => 'Lounge Access Plus',
            'price' => '29.00',
        ]);

        $this->put(route('role.addons.rules.update', $role + ['addon' => $addon->id]), [
            'cabins' => [$references['business']->id, $references['first']->id],
            'promo_fares' => '1',
        ])->assertRedirect(route('role.addons.rules', $role));
        $rule = AddOnRule::query()->where('add_on_id', $addon->id)->firstOrFail();
        $this->assertTrue($rule->promo_fares);
        $this->assertEqualsCanonicalizing([$references['business']->id, $references['first']->id], $rule->cabins()->pluck('master_data_items.id')->all());

        $this->put(route('role.addons.status.update', $role), [
            'statuses' => [$addon->id => 'Inactive'],
        ])->assertRedirect(route('role.addons.status', $role));
        $this->assertDatabaseHas('add_ons', [
            'id' => $addon->id,
            'status_id' => $references['inactive']->id,
            'is_active' => false,
        ]);

        $this->post(route('role.addons.pricing.store', $role), [
            'add_on_id' => $addon->id,
            'airline_id' => $references['airline']->id,
            'price' => '27.50',
            'effective_from' => '2026-12-01',
            'effective_to' => '2026-12-31',
            'status_id' => $references['active']->id,
        ])->assertRedirect(route('role.addons.pricing', $role));
        $priceRule = AddOnPriceRule::query()->where('add_on_id', $addon->id)->firstOrFail();
        $this->assertSame($references['airline']->id, $priceRule->airline_id);
        $this->assertSame('27.50', $priceRule->price);
        $this->assertDatabaseHas('add_on_price_rules', ['id' => $priceRule->id, 'add_on_id' => $addon->id]);
        $this->actingAs($this->createAddonManager())
            ->get(route('role.addons.pricing', $role))->assertOk()->assertSee('Lounge Access Plus')->assertSee('Test Airways');
        $this->actingAs($this->createAddonManager());
        $priceRuleId = $priceRule->id;
        $this->delete(route('role.addons.pricing.destroy', $role + ['rule' => $priceRuleId]))
            ->assertRedirect(route('role.addons.pricing', $role));
        $this->assertDatabaseMissing('add_on_price_rules', ['id' => $priceRuleId]);

        $anotherAdmin = $this->createAddonManager();
        $this->actingAs($anotherAdmin)
            ->get(route('role.addons.rules', $role))->assertOk()->assertSee('Business, First Class');
        $this->actingAs($anotherAdmin)
            ->get(route('role.addons.history', $role))->assertOk()->assertSee('Added add-on');

        $this->get(route('role.addons.show', $role + ['addon' => $addon->id]))
            ->assertOk()
            ->assertSee('Lounge Access Plus')
            ->assertSee('Business, First Class');
        $this->get(route('role.addons.delete.confirm', $role + ['addon' => $addon->id]))
            ->assertOk()
            ->assertSee('Delete Add-on?')
            ->assertSee('This action cannot be undone.');

        $this->delete(route('role.addons.destroy', $role + ['addon' => $addon->id]))
            ->assertRedirect(route('role.addons.index', $role));
        $this->assertSoftDeleted('add_ons', ['id' => $addon->id]);
        $this->assertGreaterThanOrEqual(5, AddOnHistory::query()->where('add_on_id', $addon->id)->count());
    }

    public function test_addon_master_data_ids_must_belong_to_their_categories(): void
    {
        $references = $this->createReferences();
        $this->actingAs($this->createAddonManager());

        $payload = $this->addonPayload($references, 'WRONG-MASTER-CATEGORY');
        $payload['add_on_type_id'] = $references['currency']->id;
        $payload['currency_id'] = $references['active']->id;
        $payload['status_id'] = $references['type']->id;

        $this->post(route('role.addons.store', ['roleSlug' => 'addon-manager']), $payload)
            ->assertSessionHasErrors(['add_on_type_id', 'currency_id', 'status_id']);
        $this->assertDatabaseMissing('add_ons', ['code' => 'WRONG-MASTER-CATEGORY']);
    }

    public function test_addon_list_filters_and_paginates_in_the_database(): void
    {
        $references = $this->createReferences();
        $this->actingAs($this->createAddonManager());
        foreach (range(1, 17) as $number) {
            AddOn::query()->create(array_replace($this->addonPayload($references, 'PAGINATED-'.$number), ['name' => 'Paged Add-on '.$number]));
        }

        $response = $this->get(route('role.addons.index', [
            'roleSlug' => 'addon-manager', 'type' => $references['type']->id,
            'status' => $references['active']->id, 'search' => 'Paged Add-on',
        ]))->assertOk()->assertSee('Paged Add-on 1')->assertSee('Paged Add-on 15');

        $this->assertSame(17, $response->viewData('addons')->total());
        $this->assertSame(15, $response->viewData('addons')->count());
        $expectedNames = array_map(fn ($number) => 'Paged Add-on '.$number, range(1, 17));
        sort($expectedNames, SORT_STRING);
        $this->assertSame(array_slice($expectedNames, 0, 15), $response->viewData('addons')->getCollection()->pluck('name')->all());
    }

    private function createReferences(): array
    {
        $type = $this->masterItem('add-on-type', 'service', 'Service');
        $currency = $this->masterItem('currency', 'USD', 'US Dollar');
        $active = $this->masterItem('status', 'active', 'Active');
        $inactive = $this->masterItem('status', 'inactive', 'Inactive');
        $business = $this->masterItem('seat-class', 'business', 'Business');
        $first = $this->masterItem('seat-class', 'first', 'First Class');
        $airline = Airline::create([
            'status_id' => $active->id,
            'name' => 'Test Airways',
            'airline_code' => 'TST',
        ]);

        return compact('type', 'currency', 'active', 'inactive', 'airline', 'business', 'first');
    }

    private function addonPayload(array $references, string $code): array
    {
        return [
            'name' => 'Lounge Access',
            'code' => $code,
            'add_on_type_id' => $references['type']->id,
            'currency_id' => $references['currency']->id,
            'status_id' => $references['active']->id,
            'airline_id' => $references['airline']->id,
            'price' => '25.00',
            'description' => 'Access to the airport lounge.',
        ];
    }

    private function masterItem(string $categoryKey, string $key, string $label): MasterDataItem
    {
        $category = MasterDataCategory::firstOrCreate(
            ['key' => $categoryKey],
            ['name' => ucfirst($categoryKey), 'is_active' => true]
        );

        return MasterDataItem::create([
            'master_data_category_id' => $category->id,
            'key' => $key,
            'value' => $label,
            'label' => $label,
            'sort_order' => 1,
            'is_active' => true,
        ]);
    }

    private function createAddonManager(): User
    {
        $permission = Permission::firstOrCreate(['name' => 'manage flights', 'guard_name' => 'web']);
        $role = Role::firstOrCreate(['name' => 'addon-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
