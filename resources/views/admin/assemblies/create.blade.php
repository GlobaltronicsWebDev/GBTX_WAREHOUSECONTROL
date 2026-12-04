@extends('layouts.operations-dashboard')
@section('title', $assembly ? 'Edit Assembly' : 'New Assembly')
@section('breadcrumb', 'Inventory / Assemblies / '.($assembly ? 'Edit' : 'New'))
@section('content')
    @php
        $defaultParts = $assembly ? $assembly->parts->map(fn ($part) => [
            'inventory_item_id' => $part->inventory_item_id,
            'quantity' => $part->quantity,
            'source_stock_transaction_line_id' => $part->source_stock_transaction_line_id,
        ])->all() : [];
        $parts = old('parts', $defaultParts);
        $parts = is_array($parts) ? array_values(array_filter($parts, 'is_array')) : [];
        $itemsById = $items->keyBy('id');
        $sourcesById = $sources->keyBy('id');
        $oldFinishedId = old('finished_inventory_item_id', $assembly?->finished_inventory_item_id);
        $finishedId = is_scalar($oldFinishedId) ? (string) $oldFinishedId : '';
        $finishedItem = $itemsById->get($finishedId);
        $itemOptions = $items->map(fn ($item) => [
            'id' => $item->id,
            'label' => $item->item_description.' ('.$item->unit_of_measurement.')',
            'sku' => $item->po_sku_number,
            'tag' => $item->tag_number,
        ]);
        $sourceOptions = $sources->map(fn ($source) => [
            'id' => $source->id,
            'itemId' => $source->inventory_item_id,
            'label' => $source->transaction->reference_number.' · '.$source->product_name.' · '.$source->warehouse_location_name,
        ]);
    @endphp
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold">{{ $assembly ? 'Edit Assembly #'.$assembly->id : 'New Assembly' }}</h1>
        <p class="text-[12px] text-slate-500">Saving a draft does not move stock. Declared sources are not validated batch allocations.</p>
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 p-3 text-[12px] text-red-700">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ $assembly ? route('admin.assemblies.update', $assembly) : route('admin.assemblies.store') }}" class="space-y-4 border border-[#E5E7EB] bg-white p-4">
            @csrf
            @if ($assembly) @method('PUT') @endif
            <label class="block text-[11px]">Assembly name (optional)
                <input type="text" name="name" maxlength="255" value="{{ old('name', $assembly?->name) }}" class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
            </label>
            <label class="block text-[11px]">Search finished inventory item
                <input id="assembly-finished-search" type="search" autocomplete="off" placeholder="Search item, SKU or tag" class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
            </label>
            <label class="block text-[11px]">Finished inventory item
                <select name="finished_inventory_item_id" required class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
                    <option value="">Select finished item</option>
                    @if ($finishedItem)
                        <option value="{{ $finishedItem->id }}" selected>{{ $finishedItem->item_description }} ({{ $finishedItem->unit_of_measurement }})</option>
                    @endif
                </select>
            </label>
            <p id="assembly-finished-results" role="status" class="text-[11px] text-slate-500"></p>
            <label class="block text-[11px]">Finished quantity
                <input type="number" min="1" max="4294967295" name="quantity" value="{{ old('quantity', $assembly?->quantity ?? 1) }}" required class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
            </label>
            <h2 class="text-[12px] font-semibold">Parts</h2>
            <label class="block text-[11px]">Search part
                <input id="assembly-part-search" type="search" autocomplete="off" placeholder="Search item, SKU or tag" class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
            </label>
            <p id="assembly-part-results" role="status" class="text-[11px] text-slate-500"></p>
            <div class="grid gap-2 sm:grid-cols-3">
                <label class="text-[11px]">Part
                    <select id="assembly-part-item" class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
                        <option value="">Select a part</option>
                    </select>
                </label>
                <label class="text-[11px]">Quantity
                    <input id="assembly-part-quantity" type="number" min="1" max="4294967295" step="1" class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
                </label>
                <label class="text-[11px]">Declared Stock In source
                    <select id="assembly-part-source" class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
                        <option value="">Unknown</option>
                    </select>
                </label>
            </div>
            <button type="button" id="add-assembly-part" class="block text-[12px] text-[#2563EB] underline">Add part</button>
            <p id="assembly-part-message" role="alert" class="text-[12px] text-red-700"></p>
            <noscript><p class="text-[12px] text-red-700">JavaScript is required to search for items and add or remove parts.</p></noscript>
            <div class="overflow-x-auto">
                <table id="assembly-parts-table" class="w-full text-left text-[12px]" @if (! count($parts)) hidden @endif>
                    <thead><tr class="border-b border-[#E5E7EB]"><th class="p-2">Part</th><th class="p-2">Quantity</th><th class="p-2">Declared source</th><th class="p-2"><span class="sr-only">Action</span></th></tr></thead>
                    <tbody id="assembly-parts" data-next-index="{{ count($parts) }}">
                        @foreach ($parts as $index => $part)
                            @include('admin.assemblies._part', ['index' => $index, 'part' => $part])
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p id="assembly-parts-empty" class="text-[12px] text-slate-500" @if (count($parts)) hidden @endif>No parts added yet.</p>
            <button type="submit" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] text-white">Save Draft</button>
        </form>
    </div>
