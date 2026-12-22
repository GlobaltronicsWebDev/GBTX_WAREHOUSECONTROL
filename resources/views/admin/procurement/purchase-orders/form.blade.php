@extends('layouts.operations-dashboard')

@section('title', $document->exists ? $document->number : 'New Purchase Order')
@section('breadcrumb', 'Purchase Orders / '.($document->exists ? $document->number : 'New'))

@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold text-slate-900">{{ $document->exists ? 'Edit '.$document->number : 'New Purchase Order' }}</h1>

        @if (! $document->exists)
            <section class="grid gap-3 border border-[#E5E7EB] bg-white p-4 sm:grid-cols-2">
                <div>
                    <h2 class="text-[13px] font-semibold text-slate-900">Load all items from an SRF</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Choose an SRF to display all of its items as editable purchase-order lines.</p>
                    <form method="GET" action="{{ route('admin.procurement.purchase-orders.create') }}" class="mt-3 flex flex-wrap items-end gap-2">
                        <div class="min-w-52 flex-1">
                            <label for="srf_number" class="mb-1 block text-[11px] font-medium text-slate-700">SRF number</label>
                            <select id="srf_number" name="srf_number" class="h-9 w-full rounded-sm border border-[#E5E7EB] px-2 text-[12px]">
                                <option value="">Select an SRF</option>
                                @foreach ($srfNumbers as $srfNumber)
                                    <option value="{{ $srfNumber }}" @selected((string) old('srf_number', $document->srf_number) === (string) $srfNumber)>{{ $srfNumber }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($sourceRequest)
                            <input type="hidden" name="purchase_request" value="{{ $sourceRequest->id }}">
                        @endif
                        <button class="h-9 rounded-sm border border-[#E5E7EB] px-3 text-[12px] font-medium text-slate-700 hover:bg-slate-50">Load SRF items</button>
                    </form>
                </div>
                <div>
                    <h2 class="text-[13px] font-semibold text-slate-900">Or load an approved purchase request</h2>
                    <p class="mt-1 text-[11px] text-slate-500">Its existing lines will be copied into this draft order.</p>
                    @if ($approvedRequests->isNotEmpty())
                        <form method="GET" action="{{ route('admin.procurement.purchase-orders.create') }}" class="mt-3 flex flex-wrap items-end gap-2">
                            <div class="min-w-52 flex-1">
                                <label for="purchase_request" class="mb-1 block text-[11px] font-medium text-slate-700">Purchase request</label>
                                <select id="purchase_request" name="purchase_request" required class="h-9 w-full rounded-sm border border-[#E5E7EB] px-2 text-[12px]">
                                    <option value="">Select a request</option>
                                    @foreach ($approvedRequests as $request)
                                        <option value="{{ $request->id }}">{{ $request->number }} — {{ $request->purpose }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <button class="h-9 rounded-sm border border-[#E5E7EB] px-3 text-[12px] font-medium text-slate-700 hover:bg-slate-50">Load request lines</button>
                        </form>
                    @else
                        <p class="mt-3 text-[11px] text-slate-500">No approved purchase requests are available.</p>
                    @endif
                </div>
            </section>
        @elseif ($sourceRequest)
            <p class="border border-[#E5E7EB] bg-white px-3 py-2 text-[12px] text-slate-600">
                Linked purchase request: <a class="font-medium text-[#2563EB] hover:underline" href="{{ route('admin.procurement.purchase-requests.show', $sourceRequest) }}">{{ $sourceRequest->number }}</a>
            </p>
        @endif

        @include('admin.procurement._errors')
        <form method="POST" action="{{ $document->exists ? route('admin.procurement.purchase-orders.update', $document) : route('admin.procurement.purchase-orders.store') }}" class="space-y-5 border border-[#E5E7EB] bg-white p-4">
            @csrf
            @if ($document->exists) @method('PUT') @endif
            @if ($document->srf_number)
                <input type="hidden" name="srf_number" value="{{ old('srf_number', $document->srf_number) }}">
            @endif
            @if ($sourceRequest)
                <input type="hidden" name="purchase_request_id" value="{{ $sourceRequest->id }}">
            @endif

            @if ($document->srf_number)
                <p class="border border-blue-100 bg-blue-50 px-3 py-2 text-[12px] text-blue-800">
                    Linked SRF {{ $document->srf_number }} — {{ count($lines) }} item line(s) loaded. Review the lines and enter unit costs.
                </p>
            @endif

            <section class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label for="supplier_name" class="mb-1 block text-[11px] font-medium text-slate-700">Supplier name</label>
                    <input id="supplier_name" name="supplier_name" value="{{ old('supplier_name', $document->supplier_name) }}" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="business_partner_id" class="mb-1 block text-[11px] font-medium text-slate-700">Supplier record</label>
                    <select id="business_partner_id" name="business_partner_id" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                        <option value="">None</option>
                        @foreach ($suppliers as $supplier)
                            <option value="{{ $supplier->id }}" @selected((string) old('business_partner_id', $document->business_partner_id) === (string) $supplier->id)>{{ $supplier->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="order_date" class="mb-1 block text-[11px] font-medium text-slate-700">Order date</label>
                    <input id="order_date" type="date" name="order_date" value="{{ old('order_date', $document->order_date?->format('Y-m-d')) }}" required class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="expected_date" class="mb-1 block text-[11px] font-medium text-slate-700">Expected date</label>
                    <input id="expected_date" type="date" name="expected_date" value="{{ old('expected_date', $document->expected_date?->format('Y-m-d')) }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div class="sm:col-span-2">
                    <label for="terms" class="mb-1 block text-[11px] font-medium text-slate-700">Payment terms</label>
                    <input id="terms" name="terms" value="{{ old('terms', $document->terms) }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
            </section>
            <div>
                <label for="notes" class="mb-1 block text-[11px] font-medium text-slate-700">Notes</label>
                <textarea id="notes" name="notes" rows="2" maxlength="10000" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('notes', $document->notes) }}</textarea>
            </div>
            @include('admin.procurement._lines', ['costField' => 'unit_cost'])
            <div class="flex justify-end gap-2">
                <a href="{{ $document->exists ? route('admin.procurement.purchase-orders.show', $document) : route('admin.procurement.purchase-orders.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Cancel</a>
                <button data-rbac-module="purchase_orders" data-rbac-action="{{ $document->exists ? 'edit' : 'create' }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Save draft</button>
            </div>
        </form>
    </div>
@endsection
