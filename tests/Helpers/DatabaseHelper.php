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
            // Create with minimal columns first - provide sensible defaults for NOT NULL columns
            $tagNumber = 'TAG'.rand(10000, 99999);
            
            DB::table('inventory_items')->insert([
                'tag_number' => $tagNumber,
                'item_description' => $name,
                'unit_of_measurement' => 'PCS',
                'on_hand' => $quantity,
                'total_on_hand' => $quantity,
                'available_qty' => $quantity,
                'status_qty' => 0,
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
            ]);

            return $item->fresh();
        } catch (\Exception $e) {
            error_log("Error creating inventory item: " . $e->getMessage());
            throw new \Exception('Failed to create inventory item: '.$e->getMessage());
        }
    }
}
