<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('srf_requisitions', function (Blueprint $table): void {
            $table->dropForeign(['inventory_item_id']);
            $table->unsignedBigInteger('inventory_item_id')->nullable()->change();
            $table->foreign('inventory_item_id', 'srf_requisitions_inventory_item_id_foreign')
                ->references('id')
                ->on('inventory_items')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (DB::table('srf_requisitions')->whereNull('inventory_item_id')->exists()) {
            throw new \RuntimeException('Cannot require inventory links while manual SRF lines exist.');
        }

        Schema::table('srf_requisitions', function (Blueprint $table): void {
            $table->dropForeign(['inventory_item_id']);
            $table->unsignedBigInteger('inventory_item_id')->nullable(false)->change();
            $table->foreign('inventory_item_id', 'srf_requisitions_inventory_item_id_foreign')
                ->references('id')
                ->on('inventory_items')
                ->cascadeOnDelete();
        });
    }
};
