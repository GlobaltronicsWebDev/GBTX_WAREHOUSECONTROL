<?php

namespace App\Support;

use App\Models\Assembly;
use App\Models\InventoryItem;
use App\Models\StockTransactionLine;
use App\Models\TransactionNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AssemblyWriter
{
    /**
     * @param  array<string, mixed>  $validated
     */
    public function create(array $validated, User $user): Assembly
    {
        return DB::transaction(function () use ($validated, $user): Assembly {
            $this->validateParts($validated);

            $assembly = Assembly::query()->create([
                'name' => $validated['name'] ?? null,
                'finished_inventory_item_id' => $validated['finished_inventory_item_id'],
                'quantity' => $validated['quantity'],
                'created_by' => $user->id,
            ]);
            $assembly->parts()->createMany($validated['parts']);

            return $assembly;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function update(Assembly $assembly, array $validated): Assembly
    {
        return DB::transaction(function () use ($assembly, $validated): Assembly {
            $assembly = Assembly::query()->lockForUpdate()->findOrFail($assembly->id);
            abort_unless($assembly->status === 'draft', 403, 'Only draft assemblies can be edited.');
            $this->validateParts($validated);
            $assembly->fill([
                'name' => $validated['name'] ?? null,
                'finished_inventory_item_id' => $validated['finished_inventory_item_id'],
                'quantity' => $validated['quantity'],
            ])->saveOrFail();

            $existing = $assembly->parts()->get()->keyBy('inventory_item_id');
            $requestedIds = collect($validated['parts'])->pluck('inventory_item_id')->map(fn ($id) => (int) $id);
            foreach ($existing as $part) {
                if (! $requestedIds->contains((int) $part->inventory_item_id)) {
                    $part->delete();
                }
            }
            foreach ($validated['parts'] as $part) {
                $attributes = [
                    'quantity' => $part['quantity'],
                    'source_stock_transaction_line_id' => $part['source_stock_transaction_line_id'] ?? null,
                ];
                $existingPart = $existing->get((int) $part['inventory_item_id']);
                if ($existingPart) {
                    $existingPart->fill($attributes)->saveOrFail();
                } else {
                    $assembly->parts()->create(['inventory_item_id' => $part['inventory_item_id']] + $attributes);
                }
            }

            return $assembly;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function validateParts(array $validated): void
    {
        foreach ($validated['parts'] as $index => $part) {
            if ((int) $part['inventory_item_id'] === (int) $validated['finished_inventory_item_id']) {
                throw ValidationException::withMessages([
                    "parts.{$index}.inventory_item_id" => 'The finished item cannot also be a part.',
                ]);
            }

            if (! empty($part['source_stock_transaction_line_id'])) {
                $sourceExists = StockTransactionLine::query()
                    ->whereKey($part['source_stock_transaction_line_id'])
                    ->where('inventory_item_id', $part['inventory_item_id'])
                    ->whereHas('transaction', fn ($query) => $query->where('type', 'in'))
                    ->exists();
                if (! $sourceExists) {
                    throw ValidationException::withMessages([
                        "parts.{$index}.source_stock_transaction_line_id" => 'Select a Stock In line for this part.',
                    ]);
                }
            }
        }
    }

    public function release(Assembly $assembly, User $user, StockTransactionWriter $stockWriter): Assembly
    {
        return DB::transaction(function () use ($assembly, $user, $stockWriter): Assembly {
            $assembly = Assembly::query()->lockForUpdate()->findOrFail($assembly->id);
            if ($assembly->status !== 'draft') {
                throw ValidationException::withMessages(['assembly' => 'Only draft assemblies can be released.']);
            }
            $assembly->load('parts');
            if ($assembly->parts->isEmpty()) {
                throw ValidationException::withMessages(['assembly' => 'Add at least one part before release.']);
            }

            $ids = $assembly->parts->pluck('inventory_item_id')->push($assembly->finished_inventory_item_id)->unique();
            $items = InventoryItem::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            if ($items->count() !== $ids->count() || $items->contains(fn (InventoryItem $item) => $item->warehouse_location_id === null)) {
                throw ValidationException::withMessages(['assembly' => 'All items must be available and assigned to a warehouse.']);
            }

            $date = now()->toDateString();
            $reference = 'Assembly #'.$assembly->id;
            $out = $stockWriter->create('out', [
                'transaction_date' => $date,
                'department_customer' => $reference,
                'released_by' => $user->name,
                'received_by' => $user->name,
                'lines' => $assembly->parts->map(fn ($part) => [
                    'inventory_item_id' => $part->inventory_item_id,
                    'quantity' => $part->quantity,
                    'unit_of_measurement' => $items->get($part->inventory_item_id)->unit_of_measurement,
                ])->all(),
            ], $user->id, null);
            $in = $stockWriter->create('in', [
                'transaction_date' => $date,
                'supplier_name' => $reference,
                'received_by' => $user->name,
                'lines' => [[
                    'inventory_item_id' => $assembly->finished_inventory_item_id,
                    'quantity' => $assembly->quantity,
                    'unit_of_measurement' => $items->get($assembly->finished_inventory_item_id)->unit_of_measurement,
                ]],
            ], $user->id, null);

            $assembly->forceFill([
                'status' => 'released',
                'released_by' => $user->id,
                'released_at' => now(),
                'stock_out_id' => $out->id,
                'stock_in_id' => $in->id,
            ])->saveOrFail();

            $finishedLine = $in->lines()->firstOrFail();
            $recipients = User::query()->warehouseNotificationRecipients($user->id)->get();
            foreach ($recipients as $recipient) {
                TransactionNotification::log(
                    title: 'Assembly #'.$assembly->id.' released',
                    message: $finishedLine->product_name.': +'.$finishedLine->quantity.'; stock after release: '.$finishedLine->stock_after.' '.$finishedLine->unit_of_measurement.'. View assembly for all stock changes.',
                    type: 'assembly_released',
                    referenceId: (string) $assembly->id,
                    actor: $user,
                    targetUserId: $recipient->id,
                );
            }

            return $assembly;
        });
    }

    public function deconstruct(Assembly $assembly, User $user, StockTransactionWriter $stockWriter): Assembly
    {
        return DB::transaction(function () use ($assembly, $user, $stockWriter): Assembly {
            $assembly = Assembly::query()->lockForUpdate()->findOrFail($assembly->id);
            if ($assembly->status !== 'released') {
                throw ValidationException::withMessages(['assembly' => 'Only released assemblies can be deconstructed.']);
            }
            if ($assembly->deconstructed_at !== null) {
                throw ValidationException::withMessages(['assembly' => 'This assembly has already been deconstructed.']);
            }

            $assembly->load('parts');
            $ids = $assembly->parts->pluck('inventory_item_id')->push($assembly->finished_inventory_item_id)->unique();
            $items = InventoryItem::query()->whereIn('id', $ids)->orderBy('id')->lockForUpdate()->get()->keyBy('id');

            $date = now()->toDateString();
            $reference = 'Reverse Assembly #'.$assembly->id;

            // Reverse Stock Out: Stock In the parts that were removed
            $reverseOut = $stockWriter->create('in', [
                'transaction_date' => $date,
                'supplier_name' => $reference,
                'received_by' => $user->name,
                'lines' => $assembly->parts->map(fn ($part) => [
                    'inventory_item_id' => $part->inventory_item_id,
                    'quantity' => $part->quantity,
                    'unit_of_measurement' => $items->get($part->inventory_item_id)->unit_of_measurement,
                ])->all(),
            ], $user->id, null);

            // Reverse Stock In: Stock Out the finished item
            $reverseIn = $stockWriter->create('out', [
                'transaction_date' => $date,
                'department_customer' => $reference,
                'released_by' => $user->name,
                'received_by' => $user->name,
                'lines' => [[
                    'inventory_item_id' => $assembly->finished_inventory_item_id,
                    'quantity' => $assembly->quantity,
                    'unit_of_measurement' => $items->get($assembly->finished_inventory_item_id)->unit_of_measurement,
                ]],
            ], $user->id, null);

            $assembly->forceFill([
                'status' => 'deconstructed',
                'deconstructed_by' => $user->id,
                'deconstructed_at' => now(),
                'reverse_stock_out_id' => $reverseOut->id,
                'reverse_stock_in_id' => $reverseIn->id,
            ])->saveOrFail();

            $finishedLine = $reverseIn->lines()->firstOrFail();
            $recipients = User::query()->warehouseNotificationRecipients($user->id)->get();
            foreach ($recipients as $recipient) {
                TransactionNotification::log(
                    title: 'Assembly #'.$assembly->id.' deconstructed',
                    message: $finishedLine->product_name.': -'.$finishedLine->quantity.'; stock after deconstruction: '.$finishedLine->stock_after.' '.$finishedLine->unit_of_measurement.'. View assembly for all stock changes.',
                    type: 'assembly_deconstructed',
                    referenceId: (string) $assembly->id,
                    actor: $user,
                    targetUserId: $recipient->id,
                );
            }

            return $assembly;
        });
    }
}
