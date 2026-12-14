<?php

namespace App\Models;

use Database\Factories\InventoryItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'tag_number',
    'date_received',
    'po_sku_number',
    'manufacturer',
    'model_pixel_pitch',
    'item_description',
    'unit_of_measurement',
    'location',
    'warehouse_location_id',
    'sub_location',
    'on_hand',
    'total_on_hand',
    'per_panel_sqm',
    'total_available_sqm',
    'available_qty',
    'available_sqm',
    'reservation_qty',
    'reservation_project_details',
    'history_qty',
    'history_project',
    'original_qty',
    'status_qty',
    'status_particular',
    'remarks',
    'created_by',
])]
class InventoryItem extends Model
{
    /** @use HasFactory<InventoryItemFactory> */
    use HasFactory;

    use SoftDeletes;

    protected $fillable = [
        'tag_number',
        'date_received',
        'po_sku_number',
        'manufacturer',
        'model_pixel_pitch',
        'item_description',
        'unit_of_measurement',
        'location',
        'warehouse_location_id',
        'sub_location',
        'on_hand',
        'total_on_hand',
        'per_panel_sqm',
        'total_available_sqm',
        'available_qty',
        'available_sqm',
        'reservation_qty',
        'reservation_project_details',
        'history_qty',
        'history_project',
        'original_qty',
        'status_qty',
        'status_particular',
        'remarks',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'date_received' => 'date',
            'per_panel_sqm' => 'decimal:2',
            'total_available_sqm' => 'decimal:2',
            'available_sqm' => 'decimal:2',
        ];
    }

    /**
     * Limit the list to items matching a search term.
     */
    #[Scope]
    protected function matching(Builder $query, ?string $search): void
    {
        if ($search === null || trim($search) === '') {
            return;
        }

        $term = trim($search);

        $query->where(function (Builder $query) use ($term): void {
            $query
                ->where('tag_number', 'like', "%{$term}%")
                ->orWhere('po_sku_number', 'like', "%{$term}%")
                ->orWhere('manufacturer', 'like', "%{$term}%")
                ->orWhere('model_pixel_pitch', 'like', "%{$term}%")
                ->orWhere('item_description', 'like', "%{$term}%")
                ->orWhere('location', 'like', "%{$term}%")
                ->orWhere('sub_location', 'like', "%{$term}%");
        });
    }

    /**
     * The user who entered the item.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * The warehouse where the item is stored.
     */
    public function warehouseLocation(): BelongsTo
    {
        return $this->belongsTo(WarehouseLocation::class);
    }

    /**
     * @return HasMany<InventoryItemHistory, $this>
     */
    public function histories(): HasMany
    {
        return $this->hasMany(InventoryItemHistory::class)->orderBy('id');
    }

    /**
     * Stock movement lines recorded for this inventory item.
     *
     * @return HasMany<StockTransactionLine, $this>
     */
    public function stockTransactionLines(): HasMany
    {
        return $this->hasMany(StockTransactionLine::class);
    }

    /**
     * Build a structured payload for the right-side inventory detail drawer.
     *
     * @return array<string, mixed>
     */
    public function toDetailPayload(?string $locationName = null): array
    {
        $resolvedLocation = $locationName ?? $this->warehouseLocation?->name ?? $this->location;

        return [
            'id' => $this->id,
            'tag_number' => $this->tag_number ?: '—',
            'po_sku_number' => $this->po_sku_number ?: '—',
            'date_received' => $this->date_received?->format('Y-m-d') ?: '—',
            'manufacturer' => $this->manufacturer ?: '—',
            'model_pixel_pitch' => $this->model_pixel_pitch ?: '—',
            'item_description' => $this->item_description,
            'location' => $resolvedLocation ?: '—',
            'sub_location' => $this->sub_location ?: '—',
            'unit_of_measurement' => $this->unit_of_measurement ?: 'PCS',
            'on_hand' => (int) ($this->on_hand ?? 0),
            'total_on_hand' => (int) ($this->total_on_hand ?? 0),
            'available_qty' => (int) ($this->available_qty ?? 0),
            'original_qty' => (int) ($this->original_qty ?? 0),
            'reservation_qty' => (int) ($this->reservation_qty ?? 0),
            'per_panel_sqm' => (string) ($this->per_panel_sqm ?? '0.00'),
            'total_available_sqm' => (string) ($this->total_available_sqm ?? '0.00'),
            'available_sqm' => (string) ($this->available_sqm ?? '0.00'),
            'reservation_project_details' => $this->reservation_project_details ?: '—',
            'status_qty' => (int) ($this->status_qty ?? 0),
            'status_particular' => $this->status_particular ?: '—',
            'remarks' => $this->remarks ?: '—',
            'histories' => $this->histories->map(fn (InventoryItemHistory $history): array => [
                'quantity' => $history->quantity,
                'project' => $history->project ?: '—',
            ])->values()->all(),
            'movements_url' => route('admin.inventory.movements', $this),
            'edit_url' => route('admin.inventory.edit', $this),
        ];
    }
}
