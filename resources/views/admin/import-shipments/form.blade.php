@extends('layouts.operations-dashboard')

@section('title', $shipment->exists ? 'Edit '.$shipment->reference_number : 'New Import Entry')
@section('breadcrumb', 'Importation / '.($shipment->exists ? $shipment->reference_number : 'New'))

@section('content')
    @php
        $formLines = old('lines');
        if ($formLines === null) {
            $formLines = $shipment->exists
                ? $shipment->lines->map(fn ($line) => [
                    'inventory_item_id' => $line->inventory_item_id,
                    'quantity' => $line->quantity,
                    'invoice_unit_cost' => $line->invoice_unit_cost,
                ])->all()
                : [['inventory_item_id' => '', 'quantity' => 1, 'invoice_unit_cost' => '']];
        }
        if (count($formLines) === 0) {
            $formLines = [['inventory_item_id' => '', 'quantity' => 1, 'invoice_unit_cost' => '']];
        }
    @endphp
    <div class="mx-auto max-w-6xl space-y-4 px-3 py-4 sm:px-5">
        <div>
            <h1 class="text-[20px] font-semibold text-slate-900">{{ $shipment->exists ? 'Edit '.$shipment->reference_number : 'Create Import Entry' }}</h1>
            <p class="mt-1 text-[12px] text-slate-500">Create a draft, record the bill of lading and item lines, then track transit, customs costs, and receipt.</p>
        </div>
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="POST" action="{{ $shipment->exists ? route('admin.import-shipments.update', $shipment) : route('admin.import-shipments.store') }}" class="space-y-5 border border-[#E5E7EB] bg-white p-4">
            @csrf
            @if ($shipment->exists) @method('PUT') @endif
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <label class="text-[11px] font-medium text-slate-700">Project
                    <select name="project_id" class="mt-1 w-full rounded-sm border border-[#E5E7EB] bg-white px-3 py-2 text-[12px]">
                        <option value="">No linked project</option>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected((string) old('project_id', $shipment->project_id) === (string) $project->id)>{{ $project->code }} — {{ $project->name }} ({{ str_replace('_', ' ', $project->status) }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-[11px] font-medium text-slate-700">Purchase order
                    <select name="purchase_order_id" class="mt-1 w-full rounded-sm border border-[#E5E7EB] bg-white px-3 py-2 text-[12px]">
                        <option value="">No linked purchase order</option>
                        @foreach ($purchaseOrders as $purchaseOrder)
                            <option value="{{ $purchaseOrder->id }}" @selected((string) old('purchase_order_id', $shipment->purchase_order_id) === (string) $purchaseOrder->id)>{{ $purchaseOrder->number }} — {{ $purchaseOrder->supplier_name }} ({{ str_replace('_', ' ', $purchaseOrder->status) }})</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-[11px] font-medium text-slate-700">Supplier
                    <input name="supplier_name" value="{{ old('supplier_name', $shipment->supplier_name) }}" maxlength="255" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Shipment method
                    <select name="shipment_mode" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] bg-white px-3 py-2 text-[12px]">
                        @foreach (['sea' => 'Sea freight', 'air' => 'Air freight', 'courier' => 'Courier', 'road' => 'Road', 'other' => 'Other'] as $mode => $label)
                            <option value="{{ $mode }}" @selected(old('shipment_mode', $shipment->shipment_mode ?: 'sea') === $mode)>{{ $label }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-[11px] font-medium text-slate-700">Bill of lading / tracking
                    <input name="bill_of_lading" value="{{ old('bill_of_lading', $shipment->bill_of_lading) }}" maxlength="100" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Supplier invoice number
                    <input name="supplier_invoice_number" value="{{ old('supplier_invoice_number', $shipment->supplier_invoice_number) }}" maxlength="100" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Origin
                    <input name="origin" value="{{ old('origin', $shipment->origin) }}" maxlength="255" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Departure date
                    <input type="date" name="departure_date" value="{{ old('departure_date', $shipment->departure_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Estimated arrival
                    <input type="date" name="eta" value="{{ old('eta', $shipment->eta?->format('Y-m-d')) }}" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Invoice currency
                    <input name="currency_code" value="{{ old('currency_code', $shipment->currency_code ?: 'USD') }}" maxlength="3" minlength="3" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">PHP per 1 currency unit
                    <input type="number" name="exchange_rate" value="{{ old('exchange_rate', $shipment->exchange_rate ?: '1.000000') }}" min="0.000001" max="1000000" step="0.000001" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
            </section>

            <section class="space-y-3">
                <div>
                    <h2 class="text-[13px] font-semibold text-slate-900">Shipment items</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Search inventory by description, SKU, model, or tag. Each inventory item can appear once per shipment.</p>
                </div>
                <div id="importItemSearch" data-url="{{ route('admin.import-shipments.inventory-items') }}" class="flex flex-wrap gap-2">
                    <label for="importItemSearchInput" class="sr-only">Search inventory items</label>
                    <input id="importItemSearchInput" type="search" maxlength="100" autocomplete="off" placeholder="Search inventory items" class="min-w-52 flex-1 rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                    <button id="importItemSearchButton" type="button" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] hover:bg-[#F8F9FA]">Search items</button>
                </div>
                <p id="importItemSearchStatus" role="status" class="text-[11px] text-slate-500"></p>
                <div id="importItemSearchResults" class="max-h-56 divide-y divide-[#E5E7EB] overflow-y-auto border border-[#E5E7EB] bg-white" hidden></div>
                <div class="overflow-x-auto border border-[#E5E7EB]">
                    <table class="w-full min-w-160 text-left text-[11px]">
                        <thead class="bg-[#F8F9FA] text-slate-500"><tr><th class="px-3 py-2">Inventory item</th><th class="px-3 py-2">Quantity</th><th class="px-3 py-2">Invoice unit cost ({{ old('currency_code', $shipment->currency_code ?: 'USD') }})</th><th class="px-3 py-2">Action</th></tr></thead>
                        <tbody id="importShipmentLines" class="divide-y divide-[#E5E7EB]">
                            @foreach ($formLines as $index => $line)
                                @php
                                    $inventoryItem = $inventoryItems->get((int) ($line['inventory_item_id'] ?? 0));
                                @endphp
                                <tr data-line-index="{{ $index }}">
                                    <td class="px-3 py-2">
                                        <input type="hidden" name="lines[{{ $index }}][inventory_item_id]" value="{{ $line['inventory_item_id'] ?? '' }}">
                                        @if ($inventoryItem)
                                            <span class="block font-medium text-slate-800">{{ $inventoryItem->po_sku_number ?: 'ID-'.$inventoryItem->id }} — {{ $inventoryItem->item_description }}</span>
                                            <span class="text-[10px] text-slate-500">{{ $inventoryItem->warehouseLocation?->name ?: 'Warehouse' }} · {{ $inventoryItem->unit_of_measurement }}</span>
                                        @else
                                            <span class="text-slate-500">Choose an item using search above</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2"><input type="number" name="lines[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" min="1" max="4294967295" step="1" required class="w-28 rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                    <td class="px-3 py-2"><input type="number" name="lines[{{ $index }}][invoice_unit_cost]" value="{{ $line['invoice_unit_cost'] ?? '' }}" min="0" max="999999999.9999" step="0.0001" class="w-36 rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                    <td class="px-3 py-2"><button type="button" class="remove-import-line text-[11px] font-medium text-rose-600 hover:underline">Remove</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            <label class="block text-[11px] font-medium text-slate-700">Notes
                <textarea name="notes" rows="3" maxlength="5000" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('notes', $shipment->notes) }}</textarea>
            </label>
            <div class="flex justify-end gap-2 border-t border-[#E5E7EB] pt-3">
                <a href="{{ $shipment->exists ? route('admin.import-shipments.show', $shipment) : route('admin.import-shipments.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Cancel</a>
                <button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700">{{ $shipment->exists ? 'Save Draft Changes' : 'Create Draft Shipment' }}</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const searchForm = document.getElementById('importItemSearch');
            const searchInput = document.getElementById('importItemSearchInput');
            const searchButton = document.getElementById('importItemSearchButton');
            const searchStatus = document.getElementById('importItemSearchStatus');
            const searchResults = document.getElementById('importItemSearchResults');
            const lines = document.getElementById('importShipmentLines');
            let nextIndex = Math.max(-1, ...Array.from(lines.querySelectorAll('[data-line-index]'), row => Number(row.dataset.lineIndex))) + 1;

            lines.addEventListener('click', event => {
                if (event.target.closest('.remove-import-line')) {
                    event.target.closest('tr').remove();
                }
            });

            const searchItems = async () => {
                const search = searchInput.value.trim();
                if (!search) {
                    searchStatus.textContent = 'Enter an item, model, SKU, or tag to search.';
                    return;
                }

                searchStatus.textContent = 'Searching inventory…';
                searchResults.replaceChildren();
                searchResults.hidden = false;
                try {
                    const url = new URL(searchForm.dataset.url, window.location.origin);
                    url.searchParams.set('search', search);
                    const response = await fetch(url, { headers: { Accept: 'application/json' } });
                    if (!response.ok) {
                        throw new Error('Inventory search failed.');
                    }
                    const data = await response.json();
                    for (const item of data.items) {
                        const button = document.createElement('button');
                        button.type = 'button';
                        button.className = 'block w-full px-3 py-2 text-left text-[11px] hover:bg-[#F8F9FA]';
                        button.textContent = `${item.sku} — ${item.description} · ${item.location || 'Warehouse'} · ${item.uom || 'No UOM'}`;
                        button.addEventListener('click', () => addLine(item));
                        searchResults.appendChild(button);
                    }
                    searchStatus.textContent = data.items.length
                        ? `${data.items.length} matching item(s)${data.has_more ? '. Refine search for additional results.' : '.'}`
                        : 'No warehouse-assigned items found.';
                } catch (error) {
                    searchStatus.textContent = 'Could not search inventory. Please try again.';
                }
            };
            searchButton.addEventListener('click', searchItems);
            searchInput.addEventListener('keydown', event => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    searchItems();
                }
            });

            function addLine(item) {
                if (Array.from(lines.querySelectorAll('input[name$="[inventory_item_id]"]')).some(input => input.value === String(item.id))) {
                    searchStatus.textContent = 'That item is already on this shipment.';
                    return;
                }
                const row = document.createElement('tr');
                row.dataset.lineIndex = String(nextIndex);
                const itemCell = document.createElement('td');
                itemCell.className = 'px-3 py-2';
                const idInput = document.createElement('input');
                idInput.type = 'hidden';
                idInput.name = `lines[${nextIndex}][inventory_item_id]`;
                idInput.value = item.id;
                itemCell.appendChild(idInput);
                const label = document.createElement('span');
                label.className = 'block font-medium text-slate-800';
                label.textContent = `${item.sku} — ${item.description}`;
                itemCell.appendChild(label);
                const details = document.createElement('span');
                details.className = 'text-[10px] text-slate-500';
                details.textContent = `${item.location || 'Warehouse'} · ${item.uom || 'No UOM'}`;
                itemCell.appendChild(details);

                const quantityCell = document.createElement('td');
                quantityCell.className = 'px-3 py-2';
                quantityCell.appendChild(createInput(`lines[${nextIndex}][quantity]`, '1', '1', '4294967295', '1', true));
                const costCell = document.createElement('td');
                costCell.className = 'px-3 py-2';
                costCell.appendChild(createInput(`lines[${nextIndex}][invoice_unit_cost]`, '', '0', '999999999.9999', '0.0001', false));
                const actionCell = document.createElement('td');
                actionCell.className = 'px-3 py-2';
                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'remove-import-line text-[11px] font-medium text-rose-600 hover:underline';
                removeButton.textContent = 'Remove';
                actionCell.appendChild(removeButton);
                row.append(itemCell, quantityCell, costCell, actionCell);
                lines.appendChild(row);
                nextIndex += 1;
                searchResults.hidden = true;
                searchInput.value = '';
                searchStatus.textContent = 'Item added to the shipment.';
            }

            function createInput(name, value, min, max, step, required) {
                const input = document.createElement('input');
                input.type = 'number';
                input.name = name;
                input.value = value;
                input.min = min;
                input.max = max;
                input.step = step;
                input.required = required;
                input.className = 'w-36 rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]';
                return input;
            }
        })();
    </script>
@endpush
