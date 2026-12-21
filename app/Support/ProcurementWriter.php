<?php

namespace App\Support;

use App\Models\PaymentRequest;
use App\Models\PaymentRequestLine;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderLine;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestLine;
use App\Models\User;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ProcurementWriter
{
    /**
     * @param  array<string, mixed>  $validated
     */
    public function createPurchaseRequest(array $validated, User $user): PurchaseRequest
    {
        return DB::transaction(function () use ($validated, $user): PurchaseRequest {
            $request = new PurchaseRequest(Arr::except($validated, 'lines'));
            $request->number = $this->nextNumber('purchase_request', 'PR-');
            $request->status = 'draft';
            $request->requested_by = $user->id;
            $request->saveOrFail();
            $this->saveRequestLines($request, $validated['lines']);

            return $request;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updatePurchaseRequest(PurchaseRequest $request, array $validated): PurchaseRequest
    {
        return DB::transaction(function () use ($request, $validated): PurchaseRequest {
            $request = PurchaseRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureStatus($request->status, ['draft'], 'A purchase request can only be edited while it is a draft.');
            $request->fill(Arr::except($validated, 'lines'))->saveOrFail();
            $request->lines()->delete();
            $this->saveRequestLines($request, $validated['lines']);

            return $request;
        });
    }

    public function submitPurchaseRequest(PurchaseRequest $request): PurchaseRequest
    {
        return DB::transaction(function () use ($request): PurchaseRequest {
            $request = PurchaseRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureStatus($request->status, ['draft'], 'Only a draft purchase request can be submitted.');
            $request->status = 'submitted';
            $request->saveOrFail();

            return $request;
        });
    }

    public function decidePurchaseRequest(PurchaseRequest $request, string $decision, User $user): PurchaseRequest
    {
        return DB::transaction(function () use ($request, $decision, $user): PurchaseRequest {
            $request = PurchaseRequest::query()->lockForUpdate()->findOrFail($request->id);
            $this->ensureStatus($request->status, ['submitted'], 'Only a submitted purchase request can be approved or rejected.');
            $request->status = $decision;
            $request->decided_by = $user->id;
            $request->decided_at = now();
            $request->saveOrFail();

            return $request;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function createPurchaseOrder(array $validated, User $user): PurchaseOrder
    {
        return DB::transaction(function () use ($validated, $user): PurchaseOrder {
            $purchaseRequest = $this->lockApprovedRequest($validated['purchase_request_id'] ?? null);
            $order = new PurchaseOrder(Arr::except($validated, 'lines'));
            $order->number = $this->nextNumber('purchase_order', 'PO-');
            $order->status = 'draft';
            $order->created_by = $user->id;
            $order->saveOrFail();
            $this->saveOrderLines($order, $validated['lines']);
            $purchaseRequest?->forceFill(['status' => 'converted'])->saveOrFail();

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updatePurchaseOrder(PurchaseOrder $order, array $validated): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $validated): PurchaseOrder {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);
            $this->ensureStatus($order->status, ['draft'], 'A purchase order can only be edited while it is a draft.');
            $order->fill(Arr::except($validated, ['lines', 'purchase_request_id']))->saveOrFail();
            $order->lines()->delete();
            $this->saveOrderLines($order, $validated['lines']);

            return $order;
        });
    }

    public function issuePurchaseOrder(PurchaseOrder $order, User $user): PurchaseOrder
    {
        return DB::transaction(function () use ($order, $user): PurchaseOrder {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);
            $this->ensureStatus($order->status, ['draft'], 'Only a draft purchase order can be issued.');
            if (trim($order->supplier_name) === '') {
                throw ValidationException::withMessages(['supplier_name' => 'A supplier is required before the purchase order can be issued.']);
            }
            if ($order->lines()->doesntExist()) {
                throw ValidationException::withMessages(['lines' => 'Add at least one line before issuing the purchase order.']);
            }
            $order->status = 'issued';
            $order->issued_by = $user->id;
            $order->issued_at = now();
            $order->saveOrFail();

            return $order;
        });
    }

    public function closePurchaseOrder(PurchaseOrder $order): PurchaseOrder
    {
        return DB::transaction(function () use ($order): PurchaseOrder {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);
            $this->ensureStatus($order->status, ['issued'], 'Only an issued purchase order can be closed.');
            $order->status = 'closed';
            $order->saveOrFail();

            return $order;
        });
    }

    public function cancelPurchaseOrder(PurchaseOrder $order): PurchaseOrder
    {
        return DB::transaction(function () use ($order): PurchaseOrder {
            $order = PurchaseOrder::query()->lockForUpdate()->findOrFail($order->id);
            $this->ensureStatus($order->status, ['draft', 'issued'], 'This purchase order can no longer be cancelled.');
            if ($order->paymentRequests()->where('status', '!=', 'rejected')->exists()) {
                throw ValidationException::withMessages(['status' => 'Cancel the open payment requests before cancelling this purchase order.']);
            }
            $order->load('purchaseRequest');
            if ($order->purchaseRequest?->status === 'converted') {
                $order->purchaseRequest->forceFill(['status' => 'approved'])->saveOrFail();
            }
            $order->status = 'cancelled';
            $order->saveOrFail();

            return $order;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function createPaymentRequest(array $validated, User $user): PaymentRequest
    {
        return DB::transaction(function () use ($validated, $user): PaymentRequest {
            $order = $this->lockPayableOrder((int) $validated['purchase_order_id']);
            $amountCents = $this->paymentAllocationTotal($order, $validated['lines'], $validated['amount']);
            $amount = $amountCents / 100;
            $this->ensureAmountFits($order, $amount);
            $payment = new PaymentRequest(Arr::except($validated, 'lines'));
            $payment->amount = number_format($amount, 2, '.', '');
            $payment->number = $this->nextNumber('payment_request', 'PAY-');
            $payment->status = 'draft';
            $payment->requested_by = $user->id;
            $payment->saveOrFail();
            $this->savePaymentRequestLines($payment, $validated['lines']);

            return $payment;
        });
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    public function updatePaymentRequest(PaymentRequest $payment, array $validated): PaymentRequest
    {
        return DB::transaction(function () use ($payment, $validated): PaymentRequest {
            $payment = PaymentRequest::query()->lockForUpdate()->findOrFail($payment->id);
            $this->ensureStatus($payment->status, ['draft'], 'A payment request can only be edited while it is a draft.');
            $order = $this->lockPayableOrder((int) $validated['purchase_order_id']);
            $amountCents = $this->paymentAllocationTotal($order, $validated['lines'], $validated['amount'], $payment->id);
            $amount = $amountCents / 100;
            $this->ensureAmountFits($order, $amount, $payment->id);
            $payment->fill(Arr::except($validated, 'lines'));
            $payment->amount = number_format($amount, 2, '.', '');
            $payment->saveOrFail();
            $payment->lines()->delete();
            $this->savePaymentRequestLines($payment, $validated['lines']);

            return $payment;
        });
    }

    public function submitPaymentRequest(PaymentRequest $payment): PaymentRequest
    {
        return DB::transaction(function () use ($payment): PaymentRequest {
            $payment = PaymentRequest::query()->lockForUpdate()->findOrFail($payment->id);
            $this->ensureStatus($payment->status, ['draft'], 'Only a draft payment request can be submitted.');
            $order = $this->lockPayableOrder($payment->purchase_order_id);
            $this->ensureAmountFits($order, (float) $payment->amount, $payment->id);
            $payment->status = 'submitted';
            $payment->saveOrFail();

            return $payment;
        });
    }

    public function decidePaymentRequest(PaymentRequest $payment, string $decision, User $user): PaymentRequest
    {
        return DB::transaction(function () use ($payment, $decision, $user): PaymentRequest {
            $payment = PaymentRequest::query()->lockForUpdate()->findOrFail($payment->id);
            $this->ensureStatus($payment->status, ['submitted'], 'Only a submitted payment request can be approved or rejected.');
            $payment->status = $decision;
            $payment->decided_by = $user->id;
            $payment->decided_at = now();
            $payment->saveOrFail();

            return $payment;
        });
    }

    public function payPaymentRequest(PaymentRequest $payment): PaymentRequest
    {
        return DB::transaction(function () use ($payment): PaymentRequest {
            $payment = PaymentRequest::query()->lockForUpdate()->findOrFail($payment->id);
            $this->ensureStatus($payment->status, ['approved'], 'Only an approved payment request can be marked paid.');
            $payment->status = 'paid';
            $payment->paid_at = now();
            $payment->saveOrFail();

            return $payment;
        });
    }

    private function nextNumber(string $key, string $prefix): string
    {
        $sequence = DB::table('procurement_sequences')->where('key', $key)->lockForUpdate()->first();
        if ($sequence === null) {
            throw new \RuntimeException("The {$key} number sequence is missing.");
        }

        $number = $sequence->last_number + 1;
        DB::table('procurement_sequences')->where('key', $key)->update(['last_number' => $number]);

        return $prefix.str_pad((string) $number, 6, '0', STR_PAD_LEFT);
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function saveRequestLines(PurchaseRequest $request, array $lines): void
    {
        foreach ($lines as $line) {
            $request->lines()->save(new PurchaseRequestLine([
                'inventory_item_id' => $line['inventory_item_id'] ?? null,
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'uom' => ($line['uom'] ?? null) ?: 'PCS',
                'estimated_unit_cost' => $line['estimated_unit_cost'] ?? 0,
            ]));
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function saveOrderLines(PurchaseOrder $order, array $lines): void
    {
        foreach ($lines as $line) {
            $order->lines()->save(new PurchaseOrderLine([
                'inventory_item_id' => $line['inventory_item_id'] ?? null,
                'description' => $line['description'],
                'quantity' => $line['quantity'],
                'uom' => ($line['uom'] ?? null) ?: 'PCS',
                'unit_cost' => $line['unit_cost'] ?? 0,
            ]));
        }
    }

    private function lockApprovedRequest(mixed $id): ?PurchaseRequest
    {
        if ($id === null || $id === '') {
            return null;
        }

        $request = PurchaseRequest::query()->lockForUpdate()->find($id);
        if ($request === null || $request->status !== 'approved') {
            throw ValidationException::withMessages([
                'purchase_request_id' => 'Choose an approved purchase request that has not already been ordered.',
            ]);
        }

        return $request;
    }

    private function lockPayableOrder(int $id): PurchaseOrder
    {
        $order = PurchaseOrder::query()->lockForUpdate()->find($id);
        if ($order === null || ! in_array($order->status, ['issued', 'closed'], true)) {
            throw ValidationException::withMessages([
                'purchase_order_id' => 'Payment requests can only be filed against an issued or closed purchase order.',
            ]);
        }
        $order->load('lines');

        return $order;
    }

    private function ensureAmountFits(PurchaseOrder $order, float $amount, ?int $exceptPaymentId = null): void
    {
        if ($amount > $order->balance($exceptPaymentId) + 0.001) {
            throw ValidationException::withMessages([
                'amount' => 'The amount is higher than the unpaid balance of '.$order->number.'.',
            ]);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function paymentAllocationTotal(
        PurchaseOrder $order,
        array $lines,
        string|int|float $amount,
        ?int $exceptPaymentId = null,
    ): int
    {
        $orderLines = $order->lines->keyBy('id');
        $orderLineIds = $orderLines->keys()->all();
        $seenLineIds = [];
        $allocationTotalCents = 0;
        $committedAllocations = PaymentRequestLine::query()
            ->whereIn('purchase_order_line_id', $orderLineIds)
            ->whereHas('paymentRequest', function ($query) use ($order, $exceptPaymentId): void {
                $query->where('purchase_order_id', $order->id)
                    ->where('status', '!=', 'rejected')
                    ->when($exceptPaymentId, fn ($query) => $query->whereKeyNot($exceptPaymentId));
            })
            ->get(['purchase_order_line_id', 'amount'])
            ->groupBy('purchase_order_line_id');

        foreach ($lines as $line) {
            $lineId = (int) $line['purchase_order_line_id'];
            if (! $orderLines->has($lineId) || in_array($lineId, $seenLineIds, true)) {
                throw ValidationException::withMessages([
                    'lines' => 'Choose each payment item from the selected purchase order only once.',
                ]);
            }

            $seenLineIds[] = $lineId;
            $allocationCents = (int) round((float) $line['amount'] * 100);
            $orderLine = $orderLines->get($lineId);
            $lineTotalCents = (int) round($orderLine->quantity * (float) $orderLine->unit_cost * 100);
            $alreadyCommittedCents = (int) round((float) $committedAllocations->get($lineId, collect())
                ->sum(fn (PaymentRequestLine $allocation): float => (float) $allocation->amount) * 100);

            if ($allocationCents > max(0, $lineTotalCents - $alreadyCommittedCents)) {
                throw ValidationException::withMessages([
                    'lines' => 'An item allocation exceeds its remaining unpaid PO line total.',
                ]);
            }

            $allocationTotalCents += $allocationCents;
        }

        $amountCents = (int) round((float) $amount * 100);
        if ($allocationTotalCents !== $amountCents) {
            throw ValidationException::withMessages([
                'amount' => 'The item allocations must add up exactly to the payment request amount.',
            ]);
        }

        return $allocationTotalCents;
    }

    /**
     * @param  array<int, array<string, mixed>>  $lines
     */
    private function savePaymentRequestLines(PaymentRequest $payment, array $lines): void
    {
        foreach ($lines as $line) {
            $payment->lines()->save(new PaymentRequestLine([
                'purchase_order_line_id' => $line['purchase_order_line_id'],
                'amount' => $line['amount'],
            ]));
        }
    }

    /**
     * @param  list<string>  $allowed
     */
    private function ensureStatus(string $status, array $allowed, string $message): void
    {
        if (! in_array($status, $allowed, true)) {
            throw ValidationException::withMessages(['status' => $message]);
        }
    }
}
