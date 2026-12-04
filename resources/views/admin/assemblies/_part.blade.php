<div class="assembly-part grid gap-2 border border-[#E5E7EB] p-3 sm:grid-cols-3">
    <label class="text-[11px]">Part
        <select name="parts[{{ $index }}][inventory_item_id]" required class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
            <option value="">Select a part</option>
            @foreach ($items as $item)
                <option value="{{ $item->id }}" @selected((string) ($part['inventory_item_id'] ?? '') === (string) $item->id)>{{ $item->item_description }} ({{ $item->unit_of_measurement }})</option>
            @endforeach
        </select>
    </label>
    <label class="text-[11px]">Quantity
        <input type="number" min="1" max="4294967295" name="parts[{{ $index }}][quantity]" value="{{ $part['quantity'] ?? '' }}" required class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
    </label>
    <label class="text-[11px]">Declared Stock In source
        <select name="parts[{{ $index }}][source_stock_transaction_line_id]" class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
            <option value="">Unknown</option>
            @foreach ($sources as $source)
                <option value="{{ $source->id }}" @selected((string) ($part['source_stock_transaction_line_id'] ?? '') === (string) $source->id)>{{ $source->transaction->reference_number }} · {{ $source->product_name }} · {{ $source->warehouse_location_name }}</option>
            @endforeach
        </select>
    </label>
    <button type="button" class="remove-part text-left text-[11px] text-red-600">Remove part</button>
</div>
