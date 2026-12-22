@extends('layouts.operations-dashboard')

@section('title', 'Operations Overview')

@section('content')
    @php
        $user = Auth::user();
        $permissions = app(\App\Support\RbacPermissionService::class);
        $firstName = explode(' ', trim($user->name), 2)[0] ?: $user->name;
        $greeting = now()->hour < 12 ? 'Good Day' : 'Good Afternoon';
        $canReviewSrf = $permissions->can($user, 'requisitions_srf', 'create');
        $canApproveSrf = $permissions->can($user, 'approved_srfs', 'edit')
            || $permissions->can($user, 'approved_srfs', 'approve');
        $pendingApprovalCount = $canApproveSrf
            ? $srfPendingCount
            : $userSrfPendingCount;
        $visibleSrfCount = $canApproveSrf
            ? $srfTotalCount
            : $userSrfCount;
        $recentSrfStatusCounts = [
            'all' => $groupedSrfRequisitions->count(),
            'approved' => $groupedSrfRequisitions->filter(fn ($items) => in_array($items->first()?->status, ['approved', 'completed', 'verified']))->count(),
            'declined' => $groupedSrfRequisitions->filter(fn ($items) => in_array($items->first()?->status, ['declined', 'rejected']))->count(),
            'pending' => $groupedSrfRequisitions->filter(fn ($items) => in_array($items->first()?->status, ['pending', 'for_approval']))->count(),
            'on_hold' => $groupedSrfRequisitions->filter(fn ($items) => $items->first()?->status === 'on_hold')->count(),
        ];
    @endphp

    <div class="space-y-4 px-3 py-4 sm:px-5">
        <section class="flex flex-col gap-3 border-b border-[#E5E7EB] pb-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-3">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-sm bg-[#2563EB] text-white" aria-hidden="true">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7">
                        <path stroke-linejoin="round" d="M4 19V5m0 14h17"/><path stroke-linejoin="round" d="m7 15 4-4 3 2 6-7"/>
                    </svg>
                </span>
                <div>
                    <h1 id="dashboardGreeting" data-first-name="{{ $firstName }}" class="text-[20px] font-semibold leading-6 tracking-tight text-slate-900">{{ $greeting }} {{ $firstName }}!</h1>
                    <p class="mt-1 max-w-3xl text-[12px] leading-5 text-slate-500">Track, manage and keep your transactions organized.</p>
                </div>
            </div>
            <span class="inline-flex w-fit shrink-0 items-center border border-[#E5E7EB] bg-[#F8F9FA] px-2 py-1 text-[10px] font-medium uppercase tracking-wide text-slate-500">ERP preview · Connected records only</span>
        </section>

        <section class="-mx-3 flex flex-col gap-3 border-y border-[#E5E7EB] px-3 py-2.5 sm:-mx-5 sm:px-5 xl:flex-row xl:items-center xl:justify-between" aria-label="Operational actions and telemetry">
            <div class="flex shrink-0 items-center gap-2 text-[10px] uppercase tracking-wide text-slate-500">
                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                    <rect x="3" y="5" width="18" height="16" rx="1"/><path stroke-linecap="round" d="M16 3v4M8 3v4M3 10h18"/>
                </svg>
                <time id="dashboardDate" class="whitespace-nowrap">Loading date</time>
                <span class="text-slate-300">|</span>
                <time id="dashboardClock" class="tabular-nums whitespace-nowrap font-mono text-[11px] font-medium text-slate-700">--:--:--</time>
            </div>

            <div class="flex min-w-0 items-center gap-2 overflow-x-auto pb-1 xl:justify-end xl:pb-0" aria-label="Quick actions">
                <a href="{{ route('admin.inventory.create') }}" data-rbac-module="item_entry" data-rbac-action="create" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-[#2563EB] hover:text-blue-700">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linejoin="round" d="M4 4h16v16H4zM8 8h8M8 12h8M8 16h4"/></svg>
                    <span>Item Entry</span>
                </a>
                <a href="{{ route('admin.stock-in.index') }}" data-rbac-module="stock_in" data-rbac-action="create" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 3v14m-5-5 5 5 5-5M4 20h16"/></svg>
                    <span>Stock In</span>
                </a>
                <a href="{{ route('admin.stock-out.index') }}" data-rbac-module="stock_out" data-rbac-action="create" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 21V7m5 5-5-5-5 5M4 4h16"/></svg>
                    <span>Stock Out</span>
                </a>
                <a href="{{ route('admin.import-shipments.create') }}" data-rbac-module="import_shipments" data-rbac-action="create" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linejoin="round" d="M3 8h18v12H3zM5 8l2-4h10l2 4M12 4v10m-4-4 4 4 4-4"/></svg>
                    <span>Import Entry</span>
                </a>
                <a href="{{ route('admin.projects.index') }}" data-rbac-module="projects" data-rbac-action="view" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linejoin="round" d="M3 6h18v14H3zM7 6V4h10v2M7 10h10M7 14h6"/></svg>
                    <span>Projects</span>
                </a>
                <a href="{{ route('admin.srf.approved') }}" data-rbac-module="approved_srfs" data-rbac-action="view" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16.5 9"/></svg>
                    <span>Approvals</span>
                </a>
                <a href="{{ route('admin.procurement.requisitions.index') }}" data-rbac-module="requisitions_srf" data-rbac-action="create" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14m-7-7h14"/></svg>
                    <span>Requisitions</span>
                </a>
                <a href="{{ route('admin.procurement.purchase-orders.index') }}" data-rbac-module="purchase_orders" data-rbac-action="view" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linejoin="round" d="M3 7h18v13H3zM7 7V4h10v3M7 12h10M7 16h6"/></svg>
                    <span>Purchases</span>
                </a>
                <a href="{{ route('admin.procurement.payment-requests.index') }}" data-rbac-module="payment_requests" data-rbac-action="view" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="1"/><path stroke-linecap="round" d="M3 10h18M7 15h4"/></svg>
                    <span>Payments</span>
                </a>
                <a href="{{ route('admin.reports.index') }}" data-rbac-module="reports" data-rbac-action="view" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linejoin="round" d="M4 19V5m0 14h17"/><path stroke-linejoin="round" d="m7 15 4-4 3 2 6-7"/></svg>
                    <span>Reports</span>
                </a>
                @if (app(\App\Support\RbacPermissionService::class)->can($user, 'settings_users_roles', 'view'))
                    <a href="{{ route('admin.settings.rbac') }}" data-rbac-module="settings_users_roles" data-rbac-action="view" class="flex h-12 w-14.5 shrink-0 flex-col items-center justify-center gap-1 text-[10px] leading-none text-slate-600 hover:text-[#2563EB]">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="m19.4 15 .1.1 1 1.7-1.6 2.8-2-.5a8 8 0 0 1-1.5.9l-.4 2h-3.2l-.4-2a8 8 0 0 1-1.5-.9l-2 .5-1.6-2.8 1-1.7a8 8 0 0 1 0-1.8l-1-1.7 1.6-2.8 2 .5a8 8 0 0 1 1.5-.9l.4-2h3.2l.4 2a8 8 0 0 1 1.5.9l2-.5 1.6 2.8-1 1.7a8 8 0 0 1 0 1.8Z"/></svg>
                        <span>Settings</span>
                    </a>
                @endif

            </div>
        </section>

        <section class="grid grid-cols-2 gap-2.5 lg:grid-cols-4" aria-label="Operational metrics">
            <article class="min-w-0 border border-[#E5E7EB] bg-white px-3 py-2.5">
                <p class="text-[11px] font-medium text-slate-500">Pending Approvals</p>
                <div class="mt-1 flex items-end justify-between gap-2">
                    <p class="tabular-nums text-[22px] font-semibold leading-6">{{ number_format($pendingApprovalCount) }}</p>
                    <span class="text-[10px] text-slate-400">Live SRFs</span>
                </div>
                <p class="mt-1 truncate text-[10px] text-slate-500">Awaiting a warehouse decision</p>
            </article>
            <article class="min-w-0 border border-[#E5E7EB] bg-white px-3 py-2.5">
                <p class="text-[11px] font-medium text-slate-500">Low Stock SKUs</p>
                <div class="mt-1 flex items-end justify-between gap-2">
                    <p class="tabular-nums text-[22px] font-semibold leading-6">—</p>
                    <span class="text-[10px] text-slate-400">Unavailable</span>
                </div>
                <p class="mt-1 truncate text-[10px] text-slate-500">Reorder thresholds are not configured</p>
            </article>
            <article class="min-w-0 border border-[#E5E7EB] bg-white px-3 py-2.5">
                <p class="text-[11px] font-medium text-slate-500">Active Import Shipments</p>
                <div class="mt-1 flex items-end justify-between gap-2">
                    <p class="tabular-nums text-[22px] font-semibold leading-6">{{ number_format($activeImportShipmentCount) }}</p>
                    <span class="text-[10px] text-slate-400">In progress</span>
                </div>
                <p class="mt-1 truncate text-[10px] text-slate-500">Transit, arrival, or customs clearance</p>
            </article>
            <article class="min-w-0 border border-[#E5E7EB] bg-white px-3 py-2.5">
                <p class="text-[11px] font-medium text-slate-500">Today’s Dispatches</p>
                <div class="mt-1 flex items-end justify-between gap-2">
                    <p class="tabular-nums text-[22px] font-semibold leading-6">{{ number_format($todayDispatchCount) }}</p>
                    <span class="text-[10px] text-slate-400">Stock-out records</span>
                </div>
                <p class="mt-1 truncate text-[10px] text-slate-500">Recorded for today</p>
            </article>
        </section>

        <section class="min-w-0">
            <section class="min-w-0 border border-[#E5E7EB] bg-white" aria-labelledby="transactionsHeading">
                <div class="flex flex-col gap-2 border-b border-[#E5E7EB] px-3 py-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 id="transactionsHeading" class="text-[13px] font-semibold text-slate-800">Recent SRF Transactions</h2>
                        <p class="text-[10px] text-slate-500">Showing current Stock Requisition Forms from the application database.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-1" aria-label="Filter SRF transactions by status">
                        @foreach (['all' => 'All', 'approved' => 'Approved', 'declined' => 'Declined', 'pending' => 'Pending', 'on_hold' => 'On Hold'] as $filter => $label)
                            <button type="button" data-srf-filter="{{ $filter }}" aria-pressed="{{ $filter === 'all' ? 'true' : 'false' }}" class="border border-[#E5E7EB] px-2 py-1 text-[9px] font-medium {{ $filter === 'all' ? 'bg-[#EAECEF] text-slate-900' : 'bg-white text-slate-500 hover:bg-[#F8F9FA]' }}">
                                {{ $label }} {{ $recentSrfStatusCounts[$filter] }}
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table id="transactionsTable" class="w-full min-w-222.5 border-collapse text-left text-[11px]">
                        <thead class="h-8 border-b border-[#E5E7EB] bg-[#F8F9FA] text-[10px] font-medium text-slate-500">
                            <tr>
                                <th class="w-8 px-3"><input type="checkbox" aria-label="Select all rows" class="h-3.5 w-3.5 accent-[#2563EB]"></th>
                                <th class="px-2"><button type="button" data-sort-key="sortRef" class="flex items-center gap-1">Ref ID <span aria-hidden="true">↕</span></button></th>
                                <th class="px-2"><button type="button" data-sort-key="sortModule" class="flex items-center gap-1">Module <span aria-hidden="true">↕</span></button></th>
                                <th class="px-2"><button type="button" data-sort-key="sortProject" class="flex items-center gap-1">Project / BL <span aria-hidden="true">↕</span></button></th>
                                <th class="px-2"><button type="button" data-sort-key="sortItem" class="flex items-center gap-1">Item / Description <span aria-hidden="true">↕</span></button></th>
                                <th class="px-2 text-right"><button type="button" data-sort-key="sortQty" class="ml-auto flex items-center gap-1">Qty <span aria-hidden="true">↕</span></button></th>
                                <th class="px-2"><button type="button" data-sort-key="sortStatus" class="flex items-center gap-1">Status <span aria-hidden="true">↕</span></button></th>
                                <th class="px-3"><button type="button" data-sort-key="sortTimestamp" class="flex items-center gap-1">Timestamp <span aria-hidden="true">↕</span></button></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#E5E7EB]">
                            @forelse ($groupedSrfRequisitions as $srfNumber => $items)
                                @php
                                    $first = $items->first();
                                    $statusLabel = match ($first->status) {
                                        'approved', 'completed', 'verified' => 'Approved',
                                        'on_hold' => 'On Hold',
                                        'declined', 'rejected' => 'Declined',
                                        default => 'Pending',
                                    };
                                    $statusFilter = match ($first->status) {
                                        'approved', 'completed', 'verified' => 'approved',
                                        'on_hold' => 'on_hold',
                                        'declined', 'rejected' => 'declined',
                                        default => 'pending',
                                    };
                                    $statusClasses = match ($statusFilter) {
                                        'approved' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                        'declined' => 'border-rose-200 bg-rose-50 text-rose-700',
                                        'on_hold' => 'border-amber-200 bg-amber-50 text-amber-700',
                                        default => 'border-blue-200 bg-blue-50 text-blue-700',
                                    };
                                    $timestamp = $first->created_at?->format('Y-m-d H:i:s') ?? '';
                                @endphp
                                <tr class="h-9 text-slate-700" data-srf-status="{{ $statusFilter }}" data-sort-ref="{{ $srfNumber }}" data-sort-module="SRF" data-sort-project="{{ $first->project_name }}" data-sort-item="{{ $first->item_model }}" data-sort-qty="{{ (int) $first->quantity }}" data-sort-status="{{ $statusLabel }}" data-sort-timestamp="{{ $timestamp }}">
                                    <td class="px-3"><input type="checkbox" aria-label="Select SRF {{ $srfNumber }}" class="h-3.5 w-3.5 accent-[#2563EB]"></td>
                                    <td class="whitespace-nowrap px-2 font-mono text-[10px] tabular-nums">
                                        <a href="{{ route('admin.srf.pdf', urlencode($srfNumber)) }}" target="_blank" class="font-medium text-[#2563EB] hover:underline" title="Preview SRF {{ $srfNumber }}">
                                            {{ $srfNumber }}
                                        </a>
                                    </td>
                                    <td class="px-2">SRF <span class="border border-[#E5E7EB] px-1 text-[9px] text-slate-500">LIVE</span></td>
                                    <td class="max-w-32 truncate px-2">{{ $first->client ?: $first->project_name }}</td>
                                    <td class="max-w-48 truncate px-2">{{ $first->item_model }}@if ($items->count() > 1)<span class="text-slate-400"> +{{ $items->count() - 1 }} more</span>@endif</td>
                                    <td class="whitespace-nowrap px-2 text-right tabular-nums">{{ number_format($first->quantity) }} {{ $first->uom ?: 'PCS' }}</td>
                                    <td class="px-2 py-1.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="whitespace-nowrap border px-1.5 py-0.5 text-[10px] {{ $statusClasses }}">{{ $statusLabel }}</span>
                                            @if ($canApproveSrf && in_array($first->status, ['pending', 'for_approval']))
                                                <form method="POST" action="{{ route('admin.operations.installation.srf.verify', $first) }}">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="approved">
                                                    <button type="submit" data-rbac-module="approved_srfs" data-rbac-action="edit" class="h-5 bg-emerald-600 px-1.5 text-[9px] font-medium text-white hover:bg-emerald-700">Approve</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.operations.installation.srf.verify', $first) }}">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="on_hold">
                                                    <button type="submit" data-rbac-module="approved_srfs" data-rbac-action="edit" class="h-5 border border-amber-200 bg-amber-50 px-1.5 text-[9px] font-medium text-amber-700 hover:bg-amber-100">Hold</button>
                                                </form>
                                                <form method="POST" action="{{ route('admin.operations.installation.srf.verify', $first) }}">
                                                    @csrf
                                                    <input type="hidden" name="decision" value="declined">
                                                    <button type="submit" data-rbac-module="approved_srfs" data-rbac-action="edit" class="h-5 border border-rose-200 bg-rose-50 px-1.5 text-[9px] font-medium text-rose-700 hover:bg-rose-100">Decline</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="whitespace-nowrap px-3 font-mono text-[10px] tabular-nums">{{ $first->created_at?->format('M d, H:i') ?? '—' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-3 py-6 text-center text-[11px] text-slate-500">No live SRF records are available.</td>
                                </tr>
                            @endforelse
                            <tr id="srfNoFilterResults" hidden>
                                <td colspan="8" class="px-3 py-6 text-center text-[11px] text-slate-500">No SRF records match this status.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-[#E5E7EB] px-3 py-2 text-[10px] text-slate-400">SRF, inventory, procurement, and import shipment records are loaded from the application database.</div>
            </section>

        </section>
    </div>
@endsection

@section('modals')
    @if ($canReviewSrf)
        <div id="installationSrfModal" data-modal class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-950/30 p-3" role="dialog" aria-modal="true" aria-labelledby="srfModalTitle">
            <div class="max-h-[92vh] w-full max-w-4xl overflow-y-auto border border-[#E5E7EB] bg-white">
                <div class="flex items-center justify-between border-b border-[#E5E7EB] px-4 py-3">
                    <div>
                        <h2 id="srfModalTitle" class="text-[16px] font-semibold text-slate-900">Create Stock Requisition Form</h2>
                        <p class="mt-1 text-[11px] text-slate-500">SRF saves request details only. Use Stock Out to record quantities actually released.</p>
                    </div>
                    <button type="button" onclick="closeInstallationSrfModal()" class="px-2 py-1 text-[18px] leading-none text-slate-500 hover:bg-[#F8F9FA]" aria-label="Close">×</button>
                </div>
                <form method="POST" action="{{ route('admin.operations.installation.srf') }}" class="space-y-4 p-4">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        <label class="text-[11px] font-medium text-slate-600 sm:col-span-2 lg:col-span-3">Link to project
                            <select id="srfProjectId" name="project_id" class="mt-1 h-8 w-full border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB]">
                                <option value="">No linked project</option>
                                @foreach ($projects as $project)
                                    <option value="{{ $project->id }}" data-project-name="{{ $project->name }}" data-client="{{ $project->client }}" @selected((string) old('project_id') === (string) $project->id)>{{ $project->code }} — {{ $project->name }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-[11px] font-medium text-slate-600">Project / client
                            <input name="project_name" list="srfProjectSuggestions" value="{{ old('project_name') }}" class="mt-1 h-8 w-full border border-[#E5E7EB] px-2 text-[12px] outline-none focus:border-[#2563EB]" required>
                        </label>
                        <label class="text-[11px] font-medium text-slate-600">Client
                            <input name="client" list="srfClientSuggestions" value="{{ old('client') }}" class="mt-1 h-8 w-full border border-[#E5E7EB] px-2 text-[12px] outline-none focus:border-[#2563EB]">
                        </label>
                        <datalist id="srfProjectSuggestions">
                            @foreach ($srfProjectSuggestions as $project)
                                <option value="{{ $project }}"></option>
                            @endforeach
                        </datalist>
                        <datalist id="srfClientSuggestions">
                            @foreach ($srfClientSuggestions as $client)
                                <option value="{{ $client }}"></option>
                            @endforeach
                        </datalist>
                        <label class="text-[11px] font-medium text-slate-600">PO number
                            <input name="po_number" value="{{ old('po_number') }}" class="tabular-nums mt-1 h-8 w-full border border-[#E5E7EB] px-2 text-[12px] outline-none focus:border-[#2563EB]">
                        </label>
                        <label class="text-[11px] font-medium text-slate-600">Date needed
                            <input type="date" name="date_needed" value="{{ old('date_needed') }}" class="tabular-nums mt-1 h-8 w-full border border-[#E5E7EB] px-2 text-[12px] outline-none focus:border-[#2563EB]">
                        </label>
                        <label class="text-[11px] font-medium text-slate-600">Department
                            <select id="srfDepartment" name="department" onchange="updateSrfSignatories()" class="mt-1 h-8 w-full border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB]" required>
                                @foreach (['TECHNICAL', 'IT', 'SALES', 'PURCHASING'] as $department)
                                    <option value="{{ $department }}" @selected(old('department', 'TECHNICAL') === $department)>{{ $department }}</option>
                                @endforeach
                            </select>
                        </label>
                        <label class="text-[11px] font-medium text-slate-600">Prepared by
                            <input id="srfPreparedBy" name="prepared_by" value="{{ old('prepared_by', 'Joshua Labios') }}" class="mt-1 h-8 w-full border border-[#E5E7EB] bg-[#F8F9FA] px-2 text-[12px] text-slate-700 outline-none" readonly>
                        </label>
                        <input id="srfPreApprovedBy" type="hidden" name="pre_approved_by" value="{{ old('pre_approved_by', 'Teddy Mar Bajeta') }}">
                        <input id="srfApprovedBy" type="hidden" name="approved_by" value="{{ old('approved_by', 'Macy Guido Lee') }}">
                    </div>
                    <input type="hidden" name="srf_number" value="{{ $autoSrfNumber }}">
                    <input type="hidden" name="sso_number" value="{{ $autoSsoNumber }}">
                    <div>
                        <div class="mb-2 flex items-center justify-between border-b border-[#E5E7EB] pb-2">
                            <h3 class="text-[12px] font-semibold text-slate-800">Requested items</h3>
                            <span id="srfItemCount" class="text-[10px] text-slate-500">0 items added</span>
                        </div>

                        @if ($canSearchSrfInventory)
                        <div class="mb-2 grid gap-2 sm:grid-cols-2">
                            <label class="text-[11px] font-medium text-slate-600">Warehouse for item search
                                <select id="srfWarehouse" class="mt-1 h-8 w-full border border-[#E5E7EB] bg-white px-2 text-[12px]">
                                    <option value="">Select a warehouse</option>
                                    @foreach ($srfWarehouses as $warehouse)
                                        <option value="{{ $warehouse->id }}">{{ $warehouse->name }}</option>
                                    @endforeach
                                </select>
                            </label>
                            <label class="text-[11px] font-medium text-slate-600">Search warehouse inventory
                                <input id="srfInventorySearch" type="search" maxlength="100" autocomplete="off" placeholder="Search item, model, SKU or tag" data-url="{{ route('admin.operations.installation.srf.items') }}" class="mt-1 h-8 w-full border border-[#E5E7EB] bg-white px-2 text-[12px]">
                            </label>
                            <div class="sm:col-span-2">
                                <p class="text-[11px] font-medium text-slate-600">Matching items</p>
                                <div id="srfInventoryResults" aria-label="Matching inventory items" class="mt-1 max-h-40 overflow-y-auto border border-[#E5E7EB] bg-white" hidden></div>
                            </div>
                            <p id="srfInventoryStatus" role="status" class="text-[10px] text-slate-500 sm:col-span-2">Warehouse is used for search only and is not saved with the SRF. Manual entry remains available.</p>
                        </div>
                        @endif
                        <div id="srfItemEntry" class="grid gap-2 border border-[#E5E7EB] bg-[#F8F9FA] p-2 sm:grid-cols-2 lg:grid-cols-12">
                            <input id="srfItemModel" placeholder="Model / item name" aria-label="Model or item name" class="h-8 border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB] lg:col-span-3">
                            <input id="srfItemManufacturer" placeholder="Manufacturer" aria-label="Manufacturer" class="h-8 border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB] lg:col-span-2">
                            <input id="srfItemCategory" placeholder="Category" aria-label="Item category" class="h-8 border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB] lg:col-span-2">
                            <input id="srfItemQuantity" type="number" min="1" value="1" placeholder="Qty" aria-label="Quantity" class="tabular-nums h-8 border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB] lg:col-span-1">
                            <input id="srfItemUom" value="PCS" placeholder="UOM" aria-label="Unit of measure" class="h-8 border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB] lg:col-span-1">
                            <button type="button" onclick="addSrfItem()" class="h-8 bg-[#2563EB] px-3 text-[11px] font-medium text-white hover:bg-blue-700 lg:col-span-3">Add to requested items</button>
                            <input id="srfItemDescription" placeholder="Item description" aria-label="Item description" class="h-8 border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB] sm:col-span-2 lg:col-span-7">
                            <input id="srfItemRemarks" placeholder="Remarks / purpose" aria-label="Remarks or purpose" class="h-8 border border-[#E5E7EB] bg-white px-2 text-[12px] outline-none focus:border-[#2563EB] sm:col-span-2 lg:col-span-5">
                        </div>

                        <p id="srfItemError" role="alert" class="mt-2 hidden text-[10px] font-medium text-rose-600"></p>

                        <div class="mt-2 overflow-x-auto border border-[#E5E7EB]">
                            <table class="w-full min-w-175 border-collapse text-left text-[11px]">
                                <thead class="h-8 bg-[#F8F9FA] text-[10px] font-medium text-slate-500">
                                    <tr>
                                        <th class="px-2">Item / Description</th>
                                        <th class="px-2">Manufacturer / Category</th>
                                        <th class="px-2 text-right">Qty</th>
                                        <th class="px-2">Remarks</th>
                                        <th class="w-14 px-2 text-right">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="srfItems" class="divide-y divide-[#E5E7EB]"></tbody>
                            </table>
                            <div id="srfItemsEmpty" class="border-t border-[#E5E7EB] px-3 py-6 text-center text-[11px] text-slate-400">
                                No items added yet. Enter an item above and select “Add to requested items”.
                            </div>
                        </div>
                    </div>
                    <label class="block text-[11px] font-medium text-slate-600">Notes
                        <textarea name="notes" rows="2" class="mt-1 w-full border border-[#E5E7EB] px-2 py-1 text-[12px] outline-none focus:border-[#2563EB]">{{ old('notes') }}</textarea>
                    </label>
                    <div class="flex justify-end gap-2 border-t border-[#E5E7EB] pt-3">
                        <button type="button" onclick="closeInstallationSrfModal()" class="h-8 border border-[#E5E7EB] px-3 text-[12px] text-slate-700 hover:bg-[#F8F9FA]">Cancel</button>
                        <button id="submitSrfButton" type="submit" disabled class="h-8 bg-[#2563EB] px-3 text-[12px] font-medium text-white hover:bg-blue-700 disabled:cursor-not-allowed disabled:bg-slate-300">Submit SRF</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            let srfItemIndex = 0;
            const srfSignatories = {
                TECHNICAL: {
                    preparedBy: 'Joshua Labios',
                    preApprovedBy: 'Teddy Mar Bajeta',
                    approvedBy: 'Macy Guido Lee',
                },
                IT: {
                    preparedBy: 'Stephanie Refe',
                    preApprovedBy: 'Paz Liquigan',
                    approvedBy: 'Macy Guido Lee',
                },
                SALES: {
                    preparedBy: 'Anne Libo-on',
                    preApprovedBy: 'Teddy Bajeta',
                    approvedBy: 'Macy Guido Lee',
                },
                PURCHASING: {
                    preparedBy: 'Darriane Imperial',
                    preApprovedBy: 'Teddy Bajeta',
                    approvedBy: 'Macy Guido Lee',
                },
            };

            function updateSrfSignatories() {
                const department = document.getElementById('srfDepartment').value;
                const signatories = srfSignatories[department];

                if (!signatories) {
                    return;
                }

                document.getElementById('srfPreparedBy').value = signatories.preparedBy;
                document.getElementById('srfPreApprovedBy').value = signatories.preApprovedBy;
                document.getElementById('srfApprovedBy').value = signatories.approvedBy;
            }

            updateSrfSignatories();
        </script>

        @if ($canSearchSrfInventory)
        <script>
            const srfWarehouse = document.getElementById('srfWarehouse');
            const srfInventorySearch = document.getElementById('srfInventorySearch');
            const srfInventoryResults = document.getElementById('srfInventoryResults');
            const srfInventoryStatus = document.getElementById('srfInventoryStatus');
            let srfSearchTimer;
            let srfSearchController;
            let srfSearchVersion = 0;

            function searchSrfInventory() {
                clearTimeout(srfSearchTimer);
                srfSearchController?.abort();
                const version = ++srfSearchVersion;
                srfInventoryResults.replaceChildren();
                srfInventoryResults.hidden = true;
                const search = srfInventorySearch.value.trim();
                if (!srfWarehouse.value || !search) {
                    srfInventoryStatus.textContent = 'Select a warehouse and enter a search term. Manual entry remains available.';
                    return;
                }

                srfInventoryStatus.textContent = 'Searching inventory...';
                srfSearchTimer = setTimeout(async () => {
                    const controller = new AbortController();
                    srfSearchController = controller;
                    const url = new URL(srfInventorySearch.dataset.url, window.location.origin);
                    url.searchParams.set('warehouse', srfWarehouse.value);
                    url.searchParams.set('search', search);
                    try {
                        const response = await fetch(url, { signal: controller.signal, headers: { Accept: 'application/json' } });
                        if (!response.ok) {
                            throw new Error(`Search failed (${response.status})`);
                        }
                        const data = await response.json();
                        if (version !== srfSearchVersion) {
                            return;
                        }
                        data.items.forEach((item) => {
                            const label = [item.model_pixel_pitch, item.item_description, item.po_sku_number, item.tag_number, item.sub_location].filter(Boolean).join(' · ');
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'block w-full border-b border-[#E5E7EB] px-2 py-2 text-left text-[12px] text-slate-700 hover:bg-[#F8F9FA] focus:bg-blue-50';
                            button.textContent = label || `Item #${item.id}`;
                            button.addEventListener('click', () => {
                                document.getElementById('srfItemModel').value = item.model_pixel_pitch || item.item_description || '';
                                document.getElementById('srfItemManufacturer').value = item.manufacturer || '';
                                document.getElementById('srfItemDescription').value = item.item_description || '';
                                document.getElementById('srfItemUom').value = item.unit_of_measurement || 'PCS';
                                srfInventoryResults.replaceChildren();
                                srfInventoryResults.hidden = true;
                                srfInventoryStatus.textContent = 'Item selected. Review the details and add it to the request.';
                                document.getElementById('srfItemQuantity').focus();
                            });
                            srfInventoryResults.appendChild(button);
                        });
                        srfInventoryResults.hidden = data.items.length === 0;
                        srfInventoryStatus.textContent = data.has_more
                            ? 'Showing the first 50 items. Refine your search for more specific results.'
                            : `${data.items.length} matching ${data.items.length === 1 ? 'item' : 'items'}.`;
                    } catch (error) {
                        if (error.name !== 'AbortError' && version === srfSearchVersion) {
                            srfInventoryStatus.textContent = 'Unable to search inventory. Please try again; manual entry is still available.';
                        }
                    }
                }, 250);
            }

            srfWarehouse.addEventListener('change', searchSrfInventory);
            srfInventorySearch.addEventListener('input', searchSrfInventory);
        </script>
        @endif

        <script>
            const srfProjectSelector = document.getElementById('srfProjectId');
            srfProjectSelector?.addEventListener('change', () => {
                const selectedProject = srfProjectSelector.selectedOptions[0];
                if (!selectedProject?.value) {
                    return;
                }

                document.querySelector('#installationSrfModal [name="project_name"]').value = selectedProject.dataset.projectName || '';
                document.querySelector('#installationSrfModal [name="client"]').value = selectedProject.dataset.client || selectedProject.dataset.projectName || '';
            });

            function openInstallationSrfModal() {
                document.getElementById('installationSrfModal')?.classList.replace('hidden', 'flex');
            }

            function closeInstallationSrfModal() {
                const modal = document.getElementById('installationSrfModal');
                modal?.classList.add('hidden');
                modal?.classList.remove('flex');
            }

            function addSrfItem() {
                const fields = {
                    item_model: document.getElementById('srfItemModel'),
                    item_manufacturer: document.getElementById('srfItemManufacturer'),
                    item_category: document.getElementById('srfItemCategory'),
                    quantity: document.getElementById('srfItemQuantity'),
                    uom: document.getElementById('srfItemUom'),
                    item_description: document.getElementById('srfItemDescription'),
                    remarks: document.getElementById('srfItemRemarks'),
                };
                const error = document.getElementById('srfItemError');
                const model = fields.item_model.value.trim();
                const quantity = Number(fields.quantity.value);

                if (!model || !Number.isInteger(quantity) || quantity < 1) {
                    error.textContent = 'Enter an item name and a valid quantity before adding it.';
                    error.classList.remove('hidden');
                    fields.item_model.focus();
                    return;
                }

                error.classList.add('hidden');
                const index = srfItemIndex++;
                const row = document.createElement('tr');
                row.className = 'align-top';

                const itemCell = row.insertCell();
                itemCell.className = 'px-2 py-2';
                const itemName = document.createElement('span');
                itemName.className = 'block font-medium text-slate-800';
                itemName.textContent = model;
                itemCell.appendChild(itemName);
                if (fields.item_description.value.trim()) {
                    const description = document.createElement('span');
                    description.className = 'mt-0.5 block text-[10px] text-slate-500';
                    description.textContent = fields.item_description.value.trim();
                    itemCell.appendChild(description);
                }

                const detailCell = row.insertCell();
                detailCell.className = 'px-2 py-2 text-slate-600';
                detailCell.textContent = [fields.item_manufacturer.value.trim(), fields.item_category.value.trim()].filter(Boolean).join(' · ') || '—';

                const quantityCell = row.insertCell();
                quantityCell.className = 'whitespace-nowrap px-2 py-2 text-right font-mono tabular-nums';
                quantityCell.textContent = `${quantity} ${fields.uom.value.trim() || 'PCS'}`;

                const remarksCell = row.insertCell();
                remarksCell.className = 'px-2 py-2 text-slate-600';
                remarksCell.textContent = fields.remarks.value.trim() || '—';

                const actionCell = row.insertCell();
                actionCell.className = 'px-2 py-2 text-right';
                const removeButton = document.createElement('button');
                removeButton.type = 'button';
                removeButton.className = 'text-[10px] font-medium text-rose-600 hover:underline';
                removeButton.textContent = 'Remove';
                removeButton.addEventListener('click', () => {
                    row.remove();
                    updateSrfItemState();
                });
                actionCell.appendChild(removeButton);

                Object.entries(fields).forEach(([name, field]) => {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = `items[${index}][${name}]`;
                    input.value = field.value.trim();
                    actionCell.appendChild(input);
                });

                document.getElementById('srfItems').appendChild(row);
                fields.item_model.value = '';
                fields.item_manufacturer.value = '';
                fields.item_category.value = '';
                fields.item_description.value = '';
                fields.remarks.value = '';
                fields.quantity.value = '1';
                fields.uom.value = 'PCS';
                fields.item_model.focus();
                updateSrfItemState();
            }

            function updateSrfItemState() {
                const count = document.querySelectorAll('#srfItems tr').length;
                document.getElementById('srfItemCount').textContent = `${count} ${count === 1 ? 'item' : 'items'} added`;
                document.getElementById('srfItemsEmpty').classList.toggle('hidden', count > 0);
                document.getElementById('submitSrfButton').disabled = count === 0;
            }
        </script>
    @endif
@endsection

@push('scripts')
    <script>
        const srfFilterButtons = document.querySelectorAll('[data-srf-filter]');
        const srfRows = document.querySelectorAll('#transactionsTable tbody tr[data-srf-status]');
        const noSrfFilterResults = document.getElementById('srfNoFilterResults');

        srfFilterButtons.forEach((button) => {
            button.addEventListener('click', () => {
                const selectedFilter = button.dataset.srfFilter;
                let visibleCount = 0;

                srfFilterButtons.forEach((filterButton) => {
                    const selected = filterButton === button;
                    filterButton.setAttribute('aria-pressed', String(selected));
                    filterButton.classList.toggle('bg-[#EAECEF]', selected);
                    filterButton.classList.toggle('text-slate-900', selected);
                    filterButton.classList.toggle('bg-white', !selected);
                    filterButton.classList.toggle('text-slate-500', !selected);
                });

                srfRows.forEach((row) => {
                    const visible = selectedFilter === 'all' || row.dataset.srfStatus === selectedFilter;
                    row.hidden = !visible;
                    visibleCount += Number(visible);
                });

                if (noSrfFilterResults) {
                    noSrfFilterResults.hidden = visibleCount > 0;
                }
            });
        });

        document.querySelectorAll('[data-sort-key]').forEach((button) => {
            button.addEventListener('click', () => {
                const tableBody = document.querySelector('#transactionsTable tbody');
                const key = button.dataset.sortKey;
                const ascending = button.dataset.sortDirection !== 'ascending';
                const rows = [...tableBody.querySelectorAll('tr')];

                rows.sort((a, b) => {
                    const left = a.dataset[key] ?? '';
                    const right = b.dataset[key] ?? '';
                    const comparison = key === 'sortQty'
                        ? Number(left) - Number(right)
                        : left.localeCompare(right, undefined, { numeric: true, sensitivity: 'base' });

                    return ascending ? comparison : -comparison;
                });

                rows.forEach((row) => tableBody.appendChild(row));
                document.querySelectorAll('[data-sort-key]').forEach((header) => {
                    header.dataset.sortDirection = '';
                    header.setAttribute('aria-sort', 'none');
                });
                button.dataset.sortDirection = ascending ? 'ascending' : 'descending';
                button.setAttribute('aria-sort', ascending ? 'ascending' : 'descending');
            });
        });
    </script>
@endpush
