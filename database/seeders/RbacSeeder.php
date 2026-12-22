<?php

namespace Database\Seeders;

use App\Models\Module;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RbacSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $marker = 'rbac-seeder.running';
        app()->instance($marker, true);

        try {
            if (Role::query()->whereNotNull('code')->count() !== 8) {
                $this->call(RoleSeeder::class);
            }

            $modules = [
                ['Inventory', 'inventory_dashboard', 'Dashboard'],
                ['Inventory', 'inventory_list', 'Inventory List'],
                ['Inventory', 'assemblies', 'Assemblies'],
                ['Warehouse', 'warehouse_branches', 'Branches'],
                ['Warehouse', 'stock_in', 'Stock In'],
                ['Warehouse', 'stock_out', 'Stock Out'],
                ['Projects', 'projects', 'Projects'],
                ['Logistics', 'receiving', 'Receiving'],
                ['Logistics', 'delivery_receipts', 'Delivery Receipts'],
                ['Importation', 'import_shipments', 'Shipments & BL'],
                ['Importation', 'customs_clearance', 'Customs Clearance'],
                ['Importation', 'landed_costing', 'Landed Costing, Brokerage & Duties'],
                ['Procurement', 'requisitions_srf', 'Requisitions / SRF'],
                ['Procurement', 'purchase_requests', 'Purchase Requests'],
                ['Procurement', 'purchase_orders', 'Purchase Orders'],
                ['Procurement', 'payment_requests', 'Payment Requests'],
                ['Approvals', 'approved_srfs', 'Approved SRFs'],
                ['Master Data', 'master_items', 'Items'],
                ['Master Data', 'item_entry', 'Item Entry'],
                ['Master Data', 'item_override', 'Item Override'],
                ['Reports', 'reports', 'Reports'],
                ['Settings', 'settings_users_roles', 'Users, Roles & Permissions'],
                ['Dashboard', 'my_dashboard', 'My Dashboard'],
            ];

            foreach ($modules as [$groupName, $slug, $label]) {
                Module::updateOrCreate(
                    ['slug' => $slug],
                    ['group_name' => $groupName, 'label' => $label],
                );
            }

            $view = static fn (string $scope = 'ALL'): array => [
                'can_view' => true,
                'can_create' => false,
                'can_edit' => false,
                'can_delete' => false,
                'can_approve' => false,
                'scope' => $scope,
            ];
            $full = static fn (string $scope = 'ALL'): array => [
                'can_view' => true,
                'can_create' => true,
                'can_edit' => true,
                'can_delete' => true,
                'can_approve' => true,
                'scope' => $scope,
            ];
            $viewEdit = static fn (string $scope = 'ALL'): array => [
                'can_view' => true,
                'can_create' => false,
                'can_edit' => true,
                'can_delete' => false,
                'can_approve' => false,
                'scope' => $scope,
            ];
            $viewApprove = static fn (string $scope = 'ALL'): array => [
                'can_view' => true,
                'can_create' => false,
                'can_edit' => false,
                'can_delete' => false,
                'can_approve' => true,
                'scope' => $scope,
            ];
            $createView = static fn (string $scope = 'ALL'): array => [
                'can_view' => true,
                'can_create' => true,
                'can_edit' => false,
                'can_delete' => false,
                'can_approve' => false,
                'scope' => $scope,
            ];
            $createEditView = static fn (string $scope = 'ALL'): array => [
                'can_view' => true,
                'can_create' => true,
                'can_edit' => true,
                'can_delete' => false,
                'can_approve' => false,
                'scope' => $scope,
            ];
            $none = static fn (): array => [
                'can_view' => false,
                'can_create' => false,
                'can_edit' => false,
                'can_delete' => false,
                'can_approve' => false,
                'scope' => 'NONE',
            ];

            $allOthersView = ['default' => $view()];
            $matrix = [
                'my_dashboard' => [
                    'default' => $view('OWN'),
                    'ADMIN' => $full(),
                    'MANAGEMENT' => $full(),
                ],
                'inventory_dashboard' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'WAREHOUSE' => $view('BRANCH'),
                ],
                'inventory_list' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'WAREHOUSE' => $full('BRANCH'),
                ],
                'assemblies' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'WAREHOUSE' => $full('BRANCH'),
                ],
                'warehouse_branches' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'WAREHOUSE' => $full('BRANCH'),
                    'MANAGEMENT' => $view(),
                ],
                'stock_in' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'WAREHOUSE' => $full('BRANCH'),
                    'MANAGEMENT' => $view(),
                ],
                'stock_out' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'WAREHOUSE' => $full('BRANCH'),
                    'LOGISTICS' => $createView(),
                    'MANAGEMENT' => $view(),
                ],
                'projects' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'MANAGEMENT' => $full(),
                    'PROJECTS' => $full('OWN'),
                ],
                'receiving' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'LOGISTICS' => $full(),
                    'WAREHOUSE' => [
                        'can_view' => true, 'can_create' => false, 'can_edit' => true,
                        'can_delete' => false, 'can_approve' => true, 'scope' => 'BRANCH',
                    ],
                    'PROJECTS' => $view('OWN'),
                ],
                'delivery_receipts' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'LOGISTICS' => $full(),
                    'WAREHOUSE' => $view('BRANCH'),
                    'PROJECTS' => $view('OWN'),
                ],
                'import_shipments' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'IMPORTATION' => $full(),
                    'WAREHOUSE' => $view('BRANCH'),
                    'PROJECTS' => $none(),
                ],
                'customs_clearance' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'IMPORTATION' => $full(),
                    'WAREHOUSE' => $none(),
                    'PROJECTS' => $none(),
                ],
                'landed_costing' => [
                    'default' => $none(),
                    'ADMIN' => $full(),
                    'FINANCE' => $full(),
                    'IMPORTATION' => $createEditView(),
                    'PROCUREMENT' => $view(),
                    'MANAGEMENT' => $view(),
                ],
                'requisitions_srf' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'MANAGEMENT' => $viewApprove(),
                    'PROJECTS' => $createView('OWN'),
                    'PROCUREMENT' => $viewEdit(),
                    'WAREHOUSE' => $viewEdit(),
                ],
                'purchase_requests' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'MANAGEMENT' => $viewApprove(),
                    'PROCUREMENT' => $full(),
                    'PROJECTS' => $createView('OWN'),
                    'WAREHOUSE' => $createView('BRANCH'),
                    'LOGISTICS' => $none(),
                ],
                'purchase_orders' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'PROCUREMENT' => $createEditView(),
                    'FINANCE' => $viewApprove(),
                    'MANAGEMENT' => $viewApprove(),
                    'PROJECTS' => $none(),
                ],
                'payment_requests' => [
                    'default' => $none(),
                    'ADMIN' => $full(),
                    'FINANCE' => $full(),
                    'MANAGEMENT' => $viewApprove(),
                    'PROCUREMENT' => $createView(),
                    'IMPORTATION' => $createView(),
                ],
                'approved_srfs' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'MANAGEMENT' => $full(),
                    'WAREHOUSE' => $viewEdit(),
                    'PROJECTS' => $view('OWN'),
                    'IMPORTATION' => $none(),
                ],
                'master_items' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'PROCUREMENT' => $full(),
                    'WAREHOUSE' => $createView('BRANCH'),
                ],
                'item_entry' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'PROCUREMENT' => $full(),
                    'WAREHOUSE' => $createView('BRANCH'),
                ],
                'item_override' => [
                    'default' => $none(),
                    'ADMIN' => $full(),
                    'MANAGEMENT' => $viewApprove(),
                    'PROCUREMENT' => $createView(),
                ],
                'reports' => [
                    'default' => $view(),
                    'ADMIN' => $full(),
                    'MANAGEMENT' => $full(),
                    'PROJECTS' => $view('OWN'),
                ],
                'settings_users_roles' => [
                    'default' => $none(),
                    'ADMIN' => $full(),
                    'MANAGEMENT' => $view(),
                ],
            ];

            $roles = Role::query()->whereNotNull('code')->get()->keyBy('code');
            $moduleRows = Module::query()->get()->keyBy('slug');

            DB::transaction(function () use ($matrix, $roles, $moduleRows, $none, $allOthersView): void {
                foreach ($moduleRows as $slug => $module) {
                    $rules = $matrix[$slug] ?? $allOthersView;

                    foreach ($roles as $code => $role) {
                        $permission = $rules[$code] ?? $rules['default'] ?? $none();
                        RolePermission::firstOrCreate(
                            ['role_id' => $role->id, 'module_id' => $module->id],
                            $permission,
                        );
                    }
                }
            });

            $legacyRoleMap = [
                'it-admin' => 'ADMIN',
                'admin' => 'ADMIN',
                'warehouse-admin' => 'WAREHOUSE',
                'warehouse-staff' => 'WAREHOUSE',
                'staff' => 'WAREHOUSE',
                'executive' => 'MANAGEMENT',
                'technical' => 'PROJECTS',
                'technical-staff' => 'PROJECTS',
                'logistics' => 'LOGISTICS',
                'importation' => 'IMPORTATION',
                'procurement' => 'PROCUREMENT',
                'finance' => 'FINANCE',
            ];

            User::query()->with(['role', 'roles'])->chunkById(100, function ($users) use ($legacyRoleMap, $roles): void {
                foreach ($users as $user) {
                    $role = $user->role;
                    if ($role?->code === null) {
                        $codes = $user->roles
                            ->map(fn (Role $legacyRole): ?string => $legacyRole->code ?? $legacyRoleMap[$legacyRole->slug] ?? null)
                            ->filter()
                            ->unique()
                            ->values();

                        $role = $codes->count() === 1 ? $roles->get($codes->first()) : null;
                    }

                    $user->forceFill([
                        'role_id' => $role?->id,
                        'department_id' => $role?->department_id ?? $user->department_id,
                    ])->save();
                    $user->roles()->sync($role === null ? [] : [$role->id]);
                }
            });

            Role::query()->whereNull('code')->delete();
        } finally {
            app()->forgetInstance($marker);
        }
    }
}
