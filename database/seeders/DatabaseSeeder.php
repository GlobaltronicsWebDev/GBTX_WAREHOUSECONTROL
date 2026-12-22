<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(RoleSeeder::class);
        $this->call(WarehouseLocationSeeder::class);
        $this->call(BranchSeeder::class);

        // IT Admin
        $itAdmin = User::updateOrCreate(
            ['email' => 'mark.estoesta@globaltronics.net'],
            [
                'name' => 'Mark Estoesta',
                'password' => Hash::make('GlobaltronicsAdmin@2026'),
            ]
        );
        $itAdminRole = Role::where('slug', 'it-admin')->first();
        if ($itAdminRole) {
            $itAdmin->roles()->syncWithoutDetaching([$itAdminRole->id]);
        }

        // Warehouse Admin
        $warehouseAdmin = User::updateOrCreate(
            ['email' => 'joshua.labios@globaltronics.net'],
            [
                'name' => 'Joshua Labios',
                'password' => Hash::make('GlobaltronicsAdmin@2026'),
            ]
        );
        $warehouseAdminRole = Role::where('slug', 'warehouse-admin')->first();
        if ($warehouseAdminRole) {
            $warehouseAdmin->roles()->syncWithoutDetaching([$warehouseAdminRole->id]);
        }

        // Default Warehouse Staff User
        $staffUser = User::updateOrCreate(
            ['email' => 'staff@globaltronics.net'],
            [
                'name' => 'Warehouse Staff User',
                'password' => Hash::make('GlobaltronicsUser@2026'),
            ]
        );
        $staffRole = Role::where('code', 'WAREHOUSE')->first();
        if ($staffRole) {
            $staffUser->roles()->syncWithoutDetaching([$staffRole->id]);
        }

        // Technical Specialist (Ariel Moro - Technical SRF Requisition & Hardware Handler)
        $techRole = Role::where('slug', 'technical')->first();
        $arielMoro = User::updateOrCreate(
            ['email' => 'ariel.moro@globaltronics.net'],
            [
                'name' => 'Ariel Moro',
                'password' => Hash::make('GlobaltronicsTech@2026'),
            ]
        );
        if ($techRole) {
            $arielMoro->roles()->sync([$techRole->id]);
        }

        $this->call(RbacSeeder::class);
    }
}
