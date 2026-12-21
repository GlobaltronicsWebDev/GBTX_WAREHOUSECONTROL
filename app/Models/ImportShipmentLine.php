<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ImportShipmentLine extends Model
{
    protected $fillable = [
        'inventory_item_id',
        'product_sku',
        'product_name',
        'unit_of_measurement',
        'quantity',
        'invoice_unit_cost',
        'allocated_cost_php',
        'landed_unit_cost_php',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'invoice_unit_cost' => 'decimal:4',
            'allocated_cost_php' => 'decimal:2',
            'landed_unit_cost_php' => 'decimal:4',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(ImportShipment::class, 'import_shipment_id');
    }

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }
}
