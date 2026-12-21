<?php

namespace Tests\Feature\Admin;

use App\Models\InventoryItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseRequestControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_purchase_request_picker_displays_inventory_and_saves_the_selected_item(): void
    {
        $user = User::factory()->create();
        $inventoryItem = InventoryItem::factory()->create([
            'po_sku_number' => 'REQUEST-SKU-01',
            'item_description' => 'Request picker fixture',
        ]);

        $this->actingAs($user)
            ->get(route('admin.procurement.purchase-requests.create'))
            ->assertSee('Search product')
            ->assertSee('REQUEST-SKU-01')
            ->assertSee('Request picker fixture')
            ->assertSee('Add Product');

        $this->post(route('admin.procurement.purchase-requests.store'), [
            'purpose' => 'Purchase picker fixture',
            'lines' => [[
                'description' => 'Request picker fixture',
                'quantity' => 2,
                'uom' => 'PCS',
                'estimated_unit_cost' => '10.00',
                'inventory_item_id' => $inventoryItem->id,
            ]],
        ])->assertRedirect();

        $this->assertDatabaseHas('purchase_request_lines', [
            'inventory_item_id' => $inventoryItem->id,
            'description' => 'Request picker fixture',
            'quantity' => 2,
        ]);
    }
}
