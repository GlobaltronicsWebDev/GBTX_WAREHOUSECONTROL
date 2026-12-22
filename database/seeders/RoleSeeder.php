<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $roles = [
            [
                'code' => 'ADMIN',
                'name' => 'IT Admin',
                'slug' => 'it-admin',
                'department' => 'IT',
                'description' => 'Full administrative access to user accounts, roles, security policies, and system configs.',
                'badge_color' => 'purple',
                'is_system' => true,
                'is_system_locked' => true,
            ],
            [
                'code' => 'WAREHOUSE',
                'name' => 'Warehouse',
                'slug' => 'warehouse-admin',
                'department' => 'Warehouse',
                'description' => 'Warehouse and inventory operations scoped to assigned branches.',
                'badge_color' => 'amber',
                'is_system' => true,
                'is_system_locked' => false,
            ],
            [
                'code' => 'LOGISTICS',
                'name' => 'Logistics',
                'slug' => 'logistics',
                'department' => 'Logistics and Warehouse',
                'description' => 'Receiving, delivery receipts, and stock dispatch operations.',
                'badge_color' => 'sky',
                'is_system' => true,
                'is_system_locked' => false,
            ],
            [
                'code' => 'IMPORTATION',
                'name' => 'Importation',
                'slug' => 'importation',
                'department' => 'Importation',
                'description' => 'Import shipments, bills of lading, customs, and landed-cost preparation.',
                'badge_color' => 'teal',
                'is_system' => true,
                'is_system_locked' => false,
            ],
            [
                'code' => 'PROCUREMENT',
                'name' => 'Procurement',
                'slug' => 'procurement',
                'department' => 'Procurement',
                'description' => 'Requisitions, purchase requests, purchase orders, and procurement workflows.',
                'badge_color' => 'blue',
                'is_system' => true,
                'is_system_locked' => false,
            ],
            [
                'code' => 'PROJECTS',
                'name' => 'Projects / Engineering',
                'slug' => 'technical',
                'department' => 'Technical',
                'description' => 'Project and engineering workflows, including owned SRF requests.',
                'badge_color' => 'cyan',
                'is_system' => true,
                'is_system_locked' => false,
            ],
            [
                'code' => 'FINANCE',
                'name' => 'Finance / Accounting',
                'slug' => 'finance',
                'department' => 'Accounting and Financing',
                'description' => 'Finance, payment requests, landed costs, and financial approvals.',
                'badge_color' => 'emerald',
                'is_system' => true,
                'is_system_locked' => false,
            ],
            [
                'code' => 'MANAGEMENT',
                'name' => 'Management',
                'slug' => 'executive',
                'department' => 'Executive',
                'description' => 'Management review and approval workflows.',
                'badge_color' => 'indigo',
                'is_system' => true,
                'is_system_locked' => false,
            ],
        ];

        foreach ($roles as $roleData) {
            $department = Department::firstOrCreate(
                ['name' => $roleData['department']],
                ['is_active' => true],
            );
            $role = Role::query()
                ->where('code', $roleData['code'])
                ->orWhere('slug', $roleData['slug'])
                ->first() ?? new Role;

            $role->fill([
                'code' => $roleData['code'],
                'name' => $roleData['name'],
                'slug' => $roleData['slug'],
                'department_id' => $department->id,
                'description' => $roleData['description'],
                'badge_color' => $roleData['badge_color'],
                'is_system' => $roleData['is_system'],
                'is_system_locked' => $roleData['is_system_locked'],
            ]);
            $role->save();
        }

        if (! app()->bound('rbac-seeder.running')) {
            $this->call(RbacSeeder::class);
        }
    }
}
