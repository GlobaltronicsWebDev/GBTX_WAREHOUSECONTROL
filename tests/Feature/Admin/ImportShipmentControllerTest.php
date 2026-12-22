<?php

namespace Tests\Feature\Admin;

use App\Models\ImportShipment;
use App\Models\ImportShipmentDocument;
use App\Models\InventoryItem;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use App\Models\WarehouseLocation;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImportShipmentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_cleared_import_is_received_once_with_allocated_landed_unit_costs(): void
    {
        $user = $this->userWithRole('importation');
        $project = Project::query()->create([
            'code' => 'PRJ-100',
            'name' => 'Showroom upgrade',
            'status' => 'active',
        ]);
        $warehouse = WarehouseLocation::factory()->create();
        $panel = $this->inventoryItem($warehouse, 'SKU-PANEL', 'LED panel');
        $controller = $this->inventoryItem($warehouse, 'SKU-CONTROL', 'Controller');

        $this->actingAs($user)->post(route('admin.import-shipments.store'), [
            'project_id' => $project->id,
            'supplier_name' => 'Overseas supplier',
            'shipment_mode' => 'sea',
            'bill_of_lading' => 'BL-2026-001',
            'currency_code' => 'usd',
            'exchange_rate' => '100',
            'lines' => [
                ['inventory_item_id' => $panel->id, 'quantity' => 2, 'invoice_unit_cost' => 10],
                ['inventory_item_id' => $controller->id, 'quantity' => 1, 'invoice_unit_cost' => 20],
            ],
        ])->assertRedirect();

        $shipment = ImportShipment::query()->firstOrFail();
        $this->assertSame($project->id, $shipment->project_id);
        $this->assertSame('USD', $shipment->currency_code);

        $this->actingAs($user)->post(route('admin.import-shipments.costs.store', $shipment), [
            'category' => 'freight',
            'description' => 'Ocean freight',
            'amount_php' => 300,
        ])->assertRedirect();
        $this->actingAs($user)->post(route('admin.import-shipments.dispatch', $shipment))->assertRedirect();
        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Active Import Shipments')
            ->assertSee('Stock-out records');
        $this->actingAs($user)->post(route('admin.import-shipments.arrive', $shipment), [
            'arrival_date' => '2026-12-20',
        ])->assertRedirect();
        $this->actingAs($user)->post(route('admin.import-shipments.customs.start', $shipment), [
            'customs_reference' => 'CUS-001',
            'customs_filed_at' => '2026-12-20',
        ])->assertRedirect();
        $this->actingAs($user)->post(route('admin.import-shipments.customs.clear', $shipment), [
            'customs_cleared_at' => '2026-12-21',
        ])->assertRedirect();
        $this->actingAs($user)->post(route('admin.import-shipments.receive', $shipment), [
            'received_by' => 'Warehouse clerk',
        ])->assertRedirect();

        $this->assertDatabaseHas('import_shipments', [
            'id' => $shipment->id,
            'status' => ImportShipment::STATUS_RECEIVED,
        ]);
        $this->assertDatabaseHas('inventory_items', ['id' => $panel->id, 'on_hand' => 2, 'available_qty' => 2]);
        $this->assertDatabaseHas('inventory_items', ['id' => $controller->id, 'on_hand' => 1, 'available_qty' => 1]);
        $this->assertDatabaseHas('import_shipment_lines', [
            'import_shipment_id' => $shipment->id,
            'inventory_item_id' => $panel->id,
            'allocated_cost_php' => '150.00',
            'landed_unit_cost_php' => '1075.0000',
        ]);
        $this->assertDatabaseHas('stock_transaction_lines', [
            'inventory_item_id' => $panel->id,
            'unit_cost_php' => '1075.0000',
        ]);
        $this->assertDatabaseCount('stock_transactions', 1);
        $this->assertDatabaseCount('import_shipment_events', 7);
        $this->actingAs($user)->get(route('admin.import-shipments.show', $shipment))
            ->assertOk()
            ->assertSee('Activity history')
            ->assertSee('BL-2026-001')
            ->assertSee('1,075.0000');

        $this->actingAs($user)->post(route('admin.import-shipments.receive', $shipment), [
            'received_by' => 'Warehouse clerk',
        ])->assertSessionHasErrors('status');
        $this->assertDatabaseCount('stock_transactions', 1);
        $this->assertDatabaseHas('inventory_items', ['id' => $panel->id, 'on_hand' => 2]);
    }

    public function test_import_manager_can_search_inventory_and_store_private_shipment_documents(): void
    {
        Storage::fake('local');
        $user = $this->userWithRole('importation');
        $warehouse = WarehouseLocation::factory()->create();
        $item = $this->inventoryItem($warehouse, 'SKU-SEARCH', 'Searchable panel');
        $shipment = ImportShipment::query()->create([
            'reference_number' => 'IMP-2026-000001',
            'supplier_name' => 'Document supplier',
            'status' => ImportShipment::STATUS_DRAFT,
            'currency_code' => 'USD',
            'exchange_rate' => 1,
        ]);

        $this->actingAs($user)->get(route('admin.import-shipments.create'))
            ->assertOk()
            ->assertSee('Create Import Entry');
        $this->get(route('admin.import-shipments.index'))
            ->assertOk()
            ->assertSee('Shipments & Bills of Lading');
        $this->get(route('admin.import-shipments.inventory-items', ['search' => 'Searchable']))
            ->assertOk()
            ->assertJsonPath('items.0.id', $item->id);

        $this->post(route('admin.import-shipments.documents.store', $shipment), [
            'kind' => 'bill_of_lading',
            'document' => UploadedFile::fake()->create('bill.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $document = ImportShipmentDocument::query()->firstOrFail();
        $this->assertTrue(Storage::disk('local')->exists($document->file_path));
        $this->get(route('admin.import-shipments.documents.download', [$shipment, $document]))
            ->assertDownload('bill.pdf');
    }

    public function test_only_import_managers_can_create_shipments(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post(route('admin.import-shipments.store'), [])
            ->assertForbidden();
    }

    public function test_landed_costs_use_quantity_when_invoice_values_are_zero(): void
    {
        $user = $this->userWithRole('importation');
        $warehouse = WarehouseLocation::factory()->create();
        $first = $this->inventoryItem($warehouse, 'SKU-FIRST', 'First item');
        $second = $this->inventoryItem($warehouse, 'SKU-SECOND', 'Second item');

        $this->actingAs($user)->post(route('admin.import-shipments.store'), [
            'supplier_name' => 'Zero invoice supplier',
            'shipment_mode' => 'air',
            'currency_code' => 'PHP',
            'exchange_rate' => 1,
            'lines' => [
                ['inventory_item_id' => $first->id, 'quantity' => 1, 'invoice_unit_cost' => 0],
                ['inventory_item_id' => $second->id, 'quantity' => 3, 'invoice_unit_cost' => 0],
            ],
        ])->assertRedirect();
        $shipment = ImportShipment::query()->firstOrFail();

        $this->post(route('admin.import-shipments.costs.store', $shipment), [
            'category' => 'freight',
            'description' => 'Air freight',
            'amount_php' => 100,
        ])->assertRedirect();

        $this->assertDatabaseHas('import_shipment_lines', [
            'import_shipment_id' => $shipment->id,
            'inventory_item_id' => $first->id,
            'allocated_cost_php' => '25.00',
        ]);
        $this->assertDatabaseHas('import_shipment_lines', [
            'import_shipment_id' => $shipment->id,
            'inventory_item_id' => $second->id,
            'allocated_cost_php' => '75.00',
        ]);
    }

    private function userWithRole(string $slug): User
    {
        $role = Role::query()->where('slug', $slug)->firstOrFail();
        $user = User::factory()->create([
            'role_id' => $role->id,
            'department_id' => $role->department_id,
        ]);
        $user->roles()->sync([$role->id]);

        return $user;
    }

    private function inventoryItem(WarehouseLocation $warehouse, string $sku, string $description): InventoryItem
    {
        return InventoryItem::factory()->create([
            'po_sku_number' => $sku,
            'item_description' => $description,
            'warehouse_location_id' => $warehouse->id,
            'location' => $warehouse->name,
            'unit_of_measurement' => 'PCS',
            'on_hand' => 0,
            'total_on_hand' => 0,
            'available_qty' => 0,
        ]);
    }
}
