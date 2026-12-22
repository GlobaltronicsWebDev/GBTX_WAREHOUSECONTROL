@extends('layouts.operations-dashboard')

@section('title', match ($section) {
    'customs' => 'Customs Clearance',
    'costing' => 'Landed Costing',
    'brokerage' => 'Brokerage & Duties',
    default => 'Import Shipments',
})
@section('breadcrumb', 'Importation')

@section('content')
    @php
        $permissions = app(\App\Support\RbacPermissionService::class);
        $user = Auth::user();
        $sectionTitles = [
            'shipments' => 'Shipments & Bills of Lading',
            'customs' => 'Customs Clearance',
            'costing' => 'Landed Costing',
            'brokerage' => 'Brokerage & Duties',
        ];
    @endphp
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <h1 class="text-[20px] font-semibold text-slate-900">{{ $sectionTitles[$section] }}</h1>
                <p class="mt-1 text-[12px] text-slate-500">Track shipment documents, customs progress, and PHP landed costs before receiving into inventory.</p>
            </div>
            @if ($permissions->can($user, 'import_shipments', 'create'))
                <a href="{{ route('admin.import-shipments.create') }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700">New Import Entry</a>
            @endif
        </div>

        @if (session('status'))
            <div role="status" class="border border-emerald-200 bg-emerald-50 px-3 py-2 text-[12px] text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="GET" class="flex flex-wrap gap-2">
            @if ($section !== 'shipments')
                <input type="hidden" name="section" value="{{ $section }}">
            @endif
            <label for="import-search" class="sr-only">Search import shipments</label>
            <input id="import-search" name="search" value="{{ $search }}" placeholder="Search reference, supplier, BL, invoice, or project" class="min-w-52 flex-1 rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
            <label for="import-status" class="sr-only">Filter by shipment status</label>
            <select id="import-status" name="status" class="rounded-sm border border-[#E5E7EB] bg-white px-3 py-2 text-[12px]">
                <option value="">All statuses</option>
                @foreach (['draft', 'in_transit', 'arrived', 'customs_clearance', 'cleared', 'received'] as $shipmentStatus)
                    <option value="{{ $shipmentStatus }}" @selected($status === $shipmentStatus)>{{ str_replace('_', ' ', ucfirst($shipmentStatus)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] text-slate-700 hover:bg-[#F8F9FA]">Filter</button>
        </form>

        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-220 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500">
                    <tr>
                        <th class="px-3 py-2">Import reference</th>
                        <th class="px-3 py-2">Supplier / project</th>
                        <th class="px-3 py-2">Bill of lading</th>
                        <th class="px-3 py-2">ETA / arrival</th>
                        <th class="px-3 py-2 text-right">Lines</th>
                        <th class="px-3 py-2 text-right">Additional costs (PHP)</th>
                        <th class="px-3 py-2">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($shipments as $shipment)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-3"><a href="{{ route('admin.import-shipments.show', $shipment) }}" class="font-mono font-medium text-[#2563EB] hover:underline">{{ $shipment->reference_number }}</a></td>
                            <td class="px-3 py-3">{{ $shipment->supplier_name }}<span class="mt-0.5 block text-[11px] text-slate-500">{{ $shipment->project?->code ? $shipment->project->code.' — ' : '' }}{{ $shipment->project?->name ?: 'Unassigned project' }}</span></td>
                            <td class="px-3 py-3">{{ $shipment->bill_of_lading ?: '—' }}</td>
                            <td class="px-3 py-3">{{ $shipment->arrival_date?->format('Y-m-d') ?: $shipment->eta?->format('Y-m-d') ?: '—' }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($shipment->lines_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $shipment->costs_sum_amount_php, 2) }}</td>
                            <td class="px-3 py-3">{{ str_replace('_', ' ', ucfirst($shipment->status)) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-3 py-8 text-center text-slate-500">No import shipments match these filters.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if ($shipments->hasPages())
                <div class="border-t border-[#E5E7EB] px-3 py-2">{{ $shipments->links() }}</div>
            @endif
        </div>
    </div>
@endsection
