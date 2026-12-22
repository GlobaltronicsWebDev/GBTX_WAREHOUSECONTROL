@extends('layouts.operations-dashboard')

@section('title', $document->exists ? $document->number : 'New Payment Request')
@section('breadcrumb', 'Payment Requests / '.($document->exists ? $document->number : 'New'))

@section('content')
    @php
        $orderOptions = $orders->map(fn ($order): array => [
            'id' => $order->id,
            'balance' => number_format((float) $order->available_balance, 2, '.', ''),
            'lines' => $order->lines->map(fn ($line): array => [
                'id' => $line->id,
                'description' => $line->description,
                'quantity' => $line->quantity,
                'uom' => $line->uom,
                'line_total' => number_format($line->quantity * (float) $line->unit_cost, 2, '.', ''),
                'available_amount' => number_format(max(0, $line->quantity * (float) $line->unit_cost - (float) $line->committed_payment_amount), 2, '.', ''),
            ])->values(),
        ])->values();
    @endphp
    <div class="mx-auto max-w-4xl space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold text-slate-900">{{ $document->exists ? 'Edit '.$document->number : 'New Payment Request' }}</h1>
        @include('admin.procurement._errors')
        <form method="POST" action="{{ $document->exists ? route('admin.procurement.payment-requests.update', $document) : route('admin.procurement.payment-requests.store') }}" class="space-y-5 border border-[#E5E7EB] bg-white p-4">
            @csrf
            @if ($document->exists) @method('PUT') @endif
            <section class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="purchase_order_id" class="mb-1 block text-[11px] font-medium text-slate-700">Purchase order</label>
                    <select id="purchase_order_id" name="purchase_order_id" required class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                        <option value="">Select an issued or closed purchase order</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->id }}" @selected((string) old('purchase_order_id', $document->purchase_order_id) === (string) $order->id)>
                                {{ $order->number }} — {{ $order->supplier_name }} · Balance {{ number_format((float) $order->available_balance, 2) }}
                            </option>
                        @endforeach
                    </select>
                    @if ($orders->isEmpty())
                        <p class="mt-1 text-[11px] text-amber-700">There are no payable purchase orders yet. Issue or close an order before requesting payment.</p>
                    @endif
                </div>
                <div>
                    <label for="payee" class="mb-1 block text-[11px] font-medium text-slate-700">Payee</label>
                    <input id="payee" name="payee" value="{{ old('payee', $document->payee) }}" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="amount" class="mb-1 block text-[11px] font-medium text-slate-700">Payment request total</label>
                    <input id="amount" type="number" min="0.01" step="0.01" name="amount" value="{{ old('amount', $document->amount) }}" required class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="due_date" class="mb-1 block text-[11px] font-medium text-slate-700">Due date</label>
                    <input id="due_date" type="date" name="due_date" value="{{ old('due_date', $document->due_date?->format('Y-m-d')) }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="purpose" class="mb-1 block text-[11px] font-medium text-slate-700">Purpose</label>
                    <input id="purpose" name="purpose" value="{{ old('purpose', $document->purpose) }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
            </section>
            <section class="space-y-3" aria-labelledby="payment-allocation-heading">
                <div class="border-b border-[#E5E7EB] pb-2">
                    <h2 id="payment-allocation-heading" class="text-[13px] font-semibold text-slate-900">Allocate payment to PO items</h2>
                    <p class="mt-1 text-[10px] text-slate-500">Select the items covered by this request and enter an amount for each. Allocations must equal the payment request total.</p>
                </div>
                <div id="payment-order-lines" class="overflow-x-auto border border-[#E5E7EB]">
                    <p class="px-3 py-6 text-center text-[11px] text-slate-400">Select a purchase order to display its items.</p>
                </div>
                <p id="payment-allocation-status" aria-live="polite" class="text-[11px] text-slate-500">Select a purchase order and allocate its item amounts.</p>
            </section>
            <div>
                <label for="notes" class="mb-1 block text-[11px] font-medium text-slate-700">Notes</label>
                <textarea id="notes" name="notes" rows="3" maxlength="10000" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('notes', $document->notes) }}</textarea>
            </div>
            <div class="flex justify-end gap-2">
                <a href="{{ $document->exists ? route('admin.procurement.payment-requests.show', $document) : route('admin.procurement.payment-requests.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Cancel</a>
                <button data-payment-submit data-rbac-module="payment_requests" data-rbac-action="{{ $document->exists ? 'edit' : 'create' }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white disabled:cursor-not-allowed disabled:opacity-50">Save draft</button>
            </div>
        </form>
    </div>
    <script type="application/json" id="payment-order-data">@json($orderOptions)</script>
    <script type="application/json" id="payment-allocation-data">@json($allocationLines)</script>
