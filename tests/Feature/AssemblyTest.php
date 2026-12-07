<?php

namespace Tests\Feature;

use App\Models\Assembly;
use App\Models\AssemblyPart;
use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\StockTransaction;
use App\Models\TransactionNotification;
use App\Models\User;
use App\Models\WarehouseLocation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Helpers\DatabaseHelper;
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
        $this->assertDatabaseCount('transaction_notifications', 0);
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
        $this->assertDatabaseCount('transaction_notifications', 0);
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

    public function test_a_named_draft_can_be_edited_without_moving_stock_and_changes_are_audited(): void
    {
        config(['assembly.enabled' => true]);
        $user = User::factory()->create();
        $warehouse = WarehouseLocation::factory()->create();
        $finished = $this->item($warehouse, 'Finished', 0);
        $first = $this->item($warehouse, 'First', 10);
        $removed = $this->item($warehouse, 'Removed', 10);
        $added = $this->item($warehouse, 'Added', 10);
        $this->actingAs($user)->post(route('admin.assemblies.store'), [
            'name' => 'Original', 'finished_inventory_item_id' => $finished->id, 'quantity' => 1,
            'parts' => [['inventory_item_id' => $first->id, 'quantity' => 1], ['inventory_item_id' => $removed->id, 'quantity' => 1]],
        ])->assertRedirect();
        $assembly = Assembly::query()->firstOrFail();
        $firstPartId = $assembly->parts()->where('inventory_item_id', $first->id)->firstOrFail()->id;
        $this->get(route('admin.assemblies.edit', $assembly))->assertSee('Original')->assertSee('First (PCS)');
        config(['audit.enabled' => true]);

        $this->put(route('admin.assemblies.update', $assembly), [
            'name' => 'Renamed assembly', 'finished_inventory_item_id' => $finished->id, 'quantity' => 2,
            'parts' => [['inventory_item_id' => $first->id, 'quantity' => 3], ['inventory_item_id' => $added->id, 'quantity' => 2]],
        ])->assertRedirect(route('admin.assemblies.show', $assembly));

        $this->assertSame('Renamed assembly', $assembly->fresh()->name);
        $this->assertDatabaseHas('assembly_parts', ['id' => $firstPartId, 'quantity' => 3]);
        $this->assertDatabaseMissing('assembly_parts', ['assembly_id' => $assembly->id, 'inventory_item_id' => $removed->id]);
        $this->assertDatabaseHas('assembly_parts', ['assembly_id' => $assembly->id, 'inventory_item_id' => $added->id, 'quantity' => 2]);
        $this->assertDatabaseHas('audit_logs', ['subject_type' => Assembly::class, 'subject_id' => $assembly->id, 'event' => 'updated']);
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertSame(10, $first->fresh()->available_qty);
        $this->get(route('admin.assemblies.index'))->assertSee('Renamed assembly');
    }

    public function test_released_assembly_cannot_be_edited_and_failed_release_sends_no_notification(): void
    {
        config(['assembly.enabled' => true]);
        $warehouse = WarehouseLocation::factory()->create();
        $finished = $this->item($warehouse, 'Finished', 0);
        $part = $this->item($warehouse, 'Part', 2);
        $this->actingAs(User::factory()->create())->post(route('admin.assemblies.store'), [
            'name' => 'Locked', 'finished_inventory_item_id' => $finished->id, 'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 3]],
        ]);
        $assembly = Assembly::query()->firstOrFail();
        $this->post(route('admin.assemblies.release', $assembly))->assertSessionHasErrors();
        $this->assertDatabaseCount('transaction_notifications', 0);

        $this->put(route('admin.assemblies.update', $assembly), [
            'name' => 'Locked', 'finished_inventory_item_id' => $finished->id, 'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 1]],
        ])->assertRedirect();
        $this->post(route('admin.assemblies.release', $assembly))->assertRedirect();

        $this->get(route('admin.assemblies.edit', $assembly))->assertForbidden();
        $this->put(route('admin.assemblies.update', $assembly), [
            'name' => 'Changed', 'finished_inventory_item_id' => $finished->id, 'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 1]],
        ])->assertForbidden();
        $this->assertSame('Locked', $assembly->fresh()->name);
        $this->assertSame(1, $part->fresh()->available_qty);
    }

    public function test_invalid_part_in_draft_edit_preserves_the_original_assembly(): void
    {
        config(['assembly.enabled' => true]);
        $warehouse = WarehouseLocation::factory()->create();
        $finished = $this->item($warehouse, 'Finished', 0);
        $part = $this->item($warehouse, 'Part', 2);
        $this->actingAs(User::factory()->create())->post(route('admin.assemblies.store'), [
            'name' => 'Original', 'finished_inventory_item_id' => $finished->id, 'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 1]],
        ]);
        $assembly = Assembly::query()->firstOrFail();

        $this->from(route('admin.assemblies.edit', $assembly))->put(route('admin.assemblies.update', $assembly), [
            'name' => 'Changed', 'finished_inventory_item_id' => $finished->id, 'quantity' => 2,
            'parts' => [['inventory_item_id' => $finished->id, 'quantity' => 1]],
        ])->assertSessionHasErrors('parts.0.inventory_item_id');

        $this->assertSame('Original', $assembly->fresh()->name);
        $this->assertDatabaseHas('assembly_parts', ['assembly_id' => $assembly->id, 'inventory_item_id' => $part->id, 'quantity' => 1]);
        $this->get(route('admin.assemblies.edit', $assembly))->assertSee('Changed')->assertSee('Finished (PCS)');
    }

    public function test_release_notifies_selected_users_and_provides_stock_report_and_pdf(): void
    {
        config(['assembly.enabled' => true]);
        $actor = User::factory()->create();
        $admin = User::factory()->create();
        $staff = User::factory()->create();
        $other = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'it-admin']));
        $staff->roles()->attach(Role::factory()->create(['slug' => 'warehouse-staff']));
        $warehouse = WarehouseLocation::factory()->create();
        $finished = $this->item($warehouse, 'Finished', 2);
        $part = $this->item($warehouse, 'Part', 10);
        $this->actingAs($actor)->post(route('admin.assemblies.store'), [
            'name' => 'Kit', 'finished_inventory_item_id' => $finished->id, 'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 3]],
        ]);
        $assembly = Assembly::query()->firstOrFail();
        $this->get(route('admin.assemblies.pdf', $assembly))->assertNotFound();

        $this->post(route('admin.assemblies.release', $assembly))->assertRedirect();

        foreach ([$actor, $admin, $staff] as $recipient) {
            $this->assertDatabaseHas('transaction_notifications', [
                'user_id' => $recipient->id, 'type' => 'assembly_released', 'reference_id' => (string) $assembly->id,
            ]);
            $this->assertDatabaseHas('transaction_notifications', [
                'user_id' => $recipient->id, 'type' => 'stock_in', 'reference_id' => (string) $assembly->fresh()->stock_in_id,
            ]);
            $this->assertDatabaseHas('transaction_notifications', [
                'user_id' => $recipient->id, 'type' => 'stock_out', 'reference_id' => (string) $assembly->fresh()->stock_out_id,
            ]);
        }
        $this->assertDatabaseMissing('transaction_notifications', ['user_id' => $other->id, 'type' => 'assembly_released']);
        $part->update(['available_qty' => 11, 'on_hand' => 11, 'total_on_hand' => 11]);
        $this->actingAs($staff)->get(route('admin.assemblies.show', $assembly))
            ->assertSee('Assembly notifications')
            ->assertSee('stock after release: 3')
            ->assertSeeInOrder(['Part (PCS)', '-3', '10', '7', '11'])
            ->assertSee('View PDF');
        $response = $this->get(route('admin.assemblies.pdf', $assembly));
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->view('admin.assemblies.pdf', [
            'assembly' => $assembly->fresh()->load(['stockIn.lines.inventoryItem', 'stockOut.lines.inventoryItem']),
        ])->assertSeeInOrder(['Part (PCS)', '-3', '10', '7', '11']);
        $notification = TransactionNotification::query()->where('user_id', $staff->id)->where('type', 'assembly_released')->firstOrFail();
        $this->post(route('admin.notifications.read', $notification))->assertRedirect();
        $this->assertDatabaseHas('transaction_notifications', ['user_id' => $staff->id, 'is_read' => true]);
        $this->assertDatabaseHas('transaction_notifications', ['user_id' => $admin->id, 'is_read' => false]);
    }

    public function test_assemblies_are_disabled_by_default(): void
    {
        config(['assembly.enabled' => false]);

        $this->actingAs(User::factory()->create())->get(route('admin.assemblies.index'))->assertNotFound();
    }

    public function test_admin_can_delete_selected_drafts_and_audit_each_record_without_moving_stock(): void
    {
        config(['assembly.enabled' => true]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'admin']));
        $warehouse = WarehouseLocation::factory()->create();
        $finished = $this->item($warehouse, 'Finished', 2);
        $part = $this->item($warehouse, 'Part', 10);
        $this->actingAs($admin);
        foreach (['First', 'Second', 'Kept'] as $name) {
            $this->post(route('admin.assemblies.store'), [
                'name' => $name, 'finished_inventory_item_id' => $finished->id, 'quantity' => 1,
                'parts' => [['inventory_item_id' => $part->id, 'quantity' => 1]],
            ])->assertRedirect();
        }
        $assemblies = Assembly::query()->orderBy('id')->get();
        $firstPartId = $assemblies[0]->parts()->firstOrFail()->id;
        config(['audit.enabled' => true]);

        $this->from(route('admin.assemblies.index'))
            ->delete(route('admin.assemblies.destroy-selected'), [
                'page' => 1, 'assemblies' => [$assemblies[0]->id, $assemblies[1]->id],
            ])->assertRedirect(route('admin.assemblies.index'))
            ->assertSessionHas('status', 'Deleted 2 selected draft assemblies.');

        $this->assertDatabaseMissing('assemblies', ['id' => $assemblies[0]->id]);
        $this->assertDatabaseMissing('assembly_parts', ['id' => $firstPartId]);
        $this->assertDatabaseHas('assemblies', ['id' => $assemblies[2]->id]);
        $this->assertDatabaseHas('audit_logs', ['subject_type' => Assembly::class, 'subject_id' => $assemblies[0]->id, 'event' => 'deleted', 'actor_id' => $admin->id]);
        $this->assertDatabaseHas('audit_logs', ['subject_type' => AssemblyPart::class, 'subject_id' => $firstPartId, 'event' => 'deleted', 'actor_id' => $admin->id]);
        $this->assertDatabaseCount('stock_transactions', 0);
        $this->assertSame(10, $part->fresh()->available_qty);
        $this->assertSame(2, $finished->fresh()->available_qty);
    }

    public function test_selection_containing_a_released_assembly_deletes_nothing(): void
    {
        config(['assembly.enabled' => true]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'admin']));
        $warehouse = WarehouseLocation::factory()->create();
        $finished = $this->item($warehouse, 'Finished', 2);
        $part = $this->item($warehouse, 'Part', 10);
        $this->actingAs($admin);
        for ($i = 0; $i < 2; $i++) {
            $this->post(route('admin.assemblies.store'), [
                'finished_inventory_item_id' => $finished->id, 'quantity' => 1,
                'parts' => [['inventory_item_id' => $part->id, 'quantity' => 1]],
            ]);
        }
        [$draft, $released] = Assembly::query()->orderBy('id')->get()->all();
        $this->post(route('admin.assemblies.release', $released))->assertRedirect();
        $this->get(route('admin.assemblies.index'))
            ->assertSee('name="assemblies[]" value="'.$draft->id.'"', false)
            ->assertDontSee('name="assemblies[]" value="'.$released->id.'"', false);

        $this->from(route('admin.assemblies.index'))
            ->delete(route('admin.assemblies.destroy-selected'), [
                'page' => 1, 'assemblies' => [$draft->id, $released->id],
            ])->assertSessionHasErrors('assemblies');

        $this->assertDatabaseHas('assemblies', ['id' => $draft->id, 'status' => 'draft']);
        $this->assertDatabaseHas('assemblies', ['id' => $released->id, 'status' => 'released']);
        $this->assertDatabaseCount('stock_transactions', 2);
        $this->assertSame(9, $part->fresh()->available_qty);
        $this->assertSame(3, $finished->fresh()->available_qty);
    }

    public function test_non_admin_and_disabled_feature_cannot_delete_assemblies(): void
    {
        config(['assembly.enabled' => true]);
        $this->actingAs(User::factory()->create())
            ->get(route('admin.assemblies.index'))
            ->assertDontSee('id="delete-selected-assemblies"', false);
        $this
            ->delete(route('admin.assemblies.destroy-selected'), ['assemblies' => [1], 'page' => 1])
            ->assertForbidden();

        config(['assembly.enabled' => false]);
        $this->delete(route('admin.assemblies.destroy-selected'), ['assemblies' => [1], 'page' => 1])->assertNotFound();
    }

    public function test_assembly_deletion_rejects_an_item_outside_the_current_page(): void
    {
        config(['assembly.enabled' => true]);
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'admin']));
        $warehouse = WarehouseLocation::factory()->create();
        $finished = $this->item($warehouse, 'Finished', 0);
        for ($i = 0; $i < 26; $i++) {
            Assembly::query()->create(['finished_inventory_item_id' => $finished->id, 'quantity' => 1, 'created_by' => $admin->id]);
        }
        $first = Assembly::query()->oldest('id')->firstOrFail();
        $latest = Assembly::query()->latest('id')->firstOrFail();

        $this->actingAs($admin)->from(route('admin.assemblies.index'))
            ->delete(route('admin.assemblies.destroy-selected'), [
                'page' => 1, 'assemblies' => [$first->id, $latest->id],
            ])->assertSessionHasErrors('assemblies');

        $this->assertDatabaseCount('assemblies', 26);
    }

    public function test_deletion_requires_authentication_and_a_nonempty_distinct_selection(): void
    {
        config(['assembly.enabled' => true]);
        $this->delete(route('admin.assemblies.destroy-selected'))->assertRedirect(route('login'));
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'admin']));

        $this->actingAs($admin)->from(route('admin.assemblies.index'))
            ->delete(route('admin.assemblies.destroy-selected'), ['page' => 1, 'assemblies' => []])
            ->assertSessionHasErrors('assemblies');
        $this->delete(route('admin.assemblies.destroy-selected'), ['page' => 1, 'assemblies' => [1, 1]])
            ->assertSessionHasErrors('assemblies.0');
    }

    public function test_deconstruction_reverses_stock_transactions_and_notifies_users(): void
    {
        config(['assembly.enabled' => true, 'audit.enabled' => true]);
        $admin = User::factory()->create();
        $adminRole = Role::factory()->create(['slug' => 'admin']);
        $admin->roles()->attach($adminRole);
        $warehouse = WarehouseLocation::factory()->create();
        $part = $this->item($warehouse, 'Part', 10);
        $finished = $this->item($warehouse, 'Finished item', 2);

        // Create and release assembly
        $this->actingAs($admin)->post(route('admin.assemblies.store'), [
            'finished_inventory_item_id' => $finished->id,
            'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 3]],
        ])->assertRedirect();
        $assembly = Assembly::query()->firstOrFail();

        $this->post(route('admin.assemblies.release', $assembly))->assertRedirect();

        $this->assertSame(7, $part->fresh()->available_qty);
        $this->assertSame(3, $finished->fresh()->available_qty);
        $this->assertSame('released', $assembly->fresh()->status);
        $this->assertDatabaseCount('stock_transactions', 2);

        // Deconstruct the assembly
        $this->actingAs($admin)->post(route('admin.assemblies.deconstruct', $assembly))->assertRedirect();

        // Verify stock was reversed
        $this->assertSame(10, $part->fresh()->available_qty);
        $this->assertSame(2, $finished->fresh()->available_qty);
        $this->assertSame('deconstructed', $assembly->fresh()->status);

        // Verify reverse transactions were created
        $this->assertDatabaseCount('stock_transactions', 4);
        $this->assertNotNull($assembly->fresh()->reverse_stock_in_id);
        $this->assertNotNull($assembly->fresh()->reverse_stock_out_id);
        $this->assertNotNull($assembly->fresh()->deconstructed_by);
        $this->assertNotNull($assembly->fresh()->deconstructed_at);

        // Verify audit logs exist
        $this->assertTrue(AuditLog::query()->where('subject_type', StockTransaction::class)->where('event', 'created')->where('actor_id', $admin->id)->count() >= 2);

        // Verify reverse transactions show on assembly page
        $this->get(route('admin.assemblies.show', $assembly))
            ->assertSee('Reverse Assembly')
            ->assertSee('Stock In')
            ->assertSee('Stock Out');
    }

    public function test_deconstruction_requires_admin_and_released_status(): void
    {
        config(['assembly.enabled' => true]);
        $user = User::factory()->create();
        $admin = User::factory()->create();
        $adminRole = Role::factory()->create(['slug' => 'admin']);
        $admin->roles()->attach($adminRole);
        $warehouse = WarehouseLocation::factory()->create();
        $part = $this->item($warehouse, 'Part', 10);
        $finished = $this->item($warehouse, 'Finished item', 2);

        // Create draft assembly
        $this->actingAs($admin)->post(route('admin.assemblies.store'), [
            'finished_inventory_item_id' => $finished->id,
            'quantity' => 1,
            'parts' => [['inventory_item_id' => $part->id, 'quantity' => 3]],
        ]);
        $assembly = Assembly::query()->firstOrFail();

        // Non-admin cannot deconstruct draft
        $this->actingAs($user)->from(route('admin.assemblies.show', $assembly))
            ->post(route('admin.assemblies.deconstruct', $assembly))
            ->assertStatus(403);

        // Cannot deconstruct draft assembly even as admin
        $this->actingAs($admin)->from(route('admin.assemblies.show', $assembly))
            ->post(route('admin.assemblies.deconstruct', $assembly))
            ->assertSessionHasErrors('assembly');

        $this->assertSame('draft', $assembly->fresh()->status);

        // Release then deconstruct should work
        $this->post(route('admin.assemblies.release', $assembly))->assertRedirect();
        $this->post(route('admin.assemblies.deconstruct', $assembly))->assertRedirect();
        $this->assertSame('deconstructed', $assembly->fresh()->status);

        // Cannot deconstruct twice
        $this->from(route('admin.assemblies.show', $assembly))
            ->post(route('admin.assemblies.deconstruct', $assembly))
            ->assertSessionHasErrors('assembly');
    }

    private function item(WarehouseLocation $warehouse, string $name, int $quantity): InventoryItem
    {
        return DatabaseHelper::createInventoryItem($warehouse, $name, $quantity);
    }
}
