@extends('layouts.operations-dashboard')

@php
    $transactionLabel = $type === 'in' ? 'Stock In' : 'Stock Out';
    $locationLabel = $type === 'in' ? 'Stock-in destination' : 'Stock-out source';
    $lines = is_array($lines) ? array_values(array_filter($lines, 'is_array')) : [];
    $itemsById = $inventoryItems->keyBy('id');
    $stockProducts = $inventoryItems->map(fn ($item) => [
        'id' => $item->id,
        'sku' => $item->po_sku_number ?: 'ID-'.$item->id,
        'name' => $item->item_description,
        'location' => ($item->warehouseLocation?->name ?: $item->location ?: 'Unassigned').($item->sub_location ? ' / '.$item->sub_location : ''),
        'unit' => $item->unit_of_measurement,
        'available' => min((int) $item->available_qty, (int) $item->on_hand, (int) $item->total_on_hand),
    ]);
@endphp

@section('title', 'New '.$transactionLabel)
@section('breadcrumb', 'Inventory / '.$transactionLabel.' / New')

@section('content')
    <div class="mx-auto max-w-6xl space-y-4 px-3 py-4 sm:px-5">
        <div>
            <h1 class="text-[20px] font-semibold tracking-tight text-slate-900">New {{ $transactionLabel }} Transaction</h1>
            <p class="mt-1 text-[12px] text-slate-500">Reference number is generated automatically after the transaction is saved.</p>
        </div>

        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">
                <p class="font-medium">Please correct the following:</p>
                <ul class="mt-1 list-inside list-disc">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($inventoryItems->isEmpty())
            <div role="status" class="border border-amber-200 bg-amber-50 px-3 py-2 text-[12px] text-amber-800">
                No inventory items are assigned to a warehouse yet.
                <a href="{{ route('admin.inventory.create') }}" class="font-medium underline">Add an inventory item</a> before recording stock movements.
            </div>
        @endif

        <form method="POST" action="{{ route('admin.stock-'.$type.'.store') }}" enctype="multipart/form-data" class="space-y-5 border border-[#E5E7EB] bg-white p-4 sm:p-5">
            @csrf

            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="transaction_date" class="mb-1 block text-[11px] font-medium text-slate-700">Transaction Date <span class="text-red-500">*</span></label>
                    <input id="transaction_date" name="transaction_date" type="date" required value="{{ old('transaction_date', now()->format('Y-m-d')) }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">
                </div>

                @if ($type === 'in')
                    <div>
                        <label for="purchase_order_number" class="mb-1 block text-[11px] font-medium text-slate-700">Purchase Order Number</label>
                        <input id="purchase_order_number" name="purchase_order_number" value="{{ old('purchase_order_number') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">
                    </div>
                    <div>
                        <label for="supplier_name" class="mb-1 block text-[11px] font-medium text-slate-700">Supplier Name <span class="text-red-500">*</span></label>
                        <input id="supplier_name" name="supplier_name" required value="{{ old('supplier_name') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">
                    </div>
                    <div>
                        <label for="received_by" class="mb-1 block text-[11px] font-medium text-slate-700">Received By <span class="text-red-500">*</span></label>
                        <input id="received_by" name="received_by" required value="{{ old('received_by', $authName) }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">
                    </div>
                @else
                    <div>
                        <label for="request_number" class="mb-1 block text-[11px] font-medium text-slate-700">Request Number</label>
                        <input id="request_number" name="request_number" value="{{ old('request_number') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">
                    </div>
                    <div>
                        <label for="department_customer" class="mb-1 block text-[11px] font-medium text-slate-700">Department / Customer <span class="text-red-500">*</span></label>
                        <input id="department_customer" name="department_customer" required value="{{ old('department_customer') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">
                    </div>
                    <div>
                        <label for="released_by" class="mb-1 block text-[11px] font-medium text-slate-700">Released By <span class="text-red-500">*</span></label>
                        <input id="released_by" name="released_by" required value="{{ old('released_by', $authName) }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">
                    </div>
                    <div>
                        <label for="received_by" class="mb-1 block text-[11px] font-medium text-slate-700">Received By <span class="text-red-500">*</span></label>
                        <input id="received_by" name="received_by" required value="{{ old('received_by') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">
                    </div>
                @endif
            </section>

            <section aria-labelledby="stock-lines-heading" class="space-y-3">
                <div class="flex items-center justify-between gap-2 border-b border-[#E5E7EB] pb-2">
                    <div>
                        <h2 id="stock-lines-heading" class="text-[13px] font-semibold text-slate-800">Products</h2>
                        <p class="mt-1 text-[10px] text-slate-500">Stock-out quantities are checked again against the locked inventory balance when saved.</p>
                    </div>
                </div>
                <label for="stock-product-search" class="block text-[10px] font-medium text-slate-700">Search product by SKU or name</label>
                <input id="stock-product-search" type="search" autocomplete="off" placeholder="Search SKU or product name" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-2 text-[11px] outline-none focus:border-[#2563EB]">
                <p id="stock-product-results" role="status" class="text-[10px] text-slate-500"></p>
                <div class="grid gap-3 border border-[#E5E7EB] p-3 sm:grid-cols-[minmax(0,2fr)_120px_140px_auto] sm:items-end">
                    <div>
                        <label for="stock-product" class="mb-1 block text-[10px] font-medium text-slate-700">Product ID / SKU and Product Name</label>
                        <select id="stock-product" class="w-full rounded-sm border border-[#E5E7EB] bg-white px-2 py-2 text-[11px] outline-none focus:border-[#2563EB]">
                            <option value="">Select product</option>
                        </select>
                        <p id="stock-product-available" aria-live="polite" class="mt-1 text-[10px] text-slate-500">Select an item to see its current available quantity.</p>
                        <p id="stock-product-location" data-location-label="{{ $locationLabel }}" aria-live="polite" class="mt-1 text-[10px] text-slate-500">{{ $locationLabel }}: select an item to detect its location.</p>
                    </div>
                    <div>
                        <label for="stock-product-quantity" class="mb-1 block text-[10px] font-medium text-slate-700">Quantity</label>
                        <input id="stock-product-quantity" type="number" min="1" max="4294967295" step="1" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-2 text-[11px] outline-none focus:border-[#2563EB]">
                    </div>
                    <div>
                        <label for="stock-product-unit" class="mb-1 block text-[10px] font-medium text-slate-700">Unit of Measurement</label>
                        <input id="stock-product-unit" readonly class="w-full rounded-sm border border-[#E5E7EB] bg-slate-50 px-2 py-2 text-[11px]">
                    </div>
                    <button id="add-stock-line" type="button" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[11px] font-medium text-[#2563EB] hover:bg-[#F8F9FA]">Add Product</button>
                </div>
                <p id="stock-product-error" role="alert" class="text-[11px] text-red-600"></p>
                <noscript><p class="text-[11px] text-red-600">JavaScript is required to add or remove products.</p></noscript>
                <div class="overflow-x-auto">
                    <table id="stock-lines-table" class="w-full text-left text-[11px]" @if (! count($lines)) hidden @endif>
                        <thead><tr class="border-b border-[#E5E7EB]"><th class="p-2">Product</th><th class="p-2">Warehouse Location</th><th class="p-2">Quantity</th><th class="p-2">Unit</th><th class="p-2"><span class="sr-only">Action</span></th></tr></thead>
                        <tbody id="stock-lines" data-next-index="{{ count($lines) }}">
                            @foreach ($lines as $index => $line)
                                @include('admin.stock-transactions._line', ['index' => $index, 'line' => $line])
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <p id="stock-lines-empty" class="text-[11px] text-slate-500" @if (count($lines)) hidden @endif>No products added yet.</p>
            </section>

            <section class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="remarks" class="mb-1 block text-[11px] font-medium text-slate-700">{{ $type === 'in' ? 'Remarks' : 'Purpose / Remarks' }}</label>
                    <textarea id="remarks" name="remarks" rows="3" maxlength="10000" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] outline-none focus:border-[#2563EB]">{{ old('remarks') }}</textarea>
                </div>
                <div>
                    <label for="attachment" class="mb-1 block text-[11px] font-medium text-slate-700">Attachment</label>
                    <input id="attachment" name="attachment" type="file" accept=".pdf,.jpg,.jpeg,.png,application/pdf,image/jpeg,image/png" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                    <p class="mt-1 text-[10px] text-slate-500">Delivery receipt, invoice, or request form. PDF/JPG/PNG up to 10 MB.</p>
                </div>
            </section>

            <div class="flex justify-end gap-2 border-t border-[#E5E7EB] pt-4">
                <a href="{{ route('admin.stock-'.$type.'.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] text-slate-600 hover:bg-[#F8F9FA]">Cancel</a>
                <button type="submit" @disabled($inventoryItems->isEmpty()) class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:opacity-50">Save {{ $transactionLabel }}</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <template id="stock-products-data">@json($stockProducts)</template>
    <script>
        const stockProducts = JSON.parse(document.getElementById('stock-products-data').content.textContent).map(product => ({
            ...product,
            search: `${product.sku} ${product.name}`.toLocaleLowerCase(),
        }));
        const stockLines = document.getElementById('stock-lines');
        const stockTable = document.getElementById('stock-lines-table');
        const stockEmpty = document.getElementById('stock-lines-empty');
        const productSearch = document.getElementById('stock-product-search');
        const productSelect = document.getElementById('stock-product');
        const productQuantity = document.getElementById('stock-product-quantity');
        const productUnit = document.getElementById('stock-product-unit');
        const productAvailable = document.getElementById('stock-product-available');
        const productLocation = document.getElementById('stock-product-location');
        const productError = document.getElementById('stock-product-error');
        const productResults = document.getElementById('stock-product-results');
        const locationLabel = productLocation.dataset.locationLabel;
        let nextStockLineIndex = Number(stockLines.dataset.nextIndex);

        function updateStockVisibility() {
            const hasLines = stockLines.children.length > 0;
            stockTable.hidden = !hasLines;
            stockEmpty.hidden = hasLines;
        }

        function updateProductDetails() {
            const product = stockProducts.find(item => String(item.id) === productSelect.value);
            productUnit.value = product?.unit || '';
            productAvailable.textContent = product
                ? `Available quantity: ${product.available}`
                : 'Select an item to see its current available quantity.';
            productLocation.textContent = product
                ? `${locationLabel}: ${product.location}`
                : `${locationLabel}: select an item to detect its location.`;
        }

        function renderStockProducts() {
            const term = productSearch.value.trim().toLocaleLowerCase();
            const matches = stockProducts.filter(product => product.search.includes(term));
            productSelect.replaceChildren(new Option('Select product', ''));
            for (const product of matches.slice(0, 50)) {
                productSelect.add(new Option(`${product.sku} — ${product.name} (${product.available} available)`, String(product.id)));
            }
            productResults.textContent = matches.length > 50
                ? `Showing 50 of ${matches.length} products. Type to narrow the results.`
                : `${matches.length} matching ${matches.length === 1 ? 'product' : 'products'}.`;
            updateProductDetails();
        }

        productSearch.addEventListener('input', renderStockProducts);
        productSelect.addEventListener('change', updateProductDetails);
        renderStockProducts();
        document.getElementById('add-stock-line').addEventListener('click', () => {
            productError.textContent = '';
            const product = stockProducts.find(item => String(item.id) === productSelect.value);
            if (!product) {
                productError.textContent = 'Select a product before adding it.';
                productSelect.focus();
                return;
            }
            if (!productQuantity.value || !productQuantity.checkValidity()) {
                productError.textContent = 'Enter a whole quantity between 1 and 4294967295.';
                productQuantity.focus();
                return;
            }
            if (!product.unit) {
                productError.textContent = 'This product has no unit of measurement. Update the inventory item first.';
                return;
            }
            if (Array.from(stockLines.querySelectorAll('[data-line-item]')).some(input => input.value === productSelect.value)) {
                productError.textContent = 'This product has already been added. Remove it first to change its quantity.';
                return;
            }
            const row = document.createElement('tr');
            row.className = 'border-b border-[#E5E7EB]';
            const index = nextStockLineIndex++;
            const label = productSelect.selectedOptions[0].textContent;
            for (const [name, value, text] of [
                ['inventory_item_id', productSelect.value, label],
                ['location', '', product.location],
                ['quantity', productQuantity.value, productQuantity.value],
                ['unit_of_measurement', product.unit, product.unit],
            ]) {
                const cell = document.createElement('td');
                cell.className = 'p-2';
                cell.textContent = text;
                if (name === 'location') {
                    row.appendChild(cell);
                    continue;
                }
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `lines[${index}][${name}]`;
                input.value = value;
                if (name === 'inventory_item_id') {
                    input.dataset.lineItem = '';
                }
                cell.appendChild(input);
                row.appendChild(cell);
            }
            const action = document.createElement('td');
            action.className = 'p-2';
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.dataset.removeStockLine = '';
            remove.className = 'text-red-600 underline';
            remove.textContent = 'Remove';
            remove.setAttribute('aria-label', `Remove ${label}`);
            action.appendChild(remove);
            row.appendChild(action);
            stockLines.appendChild(row);
            productSearch.value = '';
            productQuantity.value = '';
            renderStockProducts();
            updateStockVisibility();
        });
        stockLines.addEventListener('click', (event) => {
            if (event.target.matches('[data-remove-stock-line]')) {
                event.target.closest('tr').remove();
                productError.textContent = '';
                updateStockVisibility();
            }
        });
        stockLines.closest('form').addEventListener('submit', (event) => {
            if (productSelect.value || productQuantity.value) {
                event.preventDefault();
                productError.textContent = 'Add the entered product or clear its fields before saving.';
                return;
            }
            if (!stockLines.children.length) {
                event.preventDefault();
                productError.textContent = 'Add at least one product before saving.';
            }
        });
    </script>
@endpush
