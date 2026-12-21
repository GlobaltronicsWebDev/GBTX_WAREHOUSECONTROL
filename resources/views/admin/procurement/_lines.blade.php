@php
    $initialLineCount = collect($lines)->filter(function ($line): bool {
        return trim((string) (((array) $line)['description'] ?? '')) !== '';
    })->count();
    $pickerProducts = $inventoryItems->map(fn ($item): array => [
        'id' => $item->id,
        'sku' => $item->po_sku_number ?: 'ID-'.$item->id,
        'name' => $item->item_description,
        'manufacturer' => $item->manufacturer ?: '',
        'model' => $item->model_pixel_pitch ?: '',
        'unit' => $item->unit_of_measurement ?: 'PCS',
    ])->values();
@endphp
<section class="space-y-3" aria-labelledby="procurement-lines-heading">
    <div class="flex items-center justify-between gap-2 border-b border-[#E5E7EB] pb-2">
        <div>
            <h2 id="procurement-lines-heading" class="text-[13px] font-semibold">Requested products</h2>
            <p class="mt-1 text-[10px] text-slate-500">Search the inventory catalog or add a custom line below.</p>
        </div>
        <span id="procurement-product-count" class="text-[10px] text-slate-500">{{ $initialLineCount }} {{ $initialLineCount === 1 ? 'product' : 'products' }} added</span>
    </div>
    @include('admin.procurement._inventory-picker', ['pickerId' => 'procurement-picker', 'pickerProducts' => $pickerProducts])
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
                    <tr data-procurement-line data-line-index="{{ $index }}">
                        <td class="p-2"><input name="lines[{{ $index }}][description]" value="{{ $line['description'] ?? '' }}" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                        <td class="p-2">
                            <select name="lines[{{ $index }}][inventory_item_id]" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5">
                                <option value="">None</option>
                                @foreach ($inventoryItems as $item)
                                    <option value="{{ $item->id }}" @selected((string) ($line['inventory_item_id'] ?? '') === (string) $item->id)>{{ $item->po_sku_number ?: 'ID-'.$item->id }} — {{ $item->item_description }}</option>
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
        <template id="procurement-line-template">
            <tr data-procurement-line data-line-index="__INDEX__">
                <td class="p-2"><input name="lines[__INDEX__][description]" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                <td class="p-2">
                    <select name="lines[__INDEX__][inventory_item_id]" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5">
                        <option value="">None</option>
                        @foreach ($inventoryItems as $item)
                            <option value="{{ $item->id }}">{{ $item->po_sku_number ?: 'ID-'.$item->id }} — {{ $item->item_description }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="p-2"><input type="number" min="1" name="lines[__INDEX__][quantity]" value="1" required class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                <td class="p-2"><input name="lines[__INDEX__][uom]" value="PCS" maxlength="50" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                <td class="p-2"><input type="number" min="0" step="0.01" name="lines[__INDEX__][{{ $costField }}]" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5"></td>
                <td class="p-2 text-right"><button type="button" class="text-[11px] text-red-600" data-remove-line>Remove</button></td>
            </tr>
        </template>
        <div id="procurement-lines-empty" class="{{ $initialLineCount > 0 ? 'hidden ' : '' }}border-t border-[#E5E7EB] px-3 py-5 text-center text-[11px] text-slate-400">
            No products added yet. Search for a product and select “Add Product”.
        </div>
    </div>
    <button type="button" id="add-procurement-line" class="text-[12px] font-medium text-[#2563EB]">Add custom line</button>
</section>

@push('scripts')
    <script>
        (() => {
            const lineBody = document.getElementById('procurement-lines');
            const picker = document.getElementById('procurement-picker');
            const lineTemplate = document.getElementById('procurement-line-template');
            let nextLineIndex = Array.from(lineBody.querySelectorAll('[data-procurement-line]'))
                .reduce((maximum, line) => Math.max(maximum, Number(line.dataset.lineIndex) || 0), -1) + 1;

            const createLine = (index, product = null, quantity = 1) => {
                const row = lineTemplate.content.firstElementChild.cloneNode(true);
                row.dataset.lineIndex = String(index);
                row.querySelectorAll('[name]').forEach((input) => {
                    input.name = input.name.replace(/__INDEX__/g, String(index));
                });

                const description = row.querySelector('input[name$="[description]"]');
                const itemSelect = row.querySelector('select[name$="[inventory_item_id]"]');
                const quantityInput = row.querySelector('input[name$="[quantity]"]');
                const unitInput = row.querySelector('input[name$="[uom]"]');
                if (product) {
                    description.value = product.name;
                    itemSelect.value = String(product.id);
                    quantityInput.value = String(quantity);
                    unitInput.value = product.unit || 'PCS';
                }

                return row;
            };

            const blankLines = () => Array.from(lineBody.querySelectorAll('[data-procurement-line]')).filter((line) => {
                return line.querySelector('input[name$="[description]"]').value.trim() === ''
                    && line.querySelector('select[name$="[inventory_item_id]"]').value === '';
            });

            const updateLineState = () => {
                const productCount = Array.from(lineBody.querySelectorAll('[data-procurement-line]'))
                    .filter((line) => line.querySelector('input[name$="[description]"]').value.trim() !== '')
                    .length;
                document.getElementById('procurement-product-count').textContent = `${productCount} ${productCount === 1 ? 'product' : 'products'} added`;
                document.getElementById('procurement-lines-empty').classList.toggle('hidden', productCount > 0);
            };

            document.getElementById('add-procurement-line').addEventListener('click', () => {
                const blankLine = blankLines()[0];
                if (blankLine) {
                    blankLine.querySelector('input[name$="[description]"]').focus();
                    return;
                }

                lineBody.appendChild(createLine(nextLineIndex++));
                updateLineState();
            });
            lineBody.addEventListener('input', updateLineState);
            lineBody.addEventListener('change', updateLineState);
            lineBody.addEventListener('click', (event) => {
                if (event.target.matches('[data-remove-line]') && lineBody.querySelectorAll('[data-procurement-line]').length > 1) {
                    event.target.closest('[data-procurement-line]').remove();
                    updateLineState();
                }
            });
            picker.addEventListener('inventory-product-added', (event) => {
                const productId = String(event.detail.product.id);
                const alreadyAdded = Array.from(lineBody.querySelectorAll('select[name$="[inventory_item_id]"]'))
                    .some((select) => select.value === productId);
                if (alreadyAdded) {
                    picker.dispatchEvent(new CustomEvent('inventory-product-error', {
                        detail: 'This product is already in the requested list.',
                    }));
                    return;
                }

                const [blankLine, ...extraBlankLines] = blankLines();
                const newLine = createLine(nextLineIndex++, event.detail.product, event.detail.quantity);
                if (blankLine) {
                    blankLine.replaceWith(newLine);
                } else {
                    lineBody.appendChild(newLine);
                }
                extraBlankLines.forEach((line) => line.remove());
                updateLineState();
            });
            blankLines().slice(1).forEach((line) => line.remove());
            updateLineState();
        })();
    </script>
@endpush
