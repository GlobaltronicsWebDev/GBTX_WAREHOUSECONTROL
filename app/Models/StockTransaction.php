<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class StockTransaction extends Model
{
    protected $fillable = [
        'reference_number',
        'type',
        'transaction_date',
        'purchase_order_number',
        'supplier_name',
        'request_number',
        'department_customer',
        'released_by',
        'received_by',
        'remarks',
        'attachment_path',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'date',
        ];
    }

    /**
     * The user who recorded this transaction.
     *
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * @return HasOne<DeliveryReceipt, $this>
     */
    public function deliveryReceipt(): HasOne
    {
        return $this->hasOne(DeliveryReceipt::class);
    }

    /**
     * @return HasOne<Assembly, $this>
     */
    public function assemblyStockIn(): HasOne
    {
        return $this->hasOne(Assembly::class, 'stock_in_id');
    }

    /**
     * @return HasOne<Assembly, $this>
     */
    public function assemblyStockOut(): HasOne
    {
        return $this->hasOne(Assembly::class, 'stock_out_id');
    }

    /**
     * The products recorded in this transaction.
     *
     * @return HasMany<StockTransactionLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(StockTransactionLine::class)->orderBy('id');
    }
}
