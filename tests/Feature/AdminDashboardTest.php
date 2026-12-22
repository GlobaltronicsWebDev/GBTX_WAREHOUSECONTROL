<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\Department;
use App\Models\InventoryItem;
use App\Models\Role;
use App\Models\SrfRequisition;
use App\Models\TransactionNotification;
use App\Models\User;
use App\Models\WarehouseLocation;
use Database\Seeders\RoleSeeder;
use DOMDocument;
use DOMXPath;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_guest_cannot_access_admin_dashboard_and_is_redirected_to_login(): void
    {
        $response = $this->get('/admin/dashboard');

        $response->assertRedirect('/login');
    }

    public function test_authenticated_user_can_view_dashboard(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'it-admin')->first());

        $response = $this->actingAs($user)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Operations Overview');
        $response->assertSee('My Dashboard');
        $response->assertSee($user->email);
        $response->assertSee('Notifications');
        $response->assertSee('Log out');
        $response->assertSee(route('admin.settings.companies'));
        $response->assertSee(route('admin.reports.index'));
        $response->assertSee(route('admin.dashboard').'#alertsPanel');
        $response->assertSee('Low Stock SKUs');
        $response->assertDontSee('PR-2026-089');
        $response->assertSee('Unavailable');
        $response->assertSee('Not tracked');
        $response->assertSee('Connected records only');
        $response->assertSee('data-sort-key="sortRef"', false);
        $response->assertSee('Purchase Requests');
        $response->assertSee('Receivings');
        $response->assertSee('Deliverables');
        $response->assertSee('No live SRF records are available.');
        $response->assertSee(route('admin.inventory.dashboard'));
        $response->assertDontSee('Sales Order');
        $response->assertDontSee('Sales Order');
    }

    public function test_dashboard_shows_only_shared_and_current_user_notifications(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        TransactionNotification::create([
            'title' => 'Shared operational notice',
            'message' => 'This notice is visible to all signed-in users.',
            'type' => 'general',
        ]);
        TransactionNotification::create([
            'user_id' => $user->id,
            'title' => 'Personal operational notice',
            'message' => 'This notice is assigned to the signed-in user.',
            'type' => 'general',
        ]);
        TransactionNotification::create([
            'user_id' => $otherUser->id,
            'title' => 'Private operational notice',
            'message' => 'This notice belongs to another user.',
            'type' => 'general',
        ]);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertSee('Shared operational notice');
        $response->assertSee('Personal operational notice');
        $response->assertDontSee('Private operational notice');
        $response->assertSee('2 unread');
        $response->assertDontSee('IMP-2026-041');
    }

    public function test_user_can_mark_their_notification_as_read(): void
    {
        $user = User::factory()->create();
        $notification = TransactionNotification::create([
            'user_id' => $user->id,
            'title' => 'Personal operational notice',
            'message' => 'A notification assigned to this user.',
            'type' => 'general',
        ]);

        $response = $this->actingAs($user)->post(route('admin.notifications.read', $notification));

        $response->assertRedirect();
        $this->assertDatabaseHas('transaction_notifications', [
            'id' => $notification->id,
            'is_read' => true,
        ]);
    }

    public function test_user_cannot_mark_another_users_notification_as_read(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();
        $notification = TransactionNotification::create([
            'user_id' => $otherUser->id,
            'title' => 'Private operational notice',
            'message' => 'A notification assigned to another user.',
            'type' => 'general',
        ]);

        $response = $this->actingAs($user)->post(route('admin.notifications.read', $notification));

        $response->assertForbidden();
        $this->assertDatabaseHas('transaction_notifications', [
            'id' => $notification->id,
            'is_read' => false,
        ]);
    }

    public function test_it_admin_can_open_empty_company_settings(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());

        $response = $this->actingAs($admin)->get(route('admin.settings.companies'));

        $response->assertSee('Settings');
        $response->assertSee('Company');
        $response->assertSee('No companies have been added yet.');
        $response->assertSee('Add Company');
        $response->assertSee(route('admin.settings.profile'));
        $response->assertSee(route('admin.settings.security'));
    }

    public function test_non_it_user_cannot_open_company_settings(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.settings.companies'));

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHasErrors('error');
    }

    public function test_reports_use_live_srf_counts_and_mark_inventory_reports_unavailable(): void
    {
        $user = User::factory()->create();
        SrfRequisition::create([
            'srf_number' => '2026 - 1500',
            'sso_number' => 'SSO-2026-0500',
            'project_name' => 'Live report project',
            'client' => 'Live report client',
            'po_number' => 'PO-2026-0500',
            'requisition_date' => now(),
            'item_model' => 'Report test item',
            'quantity' => 3,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'pending',
            'prepared_by' => $user->name,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('admin.reports.index'));

        $response->assertSee('data-report-count="1"', false);
        $response->assertSee('Stock Movement Reports');
        $response->assertSee('Transaction Listing Reports');
        $response->assertSee('Inventory Stock List Reports');
        $response->assertSee('Inventory stock-list reporting is not available');
    }

    public function test_transaction_report_filters_by_status_and_only_shows_the_users_srf_records(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        SrfRequisition::create([
            'srf_number' => '2026 - 1501',
            'sso_number' => 'SSO-2026-0501',
            'project_name' => 'Pending report project',
            'client' => 'Current user client',
            'po_number' => 'PO-2026-0501',
            'requisition_date' => now(),
            'item_model' => 'Current user report item',
            'quantity' => 1,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'pending',
            'prepared_by' => $user->name,
            'user_id' => $user->id,
        ]);
        SrfRequisition::create([
            'srf_number' => '2026 - 1502',
            'sso_number' => 'SSO-2026-0502',
            'project_name' => 'Other user report project',
            'client' => 'Other user client',
            'po_number' => 'PO-2026-0502',
            'requisition_date' => now(),
            'item_model' => 'Other user private item',
            'quantity' => 1,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'pending',
            'prepared_by' => $otherUser->name,
            'user_id' => $otherUser->id,
        ]);
        SrfRequisition::create([
            'srf_number' => '2026 - 1503',
            'sso_number' => 'SSO-2026-0503',
            'project_name' => 'Approved report project',
            'client' => 'Current user client',
            'po_number' => 'PO-2026-0503',
            'requisition_date' => now(),
            'item_model' => 'Approved report item',
            'quantity' => 1,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'approved',
            'prepared_by' => $user->name,
            'user_id' => $user->id,
        ]);

        $response = $this->actingAs($user)->get(route('admin.reports.transactions', [
            'status' => 'pending',
        ]));

        $response->assertOk();
        $response->assertSee('2026 - 1501');
        $response->assertDontSee('2026 - 1502');
        $response->assertDontSee('2026 - 1503');
    }

    public function test_guest_cannot_open_reports(): void
    {
        $response = $this->get(route('admin.reports.index'));

        $response->assertRedirect('/login');
    }

    public function test_dashboard_greeting_uses_account_first_name_before_noon(): void
    {
        $user = User::factory()->create(['name' => 'Paz Santos']);

        $this->travelTo(now()->setTime(9, 0), function () use ($user): void {
            $this->actingAs($user)
                ->get(route('admin.dashboard'))
                ->assertSee('Good Day Paz!');
        });
    }

    public function test_dashboard_greeting_uses_afternoon_after_noon(): void
    {
        $user = User::factory()->create(['name' => 'Paz Santos']);

        $this->travelTo(now()->setTime(15, 0), function () use ($user): void {
            $this->actingAs($user)
                ->get(route('admin.dashboard'))
                ->assertSee('Good Afternoon Paz!');
        });
    }

    public function test_guest_cannot_access_inventory_dashboard_and_is_redirected_to_login(): void
    {
        $this->get(route('admin.inventory.dashboard'))
            ->assertRedirect('/login');
    }

    public function test_stock_transaction_quick_actions_replace_sidebar_links(): void
    {
        $user = User::factory()->create();

        foreach (['admin.dashboard', 'admin.inventory.dashboard'] as $dashboardRoute) {
            $response = $this->actingAs($user)->get(route($dashboardRoute));
            $response->assertOk();

            $document = new DOMDocument;
            $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $xpath = new DOMXPath($document);

            foreach (['in' => 'Stock In', 'out' => 'Stock Out'] as $type => $label) {
                $url = route("admin.stock-{$type}.index");
                $this->assertSame(1, $xpath->query("//div[contains(@aria-label, 'quick actions') or @aria-label='Quick actions']/a[@href='{$url}'][span[normalize-space(.)='{$label}']]")->length);
                $this->assertSame(0, $xpath->query("//div[@id='inventoryMenu']/a[@href='{$url}']")->length);
            }
        }
    }

    public function test_authenticated_user_can_view_inventory_dashboard_prototype(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get(route('admin.inventory.dashboard'));

        $response->assertOk();
        $response->assertSee('Inventory Management');
        $response->assertSee('Inventory / Dashboard');
        $response->assertDontSee('UI prototype · BETA');
        $response->assertSee('Export CSV');
        $response->assertSee('Today’s Movement');
        $response->assertSee('Stock Health');
        $response->assertSee('Recent Movement');
    }

    public function test_stock_health_shows_zero_counts_for_empty_inventory(): void
    {
        $response = $this->actingAs(User::factory()->create())->get(route('admin.inventory.dashboard'));

        $response->assertViewHas('totalItems', 0);
        $response->assertViewHas('stockHealth', [
            'In Stock' => 0,
            'Low Stock' => 0,
            'Last Stock' => 0,
            'Out of Stock' => 0,
        ]);
        $response->assertSee('0%');
        $response->assertSee('No units');
        $response->assertSee('background: #f1f3f5', false);
        $response->assertSee('action="'.route('admin.inventory.dashboard').'" method="GET"', false);
        $response->assertDontSee('Stock figures are sample values');
    }

    public function test_stock_health_counts_available_quantities_across_warehouses_and_excludes_deleted_items(): void
    {
        $warehouses = WarehouseLocation::factory()->count(2)->create();
        foreach ([0, 1, 2, 5, 6, 6, 6, 100] as $index => $quantity) {
            InventoryItem::create([
                'item_description' => 'Inventory item '.$index,
                'available_qty' => $quantity,
                'warehouse_location_id' => $warehouses[$index % 2]->id,
            ]);
        }
        InventoryItem::create(['item_description' => 'Deleted item', 'available_qty' => 0])->delete();

        $response = $this->actingAs(User::factory()->create())->get(route('admin.inventory.dashboard'));

        $response->assertViewHas('totalItems', 8);
        $response->assertViewHas('stockHealth', [
            'In Stock' => 4,
            'Low Stock' => 2,
            'Last Stock' => 1,
            'Out of Stock' => 1,
        ]);
        $response->assertSeeInOrder(['Total Items', 'In Stock', '4 items</dd>', '50%</dd>', 'Low Stock', '2 items</dd>', '25%</dd>', 'Last Stock', '1 item</dd>', '12.5%</dd>', 'Out of Stock', '1 item</dd>', '12.5%</dd>'], false);
        $response->assertSee('conic-gradient(#10b981 0.0000% 50.0000%, #f59e0b 50.0000% 75.0000%, #f97316 75.0000% 87.5000%, #ef4444 87.5000% 100.0000%)', false);
    }

    public function test_stock_health_shows_available_quantities_per_unit_and_category(): void
    {
        foreach ([
            ['available_qty' => 6, 'unit_of_measurement' => 'PCS'],
            ['available_qty' => 8, 'unit_of_measurement' => ' pcs '],
            ['available_qty' => 7, 'unit_of_measurement' => 'BOX'],
            ['available_qty' => 2, 'unit_of_measurement' => 'PCS'],
            ['available_qty' => 5, 'unit_of_measurement' => 'BOX'],
            ['available_qty' => 2, 'unit_of_measurement' => '<tag>'],
            ['available_qty' => 1, 'unit_of_measurement' => ' '],
            ['available_qty' => 0, 'unit_of_measurement' => 'PCS'],
        ] as $index => $attributes) {
            InventoryItem::create(['item_description' => 'Item '.$index, ...$attributes]);
        }
        InventoryItem::create(['item_description' => 'Deleted item', 'available_qty' => 20, 'unit_of_measurement' => 'PCS'])->delete();

        $response = $this->actingAs(User::factory()->create())->get(route('admin.inventory.dashboard'));

        $response->assertSeeInOrder(['In Stock', '7 BOX', '14 PCS', 'Low Stock', '5 BOX', '2 PCS', 'Last Stock', '1 Unspecified', 'Out of Stock', '0 PCS']);
        $response->assertSee('2 &lt;TAG&gt;', false);
        $response->assertDontSee('<TAG>', false);
    }

    public function test_stock_health_refresh_reflects_inventory_changes(): void
    {
        $item = InventoryItem::create(['item_description' => 'Panel', 'available_qty' => 1]);
        $this->actingAs(User::factory()->create())->get(route('admin.inventory.dashboard'))
            ->assertViewHas('stockHealth', ['In Stock' => 0, 'Low Stock' => 0, 'Last Stock' => 1, 'Out of Stock' => 0]);

        $item->update(['available_qty' => 0]);
        $response = $this->get(route('admin.inventory.dashboard'));

        $response->assertViewHas('stockHealth', ['In Stock' => 0, 'Low Stock' => 0, 'Last Stock' => 0, 'Out of Stock' => 1]);
    }

    public function test_stock_health_reflects_stock_in_and_stock_out_after_refresh(): void
    {
        $item = InventoryItem::create([
            'item_description' => 'Panel', 'warehouse_location_id' => WarehouseLocation::factory()->create()->id,
            'unit_of_measurement' => 'PCS', 'available_qty' => 1, 'on_hand' => 1, 'total_on_hand' => 1,
        ]);
        $this->actingAs(User::factory()->create())->get(route('admin.inventory.dashboard'))
            ->assertViewHas('stockHealth', ['In Stock' => 0, 'Low Stock' => 0, 'Last Stock' => 1, 'Out of Stock' => 0]);

        $this->post(route('admin.stock-in.store'), [
            'transaction_date' => '2026-12-04', 'supplier_name' => 'Supplier', 'received_by' => 'Clerk',
            'lines' => [['inventory_item_id' => $item->id, 'quantity' => 1, 'unit_of_measurement' => 'PCS']],
        ])->assertRedirect();
        $this->get(route('admin.inventory.dashboard'))
            ->assertViewHas('stockHealth', ['In Stock' => 0, 'Low Stock' => 1, 'Last Stock' => 0, 'Out of Stock' => 0])
            ->assertSee('2 PCS');

        $this->post(route('admin.stock-in.store'), [
            'transaction_date' => '2026-12-04', 'supplier_name' => 'Supplier', 'received_by' => 'Clerk',
            'lines' => [['inventory_item_id' => $item->id, 'quantity' => 1, 'unit_of_measurement' => 'PCS']],
        ])->assertRedirect();
        $this->get(route('admin.inventory.dashboard'))
            ->assertViewHas('stockHealth', ['In Stock' => 0, 'Low Stock' => 1, 'Last Stock' => 0, 'Out of Stock' => 0])
            ->assertSee('3 PCS');

        $this->post(route('admin.stock-out.store'), [
            'transaction_date' => '2026-12-04', 'department_customer' => 'Test', 'released_by' => 'Clerk', 'received_by' => 'Receiver',
            'lines' => [['inventory_item_id' => $item->id, 'quantity' => 3, 'unit_of_measurement' => 'PCS']],
        ])->assertRedirect();
        $this->get(route('admin.inventory.dashboard'))
            ->assertViewHas('stockHealth', ['In Stock' => 0, 'Low Stock' => 0, 'Last Stock' => 0, 'Out of Stock' => 1])
            ->assertSee('0 PCS');
    }

    public function test_stock_health_shows_a_nonzero_percentage_for_rare_categories(): void
    {
        $this->actingAs(User::factory()->create());

        $this->view('admin.inventory.dashboard', [
            'totalItems' => 10000,
            'stockHealth' => ['In Stock' => 0, 'Low Stock' => 6, 'Last Stock' => 9991, 'Out of Stock' => 3],
            'stockHealthUnits' => ['In Stock' => [], 'Low Stock' => [], 'Last Stock' => [], 'Out of Stock' => []],
            'stockHealthColors' => [
                'In Stock' => ['class' => 'bg-emerald-500', 'color' => '#10b981'],
                'Low Stock' => ['class' => 'bg-amber-500', 'color' => '#f59e0b'],
                'Last Stock' => ['class' => 'bg-orange-500', 'color' => '#f97316'],
                'Out of Stock' => ['class' => 'bg-red-500', 'color' => '#ef4444'],
            ],
            'stockHealthGradient' => '#f1f3f5',
            'warehouseLocations' => collect(),
            'errors' => new ViewErrorBag,
        ])->assertSee('&lt;0.1%', false);
    }

    public function test_admin_can_create_user_with_roles(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $itRole = Role::where('slug', 'it-admin')->first();
        $staffRole = Role::where('slug', 'warehouse-staff')->first();
        $department = Department::factory()->create();
        $company = Company::factory()->create();
        $admin->roles()->attach($itRole);

        $response = $this->actingAs($admin)->post('/admin/users', [
            'name' => 'Carlos Mendoza',
            'email' => 'carlos.mendoza@globaltronics.net',
            'password' => 'SecurePass123!@#',
            'roles' => [$staffRole->id],
            'department_id' => $department->id,
            'company_id' => $company->id,
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'carlos.mendoza@globaltronics.net',
            'name' => 'Carlos Mendoza',
            'department_id' => $department->id,
            'company_id' => $company->id,
        ]);

        $createdUser = User::where('email', 'carlos.mendoza@globaltronics.net')->first();
        $this->assertTrue($createdUser->roles->contains($staffRole->id));
        $this->assertTrue(Hash::check('SecurePass123!@#', $createdUser->password));
        Notification::assertSentTo($createdUser, VerifyEmail::class);
    }

    public function test_admin_can_update_user_credentials_and_roles(): void
    {
        Notification::fake();
        $admin = User::factory()->create();
        $itRole = Role::where('slug', 'it-admin')->first();
        $admin->roles()->attach($itRole);

        $targetUser = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old.email@globaltronics.net',
        ]);

        $warehouseAdminRole = Role::where('slug', 'warehouse-admin')->first();

        $response = $this->actingAs($admin)->put("/admin/users/{$targetUser->id}", [
            'name' => 'Updated Name',
            'email' => 'updated.email@globaltronics.net',
            'password' => 'NewPassword999!',
            'roles' => [$warehouseAdminRole->id],
        ]);

        $response->assertRedirect(route('admin.users.index'));
        $targetUser->refresh();

        $this->assertSame('Updated Name', $targetUser->name);
        $this->assertSame('updated.email@globaltronics.net', $targetUser->email);
        $this->assertNull($targetUser->email_verified_at);
        $this->assertTrue(Hash::check('NewPassword999!', $targetUser->password));
        $this->assertTrue($targetUser->roles->contains($warehouseAdminRole->id));
        Notification::assertSentTo($targetUser, VerifyEmail::class);
    }

    public function test_admin_cannot_delete_own_account(): void
    {
        $admin = User::factory()->create();
        $itRole = Role::where('slug', 'it-admin')->first();
        $admin->roles()->attach($itRole);

        $response = $this->actingAs($admin)->delete("/admin/users/{$admin->id}");

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_cannot_delete_last_it_admin(): void
    {
        $admin = User::factory()->create();
        $itRole = Role::where('slug', 'it-admin')->first();
        $admin->roles()->attach($itRole);

        $otherAdmin = User::factory()->create();
        $staffRole = Role::where('slug', 'warehouse-staff')->first();
        $otherAdmin->roles()->attach($staffRole);

        // otherAdmin attempts to delete the ONLY it-admin
        $response = $this->actingAs($otherAdmin)->delete("/admin/users/{$admin->id}");

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_admin_can_delete_other_user(): void
    {
        $admin = User::factory()->create();
        $itRole = Role::where('slug', 'it-admin')->first();
        $admin->roles()->attach($itRole);

        $targetUser = User::factory()->create();

        $response = $this->actingAs($admin)->delete("/admin/users/{$targetUser->id}");

        $response->assertRedirect(route('admin.users.index'));
        $this->assertDatabaseMissing('users', ['id' => $targetUser->id]);
    }

    public function test_admin_can_create_custom_role(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());

        $response = $this->actingAs($admin)->post('/admin/roles', [
            'name' => 'Quality Assurance Lead',
            'description' => 'Reviews incoming pallet conditions and barcode consistency.',
            'badge_color' => 'teal',
        ]);

        $response->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseHas('roles', [
            'name' => 'Quality Assurance Lead',
            'slug' => 'quality-assurance-lead',
            'badge_color' => 'teal',
            'is_system' => false,
        ]);
    }

    public function test_admin_can_update_role(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());
        $customRole = Role::create([
            'name' => 'Old Role Name',
            'slug' => 'old-role-name',
            'badge_color' => 'blue',
            'is_system' => false,
        ]);

        $response = $this->actingAs($admin)->put("/admin/roles/{$customRole->id}", [
            'name' => 'New Role Name',
            'description' => 'Updated description for test.',
            'badge_color' => 'rose',
        ]);

        $response->assertRedirect(route('admin.roles.index'));
        $customRole->refresh();

        $this->assertSame('New Role Name', $customRole->name);
        $this->assertSame('rose', $customRole->badge_color);
    }

    public function test_admin_cannot_delete_system_role(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());
        $systemRole = Role::where('slug', 'it-admin')->first();

        $response = $this->actingAs($admin)->delete("/admin/roles/{$systemRole->id}");

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('roles', ['id' => $systemRole->id]);
    }

    public function test_admin_cannot_delete_role_with_assigned_users(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());
        $customRole = Role::create([
            'name' => 'Lead Picker',
            'slug' => 'lead-picker',
            'badge_color' => 'amber',
            'is_system' => false,
        ]);

        $user = User::factory()->create();
        $user->roles()->attach($customRole);

        $response = $this->actingAs($admin)->delete("/admin/roles/{$customRole->id}");

        $response->assertSessionHasErrors('error');
        $this->assertDatabaseHas('roles', ['id' => $customRole->id]);
    }

    public function test_admin_can_delete_unassigned_custom_role(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());
        $customRole = Role::create([
            'name' => 'Temporary Seasonal Role',
            'slug' => 'temporary-seasonal-role',
            'badge_color' => 'sky',
            'is_system' => false,
        ]);

        $response = $this->actingAs($admin)->delete("/admin/roles/{$customRole->id}");

        $response->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }

    public function test_admin_can_update_own_credentials_profile(): void
    {
        $admin = User::factory()->create([
            'name' => 'Original Admin',
            'email' => 'admin.original@globaltronics.net',
        ]);
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());

        $response = $this->actingAs($admin)->put('/admin/settings/credentials/profile', [
            'name' => 'Updated Admin Profile',
            'email' => 'admin.updated@globaltronics.net',
        ]);

        $response->assertRedirect(route('admin.settings.credentials'));
        $admin->refresh();

        $this->assertSame('Updated Admin Profile', $admin->name);
        $this->assertSame('admin.updated@globaltronics.net', $admin->email);
    }

    public function test_admin_can_update_password_with_valid_current_password(): void
    {
        $admin = User::factory()->create([
            'password' => Hash::make('CurrentPassword123!'),
        ]);
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());

        $response = $this->actingAs($admin)->put('/admin/settings/credentials/password', [
            'current_password' => 'CurrentPassword123!',
            'password' => 'NewSecurePassword456!',
            'password_confirmation' => 'NewSecurePassword456!',
        ]);

        $response->assertRedirect(route('admin.settings.credentials'));
        $admin->refresh();

        $this->assertTrue(Hash::check('NewSecurePassword456!', $admin->password));
    }

    public function test_authenticated_admin_can_view_admin_credentials_console(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'it-admin')->first());

        $response = $this->actingAs($admin)->get(route('admin.settings.credentials'));

        $response->assertOk();
        $response->assertSee('Recent User Accounts');
        $response->assertSee('Role Directory');
        $response->assertSee('Security Policy Notice');
        $response->assertDontSee('Sales Executive');
    }

    public function test_warehouse_admin_cannot_access_admin_credentials(): void
    {
        $warehouseAdmin = User::factory()->create();
        $role = Role::where('slug', 'warehouse-admin')->first();
        $warehouseAdmin->roles()->attach($role);

        $response = $this->actingAs($warehouseAdmin)->get(route('admin.settings.credentials'));

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHasErrors('error');
    }

    public function test_warehouse_admin_cannot_create_user_or_manage_roles(): void
    {
        $warehouseAdmin = User::factory()->create();
        $role = Role::where('slug', 'warehouse-admin')->first();
        $warehouseAdmin->roles()->attach($role);

        $userResponse = $this->actingAs($warehouseAdmin)->post('/admin/users', [
            'name' => 'Intruder User',
            'email' => 'intruder@globaltronics.net',
            'password' => 'Password123!',
        ]);

        $userResponse->assertRedirect(route('admin.dashboard'));
        $userResponse->assertSessionHasErrors('error');
        $this->assertDatabaseMissing('users', ['email' => 'intruder@globaltronics.net']);

        $roleResponse = $this->actingAs($warehouseAdmin)->post('/admin/roles', [
            'name' => 'Unauthorized Role',
            'description' => 'Should fail',
        ]);

        $roleResponse->assertRedirect(route('admin.dashboard'));
        $roleResponse->assertSessionHasErrors('error');
        $this->assertDatabaseMissing('roles', ['name' => 'Unauthorized Role']);
    }

    public function test_warehouse_admin_dashboard_hides_admin_credentials_actions(): void
    {
        $warehouseAdmin = User::factory()->create();
        $warehouseAdmin->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        $response = $this->actingAs($warehouseAdmin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Operations Overview');
        $response->assertDontSee('Manage accounts');
        $response->assertDontSee(route('admin.settings.credentials'));
    }

    public function test_inventory_module_is_available_and_sales_modules_are_unavailable(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'it-admin')->first());

        $this->actingAs($user)->get(route('admin.inventory.index'))->assertOk();
        $this->actingAs($user)->get('/admin/sales-orders')->assertNotFound();
        $this->actingAs($user)->get('/admin/sales-orders/reports')->assertNotFound();

        $this->assertTrue(Schema::hasTable('inventory_items'));
        $this->assertFalse(Schema::hasTable('sales_orders'));
        $this->assertFalse(Schema::hasTable('order_logs'));
        $this->assertFalse(Schema::hasColumn('users', 'is_admin'));
        $this->assertTrue(Schema::hasColumn('srf_requisitions', 'item_model'));
        $this->assertFalse(Schema::hasColumn('srf_requisitions', 'inventory_item_id'));
        $this->assertDatabaseMissing('roles', ['slug' => 'sales-executive']);
    }

    public function test_dashboard_renders_for_warehouse_admin(): void
    {
        $user = User::factory()->create();
        $role = Role::where('slug', 'warehouse-admin')->first();
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Operations Overview');
        $response->assertDontSee('5 OPERATIONAL WORKFLOW MODULES', false);
    }

    public function test_recent_srf_transactions_include_status_filters_and_rows(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        foreach (['approved', 'declined'] as $status) {
            SrfRequisition::create([
                'srf_number' => 'SRF-'.$status,
                'sso_number' => 'SSO-'.$status,
                'project_name' => strtoupper($status).' Project',
                'item_model' => strtoupper($status).'-ITEM',
                'quantity' => 1,
                'stock_status' => 'not_tracked',
                'status' => $status,
                'prepared_by' => 'Ariel Moro',
                'user_id' => $user->id,
            ]);
        }

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('data-srf-filter="approved"', false)
            ->assertSee('data-srf-filter="declined"', false)
            ->assertSee('data-srf-status="approved"', false)
            ->assertSee('data-srf-status="declined"', false)
            ->assertSee('SRF-approved')
            ->assertSee('SRF-declined')
            ->assertSee(route('admin.srf.pdf', urlencode('SRF-approved')), false)
            ->assertSee(route('admin.srf.pdf', urlencode('SRF-declined')), false);
    }

    public function test_dashboard_does_not_render_sop_workflow_engine(): void
    {
        $user = User::factory()->create();
        $role = Role::where('slug', 'warehouse-admin')->first();
        $user->roles()->attach($role);

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('Warehouse Operations &amp; Workflow Engine', false);
        $response->assertDontSee('Installation Project (Process Flow)', false);
    }

    public function test_ariel_moro_technical_role_cannot_access_admin_credentials(): void
    {
        $techUser = User::factory()->create([
            'name' => 'Ariel Moro',
            'email' => 'ariel.moro@globaltronics.net',
        ]);
        $techRole = Role::where('slug', 'technical')->first();
        $techUser->roles()->attach($techRole);

        $this->assertFalse($techUser->canAccessAdminCredentials());
        $this->assertTrue($techUser->isTechnical());

        // Attempting to access Admin Credentials redirects with error
        $response = $this->actingAs($techUser)->get(route('admin.settings.credentials'));
        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHasErrors('error');
    }

    public function test_only_ariel_moro_sees_create_srf_action_on_approved_srf_page(): void
    {
        $technicalRole = Role::where('slug', 'technical')->first();

        $ariel = User::factory()->create([
            'name' => 'Ariel Moro',
            'email' => 'ariel.moro@globaltronics.net',
        ]);
        $ariel->roles()->attach($technicalRole);

        $otherTechnical = User::factory()->create([
            'email' => 'technical.user@globaltronics.net',
        ]);
        $otherTechnical->roles()->attach($technicalRole);

        $this->actingAs($ariel)
            ->get(route('admin.srf.approved'))
            ->assertOk()
            ->assertSee('Create SRF')
            ->assertSee('data-srf-create-url=', false);

        $this->actingAs($otherTechnical)
            ->get(route('admin.srf.approved'))
            ->assertOk()
            ->assertDontSee('Create SRF');
    }

    public function test_technical_user_can_submit_installation_srf_requisition(): void
    {
        $techUser = User::factory()->create();
        $techUser->roles()->attach(Role::where('slug', 'technical')->first());

        $response = $this->actingAs($techUser)->post(route('admin.operations.installation.srf'), [
            'project_name' => 'SM Mall of Asia Main Atrium',
            'sso_number' => 'SSO-2026-9021',
            'srf_number' => 'SRF-2026-0042',
            'items' => [[
                'item_model' => 'P2.5 INDOOR LED',
                'item_manufacturer' => 'Globaltronics',
                'item_category' => 'LED DISPLAY',
                'item_description' => 'Indoor display panel',
                'quantity' => 10,
                'uom' => 'PCS',
            ]],
            'prepared_by' => $techUser->name,
            'noted_by' => 'Joshua Labios / Felix Tumambing',
            'pre_approved_by' => 'Teddymar Bajeta',
            'approved_by' => 'Macy Guido Lee',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('srf_requisitions', [
            'srf_number' => 'SRF-2026-0042',
            'item_model' => 'P2.5 INDOOR LED',
            'item_manufacturer' => 'Globaltronics',
            'item_category' => 'LED DISPLAY',
            'item_description' => 'Indoor display panel',
            'quantity' => 10,
            'stock_status' => 'not_tracked',
            'status' => 'pending',
        ]);
    }

    public function test_srf_creation_form_uses_compact_requested_items_list(): void
    {
        $techUser = User::factory()->create();
        $techUser->roles()->attach(Role::where('slug', 'technical')->first());

        $this->actingAs($techUser)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Add to requested items')
            ->assertSee('id="srfItems"', false)
            ->assertSee('0 items added')
            ->assertDontSee('items[0][item_model]', false);
    }

    public function test_srf_form_suggests_only_the_users_previous_project_and_client_names(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'technical')->first());
        $otherUser = User::factory()->create();
        $project = 'Project <Example>';
        $client = 'Client "Example"';

        foreach ([
            [$user->id, $project, $client],
            [$user->id, $project, $client],
            [$user->id, '0', ' '],
            [$otherUser->id, 'Other user project', 'Other user client'],
        ] as $index => [$userId, $projectName, $clientName]) {
            SrfRequisition::create([
                'srf_number' => 'SRF-SUGGESTION-'.$index,
                'sso_number' => 'SSO-SUGGESTION-'.$index,
                'user_id' => $userId,
                'project_name' => $projectName,
                'client' => $clientName,
                'item_model' => 'Test item',
                'quantity' => 1,
                'prepared_by' => 'Test user',
            ]);
        }

        $response = $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $this->assertSame(1, $xpath->query('//input[@name="project_name" and @list="srfProjectSuggestions"]')->length);
        $this->assertSame(1, $xpath->query('//input[@name="client" and @list="srfClientSuggestions"]')->length);
        $projects = [];
        foreach ($xpath->query('//datalist[@id="srfProjectSuggestions"]/option') as $option) {
            if ($option instanceof \DOMElement) {
                $projects[] = $option->getAttribute('value');
            }
        }
        $clients = [];
        foreach ($xpath->query('//datalist[@id="srfClientSuggestions"]/option') as $option) {
            if ($option instanceof \DOMElement) {
                $clients[] = $option->getAttribute('value');
            }
        }
        $this->assertEqualsCanonicalizing([$project, '0'], $projects);
        $this->assertSame([$client], $clients);
        $this->assertSame(0, $xpath->query('//datalist[@id="srfProjectSuggestions"]/*[not(self::option)]')->length);
    }

    public function test_srf_form_offers_active_warehouses_for_inventory_search(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-staff')->first());
        WarehouseLocation::factory()->create(['name' => 'SRF Search Warehouse']);
        WarehouseLocation::factory()->create(['name' => 'Inactive Search Warehouse', 'is_active' => false]);

        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertSee('SRF Search Warehouse')
            ->assertDontSee('Inactive Search Warehouse')
            ->assertSee(route('admin.operations.installation.srf.items'))
            ->assertSee('Manual entry remains available');
    }

    public function test_srf_inventory_search_is_filtered_by_warehouse_and_search_term(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-staff')->first());
        $warehouse = WarehouseLocation::factory()->create();
        $otherWarehouse = WarehouseLocation::factory()->create();
        $item = InventoryItem::create([
            'warehouse_location_id' => $warehouse->id,
            'po_sku_number' => 'SKU-SRF-123',
            'model_pixel_pitch' => 'Panel Model',
            'manufacturer' => 'Example Manufacturer',
            'item_description' => 'Display panel',
            'unit_of_measurement' => 'PCS',
            'sub_location' => 'Second floor',
        ]);
        InventoryItem::create(['warehouse_location_id' => $otherWarehouse->id, 'po_sku_number' => 'SKU-SRF-123', 'item_description' => 'Other warehouse']);
        InventoryItem::create(['warehouse_location_id' => $warehouse->id, 'po_sku_number' => 'SKU-SRF-123', 'item_description' => 'Deleted item'])->delete();
        InventoryItem::create(['warehouse_location_id' => $warehouse->id, 'po_sku_number' => 'UNRELATED', 'item_description' => 'Unrelated item']);

        $this->actingAs($user)->getJson(route('admin.operations.installation.srf.items', [
            'warehouse' => $warehouse->id,
            'search' => 'SKU-SRF-123',
        ]))->assertOk()
            ->assertJsonCount(1, 'items')
            ->assertJsonPath('items.0.id', $item->id)
            ->assertJsonPath('items.0.model_pixel_pitch', 'Panel Model')
            ->assertJsonPath('items.0.manufacturer', 'Example Manufacturer')
            ->assertJsonPath('items.0.item_description', 'Display panel')
            ->assertJsonPath('items.0.unit_of_measurement', 'PCS')
            ->assertJsonPath('items.0.sub_location', 'Second floor')
            ->assertJsonPath('has_more', false);
    }

    public function test_srf_inventory_search_requires_srf_permission_and_valid_active_warehouse(): void
    {
        $warehouse = WarehouseLocation::factory()->create(['is_active' => false]);
        $user = User::factory()->create();

        $this->getJson(route('admin.operations.installation.srf.items'))->assertUnauthorized();
        $this->actingAs($user)->getJson(route('admin.operations.installation.srf.items'))->assertForbidden();

        $user->roles()->attach(Role::where('slug', 'warehouse-staff')->first());
        $user->unsetRelation('roles');
        $this->getJson(route('admin.operations.installation.srf.items', [
            'warehouse' => $warehouse->id,
            'search' => 'panel',
        ]))->assertUnprocessable()->assertJsonValidationErrors('warehouse');
    }

    public function test_technical_srf_users_can_search_warehouse_inventory_and_enter_items_manually(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'technical')->first());
        $warehouse = WarehouseLocation::factory()->create();
        $item = InventoryItem::create([
            'warehouse_location_id' => $warehouse->id,
            'item_description' => 'Panel for technical users',
        ]);

        $this->actingAs($user)->get(route('admin.dashboard'))
            ->assertSee('Add to requested items')
            ->assertSee('Search warehouse inventory')
            ->assertSee($warehouse->name);

        $this->getJson(route('admin.operations.installation.srf.items', [
            'warehouse' => $warehouse->id,
            'search' => 'panel',
        ]))->assertOk()->assertJsonPath('items.0.id', $item->id);
    }

    public function test_srf_inventory_search_limits_results_and_reports_more_matches(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-staff')->first());
        $warehouse = WarehouseLocation::factory()->create();
        for ($index = 0; $index < 51; $index++) {
            InventoryItem::create([
                'warehouse_location_id' => $warehouse->id,
                'item_description' => 'Panel '.$index,
            ]);
        }

        $this->actingAs($user)->getJson(route('admin.operations.installation.srf.items', [
            'warehouse' => $warehouse->id,
            'search' => 'Panel',
        ]))->assertOk()->assertJsonCount(50, 'items')->assertJsonPath('has_more', true);
    }

    public function test_srf_creation_form_offers_only_supported_departments(): void
    {
        $techUser = User::factory()->create();
        $techUser->roles()->attach(Role::where('slug', 'technical')->first());

        $response = $this->actingAs($techUser)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('name="department"', false);
        foreach (['TECHNICAL', 'IT', 'SALES', 'PURCHASING'] as $department) {
            $response->assertSee('<option value="'.$department.'"', false);
        }

        $response->assertDontSee('<option value="WAREHOUSE"', false);
    }

    public function test_srf_rejects_unsupported_department(): void
    {
        $techUser = User::factory()->create();
        $techUser->roles()->attach(Role::where('slug', 'technical')->first());

        $this->actingAs($techUser)
            ->post(route('admin.operations.installation.srf'), [
                'department' => 'WAREHOUSE',
                'items' => [[
                    'item_model' => 'INVALID-DEPARTMENT-ITEM',
                    'quantity' => 1,
                ]],
                'prepared_by' => $techUser->name,
            ])
            ->assertSessionHasErrors('department');
    }

    public function test_srf_signatories_are_selected_by_department(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        $expectedSignatories = [
            'TECHNICAL' => ['Joshua Labios', 'Teddy Mar Bajeta', 'Macy Guido Lee'],
            'IT' => ['Stephanie Refe', 'Paz Liquigan', 'Macy Guido Lee'],
            'SALES' => ['Anne Libo-on', 'Teddy Bajeta', 'Macy Guido Lee'],
            'PURCHASING' => ['Darriane Imperial', 'Teddy Bajeta', 'Macy Guido Lee'],
        ];

        foreach ($expectedSignatories as $department => [$preparedBy, $preApprovedBy, $approvedBy]) {
            $srfNumber = 'SRF-'.$department;

            $this->actingAs($user)->post(route('admin.operations.installation.srf'), [
                'department' => $department,
                'srf_number' => $srfNumber,
                'items' => [[
                    'item_model' => $department.'-ITEM',
                    'quantity' => 1,
                ]],
            ])->assertRedirect(route('admin.dashboard'));

            $this->assertDatabaseHas('srf_requisitions', [
                'srf_number' => $srfNumber,
                'department' => $department,
                'prepared_by' => $preparedBy,
                'pre_approved_by' => $preApprovedBy,
                'approved_by' => $approvedBy,
            ]);
        }
    }

    public function test_joshua_and_ariel_receive_srf_request_and_decision_notifications(): void
    {
        $joshua = User::factory()->create([
            'name' => 'Joshua Labios',
            'email' => 'joshua.labios@globaltronics.net',
        ]);
        $joshua->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        $ariel = User::factory()->create([
            'name' => 'Ariel Moro',
            'email' => 'ariel.moro@globaltronics.net',
        ]);
        $ariel->roles()->attach(Role::where('slug', 'technical')->first());

        $this->actingAs($ariel)->post(route('admin.operations.installation.srf'), [
            'project_name' => 'SRF Notification Project',
            'srf_number' => 'SRF-NOTIFY-001',
            'items' => [[
                'item_model' => 'NOTIFICATION-PANEL',
                'quantity' => 1,
                'uom' => 'PCS',
            ]],
            'prepared_by' => 'Ariel Moro',
        ])->assertRedirect(route('admin.dashboard'));

        foreach ([$joshua, $ariel] as $recipient) {
            $this->assertDatabaseHas('transaction_notifications', [
                'user_id' => $recipient->id,
                'type' => 'srf_submitted',
                'reference_id' => 'SRF-NOTIFY-001',
                'is_read' => false,
            ]);
        }

        $srf = SrfRequisition::where('srf_number', 'SRF-NOTIFY-001')->firstOrFail();

        $this->actingAs($joshua)->post(route('admin.operations.installation.srf.verify', $srf), [
            'decision' => 'approved',
        ])->assertRedirect(route('admin.dashboard'));

        foreach ([$joshua, $ariel] as $recipient) {
            $this->assertDatabaseHas('transaction_notifications', [
                'user_id' => $recipient->id,
                'type' => 'srf_approved',
                'reference_id' => 'SRF-NOTIFY-001',
                'is_read' => false,
            ]);
        }

        $this->assertDatabaseMissing('transaction_notifications', [
            'user_id' => null,
            'reference_id' => 'SRF-NOTIFY-001',
        ]);

        $this->actingAs($joshua)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Open notifications')
            ->assertSee('Notifications')
            ->assertSee('SRF-NOTIFY-001');
    }

    public function test_auto_generated_srf_number_starts_at_2026_0957(): void
    {
        $techUser = User::factory()->create();
        $techUser->roles()->attach(Role::where('slug', 'technical')->first());

        $response = $this->actingAs($techUser)->get(route('admin.dashboard'));
        $response->assertOk();
        $expectedFirstSrf = date('Y').' - 0957';
        $response->assertSee($expectedFirstSrf);

        $submitResponse = $this->actingAs($techUser)->post(route('admin.operations.installation.srf'), [
            'items' => [[
                'item_model' => 'P2.5 INDOOR LED',
                'quantity' => 5,
                'uom' => 'PCS',
            ]],
            'prepared_by' => $techUser->name,
        ]);

        $submitResponse->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('srf_requisitions', [
            'srf_number' => $expectedFirstSrf,
            'item_model' => 'P2.5 INDOOR LED',
            'stock_status' => 'not_tracked',
        ]);
    }

    public function test_technical_user_can_submit_multi_item_srf_requisition(): void
    {
        $techUser = User::factory()->create();
        $techUser->roles()->attach(Role::where('slug', 'technical')->first());

        $srfNumber = '2026 - 0957';
        $response = $this->actingAs($techUser)->post(route('admin.operations.installation.srf'), [
            'srf_number' => $srfNumber,
            'project_name' => 'Robinsons Galleria Cebu',
            'po_number' => 'PO-2026-9901',
            'prepared_by' => $techUser->name,
            'items' => [
                [
                    'item_model' => 'P2.5 INDOOR LED MODULE',
                    'item_manufacturer' => 'Globaltronics',
                    'quantity' => 12,
                    'uom' => 'PCS',
                    'remarks' => 'Batch A modules with testing required',
                ],
                [
                    'item_model' => 'NOVASTAR VX4S CONTROLLER',
                    'item_manufacturer' => 'NovaStar',
                    'quantity' => 2,
                    'uom' => 'UNITS',
                    'remarks' => 'Pre-configured controllers',
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $response->assertSessionHas('status');
        $this->assertDatabaseHas('srf_requisitions', [
            'srf_number' => $srfNumber,
            'item_model' => 'P2.5 INDOOR LED MODULE',
            'item_manufacturer' => 'Globaltronics',
            'quantity' => 12,
            'stock_status' => 'not_tracked',
            'status' => 'pending',
        ]);
        $this->assertDatabaseHas('srf_requisitions', [
            'srf_number' => $srfNumber,
            'item_model' => 'NOVASTAR VX4S CONTROLLER',
            'quantity' => 2,
            'uom' => 'UNITS',
            'stock_status' => 'not_tracked',
            'status' => 'pending',
        ]);

        $adminUser = User::factory()->create();
        $adminUser->roles()->attach(Role::where('slug', 'warehouse-admin')->first());
        $srf = SrfRequisition::where('srf_number', $srfNumber)->firstOrFail();

        $verifyResponse = $this->actingAs($adminUser)->post(route('admin.operations.installation.srf.verify', $srf), [
            'verification_notes' => 'All items picked and staged.',
        ]);

        $verifyResponse->assertRedirect(route('admin.dashboard'));
        $this->assertSame(2, SrfRequisition::where('srf_number', $srfNumber)->where('status', 'approved')->count());
    }

    public function test_technical_user_dashboard_does_not_see_warehouse_operations_workflow_engine_or_department_management(): void
    {
        $tech = User::factory()->create();
        $tech->roles()->attach(Role::where('slug', 'technical')->first());

        $response = $this->actingAs($tech)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Operations Overview');
        $response->assertSee('Requisitions');
        $response->assertSee('Create Stock Requisition Form');
        $response->assertSee('id="installationSrfModal"', false);
        $response->assertDontSee('Warehouse Operations &amp; Workflow Engine', false);
        $response->assertDontSee('Sales Order');
        $response->assertSee('Inventory List');
    }

    public function test_technical_user_can_submit_srf_and_it_shows_in_dashboard_summary(): void
    {
        $tech = User::factory()->create();
        $tech->roles()->attach(Role::where('slug', 'technical')->first());

        $response = $this->actingAs($tech)->post(route('admin.operations.installation.srf'), [
            'client' => 'SM Megamall Curved LED',
            'po_number' => 'PO-2026-9912',
            'date_needed' => '2026-10-15',
            'requisition_date' => '2026-10-06',
            'srf_number' => 'SRF-2026-9001',
            'sso_number' => 'SSO-2026-1001',
            'items' => [[
                'item_model' => 'P10 OUTDOOR SCREEN',
                'item_category' => 'OUTDOOR LED PANELS',
                'quantity' => 10,
                'uom' => 'PCS',
                'remarks' => 'Urgent outdoor display staging with harnesses',
            ]],
            'prepared_by' => $tech->name,
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('srf_requisitions', [
            'srf_number' => 'SRF-2026-9001',
            'sso_number' => 'SSO-2026-1001',
            'client' => 'SM Megamall Curved LED',
            'po_number' => 'PO-2026-9912',
            'item_model' => 'P10 OUTDOOR SCREEN',
            'uom' => 'PCS',
            'remarks' => 'Urgent outdoor display staging with harnesses',
            'status' => 'pending',
            'stock_status' => 'not_tracked',
        ]);

        $dashResponse = $this->actingAs($tech)->get('/admin/dashboard');
        $dashResponse->assertOk();
        $dashResponse->assertSee('SRF-2026-9001');
        $dashResponse->assertSee('SM Megamall Curved LED');
        $dashResponse->assertSee('P10 OUTDOOR SCREEN');
        $dashResponse->assertSee('Pending');

        $warehouseAdmin = User::factory()->create();
        $warehouseAdmin->roles()->attach(Role::where('slug', 'warehouse-admin')->first());
        $srf = SrfRequisition::where('srf_number', 'SRF-2026-9001')->firstOrFail();
        $verifyResponse = $this->actingAs($warehouseAdmin)->post(route('admin.operations.installation.srf.verify', $srf), [
            'verification_notes' => 'Approved for staging.',
        ]);

        $verifyResponse->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('srf_requisitions', ['id' => $srf->id, 'status' => 'approved']);
    }

    public function test_srf_form_accepts_manual_item_details_without_inventory_search(): void
    {
        $tech = User::factory()->create();
        $tech->roles()->attach(Role::where('slug', 'technical')->first());

        $response = $this->actingAs($tech)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertSee('Model / item name');
        $response->assertSee('Manufacturer');
        $response->assertSee('item_model');
        $response->assertDontSee('item-search-input');
        $response->assertDontSee('Search inventory');
    }

    public function test_dashboard_summarizes_multi_item_srf_with_live_item_count(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        foreach ([['PANEL-X1', 20, 'PCS'], ['CONTROLLER-Y2', 4, 'UNITS']] as [$model, $quantity, $uom]) {
            SrfRequisition::create([
                'srf_number' => '2026 - 1100',
                'sso_number' => 'SSO-2026-0200',
                'project_name' => 'Ayala Mall Cinema Project',
                'client' => 'Ayala Land',
                'po_number' => 'PO-2026-5501',
                'date_needed' => now()->addDays(3),
                'requisition_date' => now(),
                'item_model' => $model,
                'quantity' => $quantity,
                'uom' => $uom,
                'stock_status' => 'not_tracked',
                'status' => 'pending',
                'prepared_by' => 'Ariel Moro',
                'user_id' => $user->id,
            ]);
        }

        $response = $this->actingAs($user)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('2026 - 1100');
        $response->assertSee('PANEL-X1');
        $response->assertSee('+1 more');
        $response->assertDontSee('Launch Stock Requisition Form (SRF)');
        $response->assertSee('Approvals');
    }

    public function test_approved_srf_page_lists_verified_requisitions(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        SrfRequisition::create([
            'srf_number' => '2026 - 1200',
            'sso_number' => 'SSO-2026-0300',
            'project_name' => 'BGC Taguig Tower Project',
            'client' => 'BGC Estates',
            'po_number' => 'PO-2026-7788',
            'date_needed' => now()->addDays(2),
            'requisition_date' => now(),
            'item_model' => 'PANEL-APPROVED-100',
            'item_manufacturer' => 'Globaltronics',
            'quantity' => 15,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'approved',
            'prepared_by' => 'Ariel Moro',
            'verified_by_user_id' => $user->id,
            'verified_by_name' => 'Joshua Labios',
            'verified_at' => now(),
            'verification_notes' => 'Tested and staged.',
            'user_id' => $user->id,
            'remarks' => 'Verified and ready for dispatch',
        ]);

        $response = $this->actingAs($user)->get(route('admin.srf.approved'));

        $response->assertOk();
        $response->assertSee('Approved SRF Summary');
        $response->assertSee('2026 - 1200');
        $response->assertSee('SSO-2026-0300');
        $response->assertSee('BGC Estates');
        $response->assertSee('PO-2026-7788');
        $response->assertSee('PANEL-APPROVED-100');
        $response->assertSee('15');
        $response->assertSee('PCS');
        $response->assertSee('Joshua Labios');
        $response->assertSee('Tested and staged.');
    }

    public function test_warehouse_admin_can_approve_srf_without_changing_item_details(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'warehouse-admin')->first());
        $srf = SrfRequisition::create([
            'srf_number' => '2026 - 1300',
            'sso_number' => 'SSO-2026-1300',
            'project_name' => 'Ayala Malls Project',
            'client' => 'Ayala Land',
            'item_model' => 'PANEL-SNAPSHOT',
            'quantity' => 10,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'pending',
            'prepared_by' => 'Ariel Moro',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.operations.installation.srf.verify', $srf), [
            'decision' => 'approved',
            'verification_notes' => 'Approved for staging.',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $srf->refresh();
        $this->assertSame('approved', $srf->status);
        $this->assertSame('PANEL-SNAPSHOT', $srf->item_model);
        $this->assertSame(10, $srf->quantity);
        $this->assertSame('not_tracked', $srf->stock_status);
        $this->assertSame($admin->name, $srf->verified_by_name);
    }

    public function test_executive_can_finally_approve_an_srf(): void
    {
        $executive = User::factory()->create();
        $executive->roles()->attach(Role::where('slug', 'executive')->firstOrFail());
        $srf = new SrfRequisition([
            'srf_number' => '2026 - 1304',
            'sso_number' => 'SSO-2026-1304',
            'project_name' => 'Executive approval project',
            'item_model' => 'EXECUTIVE-APPROVAL-ITEM',
            'quantity' => 1,
            'stock_status' => 'not_tracked',
            'status' => 'pending',
            'prepared_by' => 'Ariel Moro',
            'user_id' => User::factory()->create()->id,
        ]);
        if (Schema::hasColumn('srf_requisitions', 'inventory_item_id')) {
            $srf->inventory_item_id = InventoryItem::factory()->create()->id;
        }
        $srf->saveOrFail();

        $this->actingAs($executive)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.operations.installation.srf.verify', $srf));

        $this->post(route('admin.operations.installation.srf.verify', $srf), [
            'decision' => 'approved',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertDatabaseHas('srf_requisitions', [
            'id' => $srf->id,
            'status' => 'approved',
            'verified_by_user_id' => $executive->id,
            'verified_by_name' => $executive->name,
        ]);
    }

    public function test_dashboard_shows_srf_approval_actions_only_to_authorized_users(): void
    {
        $srf = SrfRequisition::create([
            'srf_number' => '2026 - 1305',
            'sso_number' => 'SSO-2026-1305',
            'project_name' => 'Approval Queue Project',
            'item_model' => 'PANEL-APPROVAL-UI',
            'quantity' => 1,
            'stock_status' => 'not_tracked',
            'status' => 'pending',
            'prepared_by' => 'Ariel Moro',
            'user_id' => User::factory()->create()->id,
        ]);

        $joshua = User::factory()->create();
        $joshua->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        $this->actingAs($joshua)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Approve')
            ->assertSee(route('admin.operations.installation.srf.verify', $srf))
            ->assertSee('requires approval')
            ->assertDontSee('System Alerts &amp; Action Queue', false);

        $ariel = User::factory()->create();
        $ariel->roles()->attach(Role::where('slug', 'technical')->first());

        $this->actingAs($ariel)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee(route('admin.operations.installation.srf.verify', $srf));

        $this->actingAs($ariel)
            ->post(route('admin.operations.installation.srf.verify', $srf), [
                'decision' => 'approved',
            ])
            ->assertForbidden();
    }

    public function test_warehouse_admin_can_decline_srf_without_inventory_restoration(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'warehouse-admin')->first());
        $srf = SrfRequisition::create([
            'srf_number' => '2026 - 1301',
            'sso_number' => 'SSO-2026-1301',
            'project_name' => 'Megamall Tower Project',
            'client' => 'SM Prime',
            'item_model' => 'PANEL-SNAPSHOT',
            'quantity' => 10,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'pending',
            'prepared_by' => 'Ariel Moro',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.operations.installation.srf.verify', $srf), [
            'decision' => 'declined',
            'verification_notes' => 'Project cancelled by client.',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $srf->refresh();
        $this->assertSame('declined', $srf->status);
        $this->assertSame('PANEL-SNAPSHOT', $srf->item_model);
        $this->assertSame('not_tracked', $srf->stock_status);
    }

    public function test_warehouse_admin_can_place_srf_on_hold(): void
    {
        $admin = User::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'warehouse-admin')->first());
        $srf = SrfRequisition::create([
            'srf_number' => '2026 - 1302',
            'sso_number' => 'SSO-2026-1302',
            'project_name' => 'Robinsons Galleria Project',
            'client' => 'Robinsons Land',
            'item_model' => 'PANEL-SNAPSHOT',
            'quantity' => 5,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'pending',
            'prepared_by' => 'Ariel Moro',
            'user_id' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->post(route('admin.operations.installation.srf.verify', $srf), [
            'decision' => 'on_hold',
            'verification_notes' => 'Awaiting confirmation on specs.',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertSame('on_hold', $srf->fresh()->status);
    }

    public function test_user_can_view_and_download_srf_pdf(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        SrfRequisition::create([
            'srf_number' => '2026 - 1500',
            'sso_number' => 'SSO-2026-0600',
            'project_name' => 'Ayala Malls Manila Bay Project',
            'client' => 'Ayala Land Corporation',
            'po_number' => 'PO-2026-8899',
            'date_needed' => now()->addDays(5),
            'requisition_date' => now(),
            'item_model' => 'PANEL-PDF-VERIFY',
            'item_manufacturer' => 'Globaltronics',
            'item_category' => 'LED DISPLAY',
            'item_description' => 'Outdoor LED panel',
            'quantity' => 12,
            'uom' => 'PCS',
            'stock_status' => 'not_tracked',
            'status' => 'approved',
            'department' => 'TECHNICAL',
            'prepared_by' => 'Ariel Moro',
            'noted_by' => 'Joshua Labios / Felix Tumambing',
            'pre_approved_by' => 'Teddy Mar Bajeta',
            'approved_by' => 'Macy Guido Lee',
            'verified_by_user_id' => $user->id,
            'verified_by_name' => 'Felix Tumambing',
            'verified_at' => now(),
            'verification_notes' => 'Allocated and staged.',
            'user_id' => $user->id,
            'remarks' => 'Urgent mall display installation',
        ]);

        $response = $this->actingAs($user)->get(route('admin.srf.pdf', urlencode('2026 - 1500')));

        $response->assertOk();
        $response->assertSee('STOCK REQUISITION FORM');
        $response->assertSee('2026 - 1500');
        $response->assertSee('SSO-2026-0600');
        $response->assertSee('Ayala Land Corporation');
        $response->assertSee('PO-2026-8899');
        $response->assertSee('PANEL-PDF-VERIFY');
        $response->assertSee('Globaltronics');
        $response->assertSee('Outdoor LED panel');
        $response->assertSee('12');
        $response->assertSee('SIGNATORIES');
        $response->assertSee('Joshua Labios');
        $response->assertSee('Teddy Mar Bajeta');
        $response->assertSee('Macy Guido Lee');
        $response->assertDontSee('Ariel Moro');
    }

    public function test_srf_submission_and_pdf_with_sales_department(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        $response = $this->actingAs($user)->post(route('admin.operations.installation.srf'), [
            'srf_number' => '2026 - 2000',
            'sso_number' => 'SSO-2026-2000',
            'project_name' => 'Sales Demo Project',
            'client' => 'SM Prime Holdings',
            'department' => 'SALES',
            'prepared_by' => 'Anne Libo-on',
            'noted_by' => 'Bernadette Federez',
            'pre_approved_by' => 'Teddy Bajeta',
            'approved_by' => 'Macy Guido Lee',
            'items' => [[
                'item_model' => 'DISPLAY-DEMO-1',
                'quantity' => 5,
                'uom' => 'PCS',
                'remarks' => 'Sales display units',
            ]],
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('srf_requisitions', [
            'srf_number' => '2026 - 2000',
            'department' => 'SALES',
            'item_model' => 'DISPLAY-DEMO-1',
            'stock_status' => 'not_tracked',
        ]);

        $pdfResponse = $this->actingAs($user)->get(route('admin.srf.pdf', urlencode('2026 - 2000')));
        $pdfResponse->assertOk();
        $pdfResponse->assertSee('Anne Libo-on');
        $pdfResponse->assertSee('Teddy Bajeta');
        $pdfResponse->assertSee('Macy Guido Lee');
        $pdfResponse->assertSee('DISPLAY-DEMO-1');
    }

    public function test_srf_submission_and_pdf_with_it_department(): void
    {
        $user = User::factory()->create();
        $user->roles()->attach(Role::where('slug', 'warehouse-admin')->first());

        $response = $this->actingAs($user)->post(route('admin.operations.installation.srf'), [
            'srf_number' => '2026 - 3000',
            'sso_number' => 'SSO-2026-3000',
            'project_name' => 'IT Infrastructure Upgrade',
            'client' => 'Internal IT Office',
            'department' => 'IT',
            'prepared_by' => 'Stephanie Refe',
            'noted_by' => 'Paz Liquigan',
            'pre_approved_by' => 'Teddy Bajeta',
            'approved_by' => 'Macy Guido Lee',
            'items' => [[
                'item_model' => 'NETWORK-TEST-UNIT',
                'quantity' => 2,
                'uom' => 'PCS',
                'remarks' => 'R&D testing units',
            ]],
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertDatabaseHas('srf_requisitions', [
            'srf_number' => '2026 - 3000',
            'department' => 'IT',
            'item_model' => 'NETWORK-TEST-UNIT',
            'prepared_by' => 'Stephanie Refe',
        ]);

        $pdfResponse = $this->actingAs($user)->get(route('admin.srf.pdf', urlencode('2026 - 3000')));
        $pdfResponse->assertOk();
        $pdfResponse->assertSee('IT');
        $pdfResponse->assertSee('NETWORK-TEST-UNIT');
        $pdfResponse->assertSee('Stephanie Refe');
    }
}
