<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('srf_requisitions')) {
            throw new RuntimeException('The srf_requisitions table must exist before its item details can be ensured.');
        }

        $columns = [
            'item_model' => 'string',
            'item_manufacturer' => 'string',
            'item_category' => 'string',
            'item_description' => 'text',
        ];
        $missingColumns = array_filter(
            $columns,
            fn (string $type, string $column): bool => ! Schema::hasColumn('srf_requisitions', $column),
            ARRAY_FILTER_USE_BOTH,
        );

        if ($missingColumns !== []) {
            Schema::table('srf_requisitions', function (Blueprint $table) use ($missingColumns): void {
                foreach ($missingColumns as $column => $type) {
                    if ($type === 'text') {
                        $table->text($column)->nullable();
                    } else {
                        $table->string($column)->nullable();
                    }
                }
            });
        }

        if (! Schema::hasColumn('srf_requisitions', 'inventory_item_id') || ! Schema::hasTable('inventory_items')) {
            return;
        }

        $inventoryColumns = Schema::getColumnListing('inventory_items');
        $sourceColumns = [
            'item_model' => in_array('model', $inventoryColumns, true)
                ? 'model'
                : (in_array('model_pixel_pitch', $inventoryColumns, true) ? 'model_pixel_pitch' : null),
            'item_manufacturer' => in_array('manufacturer', $inventoryColumns, true) ? 'manufacturer' : null,
            'item_category' => in_array('category', $inventoryColumns, true) ? 'category' : null,
            'item_description' => in_array('item_description', $inventoryColumns, true) ? 'item_description' : null,
        ];
        $availableSources = array_filter($sourceColumns);

        if ($availableSources === []) {
            return;
        }

        DB::table('srf_requisitions')
            ->whereNotNull('inventory_item_id')
            ->orderBy('id')
            ->chunkById(100, function ($requisitions) use ($availableSources): void {
                $inventoryItems = DB::table('inventory_items')
                    ->select(array_values(array_unique(['id', ...array_values($availableSources)])))
                    ->whereIn('id', $requisitions->pluck('inventory_item_id')->all())
                    ->get()
                    ->keyBy('id');

                foreach ($requisitions as $requisition) {
                    $inventoryItem = $inventoryItems->get($requisition->inventory_item_id);
                    if (! $inventoryItem) {
                        continue;
                    }

                    $values = [];
                    foreach ($availableSources as $target => $source) {
                        if ($requisition->{$target} === null && $inventoryItem->{$source} !== null) {
                            $values[$target] = $inventoryItem->{$source};
                        }
                    }

                    if ($values !== []) {
                        DB::table('srf_requisitions')->where('id', $requisition->id)->update($values);
                    }
                }
            });
    }

    public function down(): void
    {
        throw new RuntimeException('SRF item detail columns may predate this migration and cannot be safely dropped.');
    }
};
