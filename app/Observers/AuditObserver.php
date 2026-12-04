<?php

namespace App\Observers;

use App\Models\AuditLog;
use App\Models\InventoryItem;
use App\Support\AuditCascade;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use LogicException;

class AuditObserver
{
    private const SAFE_FIELDS = [
        'id', 'type', 'status', 'created_by', 'user_id', 'actor_id', 'company_id',
        'department_id', 'warehouse_location_id', 'inventory_item_id', 'stock_transaction_id',
        'quantity', 'on_hand', 'total_on_hand', 'available_qty', 'reservation_qty',
        'stock_before', 'stock_after', 'unit_of_measurement', 'is_active', 'is_read',
        'assembly_id', 'finished_inventory_item_id', 'source_stock_transaction_line_id', 'stock_in_id', 'stock_out_id',
    ];

    public function __construct(private AuditCascade $cascade) {}

    public function saving(Model $model): void
    {
        $this->requireTransaction($model);
    }

    public function deleting(Model $model): void
    {
        $this->requireTransaction($model);
        if (! config('audit.enabled') || ($model instanceof InventoryItem && ! $model->isForceDeleting())) {
            return;
        }

        $this->cascade->beforeDelete($model);
    }

    public function created(Model $model): void
    {
        $this->record($model, 'created', [], $model->getAttributes());
    }

    public function updated(Model $model): void
    {
        $changes = array_diff_key($model->getChanges(), array_flip(['created_at', 'updated_at']));
        if ($changes === []) {
            return;
        }

        $this->record($model, 'updated', array_intersect_key($model->getRawOriginal(), $changes), $changes);
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', $model->getAttributes(), []);
    }

    public function restored(Model $model): void
    {
        $this->record($model, 'restored', [], $model->getAttributes());
    }

    /**
     * @param  array<string, mixed>  $old
     * @param  array<string, mixed>  $new
     */
    private function record(Model $model, string $event, array $old, array $new): void
    {
        if (! config('audit.enabled')) {
            return;
        }

        AuditLog::query()->create([
            'subject_type' => $model::class,
            'subject_id' => (string) $model->getKey(),
            'event' => $event,
            'actor_id' => Auth::id(),
            'old_values' => $this->safeValues($old),
            'new_values' => $this->safeValues($new),
        ]);
    }

    private function requireTransaction(Model $model): void
    {
        if (config('audit.enabled') && $model->getConnection()->transactionLevel() === 0) {
            throw new LogicException('Audited model changes must run inside a database transaction.');
        }
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function safeValues(array $values): array
    {
        unset($values['created_at'], $values['updated_at']);

        foreach ($values as $key => $value) {
            if (! in_array($key, self::SAFE_FIELDS, true)) {
                $values[$key] = '[redacted]';
            }
        }

        return $values;
    }
}
