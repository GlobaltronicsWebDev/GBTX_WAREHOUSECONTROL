@extends('layouts.operations-dashboard')

@section('title', 'Requisitions')
@section('breadcrumb', 'Requisitions')

@section('content')
    @php
        $permissions = app(\App\Support\RbacPermissionService::class);
    @endphp
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <h1 class="text-[20px] font-semibold text-slate-900">Requisitions</h1>
                <p class="mt-1 text-[12px] text-slate-500">Stock requisition forms filed in this warehouse. {{ $counts['all'] }} total, {{ $counts['pending'] }} pending, {{ $counts['approved'] }} approved.</p>
            </div>
            @if ($permissions->can(auth()->user(), 'requisitions_srf', 'create'))
                <a href="{{ route('admin.procurement.requisitions.create') }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700">New Requisition</a>
            @endif
        </div>
        <form method="GET" class="flex flex-wrap items-end gap-2">
            <div>
                <label for="search" class="mb-1 block text-[11px] font-medium text-slate-700">Search</label>
                <input id="search" name="search" value="{{ $search }}" class="h-8 w-56 rounded-sm border border-[#E5E7EB] px-2 text-[12px]">
            </div>
            <div>
                <label for="status" class="mb-1 block text-[11px] font-medium text-slate-700">Status</label>
                <select id="status" name="status" class="h-8 rounded-sm border border-[#E5E7EB] px-2 text-[12px]">
                    <option value="">All</option>
                    @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'declined' => 'Declined', 'on_hold' => 'On Hold'] as $value => $label)
                        <option value="{{ $value }}" @selected($status === $value)>{{ $label }} {{ $counts[$value] }}</option>
                    @endforeach
                </select>
            </div>
            <button class="h-8 rounded-sm bg-[#2563EB] px-3 text-[12px] font-medium text-white">Filter</button>
        </form>
        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-180 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500">
                    <tr>
                        <th class="px-3 py-2">SRF</th>
                        <th class="px-3 py-2">Project</th>
                        <th class="px-3 py-2">Item</th>
                        <th class="px-3 py-2 text-right">Qty</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Filed</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($groups as $srfNumber => $items)
                        @php $first = $items->first(); @endphp
                        <tr>
                            <td class="px-3 py-3 font-mono text-[11px]"><a class="font-medium text-[#2563EB] hover:underline" href="{{ route('admin.procurement.requisitions.show', ['srfNumber' => $srfNumber]) }}">{{ $srfNumber }}</a></td>
                            <td class="px-3 py-3">{{ $first->client ?: $first->project_name }}</td>
                            <td class="px-3 py-3">{{ $first->item_model }}@if ($items->count() > 1)<span class="text-slate-400"> +{{ $items->count() - 1 }} more</span>@endif</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($items->sum('quantity')) }} {{ $first->uom ?: 'PCS' }}</td>
                            <td class="px-3 py-3">@include('admin.procurement._status', ['status' => $first->status])</td>
                            <td class="px-3 py-3">{{ $first->requisition_date?->format('Y-m-d') ?? $first->created_at?->format('Y-m-d') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No requisitions matched this filter.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
