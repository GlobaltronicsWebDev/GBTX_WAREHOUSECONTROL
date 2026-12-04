<?php

namespace Tests\Feature;

use App\Models\Assembly;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\WarehouseLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssemblyTest extends TestCase
{
    use RefreshDatabase;

    public function test_draft_does_not_move_stock_and_release_moves_it_once(): void
    {
        config(['assembly.enabled' => true]);
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create();
        $part = $this->item($warehouse, 'Part', 10);
        $finished = $this->item($warehouse, 'Finished item', 2);
        $this->actingAs($user)->post(route('admin.assemblies.store'), [
            'finished_inventory_item_id' => $finished->id,
            'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 3]],
        ])->assertRedirect();
        $assembly = Assembly::query()->firstOrFail();
        $this->assertSame(10, $part->fresh()->available_qty);
        $this->assertDatabaseCount('stock_transactions', 0);

        config(['audit.enabled' => true]);
        $this->post(route('admin.assemblies.release', $assembly))->assertRedirect(route('admin.assemblies.show', $assembly));

        $this->assertSame(7, $part->fresh()->available_qty);
        $this->assertSame(3, $finished->fresh()->available_qty);
        $this->assertSame('released', $assembly->fresh()->status);
        $this->assertDatabaseCount('stock_transactions', 2);
        $this->assertTrue(AuditLog::query()->where('subject_type', StockTransaction::class)->where('event', 'created')->where('actor_id', $user->id)->exists());
        $this->get(route('admin.assemblies.show', $assembly))
            ->assertSee('Unknown')
            ->assertSee('Stock In')
            ->assertSee('Stock Out');
        $assembly->refresh();
        $this->get(route('admin.stock-out.show', $assembly->stockOut))->assertSee('Assembly #'.$assembly->id);
        $this->get(route('admin.stock-in.show', $assembly->stockIn))->assertSee('Assembly #'.$assembly->id);
        $this->get(route('admin.inventory.movements', $part))->assertSee(route('admin.assemblies.show', $assembly));
        $this->get(route('admin.inventory.movements', $finished))->assertSee(route('admin.assemblies.show', $assembly));
        config(['assembly.enabled' => false]);
        $this->get(route('admin.stock-out.show', $assembly->stockOut))->assertSee('Assembly #'.$assembly->id)->assertDontSee('Standalone');
        $this->get(route('admin.stock-in.show', $assembly->stockIn))->assertSee('Assembly #'.$assembly->id);
        $this->get(route('admin.inventory.movements', $part))->assertSee('Assembly #'.$assembly->id)->assertDontSee('Standalone');
        config(['assembly.enabled' => true]);
        $this->from(route('admin.assemblies.show', $assembly))
            ->post(route('admin.assemblies.release', $assembly))->assertSessionHasErrors('assembly');
        $this->assertSame(7, $part->fresh()->available_qty);
        $this->assertDatabaseCount('stock_transactions', 2);
    }

    public function test_release_rolls_back_when_stock_is_insufficient(): void
    {
        config(['assembly.enabled' => true, 'audit.enabled' => true]);
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create();
        $part = $this->item($warehouse, 'Part', 2);
        $finished = $this->item($warehouse, 'Finished item', 0);
        $this->actingAs($user)->post(route('admin.assemblies.store'), [
            'finished_inventory_item_id' => $finished->id,
            'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 3]],
        ]);
        $assembly = Assembly::query()->firstOrFail();

        $this->from(route('admin.assemblies.show', $assembly))
            ->post(route('admin.assemblies.release', $assembly))
            ->assertSessionHasErrors('lines.0.quantity');

        $this->assertSame(2, $part->fresh()->available_qty);
        $this->assertSame(0, $finished->fresh()->available_qty);
        $this->assertSame('draft', $assembly->fresh()->status);
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertFalse(AuditLog::query()->where('subject_type', StockTransaction::class)->exists());
    }

    public function test_declared_source_must_be_a_stock_in_for_the_same_part(): void
    {
        config(['assembly.enabled' => true]);
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create();
        $part = $this->item($warehouse, 'Part', 10);
        $finished = $this->item($warehouse, 'Finished item', 0);
        $transaction = StockTransaction::query()->create([
            'type' => 'in', 'transaction_date' => '2026-12-01', 'reference_number' => 'SI-2026-000001',
        ]);
        $source = $transaction->lines()->create([
            'inventory_item_id' => $finished->id, 'product_name' => 'Finished item',
            'quantity' => 1, 'unit_of_measurement' => 'PCS', 'stock_before' => 0, 'stock_after' => 1,
        ]);

        $this->actingAs($user)->from(route('admin.assemblies.create'))
            ->post(route('admin.assemblies.store'), [
                'finished_inventory_item_id' => $finished->id,
                'quantity' => 1,
                'parts' => [['inventory_item_id' => $part->id, 'quantity' => 1, 'source_stock_transaction_line_id' => $source->id]],
            ])->assertSessionHasErrors('parts.0.source_stock_transaction_line_id');

        $this->assertDatabaseCount('assemblies', 0);
    }

    public function test_declared_source_is_linked_and_identified_as_unverified(): void
    {
        config(['assembly.enabled' => true]);
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create();
        $part = $this->item($warehouse, 'Part', 10);
        $finished = $this->item($warehouse, 'Finished item', 0);
        $transaction = StockTransaction::query()->create([
            'type' => 'in', 'transaction_date' => '2026-12-01', 'reference_number' => 'SI-2026-000001',
        ]);
        $source = $transaction->lines()->create([
            'inventory_item_id' => $part->id, 'product_name' => 'Part',
            'quantity' => 1, 'unit_of_measurement' => 'PCS', 'stock_before' => 0, 'stock_after' => 1,
        ]);

        $this->actingAs($user)->post(route('admin.assemblies.store'), [
            'finished_inventory_item_id' => $finished->id,
            'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 1, 'source_stock_transaction_line_id' => $source->id]],
        ])->assertRedirect();

        $this->get(route('admin.assemblies.show', Assembly::query()->firstOrFail()))
            ->assertSee('SI-2026-000001')
            ->assertSee('(declared)')
            ->assertSee('not validated batch allocations');
    }

    public function test_failed_finished_stock_in_rolls_back_part_stock_out(): void
    {
        config(['assembly.enabled' => true, 'audit.enabled' => true]);
        $warehouse = WarehouseLocation::factory()->create();
        $part = $this->item($warehouse, 'Part', 10);
        $finished = $this->item($warehouse, 'Finished item', 4294967295);
        $this->actingAs(User::factory()->create())->post(route('admin.assemblies.store'), [
            'finished_inventory_item_id' => $finished->id,
            'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 3]],
        ]);
        $assembly = Assembly::query()->firstOrFail();

        $this->from(route('admin.assemblies.show', $assembly))
            ->post(route('admin.assemblies.release', $assembly))
            ->assertSessionHasErrors('lines.0.quantity');

        $this->assertSame(10, $part->fresh()->available_qty);
        $this->assertSame(4294967295, $finished->fresh()->available_qty);
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertFalse(AuditLog::query()->where('subject_type', StockTransaction::class)->exists());
        $this->assertSame('draft', $assembly->fresh()->status);
    }

    public function test_old_part_rows_are_reindexed_after_validation_failure(): void
    {
        config(['assembly.enabled' => true]);
        $this->actingAs(User::factory()->create())
            ->withSession(['_old_input' => ['parts' => [0 => ['quantity' => 1], 2 => ['quantity' => 2]]]])
            ->get(route('admin.assemblies.create'))
            ->assertOk()
            ->assertSee('data-next-index="2"', false)
            ->assertSee('name="parts[1][quantity]"', false);
    }

    public function test_parts_remain_visible_after_draft_validation_fails(): void
    {
        config(['assembly.enabled' => true]);
        $warehouse = WarehouseLocation::factory()->create();
        $finished = $this->item($warehouse, 'Finished item', 0);
        $firstPart = $this->item($warehouse, 'First part', 10);
        $secondPart = $this->item($warehouse, 'Second part', 10);

        $this->actingAs(User::factory()->create())->from(route('admin.assemblies.create'))
            ->post(route('admin.assemblies.store'), [
                'finished_inventory_item_id' => $finished->id,
                'quantity' => 0,
                'parts' => [
                    ['inventory_item_id' => $firstPart->id, 'quantity' => 2],
                    ['inventory_item_id' => $secondPart->id, 'quantity' => 3],
                ],
            ])->assertSessionHasErrors('quantity');

        $this->get(route('admin.assemblies.create'))
            ->assertSee('First part (PCS)')
            ->assertSee('Second part (PCS)')
            ->assertSee('value="'.$finished->id.'" selected', false)
            ->assertSee('name="parts[0][quantity]" value="2"', false)
            ->assertSee('name="parts[1][quantity]" value="3"', false);
        $this->assertDatabaseCount('assemblies', 0);
    }

    public function test_item_search_data_does_not_inject_html_into_the_page(): void
    {
        config(['assembly.enabled' => true]);
        $warehouse = WarehouseLocation::factory()->create();
        $this->item($warehouse, '<script>alert(1)</script>', 1);

        $this->actingAs(User::factory()->create())
            ->get(route('admin.assemblies.create'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_assemblies_are_disabled_by_default(): void
    {
        config(['assembly.enabled' => false]);

        $this->actingAs(User::factory()->create())->get(route('admin.assemblies.index'))->assertNotFound();
    }

    private function item(WarehouseLocation $warehouse, string $name, int $quantity): InventoryItem
    {
        return InventoryItem::query()->create([
            'item_description' => $name, 'warehouse_location_id' => $warehouse->id,
            'unit_of_measurement' => 'PCS', 'available_qty' => $quantity,
            'on_hand' => $quantity, 'total_on_hand' => $quantity,
        ]);
    }
}
