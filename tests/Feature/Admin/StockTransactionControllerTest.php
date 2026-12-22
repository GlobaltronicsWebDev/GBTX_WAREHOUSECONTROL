<?php

namespace Tests\Feature\Admin;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\StockTransaction;
use App\Models\TransactionNotification;
use App\Models\User;
use App\Models\WarehouseLocation;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class StockTransactionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    #[TestWith(['in'])]
    #[TestWith(['out'])]
    public function test_stock_movement_notifies_warehouse_recipients_and_can_be_read_independently(string $type): void
    {
        $actor = User::factory()->create();
        $admin = User::factory()->create();
        $staff = User::factory()->create();
        $other = User::factory()->create();
        $adminRole = Role::factory()->create(['slug' => 'admin']);
        $admin->roles()->attach($adminRole);
        $actor->roles()->attach($adminRole);
        $staff->roles()->attach(Role::factory()->create(['slug' => 'warehouse-staff']));
        $warehouse = WarehouseLocation::factory()->create();
        $item = $this->inventoryItem($warehouse, ['item_description' => 'LED panel']);
        $branch = Branch::query()->create([
            'name' => $warehouse->name,
            'warehouse_location_id' => $warehouse->id,
        ]);
        $staff->branches()->sync([$branch->id]);
        $data = $type === 'in'
            ? [
                'transaction_date' => '2026-11-28', 'supplier_name' => 'Demo supplier', 'received_by' => 'Clerk',
                'lines' => [['inventory_item_id' => $item->id, 'quantity' => 3, 'unit_of_measurement' => 'PCS']],
            ]
            : $this->stockOutData($item, 3);
        config(['audit.enabled' => true]);

        $this->actingAs($actor)->post(route("admin.stock-{$type}.store"), $data)->assertRedirect();
        $transaction = StockTransaction::query()->firstOrFail();
        foreach ([$actor, $admin, $staff] as $recipient) {
            $this->assertDatabaseHas('transaction_notifications', [
                'user_id' => $recipient->id, 'actor_id' => $actor->id, 'type' => "stock_{$type}",
                'reference_id' => (string) $transaction->id, 'is_read' => false,
            ]);
        }
        $this->assertDatabaseCount('transaction_notifications', 3);
        $this->assertDatabaseMissing('transaction_notifications', ['user_id' => $other->id, 'type' => "stock_{$type}"]);
        $notification = TransactionNotification::query()->where('user_id', $staff->id)->where('type', "stock_{$type}")->firstOrFail();
        $expectedMessage = $type === 'in'
            ? 'LED panel: +3 PCS; available after: 13 PCS.'
            : 'LED panel: -3 PCS; available after: 7 PCS.';
        $this->actingAs($staff)->get(route("admin.stock-{$type}.show", $transaction))
            ->assertSee('Stock movement notifications')
            ->assertSee($transaction->reference_number)
            ->assertSee($expectedMessage)
            ->assertSee(route("admin.stock-{$type}.show", $transaction));
        $this->post(route('admin.notifications.read', $notification))->assertRedirect();
        $this->assertDatabaseHas('transaction_notifications', ['id' => $notification->id, 'is_read' => true]);
        $this->assertDatabaseHas('transaction_notifications', ['user_id' => $admin->id, 'type' => "stock_{$type}", 'is_read' => false]);
        $this->actingAs($other)->get(route("admin.stock-{$type}.show", $transaction))
            ->assertDontSee('Stock movement notifications');
    }

    public function test_stock_movement_forms_detect_the_item_location_for_inbound_and_outbound_stock(): void
    {
        $user = $this->userWithRbacRole();
        $warehouse = WarehouseLocation::factory()->create(['name' => 'Primary Warehouse']);
        $this->inventoryItem($warehouse, ['sub_location' => 'Rack A']);

        $this->actingAs($user)->get(route('admin.stock-in.create'))
            ->assertSee('Stock-in destination')
            ->assertSee('Primary Warehouse')
            ->assertSee('Rack A')
            ->assertSee('Warehouse Location');
        $this->get(route('admin.stock-out.create'))
            ->assertSee('Stock-out source')
            ->assertSee('Primary Warehouse')
            ->assertSee('Rack A')
            ->assertSee('Warehouse Location');
    }

    public function test_stock_in_saves_multiple_lines_and_increases_all_inventory_balances(): void
    {
        Storage::fake('local');
        $user = $this->userWithRbacRole();
        $warehouse = WarehouseLocation::factory()->create();
        $panel = $this->inventoryItem($warehouse, [
            'po_sku_number' => 'SKU-PANEL',
            'item_description' => 'LED panel',
            'sub_location' => 'Rack A',
            'on_hand' => 10,
            'total_on_hand' => 12,
            'available_qty' => 8,
        ]);
        $controller = $this->inventoryItem($warehouse, [
            'po_sku_number' => 'SKU-CONTROL',
            'item_description' => 'Controller',
            'on_hand' => 3,
            'total_on_hand' => 3,
            'available_qty' => 3,
            'unit_of_measurement' => 'BOX',
        ]);

        $response = $this->actingAs($user)->post(route('admin.stock-in.store'), [
            'transaction_date' => '2026-11-28',
            'purchase_order_number' => 'PO-928',
            'supplier_name' => 'Example Supplier',
            'received_by' => 'Warehouse Clerk',
            'lines' => [
                ['inventory_item_id' => $panel->id, 'quantity' => 5, 'unit_of_measurement' => 'PCS'],
                ['inventory_item_id' => $controller->id, 'quantity' => 2, 'unit_of_measurement' => 'BOX'],
            ],
            'attachment' => UploadedFile::fake()->create('delivery.pdf', 100, 'application/pdf'),
        ]);

        $transaction = StockTransaction::query()->firstOrFail();
        $response->assertRedirect(route('admin.stock-in.show', $transaction));

        $this->assertDatabaseHas('stock_transactions', [
            'id' => $transaction->id,
            'reference_number' => 'SI-2026-000001',
            'purchase_order_number' => 'PO-928',
            'supplier_name' => 'Example Supplier',
            'received_by' => 'Warehouse Clerk',
            'created_by' => $user->id,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $panel->id,
            'on_hand' => 15,
            'total_on_hand' => 17,
            'available_qty' => 13,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $controller->id,
            'on_hand' => 5,
            'total_on_hand' => 5,
            'available_qty' => 5,
        ]);
        $this->assertDatabaseHas('stock_transaction_lines', [
            'stock_transaction_id' => $transaction->id,
            'product_sku' => 'SKU-PANEL',
            'product_name' => 'LED panel',
            'warehouse_location_id' => $warehouse->id,
            'warehouse_location_name' => $warehouse->name.' / Rack A',
            'quantity' => 5,
            'unit_of_measurement' => 'PCS',
            'stock_before' => 8,
            'stock_after' => 13,
        ]);
        $this->assertDatabaseHas('transaction_notifications', [
            'user_id' => $user->id, 'type' => 'stock_in',
            'message' => '2 products recorded. View the transaction for quantities and stock balances.',
        ]);
        $this->assertTrue(Storage::disk('local')->exists($transaction->attachment_path));
        $this->get(route('admin.stock-in.show', $transaction))
            ->assertSee('Source Details')
            ->assertSee('Example Supplier')
            ->assertSee('PO-928')
            ->assertSee('Destination Location')
            ->assertSee($warehouse->name.' / Rack A')
            ->assertSee('Download transaction attachment')
            ->assertSee(route('admin.stock-in.attachment', $transaction));
        $this->get(route('admin.inventory.movements', $panel))
            ->assertSee($transaction->reference_number)
            ->assertSee('Example Supplier')
            ->assertSee('5 PCS')
            ->assertSee(route('admin.stock-in.show', $transaction));
    }

    public function test_stock_in_source_details_show_when_optional_fields_are_not_provided(): void
    {
        $user = $this->userWithRbacRole();
        $transaction = StockTransaction::query()->create([
            'reference_number' => 'SI-2026-000001',
            'type' => 'in',
            'transaction_date' => '2026-11-28',
            'supplier_name' => 'Example Supplier',
            'received_by' => 'Warehouse Clerk',
            'created_by' => $user->id,
        ]);

        $this->actingAs($user)->get(route('admin.stock-in.show', $transaction))
            ->assertSee('Source Details')
            ->assertSee('Example Supplier')
            ->assertSee('Not provided')
            ->assertDontSee('Download transaction attachment');
    }

    public function test_stock_out_deducts_all_balances_and_records_both_handlers(): void
    {
        $user = $this->userWithRbacRole();
        $warehouse = WarehouseLocation::factory()->create();
        $item = $this->inventoryItem($warehouse, [
            'sub_location' => 'Dispatch Shelf',
            'on_hand' => 12,
            'total_on_hand' => 14,
            'available_qty' => 10,
        ]);

        $response = $this->actingAs($user)->post(route('admin.stock-out.store'), $this->stockOutData($item, 4));

        $transaction = StockTransaction::query()->firstOrFail();
        $response->assertRedirect(route('admin.stock-out.show', $transaction));

        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'on_hand' => 8,
            'total_on_hand' => 10,
            'available_qty' => 6,
        ]);
        $this->assertDatabaseHas('stock_transactions', [
            'id' => $transaction->id,
            'type' => 'out',
            'request_number' => 'REQ-100',
            'department_customer' => 'Assembly',
            'released_by' => 'Warehouse Clerk',
            'received_by' => 'Line Supervisor',
        ]);
        $this->assertDatabaseHas('stock_transaction_lines', [
            'stock_transaction_id' => $transaction->id,
            'warehouse_location_id' => $warehouse->id,
            'warehouse_location_name' => $warehouse->name.' / Dispatch Shelf',
            'quantity' => 4,
            'stock_before' => 10,
            'stock_after' => 6,
        ]);
        $this->get(route('admin.stock-out.show', $transaction))
            ->assertSee('Source')
            ->assertSee('Source Location')
            ->assertSee($warehouse->name.' / Dispatch Shelf')
            ->assertSee('Standalone');
        $this->get(route('admin.inventory.movements', $item))
            ->assertSee($transaction->reference_number)
            ->assertSee('Standalone')
            ->assertSee('4 PCS')
            ->assertSee(route('admin.stock-out.show', $transaction));
    }

    public function test_reference_sequence_is_shared_and_failed_transactions_do_not_consume_a_number(): void
    {
        $user = $this->userWithRbacRole();
        $item = $this->inventoryItem(WarehouseLocation::factory()->create());
        $stockIn = [
            'transaction_date' => '2026-11-28',
            'supplier_name' => 'Example Supplier',
            'received_by' => 'Warehouse Clerk',
            'lines' => [
                ['inventory_item_id' => $item->id, 'quantity' => 1, 'unit_of_measurement' => 'PCS'],
            ],
        ];

        $this->actingAs($user)->post(route('admin.stock-in.store'), $stockIn)->assertRedirect();
        $this->actingAs($user)->post(route('admin.stock-out.store'), $this->stockOutData($item, 100))
            ->assertSessionHasErrors('lines.0.quantity');
        $stockOut = $this->stockOutData($item, 1);
        $stockOut['transaction_date'] = '2027-01-01';
        $this->actingAs($user)->post(route('admin.stock-out.store'), $stockOut)->assertRedirect();

        $this->assertSame(
            ['SI-2026-000001', 'SO-2027-000002'],
            StockTransaction::query()->orderBy('id')->pluck('reference_number')->all(),
        );
    }

    public function test_sequence_starts_after_highest_existing_reference_number(): void
    {
        $migration = require database_path('migrations/2026_12_04_152740_create_stock_transaction_sequences_table.php');
        $migration->down();
        $user = $this->userWithRbacRole();
        $item = $this->inventoryItem(WarehouseLocation::factory()->create());
        StockTransaction::query()->create([
            'type' => 'out',
            'transaction_date' => '2025-01-01',
            'reference_number' => 'SO-2025-000042',
            'created_by' => $user->id,
        ]);
        StockTransaction::query()->create([
            'type' => 'in',
            'transaction_date' => '2026-01-01',
            'reference_number' => 'SI-2026-000003',
            'created_by' => $user->id,
        ]);
        $migration->up();

        $this->actingAs($user)->post(route('admin.stock-out.store'), $this->stockOutData($item, 1))
            ->assertRedirect();

        $this->assertDatabaseHas('stock_transactions', ['reference_number' => 'SO-2026-000043']);
    }

    public function test_sequence_migration_rejects_unrecognized_existing_reference(): void
    {
        $migration = require database_path('migrations/2026_12_04_152740_create_stock_transaction_sequences_table.php');
        $migration->down();
        $transaction = StockTransaction::query()->create([
            'type' => 'in',
            'transaction_date' => '2026-01-01',
            'reference_number' => 'UNKNOWN-42',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("transaction {$transaction->id} has an invalid reference number");

        $migration->up();
    }

    public function test_stock_in_ignores_forged_type_and_server_controlled_fields(): void
    {
        $user = $this->userWithRbacRole();
        $otherUser = User::factory()->create();
        $item = $this->inventoryItem(WarehouseLocation::factory()->create());

        $this->actingAs($user)->post(route('admin.stock-in.store'), [
            'type' => 'out',
            'created_by' => $otherUser->id,
            'reference_number' => 'FORGED',
            'department_customer' => 'Forged department',
            'transaction_date' => '2026-11-28',
            'supplier_name' => 'Example Supplier',
            'received_by' => 'Warehouse Clerk',
            'lines' => [
                ['inventory_item_id' => $item->id, 'quantity' => 1, 'unit_of_measurement' => 'PCS'],
            ],
        ])->assertRedirect();

        $this->assertDatabaseHas('stock_transactions', [
            'type' => 'in',
            'reference_number' => 'SI-2026-000001',
            'created_by' => $user->id,
            'department_customer' => null,
        ]);
        $this->assertSame(11, (int) $item->fresh()->available_qty);
    }

    public function test_stock_transaction_rejects_unexpected_line_fields_without_writing(): void
    {
        $user = $this->userWithRbacRole();
        $item = $this->inventoryItem(WarehouseLocation::factory()->create());
        $data = $this->stockOutData($item, 1);
        $data['lines'][0]['stock_after'] = 999;

        $this->actingAs($user)->post(route('admin.stock-out.store'), $data)
            ->assertSessionHasErrors('lines.0');

        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertSame(10, (int) $item->fresh()->available_qty);
    }

    public function test_stock_pages_escape_untrusted_transaction_content(): void
    {
        $user = $this->userWithRbacRole();
        $payload = '<script>alert(1)</script>';
        $transaction = StockTransaction::query()->create([
            'type' => 'in',
            'transaction_date' => '2026-11-28',
            'reference_number' => $payload,
            'supplier_name' => $payload,
            'received_by' => $payload,
            'remarks' => $payload,
            'created_by' => $user->id,
        ]);

        foreach ([
            route('admin.stock-in.show', $transaction),
            route('admin.stock-in.index'),
        ] as $url) {
            $this->actingAs($user)->get($url)
                ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
                ->assertDontSee($payload, false);
        }
    }

    public function test_stock_out_rejects_quantity_above_available_stock_without_partial_changes(): void
    {
        $user = $this->userWithRbacRole();
        $warehouse = WarehouseLocation::factory()->create();
        $firstItem = $this->inventoryItem($warehouse, [
            'item_description' => 'First item',
            'on_hand' => 10,
            'total_on_hand' => 10,
            'available_qty' => 10,
        ]);
        $item = $this->inventoryItem($warehouse, [
            'item_description' => 'Second item',
            'on_hand' => 5,
            'total_on_hand' => 5,
            'available_qty' => 5,
        ]);
        $data = $this->stockOutData($firstItem, 2);
        $data['lines'][] = [
            'inventory_item_id' => $item->id,
            'quantity' => 6,
            'unit_of_measurement' => $item->unit_of_measurement,
        ];

        $this->actingAs($user)
            ->from(route('admin.stock-out.create'))
            ->post(route('admin.stock-out.store'), $data)
            ->assertRedirect(route('admin.stock-out.create'))
            ->assertSessionHasErrors('lines.1.quantity');
        $this->assertSame(
            'The requested quantity exceeds the available stock (5).',
            session('errors')->getBag('default')->first('lines.1.quantity'),
        );
        $this->get(route('admin.stock-out.create'))
            ->assertSee('First item')
            ->assertSee('Second item')
            ->assertSee('name="lines[0][quantity]" value="2"', false)
            ->assertSee('name="lines[1][quantity]" value="6"', false)
            ->assertSee('name="lines[1][unit_of_measurement]" value="PCS"', false);

        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertDatabaseCount('stock_transaction_lines', 0);
        $this->assertDatabaseCount('transaction_notifications', 0);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $firstItem->id,
            'on_hand' => 10,
            'total_on_hand' => 10,
            'available_qty' => 10,
        ]);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'on_hand' => 5,
            'total_on_hand' => 5,
            'available_qty' => 5,
        ]);
    }

    public function test_stock_transactions_reject_zero_quantity(): void
    {
        $user = $this->userWithRbacRole();
        $warehouse = WarehouseLocation::factory()->create();
        $item = $this->inventoryItem($warehouse);
        $data = $this->stockOutData($item, 0);

        $this->actingAs($user)
            ->from(route('admin.stock-out.create'))
            ->post(route('admin.stock-out.store'), $data)
            ->assertRedirect(route('admin.stock-out.create'))
            ->assertSessionHasErrors('lines.0.quantity');

        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'available_qty' => 10,
        ]);
    }

    public function test_restored_stock_line_escapes_product_names(): void
    {
        $user = $this->userWithRbacRole();
        $warehouse = WarehouseLocation::factory()->create();
        $name = 'Panel </template><script>alert(1)</script>';
        $item = $this->inventoryItem($warehouse, ['item_description' => $name]);

        $this->actingAs($user)
            ->from(route('admin.stock-out.create'))
            ->post(route('admin.stock-out.store'), $this->stockOutData($item, 0))
            ->assertSessionHasErrors('lines.0.quantity');
        $this->get(route('admin.stock-out.create'))
            ->assertSee($name)
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_stock_transaction_rejects_a_unit_that_differs_from_the_inventory_item(): void
    {
        $user = $this->userWithRbacRole();
        $warehouse = WarehouseLocation::factory()->create();
        $item = $this->inventoryItem($warehouse, ['unit_of_measurement' => 'PCS']);
        $data = [
            'transaction_date' => '2026-11-28',
            'supplier_name' => 'Example Supplier',
            'received_by' => 'Warehouse Clerk',
            'lines' => [
                ['inventory_item_id' => $item->id, 'quantity' => 2, 'unit_of_measurement' => 'BOX'],
            ],
        ];

        $this->actingAs($user)
            ->from(route('admin.stock-in.create'))
            ->post(route('admin.stock-in.store'), $data)
            ->assertRedirect(route('admin.stock-in.create'))
            ->assertSessionHasErrors('lines.0.unit_of_measurement');

        $this->assertSame(
            'Use the unit of measurement configured for this inventory item.',
            session('errors')->getBag('default')->first('lines.0.unit_of_measurement'),
        );
        $this->get(route('admin.stock-in.create'))
            ->assertSee('name="lines[0][inventory_item_id]" value="'.$item->id.'"', false)
            ->assertSee('name="lines[0][quantity]" value="2"', false)
            ->assertSee('name="lines[0][unit_of_measurement]" value="BOX"', false)
            ->assertSee('Example Supplier');
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'on_hand' => 10,
            'total_on_hand' => 10,
            'available_qty' => 10,
        ]);
    }

    public function test_stock_in_rejects_a_balance_that_would_exceed_the_supported_quantity_range(): void
    {
        $user = $this->userWithRbacRole();
        $warehouse = WarehouseLocation::factory()->create();
        $item = $this->inventoryItem($warehouse, [
            'on_hand' => 4294967295,
            'total_on_hand' => 4294967295,
            'available_qty' => 4294967295,
        ]);
        $data = [
            'transaction_date' => '2026-11-28',
            'supplier_name' => 'Example Supplier',
            'received_by' => 'Warehouse Clerk',
            'lines' => [
                ['inventory_item_id' => $item->id, 'quantity' => 1, 'unit_of_measurement' => 'PCS'],
            ],
        ];

        $this->actingAs($user)
            ->from(route('admin.stock-in.create'))
            ->post(route('admin.stock-in.store'), $data)
            ->assertRedirect(route('admin.stock-in.create'))
            ->assertSessionHasErrors('lines.0.quantity');

        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertDatabaseHas('inventory_items', [
            'id' => $item->id,
            'on_hand' => 4294967295,
            'total_on_hand' => 4294967295,
            'available_qty' => 4294967295,
        ]);
    }

    public function test_stock_out_report_exposes_print_and_export_actions(): void
    {
        $user = $this->userWithRbacRole();
        $transaction = StockTransaction::query()->create([
            'reference_number' => 'SO-2026-000001',
            'type' => 'out',
            'transaction_date' => '2026-11-28',
            'department_customer' => 'Assembly',
            'released_by' => 'Warehouse Clerk',
            'received_by' => 'Line Supervisor',
            'created_by' => $user->id,
        ]);
        $transaction->lines()->create([
            'product_sku' => 'SKU-01',
            'product_name' => 'Sample inventory item',
            'warehouse_location_name' => 'Main Warehouse',
            'quantity' => 2,
            'unit_of_measurement' => 'PCS',
            'stock_before' => 10,
            'stock_after' => 8,
        ]);

        $this->actingAs($user)->get(route('admin.stock-out.index'))
            ->assertSee('Stock Out Management')
            ->assertSee('Print Report')
            ->assertSee('Export CSV')
            ->assertSee('SO-2026-')
            ->assertSee('Warehouse Clerk');
    }

    public function test_stock_in_report_export_includes_each_product_and_escapes_spreadsheet_formulas(): void
    {
        $user = $this->userWithRbacRole();
        $transaction = StockTransaction::query()->create([
            'reference_number' => 'SI-2026-000001',
            'type' => 'in',
            'transaction_date' => '2026-11-28',
            'supplier_name' => '=HYPERLINK("https://example.test")',
            'received_by' => 'Warehouse Clerk',
            'created_by' => $user->id,
        ]);
        $transaction->lines()->create([
            'product_sku' => 'SKU-42',
            'product_name' => 'Panel',
            'warehouse_location_name' => 'Main Warehouse',
            'quantity' => 3,
            'unit_of_measurement' => 'PCS',
            'stock_before' => 4,
            'stock_after' => 7,
        ]);

        $report = $this->actingAs($user)->get(route('admin.stock-in.export'));
        $report->assertOk();
        $csv = $report->streamedContent();
        $this->assertStringContainsString('Reference Number', $csv);
        $this->assertStringContainsString('SKU-42', $csv);
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(',"=HYPERLINK', $csv);
    }

    public function test_guests_cannot_open_stock_transaction_form(): void
    {
        $this->get(route('admin.stock-in.create'))->assertRedirect(route('login'));
    }

    public function test_guests_cannot_submit_stock_transactions(): void
    {
        $this->post(route('admin.stock-in.store'), [])->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function inventoryItem(WarehouseLocation $warehouse, array $attributes = []): InventoryItem
    {
        return InventoryItem::query()->create(array_merge([
            'tag_number' => 'TAG-01',
            'po_sku_number' => 'SKU-01',
            'item_description' => 'Sample inventory item',
            'warehouse_location_id' => $warehouse->id,
            'location' => $warehouse->name,
            'unit_of_measurement' => 'PCS',
            'on_hand' => 10,
            'total_on_hand' => 10,
            'available_qty' => 10,
        ], $attributes));
    }

    /**
     * @return array<string, mixed>
     */
    private function stockOutData(InventoryItem $item, int $quantity): array
    {
        return [
            'transaction_date' => '2026-11-28',
            'request_number' => 'REQ-100',
            'department_customer' => 'Assembly',
            'released_by' => 'Warehouse Clerk',
            'received_by' => 'Line Supervisor',
            'remarks' => 'Production issue',
            'lines' => [
                ['inventory_item_id' => $item->id, 'quantity' => $quantity, 'unit_of_measurement' => $item->unit_of_measurement],
            ],
        ];
    }
}