@endsection

@push('scripts')
    <script>
        (() => {
            const orders = JSON.parse(document.getElementById('payment-order-data').textContent);
            const initialAllocations = JSON.parse(document.getElementById('payment-allocation-data').textContent);
            const purchaseOrder = document.getElementById('purchase_order_id');
            const amount = document.getElementById('amount');
            const lineContainer = document.getElementById('payment-order-lines');
            const status = document.getElementById('payment-allocation-status');
            const submit = document.querySelector('[data-payment-submit]');
            let currentOrderId = purchaseOrder.value;

            const toCents = (value) => {
                const parsed = Number(value);
                return Number.isFinite(parsed) ? Math.round(parsed * 100) : 0;
            };
            const formatAmount = (cents) => (cents / 100).toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2,
            });
            const selectedOrder = () => orders.find((order) => String(order.id) === purchaseOrder.value);

            const updateAllocationState = () => {
                const order = selectedOrder();
                const checked = Array.from(lineContainer.querySelectorAll('[data-payment-line-check]:checked'));
                const allocatedCents = checked.reduce((total, checkbox) => {
                    return total + Math.max(0, toCents(checkbox.closest('tr').querySelector('[data-payment-line-amount]').value));
                }, 0);
                const exceedsLineBalance = checked.some((checkbox) => {
                    const input = checkbox.closest('tr').querySelector('[data-payment-line-amount]');
                    return toCents(input.value) > toCents(input.max);
                });
                const requestedCents = toCents(amount.value);
                const balanceCents = order ? toCents(order.balance) : 0;
                const matches = checked.length > 0 && requestedCents > 0 && allocatedCents === requestedCents;
                const withinBalance = order && requestedCents <= balanceCents;

                if (!order) {
                    status.textContent = 'Select a purchase order and allocate its item amounts.';
                } else if (checked.length === 0) {
                    status.textContent = `Allocated 0.00 of ${formatAmount(requestedCents)}. Select at least one PO item.`;
                } else if (matches && !withinBalance) {
                    status.textContent = `The payment request exceeds the available PO balance of ${formatAmount(balanceCents)}.`;
                } else if (matches && exceedsLineBalance) {
                    status.textContent = 'An item allocation exceeds its remaining unpaid PO line total.';
                } else if (matches) {
                    status.textContent = `Allocated ${formatAmount(allocatedCents)} of ${formatAmount(requestedCents)}.`;
                } else {
                    status.textContent = `Allocated ${formatAmount(allocatedCents)} of ${formatAmount(requestedCents)}. Allocations must equal the requested total.`;
                }

                status.classList.toggle('text-rose-600', Boolean(order && checked.length > 0 && (!matches || !withinBalance || exceedsLineBalance)));
                status.classList.toggle('text-emerald-700', Boolean(order && matches && withinBalance && !exceedsLineBalance));
                status.classList.toggle('text-slate-500', !order || checked.length === 0);
                submit.disabled = !order || !matches || !withinBalance || exceedsLineBalance;
            };

            const renderOrderLines = () => {
                const order = selectedOrder();
                lineContainer.replaceChildren();
                if (!order) {
                    const empty = document.createElement('p');
                    empty.className = 'px-3 py-6 text-center text-[11px] text-slate-400';
                    empty.textContent = 'Select a purchase order to display its items.';
                    lineContainer.appendChild(empty);
                    updateAllocationState();
                    return;
                }

                if (order.lines.length === 0) {
                    const empty = document.createElement('p');
                    empty.className = 'px-3 py-6 text-center text-[11px] text-slate-400';
                    empty.textContent = 'This purchase order has no item lines to allocate.';
                    lineContainer.appendChild(empty);
                    updateAllocationState();
                    return;
                }

                const table = document.createElement('table');
                table.className = 'w-full min-w-190 text-left text-[12px]';
                const head = table.createTHead();
                head.className = 'bg-[#F8F9FA] text-[11px] text-slate-500';
                const header = head.insertRow();
                ['Item', 'PO line total', 'Available to pay', 'Payment amount'].forEach((label) => {
                    const cell = document.createElement('th');
                    cell.className = 'px-3 py-2';
                    cell.textContent = label;
                    header.appendChild(cell);
                });

                const body = table.createTBody();
                order.lines.forEach((line, index) => {
                    const existing = initialAllocations.find((allocation) => String(allocation.purchase_order_line_id) === String(line.id));
                    const row = body.insertRow();
                    row.className = 'border-t border-[#E5E7EB]';

                    const itemCell = row.insertCell();
                    itemCell.className = 'px-3 py-2';
                    const label = document.createElement('label');
                    label.className = 'flex items-start gap-2';
                    const checkbox = document.createElement('input');
                    checkbox.type = 'checkbox';
                    checkbox.className = 'mt-0.5';
                    checkbox.dataset.paymentLineCheck = '';
                    checkbox.setAttribute('aria-label', `Include ${line.description} in this payment request`);
                    const itemText = document.createElement('span');
                    itemText.textContent = `${line.description} — ${line.quantity} ${line.uom}`;
                    label.append(checkbox, itemText);
                    itemCell.appendChild(label);

                    const totalCell = row.insertCell();
                    totalCell.className = 'px-3 py-2 tabular-nums';
                    totalCell.textContent = line.line_total;

                    const availableCell = row.insertCell();
                    availableCell.className = 'px-3 py-2 tabular-nums';
                    availableCell.textContent = line.available_amount;

                    const amountCell = row.insertCell();
                    amountCell.className = 'px-3 py-2';
                    const allocationAmount = document.createElement('input');
                    allocationAmount.type = 'number';
                    allocationAmount.min = '0.01';
                    allocationAmount.step = '0.01';
                    allocationAmount.max = line.available_amount;
                    allocationAmount.name = `lines[${index}][amount]`;
                    allocationAmount.value = existing?.amount || '';
                    allocationAmount.dataset.paymentLineAmount = '';
                    allocationAmount.disabled = !existing;
                    allocationAmount.className = 'w-36 rounded-sm border border-[#E5E7EB] px-2 py-1.5';

                    const lineId = document.createElement('input');
                    lineId.type = 'hidden';
                    lineId.name = `lines[${index}][purchase_order_line_id]`;
                    lineId.value = String(line.id);
                    lineId.disabled = !existing;
                    amountCell.append(allocationAmount, lineId);

                    checkbox.checked = Boolean(existing);
                    checkbox.disabled = toCents(line.available_amount) === 0 && !existing;
                    checkbox.addEventListener('change', () => {
                        allocationAmount.disabled = !checkbox.checked;
                        lineId.disabled = !checkbox.checked;
                        if (checkbox.checked && !allocationAmount.value) {
                            allocationAmount.focus();
                        }
                        updateAllocationState();
                    });
                    allocationAmount.addEventListener('input', updateAllocationState);
                });

                lineContainer.appendChild(table);
                updateAllocationState();
            };

            purchaseOrder.addEventListener('change', () => {
                const previousOrder = orders.find((order) => String(order.id) === currentOrderId);
                const nextOrder = selectedOrder();
                if (previousOrder && amount.value && toCents(amount.value) === toCents(previousOrder.balance)) {
                    amount.value = nextOrder?.balance || '';
                } else if (!amount.value && nextOrder) {
                    amount.value = nextOrder.balance;
                }
                currentOrderId = purchaseOrder.value;
                renderOrderLines();
            });
            amount.addEventListener('input', updateAllocationState);
            renderOrderLines();
        })();
    </script>
@endpush
