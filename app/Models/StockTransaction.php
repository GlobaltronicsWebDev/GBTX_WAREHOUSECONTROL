<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
     * Generate the next reference number, e.g. SI-2026-000001 (in) or SO-2026-000001 (out).
     */
    public static function generateReferenceNumber(string $type, ?string $transactionDate = null): string
    {
        $nextId = (int) static::query()->max('id') + 1;
        $year = $transactionDate !== null ? substr($transactionDate, 0, 4) : (string) now()->year;
        $prefix = $type === 'in' ? 'SI' : 'SO';

        return $prefix.'-'.$year.'-'.str_pad((string) $nextId, 6, '0', STR_PAD_LEFT);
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
     * The products recorded in this transaction.
     *
     * @return HasMany<StockTransactionLine, $this>
     */
    public function lines(): HasMany
    {
        return $this->hasMany(StockTransactionLine::class)->orderBy('id');
    }
}
