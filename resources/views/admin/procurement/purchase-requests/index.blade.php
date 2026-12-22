@extends('layouts.operations-dashboard')

@section('title', 'Purchase Requests')
@section('breadcrumb', 'Purchase Requests')

@section('content')
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <h1 class="text-[20px] font-semibold text-slate-900">Purchase Requests</h1>
                <p class="mt-1 text-[12px] text-slate-500">Internal requests to buy materials. Approve one before turning it into a purchase order.</p>
            </div>
            <a href="{{ route('admin.procurement.purchase-requests.create') }}" data-rbac-module="purchase_requests" data-rbac-action="create" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700">New Purchase Request</a>
        </div>
        <form method="GET">
            <label for="search" class="sr-only">Search</label>
            <input id="search" name="search" value="{{ $search }}" placeholder="Search number, purpose, or SRF" class="h-8 w-72 rounded-sm border border-[#E5E7EB] px-2 text-[12px]">
        </form>
        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-160 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500">
                    <tr><th class="px-3 py-2">Number</th><th class="px-3 py-2">Purpose</th><th class="px-3 py-2">Lines</th><th class="px-3 py-2">SRF</th><th class="px-3 py-2">Status</th></tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($requests as $request)
                        <tr>
                            <td class="px-3 py-3"><a class="font-medium text-[#2563EB] hover:underline" href="{{ route('admin.procurement.purchase-requests.show', $request) }}">{{ $request->number }}</a></td>
                            <td class="px-3 py-3">{{ $request->purpose }}</td>
                            <td class="px-3 py-3">{{ $request->lines_count }}</td>
                            <td class="px-3 py-3">{{ $request->srf_number ?: '—' }}</td>
                            <td class="px-3 py-3">@include('admin.procurement._status', ['status' => $request->status])</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-8 text-center text-slate-500">No purchase requests yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if ($requests->hasPages())
                <div class="border-t border-[#E5E7EB] px-3 py-2">{{ $requests->links() }}</div>
            @endif
        </div>
    </div>
@endsection
