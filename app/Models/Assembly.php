<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Assembly extends Model
{
    protected $fillable = ['name', 'finished_inventory_item_id', 'quantity', 'created_by'];

    protected function casts(): array
    {
        return ['released_at' => 'datetime', 'deconstructed_at' => 'datetime'];
    }

    public function finishedItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'finished_inventory_item_id');
    }

    public function parts(): HasMany
    {
        return $this->hasMany(AssemblyPart::class);
    }

    public function stockOut(): BelongsTo
    {
        return $this->belongsTo(StockTransaction::class, 'stock_out_id');
    }

    public function stockIn(): BelongsTo
    {
        return $this->belongsTo(StockTransaction::class, 'stock_in_id');
    }

    public function reverseStockOut(): BelongsTo
    {
        return $this->belongsTo(StockTransaction::class, 'reverse_stock_out_id');
    }

    public function reverseStockIn(): BelongsTo
    {
        return $this->belongsTo(StockTransaction::class, 'reverse_stock_in_id');
    }

    public function deconstructedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'deconstructed_by');
    }
}
