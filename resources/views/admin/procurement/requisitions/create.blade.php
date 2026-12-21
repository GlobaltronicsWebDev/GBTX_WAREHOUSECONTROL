@extends('layouts.operations-dashboard')

@section('title', 'New Requisition')
@section('breadcrumb', 'Requisitions / New')

@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <div>
            <h1 class="text-[20px] font-semibold text-slate-900">New Requisition</h1>
            <p class="mt-1 text-[12px] text-slate-500">Files a stock requisition for warehouse review. Leave the SRF number blank to assign the next number.</p>
        </div>
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @php
            $initialLineCount = collect($lines)->filter(fn ($line): bool => trim((string) (($line['item_model'] ?? '').($line['item_description'] ?? ''))) !== '')->count();
            $pickerProducts = $inventoryItems->map(fn ($item): array => [
                'id' => $item->id,
                'sku' => $item->po_sku_number ?: 'ID-'.$item->id,
                'name' => $item->item_description,
                'manufacturer' => $item->manufacturer ?: '',
                'model' => $item->model_pixel_pitch ?: '',
                'unit' => $item->unit_of_measurement ?: 'PCS',
            ])->values();
        @endphp
        <form method="POST" action="{{ route('admin.operations.installation.srf') }}" class="space-y-5 border border-[#E5E7EB] bg-white p-4 sm:p-5">
            @csrf
            <input type="hidden" name="return_to" value="procurement">
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="client" class="mb-1 block text-[11px] font-medium text-slate-700">Client</label>
                    <input id="client" name="client" value="{{ old('client') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="project_name" class="mb-1 block text-[11px] font-medium text-slate-700">Project</label>
                    <input id="project_name" name="project_name" value="{{ old('project_name') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="department" class="mb-1 block text-[11px] font-medium text-slate-700">Department</label>
                    <select id="department" name="department" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                        @foreach (['TECHNICAL', 'IT', 'SALES', 'PURCHASING'] as $department)
                            <option value="{{ $department }}" @selected(old('department', 'TECHNICAL') === $department)>{{ $department }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date_needed" class="mb-1 block text-[11px] font-medium text-slate-700">Date needed</label>
                    <input id="date_needed" type="date" name="date_needed" value="{{ old('date_needed') }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="srf_number" class="mb-1 block text-[11px] font-medium text-slate-700">SRF number</label>
                    <input id="srf_number" name="srf_number" value="{{ old('srf_number') }}" maxlength="100" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="po_number" class="mb-1 block text-[11px] font-medium text-slate-700">PO number</label>
                    <input id="po_number" name="po_number" value="{{ old('po_number') }}" maxlength="100" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
            </section>
            <div>
                <label for="notes" class="mb-1 block text-[11px] font-medium text-slate-700">Notes</label>
                <textarea id="notes" name="notes" rows="2" maxlength="500" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('notes') }}</textarea>
            </div>
            <section class="space-y-3" aria-labelledby="requisition-lines-heading">
                <div class="flex items-center justify-between gap-2 border-b border-[#E5E7EB] pb-2">
                    <div>
                        <h2 id="requisition-lines-heading" class="text-[13px] font-semibold">Requested products</h2>
                        <p class="mt-1 text-[10px] text-slate-500">Search the inventory catalog or add a custom line below.</p>
                    </div>
                    <span id="requisition-product-count" class="text-[10px] text-slate-500">{{ $initialLineCount }} {{ $initialLineCount === 1 ? 'product' : 'products' }} added</span>
                </div>
                @include('admin.procurement._inventory-picker', ['pickerId' => 'requisition-picker', 'pickerProducts' => $pickerProducts])
                <div class="overflow-x-auto border border-[#E5E7EB]">
                    <table class="w-full min-w-160 text-left text-[12px]">
                        <thead class="bg-[#F8F9FA] text-[11px] text-slate-500">
                            <tr>
                                <th class="px-2 py-2">Model</th>
                                <th class="px-2 py-2">Description</th>
                                <th class="w-24 px-2 py-2">Qty</th>
                                <th class="w-24 px-2 py-2">UOM</th>
                                <th class="w-16 px-2 py-2"></th>
                            </tr>
                        </thead>
                        <tbody id="requisition-lines">
                            @foreach ($lines as $index => $line)
                                <tr data-requisition-line data-line-index="{{ $index }}">
                                    <td class="p-2"><input name="items[{{ $index }}][item_model]" value="{{ $line['item_model'] ?? '' }}" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                    <td class="p-2"><input name="items[{{ $index }}][item_description]" value="{{ $line['item_description'] ?? '' }}" maxlength="1000" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                    <td class="p-2"><input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" required class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                    <td class="p-2"><input name="items[{{ $index }}][uom]" value="{{ $line['uom'] ?? 'PCS' }}" maxlength="50" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                    <td class="p-2 text-right"><button type="button" class="text-[11px] text-red-600" data-remove-line>Remove</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <div id="requisition-lines-empty" class="{{ $initialLineCount > 0 ? 'hidden ' : '' }}border-t border-[#E5E7EB] px-3 py-5 text-center text-[11px] text-slate-400">
                        No products added yet. Search for a product and select “Add Product”.
                    </div>
                </div>
                <button type="button" id="add-requisition-line" class="text-[12px] font-medium text-[#2563EB]">Add custom line</button>
            </section>
            <div class="flex justify-end">
                <div class="flex gap-2">
                    <a href="{{ route('admin.procurement.requisitions.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] text-slate-600">Cancel</a>
                    <button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Submit requisition</button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const body = document.getElementById('requisition-lines');
            const picker = document.getElementById('requisition-picker');
            let nextLineIndex = Array.from(body.querySelectorAll('[data-requisition-line]'))
                .reduce((maximum, line) => Math.max(maximum, Number(line.dataset.lineIndex) || 0), -1) + 1;

            const createInput = (name, value, type = 'text', attributes = {}) => {
                const input = document.createElement('input');
                input.name = name;
                input.value = value;
                input.type = type;
                input.className = 'w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]';
                Object.entries(attributes).forEach(([key, attributeValue]) => input.setAttribute(key, attributeValue));
                return input;
            };

            const createLine = (index, product = null, quantity = 1) => {
                const row = document.createElement('tr');
                row.dataset.requisitionLine = '';
                row.dataset.lineIndex = String(index);
                if (product) {
                    row.dataset.inventoryId = String(product.id);
                }

                const modelCell = row.insertCell();
                modelCell.className = 'p-2';
                modelCell.appendChild(createInput(`items[${index}][item_model]`, product?.model || product?.sku || '', 'text', { required: '', maxlength: '255' }));

                const descriptionCell = row.insertCell();
                descriptionCell.className = 'p-2';
                descriptionCell.appendChild(createInput(`items[${index}][item_description]`, product?.name || '', 'text', { maxlength: '1000' }));

                const quantityCell = row.insertCell();
                quantityCell.className = 'p-2';
                quantityCell.appendChild(createInput(`items[${index}][quantity]`, String(quantity), 'number', { min: '1', required: '' }));

                const unitCell = row.insertCell();
                unitCell.className = 'p-2';
                unitCell.appendChild(createInput(`items[${index}][uom]`, product?.unit || 'PCS', 'text', { maxlength: '50' }));

                const actionCell = row.insertCell();
                actionCell.className = 'p-2 text-right';
                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'text-[11px] text-red-600';
                removeButton.dataset.removeLine = '';
                removeButton.textContent = 'Remove';
                actionCell.appendChild(removeButton);

                return row;
            };

            const blankLines = () => Array.from(body.querySelectorAll('[data-requisition-line]')).filter((line) => {
                return line.querySelector('input[name$="[item_model]"]').value.trim() === ''
                    && line.querySelector('input[name$="[item_description]"]').value.trim() === '';
            });

            const updateLineState = () => {
                const count = Array.from(body.querySelectorAll('[data-requisition-line]'))
                    .filter((line) => line.querySelector('input[name$="[item_model]"]').value.trim() !== '')
                    .length;
                document.getElementById('requisition-product-count').textContent = `${count} ${count === 1 ? 'product' : 'products'} added`;
                document.getElementById('requisition-lines-empty').classList.toggle('hidden', count > 0);
            };

            document.getElementById('add-requisition-line').addEventListener('click', () => {
                const blankLine = blankLines()[0];
                if (blankLine) {
                    blankLine.querySelector('input[name$="[item_model]"]').focus();
                    return;
                }

                body.appendChild(createLine(nextLineIndex++));
                updateLineState();
            });
            body.addEventListener('input', updateLineState);
            body.addEventListener('click', (event) => {
                if (event.target.matches('[data-remove-line]') && body.querySelectorAll('[data-requisition-line]').length > 1) {
                    event.target.closest('[data-requisition-line]').remove();
                    updateLineState();
                }
            });
            picker.addEventListener('inventory-product-added', (event) => {
                const productId = String(event.detail.product.id);
                const alreadyAdded = Array.from(body.querySelectorAll('[data-inventory-id]'))
                    .some((line) => line.dataset.inventoryId === productId);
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
                    body.appendChild(newLine);
                }
                extraBlankLines.forEach((line) => line.remove());
                updateLineState();
            });
            blankLines().slice(1).forEach((line) => line.remove());
            updateLineState();
        })();
    </script>
@endpush
