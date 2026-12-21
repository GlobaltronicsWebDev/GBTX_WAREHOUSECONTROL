<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseOrder extends Model
{
    protected $fillable = [
        'purchase_request_id',
        'srf_number',
        'business_partner_id',
        'supplier_name',
        'order_date',
        'expected_date',
        'terms',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'expected_date' => 'date',
            'issued_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseOrderLine::class)->orderBy('id');
    }

    public function paymentRequests(): HasMany
    {
        return $this->hasMany(PaymentRequest::class)->orderBy('id');
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(BusinessPartner::class, 'business_partner_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function totalAmount(): float
    {
        return round((float) $this->lines->sum(
            fn (PurchaseOrderLine $line): float => $line->quantity * (float) $line->unit_cost
        ), 2);
    }

    public function committedAmount(?int $exceptPaymentId = null): float
    {
        return round((float) $this->paymentRequests()
            ->where('status', '!=', 'rejected')
            ->when($exceptPaymentId, fn ($query) => $query->whereKeyNot($exceptPaymentId))
            ->sum('amount'), 2);
    }

    public function balance(?int $exceptPaymentId = null): float
    {
        return round($this->totalAmount() - $this->committedAmount($exceptPaymentId), 2);
    }
}
