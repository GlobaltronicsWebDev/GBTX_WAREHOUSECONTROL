@php
    $itemId = is_scalar($line['inventory_item_id'] ?? null) ? (string) $line['inventory_item_id'] : '';
    $quantity = is_scalar($line['quantity'] ?? null) ? (string) $line['quantity'] : '';
    $unit = is_scalar($line['unit_of_measurement'] ?? null) ? (string) $line['unit_of_measurement'] : '';
    $item = $itemsById->get($itemId);
    $label = $item
        ? ($item->po_sku_number ?: 'ID-'.$item->id).' — '.$item->item_description.' ('.min((int) $item->available_qty, (int) $item->on_hand, (int) $item->total_on_hand).' available)'
        : 'Unavailable product ('.$itemId.')';
    $location = $item
        ? ($item->warehouseLocation?->name ?: $item->location ?: 'Unassigned').($item->sub_location ? ' / '.$item->sub_location : '')
        : '—';
@endphp
<tr class="border-b border-[#E5E7EB]">
    <td class="p-2">
        {{ $label }}
        <input type="hidden" name="lines[{{ $index }}][inventory_item_id]" value="{{ $itemId }}" data-line-item>
    </td>
    <td class="p-2">{{ $location }}</td>
    <td class="p-2">
        {{ $quantity }}
        <input type="hidden" name="lines[{{ $index }}][quantity]" value="{{ $quantity }}">
    </td>
    <td class="p-2">
        {{ $unit }}
        <input type="hidden" name="lines[{{ $index }}][unit_of_measurement]" value="{{ $unit }}">
    </td>
    <td class="p-2">
        <button type="button" data-remove-stock-line class="text-red-600 underline" aria-label="Remove {{ $label }}">Remove</button>
    </td>
</tr>
