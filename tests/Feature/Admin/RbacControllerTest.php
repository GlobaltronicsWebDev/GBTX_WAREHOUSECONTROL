<?php

namespace Tests\Feature\Admin;

use App\Models\Branch;
use App\Models\InventoryItem;
use App\Models\Module;
use App\Models\RbacAuditLog;
use App\Models\Role;
use App\Models\SrfRequisition;
use App\Models\User;
use App\Models\WarehouseLocation;
use App\Support\RbacPermissionService;
use Database\Seeders\BranchSeeder;
use Database\Seeders\RbacSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RbacControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->seed(BranchSeeder::class);
    }

    public function test_admin_cannot_remove_admin_settings_access_by_setting_scope_to_none(): void
    {
        $admin = $this->admin();
        $role = Role::query()->where('code', 'ADMIN')->firstOrFail();
        $modules = $this->actingAs($admin)
            ->getJson(route('api.admin.roles.permissions', $role))
            ->assertOk()
            ->json('modules');
        $permissions = collect($modules)->mapWithKeys(fn (array $module): array => [
            $module['id'] => [
                'can_view' => $module['can_view'],
                'can_create' => $module['can_create'],
                'can_edit' => $module['can_edit'],
                'can_delete' => $module['can_delete'],
                'can_approve' => $module['can_approve'],
                'scope' => $module['slug'] === 'settings_users_roles' ? 'NONE' : $module['scope'],
            ],
        ])->all();

        $this->putJson(route('api.admin.roles.permissions.update', $role), [
            'permissions' => $permissions,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('permissions');

        $this->assertDatabaseHas('role_permissions', [
            'role_id' => $role->id,
            'module_id' => Module::query()->where('slug', 'settings_users_roles')->value('id'),
            'scope' => 'ALL',
        ]);
        $this->assertDatabaseCount('rbac_audit_logs', 0);
    }

    public function test_permission_updates_are_audited_and_invalidate_the_role_cache(): void
    {
        $admin = $this->admin();
        $role = Role::query()->where('code', 'WAREHOUSE')->firstOrFail();
        $warehouseUser = User::factory()->create(['role_id' => $role->id]);
        $permissions = $this->permissionPayload($admin, $role);
        $inventoryList = Module::query()->where('slug', 'inventory_list')->firstOrFail();

        $this->assertTrue(app(RbacPermissionService::class)->can($warehouseUser, 'inventory_list', 'edit'));
        $permissions[$inventoryList->id]['can_edit'] = false;

        $this->actingAs($admin)
            ->putJson(route('api.admin.roles.permissions.update', $role), [
                'permissions' => $permissions,
            ])
            ->assertOk();

        $this->seed(RbacSeeder::class);

        $this->assertFalse(app(RbacPermissionService::class)->can($warehouseUser, 'inventory_list', 'edit'));
        $this->assertDatabaseHas('rbac_audit_logs', [
            'actor_user_id' => $admin->id,
            'action' => 'PERMISSION_UPDATED',
            'target_id' => (string) $role->id,
        ]);
    }

    public function test_non_admin_cannot_change_a_users_role_or_branches(): void
    {
        $user = User::factory()->create();
        $user->forceFill(['role_id' => Role::query()->where('code', 'WAREHOUSE')->value('id')])->save();
        $target = User::factory()->create();
        $branch = Branch::query()->firstOrFail();

        $this->actingAs($user)
            ->patchJson(route('api.admin.users.access.update', $target), [
                'role_id' => Role::query()->where('code', 'WAREHOUSE')->value('id'),
                'is_active' => true,
                'branch_ids' => [$branch->id],
            ])
            ->assertForbidden();

        $this->assertNull($target->fresh()->role_id);
        $this->assertDatabaseCount('rbac_audit_logs', 0);
    }

    public function test_current_user_permissions_include_the_canonical_role_and_assigned_branches(): void
    {
        $role = Role::query()->where('code', 'WAREHOUSE')->firstOrFail();
        $branch = Branch::query()->where('name', 'A Juan')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);
        $user->branches()->sync([$branch->id]);

        $this->actingAs($user)
            ->getJson(route('api.auth.permissions'))
            ->assertOk()
            ->assertJsonPath('role.code', 'WAREHOUSE')
            ->assertJsonPath('role.department', 'Warehouse')
            ->assertJsonPath('branch_ids', [$branch->id])
            ->assertJsonPath('permissions.inventory_list.can_edit', true);
    }

    public function test_admin_assigns_role_and_branch_and_records_each_access_change(): void
    {
        $admin = $this->admin();
        $target = User::factory()->create();
        $warehouseRole = Role::query()->where('code', 'WAREHOUSE')->firstOrFail();
        $branch = Branch::query()->firstOrFail();

        $this->actingAs($admin)
            ->patchJson(route('api.admin.users.access.update', $target), [
                'role_id' => $warehouseRole->id,
                'is_active' => false,
                'branch_ids' => [$branch->id],
            ])
            ->assertOk();

        $this->assertDatabaseHas('users', [
            'id' => $target->id,
            'role_id' => $warehouseRole->id,
            'department_id' => $warehouseRole->department_id,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('user_branches', [
            'user_id' => $target->id,
            'branch_id' => $branch->id,
        ]);
        $this->assertEqualsCanonicalizing(
            ['USER_ROLE_CHANGED', 'USER_STATUS_CHANGED', 'BRANCH_ASSIGNED'],
            RbacAuditLog::query()->pluck('action')->all(),
        );
        $this->assertSame($warehouseRole->id, $target->fresh()->roles()->sole()->id);
    }

    public function test_warehouse_inventory_list_only_contains_assigned_branch_items(): void
    {
        $role = Role::query()->where('code', 'WAREHOUSE')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);
        $branch = Branch::query()->where('name', 'A Juan')->firstOrFail();
        $user->branches()->sync([$branch->id]);
        $assignedItem = InventoryItem::factory()->create([
            'item_description' => 'Assigned branch item',
            'warehouse_location_id' => $branch->warehouse_location_id,
        ]);
        $outsideLocation = WarehouseLocation::factory()->create(['name' => 'Unassigned Branch']);
        $outsideItem = InventoryItem::factory()->create([
            'item_description' => 'Outside branch item',
            'warehouse_location_id' => $outsideLocation->id,
        ]);

        $this->actingAs($user)
            ->get(route('admin.inventory.index'))
            ->assertOk()
            ->assertSee($assignedItem->item_description)
            ->assertDontSee('Outside branch item');

        $this->get(route('admin.inventory.edit', $outsideItem))->assertForbidden();
    }

    public function test_users_cannot_approve_their_own_srf(): void
    {
        $role = Role::query()->where('code', 'MANAGEMENT')->firstOrFail();
        $user = User::factory()->create(['role_id' => $role->id]);
        $srf = SrfRequisition::query()->create([
            'srf_number' => 'SRF-RBAC-SELF-APPROVAL',
            'sso_number' => 'SSO-RBAC-SELF-APPROVAL',
            'project_name' => 'RBAC self-approval test',
            'quantity' => 1,
            'prepared_by' => $user->name,
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('admin.operations.installation.srf.verify', $srf), ['decision' => 'approved'])
            ->assertForbidden();

        $this->assertSame('pending', $srf->fresh()->status);
    }

    public function test_rbac_seeder_keeps_eight_canonical_roles_and_leaves_ambiguous_users_unassigned(): void
    {
        $warehouseLegacy = Role::query()->create([
            'name' => 'Legacy Warehouse Staff',
            'slug' => 'warehouse-staff',
            'description' => 'Legacy role fixture.',
            'badge_color' => 'emerald',
            'is_system' => false,
            'is_system_locked' => false,
        ]);
        $mappedUser = User::factory()->create();
        $mappedUser->roles()->attach($warehouseLegacy);

        $ambiguousUser = User::factory()->create();
        $ambiguousUser->roles()->attach([
            $warehouseLegacy->id,
            Role::query()->where('code', 'PROJECTS')->value('id'),
        ]);

        $this->seed(RbacSeeder::class);

        $this->assertSame(8, Role::query()->count());
        $this->assertSame('WAREHOUSE', $mappedUser->fresh()->role?->code);
        $this->assertSame(1, $mappedUser->fresh()->roles()->count());
        $this->assertNull($ambiguousUser->fresh()->role_id);
        $this->assertSame(0, $ambiguousUser->fresh()->roles()->count());
    }

    private function admin(): User
    {
        $role = Role::query()->where('code', 'ADMIN')->firstOrFail();
        $admin = User::factory()->create([
            'role_id' => $role->id,
            'department_id' => $role->department_id,
        ]);
        $admin->roles()->sync([$role->id]);

        return $admin;
    }

    /**
     * @return array<int, array{can_view: bool, can_create: bool, can_edit: bool, can_delete: bool, can_approve: bool, scope: string}>
     */
    private function permissionPayload(User $admin, Role $role): array
    {
        $modules = $this->actingAs($admin)
            ->getJson(route('api.admin.roles.permissions', $role))
            ->assertOk()
            ->json('modules');

        return collect($modules)->mapWithKeys(fn (array $module): array => [
            $module['id'] => [
                'can_view' => $module['can_view'],
                'can_create' => $module['can_create'],
                'can_edit' => $module['can_edit'],
                'can_delete' => $module['can_delete'],
                'can_approve' => $module['can_approve'],
                'scope' => $module['scope'],
            ],
        ])->all();
    }
}
