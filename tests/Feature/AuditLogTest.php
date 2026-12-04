<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Models\DeliveryReceipt;
use App\Models\DeliveryReceiptLine;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\StockTransaction;
use App\Models\TransactionNotification;
use App\Models\User;
use App\Models\WarehouseLocation;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use LogicException;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_model_changes_are_recorded_with_actor_and_safe_values(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        config(['audit.enabled' => true]);
        $item = InventoryItem::query()->create([
            'item_description' => 'Private description',
            'available_qty' => 10,
        ]);

        $item->update(['available_qty' => 6, 'remarks' => 'Private note']);

        $log = AuditLog::query()->where('subject_type', InventoryItem::class)->where('event', 'updated')->firstOrFail();
        $this->assertSame($user->id, $log->actor_id);
        $this->assertSame(10, $log->old_values['available_qty']);
        $this->assertSame(6, $log->new_values['available_qty']);
        $this->assertSame('[redacted]', $log->new_values['remarks']);
    }

    public function test_password_values_are_never_stored_in_audit_entries(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        config(['audit.enabled' => true]);

        $user->update(['password' => 'some-new-password']);

        $log = AuditLog::query()->where('subject_type', User::class)->where('event', 'updated')->firstOrFail();
        $this->assertSame('[redacted]', $log->old_values['password']);
        $this->assertSame('[redacted]', $log->new_values['password']);
    }

    public function test_audit_page_is_restricted_to_admins(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'warehouse-admin']));
        $staff = User::factory()->create();
        $staff->roles()->attach(Role::factory()->create(['slug' => 'warehouse-staff']));
        config(['audit.enabled' => true]);

        $this->get(route('admin.reports.audit'))->assertRedirect(route('login'));
        $this->actingAs($staff)->get(route('admin.reports.audit'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.reports.audit'))->assertSee('Audit Log');
    }

    public function test_auditing_is_disabled_by_default(): void
    {
        config(['audit.enabled' => false]);

        InventoryItem::query()->create(['item_description' => 'Test item']);

        $this->assertDatabaseCount('audit_logs', 0);
    }

    public function test_soft_deletion_restore_and_rolled_back_changes_are_audited_correctly(): void
    {
        config(['audit.enabled' => true]);
        $item = InventoryItem::query()->create(['item_description' => 'Item', 'available_qty' => 10]);

        $item->delete();
        $item->restore();
        try {
            DB::transaction(function () use ($item): void {
                $item->update(['available_qty' => 2]);
                throw new \RuntimeException('Rollback');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('Rollback', $exception->getMessage());
        }

        $this->assertDatabaseHas('audit_logs', ['subject_type' => InventoryItem::class, 'subject_id' => $item->id, 'event' => 'deleted']);
        $this->assertDatabaseHas('audit_logs', ['subject_type' => InventoryItem::class, 'subject_id' => $item->id, 'event' => 'restored']);
        $this->assertDatabaseMissing('audit_logs', ['subject_type' => InventoryItem::class, 'event' => 'updated', 'new_values' => '{"available_qty":2}']);
        $this->assertSame(10, $item->fresh()->available_qty);
    }

    public function test_bulk_notification_updates_record_each_model(): void
    {
        $user = User::factory()->create();
        $first = TransactionNotification::query()->create(['user_id' => $user->id, 'title' => 'One', 'message' => 'Private', 'type' => 'general']);
        $second = TransactionNotification::query()->create(['user_id' => $user->id, 'title' => 'Two', 'message' => 'Private', 'type' => 'general']);
        config(['audit.enabled' => true]);

        $this->actingAs($user)->post(route('admin.notifications.markAllRead'))->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['subject_type' => TransactionNotification::class, 'subject_id' => $first->id, 'event' => 'updated']);
        $this->assertDatabaseHas('audit_logs', ['subject_type' => TransactionNotification::class, 'subject_id' => $second->id, 'event' => 'updated']);
    }

    public function test_role_assignments_made_by_user_management_are_recorded(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'it-admin']));
        $role = Role::factory()->create(['slug' => 'warehouse-staff']);
        Event::fake([Registered::class]);
        config(['audit.enabled' => true]);

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Test user',
            'email' => 'new-user@example.test',
            'password' => 'not-a-real-password',
            'roles' => [$role->id],
        ])->assertRedirect(route('admin.users.index'));

        $newUser = User::query()->where('email', 'new-user@example.test')->firstOrFail();
        $log = AuditLog::query()->where('subject_type', User::class)->where('subject_id', $newUser->id)->where('event', 'roles_updated')->firstOrFail();
        $this->assertSame([$role->id], $log->new_values['role_ids']);
        $this->assertSame($admin->id, $log->actor_id);
    }

    public function test_reads_and_authentication_events_are_recorded_without_credentials(): void
    {
        $user = User::factory()->create(['password' => 'example-password']);
        $item = InventoryItem::query()->create(['item_description' => 'Example']);
        config(['audit.enabled' => true]);

        $this->post('/login', ['username' => $user->email, 'password' => 'wrong-password'])->assertRedirect();
        $this->post('/login', ['username' => $user->email, 'password' => 'example-password'])->assertRedirect();
        $this->get(route('admin.inventory.movements', $item))->assertOk();
        $this->post(route('logout'))->assertRedirect();

        $this->assertDatabaseHas('audit_logs', ['event' => 'login_failed']);
        $this->assertDatabaseHas('audit_logs', ['event' => 'login', 'actor_id' => $user->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'logout', 'actor_id' => $user->id]);
        $read = AuditLog::query()->where('event', 'request')->where('subject_id', 'admin.inventory.movements')->firstOrFail();
        $this->assertSame($user->id, $read->actor_id);
        $this->assertSame('GET', $read->new_values['method']);
        $this->assertSame((string) $item->id, $read->new_values['models']['inventory']['id']);
        $this->assertStringNotContainsString('example-password', AuditLog::query()->get()->toJson());
        $this->assertStringNotContainsString($user->email, AuditLog::query()->get()->toJson());
    }

    public function test_deleting_a_company_audits_the_user_reference_cleared_by_the_database(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'it-admin']));
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        config(['audit.enabled' => true]);

        $this->actingAs($admin)->delete(route('admin.settings.companies.destroy', $company))->assertRedirect();

        $this->assertNull($user->fresh()->company_id);
        $log = AuditLog::query()->where('subject_type', User::class)->where('subject_id', $user->id)->where('event', 'updated')->firstOrFail();
        $this->assertSame($company->id, $log->old_values['company_id']);
        $this->assertNull($log->new_values['company_id']);
        $this->assertSame($admin->id, $log->actor_id);
    }

    public function test_audit_failure_rolls_back_the_application_change(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'it-admin']));
        $company = Company::factory()->create();
        $user = User::factory()->create(['company_id' => $company->id]);
        config(['audit.enabled' => true]);
        DB::statement("CREATE TRIGGER reject_user_audit BEFORE INSERT ON audit_logs WHEN NEW.subject_type = 'App\\Models\\User' BEGIN SELECT RAISE(ABORT, 'audit unavailable'); END");

        $this->actingAs($admin)->delete(route('admin.settings.companies.destroy', $company))->assertServerError();

        $this->assertModelExists($company);
        $this->assertSame($company->id, $user->fresh()->company_id);
    }

    public function test_deleting_a_warehouse_audits_active_and_trashed_items_and_stock_lines(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::factory()->create(['slug' => 'it-admin']));
        $warehouse = WarehouseLocation::factory()->create();
        $active = InventoryItem::query()->create(['item_description' => 'Active', 'warehouse_location_id' => $warehouse->id]);
        $trashed = InventoryItem::query()->create(['item_description' => 'Trashed', 'warehouse_location_id' => $warehouse->id]);
        $trashed->delete();
        $transaction = StockTransaction::query()->create([
            'type' => 'in', 'transaction_date' => '2026-12-01', 'reference_number' => 'SI-2026-000001',
        ]);
        $line = $transaction->lines()->create([
            'inventory_item_id' => $active->id, 'warehouse_location_id' => $warehouse->id,
            'product_name' => 'Active', 'quantity' => 1, 'unit_of_measurement' => 'PCS',
            'stock_before' => 0, 'stock_after' => 1,
        ]);
        config(['audit.enabled' => true]);

        $this->actingAs($admin)->delete(route('admin.settings.locations.destroy', $warehouse))->assertRedirect();

        $this->assertNull($active->fresh()->warehouse_location_id);
        $this->assertNull(InventoryItem::withTrashed()->findOrFail($trashed->id)->warehouse_location_id);
        $this->assertNull($line->fresh()->warehouse_location_id);
        foreach ([$active, $trashed, $line] as $model) {
            $log = AuditLog::query()->where('subject_type', $model::class)->where('subject_id', $model->id)->where('event', 'updated')->firstOrFail();
            $this->assertSame($warehouse->id, $log->old_values['warehouse_location_id']);
            $this->assertNull($log->new_values['warehouse_location_id']);
        }
    }

    public function test_unmatched_requests_are_audited_without_recording_the_path(): void
    {
        config(['audit.enabled' => true]);

        $this->get('/not-a-route-secret')->assertNotFound();

        $log = AuditLog::query()->where('event', 'request')->where('subject_id', 'unmatched')->firstOrFail();
        $this->assertSame(404, $log->new_values['status']);
        $this->assertStringNotContainsString('not-a-route-secret', $log->toJson());
    }

    public function test_cascaded_model_deletions_are_audited(): void
    {
        $receipt = new DeliveryReceipt;
        $receipt->forceFill([
            'number' => 'TEST-1', 'type' => 'client', 'receipt_date' => '2026-12-01', 'recipient' => 'Example',
        ])->saveOrFail();
        $line = $receipt->lines()->create([
            'product_sku' => 'TEST', 'product_name' => 'Example', 'quantity' => 1, 'unit_of_measurement' => 'PCS',
        ]);
        config(['audit.enabled' => true]);

        $receipt->delete();

        $this->assertModelMissing($line);
        $this->assertDatabaseHas('audit_logs', ['subject_type' => DeliveryReceiptLine::class, 'subject_id' => $line->id, 'event' => 'deleted']);
    }

    public function test_deleting_a_role_audits_the_detached_users(): void
    {
        $role = Role::factory()->create(['slug' => 'test-role']);
        $user = User::factory()->create();
        $user->roles()->attach($role);
        config(['audit.enabled' => true]);

        $role->delete();

        $log = AuditLog::query()->where('subject_type', User::class)->where('subject_id', $user->id)->where('event', 'roles_updated')->firstOrFail();
        $this->assertSame([$role->id], $log->old_values['role_ids']);
        $this->assertSame([], $log->new_values['role_ids']);
    }

    public function test_audited_model_changes_require_a_transaction(): void
    {
        config([
            'audit.enabled' => true,
            'database.connections.audit_guard' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);
        $item = new InventoryItem(['item_description' => 'Example']);
        $item->setConnection('audit_guard');

        $this->expectException(LogicException::class);
        $this->expectExceptionMessage('Audited model changes must run inside a database transaction.');
        $item->save();
    }
}
