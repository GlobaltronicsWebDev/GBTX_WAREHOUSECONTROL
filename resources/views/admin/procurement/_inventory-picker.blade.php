<div id="{{ $pickerId }}" data-inventory-picker data-picker-id="{{ $pickerId }}" class="grid gap-2 border border-[#E5E7EB] bg-[#F8F9FA] p-3 sm:grid-cols-2 lg:grid-cols-12">
    <div class="relative sm:col-span-2 lg:col-span-7">
        <label for="{{ $pickerId }}-search" class="mb-1 block text-[10px] font-medium text-slate-700">Search product</label>
        <input id="{{ $pickerId }}-search" type="search" autocomplete="off" placeholder="Search SKU or product name" class="h-8 w-full rounded-sm border border-[#E5E7EB] bg-white px-2 text-[11px] outline-none focus:border-[#2563EB]">
        <div id="{{ $pickerId }}-results" hidden class="absolute left-0 right-0 top-full z-30 mt-1 max-h-56 overflow-y-auto border border-[#B8C3D1] bg-white shadow-lg"></div>
        <p data-picker-selection aria-live="polite" class="mt-1 text-[10px] text-slate-500"></p>
    </div>
    <div class="lg:col-span-2">
        <label for="{{ $pickerId }}-quantity" class="mb-1 block text-[10px] font-medium text-slate-700">Quantity</label>
        <input id="{{ $pickerId }}-quantity" type="number" min="1" max="4294967295" step="1" value="1" class="h-8 w-full rounded-sm border border-[#E5E7EB] bg-white px-2 text-[11px] outline-none focus:border-[#2563EB]">
    </div>
    <div class="flex items-end sm:col-span-2 lg:col-span-3">
        <button type="button" data-picker-add class="h-8 w-full rounded-sm bg-[#2563EB] px-3 text-[11px] font-medium text-white hover:bg-blue-700">Add Product</button>
    </div>
    <p data-picker-error role="alert" class="hidden text-[10px] font-medium text-rose-600 sm:col-span-2 lg:col-span-12"></p>
</div>
<script type="application/json" id="{{ $pickerId }}-data">@json($pickerProducts)</script>

@pushOnce('scripts')
    <script>
        (() => {
            document.querySelectorAll('[data-inventory-picker]').forEach((picker) => {
                const pickerId = picker.dataset.pickerId;
                const products = JSON.parse(document.getElementById(`${pickerId}-data`).textContent);
                const search = document.getElementById(`${pickerId}-search`);
                const results = document.getElementById(`${pickerId}-results`);
                const quantity = document.getElementById(`${pickerId}-quantity`);
                const selection = picker.querySelector('[data-picker-selection]');
                const error = picker.querySelector('[data-picker-error]');
                let selectedProduct = null;

                const hideResults = () => {
                    results.hidden = true;
                    results.replaceChildren();
                };

                const renderResults = () => {
                    const query = search.value.trim().toLocaleLowerCase();
                    selectedProduct = null;
                    selection.textContent = '';
                    results.replaceChildren();

                    if (!query) {
                        results.hidden = true;
                        return;
                    }

                    const matches = products.filter((product) =>
                        `${product.sku} ${product.name} ${product.model} ${product.manufacturer}`
                            .toLocaleLowerCase()
                            .includes(query)
                    ).slice(0, 20);

                    if (matches.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'px-3 py-3 text-[11px] text-slate-500';
                        empty.textContent = 'No matching products found.';
                        results.appendChild(empty);
                    } else {
                        matches.forEach((product) => {
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'block w-full border-b border-[#E5E7EB] px-3 py-2 text-left last:border-b-0 hover:bg-blue-50';
                            const label = document.createElement('span');
                            label.className = 'block text-[11px] font-medium text-[#2563EB]';
                            label.textContent = `${product.sku} — ${product.name}`;
                            const detail = document.createElement('span');
                            detail.className = 'mt-0.5 block text-[10px] text-slate-500';
                            detail.textContent = [product.manufacturer, product.model].filter(Boolean).join(' · ');
                            button.append(label, detail);
                            button.addEventListener('click', () => {
                                selectedProduct = product;
                                search.value = `${product.sku} — ${product.name}`;
                                selection.textContent = product.unit || 'PCS';
                                error.classList.add('hidden');
                                hideResults();
                            });
                            results.appendChild(button);
                        });
                    }

                    results.hidden = false;
                };

                search.addEventListener('input', renderResults);
                search.addEventListener('focus', () => {
                    if (search.value.trim() && !selectedProduct) {
                        renderResults();
                    }
                });
                search.addEventListener('keydown', (event) => {
                    if (event.key === 'Enter' && !results.hidden) {
                        event.preventDefault();
                        results.querySelector('button')?.click();
                    }
                });
                document.addEventListener('click', (event) => {
                    if (!picker.contains(event.target)) {
                        hideResults();
                    }
                });
                picker.addEventListener('inventory-product-error', (event) => {
                    error.textContent = event.detail;
                    error.classList.remove('hidden');
                });
                picker.querySelector('[data-picker-add]').addEventListener('click', () => {
                    const count = Number(quantity.value);
                    if (!selectedProduct || !Number.isInteger(count) || count < 1) {
                        error.textContent = 'Select a product and enter a valid quantity.';
                        error.classList.remove('hidden');
                        search.focus();
                        return;
                    }

                    error.classList.add('hidden');
                    picker.dispatchEvent(new CustomEvent('inventory-product-added', {
                        bubbles: true,
                        detail: { product: selectedProduct, quantity: count },
                    }));
                    search.value = '';
                    quantity.value = '1';
                    selection.textContent = '';
                    selectedProduct = null;
                    search.focus();
                });

                if (products.length === 0) {
                    search.disabled = true;
                    quantity.disabled = true;
                    picker.querySelector('[data-picker-add]').disabled = true;
                    picker.querySelector('[data-picker-add]').classList.add('cursor-not-allowed', 'opacity-50');
                    selection.textContent = 'No inventory products are available.';
                }
            });
        })();
    </script>
@endPushOnce
