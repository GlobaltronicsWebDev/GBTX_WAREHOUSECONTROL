@php
    $selectedItem = $inventoryItems->firstWhere('id', (int) ($line['inventory_item_id'] ?? 0));
    $productName = $line['product_name'] ?? $selectedItem?->item_description ?? 'Product unavailable';
    $productSku = $line['product_sku'] ?? ($selectedItem?->po_sku_number ?: ($selectedItem ? 'ID-'.$selectedItem->id : ''));
    $unit = $line['unit_of_measurement'] ?? $selectedItem?->unit_of_measurement ?? 'PCS';
@endphp
<tr data-receipt-line data-line-index="{{ $index }}" class="align-top">
    <td class="px-3 py-2.5">
        <span class="block font-medium text-slate-800">{{ $productName }}</span>
        <span class="mt-0.5 block font-mono text-[10px] text-slate-500">{{ $productSku }}</span>
    </td>
    <td class="px-3 py-2.5 text-right font-mono tabular-nums">{{ $line['quantity'] ?? '' }} {{ $unit }}</td>
    <td class="px-3 py-2.5 text-slate-600">{{ $line['model_serial'] ?: '—' }}</td>
    <td class="px-3 py-2.5 text-right">
        <button type="button" data-remove-receipt-line class="text-[10px] font-medium text-rose-600 hover:underline">Remove</button>
        <input type="hidden" name="lines[{{ $index }}][inventory_item_id]" value="{{ $line['inventory_item_id'] ?? '' }}">
        <input type="hidden" name="lines[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? '' }}">
        <input type="hidden" name="lines[{{ $index }}][model_serial]" value="{{ $line['model_serial'] ?? '' }}">
    </td>
</tr>
