@extends('layouts.operations-dashboard')

@section('title', $shipment->reference_number)
@section('breadcrumb', 'Importation / '.$shipment->reference_number)

@section('content')
    @php
        $permissions = app(\App\Support\RbacPermissionService::class);
        $user = Auth::user();
        $statusSteps = ['draft', 'in_transit', 'arrived', 'customs_clearance', 'cleared', 'received'];
        $statusLabels = [
            'draft' => 'Draft',
            'in_transit' => 'In transit',
            'arrived' => 'Arrived',
            'customs_clearance' => 'Customs clearance',
            'cleared' => 'Cleared',
            'received' => 'Received',
        ];
        $canEditShipment = $permissions->can($user, 'import_shipments', 'edit');
        $canUploadDocuments = $permissions->can($user, 'import_shipments', 'create');
        $canAddCost = $permissions->can($user, 'landed_costing', 'create');
        $canDeleteCost = $permissions->can($user, 'landed_costing', 'delete');
        $canManageCustoms = $permissions->can($user, 'customs_clearance', 'edit');
        $canReceiveShipment = $permissions->can($user, 'import_shipments', 'edit');
        $totalLandedCosts = (float) $shipment->costs->sum('amount_php');
    @endphp
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <p class="font-mono text-[11px] text-slate-500">{{ $shipment->reference_number }} · {{ $shipment->shipment_mode ? strtoupper($shipment->shipment_mode) : 'Shipment' }}</p>
                <h1 class="mt-1 text-[20px] font-semibold text-slate-900">Import Shipment</h1>
                <p class="mt-1 text-[12px] text-slate-500">{{ $shipment->supplier_name }} · {{ $shipment->project?->code ? $shipment->project->code.' — ' : '' }}{{ $shipment->project?->name ?: 'Unassigned project' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.import-shipments.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] text-slate-700 hover:bg-[#F8F9FA]">All imports</a>
                @if ($canEditShipment && $shipment->status === \App\Models\ImportShipment::STATUS_DRAFT)
                    <a href="{{ route('admin.import-shipments.edit', $shipment) }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] font-medium text-slate-700 hover:bg-[#F8F9FA]">Edit draft</a>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div role="status" class="border border-emerald-200 bg-emerald-50 px-3 py-2 text-[12px] text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">{{ $errors->first() }}</div>
        @endif

        <section class="grid gap-2 border border-[#E5E7EB] bg-white p-3 sm:grid-cols-3 lg:grid-cols-6" aria-label="Import shipment progress">
            @foreach ($statusSteps as $step)
                @php $isCurrentOrPast = array_search($shipment->status, $statusSteps, true) >= array_search($step, $statusSteps, true); @endphp
                <div class="border-l-2 px-2 py-1 {{ $isCurrentOrPast ? 'border-[#2563EB] text-[#2563EB]' : 'border-slate-200 text-slate-400' }}">
                    <p class="text-[10px] uppercase tracking-wide">{{ $loop->iteration }}</p>
                    <p class="mt-1 text-[11px] font-medium">{{ $statusLabels[$step] }}</p>
                </div>
            @endforeach
        </section>

        <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Supplier invoice</p><p class="mt-1 text-[12px]">{{ $shipment->supplier_invoice_number ?: '—' }}</p></article>
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Bill of lading / tracking</p><p class="mt-1 text-[12px]">{{ $shipment->bill_of_lading ?: '—' }}</p></article>
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Origin / ETA</p><p class="mt-1 text-[12px]">{{ $shipment->origin ?: '—' }} · {{ $shipment->eta?->format('Y-m-d') ?: 'No ETA' }}</p></article>
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Invoice currency / FX rate</p><p class="mt-1 text-[12px]">{{ $shipment->currency_code }} · PHP {{ number_format((float) $shipment->exchange_rate, 6) }}</p></article>
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Customs reference</p><p class="mt-1 text-[12px]">{{ $shipment->customs_reference ?: '—' }}</p></article>
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Additional landed costs</p><p class="mt-1 text-[12px] tabular-nums">PHP {{ number_format($totalLandedCosts, 2) }}</p></article>
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Customs filed / cleared</p><p class="mt-1 text-[12px]">{{ $shipment->customs_filed_at?->format('Y-m-d') ?: '—' }} / {{ $shipment->customs_cleared_at?->format('Y-m-d') ?: '—' }}</p></article>
            @if ($shipment->stockTransaction)
                <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Inventory receipt</p><a href="{{ route('admin.stock-in.show', $shipment->stockTransaction) }}" class="mt-1 block text-[12px] font-medium text-[#2563EB] hover:underline">{{ $shipment->stockTransaction->reference_number }}</a></article>
            @endif
        </section>

        @if ($shipment->notes)
            <section class="border border-[#E5E7EB] bg-white p-3"><h2 class="text-[12px] font-semibold">Notes</h2><p class="mt-2 whitespace-pre-wrap text-[12px] text-slate-600">{{ $shipment->notes }}</p></section>
        @endif

        <section class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <div class="border-b border-[#E5E7EB] px-3 py-2"><h2 class="text-[13px] font-semibold">Shipment items and allocated landed cost</h2></div>
            <table class="w-full min-w-180 text-left text-[11px]">
                <thead class="bg-[#F8F9FA] text-slate-500"><tr><th class="px-3 py-2">Item</th><th class="px-3 py-2 text-right">Quantity</th><th class="px-3 py-2 text-right">Invoice unit cost ({{ $shipment->currency_code }})</th><th class="px-3 py-2 text-right">Allocated costs (PHP)</th><th class="px-3 py-2 text-right">Landed unit cost (PHP)</th></tr></thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @foreach ($shipment->lines as $line)
                        <tr>
                            <td class="px-3 py-2">{{ $line->product_sku }} — {{ $line->product_name }}<span class="mt-0.5 block text-[10px] text-slate-500">{{ $line->inventoryItem?->warehouseLocation?->name ?: 'Warehouse not available' }}</span></td>
                            <td class="whitespace-nowrap px-3 py-2 text-right tabular-nums">{{ number_format($line->quantity) }} {{ $line->unit_of_measurement }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $line->invoice_unit_cost, 4) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $line->allocated_cost_php, 2) }}</td>
                            <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $line->landed_unit_cost_php, 4) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="grid gap-4 xl:grid-cols-2">
            <div class="space-y-3 border border-[#E5E7EB] bg-white p-3">
                <div>
                    <h2 class="text-[13px] font-semibold">Brokerage, duties &amp; other costs</h2>
                    <p class="mt-1 text-[10px] text-slate-500">PHP charges are allocated by converted invoice value, or by quantity when line values are zero.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-100 text-left text-[11px]">
                        <thead class="bg-[#F8F9FA] text-slate-500"><tr><th class="px-2 py-2">Category</th><th class="px-2 py-2">Description</th><th class="px-2 py-2 text-right">PHP</th>@if ($canDeleteCost && $shipment->status !== \App\Models\ImportShipment::STATUS_RECEIVED)<th class="px-2 py-2"></th>@endif</tr></thead>
                        <tbody class="divide-y divide-[#E5E7EB]">
                            @forelse ($shipment->costs as $cost)
                                <tr>
                                    <td class="px-2 py-2">{{ str_replace('_', ' ', ucfirst($cost->category)) }}</td>
                                    <td class="px-2 py-2">{{ $cost->description }}</td>
                                    <td class="px-2 py-2 text-right tabular-nums">{{ number_format((float) $cost->amount_php, 2) }}</td>
                                    @if ($canDeleteCost && $shipment->status !== \App\Models\ImportShipment::STATUS_RECEIVED)
                                        <td class="px-2 py-2 text-right">
                                            <form method="POST" action="{{ route('admin.import-shipments.costs.destroy', [$shipment, $cost]) }}" onsubmit="return confirm('Remove this cost and recalculate allocations?')">
                                                @csrf @method('DELETE')
                                                <button class="text-[10px] font-medium text-rose-600 hover:underline">Remove</button>
                                            </form>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr><td colspan="{{ $canDeleteCost && $shipment->status !== \App\Models\ImportShipment::STATUS_RECEIVED ? 4 : 3 }}" class="px-2 py-5 text-center text-slate-500">No costs recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($canAddCost && $shipment->status !== \App\Models\ImportShipment::STATUS_RECEIVED)
                    <form method="POST" action="{{ route('admin.import-shipments.costs.store', $shipment) }}" class="grid gap-2 border-t border-[#E5E7EB] pt-3 sm:grid-cols-2">
                        @csrf
                        <label class="text-[10px] font-medium text-slate-600">Category
                            <select name="category" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] bg-white px-2 py-1.5 text-[11px]">
                                @foreach (['freight', 'insurance', 'customs_duty', 'brokerage', 'port_charges', 'other'] as $category)
                                    <option value="{{ $category }}">{{ str_replace('_', ' ', ucfirst($category)) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-[10px] font-medium text-slate-600">Amount (PHP)
                            <input type="number" name="amount_php" min="0.01" max="999999999999.99" step="0.01" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[11px]">
                        </label>
                        <label class="text-[10px] font-medium text-slate-600 sm:col-span-2">Description
                            <input name="description" maxlength="255" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[11px]">
                        </label>
                        <button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[11px] font-medium text-white hover:bg-blue-700 sm:col-span-2">Add cost and recalculate</button>
                    </form>
                @endif
            </div>

            <div class="space-y-3 border border-[#E5E7EB] bg-white p-3">
                <div>
                    <h2 class="text-[13px] font-semibold">Shipment documents</h2>
                    <p class="mt-1 text-[10px] text-slate-500">Files are stored privately and only downloadable by signed-in users.</p>
                </div>
                <ul class="divide-y divide-[#E5E7EB]">
                    @forelse ($shipment->documents as $document)
                        <li class="flex flex-wrap items-center justify-between gap-2 py-2 text-[11px]">
                            <span>{{ str_replace('_', ' ', ucfirst($document->kind)) }} · {{ $document->original_name }}</span>
                            <a href="{{ route('admin.import-shipments.documents.download', [$shipment, $document]) }}" class="font-medium text-[#2563EB] hover:underline">Download</a>
                        </li>
                    @empty
                        <li class="py-4 text-center text-[11px] text-slate-500">No shipment documents uploaded.</li>
                    @endforelse
                </ul>
                @if ($canUploadDocuments)
                    <form method="POST" action="{{ route('admin.import-shipments.documents.store', $shipment) }}" enctype="multipart/form-data" class="grid gap-2 border-t border-[#E5E7EB] pt-3 sm:grid-cols-2">
                        @csrf
                        <label class="text-[10px] font-medium text-slate-600">Document type
                            <select name="kind" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] bg-white px-2 py-1.5 text-[11px]">
                                @foreach (['bill_of_lading', 'commercial_invoice', 'packing_list', 'customs_declaration', 'proof_of_payment', 'other'] as $kind)
                                    <option value="{{ $kind }}">{{ str_replace('_', ' ', ucfirst($kind)) }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-[10px] font-medium text-slate-600">PDF or image (max 10 MB)
                            <input type="file" name="document" accept=".pdf,.jpg,.jpeg,.png" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-2 py-1 text-[11px]">
                        </label>
                        <button class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[11px] font-medium text-slate-700 hover:bg-[#F8F9FA] sm:col-span-2">Upload document</button>
                    </form>
                @endif
            </div>
        </section>

        <section class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <div class="border-b border-[#E5E7EB] px-3 py-2"><h2 class="text-[13px] font-semibold">Activity history</h2></div>
            <table class="w-full min-w-150 text-left text-[11px]">
                <thead class="bg-[#F8F9FA] text-slate-500"><tr><th class="px-3 py-2">Time</th><th class="px-3 py-2">Action</th><th class="px-3 py-2">Details</th><th class="px-3 py-2">User</th></tr></thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($shipment->events as $event)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-2">{{ $event->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="px-3 py-2">{{ str_replace('_', ' ', ucfirst($event->action)) }}</td>
                            <td class="px-3 py-2">{{ $event->description ?: '—' }}@if ($event->to_status)<span class="mt-0.5 block text-[10px] text-slate-500">{{ str_replace('_', ' ', $event->from_status ?: 'new').' → '.str_replace('_', ' ', $event->to_status) }}</span>@endif</td>
                            <td class="px-3 py-2">{{ $event->user?->name ?: 'Former user' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-5 text-center text-slate-500">No activity recorded.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        @if ($canEditShipment || $canManageCustoms)
            <section class="space-y-3 border border-[#E5E7EB] bg-white p-3">
                <h2 class="text-[13px] font-semibold">Shipment actions</h2>
                @if ($shipment->status === \App\Models\ImportShipment::STATUS_DRAFT && $canEditShipment)
                    <form method="POST" action="{{ route('admin.import-shipments.dispatch', $shipment) }}">@csrf<button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[11px] font-medium text-white hover:bg-blue-700">Mark as dispatched / in transit</button></form>
                @elseif ($shipment->status === \App\Models\ImportShipment::STATUS_IN_TRANSIT && $canEditShipment)
                    <form method="POST" action="{{ route('admin.import-shipments.arrive', $shipment) }}" class="flex flex-wrap items-end gap-2">@csrf<label class="text-[10px] font-medium text-slate-600">Actual arrival date<input type="date" name="arrival_date" required value="{{ now()->toDateString() }}" class="mt-1 block rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[11px]"></label><button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[11px] font-medium text-white hover:bg-blue-700">Record arrival</button></form>
                @elseif ($shipment->status === \App\Models\ImportShipment::STATUS_ARRIVED && $canManageCustoms)
                    <form method="POST" action="{{ route('admin.import-shipments.customs.start', $shipment) }}" class="grid gap-2 sm:grid-cols-3">@csrf<label class="text-[10px] font-medium text-slate-600">Customs reference<input name="customs_reference" maxlength="100" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[11px]"></label><label class="text-[10px] font-medium text-slate-600">Filed date<input type="date" name="customs_filed_at" value="{{ now()->toDateString() }}" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[11px]"></label><button class="self-end rounded-sm bg-[#2563EB] px-3 py-2 text-[11px] font-medium text-white hover:bg-blue-700">Start customs clearance</button></form>
                @elseif ($shipment->status === \App\Models\ImportShipment::STATUS_CUSTOMS_CLEARANCE && $canManageCustoms)
                    <form method="POST" action="{{ route('admin.import-shipments.customs.clear', $shipment) }}" class="flex flex-wrap items-end gap-2">@csrf<label class="text-[10px] font-medium text-slate-600">Customs cleared date<input type="date" name="customs_cleared_at" value="{{ now()->toDateString() }}" required class="mt-1 block rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[11px]"></label><button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[11px] font-medium text-white hover:bg-blue-700">Record customs clearance</button></form>
                @elseif ($shipment->status === \App\Models\ImportShipment::STATUS_CLEARED && $canReceiveShipment)
                    <form method="POST" action="{{ route('admin.import-shipments.receive', $shipment) }}" class="flex flex-wrap items-end gap-2">@csrf<label class="text-[10px] font-medium text-slate-600">Received by<input name="received_by" maxlength="100" value="{{ Auth::user()->name }}" required class="mt-1 block rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[11px]"></label><button class="rounded-sm bg-emerald-600 px-3 py-2 text-[11px] font-medium text-white hover:bg-emerald-700">Receive into inventory</button></form>
                @else
                    <p class="text-[11px] text-slate-500">{{ $shipment->status === \App\Models\ImportShipment::STATUS_RECEIVED ? 'This shipment has been received into inventory. Its landed costs and receipt are locked.' : 'No action is available for your role at this shipment stage.' }}</p>
                @endif
            </section>
        @endif
    </div>
@endsection
