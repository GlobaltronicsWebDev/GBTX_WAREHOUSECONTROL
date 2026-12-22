<div
    id="inventoryDetailBackdrop"
    class="fixed inset-0 z-40 hidden bg-slate-950/30 transition-opacity"
    style="display: none;"
    aria-hidden="true"
></div>

<aside
    id="inventoryDetailDrawer"
    class="fixed inset-y-0 right-0 z-50 flex w-full max-w-md translate-x-full flex-col border-l border-[#E5E7EB] bg-white shadow-2xl transition-transform duration-200"
    style="transform: translateX(100%);"
    data-drawer-open="false"
    role="dialog"
    aria-modal="true"
    aria-labelledby="inventoryDrawerTitle"
    aria-hidden="true"
>
    <header class="flex items-start justify-between gap-3 border-b border-[#E5E7EB] bg-[#F8F9FA] px-5 py-4">
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-2">
                <span id="inventoryDrawerTag" class="rounded-sm border border-[#E5E7EB] bg-white px-2 py-0.5 font-mono text-[10px] font-medium text-slate-700">—</span>
                <span id="inventoryDrawerStatusBadge" class="rounded-full px-2 py-0.5 text-[10px] font-medium">In Stock</span>
            </div>
            <h2 id="inventoryDrawerTitle" class="mt-2 break-words text-[15px] font-semibold leading-snug text-slate-900">Item Details</h2>
            <p id="inventoryDrawerSubtitle" class="mt-0.5 text-[11px] text-slate-500">—</p>
        </div>
        <button
            type="button"
            id="inventoryDrawerClose"
            aria-label="Close item details"
            class="flex h-8 w-8 shrink-0 items-center justify-center rounded-sm border border-[#E5E7EB] bg-white text-lg leading-none text-slate-500 hover:bg-slate-100 hover:text-slate-900"
        >×</button>
    </header>

    <div class="min-h-0 flex-1 space-y-4 overflow-y-auto px-5 py-4 text-[12px]">
        <section class="rounded-sm border border-[#E5E7EB] bg-[#F8F9FA] p-3.5" aria-labelledby="drawerBriefHeading">
            <h3 id="drawerBriefHeading" class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Brief Description</h3>
            <p id="inventoryDrawerDescription" class="mt-1.5 whitespace-pre-line break-words text-[12px] leading-relaxed text-slate-800">—</p>
            <dl class="mt-3 grid grid-cols-2 gap-x-4 gap-y-2 border-t border-[#E5E7EB] pt-3 text-[11px]">
                <div>
                    <dt class="text-[10px] uppercase tracking-wide text-slate-400">Location</dt>
                    <dd id="inventoryDrawerLocation" class="mt-0.5 font-medium text-slate-800">—</dd>
                </div>
                <div>
                    <dt class="text-[10px] uppercase tracking-wide text-slate-400">Sub-location</dt>
                    <dd id="inventoryDrawerSubLocation" class="mt-0.5 font-medium text-slate-800">—</dd>
                </div>
                <div>
                    <dt class="text-[10px] uppercase tracking-wide text-slate-400">PO / SKU No.</dt>
                    <dd id="inventoryDrawerPoSku" class="mt-0.5 font-mono text-slate-700">—</dd>
                </div>
                <div>
                    <dt class="text-[10px] uppercase tracking-wide text-slate-400">Date Received</dt>
                    <dd id="inventoryDrawerDateReceived" class="mt-0.5 font-mono text-slate-700">—</dd>
                </div>
            </dl>
        </section>

        <section aria-labelledby="drawerQuantitiesHeading">
            <h3 id="drawerQuantitiesHeading" class="mb-2 text-[10px] font-semibold uppercase tracking-wide text-slate-500">Stock Summary</h3>
            <div class="grid grid-cols-2 gap-2.5">
                <div class="rounded-sm border border-[#E5E7EB] bg-white px-3 py-2.5">
                    <p class="text-[10px] uppercase tracking-wide text-slate-400">Available Qty</p>
                    <p id="inventoryDrawerAvailable" class="mt-1 font-mono text-[16px] font-semibold tabular-nums text-emerald-700">0</p>
                </div>
                <div class="rounded-sm border border-[#E5E7EB] bg-white px-3 py-2.5">
                    <p class="text-[10px] uppercase tracking-wide text-slate-400">Total On-Hand</p>
                    <p id="inventoryDrawerOnHand" class="mt-1 font-mono text-[16px] font-semibold tabular-nums text-slate-900">0</p>
                </div>
                <div class="rounded-sm border border-[#E5E7EB] bg-white px-3 py-2.5">
                    <p class="text-[10px] uppercase tracking-wide text-slate-400">Reserved</p>
                    <p id="inventoryDrawerReserved" class="mt-1 font-mono text-[15px] font-semibold tabular-nums text-amber-700">0</p>
                </div>
                <div class="rounded-sm border border-[#E5E7EB] bg-white px-3 py-2.5">
                    <p class="text-[10px] uppercase tracking-wide text-slate-400">Original Qty</p>
                    <p id="inventoryDrawerOriginal" class="mt-1 font-mono text-[15px] font-semibold tabular-nums text-slate-700">0</p>
                </div>
            </div>
            <div id="inventoryDrawerSqmRow" class="mt-2.5 hidden grid-cols-3 gap-2 rounded-sm border border-[#E5E7EB] bg-[#F8F9FA] px-3 py-2 text-[11px]">
                <div>
                    <span class="block text-[9px] uppercase tracking-wide text-slate-400">Per Panel SQM</span>
                    <span id="inventoryDrawerPerPanelSqm" class="font-mono font-medium tabular-nums text-slate-800">0.00</span>
                </div>
                <div>
                    <span class="block text-[9px] uppercase tracking-wide text-slate-400">Total SQM</span>
                    <span id="inventoryDrawerTotalSqm" class="font-mono font-medium tabular-nums text-slate-800">0.00</span>
                </div>
                <div>
                    <span class="block text-[9px] uppercase tracking-wide text-slate-400">Available SQM</span>
                    <span id="inventoryDrawerAvailableSqm" class="font-mono font-medium tabular-nums text-slate-800">0.00</span>
                </div>
            </div>
        </section>

        <section class="space-y-3 rounded-sm border border-[#E5E7EB] bg-white p-3.5" aria-labelledby="drawerNotesHeading">
            <h3 id="drawerNotesHeading" class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Reservation, Status &amp; Remarks</h3>
            <div>
                <p class="text-[10px] uppercase tracking-wide text-slate-400">Reservation Project Details</p>
                <p id="inventoryDrawerReservationDetails" class="mt-0.5 whitespace-pre-line break-words text-[11px] text-slate-700">—</p>
            </div>
            <div class="grid grid-cols-2 gap-3 border-t border-[#E5E7EB] pt-2.5">
                <div>
                    <p class="text-[10px] uppercase tracking-wide text-slate-400">Status Qty</p>
                    <p id="inventoryDrawerStatusQty" class="mt-0.5 font-mono text-[11px] tabular-nums text-slate-700">0</p>
                </div>
                <div>
                    <p class="text-[10px] uppercase tracking-wide text-slate-400">Status Particular</p>
                    <p id="inventoryDrawerStatusParticular" class="mt-0.5 break-words text-[11px] text-slate-700">—</p>
                </div>
            </div>
            <div class="border-t border-[#E5E7EB] pt-2.5">
                <p class="text-[10px] uppercase tracking-wide text-slate-400">Remarks</p>
                <p id="inventoryDrawerRemarks" class="mt-0.5 whitespace-pre-line break-words text-[11px] text-slate-700">—</p>
            </div>
        </section>

        <section class="rounded-sm border border-[#E5E7EB] bg-white p-3.5" aria-labelledby="drawerHistoryHeading">
            <h3 id="drawerHistoryHeading" class="text-[10px] font-semibold uppercase tracking-wide text-slate-500">Project History</h3>
            <div id="inventoryDrawerHistories" class="mt-2 space-y-2 text-[11px] text-slate-700"></div>
        </section>
    </div>

    <footer class="flex items-center justify-between gap-2 border-t border-[#E5E7EB] bg-[#F8F9FA] px-5 py-3">
        <div class="flex items-center gap-2">
            <a id="inventoryDrawerMovementsLink" href="#" class="inline-flex h-8 items-center rounded-sm border border-[#E5E7EB] bg-white px-3 text-[11px] font-medium text-slate-700 hover:bg-slate-100">Movements</a>
            <a id="inventoryDrawerEditLink" href="#" data-rbac-module="inventory_list" data-rbac-action="edit" class="inline-flex h-8 items-center rounded-sm bg-[#2563EB] px-3 text-[11px] font-medium text-white hover:bg-blue-700">Edit Item</a>
        </div>
        <button type="button" id="inventoryDrawerDismiss" class="inline-flex h-8 items-center rounded-sm border border-[#E5E7EB] bg-white px-3 text-[11px] text-slate-600 hover:bg-slate-100">Close</button>
    </footer>
