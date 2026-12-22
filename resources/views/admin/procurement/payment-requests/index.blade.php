@extends('layouts.operations-dashboard')

@section('title', 'Payment Requests')
@section('breadcrumb', 'Payment Requests')

@section('content')
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <h1 class="text-[20px] font-semibold text-slate-900">Payment Requests</h1>
                <p class="mt-1 text-[12px] text-slate-500">Track payments against issued or closed purchase orders.</p>
            </div>
            <a href="{{ route('admin.procurement.payment-requests.create') }}" data-rbac-module="payment_requests" data-rbac-action="create" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700">New Payment Request</a>
        </div>
        <form method="GET">
            <label for="search" class="sr-only">Search payment requests</label>
            <input id="search" name="search" value="{{ $search }}" placeholder="Search number, payee, or purchase order" class="h-8 w-72 rounded-sm border border-[#E5E7EB] px-2 text-[12px]">
        </form>
        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-180 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500">
                    <tr>
                        <th class="px-3 py-2">Payment number</th>
                        <th class="px-3 py-2">Purchase order</th>
                        <th class="px-3 py-2">Payee</th>
                        <th class="px-3 py-2 text-right">Amount</th>
                        <th class="px-3 py-2">Due date</th>
                        <th class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($payments as $payment)
                        <tr>
                            <td class="px-3 py-3"><a class="font-medium text-[#2563EB] hover:underline" href="{{ route('admin.procurement.payment-requests.show', $payment) }}">{{ $payment->number }}</a></td>
                            <td class="px-3 py-3"><a class="text-[#2563EB] hover:underline" href="{{ route('admin.procurement.purchase-orders.show', $payment->purchaseOrder) }}">{{ $payment->purchaseOrder->number }}</a></td>
                            <td class="px-3 py-3">{{ $payment->payee }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $payment->amount, 2) }}</td>
                            <td class="px-3 py-3">{{ $payment->due_date?->format('Y-m-d') ?: '—' }}</td>
                            <td class="px-3 py-3">@include('admin.procurement._status', ['status' => $payment->status])</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No payment requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if ($payments->hasPages())
                <div class="border-t border-[#E5E7EB] px-3 py-2">{{ $payments->links() }}</div>
            @endif
        </div>
    </div>
@endsection
