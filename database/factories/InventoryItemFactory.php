<?php

namespace Database\Factories;

use App\Models\InventoryItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InventoryItem>
 */
class InventoryItemFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'tag_number' => 'TAG-'.$this->faker->unique()->numerify('####'),
            'po_sku_number' => 'SKU-'.$this->faker->unique()->numerify('####'),
            'item_description' => $this->faker->word(),
            'manufacturer' => $this->faker->company(),
            'model_pixel_pitch' => $this->faker->numberBetween(1, 16).'',
            'location' => $this->faker->city().' Warehouse',
            'unit_of_measurement' => 'PCS',
            'on_hand' => '0',
            'total_on_hand' => '0',
            'available_qty' => '0',
            'per_panel_sqm' => '0.00',
            'total_available_sqm' => '0.00',
            'available_sqm' => '0.00',
            'reservation_qty' => '0',
            'history_qty' => '0',
            'original_qty' => '0',
            'status_qty' => '0',
        ];
    }
}
