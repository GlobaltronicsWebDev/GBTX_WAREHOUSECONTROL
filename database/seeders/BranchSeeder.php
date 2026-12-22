<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\WarehouseLocation;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'A Juan',
            'Clark Office',
            'Globaltronics',
            'Ohaap',
            'Marikina',
            'Carmona',
        ] as $name) {
            $location = WarehouseLocation::firstOrCreate(
                ['name' => $name, 'entity' => 'Warehouse'],
                ['is_active' => true, 'navigation_enabled' => true],
            );

            Branch::updateOrCreate(
                ['name' => $name],
                ['warehouse_location_id' => $location->id],
            );
        }
    }
}