@endsection
@push('scripts')
    <template id="assembly-items-data">@json($itemOptions)</template>
    <template id="assembly-sources-data">@json($sourceOptions)</template>
    <script>
        const assemblyItems = JSON.parse(document.getElementById('assembly-items-data').content.textContent).map(item => ({
            ...item,
            search: `${item.label} ${item.sku || ''} ${item.tag || ''}`.toLocaleLowerCase(),
        }));
        const assemblySources = JSON.parse(document.getElementById('assembly-sources-data').content.textContent);
        const assemblyParts = document.getElementById('assembly-parts');
        const partsTable = document.getElementById('assembly-parts-table');
        const emptyParts = document.getElementById('assembly-parts-empty');
        const partItem = document.getElementById('assembly-part-item');
        const partQuantity = document.getElementById('assembly-part-quantity');
        const partSource = document.getElementById('assembly-part-source');
        const partMessage = document.getElementById('assembly-part-message');
        const finishedItem = document.querySelector('[name="finished_inventory_item_id"]');
        const finishedSearch = document.getElementById('assembly-finished-search');
        const partSearch = document.getElementById('assembly-part-search');
        const finishedResults = document.getElementById('assembly-finished-results');
        const partResults = document.getElementById('assembly-part-results');
        let nextAssemblyPart = Number(assemblyParts.dataset.nextIndex);

        function renderItemOptions(select, search, results, preserveSelection = false) {
            const selected = preserveSelection ? select.value : '';
            const term = search.value.trim().toLocaleLowerCase();
            const matches = assemblyItems.filter(item => item.search.includes(term));
            const visible = matches.slice(0, 50);
            const selectedItem = selected && assemblyItems.find(item => String(item.id) === selected);
            if (selectedItem && !visible.some(item => String(item.id) === selected)) {
                visible.unshift(selectedItem);
            }
            select.replaceChildren(new Option(select === finishedItem ? 'Select finished item' : 'Select a part', ''));
            for (const item of visible) {
                select.add(new Option(item.label, String(item.id)));
            }
            select.value = selected;
            results.textContent = matches.length > 50
                ? `Showing 50 of ${matches.length} items. Type to narrow the results.`
                : `${matches.length} matching ${matches.length === 1 ? 'item' : 'items'}.`;
        }

        function updatePartsVisibility() {
            const hasParts = assemblyParts.children.length > 0;
            partsTable.hidden = !hasParts;
            emptyParts.hidden = hasParts;
        }

        function updateSources() {
            partSource.replaceChildren(new Option('Unknown', ''));
            if (partItem.value) {
                for (const source of assemblySources) {
                    if (String(source.itemId) === partItem.value) {
                        partSource.add(new Option(source.label, String(source.id)));
                    }
                }
            }
        }

        finishedSearch.addEventListener('input', () => renderItemOptions(finishedItem, finishedSearch, finishedResults));
        partSearch.addEventListener('input', () => {
            renderItemOptions(partItem, partSearch, partResults);
            updateSources();
        });
        renderItemOptions(finishedItem, finishedSearch, finishedResults, true);
        renderItemOptions(partItem, partSearch, partResults);
        partItem.addEventListener('change', updateSources);
        updateSources();
        document.getElementById('add-assembly-part').addEventListener('click', () => {
            partMessage.textContent = '';
            if (!partItem.value) {
                partMessage.textContent = 'Select a part before adding it.';
                partItem.focus();
                return;
            }
            if (!partQuantity.value || !partQuantity.checkValidity()) {
                partMessage.textContent = 'Enter a whole quantity between 1 and 4294967295.';
                partQuantity.focus();
                return;
            }
            if (partItem.value === finishedItem.value) {
                partMessage.textContent = 'The finished item cannot also be a part.';
                return;
            }
            if (Array.from(assemblyParts.querySelectorAll('[data-part-item]')).some(input => input.value === partItem.value)) {
                partMessage.textContent = 'This part has already been added. Remove it first to change its quantity.';
                return;
            }
            if (assemblyParts.children.length >= 100) {
                partMessage.textContent = 'An assembly can have at most 100 parts.';
                return;
            }

            const row = document.createElement('tr');
            row.className = 'border-b border-[#E5E7EB]';
            const index = nextAssemblyPart++;
            const values = [
                ['inventory_item_id', partItem.value, partItem.selectedOptions[0].textContent],
                ['quantity', partQuantity.value, partQuantity.value],
                ['source_stock_transaction_line_id', partSource.value, partSource.selectedOptions[0].textContent],
            ];
            for (const [name, value, label] of values) {
                const cell = document.createElement('td');
                cell.className = 'p-2';
                cell.textContent = label;
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = `parts[${index}][${name}]`;
                input.value = value;
                if (name === 'inventory_item_id') input.dataset.partItem = '';
                cell.appendChild(input);
                row.appendChild(cell);
            }
            const action = document.createElement('td');
            action.className = 'p-2';
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'remove-part text-red-600 underline';
            remove.textContent = 'Remove';
            remove.setAttribute('aria-label', `Remove ${partItem.selectedOptions[0].textContent}`);
            action.appendChild(remove);
            row.appendChild(action);
            assemblyParts.appendChild(row);
            partSearch.value = '';
            renderItemOptions(partItem, partSearch, partResults);
            partQuantity.value = '';
            updateSources();
            updatePartsVisibility();
        });
        assemblyParts.addEventListener('click', (event) => {
            if (event.target.classList.contains('remove-part')) {
                event.target.closest('tr').remove();
                partMessage.textContent = '';
                updatePartsVisibility();
            }
        });
        assemblyParts.closest('form').addEventListener('submit', (event) => {
            if (partItem.value || partQuantity.value || partSource.value) {
                event.preventDefault();
                partMessage.textContent = 'Add the entered part or clear its fields before saving.';
                return;
            }
            if (!assemblyParts.children.length) {
                event.preventDefault();
                partMessage.textContent = 'Add at least one part before saving.';
            }
        });
    </script>
@endpush
