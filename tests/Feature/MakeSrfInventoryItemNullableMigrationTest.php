<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MakeSrfInventoryItemNullableMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_makes_srf_inventory_item_nullable_when_foreign_key_is_absent(): void
    {
        $inventoryItemForeignKey = collect(Schema::getForeignKeys('srf_requisitions'))
            ->first(fn (array $key): bool => $key['columns'] === ['inventory_item_id']
                && $key['foreign_table'] === 'inventory_items');

        if ($inventoryItemForeignKey !== null) {
            Schema::table('srf_requisitions', function (Blueprint $table) use ($inventoryItemForeignKey): void {
                $table->dropForeign(
                    DB::connection()->getDriverName() === 'sqlite'
                        ? ['inventory_item_id']
                        : $inventoryItemForeignKey['name'],
                );
            });
        }

        $migration = require database_path('migrations/2026_12_21_140005_make_srf_inventory_item_nullable.php');
        $migration->up();

        $inventoryItemColumn = collect(Schema::getColumns('srf_requisitions'))
            ->firstWhere('name', 'inventory_item_id');

        $this->assertTrue($inventoryItemColumn['nullable']);
        $this->assertFalse(collect(Schema::getForeignKeys('srf_requisitions'))
            ->contains(fn (array $key): bool => $key['columns'] === ['inventory_item_id']
                && $key['foreign_table'] === 'inventory_items'));
    }

    public function test_migration_is_safe_when_inventory_item_column_is_absent(): void
    {
        $inventoryItemForeignKey = collect(Schema::getForeignKeys('srf_requisitions'))
            ->first(fn (array $key): bool => $key['columns'] === ['inventory_item_id']);

        if ($inventoryItemForeignKey !== null) {
            Schema::table('srf_requisitions', function (Blueprint $table) use ($inventoryItemForeignKey): void {
                $table->dropForeign(
                    DB::connection()->getDriverName() === 'sqlite'
                        ? ['inventory_item_id']
                        : $inventoryItemForeignKey['name'],
                );
            });
        }

        Schema::table('srf_requisitions', function (Blueprint $table): void {
            $table->dropColumn('inventory_item_id');
        });

        $migration = require database_path('migrations/2026_12_21_140005_make_srf_inventory_item_nullable.php');
        $migration->up();
        $migration->down();

        $this->assertFalse(Schema::hasColumn('srf_requisitions', 'inventory_item_id'));
    }
}
