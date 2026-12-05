<?php

namespace Tests\Helpers;

use App\Models\InventoryItem;
use App\Models\WarehouseLocation;
use Illuminate\Support\Facades\DB;

class DatabaseHelper
{
    public static function createInventoryItem(WarehouseLocation $warehouse, string $name, int $quantity): InventoryItem
    {
        try {
            // Create with minimal columns first
            $tagNumber = 'TAG'.rand(10000, 99999);

            DB::table('inventory_items')->insert([
                'tag_number' => $tagNumber,
                'item_description' => $name,
                'on_hand' => $quantity,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $id = DB::getPdo()->lastInsertId();
            $item = InventoryItem::findOrFail($id);

            // Update the other columns
            $item->update([
                'po_sku_number' => 'SKU'.rand(10000, 99999),
                'warehouse_location_id' => $warehouse->id,
                'location' => $warehouse->name,
                'manufacturer' => 'Test',
                'model_pixel_pitch' => '1',
                'unit_of_measurement' => 'PCS',
                'total_on_hand' => $quantity,
                'available_qty' => $quantity,
            ]);

            return $item->fresh();
        } catch (\Exception $e) {
            throw new \Exception('Failed to create inventory item: '.$e->getMessage());
        }
    }
}
