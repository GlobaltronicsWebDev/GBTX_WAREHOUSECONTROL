@extends('layouts.operations-dashboard')

@section('title', $document->number)
@section('breadcrumb', 'Purchase Requests / '.$document->number)

@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-mono text-[20px] font-semibold text-slate-900">{{ $document->number }}</h1>
                <p class="mt-1 text-[12px] text-slate-700">{{ $document->purpose }}</p>
            </div>
            @include('admin.procurement._status', ['status' => $document->status])
        </div>
        <section class="grid gap-3 border border-[#E5E7EB] bg-white p-4 text-[12px] sm:grid-cols-4">
            <div><p class="text-[10px] uppercase text-slate-500">Department</p><p class="mt-1">{{ $document->department ?: '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Needed by</p><p class="mt-1">{{ $document->needed_by?->format('Y-m-d') ?: '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Requested by</p><p class="mt-1">{{ $document->requester?->name ?: '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Estimate</p><p class="mt-1 tabular-nums">{{ number_format($document->estimatedTotal(), 2) }}</p></div>
        </section>
        @if ($document->srf_number)
            <p class="text-[12px] text-slate-600">Linked requisition <a class="text-[#2563EB] hover:underline" href="{{ route('admin.procurement.requisitions.show', ['srfNumber' => $document->srf_number]) }}">{{ $document->srf_number }}</a></p>
        @endif
        @include('admin.procurement._line-table', ['rows' => $document->lines, 'costField' => 'estimated_unit_cost'])
        <div class="flex flex-wrap gap-2">
            @if ($document->isDraft())
                <a href="{{ route('admin.procurement.purchase-requests.edit', $document) }}" data-rbac-module="purchase_requests" data-rbac-action="edit" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Edit</a>
                <form method="POST" action="{{ route('admin.procurement.purchase-requests.submit', $document) }}">@csrf<button data-rbac-module="purchase_requests" data-rbac-action="create" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Submit</button></form>
            @elseif ($document->status === 'submitted' && auth()->user()?->canApproveProcurement())
                <form method="POST" action="{{ route('admin.procurement.purchase-requests.decide', $document) }}">@csrf<input type="hidden" name="decision" value="approved"><button data-rbac-module="purchase_requests" data-rbac-action="approve" class="rounded-sm bg-emerald-600 px-3 py-2 text-[12px] font-medium text-white">Approve</button></form>
                <form method="POST" action="{{ route('admin.procurement.purchase-requests.decide', $document) }}">@csrf<input type="hidden" name="decision" value="rejected"><button data-rbac-module="purchase_requests" data-rbac-action="approve" class="rounded-sm bg-rose-600 px-3 py-2 text-[12px] font-medium text-white">Reject</button></form>
            @elseif ($document->status === 'approved' && ! $document->purchaseOrder)
                <a href="{{ route('admin.procurement.purchase-orders.create', ['purchase_request' => $document->id]) }}" data-rbac-module="purchase_orders" data-rbac-action="create" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Create purchase order</a>
            @elseif ($document->purchaseOrder)
                <a href="{{ route('admin.procurement.purchase-orders.show', $document->purchaseOrder) }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Open {{ $document->purchaseOrder->number }}</a>
            @endif
        </div>
    </div>
@endsection
