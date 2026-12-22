<?php

namespace Tests\Feature\Admin;

use App\Models\InventoryItem;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RequisitionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_requisition_form_displays_inventory_search_for_authorized_users(): void
    {
        $user = $this->userWithRbacRole('PROJECTS');
        InventoryItem::factory()->create([
            'po_sku_number' => 'SRF-PICKER-01',
            'item_description' => 'Requisition picker fixture',
        ]);

        $this->actingAs($user)
            ->get(route('admin.procurement.requisitions.create'))
            ->assertSee('Search product')
            ->assertSee('SRF-PICKER-01')
            ->assertSee('Requisition picker fixture')
            ->assertSee('Add Product')
            ->assertSee('name="items[0][item_model]"', false);
    }
}
