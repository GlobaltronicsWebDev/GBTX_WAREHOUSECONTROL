<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class PurchaseRequest extends Model
{
    protected $fillable = [
        'purpose',
        'department',
        'needed_by',
        'srf_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'needed_by' => 'date',
            'decided_at' => 'datetime',
        ];
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseRequestLine::class)->orderBy('id');
    }

    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function decider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'decided_by');
    }

    public function purchaseOrder(): HasOne
    {
        return $this->hasOne(PurchaseOrder::class);
    }

    public function isDraft(): bool
    {
        return $this->status === 'draft';
    }

    public function estimatedTotal(): float
    {
        return round((float) $this->lines->sum(
            fn (PurchaseRequestLine $line): float => $line->quantity * (float) $line->estimated_unit_cost
        ), 2);
    }
}
