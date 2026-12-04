@extends('layouts.operations-dashboard')

@section('title', $receipt->exists ? 'Edit Delivery Receipt' : 'New Delivery Receipt')
@section('breadcrumb', 'Logistics / Delivery Receipts / Draft')

@section('content')
    <div class="mx-auto max-w-6xl space-y-4 px-3 py-4 sm:px-5">
        <div>
            <h1 class="text-[20px] font-semibold text-slate-900">{{ $receipt->exists ? 'Edit '.$receipt->number : 'New Delivery Receipt' }}</h1>
            <p class="mt-1 text-[12px] text-slate-500">Saving a draft does not change inventory. Releasing it deducts stock and creates a Stock Out; do not record a separate Stock Out for the same delivery.</p>
        </div>
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">
                <p class="font-medium">Please correct the following:</p>
                <ul class="mt-1 list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        @if ($inventoryItems->isEmpty())
            <p role="status" class="border border-amber-200 bg-amber-50 px-3 py-2 text-[12px] text-amber-800">No inventory items are assigned to a warehouse. <a class="underline" href="{{ route('admin.inventory.create') }}">Add an inventory item</a> first.</p>
        @endif
        <form method="POST" action="{{ $receipt->exists ? route('admin.delivery-receipts.update', $receipt) : route('admin.delivery-receipts.store') }}" class="space-y-5 border border-[#E5E7EB] bg-white p-4 sm:p-5">
            @csrf
            @if ($receipt->exists) @method('PUT') @endif
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="type" class="mb-1 block text-[11px] font-medium text-slate-700">Receipt Type <span class="text-red-500">*</span></label>
                    @if ($receipt->exists)
                        <input type="hidden" name="type" value="{{ $receipt->type }}">
                        <p class="py-2 text-[12px]">{{ ucfirst($receipt->type) }} (cannot be changed)</p>
                    @else
                        <select id="type" name="type" required class="w-full rounded-sm border border-[#E5E7EB] bg-white px-3 py-2 text-[12px]">
                            <option value="client" @selected(old('type') === 'client')>DR to Client</option>
                            <option value="internal" @selected(old('type') === 'internal')>DR Internal</option>
                        </select>
                    @endif
                </div>
                <div>
                    <label for="receipt_date" class="mb-1 block text-[11px] font-medium text-slate-700">Date <span class="text-red-500">*</span></label>
                    <input id="receipt_date" name="receipt_date" type="date" required value="{{ old('receipt_date', $receipt->receipt_date?->format('Y-m-d') ?? now()->format('Y-m-d')) }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="recipient" class="mb-1 block text-[11px] font-medium text-slate-700">Client / Site <span class="text-red-500">*</span></label>
                    <input id="recipient" name="recipient" required maxlength="255" value="{{ old('recipient', $receipt->recipient) }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                @foreach (['address' => 'Address', 'tin' => 'Client TIN', 'contact_person' => 'Contact Person', 'terms' => 'Terms', 'purchase_order_number' => 'PO No.', 'sales_order_number' => 'SO No.', 'request_number' => 'SR / SRF No.'] as $name => $label)
                    <div>
                        <label for="{{ $name }}" class="mb-1 block text-[11px] font-medium text-slate-700">{{ $label }}</label>
                        <input id="{{ $name }}" name="{{ $name }}" maxlength="255" value="{{ old($name, $receipt->{$name}) }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                    </div>
                @endforeach
            </section>
            <section aria-labelledby="receipt-lines-heading" class="space-y-3">
                <div class="flex items-center justify-between gap-2 border-b border-[#E5E7EB] pb-2">
                    <div>
                        <h2 id="receipt-lines-heading" class="text-[13px] font-semibold">Requested products</h2>
                        <p class="mt-1 text-[10px] text-slate-500">Availability is checked again when the receipt is released.</p>
                    </div>
                    <span id="receipt-product-count" class="text-[10px] text-slate-500">{{ count($lines) }} {{ count($lines) === 1 ? 'product' : 'products' }} added</span>
                </div>

                <div class="grid gap-2 border border-[#E5E7EB] bg-[#F8F9FA] p-3 sm:grid-cols-2 lg:grid-cols-12">
                    <div class="relative sm:col-span-2 lg:col-span-6">
                        <label for="receipt-product-search" class="mb-1 block text-[10px] font-medium text-slate-700">Search product</label>
                        <input id="receipt-product-search" type="search" autocomplete="off" placeholder="Search SKU or product name" class="h-8 w-full rounded-sm border border-[#E5E7EB] bg-white px-2 text-[11px] outline-none focus:border-[#2563EB]">
                        <div id="receipt-product-results" hidden class="absolute left-0 right-0 top-full z-30 mt-1 max-h-56 overflow-y-auto border border-[#B8C3D1] bg-white shadow-lg"></div>
                        <input id="receipt-selected-product" type="hidden">
                        <p id="receipt-product-availability" aria-live="polite" class="mt-1 text-[10px] text-slate-500"></p>
                    </div>
                    <div class="lg:col-span-2">
                        <label for="receipt-product-quantity" class="mb-1 block text-[10px] font-medium text-slate-700">Quantity</label>
                        <input id="receipt-product-quantity" type="number" min="1" max="4294967295" step="1" value="1" class="h-8 w-full rounded-sm border border-[#E5E7EB] bg-white px-2 text-[11px] outline-none focus:border-[#2563EB]">
                    </div>
                    <div class="lg:col-span-2">
                        <label for="receipt-product-serial" class="mb-1 block text-[10px] font-medium text-slate-700">Model / Serial</label>
                        <input id="receipt-product-serial" maxlength="255" class="h-8 w-full rounded-sm border border-[#E5E7EB] bg-white px-2 text-[11px] outline-none focus:border-[#2563EB]">
                    </div>
                    <div class="flex items-end sm:col-span-2 lg:col-span-2">
                        <button type="button" id="add-receipt-line" class="h-8 w-full rounded-sm bg-[#2563EB] px-3 text-[11px] font-medium text-white hover:bg-blue-700">Add Product</button>
                    </div>
                </div>
                <p id="receipt-product-error" role="alert" class="hidden text-[10px] font-medium text-rose-600"></p>

                <div class="overflow-x-auto border border-[#E5E7EB]">
                    <table class="w-full min-w-175 border-collapse text-left text-[11px]">
                        <thead class="h-8 bg-[#F8F9FA] text-[10px] font-medium text-slate-500">
                            <tr>
                                <th class="px-3">Product</th>
                                <th class="px-3 text-right">Quantity</th>
                                <th class="px-3">Model / Serial</th>
                                <th class="w-16 px-3 text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody id="receipt-lines" class="divide-y divide-[#E5E7EB]">
                            @foreach ($lines as $index => $line)
                                @include('admin.delivery-receipts._line', ['index' => $index, 'line' => is_array($line) ? $line : []])
                            @endforeach
                        </tbody>
                    </table>
                    <div id="receipt-lines-empty" class="{{ $lines ? 'hidden ' : '' }}border-t border-[#E5E7EB] px-3 py-6 text-center text-[11px] text-slate-400">
                        No products added yet. Search for a product and select “Add Product”.
                    </div>
                </div>
            </section>
            <div>
                <label for="remarks" class="mb-1 block text-[11px] font-medium text-slate-700">Special Instructions / Remarks</label>
                <textarea id="remarks" name="remarks" rows="3" maxlength="10000" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('remarks', $receipt->remarks) }}</textarea>
            </div>
            <div class="flex justify-end gap-2 border-t border-[#E5E7EB] pt-4">
                <a href="{{ $receipt->exists ? route('admin.delivery-receipts.show', $receipt) : route('admin.delivery-receipts.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] text-slate-600">Cancel</a>
                <button type="submit" @disabled($inventoryItems->isEmpty()) class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white disabled:cursor-not-allowed disabled:opacity-50">Save Draft</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    @php
        $receiptProducts = $inventoryItems->map(fn ($item) => [
            'id' => $item->id,
            'sku' => $item->po_sku_number ?: 'ID-'.$item->id,
            'name' => $item->item_description,
            'location' => $item->warehouseLocation?->name.($item->sub_location ? ' / '.$item->sub_location : ''),
            'unit' => $item->unit_of_measurement,
            'available' => min((int) $item->available_qty, (int) $item->on_hand, (int) $item->total_on_hand),
        ]);
    @endphp
    <script>
        const receiptProducts = {{ Illuminate\Support\Js::from($receiptProducts) }};
        const receiptLines = document.getElementById('receipt-lines');
        const receiptSearch = document.getElementById('receipt-product-search');
        const receiptResults = document.getElementById('receipt-product-results');
        const receiptSelectedProduct = document.getElementById('receipt-selected-product');
        const receiptQuantity = document.getElementById('receipt-product-quantity');
        const receiptSerial = document.getElementById('receipt-product-serial');
        const receiptAvailability = document.getElementById('receipt-product-availability');
        const receiptError = document.getElementById('receipt-product-error');
        let nextReceiptIndex = Array.from(receiptLines.querySelectorAll('[data-receipt-line]'))
            .reduce((maximum, line) => Math.max(maximum, Number(line.dataset.lineIndex) || 0), -1) + 1;

        const updateReceiptLineState = () => {
            const count = receiptLines.querySelectorAll('[data-receipt-line]').length;
            document.getElementById('receipt-product-count').textContent = `${count} ${count === 1 ? 'product' : 'products'} added`;
            document.getElementById('receipt-lines-empty').classList.toggle('hidden', count > 0);
        };

        const hideReceiptResults = () => {
            receiptResults.hidden = true;
            receiptResults.replaceChildren();
        };

        const selectReceiptProduct = (product) => {
            receiptSelectedProduct.value = String(product.id);
            receiptSearch.value = `${product.sku} — ${product.name}`;
            receiptAvailability.textContent = `Available quantity: ${product.available} ${product.unit}`;
            receiptError.classList.add('hidden');
            hideReceiptResults();
        };

        const renderReceiptResults = () => {
            const query = receiptSearch.value.trim().toLocaleLowerCase();
            receiptResults.replaceChildren();
            receiptSelectedProduct.value = '';
            receiptAvailability.textContent = '';

            if (!query) {
                receiptResults.hidden = true;
                return;
            }

            const matches = receiptProducts.filter((product) =>
                `${product.sku} ${product.name}`.toLocaleLowerCase().includes(query)
            ).slice(0, 20);

            if (matches.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'px-3 py-3 text-[11px] text-slate-500';
                empty.textContent = 'No matching products found.';
                receiptResults.appendChild(empty);
            } else {
                matches.forEach((product) => {
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.className = 'block w-full border-b border-[#E5E7EB] px-3 py-2 text-left last:border-b-0 hover:bg-blue-50';
                    const label = document.createElement('span');
                    label.className = 'block text-[11px] font-medium text-[#2563EB]';
                    label.textContent = `${product.sku} — ${product.name}`;
                    const location = document.createElement('span');
                    location.className = 'mt-0.5 block text-[10px] text-slate-500';
                    location.textContent = product.location || 'Warehouse not specified';
                    button.append(label, location);
                    button.addEventListener('click', () => selectReceiptProduct(product));
                    receiptResults.appendChild(button);
                });
            }

            receiptResults.hidden = false;
        };

        receiptSearch.addEventListener('input', renderReceiptResults);
        receiptSearch.addEventListener('focus', () => {
            if (receiptSearch.value.trim() && !receiptSelectedProduct.value) {
                renderReceiptResults();
            }
        });
        document.addEventListener('click', (event) => {
            if (!event.target.closest('#receipt-product-search') && !event.target.closest('#receipt-product-results')) {
                hideReceiptResults();
            }
        });

        document.getElementById('add-receipt-line').addEventListener('click', () => {
            const product = receiptProducts.find((item) => String(item.id) === receiptSelectedProduct.value);
            const quantity = Number(receiptQuantity.value);
            const existing = receiptLines.querySelector(`input[name$="[inventory_item_id]"][value="${product?.id}"]`);

            if (!product || !Number.isInteger(quantity) || quantity < 1) {
                receiptError.textContent = 'Select a product and enter a valid quantity.';
                receiptError.classList.remove('hidden');
                receiptSearch.focus();
                return;
            }
            if (existing) {
                receiptError.textContent = 'This product is already in the requested list.';
                receiptError.classList.remove('hidden');
                return;
            }

            const index = nextReceiptIndex++;
            const row = document.createElement('tr');
            row.dataset.receiptLine = '';
            row.dataset.lineIndex = index;
            row.className = 'align-top';
            row.innerHTML = `
                <td class="px-3 py-2.5">
                    <span class="block font-medium text-slate-800"></span>
                    <span class="mt-0.5 block font-mono text-[10px] text-slate-500"></span>
                </td>
                <td class="px-3 py-2.5 text-right font-mono tabular-nums"></td>
                <td class="px-3 py-2.5 text-slate-600"></td>
                <td class="px-3 py-2.5 text-right">
                    <button type="button" data-remove-receipt-line class="text-[10px] font-medium text-rose-600 hover:underline">Remove</button>
                    <input type="hidden" name="lines[${index}][inventory_item_id]" value="${product.id}">
                    <input type="hidden" name="lines[${index}][quantity]" value="${quantity}">
                    <input type="hidden" name="lines[${index}][model_serial]">
                </td>`;
            row.cells[0].children[0].textContent = product.name;
            row.cells[0].children[1].textContent = product.sku;
            row.cells[1].textContent = `${quantity} ${product.unit}`;
            row.cells[2].textContent = receiptSerial.value.trim() || '—';
            row.cells[3].querySelector('input[name$="[model_serial]"]').value = receiptSerial.value.trim();
            receiptLines.appendChild(row);

            receiptSearch.value = '';
            receiptSelectedProduct.value = '';
            receiptQuantity.value = '1';
            receiptSerial.value = '';
            receiptAvailability.textContent = '';
            receiptError.classList.add('hidden');
            updateReceiptLineState();
            receiptSearch.focus();
        });

        receiptLines.addEventListener('click', (event) => {
            if (event.target.matches('[data-remove-receipt-line]')) {
                event.target.closest('[data-receipt-line]').remove();
                updateReceiptLineState();
            }
        });
        updateReceiptLineState();
    </script>
@endpush
