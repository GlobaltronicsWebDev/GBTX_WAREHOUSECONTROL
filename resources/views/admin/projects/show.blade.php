@extends('layouts.operations-dashboard')

@section('title', $project->code)
@section('breadcrumb', 'Projects / '.$project->code)

@section('content')
    @php($permissions = app(\App\Support\RbacPermissionService::class))
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <p class="font-mono text-[11px] text-slate-500">{{ $project->code }} · {{ str_replace('_', ' ', ucfirst($project->status)) }}</p>
                <h1 class="mt-1 text-[20px] font-semibold text-slate-900">{{ $project->name }}</h1>
                <p class="mt-1 text-[12px] text-slate-500">{{ $project->client ?: 'No client recorded' }}</p>
            </div>
            @if ($permissions->can(Auth::user(), 'projects', 'edit'))
                <a href="{{ route('admin.projects.edit', $project) }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] font-medium text-slate-700 hover:bg-[#F8F9FA]">Edit Project</a>
            @endif
        </div>
        @if (session('status'))
            <div role="status" class="border border-emerald-200 bg-emerald-50 px-3 py-2 text-[12px] text-emerald-800">{{ session('status') }}</div>
        @endif

        <section class="grid gap-3 sm:grid-cols-3">
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Start date</p><p class="mt-1 text-[13px]">{{ $project->start_date?->format('Y-m-d') ?: '—' }}</p></article>
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Target date</p><p class="mt-1 text-[13px]">{{ $project->target_date?->format('Y-m-d') ?: '—' }}</p></article>
            <article class="border border-[#E5E7EB] bg-white p-3"><p class="text-[10px] uppercase text-slate-500">Linked records</p><p class="mt-1 text-[13px]">{{ number_format($srfCount) }} SRFs · {{ number_format($shipmentCount) }} import shipments</p></article>
        </section>
        @if ($project->notes)
            <section class="border border-[#E5E7EB] bg-white p-3"><h2 class="text-[12px] font-semibold">Notes</h2><p class="mt-2 whitespace-pre-wrap text-[12px] text-slate-600">{{ $project->notes }}</p></section>
        @endif

        <section class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <div class="flex items-center justify-between border-b border-[#E5E7EB] px-3 py-2">
                <h2 class="text-[13px] font-semibold">Import Shipments</h2>
                @if ($permissions->can(Auth::user(), 'import_shipments', 'create'))
                    <a href="{{ route('admin.import-shipments.create', ['project_id' => $project->id]) }}" class="text-[11px] font-medium text-[#2563EB] hover:underline">Create import</a>
                @endif
            </div>
            <table class="w-full min-w-150 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500"><tr><th class="px-3 py-2">Reference</th><th class="px-3 py-2">Supplier</th><th class="px-3 py-2">BL</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Lines</th></tr></thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($shipments as $shipment)
                        <tr><td class="px-3 py-2"><a href="{{ route('admin.import-shipments.show', $shipment) }}" class="font-medium text-[#2563EB] hover:underline">{{ $shipment->reference_number }}</a></td><td class="px-3 py-2">{{ $shipment->supplier_name }}</td><td class="px-3 py-2">{{ $shipment->bill_of_lading ?: '—' }}</td><td class="px-3 py-2">{{ str_replace('_', ' ', ucfirst($shipment->status)) }}</td><td class="px-3 py-2">{{ $shipment->lines_count }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">No import shipments are linked to this project.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>

        <section class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <div class="border-b border-[#E5E7EB] px-3 py-2"><h2 class="text-[13px] font-semibold">Stock Requisitions</h2></div>
            <table class="w-full min-w-150 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500"><tr><th class="px-3 py-2">SRF</th><th class="px-3 py-2">Item</th><th class="px-3 py-2">Quantity</th><th class="px-3 py-2">Status</th></tr></thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($requisitions as $requisition)
                        <tr><td class="px-3 py-2">{{ $requisition->srf_number }}</td><td class="px-3 py-2">{{ $requisition->item_model }}</td><td class="px-3 py-2">{{ number_format($requisition->quantity) }} {{ $requisition->uom }}</td><td class="px-3 py-2">{{ str_replace('_', ' ', ucfirst($requisition->status)) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">No SRFs are linked to this project.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </section>
    </div>
@endsection
