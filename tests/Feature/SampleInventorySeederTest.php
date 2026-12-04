<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\InventoryItem;
use Database\Seeders\SampleInventorySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class SampleInventorySeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_ten_thousand_audited_items_distributed_across_warehouses(): void
    {
        config(['audit.enabled' => true]);

        $this->seed(SampleInventorySeeder::class);

        $this->assertSame(10000, InventoryItem::query()->count());
        $this->assertSame(10000, (int) InventoryItem::query()->sum('available_qty'));
        $this->assertSame(0, InventoryItem::query()->whereNull('warehouse_location_id')->count());
        $this->assertGreaterThan(1, InventoryItem::query()->distinct()->count('warehouse_location_id'));
        $this->assertSame(10000, AuditLog::query()->where('subject_type', InventoryItem::class)->where('event', 'created')->count());
    }

    public function test_it_refuses_to_seed_a_nonempty_inventory(): void
    {
        InventoryItem::query()->create(['item_description' => 'Existing item']);

        $this->expectException(RuntimeException::class);
        $this->seed(SampleInventorySeeder::class);
    }

    public function test_it_refuses_to_seed_outside_the_testing_environment(): void
    {
        app()['env'] = 'production';

        $this->expectException(RuntimeException::class);
        $this->seed(SampleInventorySeeder::class);
    }
}
