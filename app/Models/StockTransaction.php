<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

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

    public static function generateReferenceNumber(string $type, string $transactionDate): string
    {
        $prefix = match ($type) {
            'in' => 'SI',
            'out' => 'SO',
            default => throw new InvalidArgumentException('Invalid stock transaction type.'),
        };

        if (DB::transactionLevel() === 0) {
            throw new RuntimeException('A database transaction is required to generate a stock reference.');
        }

        $sequence = DB::table('stock_transaction_sequences')->where('id', 1);
        if ($sequence->increment('last_number') !== 1) {
            throw new RuntimeException('The stock transaction sequence is missing.');
        }

        $number = $sequence->value('last_number');

        return $prefix.'-'.substr($transactionDate, 0, 4).'-'.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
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

    public function importShipment(): HasOne
    {
        return $this->hasOne(ImportShipment::class);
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
