<?php

namespace Tests\Feature\Admin;

use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\SrfRequisition;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_order_index_and_create_form_render(): void
    {
        $user = $this->userWithRbacRole();

        $this->actingAs($user)
            ->get(route('admin.procurement.purchase-orders.index'))
            ->assertSee('Purchase Orders')
            ->assertSee('No purchase orders yet.');

        $this->get(route('admin.procurement.purchase-orders.create'))
            ->assertSee('New Purchase Order')
            ->assertSee('Load all items from an SRF');
    }

    public function test_order_form_displays_inventory_search_and_saves_the_selected_catalog_item(): void
    {
        $user = $this->userWithRbacRole();
        $inventoryItem = InventoryItem::factory()->create([
            'po_sku_number' => 'PICKER-SKU-01',
            'item_description' => 'Picker test panel',
        ]);

        $this->actingAs($user)
            ->get(route('admin.procurement.purchase-orders.create'))
            ->assertSee('Search product')
            ->assertSee('PICKER-SKU-01')
            ->assertSee('Picker test panel')
            ->assertSee('Add Product');

        $this->post(route('admin.procurement.purchase-orders.store'), [
            'supplier_name' => 'Example Supplier',
            'order_date' => '2026-12-21',
            'lines' => [[
                'description' => 'Picker test panel',
                'quantity' => 3,
                'uom' => 'PCS',
                'unit_cost' => '25.00',
                'inventory_item_id' => $inventoryItem->id,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_order_lines', [
            'inventory_item_id' => $inventoryItem->id,
            'description' => 'Picker test panel',
            'quantity' => 3,
        ]);
    }

    public function test_srf_selection_prefills_every_item_and_the_created_order_keeps_the_link(): void
    {
        $user = $this->userWithRbacRole();
        $inventoryItem = InventoryItem::factory()->create();
        $this->createSrfItem('SRF-9001', 'LED panel', 4, $inventoryItem->id);
        $this->createSrfItem('SRF-9001', 'Mounting frame', 2, $inventoryItem->id);

        $this->actingAs($user)
            ->get(route('admin.procurement.purchase-orders.create', ['srf_number' => 'SRF-9001']))
            ->assertSee('Linked SRF SRF-9001')
            ->assertSee('LED panel')
            ->assertSee('Mounting frame')
            ->assertSee('value="4"', false)
            ->assertSee('value="2"', false);

        $this->post(route('admin.procurement.purchase-orders.store'), [
            'srf_number' => 'SRF-9001',
            'supplier_name' => 'Example Supplier',
            'order_date' => '2026-12-21',
            'lines' => [
                ['description' => 'LED panel', 'quantity' => 4, 'uom' => 'PCS', 'unit_cost' => '1200.00'],
                ['description' => 'Mounting frame', 'quantity' => 2, 'uom' => 'PCS', 'unit_cost' => '500.00'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_orders', [
            'number' => 'PO-000001',
            'srf_number' => 'SRF-9001',
            'created_by' => $user->id,
        ]);
        $this->assertDatabaseCount('purchase_order_lines', 2);
        $this->assertDatabaseHas('purchase_order_lines', [
            'description' => 'LED panel',
            'quantity' => 4,
        ]);
        $this->assertDatabaseHas('purchase_order_lines', [
            'description' => 'Mounting frame',
            'quantity' => 2,
        ]);
    }

    public function test_order_show_displays_linked_srf_and_lines(): void
    {
        $user = $this->userWithRbacRole();
        $order = new PurchaseOrder([
            'supplier_name' => 'Example Supplier',
            'srf_number' => 'SRF-9002',
            'order_date' => '2026-12-21',
        ]);
        $order->number = 'PO-000002';
        $order->save();
        $order->lines()->save(new PurchaseOrderLine([
            'description' => 'LED panel',
            'quantity' => 3,
            'uom' => 'PCS',
            'unit_cost' => 1200,
        ]));

        $this->actingAs($user)
            ->get(route('admin.procurement.purchase-orders.show', $order))
            ->assertSee('SRF-9002')
            ->assertSee('LED panel')
            ->assertSee('Issue order');
    }

    private function createSrfItem(string $srfNumber, string $description, int $quantity, int $inventoryItemId): void
    {
        $item = new SrfRequisition([
            'srf_number' => $srfNumber,
            'sso_number' => 'SSO-'.$srfNumber,
            'project_name' => 'Test project',
            'item_model' => 'Model A',
            'item_description' => $description,
            'quantity' => $quantity,
            'uom' => 'PCS',
            'prepared_by' => 'Test user',
            'status' => 'approved',
        ]);
        $item->inventory_item_id = $inventoryItemId;
        $item->save();
    }
}
