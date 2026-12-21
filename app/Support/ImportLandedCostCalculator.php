<?php

namespace App\Support;

use App\Models\ImportShipment;
use Illuminate\Validation\ValidationException;

class ImportLandedCostCalculator
{
    public function recalculate(ImportShipment $shipment): void
    {
        $lines = $shipment->lines()->orderBy('id')->get();
        if ($lines->isEmpty()) {
            return;
        }

        $totalCostCents = (int) round((float) $shipment->costs()->sum('amount_php') * 100);
        $exchangeRate = (float) $shipment->exchange_rate;
        $invoiceValues = $lines->map(
            fn ($line): float => round($line->quantity * (float) $line->invoice_unit_cost * $exchangeRate * 100),
        );
        $totalInvoiceValue = $invoiceValues->sum();
        $bases = $totalInvoiceValue > 0
            ? $invoiceValues
            : $lines->map(fn ($line): int => $line->quantity);
        $totalBasis = $bases->sum();
        $remainingCostCents = $totalCostCents;
        $lastIndex = $lines->keys()->last();

        foreach ($lines as $index => $line) {
            $basis = $bases->get($index, 0);
            $allocatedCostCents = $index === $lastIndex
                ? $remainingCostCents
                : min($remainingCostCents, (int) floor($totalCostCents * ($basis / $totalBasis)));
            $remainingCostCents -= $allocatedCostCents;
            $invoiceValueCents = $invoiceValues->get($index, 0);
            $landedValueCents = $invoiceValueCents + $allocatedCostCents;
            $landedUnitCost = $landedValueCents / 100 / $line->quantity;
            if ($landedUnitCost > 9999999999.9999) {
                throw ValidationException::withMessages([
                    'lines' => 'The calculated landed unit cost exceeds the supported inventory valuation limit.',
                ]);
            }

            $line->forceFill([
                'allocated_cost_php' => number_format($allocatedCostCents / 100, 2, '.', ''),
                'landed_unit_cost_php' => number_format($landedUnitCost, 4, '.', ''),
            ])->saveOrFail();
        }
    }
}
