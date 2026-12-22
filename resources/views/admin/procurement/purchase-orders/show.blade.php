@extends('layouts.operations-dashboard')

@section('title', $document->number)
@section('breadcrumb', 'Purchase Orders / '.$document->number)

@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-mono text-[20px] font-semibold text-slate-900">{{ $document->number }}</h1>
                <p class="mt-1 text-[12px] text-slate-700">{{ $document->supplier_name }}</p>
            </div>
            @include('admin.procurement._status', ['status' => $document->status])
        </div>
        @php($srfNumber = $document->srf_number ?: $document->purchaseRequest?->srf_number)
        @if ($srfNumber)
            <p class="text-[12px] text-slate-600">Linked requisition <a class="text-[#2563EB] hover:underline" href="{{ route('admin.procurement.requisitions.show', ['srfNumber' => $srfNumber]) }}">{{ $srfNumber }}</a></p>
        @endif
        @if ($document->purchaseRequest)
            <p class="text-[12px] text-slate-600">Purchase request <a class="text-[#2563EB] hover:underline" href="{{ route('admin.procurement.purchase-requests.show', $document->purchaseRequest) }}">{{ $document->purchaseRequest->number }}</a></p>
        @endif
        <section class="grid gap-3 border border-[#E5E7EB] bg-white p-4 text-[12px] sm:grid-cols-4">
            <div><p class="text-[10px] uppercase text-slate-500">Order date</p><p class="mt-1">{{ $document->order_date?->format('Y-m-d') ?: '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Expected date</p><p class="mt-1">{{ $document->expected_date?->format('Y-m-d') ?: '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Terms</p><p class="mt-1">{{ $document->terms ?: '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Total</p><p class="mt-1 tabular-nums">{{ number_format($document->totalAmount(), 2) }}</p></div>
        </section>
        @if ($document->notes)
            <p class="border border-[#E5E7EB] bg-white px-4 py-3 text-[12px] text-slate-700">{{ $document->notes }}</p>
        @endif
        @include('admin.procurement._line-table', ['rows' => $document->lines, 'costField' => 'unit_cost'])
        @if ($document->paymentRequests->isNotEmpty())
            <section class="space-y-2 border border-[#E5E7EB] bg-white p-4">
                <h2 class="text-[13px] font-semibold text-slate-900">Payment requests</h2>
                @foreach ($document->paymentRequests as $payment)
                    <a href="{{ route('admin.procurement.payment-requests.show', $payment) }}" class="block text-[12px] text-[#2563EB] hover:underline">{{ $payment->number }} · {{ number_format((float) $payment->amount, 2) }} · {{ ucfirst($payment->status) }}</a>
                @endforeach
            </section>
        @endif
        <div class="flex flex-wrap gap-2">
            @if ($document->isDraft())
                <a href="{{ route('admin.procurement.purchase-orders.edit', $document) }}" data-rbac-module="purchase_orders" data-rbac-action="edit" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Edit</a>
                <form method="POST" action="{{ route('admin.procurement.purchase-orders.issue', $document) }}">@csrf<button data-rbac-module="purchase_orders" data-rbac-action="edit" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Issue order</button></form>
            @endif
            @if (in_array($document->status, ['draft', 'issued'], true))
                <form method="POST" action="{{ route('admin.procurement.purchase-orders.cancel', $document) }}">@csrf<button data-rbac-module="purchase_orders" data-rbac-action="edit" class="rounded-sm border border-rose-200 px-3 py-2 text-[12px] font-medium text-rose-700">Cancel order</button></form>
            @endif
            @if ($document->status === 'issued')
                <form method="POST" action="{{ route('admin.procurement.purchase-orders.close', $document) }}">@csrf<button data-rbac-module="purchase_orders" data-rbac-action="edit" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Close order</button></form>
            @endif
            @if (in_array($document->status, ['issued', 'closed'], true))
                <a href="{{ route('admin.procurement.payment-requests.create', ['purchase_order' => $document->id]) }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">New payment request</a>
            @endif
            <a href="{{ route('admin.procurement.purchase-orders.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Back to purchase orders</a>
        </div>
    </div>
@endsection
