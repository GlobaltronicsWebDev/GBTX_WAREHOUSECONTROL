<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ImportShipment extends Model
{
    public const STATUS_DRAFT = 'draft';

    public const STATUS_IN_TRANSIT = 'in_transit';

    public const STATUS_ARRIVED = 'arrived';

    public const STATUS_CUSTOMS_CLEARANCE = 'customs_clearance';

    public const STATUS_CLEARED = 'cleared';

    public const STATUS_RECEIVED = 'received';

    protected $fillable = [
        'reference_number',
        'project_id',
        'purchase_order_id',
        'stock_transaction_id',
        'supplier_name',
        'shipment_mode',
        'bill_of_lading',
        'supplier_invoice_number',
        'origin',
        'departure_date',
        'eta',
        'arrival_date',
        'currency_code',
        'exchange_rate',
        'status',
        'customs_reference',
        'customs_filed_at',
        'customs_cleared_at',
        'received_by',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'departure_date' => 'date',
            'eta' => 'date',
            'arrival_date' => 'date',
            'customs_filed_at' => 'date',
            'customs_cleared_at' => 'date',
            'exchange_rate' => 'decimal:6',
        ];
    }

    public static function generateReferenceNumber(string $date): string
    {
        if (DB::transactionLevel() === 0) {
            throw new RuntimeException('A database transaction is required to generate an import reference.');
        }

        $sequence = DB::table('import_shipment_sequences')->where('id', 1);
        if ($sequence->increment('last_number') !== 1) {
            throw new RuntimeException('The import shipment sequence is missing.');
        }

        return 'IMP-'.substr($date, 0, 4).'-'.str_pad((string) $sequence->value('last_number'), 6, '0', STR_PAD_LEFT);
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function stockTransaction(): BelongsTo
    {
        return $this->belongsTo(StockTransaction::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ImportShipmentLine::class)->orderBy('id');
    }

    public function costs(): HasMany
    {
        return $this->hasMany(ImportShipmentCost::class)->orderBy('id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ImportShipmentDocument::class)->orderBy('id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(ImportShipmentEvent::class)->orderByDesc('id');
    }
}
