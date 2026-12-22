@extends('layouts.operations-dashboard')

@section('title', $document->number)
@section('breadcrumb', 'Payment Requests / '.$document->number)

@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-mono text-[20px] font-semibold text-slate-900">{{ $document->number }}</h1>
                <p class="mt-1 text-[12px] text-slate-700">{{ $document->purpose ?: 'Payment request' }}</p>
            </div>
            @include('admin.procurement._status', ['status' => $document->status])
        </div>
        <section class="grid gap-3 border border-[#E5E7EB] bg-white p-4 text-[12px] sm:grid-cols-4">
            <div><p class="text-[10px] uppercase text-slate-500">Purchase order</p><p class="mt-1"><a class="text-[#2563EB] hover:underline" href="{{ route('admin.procurement.purchase-orders.show', $document->purchaseOrder) }}">{{ $document->purchaseOrder->number }}</a></p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Payee</p><p class="mt-1">{{ $document->payee }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Amount</p><p class="mt-1 tabular-nums">{{ number_format((float) $document->amount, 2) }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Due date</p><p class="mt-1">{{ $document->due_date?->format('Y-m-d') ?: '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Requested by</p><p class="mt-1">{{ $document->requester?->name ?: '—' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Decided by</p><p class="mt-1">{{ $document->decider?->name ?: '—' }}</p></div>
            @if ($document->paid_at)
                <div><p class="text-[10px] uppercase text-slate-500">Paid at</p><p class="mt-1">{{ $document->paid_at->format('Y-m-d H:i') }}</p></div>
            @endif
        </section>
        @if ($document->notes)
            <p class="border border-[#E5E7EB] bg-white px-4 py-3 text-[12px] text-slate-700">{{ $document->notes }}</p>
        @endif
        <section class="space-y-3 border border-[#E5E7EB] bg-white p-4">
            <h2 class="text-[13px] font-semibold text-slate-900">Item allocations</h2>
            @if ($document->lines->isNotEmpty())
                <div class="overflow-x-auto">
                    <table class="w-full min-w-120 text-left text-[12px]">
                        <thead class="bg-[#F8F9FA] text-[11px] text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Purchase order item</th>
                                <th class="px-3 py-2 text-right">Allocated amount</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($document->lines as $line)
                                <tr class="border-t border-[#E5E7EB]">
                                    <td class="px-3 py-2">{{ $line->purchaseOrderLine->description }}</td>
                                    <td class="px-3 py-2 text-right tabular-nums">{{ number_format((float) $line->amount, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <p class="text-[11px] text-slate-500">This payment request predates item-level allocations; no item split was recorded.</p>
            @endif
        </section>
        <div class="flex flex-wrap gap-2">
            @if ($document->isDraft())
                <a href="{{ route('admin.procurement.payment-requests.edit', $document) }}" data-rbac-module="payment_requests" data-rbac-action="edit" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Edit</a>
                <form method="POST" action="{{ route('admin.procurement.payment-requests.submit', $document) }}">@csrf<button data-rbac-module="payment_requests" data-rbac-action="create" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Submit</button></form>
            @elseif ($document->status === 'submitted' && auth()->user()?->canApproveProcurement())
                <form method="POST" action="{{ route('admin.procurement.payment-requests.decide', $document) }}">@csrf<input type="hidden" name="decision" value="approved"><button data-rbac-module="payment_requests" data-rbac-action="approve" class="rounded-sm bg-emerald-600 px-3 py-2 text-[12px] font-medium text-white">Approve</button></form>
                <form method="POST" action="{{ route('admin.procurement.payment-requests.decide', $document) }}">@csrf<input type="hidden" name="decision" value="rejected"><button data-rbac-module="payment_requests" data-rbac-action="approve" class="rounded-sm bg-rose-600 px-3 py-2 text-[12px] font-medium text-white">Reject</button></form>
            @elseif ($document->status === 'approved')
                <form method="POST" action="{{ route('admin.procurement.payment-requests.pay', $document) }}">@csrf<button data-rbac-module="payment_requests" data-rbac-action="approve" class="rounded-sm bg-emerald-600 px-3 py-2 text-[12px] font-medium text-white">Mark paid</button></form>
            @endif
            <a href="{{ route('admin.procurement.payment-requests.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Back to payment requests</a>
        </div>
    </div>
@endsection
