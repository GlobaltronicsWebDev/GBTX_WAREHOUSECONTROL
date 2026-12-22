@extends('layouts.operations-dashboard')

@section('title', 'Reports')
@section('breadcrumb', 'Reports')

@section('content')
    @php($permissions = app(\App\Support\RbacPermissionService::class))
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <section class="-mx-3 flex items-center gap-2 border-y border-[#E5E7EB] px-3 py-2.5 text-[10px] uppercase tracking-wide text-slate-500 sm:-mx-5 sm:px-5" aria-label="Report date and time">
            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="1"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/>
            </svg>
            <time id="dashboardDate" class="whitespace-nowrap">Loading date</time>
            <span class="text-slate-300">|</span>
            <time id="dashboardClock" class="tabular-nums whitespace-nowrap font-mono text-[11px] font-medium text-slate-700">--:--:--</time>
        </section>

        <section class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-4" aria-label="Available reports">
            @if (config('audit.enabled') && $permissions->can(Auth::user(), 'settings_users_roles', 'view'))
                <article class="flex min-h-32 flex-col border border-[#E5E7EB] bg-white p-4">
                    <h2 class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Audit Log</h2>
                    <p class="mt-2 text-[11px] text-slate-500">Recorded application changes; sensitive values are redacted.</p>
                    <a href="{{ route('admin.reports.audit') }}" class="mt-auto pt-4 text-[10px] font-medium text-[#2563EB] hover:underline">View Audit Log</a>
                </article>
            @endif
            <article class="flex min-h-32 flex-col border border-[#E5E7EB] bg-white p-4">
                <h1 class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Stock Movement Reports</h1>
                <p class="mt-2 font-mono text-[25px] font-semibold leading-7 tabular-nums text-slate-800">{{ number_format($stockTransactionCount) }}</p>
                <div class="mt-auto flex items-center justify-between gap-2 pt-4">
                    <span class="text-[10px] text-slate-500">Stock In and Stock Out records</span>
                    <span class="flex gap-2 text-[10px]">
                        <a href="{{ route('admin.stock-in.index') }}" class="font-medium text-[#2563EB] hover:underline">Stock In</a>
                        <a href="{{ route('admin.stock-out.index') }}" class="font-medium text-[#2563EB] hover:underline">Stock Out</a>
                    </span>
                </div>
            </article>
            <article class="flex min-h-32 flex-col border border-[#E5E7EB] bg-white p-4">
                <h2 class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Transaction Listing Reports</h2>
                <p data-report-count="{{ $srfCount }}" class="mt-2 font-mono text-[25px] font-semibold leading-7 tabular-nums text-slate-800">{{ number_format($srfCount) }}</p>
                <div class="mt-auto flex items-center justify-between gap-2 pt-4">
                    <span class="text-[10px] text-slate-500">Live SRF records</span>
                    <a href="{{ route('admin.reports.transactions') }}" class="text-[10px] font-medium text-[#2563EB] hover:underline">View <span aria-hidden="true">›</span></a>
                </div>
            </article>
            <article class="flex min-h-32 flex-col border border-[#E5E7EB] bg-white p-4">
                <h2 class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Inventory Stock List Reports</h2>
                <p class="mt-2 font-mono text-[25px] font-semibold leading-7 tabular-nums text-slate-800">—</p>
                <div class="mt-auto flex items-center justify-between gap-2 pt-4">
                    <span class="text-[10px] text-slate-500">Inventory stock-list reporting is not available</span>
                    <span class="text-[10px] text-slate-400">Unavailable</span>
                </div>
            </article>
            <article class="flex min-h-32 flex-col border border-[#E5E7EB] bg-white p-4">
                <h2 class="text-[11px] font-medium uppercase tracking-wide text-slate-500">Inventory Aging Reports</h2>
                <p class="mt-2 font-mono text-[25px] font-semibold leading-7 tabular-nums text-slate-800">—</p>
                <div class="mt-auto flex items-center justify-between gap-2 pt-4">
                    <span class="text-[10px] text-slate-500">Inventory aging reporting is not available</span>
                    <span class="text-[10px] text-slate-400">Unavailable</span>
                </div>
            </article>
        </section>
    </div>
@endsection
