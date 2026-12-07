<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (['A Juan', 'Clark Office'] as $name) {
            $exists = DB::table('warehouse_locations')->get(['name'])
                ->contains(fn ($warehouse) => strtolower(trim($warehouse->name)) === strtolower($name));
            if (! $exists) {
                DB::table('warehouse_locations')->insert([
                    'name' => $name,
                    'entity' => 'Warehouse',
                    'is_active' => true,
                    'navigation_enabled' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Warehouses may have been used or edited since this migration ran.
    }
};