</aside>

@push('scripts')
    <script>
        (() => {
            const drawer = document.getElementById('inventoryDetailDrawer');
            const backdrop = document.getElementById('inventoryDetailBackdrop');
            const closeBtn = document.getElementById('inventoryDrawerClose');
            const dismissBtn = document.getElementById('inventoryDrawerDismiss');

            if (!drawer || !backdrop) {
                return;
            }

            let lastFocusedElement = null;

            const setText = (id, value) => {
                const el = document.getElementById(id);
                if (el) {
                    el.textContent = value ?? '—';
                }
            };

            const resolveStatusMeta = (availableQty) => {
                if (availableQty >= 6) {
                    return { label: 'In Stock', classes: 'bg-emerald-100 text-emerald-700' };
                }
                if (availableQty >= 2) {
                    return { label: 'Low Stock', classes: 'bg-amber-100 text-amber-800' };
                }
                if (availableQty === 1) {
                    return { label: 'Last Stock', classes: 'bg-amber-100 text-amber-800' };
                }
                return { label: 'Out of Stock', classes: 'bg-red-50 text-red-700' };
            };

            const closeDrawer = () => {
                if (drawer.contains(document.activeElement)) {
                    if (lastFocusedElement && typeof lastFocusedElement.focus === 'function') {
                        lastFocusedElement.focus();
                    } else if (document.activeElement instanceof HTMLElement) {
                        document.activeElement.blur();
                    }
                }

                drawer.classList.add('translate-x-full');
                drawer.style.transform = 'translateX(100%)';
                drawer.dataset.drawerOpen = 'false';
                drawer.setAttribute('aria-hidden', 'true');

                backdrop.classList.add('hidden');
                backdrop.style.display = 'none';
                backdrop.setAttribute('aria-hidden', 'true');
            };

            const openDrawer = (item = {}, triggerEl = null) => {
                lastFocusedElement = triggerEl || (document.activeElement instanceof HTMLElement ? document.activeElement : null);

                const unit = item.unit_of_measurement || 'PCS';
                const availableQty = Number(item.available_qty ?? 0);
                const status = resolveStatusMeta(availableQty);

                const statusBadge = document.getElementById('inventoryDrawerStatusBadge');
                if (statusBadge) {
                    statusBadge.textContent = status.label;
                    statusBadge.className = `rounded-full px-2 py-0.5 text-[10px] font-medium ${status.classes}`;
                }

                const titleText = item.model_pixel_pitch && item.model_pixel_pitch !== '—'
                    ? item.model_pixel_pitch
                    : (item.item_description || 'Item Details');
                const subtitleParts = [item.manufacturer, unit].filter((v) => v && v !== '—');

                setText('inventoryDrawerTag', item.tag_number && item.tag_number !== '—' ? `TAG: ${item.tag_number}` : (item.id ? `ITEM #${item.id}` : '—'));
                setText('inventoryDrawerTitle', titleText);
                setText('inventoryDrawerSubtitle', subtitleParts.join(' • ') || 'Inventory Record');
                setText('inventoryDrawerDescription', item.item_description || '—');
                setText('inventoryDrawerLocation', item.location || '—');
                setText('inventoryDrawerSubLocation', item.sub_location || '—');
                setText('inventoryDrawerPoSku', item.po_sku_number || '—');
                setText('inventoryDrawerDateReceived', item.date_received || '—');
                setText('inventoryDrawerAvailable', `${availableQty.toLocaleString()} ${unit}`);
                setText('inventoryDrawerOnHand', `${Number(item.total_on_hand ?? 0).toLocaleString()} ${unit}`);
                setText('inventoryDrawerReserved', `${Number(item.reservation_qty ?? 0).toLocaleString()} ${unit}`);
                setText('inventoryDrawerOriginal', `${Number(item.original_qty ?? 0).toLocaleString()} ${unit}`);
                setText('inventoryDrawerReservationDetails', item.reservation_project_details || '—');
                setText('inventoryDrawerStatusQty', String(item.status_qty ?? 0));
                setText('inventoryDrawerStatusParticular', item.status_particular || '—');
                setText('inventoryDrawerRemarks', item.remarks || '—');

                const sqmRow = document.getElementById('inventoryDrawerSqmRow');
                const hasSqm = [item.per_panel_sqm, item.total_available_sqm, item.available_sqm].some((val) => parseFloat(val || '0') > 0);
                if (sqmRow) {
                    sqmRow.classList.toggle('hidden', !hasSqm);
                    sqmRow.classList.toggle('grid', hasSqm);
                    setText('inventoryDrawerPerPanelSqm', item.per_panel_sqm || '0.00');
                    setText('inventoryDrawerTotalSqm', item.total_available_sqm || '0.00');
                    setText('inventoryDrawerAvailableSqm', item.available_sqm || '0.00');
                }

                const historiesContainer = document.getElementById('inventoryDrawerHistories');
                if (historiesContainer) {
                    historiesContainer.replaceChildren();
                    const histories = Array.isArray(item.histories) ? item.histories : [];
                    if (histories.length === 0) {
                        const empty = document.createElement('p');
                        empty.className = 'text-slate-400';
                        empty.textContent = 'No project history recorded.';
                        historiesContainer.appendChild(empty);
                    } else {
                        histories.forEach((entry) => {
                            const row = document.createElement('div');
                            row.className = 'flex items-start gap-3 rounded-sm border border-[#E5E7EB] bg-[#F8F9FA] px-2.5 py-2';

                            const qty = document.createElement('span');
                            qty.className = 'w-12 shrink-0 font-mono font-medium tabular-nums text-slate-800';
                            qty.textContent = entry.quantity !== null && entry.quantity !== undefined ? `${entry.quantity}` : '—';

                            const project = document.createElement('span');
                            project.className = 'min-w-0 flex-1 whitespace-pre-line break-words text-slate-700';
                            project.textContent = entry.project || '—';

                            row.append(qty, project);
                            historiesContainer.appendChild(row);
                        });
                    }
                }

                const movementsLink = document.getElementById('inventoryDrawerMovementsLink');
                if (movementsLink) {
                    movementsLink.href = item.movements_url || '#';
                }
                const editLink = document.getElementById('inventoryDrawerEditLink');
                if (editLink) {
                    editLink.href = item.edit_url || '#';
                }

                backdrop.classList.remove('hidden');
                backdrop.style.display = 'block';
                backdrop.setAttribute('aria-hidden', 'false');

                drawer.classList.remove('translate-x-full');
                drawer.style.transform = 'translateX(0)';
                drawer.dataset.drawerOpen = 'true';
                drawer.setAttribute('aria-hidden', 'false');

                requestAnimationFrame(() => {
                    closeBtn?.focus();
                });
            };

            const parseRowPayload = (row) => {
                if (!row || !row.dataset.inventoryDetail) {
                    return null;
                }
                try {
                    return JSON.parse(row.dataset.inventoryDetail);
                } catch {
                    return null;
                }
            };

            const handleCloseClick = (event) => {
                event.preventDefault();
                event.stopPropagation();
                event.stopImmediatePropagation();
                closeDrawer();
            };

            closeBtn?.addEventListener('click', handleCloseClick, true);
            dismissBtn?.addEventListener('click', handleCloseClick, true);

            document.addEventListener('click', (event) => {
                const target = event.target instanceof Element ? event.target : null;
                if (!target) return;

                if (target.closest('#inventoryDrawerClose, #inventoryDrawerDismiss')) {
                    handleCloseClick(event);
                    return;
                }

                if (target.id === 'inventoryDetailBackdrop') {
                    closeDrawer();
                    return;
                }

                const openTrigger = target.closest('[data-inventory-open]');
                if (openTrigger) {
                    const row = openTrigger.closest('tr[data-inventory-detail]');
                    const payload = parseRowPayload(row);
                    if (payload) {
                        openDrawer(payload, openTrigger);
                    }
                    return;
                }

                const row = target.closest('tr[data-inventory-detail]');
                if (row) {
                    if (target.closest('a, button, input, select, textarea, summary, details, label, form')) {
                        return;
                    }
                    if (window.getSelection && window.getSelection().toString().length > 0) {
                        return;
                    }
                    const payload = parseRowPayload(row);
                    if (payload) {
                        openDrawer(payload, row);
                    }
                }
            });

            document.addEventListener('keydown', (event) => {
                if (event.key === 'Escape' && drawer.getAttribute('aria-hidden') === 'false') {
                    event.preventDefault();
                    closeDrawer();
                }
            });

            window.InventoryDetailDrawer = {
                open: openDrawer,
                close: closeDrawer,
            };
        })();
    </script>
@endpush