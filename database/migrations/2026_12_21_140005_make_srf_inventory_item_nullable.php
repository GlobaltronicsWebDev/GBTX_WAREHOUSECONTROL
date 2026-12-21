<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->changeInventoryItemNullability(true);
    }

    public function down(): void
    {
        if (! Schema::hasTable('srf_requisitions')
            || ! Schema::hasColumn('srf_requisitions', 'inventory_item_id')) {
            return;
        }

        if (DB::table('srf_requisitions')->whereNull('inventory_item_id')->exists()) {
            throw new RuntimeException('Cannot require inventory links while manual SRF lines exist.');
        }

        $this->changeInventoryItemNullability(false);
    }

    private function changeInventoryItemNullability(bool $nullable): void
    {
        if (! Schema::hasTable('srf_requisitions')
            || ! Schema::hasColumn('srf_requisitions', 'inventory_item_id')) {
            return;
        }

        $foreignKey = collect(Schema::getForeignKeys('srf_requisitions'))
            ->first(fn (array $key): bool => $key['columns'] === ['inventory_item_id']
                && $key['foreign_table'] === 'inventory_items');

        if ($foreignKey !== null) {
            Schema::table('srf_requisitions', function (Blueprint $table) use ($foreignKey): void {
                $foreignKeyToDrop = DB::connection()->getDriverName() === 'sqlite'
                    ? ['inventory_item_id']
                    : ($foreignKey['name'] ?? ['inventory_item_id']);
                $table->dropForeign($foreignKeyToDrop);
            });
        }

        Schema::table('srf_requisitions', function (Blueprint $table) use ($nullable): void {
            $table->unsignedBigInteger('inventory_item_id')->nullable($nullable)->change();
        });

        if ($foreignKey === null) {
            return;
        }

        Schema::table('srf_requisitions', function (Blueprint $table) use ($foreignKey): void {
            $table->foreign(
                'inventory_item_id',
                $foreignKey['name'] ?? 'srf_requisitions_inventory_item_id_foreign',
            )->references('id')
                ->on('inventory_items')
                ->cascadeOnDelete();
        });
    }
};
