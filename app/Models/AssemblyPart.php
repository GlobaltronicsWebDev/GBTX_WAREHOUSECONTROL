<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AssemblyPart extends Model
{
    protected $fillable = ['inventory_item_id', 'quantity', 'source_stock_transaction_line_id'];

    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class);
    }

    public function declaredSource(): BelongsTo
    {
        return $this->belongsTo(StockTransactionLine::class, 'source_stock_transaction_line_id');
    }
}
