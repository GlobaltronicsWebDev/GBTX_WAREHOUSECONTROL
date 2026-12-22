@extends('layouts.operations-dashboard')

@section('title', 'Purchase Orders')
@section('breadcrumb', 'Purchase Orders')

@section('content')
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <h1 class="text-[20px] font-semibold text-slate-900">Purchase Orders</h1>
                <p class="mt-1 text-[12px] text-slate-500">Review supplier orders, SRF links, and order totals.</p>
            </div>
            <a href="{{ route('admin.procurement.purchase-orders.create') }}" data-rbac-module="purchase_orders" data-rbac-action="create" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700">New Purchase Order</a>
        </div>
        <form method="GET">
            <label for="search" class="sr-only">Search purchase orders</label>
            <input id="search" name="search" value="{{ $search }}" placeholder="Search number, supplier, or SRF" class="h-8 w-72 rounded-sm border border-[#E5E7EB] px-2 text-[12px]">
        </form>
        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-180 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500">
                    <tr>
                        <th class="px-3 py-2">PO number</th>
                        <th class="px-3 py-2">Supplier</th>
                        <th class="px-3 py-2">SRF</th>
                        <th class="px-3 py-2">Order date</th>
                        <th class="px-3 py-2 text-right">Total</th>
                        <th class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($orders as $order)
                        <tr>
                            <td class="px-3 py-3"><a class="font-medium text-[#2563EB] hover:underline" href="{{ route('admin.procurement.purchase-orders.show', $order) }}">{{ $order->number }}</a></td>
                            <td class="px-3 py-3">{{ $order->supplier_name }}</td>
                            <td class="px-3 py-3">{{ $order->srf_number ?: $order->purchaseRequest?->srf_number ?: '—' }}</td>
                            <td class="px-3 py-3">{{ $order->order_date?->format('Y-m-d') ?: '—' }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($order->totalAmount(), 2) }}</td>
                            <td class="px-3 py-3">@include('admin.procurement._status', ['status' => $order->status])</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No purchase orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if ($orders->hasPages())
                <div class="border-t border-[#E5E7EB] px-3 py-2">{{ $orders->links() }}</div>
            @endif
        </div>
    </div>
@endsection
