<div class="overflow-x-auto border border-[#E5E7EB]">
    <table class="w-full min-w-200 text-left text-[12px]">
        <thead class="bg-[#F8F9FA] text-[11px] text-slate-500">
            <tr>
                <th class="px-2 py-2">Description</th>
                <th class="px-2 py-2">Inventory item</th>
                <th class="w-20 px-2 py-2">Qty</th>
                <th class="w-20 px-2 py-2">UOM</th>
                <th class="w-28 px-2 py-2">Unit cost</th>
                <th class="w-16 px-2 py-2"></th>
            </tr>
        </thead>
        <tbody id="procurement-lines">
            @foreach ($lines as $index => $line)
                @php $line = (array) $line; @endphp
                <tr>
                    <td class="p-2"><input name="lines[{{ $index }}][description]" value="{{ $line['description'] ?? '' }}" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                    <td class="p-2">
                        <select name="lines[{{ $index }}][inventory_item_id]" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5">
                            <option value="">None</option>
                            @foreach ($inventoryItems as $item)
                                <option value="{{ $item->id }}" @selected((string) ($line['inventory_item_id'] ?? '') === (string) $item->id)>{{ $item->item_description }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td class="p-2"><input type="number" min="1" name="lines[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" required class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                    <td class="p-2"><input name="lines[{{ $index }}][uom]" value="{{ $line['uom'] ?? 'PCS' }}" maxlength="50" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                    <td class="p-2"><input type="number" min="0" step="0.01" name="lines[{{ $index }}][{{ $costField }}]" value="{{ $line[$costField] ?? '' }}" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                    <td class="p-2 text-right"><button type="button" class="text-[11px] text-red-600" data-remove-line>Remove</button></td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
<button type="button" id="add-procurement-line" class="text-[12px] font-medium text-[#2563EB]">Add line</button>

@push('scripts')
    <script>
        const lineBody = document.getElementById('procurement-lines');
        const costField = @json($costField);
        const itemOptions = @json($inventoryItems->map(fn ($item) => ['id' => $item->id, 'name' => $item->item_description])->values());
        document.getElementById('add-procurement-line').addEventListener('click', () => {
            const index = Date.now();
            const options = ['<option value="">None</option>'].concat(itemOptions.map((item) => `<option value="${item.id}">${item.name}</option>`)).join('');
            const row = document.createElement('tr');
            row.innerHTML = `<td class="p-2"><input name="lines[${index}][description]" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                <td class="p-2"><select name="lines[${index}][inventory_item_id]" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5">${options}</select></td>
                <td class="p-2"><input type="number" min="1" name="lines[${index}][quantity]" value="1" required class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                <td class="p-2"><input name="lines[${index}][uom]" value="PCS" maxlength="50" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                <td class="p-2"><input type="number" min="0" step="0.01" name="lines[${index}][${costField}]" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                <td class="p-2 text-right"><button type="button" class="text-[11px] text-red-600" data-remove-line>Remove</button></td>`;
            lineBody.append(row);
        });
        lineBody.addEventListener('click', (event) => {
            if (event.target.matches('[data-remove-line]') && lineBody.querySelectorAll('tr').length > 1) {
                event.target.closest('tr').remove();
            }
        });
    </script>
@endpush
