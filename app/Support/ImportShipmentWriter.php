<?php

namespace App\Support;

use App\Models\ImportShipment;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportShipmentWriter
{
    public function __construct(
        private readonly ImportLandedCostCalculator $landedCostCalculator,
        private readonly StockTransactionWriter $stockTransactionWriter,
    ) {}

    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, int $createdBy): ImportShipment
    {
        return DB::transaction(function () use ($validated, $createdBy): ImportShipment {
            $shipment = ImportShipment::query()->create([
                ...$this->shipmentAttributes($validated),
                'reference_number' => ImportShipment::generateReferenceNumber(now()->toDateString()),
                'created_by' => $createdBy,
            ]);

            $this->replaceLines($shipment, $validated['lines']);
            $this->landedCostCalculator->recalculate($shipment);
            $this->recordEvent($shipment, 'created', null, ImportShipment::STATUS_DRAFT, 'Draft import shipment created.', $createdBy);

            return $shipment;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updateDraft(ImportShipment $shipment, array $validated, int $actorId): void
    {
        DB::transaction(function () use ($shipment, $validated, $actorId): void {
            $lockedShipment = ImportShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $this->ensureStatus($lockedShipment, ImportShipment::STATUS_DRAFT);
            $lockedShipment->update($this->shipmentAttributes($validated));
            $lockedShipment->lines()->delete();
            $this->replaceLines($lockedShipment, $validated['lines']);
            $this->landedCostCalculator->recalculate($lockedShipment);
            $this->recordEvent($lockedShipment, 'draft_updated', $lockedShipment->status, $lockedShipment->status, 'Draft shipment details updated.', $actorId);
        });
    }

    public function addCost(ImportShipment $shipment, array $validated, int $createdBy): void
    {
        DB::transaction(function () use ($shipment, $validated, $createdBy): void {
            $lockedShipment = ImportShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $this->ensureNotReceived($lockedShipment);
            $cost = $lockedShipment->costs()->create([...$validated, 'created_by' => $createdBy]);
            $this->landedCostCalculator->recalculate($lockedShipment);
            $this->recordEvent(
                $lockedShipment,
                'cost_added',
                $lockedShipment->status,
                $lockedShipment->status,
                'PHP '.number_format((float) $cost->amount_php, 2).' '.$cost->category.': '.$cost->description,
                $createdBy,
            );
        });
    }

    public function deleteCost(ImportShipment $shipment, int $costId, int $actorId): void
    {
        DB::transaction(function () use ($shipment, $costId, $actorId): void {
            $lockedShipment = ImportShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $this->ensureNotReceived($lockedShipment);
            $cost = $lockedShipment->costs()->whereKey($costId)->firstOrFail();
            $this->recordEvent(
                $lockedShipment,
                'cost_removed',
                $lockedShipment->status,
                $lockedShipment->status,
                'PHP '.number_format((float) $cost->amount_php, 2).' '.$cost->category.': '.$cost->description,
                $actorId,
            );
            $cost->delete();
            $this->landedCostCalculator->recalculate($lockedShipment);
        });
    }

    public function dispatch(ImportShipment $shipment, int $actorId): void
    {
        $this->transition($shipment, ImportShipment::STATUS_DRAFT, ImportShipment::STATUS_IN_TRANSIT, $actorId, 'dispatched');
    }

    public function markArrived(ImportShipment $shipment, string $arrivalDate, int $actorId): void
    {
        DB::transaction(function () use ($shipment, $arrivalDate, $actorId): void {
            $lockedShipment = ImportShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $this->ensureStatus($lockedShipment, ImportShipment::STATUS_IN_TRANSIT);
            $lockedShipment->update([
                'arrival_date' => $arrivalDate,
                'status' => ImportShipment::STATUS_ARRIVED,
            ]);
            $this->recordEvent($lockedShipment, 'arrived', ImportShipment::STATUS_IN_TRANSIT, ImportShipment::STATUS_ARRIVED, 'Arrival date: '.$arrivalDate, $actorId);
        });
    }

    public function startCustoms(ImportShipment $shipment, array $validated, int $actorId): void
    {
        DB::transaction(function () use ($shipment, $validated, $actorId): void {
            $lockedShipment = ImportShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $this->ensureStatus($lockedShipment, ImportShipment::STATUS_ARRIVED);
            $lockedShipment->update([
                ...$validated,
                'status' => ImportShipment::STATUS_CUSTOMS_CLEARANCE,
            ]);
            $this->recordEvent(
                $lockedShipment,
                'customs_filed',
                ImportShipment::STATUS_ARRIVED,
                ImportShipment::STATUS_CUSTOMS_CLEARANCE,
                'Customs reference: '.$validated['customs_reference'].'; filed: '.$validated['customs_filed_at'],
                $actorId,
            );
        });
    }

    public function clearCustoms(ImportShipment $shipment, string $clearedDate, int $actorId): void
    {
        DB::transaction(function () use ($shipment, $clearedDate, $actorId): void {
            $lockedShipment = ImportShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $this->ensureStatus($lockedShipment, ImportShipment::STATUS_CUSTOMS_CLEARANCE);
            $lockedShipment->update([
                'customs_cleared_at' => $clearedDate,
                'status' => ImportShipment::STATUS_CLEARED,
            ]);
            $this->recordEvent(
                $lockedShipment,
                'customs_cleared',
                ImportShipment::STATUS_CUSTOMS_CLEARANCE,
                ImportShipment::STATUS_CLEARED,
                'Customs clearance date: '.$clearedDate,
                $actorId,
            );
        });
    }

    public function receive(ImportShipment $shipment, string $receivedBy, int $createdBy): StockTransaction
    {
        return DB::transaction(function () use ($shipment, $receivedBy, $createdBy): StockTransaction {
            $lockedShipment = ImportShipment::query()
                ->with('lines')
                ->lockForUpdate()
                ->findOrFail($shipment->id);
            $this->ensureStatus($lockedShipment, ImportShipment::STATUS_CLEARED);

            $transaction = $this->stockTransactionWriter->create('in', [
                'transaction_date' => now()->toDateString(),
                'purchase_order_number' => $lockedShipment->purchaseOrder?->number,
                'supplier_name' => $lockedShipment->supplier_name,
                'received_by' => $receivedBy,
                'remarks' => 'Import shipment '.$lockedShipment->reference_number,
                'lines' => $lockedShipment->lines->map(fn ($line): array => [
                    'inventory_item_id' => $line->inventory_item_id,
                    'quantity' => $line->quantity,
                    'unit_of_measurement' => $line->unit_of_measurement,
                    'unit_cost_php' => $line->landed_unit_cost_php,
                ])->all(),
            ], $createdBy, null);

            $lockedShipment->update([
                'stock_transaction_id' => $transaction->id,
                'received_by' => $receivedBy,
                'status' => ImportShipment::STATUS_RECEIVED,
            ]);
            $this->recordEvent(
                $lockedShipment,
                'received',
                ImportShipment::STATUS_CLEARED,
                ImportShipment::STATUS_RECEIVED,
                'Received by '.$receivedBy.' as '.$transaction->reference_number,
                $createdBy,
            );

            return $transaction;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function shipmentAttributes(array $validated): array
    {
        return [
            'project_id' => $validated['project_id'] ?? null,
            'purchase_order_id' => $validated['purchase_order_id'] ?? null,
            'supplier_name' => $validated['supplier_name'],
            'shipment_mode' => $validated['shipment_mode'],
            'bill_of_lading' => $validated['bill_of_lading'] ?? null,
            'supplier_invoice_number' => $validated['supplier_invoice_number'] ?? null,
            'origin' => $validated['origin'] ?? null,
            'departure_date' => $validated['departure_date'] ?? null,
            'eta' => $validated['eta'] ?? null,
            'currency_code' => strtoupper($validated['currency_code']),
            'exchange_rate' => $validated['exchange_rate'],
            'notes' => $validated['notes'] ?? null,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function replaceLines(ImportShipment $shipment, array $lines): void
    {
        $items = InventoryItem::query()
            ->whereIn('id', collect($lines)->pluck('inventory_item_id'))
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($lines as $index => $line) {
            $item = $items->get((int) $line['inventory_item_id']);

            if ($item === null || $item->warehouse_location_id === null) {
                throw ValidationException::withMessages([
                    "lines.{$index}.inventory_item_id" => 'Select an inventory item assigned to a warehouse.',
                ]);
            }

            $quantity = (int) $line['quantity'];
            if ($quantity > 4294967295) {
                throw ValidationException::withMessages([
                    "lines.{$index}.quantity" => 'The quantity exceeds the maximum supported stock balance.',
                ]);
            }

            if ($item->unit_of_measurement !== ($line['unit_of_measurement'] ?? $item->unit_of_measurement)) {
                throw ValidationException::withMessages([
                    "lines.{$index}.unit_of_measurement" => 'Use the unit of measurement configured for this inventory item.',
                ]);
            }

            $shipment->lines()->create([
                'inventory_item_id' => $item->id,
                'product_sku' => $item->po_sku_number ?: 'ID-'.$item->id,
                'product_name' => $item->item_description,
                'unit_of_measurement' => $item->unit_of_measurement,
                'quantity' => $quantity,
                'invoice_unit_cost' => $line['invoice_unit_cost'] ?? 0,
            ]);
        }
    }

    private function transition(ImportShipment $shipment, string $from, string $to, int $actorId, string $action): void
    {
        DB::transaction(function () use ($shipment, $from, $to, $actorId, $action): void {
            $lockedShipment = ImportShipment::query()->lockForUpdate()->findOrFail($shipment->id);
            $this->ensureStatus($lockedShipment, $from);
            $lockedShipment->update(['status' => $to]);
            $this->recordEvent($lockedShipment, $action, $from, $to, 'Shipment status changed.', $actorId);
        });
    }

    private function recordEvent(
        ImportShipment $shipment,
        string $action,
        ?string $fromStatus,
        ?string $toStatus,
        ?string $description,
        ?int $userId,
    ): void {
        $shipment->events()->create([
            'action' => $action,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'description' => $description,
            'user_id' => $userId,
        ]);
    }

    private function ensureStatus(ImportShipment $shipment, string $expectedStatus): void
    {
        if ($shipment->status !== $expectedStatus) {
            throw ValidationException::withMessages([
                'status' => 'This shipment cannot perform that action from its current status.',
            ]);
        }
    }

    private function ensureNotReceived(ImportShipment $shipment): void
    {
        if ($shipment->status === ImportShipment::STATUS_RECEIVED) {
            throw ValidationException::withMessages([
                'status' => 'Landed costs are locked after the shipment is received.',
            ]);
        }
    }
}
