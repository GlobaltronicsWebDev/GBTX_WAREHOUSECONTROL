@php
    $itemId = is_scalar($part['inventory_item_id'] ?? null) ? (string) $part['inventory_item_id'] : '';
    $quantity = is_scalar($part['quantity'] ?? null) ? (string) $part['quantity'] : '';
    $sourceId = is_scalar($part['source_stock_transaction_line_id'] ?? null) ? (string) $part['source_stock_transaction_line_id'] : '';
    $item = $itemsById->get($itemId);
    $source = $sourcesById->get($sourceId);
    $itemLabel = $item ? $item->item_description.' ('.$item->unit_of_measurement.')' : 'Unavailable item';
@endphp
<tr class="border-b border-[#E5E7EB]">
    <td class="p-2">{{ $itemLabel }}<input type="hidden" name="parts[{{ $index }}][inventory_item_id]" value="{{ $itemId }}" data-part-item></td>
    <td class="p-2">{{ $quantity }}<input type="hidden" name="parts[{{ $index }}][quantity]" value="{{ $quantity }}"></td>
    <td class="p-2">{{ $source ? $source->transaction->reference_number.' · '.$source->product_name.' · '.$source->warehouse_location_name : ($sourceId ? 'Unavailable source' : 'Unknown') }}<input type="hidden" name="parts[{{ $index }}][source_stock_transaction_line_id]" value="{{ $sourceId }}"></td>
    <td class="p-2"><button type="button" class="remove-part text-red-600 underline" aria-label="Remove {{ $itemLabel }}">Remove</button></td>
</tr>
