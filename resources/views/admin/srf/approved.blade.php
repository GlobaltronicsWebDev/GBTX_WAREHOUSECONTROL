@extends('layouts.operations-dashboard')

@section('title', 'Approved SRF Summary')
@section('breadcrumb', 'Approved SRFs')

@section('content')
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <section class="flex flex-col gap-3 border-b border-[#E5E7EB] pb-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-sm bg-[#2563EB] text-white" aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16.5 9"/>
                    </svg>
                </span>
                <div>
                    <h1 class="text-[20px] font-semibold leading-6 tracking-tight text-slate-900">Approved SRF Summary</h1>
                    <p class="mt-1 max-w-3xl text-[12px] leading-5 text-slate-500">Review verified Stock Requisition Forms cleared by warehouse management.</p>
                </div>
            </div>
            <div class="flex w-full items-center justify-end gap-2 sm:w-auto">
                @if (Auth::user()->email === 'ariel.moro@globaltronics.net')
                    <button type="button" onclick="openSrfFromNavigation(this)" data-srf-create-url="{{ route('admin.dashboard', ['open_srf' => 1]) }}" class="inline-flex h-8 w-fit shrink-0 items-center gap-2 bg-[#2563EB] px-3 text-[11px] font-medium text-white hover:bg-blue-700">
                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" d="M12 5v14M5 12h14"/>
                        </svg>
                        Create SRF
                    </button>
                @endif
                <a href="{{ route('admin.dashboard') }}" class="inline-flex h-8 w-fit shrink-0 items-center gap-2 border border-[#E5E7EB] bg-[#F8F9FA] px-3 text-[11px] font-medium text-slate-600 hover:bg-[#EAECEF] hover:text-slate-900">
                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10 19 3 12l7-7M3 12h18"/>
                    </svg>
                    Dashboard
                </a>
            </div>
        </section>

        <section class="grid grid-cols-1 gap-2.5 sm:grid-cols-3" aria-label="Approved SRF metrics">
            <article class="border border-[#E5E7EB] bg-white px-3 py-2.5">
                <p class="text-[11px] font-medium text-slate-500">Approved SRFs</p>
                <div class="mt-1 flex items-end justify-between gap-2">
                    <p class="tabular-nums text-[22px] font-semibold leading-6">{{ number_format($totalApprovedCount) }}</p>
                    <span class="text-[10px] text-emerald-600">Verified</span>
                </div>
                <p class="mt-1 text-[10px] text-slate-500">Requisitions cleared for release</p>
            </article>
            <article class="border border-[#E5E7EB] bg-white px-3 py-2.5">
                <p class="text-[11px] font-medium text-slate-500">Units Released</p>
                <div class="mt-1 flex items-end justify-between gap-2">
                    <p class="tabular-nums text-[22px] font-semibold leading-6">{{ number_format($totalApprovedUnits) }}</p>
                    <span class="text-[10px] text-[#2563EB]">Items</span>
                </div>
                <p class="mt-1 text-[10px] text-slate-500">Total quantity across approved SRFs</p>
            </article>
            <article class="border border-[#E5E7EB] bg-white px-3 py-2.5">
                <p class="text-[11px] font-medium text-slate-500">Ledger Results</p>
                <div class="mt-1 flex items-end justify-between gap-2">
                    <p class="tabular-nums text-[22px] font-semibold leading-6">{{ number_format($groupedApproved->count()) }}</p>
                    <span class="text-[10px] text-slate-400">{{ $search ? 'Filtered' : 'All records' }}</span>
                </div>
                <p class="mt-1 text-[10px] text-slate-500">Grouped requisitions in this view</p>
            </article>
        </section>

        <section class="border border-[#E5E7EB] bg-white" aria-labelledby="approvedSrfHeading">
            <div class="flex flex-col gap-2 border-b border-[#E5E7EB] px-3 py-2.5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 id="approvedSrfHeading" class="text-[13px] font-semibold text-slate-800">Approved Requisitions Ledger</h2>
                    <p class="text-[10px] text-slate-500">Official verified records, grouped by SRF number.</p>
                </div>
                <span class="w-fit border border-[#E5E7EB] bg-[#F8F9FA] px-1.5 py-0.5 text-[9px] uppercase tracking-wide text-slate-500">{{ $groupedApproved->count() }} requisitions</span>
            </div>

            <form method="GET" action="{{ route('admin.srf.approved') }}" class="flex flex-col gap-2 border-b border-[#E5E7EB] bg-[#F8F9FA] px-3 py-2.5 sm:flex-row">
                <label for="srf-search" class="sr-only">Search approved SRFs</label>
                <div class="relative min-w-0 flex-1">
                    <svg class="pointer-events-none absolute left-2.5 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m16 16 4 4"/>
                    </svg>
                    <input id="srf-search" type="search" name="search" value="{{ $search ?? '' }}" placeholder="Search SRF, SSO, client, PO, verifier or item..." class="h-8 w-full border border-[#E5E7EB] bg-white pl-8 pr-3 text-[11px] text-slate-700 outline-none placeholder:text-slate-400 focus:border-[#2563EB] focus:ring-1 focus:ring-[#2563EB]/20">
                </div>
                <div class="flex gap-2">
                    <button type="submit" class="inline-flex h-8 items-center justify-center bg-[#2563EB] px-3 text-[11px] font-medium text-white hover:bg-blue-700">Filter ledger</button>
                    @if ($search)
                        <a href="{{ route('admin.srf.approved') }}" class="inline-flex h-8 items-center justify-center border border-[#E5E7EB] bg-white px-3 text-[11px] font-medium text-slate-600 hover:bg-[#EAECEF]">Clear</a>
                    @endif
                </div>
            </form>

            <div class="overflow-x-auto">
                <table class="w-full min-w-275 border-collapse text-left text-[11px]">
                    <thead class="h-8 border-b border-[#E5E7EB] bg-[#F8F9FA] text-[10px] font-medium text-slate-500">
                        <tr>
                            <th class="px-3">SRF / SSO</th>
                            <th class="px-2">Client / Project</th>
                            <th class="px-2">PO / Dates</th>
                            <th class="min-w-64 px-2">Items &amp; Quantity</th>
                            <th class="min-w-48 px-2">Remarks</th>
                            <th class="min-w-40 px-2">Prepared / Verified By</th>
                            <th class="px-2">Status</th>
                            <th class="min-w-28 px-3 text-right">Document</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#E5E7EB]">
                        @forelse ($groupedApproved as $items)
                            @php
                                $first = $items->first();
                            @endphp
                            <tr class="align-top text-slate-700 hover:bg-[#F8F9FA]">
                                <td class="whitespace-nowrap px-3 py-3">
                                    <a href="{{ route('admin.srf.pdf', urlencode($first->srf_number)) }}" target="_blank" class="inline-flex items-center gap-1 font-mono text-[10px] font-medium text-[#2563EB] hover:underline" title="Open {{ $first->srf_number }} PDF">
                                        {{ $first->srf_number }}
                                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linecap="round" d="M14 4h6v6M20 4 10 14"/><path stroke-linejoin="round" d="M20 14v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V5a1 1 0 0 1 1-1h5"/></svg>
                                    </a>
                                    <span class="mt-1 block font-mono text-[10px] text-slate-500">{{ $first->sso_number }}</span>
                                    @if ($items->count() > 1)
                                        <span class="mt-1 block text-[9px] text-slate-400">{{ $items->count() }} combined items</span>
                                    @endif
                                </td>
                                <td class="max-w-48 px-2 py-3">
                                    <span class="block truncate font-medium text-slate-800" title="{{ $first->client ?? $first->project_name }}">{{ $first->client ?? $first->project_name }}</span>
                                    @if ($first->client && $first->project_name && $first->client !== $first->project_name)
                                        <span class="mt-0.5 block truncate text-[10px] text-slate-500" title="{{ $first->project_name }}">{{ $first->project_name }}</span>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap px-2 py-3">
                                    <span class="block font-mono text-[10px] text-slate-700">{{ $first->po_number ?: 'No PO' }}</span>
                                    <span class="mt-1 block text-[10px] text-slate-500">Filed {{ $first->requisition_date?->format('M d, Y') ?? $first->created_at->format('M d, Y') }}</span>
                                    @if ($first->date_needed)
                                        <span class="block text-[10px] text-amber-700">Needed {{ $first->date_needed->format('M d, Y') }}</span>
                                    @endif
                                </td>
                                <td class="px-2 py-3">
                                    <div class="divide-y divide-[#E5E7EB]">
                                        @foreach ($items as $item)
                                            <div class="flex gap-2 py-1.5 first:pt-0 last:pb-0">
                                                <span class="shrink-0 border border-[#E5E7EB] bg-white px-1.5 py-0.5 font-mono text-[10px] tabular-nums text-slate-700">{{ number_format($item->quantity) }} {{ $item->uom ?: 'PCS' }}</span>
                                                <div class="min-w-0">
                                                    <span class="block truncate font-medium text-slate-800" title="{{ $item->item_model ?: 'Hardware item' }}">{{ $item->item_model ?: 'Hardware item' }}</span>
                                                    @if ($item->item_manufacturer)
                                                        <span class="block truncate text-[10px] text-slate-400">{{ $item->item_manufacturer }}</span>
                                                    @endif
                                                    <span class="block text-[9px] text-slate-400">Stock: {{ str($item->stock_status ?: 'not_tracked')->replace('_', ' ')->title() }}</span>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-2 py-3">
                                    <div class="divide-y divide-[#E5E7EB]">
                                        @foreach ($items as $item)
                                            <p class="py-1.5 text-[10px] leading-4 text-slate-500 first:pt-0 last:pb-0">{{ $item->remarks ?: '—' }}</p>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="px-2 py-3">
                                    <span class="block font-medium text-slate-800">{{ $first->prepared_by ?: '—' }}</span>
                                    <span class="mt-1 block text-[10px] text-slate-400">Prepared by</span>
                                    <span class="mt-2 block font-medium text-slate-800">{{ $first->verified_by_name ?: 'Warehouse Management' }}</span>
                                    <span class="block text-[10px] text-emerald-600">{{ $first->verified_at?->format('M d, Y • h:i A') ?? 'Verified' }}</span>
                                    @if ($first->verification_notes)
                                        <span class="mt-0.5 block line-clamp-1 text-[9px] italic text-slate-400" title="{{ $first->verification_notes }}">"{{ $first->verification_notes }}"</span>
                                    @endif
                                </td>
                                <td class="px-2 py-3">
                                    <span class="inline-flex items-center gap-1 border border-emerald-200 bg-emerald-50 px-1.5 py-0.5 text-[9px] font-medium uppercase tracking-wide text-emerald-700">
                                        <span class="h-1.5 w-1.5 bg-emerald-500"></span>
                                        Approved
                                    </span>
                                </td>
                                <td class="px-3 py-3 text-right">
                                    <a href="{{ route('admin.srf.pdf', urlencode($first->srf_number)) }}" target="_blank" class="inline-flex h-7 items-center justify-center gap-1.5 border border-[#E5E7EB] bg-white px-2 text-[10px] font-medium text-slate-600 hover:border-slate-300 hover:bg-[#F8F9FA] hover:text-slate-900" title="Download and print official SRF PDF">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path stroke-linejoin="round" d="M6 3h8l4 4v14H6zM14 3v5h5M9 12h6M9 16h6"/></svg>
                                        PDF
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-3 py-12 text-center">
                                    <div class="mx-auto flex max-w-sm flex-col items-center">
                                        <span class="flex h-9 w-9 items-center justify-center border border-[#E5E7EB] bg-[#F8F9FA] text-slate-400">
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="m8 12 2.5 2.5L16.5 9"/></svg>
                                        </span>
                                        <p class="mt-2 text-[12px] font-medium text-slate-700">No approved SRFs found</p>
                                        <p class="mt-1 text-[10px] text-slate-500">
                                            @if ($search)
                                                No verified requisitions matched "{{ $search }}".
                                            @else
                                                Verified SRFs will appear here after warehouse approval.
                                            @endif
                                        </p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="border-t border-[#E5E7EB] px-3 py-2 text-[10px] text-slate-400">SRF records are loaded from the application database. Download the official PDF for the complete signatory document.</div>
        </section>
    </div>
@endsection
