<?php

namespace Database\Seeders;

use App\Models\InventoryItem;
use App\Models\WarehouseLocation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SampleInventorySeeder extends Seeder
{
    public function run(): void
    {
        $database = config('database.connections.sqlite.database');
        if (! app()->environment('testing') || config('database.default') !== 'sqlite'
            || ! is_string($database) || ($database !== ':memory:' && basename($database) !== 'warehouse-demo.sqlite')) {
            throw new RuntimeException('Sample inventory can only be seeded into the isolated testing database.');
        }

        DB::transaction(function (): void {
            if (InventoryItem::withTrashed()->exists()) {
                throw new RuntimeException('The sample inventory database must be empty.');
            }

            $this->call(WarehouseLocationSeeder::class);
            $locations = WarehouseLocation::query()->where('is_active', true)
                ->where('navigation_enabled', true)->orderBy('id')->get();

            if ($locations->isEmpty()) {
                throw new RuntimeException('No active warehouse locations are available.');
            }

            for ($number = 1; $number <= 10000; $number++) {
                $location = $locations[($number - 1) % $locations->count()];
                InventoryItem::query()->create([
                    'tag_number' => sprintf('DEMO-%05d', $number),
                    'po_sku_number' => sprintf('DEMO-SKU-%05d', $number),
                    'item_description' => sprintf('Sample warehouse item %05d', $number),
                    'unit_of_measurement' => 'PCS',
                    'location' => $location->name,
                    'warehouse_location_id' => $location->id,
                    'on_hand' => 1,
                    'total_on_hand' => 1,
                    'available_qty' => 1,
                    'original_qty' => 1,
                ]);
            }
        });
    }
}
