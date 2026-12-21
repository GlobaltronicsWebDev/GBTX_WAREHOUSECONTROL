<?php

namespace Tests\Feature\Admin;

use App\Models\InventoryItem;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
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

    public function test_only_executives_and_it_admins_can_decide_purchase_requests(): void
    {
        $requester = User::factory()->create();
        $purchaseRequest = new PurchaseRequest(['purpose' => 'Approval authorization test']);
        $purchaseRequest->number = 'PR-TEST-001';
        $purchaseRequest->status = 'submitted';
        $purchaseRequest->requested_by = $requester->id;
        $purchaseRequest->saveOrFail();

        $requestUrl = route('admin.procurement.purchase-requests.decide', $purchaseRequest);
        $unauthorized = User::factory()->create();

        $this->actingAs($unauthorized)
            ->post(route('admin.procurement.purchase-requests.decide', $purchaseRequest), ['decision' => 'approved'])
            ->assertForbidden();
        $this->get(route('admin.procurement.purchase-requests.show', $purchaseRequest))
            ->assertDontSee($requestUrl, false);

        $this->assertDatabaseHas('purchase_requests', [
            'id' => $purchaseRequest->id,
            'status' => 'submitted',
        ]);

        $this->seed(RoleSeeder::class);
        $executive = User::factory()->create();
        $executive->roles()->attach(Role::where('slug', 'executive')->firstOrFail());

        $this->actingAs($executive)
            ->get(route('admin.procurement.purchase-requests.show', $purchaseRequest))
            ->assertSee($requestUrl, false);

        $this->actingAs($executive)
            ->post(route('admin.procurement.purchase-requests.decide', $purchaseRequest), ['decision' => 'approved'])
            ->assertRedirect(route('admin.procurement.purchase-requests.show', $purchaseRequest));

        $this->assertDatabaseHas('purchase_requests', [
            'id' => $purchaseRequest->id,
            'status' => 'approved',
            'decided_by' => $executive->id,
        ]);
    }
}
