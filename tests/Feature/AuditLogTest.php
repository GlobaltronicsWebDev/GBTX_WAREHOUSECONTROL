<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\TransactionNotification;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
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
}
