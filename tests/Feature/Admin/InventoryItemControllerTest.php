<?php

namespace Tests\Feature\Admin;

use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\WarehouseLocation;
use Database\Seeders\RoleSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class InventoryItemControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_warehouse_admin_can_add_an_inventory_item(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->first());
        $warehouseLocation = WarehouseLocation::factory()->create([
            'name' => 'Main Warehouse',
            'is_active' => true,
            'navigation_enabled' => true,
        ]);

        $response = $this->actingAs($user)->post(route('admin.inventory.store'), $this->itemData($warehouseLocation->id));

        $response
            ->assertRedirect(route('admin.inventory.index'))
            ->assertSessionHas('status', 'Inventory item added successfully.');

        $this->assertDatabaseHas('inventory_items', [
            'tag_number' => 'TAG-001',
            'item_description' => 'LED panel',
            'total_on_hand' => 12,
            'created_by' => $user->id,
            'warehouse_location_id' => $warehouseLocation->id,
        ]);
    }

    public function test_authenticated_users_can_add_an_inventory_item(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'it-admin')->first());
        $warehouseLocation = WarehouseLocation::factory()->create([
            'is_active' => true,
            'navigation_enabled' => true,
        ]);

        $this->actingAs($user)
            ->post(route('admin.inventory.store'), $this->itemData($warehouseLocation->id))
            ->assertRedirect(route('admin.inventory.index'));

        $this->assertDatabaseHas('inventory_items', [
            'created_by' => $user->id,
            'warehouse_location_id' => $warehouseLocation->id,
        ]);
    }

    public function test_inventory_list_displays_original_quantity_after_history(): void
    {
        $user = User::factory()->create();
        $item = InventoryItem::create([
            'item_description' => 'LED panel',
            'history_qty' => 17,
            'history_project' => 'Project Alpha',
            'original_qty' => 42,
        ]);
        $item->histories()->create(['quantity' => 17, 'project' => 'Project Alpha']);

        $response = $this->actingAs($user)->get(route('admin.inventory.index'));

        $response->assertSeeInOrder(['History Qty', 'History Project', 'Original Qty', 'Status']);
        $response->assertSeeInOrder(['>17</span>', '>Project Alpha</span>', '>42</td>'], false);
    }

    public function test_warehouse_stock_table_displays_grouped_columns_and_item_values(): void
    {
        $warehouse = WarehouseLocation::factory()->create(['name' => 'Marikina', 'is_active' => true, 'navigation_enabled' => true]);
        $item = InventoryItem::create([
            'tag_number' => 'TAG-27',
            'date_received' => '2026-11-20',
            'po_sku_number' => 'PO-27',
            'manufacturer' => 'Maker',
            'model_pixel_pitch' => 'P2.5',
            'item_description' => 'Warehouse panel',
            'warehouse_location_id' => $warehouse->id,
            'sub_location' => '2Floor',
            'on_hand' => 11,
            'total_on_hand' => 12,
            'per_panel_sqm' => 1.25,
            'total_available_sqm' => 8.75,
            'available_qty' => 7,
            'available_sqm' => 8.75,
            'reservation_qty' => 4,
            'reservation_project_details' => 'Reserved client',
            'original_qty' => 20,
            'status_qty' => 6,
            'status_particular' => 'Working',
            'remarks' => 'Checked',
        ]);
        $item->histories()->create(['quantity' => 3, 'project' => 'History client']);

        $response = $this->actingAs(User::factory()->create())->get(route('admin.warehouses.show', $warehouse));

        $response->assertOk()->assertSeeInOrder([
            'Tag #', 'Date Received', 'PO / SKU No.', 'Manufacturer', 'Model / Pixel Pitch', 'Item Description',
            'Location', 'Inventory', 'Available Qty', 'Reservation', 'History', 'Original Qty', 'Status', 'Remarks',
        ]);
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $cells = $xpath->query('//table/tbody/tr[td[contains(., "Warehouse panel")]]/td');
        $cellValues = array_map(fn ($cell) => trim($cell->textContent), iterator_to_array($cells, false));
        $this->assertSame([
            'TAG-27', '2026-11-20', 'PO-27', 'Maker', 'P2.5', 'Warehouse panel', 'Marikina',
            '11', '12', '1.25', '8.75', '7 PCS', '8.75 SQM', '4', 'Reserved client',
        ], array_slice($cellValues, 0, 15));
        $this->assertStringContainsString('History client', $cells->item(15)->textContent);
        $this->assertSame(['20', '6', 'Working', 'Checked', '2Floor'], array_slice($cellValues, 16, 5));
    }

    public function test_warehouse_stock_is_paginated_by_ten_items_with_a_stable_order(): void
    {
        $this->freezeTime();
        $warehouse = WarehouseLocation::factory()->create(['name' => 'Marikina']);
        $otherWarehouse = WarehouseLocation::factory()->create();
        for ($number = 1; $number <= 21; $number++) {
            $item = InventoryItem::create([
                'item_description' => sprintf('Panel %02d', $number),
                'warehouse_location_id' => $warehouse->id,
            ]);
            if ($number === 11) {
                $item->histories()->create(['quantity' => 3, 'project' => 'Second page project']);
            }
        }
        InventoryItem::create(['item_description' => 'Other warehouse panel', 'warehouse_location_id' => $otherWarehouse->id]);
        InventoryItem::create(['item_description' => 'Deleted panel', 'warehouse_location_id' => $warehouse->id])->delete();

        $this->actingAs(User::factory()->create())
            ->get(route('admin.warehouses.show', $warehouse))
            ->assertSee('21 item(s)')
            ->assertSee('>Panel 21</td>', false)
            ->assertSee('>Panel 12</td>', false)
            ->assertDontSee('>Panel 11</td>', false)
            ->assertDontSee('Other warehouse panel')
            ->assertDontSee('Deleted panel')
            ->assertSee('?page=2');

        $this->get(route('admin.warehouses.show', ['location' => $warehouse, 'page' => 2]))
            ->assertSee('21 item(s)')
            ->assertSee('>Panel 11</td>', false)
            ->assertSee('>Panel 02</td>', false)
            ->assertSee('Second page project')
            ->assertDontSee('>Panel 12</td>', false)
            ->assertDontSee('>Panel 01</td>', false);

        $this->get(route('admin.warehouses.show', ['location' => $warehouse, 'page' => 3]))
            ->assertSee('>Panel 01</td>', false)
            ->assertDontSee('>Panel 02</td>', false);

        $this->get(route('admin.warehouses.show', ['location' => $warehouse, 'page' => 4]))
            ->assertSee('No items on this page.')
            ->assertDontSee('Stock tracking is not configured')
            ->assertSee('?page=3');
    }

    public function test_item_can_be_edited_from_inventory_and_warehouse_lists(): void
    {
        $creator = User::factory()->create();
        $editor = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);
        $destination = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);
        $item = InventoryItem::create([
            'item_description' => 'Original panel',
            'date_received' => '2025-07-29',
            'warehouse_location_id' => $warehouse->id,
            'location' => $warehouse->name,
            'created_by' => $creator->id,
            'original_qty' => 42,
        ]);

        $this->actingAs($editor)->get(route('admin.inventory.index'))->assertSee(route('admin.inventory.edit', $item));
        $this->get(route('admin.warehouses.show', $warehouse))->assertSee(route('admin.inventory.edit', $item));
        $this->get(route('admin.inventory.edit', $item))
            ->assertSee('Edit Inventory Item')
            ->assertSee('value="2025-07-29"', false)
            ->assertSee('>Original panel</textarea>', false)
            ->assertSee('value="42"', false);

        $data = $this->itemData($destination->id);
        $data['item_description'] = 'Updated panel';
        $data['status_qty'] = -166;
        $this->put(route('admin.inventory.update', $item), $data)
            ->assertRedirect(route('admin.inventory.index'))
            ->assertSessionHas('status', 'Inventory item updated successfully.');

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'item_description' => 'Updated panel',
            'warehouse_location_id' => $destination->id,
            'location' => $destination->name,
            'status_qty' => -166,
            'created_by' => $creator->id,
        ]);
        $this->get(route('admin.inventory.edit', $item))->assertSee('value="-166" type="number" min="-4294967295"', false);
        $this->get(route('admin.warehouses.show', $warehouse))->assertDontSee('Updated panel');
        $this->get(route('admin.warehouses.show', $destination))->assertSee('Updated panel');
    }

    public function test_item_unit_cannot_be_changed_after_stock_transaction_history_exists(): void
    {
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);
        $item = InventoryItem::create([
            'item_description' => 'Panel',
            'warehouse_location_id' => $warehouse->id,
            'unit_of_measurement' => 'PCS',
        ]);
        $transaction = StockTransaction::query()->create([
            'reference_number' => 'SI-2026-000001',
            'type' => 'in',
            'transaction_date' => '2026-11-28',
            'supplier_name' => 'Example Supplier',
        ]);
        $transaction->lines()->create([
            'inventory_item_id' => $item->id,
            'product_name' => 'Panel',
            'quantity' => 1,
            'unit_of_measurement' => 'PCS',
            'stock_before' => 0,
            'stock_after' => 1,
        ]);
        $data = $this->itemData($warehouse->id);
        $data['unit_of_measurement'] = 'BOX';

        $this->actingAs($user)
            ->from(route('admin.inventory.edit', $item))
            ->put(route('admin.inventory.update', $item), $data)
            ->assertRedirect(route('admin.inventory.edit', $item))
            ->assertSessionHasErrors('unit_of_measurement');

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'unit_of_measurement' => 'PCS',
        ]);
    }

    public function test_item_update_rejects_inactive_warehouse_and_invalid_fields(): void
    {
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);
        $inactive = WarehouseLocation::factory()->create(['is_active' => false]);
        $item = InventoryItem::create(['item_description' => 'Original panel', 'warehouse_location_id' => $warehouse->id]);
        $data = $this->itemData($inactive->id);
        $data['item_description'] = '';
        $data['original_qty'] = -1;

        $this->actingAs($user)->from(route('admin.inventory.edit', $item))
            ->put(route('admin.inventory.update', $item), $data)
            ->assertRedirect(route('admin.inventory.edit', $item))
            ->assertSessionHasErrors(['warehouse_location_id', 'item_description', 'original_qty']);

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'item_description' => 'Original panel',
            'warehouse_location_id' => $warehouse->id,
        ]);
    }

    public function test_existing_inactive_warehouse_can_be_retained_when_editing(): void
    {
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create(['is_active' => false, 'navigation_enabled' => false]);
        $item = InventoryItem::create(['item_description' => 'Original panel', 'warehouse_location_id' => $warehouse->id]);

        $this->actingAs($user)->get(route('admin.inventory.edit', $item))->assertSee($warehouse->name);
        $this->put(route('admin.inventory.update', $item), $this->itemData($warehouse->id))
            ->assertRedirect(route('admin.inventory.index'))
            ->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'warehouse_location_id' => $warehouse->id]);
    }

    public function test_guests_cannot_edit_inventory(): void
    {
        $item = InventoryItem::create(['item_description' => 'Original panel']);

        $this->get(route('admin.inventory.edit', $item))->assertRedirect(route('login'));
        $this->put(route('admin.inventory.update', $item), [])->assertRedirect(route('login'));
    }

    public function test_marikina_sub_locations_are_optional_and_displayed_with_items(): void
    {
        $user = User::factory()->create();
        $marikina = WarehouseLocation::factory()->create(['name' => 'Marikina', 'is_active' => true, 'navigation_enabled' => true]);
        $data = $this->itemData($marikina->id);

        $this->actingAs($user)->get(route('admin.inventory.create'))
            ->assertSeeInOrder(['1st Bldg', '2Floor', 'Main: 3Flr']);

        foreach (['1st Bldg', '2Floor', 'Main: 3Flr'] as $subLocation) {
            $data['sub_location'] = $subLocation;
            $data['item_description'] = 'Panel '.$subLocation;
            $this->post(route('admin.inventory.store'), $data)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('inventory_items', [
                'warehouse_location_id' => $marikina->id,
                'item_description' => 'Panel '.$subLocation,
                'sub_location' => $subLocation,
            ]);
        }

        unset($data['sub_location']);
        $data['item_description'] = 'Unassigned panel';
        $this->post(route('admin.inventory.store'), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_items', ['item_description' => 'Unassigned panel', 'sub_location' => null]);

        $this->get(route('admin.inventory.index', ['search' => '2Floor']))->assertSee('Panel 2Floor')->assertDontSee('Panel 1st Bldg');
        $this->get(route('admin.warehouses.show', $marikina))->assertSee('Sub-location')->assertSee('Main: 3Flr');
    }

    public function test_marikina_sub_location_can_be_edited_and_is_cleared_on_transfer(): void
    {
        $user = User::factory()->create();
        $marikina = WarehouseLocation::factory()->create(['name' => 'Marikina', 'is_active' => true, 'navigation_enabled' => true]);
        $otherWarehouse = WarehouseLocation::factory()->create(['name' => 'Carmona', 'is_active' => true, 'navigation_enabled' => true]);
        $item = InventoryItem::create([
            'item_description' => 'Panel',
            'warehouse_location_id' => $marikina->id,
            'sub_location' => '1st Bldg',
        ]);
        $data = $this->itemData($marikina->id);
        $data['sub_location'] = '2Floor';

        $this->actingAs($user)->get(route('admin.inventory.edit', $item))
            ->assertSee('value="1st Bldg" selected', false);
        $this->put(route('admin.inventory.update', $item), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'sub_location' => '2Floor']);

        $data = $this->itemData($otherWarehouse->id);
        $this->put(route('admin.inventory.update', $item), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'warehouse_location_id' => $otherWarehouse->id, 'sub_location' => null]);
    }

    public function test_invalid_or_other_warehouse_sub_locations_are_rejected(): void
    {
        $user = User::factory()->create();
        $marikina = WarehouseLocation::factory()->create(['name' => 'Marikina', 'is_active' => true, 'navigation_enabled' => true]);
        $otherWarehouse = WarehouseLocation::factory()->create(['name' => 'Carmona', 'is_active' => true, 'navigation_enabled' => true]);

        foreach ([[$marikina, 'Unknown'], [$otherWarehouse, '1st Bldg']] as [$warehouse, $subLocation]) {
            $data = $this->itemData($warehouse->id);
            $data['sub_location'] = $subLocation;

            $this->actingAs($user)->from(route('admin.inventory.create'))
                ->post(route('admin.inventory.store'), $data)
                ->assertRedirect(route('admin.inventory.create'))
                ->assertSessionHasErrors('sub_location');
        }

        $this->assertDatabaseCount('inventory_items', 0);
    }

    public function test_ohaap_floor_options_are_saved_and_other_warehouse_choices_are_rejected(): void
    {
        $user = User::factory()->create();
        $ohaap = WarehouseLocation::factory()->create(['name' => 'Ohaap', 'is_active' => true, 'navigation_enabled' => true]);
        $marikina = WarehouseLocation::factory()->create(['name' => 'Marikina', 'is_active' => true, 'navigation_enabled' => true]);
        $data = $this->itemData($ohaap->id);

        $this->actingAs($user)->get(route('admin.inventory.create'))
            ->assertSeeInOrder(['1st Flr', '2nd Flr', '3rd Flr', '4th Flr', '5th Flr']);

        foreach (['1st Flr', '2nd Flr', '3rd Flr', '4th Flr', '5th Flr'] as $floor) {
            $data['sub_location'] = $floor;
            $data['item_description'] = 'Ohaap panel '.$floor;
            $this->post(route('admin.inventory.store'), $data)->assertSessionHasNoErrors();
            $this->assertDatabaseHas('inventory_items', ['item_description' => 'Ohaap panel '.$floor, 'sub_location' => $floor]);
        }

        $this->get(route('admin.warehouses.show', $ohaap))->assertSee('Sub-location')->assertSee('Ohaap panel 3rd Flr');
        $item = InventoryItem::where('item_description', 'Ohaap panel 3rd Flr')->firstOrFail();
        $this->get(route('admin.inventory.edit', $item))->assertSee('value="3rd Flr" selected', false);
        $data = $this->itemData($marikina->id);
        $data['sub_location'] = '3rd Flr';
        $this->from(route('admin.inventory.edit', $item))
            ->put(route('admin.inventory.update', $item), $data)
            ->assertSessionHasErrors('sub_location');
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'warehouse_location_id' => $ohaap->id, 'sub_location' => '3rd Flr']);
    }

    public function test_multiple_project_histories_can_be_added_edited_and_viewed_in_every_warehouse(): void
    {
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);
        $data = $this->itemData($warehouse->id);
        $data['history_submitted'] = '1';
        $data['histories'] = [
            ['quantity' => 15, 'project' => 'Client Alpha'],
            ['quantity' => 36, 'project' => 'Client Beta'],
            ['quantity' => 0, 'project' => 'Client Gamma'],
        ];

        $this->actingAs($user)->post(route('admin.inventory.store'), $data)->assertSessionHasNoErrors();
        $item = InventoryItem::where('item_description', 'LED panel')->firstOrFail();
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $item->id, 'quantity' => 15, 'project' => 'Client Alpha']);
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $item->id, 'quantity' => 36, 'project' => 'Client Beta']);
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $item->id, 'quantity' => 0, 'project' => 'Client Gamma']);
        $this->get(route('admin.inventory.index'))->assertSeeInOrder(['Client Alpha', 'Client Beta', 'Client Gamma']);
        $this->get(route('admin.warehouses.show', $warehouse))->assertSeeInOrder(['Client Alpha', 'Client Beta', 'Client Gamma']);
        $this->get(route('admin.inventory.edit', $item))->assertSee('Client Beta');

        $data['histories'] = [['quantity' => 22, 'project' => 'Updated client']];
        $this->put(route('admin.inventory.update', $item), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('inventory_item_histories', 1);
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $item->id, 'quantity' => 22, 'project' => 'Updated client']);
        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'history_qty' => 22, 'history_project' => 'Updated client']);

        unset($data['histories']);
        $this->put(route('admin.inventory.update', $item), $data)->assertSessionHasNoErrors();
        $this->assertDatabaseCount('inventory_item_histories', 0);
    }

    public function test_inventory_and_warehouse_lists_collapse_additional_histories_per_item(): void
    {
        $warehouse = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);
        $multiple = InventoryItem::create(['item_description' => 'Multiple panel', 'warehouse_location_id' => $warehouse->id]);
        $multiple->histories()->createMany([
            ['quantity' => 15, 'project' => 'Client Alpha'],
            ['quantity' => 36, 'project' => 'Client Beta'],
            ['quantity' => 0, 'project' => 'Client Gamma'],
        ]);
        $single = InventoryItem::create(['item_description' => 'Single panel', 'warehouse_location_id' => $warehouse->id]);
        $single->histories()->create(['quantity' => 9, 'project' => 'Client Solo']);
        InventoryItem::create(['item_description' => 'Empty panel', 'warehouse_location_id' => $warehouse->id]);
        $this->actingAs(User::factory()->create());

        foreach ([route('admin.inventory.index'), route('admin.warehouses.show', $warehouse)] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $document = new DOMDocument;
            $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($document);

            $details = $xpath->query('//tr[td[contains(., "Multiple panel")]]//details[not(@open)]');
            $this->assertCount(1, $details);
            $this->assertStringContainsString('Additional histories (2)', $details->item(0)->textContent);
            $this->assertStringContainsString('Client Beta', $details->item(0)->textContent);
            $this->assertStringContainsString('Client Gamma', $details->item(0)->textContent);
            $this->assertStringNotContainsString('Client Alpha', $details->item(0)->textContent);
            $this->assertCount(1, $xpath->query('//tr[td[contains(., "Multiple panel")]]//details/preceding-sibling::div[contains(., "Client Alpha")]'));
            $this->assertCount(0, $xpath->query('//tr[td[contains(., "Single panel") or contains(., "Empty panel")]]//details'));
            $response->assertSee('Client Solo');
        }
    }

    public function test_invalid_history_update_preserves_item_and_existing_history(): void
    {
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);
        $item = InventoryItem::create(['item_description' => 'Original', 'warehouse_location_id' => $warehouse->id]);
        $item->histories()->create(['quantity' => 4, 'project' => 'Existing client']);
        $data = $this->itemData($warehouse->id);
        $data['history_submitted'] = '1';
        $data['histories'] = [['quantity' => -1, 'project' => 'Invalid client']];

        $this->actingAs($user)->from(route('admin.inventory.edit', $item))
            ->put(route('admin.inventory.update', $item), $data)
            ->assertSessionHasErrors('histories.0.quantity');

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'item_description' => 'Original']);
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $item->id, 'quantity' => 4, 'project' => 'Existing client']);
    }

    public function test_existing_inventory_histories_are_preserved_by_migration(): void
    {
        $migration = require database_path('migrations/2026_11_23_140000_create_inventory_item_histories_table.php');
        $migration->down();
        $item = InventoryItem::create(['item_description' => 'Legacy panel', 'history_qty' => 15, 'history_project' => 'Legacy client']);
        $deleted = InventoryItem::create(['item_description' => 'Deleted panel', 'history_qty' => 36, 'history_project' => 'Deleted client']);
        $deleted->delete();

        $migration->up();

        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $item->id, 'quantity' => 15, 'project' => 'Legacy client']);
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $deleted->id, 'quantity' => 36, 'project' => 'Deleted client']);
    }

    public function test_administrators_can_soft_delete_inventory_from_both_lists(): void
    {
        $warehouse = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);

        foreach (['warehouse-admin', 'it-admin'] as $role) {
            $user = User::factory()->create();
            $user->roles()->attach(Role::where('slug', $role)->firstOrFail());
            $item = InventoryItem::create([
                'item_description' => 'Panel '.$role,
                'warehouse_location_id' => $warehouse->id,
            ]);

            $this->actingAs($user)->get(route('admin.inventory.index'))
                ->assertSee('action="'.route('admin.inventory.destroy', $item).'"', false)
                ->assertSee('aria-label="Delete Panel '.$role.'"', false);
            $this->get(route('admin.warehouses.show', $warehouse))
                ->assertSee('action="'.route('admin.inventory.destroy', $item).'"', false)
                ->assertSee('aria-label="Edit Panel '.$role.'"', false);
            $this->from(route('admin.warehouses.show', $warehouse))
                ->delete(route('admin.inventory.destroy', $item))
                ->assertRedirect(route('admin.warehouses.show', $warehouse))
                ->assertSessionHas('status', 'Inventory item deleted successfully.');

            $this->assertSoftDeleted($item);
            $this->get(route('admin.inventory.index'))->assertDontSee('Panel '.$role);
            $this->get(route('admin.warehouses.show', $warehouse))->assertDontSee('Panel '.$role);
            $this->get(route('admin.inventory.edit', $item))->assertNotFound();
            $this->assertTrue(InventoryItem::withTrashed()->findOrFail($item->id)->restore());
        }
    }

    public function test_non_administrators_and_guests_cannot_delete_inventory(): void
    {
        $warehouse = WarehouseLocation::factory()->create(['is_active' => true, 'navigation_enabled' => true]);
        $item = InventoryItem::create([
            'item_description' => 'Restricted panel',
            'warehouse_location_id' => $warehouse->id,
        ]);

        $this->delete(route('admin.inventory.destroy', $item))->assertRedirect(route('login'));

        foreach (['warehouse-staff', 'technical'] as $role) {
            $user = User::factory()->create();
            $user->roles()->attach(Role::where('slug', $role)->firstOrFail());

            $this->actingAs($user)->get(route('admin.inventory.index'))
                ->assertDontSee('action="'.route('admin.inventory.destroy', $item).'"', false)
                ->assertSee('aria-label="Edit Restricted panel"', false);
            $this->get(route('admin.warehouses.show', $warehouse))
                ->assertDontSee('action="'.route('admin.inventory.destroy', $item).'"', false);
            $this->delete(route('admin.inventory.destroy', $item))->assertForbidden();
        }

        $this->assertDatabaseHas('inventory_items', ['id' => $item->id, 'deleted_at' => null]);
    }

    public function test_administrator_can_delete_selected_items_on_the_inventory_page_and_preserve_history(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->firstOrFail());
        $first = InventoryItem::create(['item_description' => 'First panel']);
        $first->histories()->create(['quantity' => 2, 'project' => 'Preserved project']);
        $second = InventoryItem::create(['item_description' => 'Second panel']);
        $unselected = InventoryItem::create(['item_description' => 'Unselected panel']);

        $this->actingAs($user)->get(route('admin.inventory.index'))
            ->assertSee('aria-label="Select all items on this page"', false)
            ->assertSee('aria-label="Select First panel"', false)
            ->assertSee('Delete selected')
            ->assertSee('cannot be restored from the application');

        $this->from(route('admin.inventory.index'))
            ->delete(route('admin.inventory.destroy-selected'), ['items' => [$first->id, $second->id]])
            ->assertRedirect(route('admin.inventory.index'))
            ->assertSessionHas('status', 'Deleted 2 selected inventory item(s).');

        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);
        $this->assertNotSoftDeleted($unselected);
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $first->id, 'project' => 'Preserved project']);
    }

    public function test_selected_inventory_deletion_rejects_items_outside_the_current_page_or_search(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'it-admin')->firstOrFail());
        $oldest = InventoryItem::create(['item_description' => 'Panel old']);
        for ($number = 1; $number <= 25; $number++) {
            InventoryItem::create(['item_description' => "Panel {$number}"]);
        }
        $latest = InventoryItem::create(['item_description' => 'Other item']);
        $url = route('admin.inventory.destroy-selected');

        $this->actingAs($user)->get(route('admin.inventory.index', ['search' => 'Panel', 'page' => 2]))
            ->assertSee('action="'.str_replace('&', '&amp;', route('admin.inventory.destroy-selected', ['search' => 'Panel', 'page' => 2])).'"', false);
        $this->actingAs($user)->delete($url, ['items' => [$oldest->id, $latest->id]])
            ->assertSessionHasErrors('items');
        $this->delete(route('admin.inventory.destroy-selected', ['search' => 'Panel']), ['items' => [$latest->id]])
            ->assertSessionHasErrors('items');
        $this->delete(route('admin.inventory.destroy-selected', ['page' => 2]), ['items' => [$oldest->id]])
            ->assertSessionHas('status', 'Deleted 1 selected inventory item(s).');

        $this->assertSoftDeleted($oldest);
        $this->assertNotSoftDeleted($latest);
    }

    public function test_selected_inventory_deletion_validates_items_and_requires_administrator(): void
    {
        $item = InventoryItem::create(['item_description' => 'Panel']);
        $url = route('admin.inventory.destroy-selected');
        $this->delete($url, ['items' => [$item->id]])->assertRedirect(route('login'));
        $staff = User::factory()->create();
        $staff->roles()->attach(Role::where('slug', 'warehouse-staff')->firstOrFail());
        $this->actingAs($staff)->get(route('admin.inventory.index'))->assertDontSee('Delete selected');
        $this->delete($url, ['items' => [$item->id]])->assertForbidden();

        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'it-admin')->firstOrFail());
        $this->actingAs($admin)->delete($url, [])->assertSessionHasErrors('items');
        $this->delete($url, ['items' => [$item->id, $item->id]])->assertSessionHasErrors('items.0');
        $this->delete($url, ['items' => range(1, 26)])->assertSessionHasErrors('items');
        $this->assertNotSoftDeleted($item);
    }

    public function test_selected_inventory_deletion_rolls_back_if_an_item_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'it-admin')->firstOrFail());
        $first = InventoryItem::create(['item_description' => 'First panel']);
        $second = InventoryItem::create(['item_description' => 'Second panel']);
        Event::listen('eloquent.deleting: '.InventoryItem::class, fn (InventoryItem $item) => $item->is($first) ? false : null);

        try {
            $this->actingAs($user)->delete(route('admin.inventory.destroy-selected'), [
                'items' => [$first->id, $second->id],
            ])->assertInternalServerError();
        } finally {
            Event::forget('eloquent.deleting: '.InventoryItem::class);
        }

        $this->assertNotSoftDeleted($first);
        $this->assertNotSoftDeleted($second);
    }

    public function test_administrator_can_soft_delete_selected_warehouse_items_and_preserve_history(): void
    {
        $warehouse = WarehouseLocation::factory()->create(['name' => 'Marikina']);
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->firstOrFail());
        $first = InventoryItem::create(['item_description' => 'First panel', 'warehouse_location_id' => $warehouse->id]);
        $first->histories()->create(['quantity' => 2, 'project' => 'Preserved project']);
        $second = InventoryItem::create(['item_description' => 'Second panel', 'warehouse_location_id' => $warehouse->id]);
        $unselected = InventoryItem::create(['item_description' => 'Unselected panel', 'warehouse_location_id' => $warehouse->id]);
        $url = route('admin.warehouses.inventory.destroy-selected', $warehouse);

        $this->actingAs($user)->get(route('admin.warehouses.show', $warehouse))
            ->assertSee('aria-label="Delete selected items"', false)
            ->assertSee('aria-label="Select First panel"', false)
            ->assertSee('cannot be restored from the application');
        $this->from(route('admin.warehouses.show', $warehouse))
            ->delete($url, ['items' => [$first->id, $second->id]])
            ->assertRedirect(route('admin.warehouses.show', $warehouse))
            ->assertSessionHas('status', 'Deleted 2 selected inventory item(s).');

        $this->assertSoftDeleted($first);
        $this->assertSoftDeleted($second);
        $this->assertNotSoftDeleted($unselected);
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $first->id, 'project' => 'Preserved project']);
    }

    public function test_selected_deletion_rejects_invalid_or_other_warehouse_items_atomically(): void
    {
        $warehouse = WarehouseLocation::factory()->create();
        $otherWarehouse = WarehouseLocation::factory()->create();
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'it-admin')->firstOrFail());
        $item = InventoryItem::create(['item_description' => 'Panel', 'warehouse_location_id' => $warehouse->id]);
        $other = InventoryItem::create(['item_description' => 'Other panel', 'warehouse_location_id' => $otherWarehouse->id]);
        $url = route('admin.warehouses.inventory.destroy-selected', $warehouse);

        $this->actingAs($user)->delete($url, ['items' => [$item->id, $other->id]])->assertSessionHasErrors('items');
        $this->delete($url, ['items' => [$item->id, $item->id]])->assertSessionHasErrors('items.0');
        $this->delete($url, [])->assertSessionHasErrors('items');

        $this->assertNotSoftDeleted($item);
        $this->assertNotSoftDeleted($other);
    }

    public function test_delete_all_requires_warehouse_name_and_only_soft_deletes_that_warehouse(): void
    {
        $warehouse = WarehouseLocation::factory()->create(['name' => 'Marikina']);
        $otherWarehouse = WarehouseLocation::factory()->create();
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'it-admin')->firstOrFail());
        $items = collect();
        for ($number = 1; $number <= 201; $number++) {
            $items->push(InventoryItem::create(['item_description' => "Panel {$number}", 'warehouse_location_id' => $warehouse->id]));
        }
        $items->first()->histories()->create(['quantity' => 1, 'project' => 'Preserved project']);
        $other = InventoryItem::create(['item_description' => 'Other panel', 'warehouse_location_id' => $otherWarehouse->id]);
        $url = route('admin.warehouses.inventory.destroy-all', $warehouse);

        $this->actingAs($user)->delete($url, ['confirmation' => 'Wrong name'])->assertSessionHasErrors('confirmation');
        $this->assertNotSoftDeleted($items->first());
        $this->from(route('admin.warehouses.show', $warehouse))->delete($url, ['confirmation' => 'Marikina'])
            ->assertRedirect(route('admin.warehouses.show', $warehouse))
            ->assertSessionHas('status', 'Deleted 201 inventory item(s) from Marikina.');

        $this->assertSame(201, InventoryItem::onlyTrashed()->whereBelongsTo($warehouse, 'warehouseLocation')->count());
        $this->assertNotSoftDeleted($other);
        $this->assertDatabaseHas('inventory_item_histories', ['inventory_item_id' => $items->first()->id, 'project' => 'Preserved project']);
    }

    public function test_selected_deletion_rolls_back_when_an_item_cannot_be_deleted(): void
    {
        $warehouse = WarehouseLocation::factory()->create();
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'it-admin')->firstOrFail());
        $first = InventoryItem::create(['item_description' => 'First panel', 'warehouse_location_id' => $warehouse->id]);
        $second = InventoryItem::create(['item_description' => 'Second panel', 'warehouse_location_id' => $warehouse->id]);
        Event::listen('eloquent.deleting: '.InventoryItem::class, fn (InventoryItem $item) => $item->is($second) ? false : null);

        try {
            $this->actingAs($user)->delete(route('admin.warehouses.inventory.destroy-selected', $warehouse), [
                'items' => [$first->id, $second->id],
            ])->assertInternalServerError();
        } finally {
            Event::forget('eloquent.deleting: '.InventoryItem::class);
        }

        $this->assertNotSoftDeleted($first);
        $this->assertNotSoftDeleted($second);
    }

    public function test_bulk_warehouse_deletion_is_restricted_to_administrators(): void
    {
        $warehouse = WarehouseLocation::factory()->create(['name' => 'Marikina']);
        $item = InventoryItem::create(['item_description' => 'Panel', 'warehouse_location_id' => $warehouse->id]);
        $selectedUrl = route('admin.warehouses.inventory.destroy-selected', $warehouse);
        $allUrl = route('admin.warehouses.inventory.destroy-all', $warehouse);

        $this->delete($selectedUrl, ['items' => [$item->id]])->assertRedirect(route('login'));
        $this->delete($allUrl, ['confirmation' => 'Marikina'])->assertRedirect(route('login'));
        $staff = User::factory()->create();
        $staff->roles()->attach(Role::where('slug', 'warehouse-staff')->firstOrFail());
        $this->actingAs($staff)->get(route('admin.warehouses.show', $warehouse))
            ->assertDontSee('Delete selected items')
            ->assertDontSee('Delete all warehouse items');
        $this->delete($selectedUrl, ['items' => [$item->id]])->assertForbidden();
        $this->delete($allUrl, ['confirmation' => 'Marikina'])->assertForbidden();
        $this->assertNotSoftDeleted($item);
    }

    public function test_inventory_and_warehouse_tables_include_right_side_detail_drawer_payload(): void
    {
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create(['name' => 'Marikina']);
        $item = InventoryItem::create([
            'tag_number' => 'TAG-DRAWER-01',
            'manufacturer' => 'Unilumin',
            'model_pixel_pitch' => 'Upad IV P2.6',
            'item_description' => 'Indoor 500x500mm Rental Cabinet',
            'warehouse_location_id' => $warehouse->id,
            'location' => 'Marikina',
            'available_qty' => 12,
            'total_on_hand' => 15,
            'remarks' => 'Ready for staging',
        ]);

        foreach ([route('admin.inventory.index'), route('admin.warehouses.show', $warehouse)] as $url) {
            $this->actingAs($user)
                ->get($url)
                ->assertOk()
                ->assertSee('id="inventoryDetailDrawer"', false)
                ->assertSee('data-inventory-detail=', false)
                ->assertSee('Indoor 500x500mm Rental Cabinet')
                ->assertSee('TAG-DRAWER-01')
                ->assertSee('Ready for staging');
        }
    }

    /**
     * @return array<string, int|string>
     */
    private function itemData(?int $warehouseLocationId = null): array
    {
        return [
            'tag_number' => 'TAG-001',
            'date_received' => '2026-11-23',
            'po_sku_number' => 'PO-001',
            'manufacturer' => 'Globaltronics',
            'model_pixel_pitch' => 'P2.5',
            'item_description' => 'LED panel',
            'location' => 'Main Warehouse',
            'warehouse_location_id' => $warehouseLocationId,
            'on_hand' => 12,
            'total_on_hand' => 12,
            'per_panel_sqm' => 0.25,
            'total_available_sqm' => 3,
            'available_qty' => 12,
            'available_sqm' => 3,
            'reservation_qty' => 0,
            'reservation_project_details' => '',
            'history_qty' => 0,
            'history_project' => '',
            'original_qty' => 12,
            'status_qty' => 12,
            'status_particular' => 'Available',
            'remarks' => '',
        ];
    }
}
