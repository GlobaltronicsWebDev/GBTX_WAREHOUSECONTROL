<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="min-h-full bg-white text-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Operations Overview') | Globaltronics</title>
    <script>
        (() => {
            const savedTheme = localStorage.getItem('whms-theme');
            const prefersDarkTheme = window.matchMedia('(prefers-color-scheme: dark)').matches;
            document.documentElement.classList.toggle('dark', savedTheme === 'dark' || (savedTheme === null && prefersDarkTheme));
        })();
    </script>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo/globaltronics_logo.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
    @endif

    <style>
        body {
            font-family: Poppins, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
        }

        .tabular-nums {
            font-variant-numeric: tabular-nums;
        }

        html.dark { color-scheme: dark; background-color: #0f172a; color: #e2e8f0; }
        html.dark body { background-color: #0f172a; color: #e2e8f0; }
        html.dark :is(.bg-white, .bg-slate-50, [class~="bg-[#F8F9FA]"]) { background-color: #1e293b; }
        html.dark :is(.bg-slate-100, .bg-slate-200, [class~="bg-[#EAECEF]"], [class~="bg-[#F1F3F5]"]) { background-color: #334155; }
        html.dark :is(.border-slate-100, .border-slate-200, .border-slate-300, [class~="border-[#E5E7EB]"], [class~="border-[#F1F3F5]"]) { border-color: #475569; }
        html.dark :is(.text-slate-900, .text-slate-800, .text-slate-700, .text-slate-600) { color: #e2e8f0; }
        html.dark :is(.text-slate-500, .text-slate-400, .text-slate-300) { color: #b6c4d7; }
        html.dark :is(.text-blue-600, .text-blue-700, [class~="text-[#2563EB]"]) { color: #93c5fd; }
        html.dark :is(.bg-blue-50, .bg-blue-100, .bg-sky-50, .bg-sky-100, .bg-indigo-50, .bg-indigo-100) { background-color: #172f50; }
        html.dark :is(.bg-emerald-50, .bg-emerald-100, .bg-green-50, .bg-green-100) { background-color: #123d32; }
        html.dark :is(.bg-amber-50, .bg-amber-100, .bg-orange-50, .bg-orange-100) { background-color: #4a3214; }
        html.dark :is(.bg-red-50, .bg-red-100, .bg-rose-50, .bg-rose-100) { background-color: #4c2029; }
        html.dark :is(.bg-purple-50, .bg-purple-100, .bg-violet-50, .bg-violet-100) { background-color: #38254c; }
        html.dark :is(.text-emerald-600, .text-emerald-700, .text-emerald-800, .text-green-600, .text-green-700) { color: #6ee7b7; }
        html.dark :is(.text-amber-600, .text-amber-700, .text-amber-800, .text-amber-900, .text-orange-600, .text-orange-700) { color: #fcd34d; }
        html.dark :is(.text-red-600, .text-red-700, .text-red-800, .text-rose-600, .text-rose-700) { color: #fda4af; }
        html.dark :is(.text-purple-700, .text-violet-700, .text-indigo-700, .text-sky-700) { color: #c4b5fd; }
        html.dark :is(input:not([type="checkbox"]):not([type="radio"]):not([type="hidden"]), select, textarea) { background-color: #0f172a; color: #e2e8f0; border-color: #475569; }
        html.dark :is([class~="hover:bg-[#F8F9FA]"], [class~="hover:bg-[#EAECEF]"], [class~="hover:bg-slate-50"], [class~="hover:bg-slate-100"]):hover { background-color: #334155; }
        html.dark :is([class~="hover:text-slate-900"], [class~="hover:text-slate-700"]):hover { color: #f8fafc; }
        html.dark :is([class~="hover:text-blue-700"], [class~="hover:text-[#2563EB]"]):hover { color: #bfdbfe; }

        @media (min-width: 1024px) {
            #dashboardSidebar.is-collapsed {
                width: 72px;
            }

            #dashboardSidebar.is-collapsed .sidebar-copy,
            #dashboardSidebar.is-collapsed .sidebar-section-label,
            #dashboardSidebar.is-collapsed .sidebar-subnav,
            #dashboardSidebar.is-collapsed .sidebar-bottom-label {
                display: none;
            }

            #dashboardSidebar.is-collapsed .sidebar-nav-button {
                justify-content: center;
                padding-left: 0.5rem;
                padding-right: 0.5rem;
            }
        }
    </style>
</head>
<body class="min-h-screen bg-white text-slate-900 antialiased">
    <div id="dashboardSidebarBackdrop" class="fixed inset-0 z-30 hidden bg-slate-950/25 lg:hidden" aria-hidden="true"></div>

    <div class="flex min-h-screen">
        <aside id="dashboardSidebar" class="fixed inset-y-0 left-0 z-40 flex w-60 -translate-x-full flex-col border-r border-[#E5E7EB] bg-[#F8F9FA] transition-[width,transform] duration-200 lg:sticky lg:top-0 lg:h-screen lg:translate-x-0">
            <div class="flex h-12 shrink-0 items-center gap-2.5 border-b border-[#E5E7EB] px-4">
                <img
                    src="{{ asset('assets/images/logo/GBTX_ROT.gif') }}"
                    alt="Globaltronics logo"
                    class="h-auto w-12 shrink-0 object-contain"
                    width="48"
                    height="27"
                >
                <span class="sidebar-copy text-[14px] font-semibold tracking-tight">Globaltronics IMS</span>
                <button type="button" id="sidebarClose" class="ml-auto rounded-sm p-1 text-slate-500 hover:bg-[#EAECEF] lg:hidden" aria-label="Close navigation">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linecap="round" d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                </button>
            </div>

            <nav class="min-h-0 flex-1 overflow-y-auto px-2 py-3 text-[13px]" aria-label="Primary navigation">
                <p class="sidebar-section-label px-2 pb-1 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Workspace</p>
                <a href="{{ route('admin.dashboard') }}" data-rbac-module="my_dashboard" data-rbac-action="view" class="sidebar-nav-button mb-1 flex h-8 items-center gap-2.5 rounded-sm px-2 {{ request()->routeIs('admin.dashboard') ? 'bg-[#EAECEF] text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}" @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/>
                        <rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>
                    </svg>
                    <span class="sidebar-copy">My Dashboard</span>
                </a>

                <p class="sidebar-section-label px-2 pb-1 pt-3 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Operations</p>
                <div class="space-y-0.5">
                    <button type="button" class="sidebar-nav-button flex h-8 w-full items-center gap-2.5 rounded-sm px-2 text-left text-slate-700 hover:bg-[#EAECEF]" data-menu-toggle="inventoryMenu" aria-expanded="{{ request()->routeIs('admin.inventory.*', 'admin.stock-in.*', 'admin.stock-out.*', 'admin.assemblies.*') ? 'true' : 'false' }}" aria-controls="inventoryMenu">
                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linejoin="round" d="m3 7 9-4 9 4-9 4-9-4Z"/><path stroke-linejoin="round" d="M3 7v10l9 4 9-4V7M12 11v10"/>
                        </svg>
                        <span class="sidebar-copy flex-1">Inventory</span>
                        <svg class="sidebar-copy h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/>
                        </svg>
                    </button>
                    <div id="inventoryMenu" class="sidebar-subnav pb-1 pl-8 {{ request()->routeIs('admin.inventory.*', 'admin.stock-in.*', 'admin.stock-out.*', 'admin.assemblies.*') ? '' : 'hidden' }}">
                        <a href="{{ route('admin.inventory.dashboard') }}" data-rbac-module="inventory_dashboard" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] {{ request()->routeIs('admin.inventory.dashboard') ? 'font-medium text-[#2563EB]' : 'text-slate-500 hover:text-slate-700' }}" @if (request()->routeIs('admin.inventory.dashboard')) aria-current="page" @endif>Dashboard</a>
                        <a href="{{ route('admin.inventory.index') }}" data-rbac-module="inventory_list" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] {{ request()->routeIs('admin.inventory.index', 'admin.inventory.create') ? 'font-medium text-[#2563EB]' : 'text-slate-500 hover:text-slate-700' }}">Inventory List</a>
                        @if (config('assembly.enabled'))
                            <a href="{{ route('admin.assemblies.index') }}" data-rbac-module="assemblies" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] text-slate-500 hover:text-slate-700">Assemblies</a>
                        @endif
                    </div>

                    <button type="button" data-rbac-module="warehouse_branches" data-rbac-action="view" class="sidebar-nav-button flex h-8 w-full items-center gap-2.5 rounded-sm px-2 text-left text-slate-700 hover:bg-[#EAECEF]" data-menu-toggle="warehouseMenu" aria-expanded="{{ request()->routeIs('admin.warehouses.*') ? 'true' : 'false' }}" aria-controls="warehouseMenu">
                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linejoin="round" d="M3 21h18M5 21V8l7-5 7 5v13M9 21v-6h6v6M9 10h.01M15 10h.01"/>
                        </svg>
                        <span class="sidebar-copy flex-1">Warehouse</span>
                        <svg class="sidebar-copy h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                    </button>
                    <div id="warehouseMenu" class="sidebar-subnav pb-1 pl-8 {{ request()->routeIs('admin.warehouses.*') ? '' : 'hidden' }}" data-rbac-module="warehouse_branches" data-rbac-action="view">
                        @forelse ($warehouseNavigationLocations as $warehouseNavigationLocation)
                            @php
                                $isCurrentWarehouse = request()->routeIs('admin.warehouses.show') && request()->route('location')?->is($warehouseNavigationLocation);
                                $subLocations = $warehouseNavigationLocation->inventorySubLocations();
                            @endphp
                            @if ($subLocations)
                                <details @if ($isCurrentWarehouse) open @endif>
                                    <summary class="cursor-pointer py-1 text-[12px] {{ $isCurrentWarehouse ? 'font-medium text-[#2563EB]' : 'text-[#7891B8] hover:text-[#2563EB]' }}">{{ $warehouseNavigationLocation->name }}</summary>
                                    <div class="space-y-1 pb-1 pl-3">
                                        <a href="{{ route('admin.warehouses.show', $warehouseNavigationLocation) }}" @if ($isCurrentWarehouse && request()->query('sub_location') === null) aria-current="page" @endif class="block text-[11px] {{ $isCurrentWarehouse && request()->query('sub_location') === null ? 'font-medium text-[#2563EB]' : 'text-[#7891B8] hover:text-[#2563EB]' }}">All items</a>
                                        @foreach ($subLocations as $subLocation)
                                            <a href="{{ route('admin.warehouses.show', ['location' => $warehouseNavigationLocation, 'sub_location' => $subLocation]) }}" @if ($isCurrentWarehouse && request()->query('sub_location') === $subLocation) aria-current="page" @endif class="block wrap-break-word text-[11px] {{ $isCurrentWarehouse && request()->query('sub_location') === $subLocation ? 'font-medium text-[#2563EB]' : 'text-[#7891B8] hover:text-[#2563EB]' }}">{{ $subLocation }}</a>
                                        @endforeach
                                    </div>
                                </details>
                            @else
                                <a href="{{ route('admin.warehouses.show', $warehouseNavigationLocation) }}" @if ($isCurrentWarehouse) aria-current="page" @endif class="block h-7 w-full truncate text-left text-[12px] {{ $isCurrentWarehouse ? 'font-medium text-[#2563EB]' : 'text-[#7891B8] hover:text-[#2563EB]' }}">{{ $warehouseNavigationLocation->name }}</a>
                            @endif
                        @empty
                            <span class="block py-1 text-[11px] text-slate-400">No locations configured</span>
                        @endforelse
                    </div>

                    <button type="button" data-rbac-module="projects" data-rbac-action="view" class="sidebar-nav-button flex h-8 w-full items-center gap-2.5 rounded-sm px-2 text-left {{ request()->routeIs('admin.projects.*') ? 'bg-[#EAECEF] text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}" data-menu-toggle="projectMenu" aria-expanded="{{ request()->routeIs('admin.projects.*') ? 'true' : 'false' }}" aria-controls="projectMenu">
                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linejoin="round" d="M3 6.5h7l2 2H21v10.8a1.7 1.7 0 0 1-1.7 1.7H4.7A1.7 1.7 0 0 1 3 19.3V6.5Z"/>
                        </svg>
                        <span class="sidebar-copy flex-1">Project</span>
                        <svg class="sidebar-copy h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                    </button>
                    <div id="projectMenu" class="sidebar-subnav pb-1 pl-8 {{ request()->routeIs('admin.projects.*') ? '' : 'hidden' }}" data-rbac-module="projects" data-rbac-action="view">
                        <a href="{{ route('admin.projects.index') }}" data-rbac-module="projects" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] {{ request()->routeIs('admin.projects.*') ? 'font-medium text-[#2563EB]' : 'text-slate-500 hover:text-slate-700' }}" @if (request()->routeIs('admin.projects.*')) aria-current="page" @endif>Project Lists</a>
                    </div>

                    <button type="button" data-rbac-module="delivery_receipts" data-rbac-action="view" class="sidebar-nav-button flex h-8 w-full items-center gap-2.5 rounded-sm px-2 text-left text-slate-700 hover:bg-[#EAECEF]" data-menu-toggle="logisticsMenu" aria-expanded="{{ request()->routeIs('admin.delivery-receipts.*') ? 'true' : 'false' }}" aria-controls="logisticsMenu">
                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7h11v11H3zM14 11h4l3 3v4h-7z"/><circle cx="7.5" cy="18" r="1.5"/><circle cx="18" cy="18" r="1.5"/>
                        </svg>
                        <span class="sidebar-copy flex-1">Logistics</span>
                        <svg class="sidebar-copy h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                    </button>
                    <div id="logisticsMenu" class="sidebar-subnav pb-1 pl-8 {{ request()->routeIs('admin.delivery-receipts.*') ? '' : 'hidden' }}" data-rbac-module="delivery_receipts" data-rbac-action="view">
                        <button type="button" disabled class="block h-7 w-full cursor-not-allowed text-left text-[12px] text-slate-400">Receiving</button>
                        <a href="{{ route('admin.delivery-receipts.index') }}" data-rbac-module="delivery_receipts" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] {{ request()->routeIs('admin.delivery-receipts.*') ? 'font-medium text-[#2563EB]' : 'text-slate-500 hover:text-slate-700' }}" @if (request()->routeIs('admin.delivery-receipts.*')) aria-current="page" @endif>Delivery Receipts</a>
                    </div>

                    <button type="button" data-rbac-module="import_shipments" data-rbac-action="view" class="sidebar-nav-button flex h-8 w-full items-center gap-2.5 rounded-sm px-2 text-left {{ request()->routeIs('admin.import-shipments.*') ? 'bg-[#EAECEF] text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}" data-menu-toggle="importMenu" aria-expanded="{{ request()->routeIs('admin.import-shipments.*') ? 'true' : 'false' }}" aria-controls="importMenu">
                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linejoin="round" d="M3 8h18v12H3zM5 8l2-4h10l2 4M12 4v10m-4-4 4 4 4-4"/>
                        </svg>
                        <span class="sidebar-copy flex-1">Importation</span>
                        <svg class="sidebar-copy h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                    </button>
                    <div id="importMenu" class="sidebar-subnav pb-1 pl-8 {{ request()->routeIs('admin.import-shipments.*') ? '' : 'hidden' }}" data-rbac-module="import_shipments" data-rbac-action="view">
                        <a href="{{ route('admin.import-shipments.index') }}" data-rbac-module="import_shipments" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] text-slate-500 hover:text-slate-700">Shipments &amp; BL</a>
                        <a href="{{ route('admin.import-shipments.index', ['section' => 'customs']) }}" data-rbac-module="customs_clearance" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] text-slate-500 hover:text-slate-700">Customs Clearance</a>
                        <a href="{{ route('admin.import-shipments.index', ['section' => 'costing']) }}" data-rbac-module="landed_costing" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] text-slate-500 hover:text-slate-700">Landed Costing</a>
                        <a href="{{ route('admin.import-shipments.index', ['section' => 'brokerage']) }}" data-rbac-module="landed_costing" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] text-slate-500 hover:text-slate-700">Brokerage &amp; Duties</a>
                    </div>
    <!-- //procurement -->
<button type="button" data-rbac-module="purchase_requests" data-rbac-action="view" class="sidebar-nav-button flex h-8 w-full items-center gap-2.5 rounded-sm px-2 text-left {{ request()->routeIs('admin.procurement.*') ? 'bg-[#EAECEF] text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}" data-menu-toggle="procurementMenu" aria-expanded="{{ request()->routeIs('admin.procurement.*') ? 'true' : 'false' }}" aria-controls="procurementMenu">
    <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" d="M3 4h2l2.2 11.2A2 2 0 0 0 9.2 17h8.9a2 2 0 0 0 1.9-1.4L22 9H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/>
    </svg>

    <span class="sidebar-copy flex-1">Procurement</span>
    <svg class="sidebar-copy h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
</button>
<div id="procurementMenu" class="sidebar-subnav {{ request()->routeIs('admin.procurement.*') ? '' : 'hidden ' }}pb-1 pl-8 space-y-0.5">
    <a href="{{ route('admin.procurement.requisitions.index') }}" data-rbac-module="requisitions_srf" data-rbac-action="view" class="flex h-7 w-full items-center rounded-sm px-2 text-left text-[12px] {{ request()->routeIs('admin.procurement.requisitions.*') ? 'font-medium text-[#2563EB] bg-[#EAECEF]/70' : 'text-slate-600 hover:bg-[#EAECEF] hover:text-slate-900' }}">
        Requisitions
    </a>
    <a href="{{ route('admin.procurement.purchase-orders.index') }}" data-rbac-module="purchase_orders" data-rbac-action="view" class="flex h-7 w-full items-center rounded-sm px-2 text-left text-[12px] {{ request()->routeIs('admin.procurement.purchase-orders.*') ? 'font-medium text-[#2563EB] bg-[#EAECEF]/70' : 'text-slate-600 hover:bg-[#EAECEF] hover:text-slate-900' }}">
        Purchase Orders
    </a>
    <a href="{{ route('admin.procurement.purchase-requests.index') }}" data-rbac-module="purchase_requests" data-rbac-action="view" class="flex h-7 w-full items-center rounded-sm px-2 text-left text-[12px] {{ request()->routeIs('admin.procurement.purchase-requests.*') ? 'font-medium text-[#2563EB] bg-[#EAECEF]/70' : 'text-slate-600 hover:bg-[#EAECEF] hover:text-slate-900' }}">
        Purchase Requests
    </a>
    <a href="{{ route('admin.procurement.payment-requests.index') }}" data-rbac-module="payment_requests" data-rbac-action="view" class="flex h-7 w-full items-center rounded-sm px-2 text-left text-[12px] {{ request()->routeIs('admin.procurement.payment-requests.*') ? 'font-medium text-[#2563EB] bg-[#EAECEF]/70' : 'text-slate-600 hover:bg-[#EAECEF] hover:text-slate-900' }}">
        Payment Requests
    </a>
</div>

                    <button type="button" data-rbac-module="approved_srfs" data-rbac-action="view" class="sidebar-nav-button flex h-8 w-full items-center gap-2.5 rounded-sm px-2 text-left {{ request()->routeIs('admin.srf.*') ? 'bg-[#EAECEF] text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}" data-menu-toggle="approvalsMenu" aria-expanded="{{ request()->routeIs('admin.srf.*') ? 'true' : 'false' }}" aria-controls="approvalsMenu">
                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="m8 12 2.5 2.5L16.5 9"/>
                        </svg>
                        <span class="sidebar-copy flex-1">Approvals</span>
                        @if (($unreadSrfNotificationCount ?? 0) > 0)
                            <span class="sidebar-copy min-w-4 rounded-full bg-[#2563EB] px-1 text-center text-[9px] font-semibold leading-4 text-white">{{ min($unreadSrfNotificationCount, 99) }}</span>
                        @endif
                        <svg class="sidebar-copy h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                    </button>
                    <div id="approvalsMenu" class="sidebar-subnav pb-1 pl-8 {{ request()->routeIs('admin.srf.*') ? '' : 'hidden' }}" data-rbac-module="approved_srfs" data-rbac-action="view">
                        <a href="{{ route('admin.srf.approved') }}" data-rbac-module="approved_srfs" data-rbac-action="view" class="block h-7 w-full text-left text-[12px] {{ request()->routeIs('admin.srf.*') ? 'font-medium text-[#2563EB]' : 'text-slate-500 hover:text-slate-700' }}" @if (request()->routeIs('admin.srf.*')) aria-current="page" @endif>Approved SRFs</a>
                    </div>

                    <button type="button" class="sidebar-nav-button flex h-8 w-full items-center gap-2.5 rounded-sm px-2 text-left text-slate-700 hover:bg-[#EAECEF]" data-menu-toggle="masterDataMenu" aria-expanded="false" aria-controls="masterDataMenu">
                        <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <ellipse cx="12" cy="5" rx="8" ry="3"/><path stroke-linecap="round" d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>
                        </svg>
                        <span class="sidebar-copy flex-1">Master Data</span>
                        <svg class="sidebar-copy h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/></svg>
                    </button>
                    <div id="masterDataMenu" class="sidebar-subnav hidden pb-1 pl-8">
                        <button type="button" disabled class="block h-7 w-full cursor-not-allowed text-left text-[12px] text-slate-400">Items</button>
                        <button type="button" disabled class="block h-7 w-full cursor-not-allowed text-left text-[12px] text-slate-400">Item Override</button>
                    </div>
                </div>
            </nav>

            <div class="shrink-0 border-t border-[#E5E7EB] p-2">
                <a href="{{ route('admin.reports.index') }}" data-rbac-module="reports" data-rbac-action="view" class="sidebar-nav-button flex h-8 items-center gap-2.5 rounded-sm px-2 {{ request()->routeIs('admin.reports.*') ? 'bg-[#EAECEF] text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}" @if (request()->routeIs('admin.reports.*')) aria-current="page" @endif>
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <path stroke-linejoin="round" d="M4 19V5m0 14h17"/><path stroke-linejoin="round" d="m7 15 4-4 3 2 6-7"/>
                    </svg>
                    <span class="sidebar-copy sidebar-bottom-label">Reports</span>
                </a>
                <p class="sidebar-copy px-2 pt-2 text-[10px] text-slate-400">Operations modules connected to live records</p>
            </div>
        </aside>

        @if (request()->routeIs('admin.settings.*', 'admin.users.*'))
            <aside id="settingsSidebar" class="hidden w-52.5 shrink-0 flex-col border-r border-[#E5E7EB] bg-white lg:sticky lg:top-0 lg:flex lg:h-screen">
                <div class="flex h-12 shrink-0 items-center gap-2 border-b border-[#E5E7EB] px-4">
                    <svg class="h-4 w-4 text-slate-700" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                        <rect x="4" y="4" width="16" height="16" rx="2"/><path stroke-linecap="round" d="M9 8h6M9 12h6M9 16h3"/>
                    </svg>
                    <span class="text-[13px] font-medium text-slate-900">Settings</span>
                </div>

                <nav class="min-h-0 flex-1 overflow-y-auto px-2 py-3 text-[12px]" aria-label="Settings navigation">
                    <p class="px-2 pb-1 text-[10px] font-semibold uppercase tracking-wide text-slate-400">General</p>
                    <div class="space-y-0.5">
                        <button type="button" disabled title="Application settings are not connected" class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">App</button>
                        @if (\Illuminate\Support\Facades\Route::has('admin.settings.profile'))
                            <a href="{{ route('admin.settings.profile') }}" @if (request()->routeIs('admin.settings.profile*')) aria-current="page" @endif class="flex h-8 items-center gap-2 rounded-sm px-2 {{ request()->routeIs('admin.settings.profile*') ? 'bg-[#EAECEF] font-medium text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}">Profile</a>
                        @else
                            <button type="button" disabled title="Profile settings are not connected" class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">Profile</button>
                        @endif
                        <a href="{{ route('admin.settings.security') }}" @if (request()->routeIs('admin.settings.security*')) aria-current="page" @endif class="flex h-8 items-center gap-2 rounded-sm px-2 {{ request()->routeIs('admin.settings.security*') ? 'bg-[#EAECEF] font-medium text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}">Security</a>
                        <button type="button" disabled title="API settings are not connected" class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">API</button>
                    </div>

                    @if (app(\App\Support\RbacPermissionService::class)->can(Auth::user(), 'settings_users_roles', 'view'))
                        <p class="px-2 pb-1 pt-4 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Access Control</p>
                        <div class="space-y-0.5">
                            <a href="{{ route('admin.settings.rbac') }}" data-rbac-module="settings_users_roles" data-rbac-action="view" @if (request()->routeIs('admin.settings.rbac')) aria-current="page" @endif class="flex h-8 items-center gap-2 rounded-sm px-2 {{ request()->routeIs('admin.settings.rbac') ? 'bg-[#EAECEF] font-medium text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}">Roles &amp; Permissions</a>
                        </div>
                    @endif

                    @if (app(\App\Support\RbacPermissionService::class)->isAdmin(Auth::user()))
                        <p class="px-2 pb-1 pt-4 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Catalog</p>
                        <div class="space-y-0.5">
                            <button type="button" disabled class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">Brand</button>
                            <button type="button" disabled class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">Category</button>
                            <button type="button" disabled class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">Category Type</button>
                            <button type="button" disabled class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">Sub Category</button>
                            <button type="button" disabled class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">UOM</button>
                        </div>

                        <p class="px-2 pb-1 pt-4 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Organization</p>
                        <div class="space-y-0.5">
                            <a href="{{ route('admin.settings.companies') }}" @if (request()->routeIs('admin.settings.companies')) aria-current="page" @endif class="flex h-8 items-center gap-2 rounded-sm px-2 {{ request()->routeIs('admin.settings.companies') ? 'bg-[#EAECEF] font-medium text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}">Company</a>
                            <a href="{{ route('admin.settings.departments') }}" @if (request()->routeIs('admin.settings.departments')) aria-current="page" @endif class="flex h-8 items-center gap-2 rounded-sm px-2 {{ request()->routeIs('admin.settings.departments') ? 'bg-[#EAECEF] font-medium text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}">Department</a>
                            @if (\Illuminate\Support\Facades\Route::has('admin.settings.locations'))
                                <a href="{{ route('admin.settings.locations') }}" @if (request()->routeIs('admin.settings.locations')) aria-current="page" @endif class="flex h-8 items-center gap-2 rounded-sm px-2 {{ request()->routeIs('admin.settings.locations') ? 'bg-[#EAECEF] font-medium text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}">Warehouse/Location</a>
                            @else
                                <button type="button" disabled title="Warehouse/Location settings are not connected" class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">Warehouse/Location</button>
                            @endif
                            <a href="{{ route('admin.settings.partners') }}" @if (request()->routeIs('admin.settings.partners')) aria-current="page" @endif class="flex h-8 items-center gap-2 rounded-sm px-2 {{ request()->routeIs('admin.settings.partners') ? 'bg-[#EAECEF] font-medium text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}">Supplier/Client</a>
                        </div>

                        <p class="px-2 pb-1 pt-4 text-[10px] font-semibold uppercase tracking-wide text-slate-400">System</p>
                        <div class="space-y-0.5">
                            <button type="button" disabled class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">Threshold Settings</button>
                            <button type="button" disabled class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">Approval Flow</button>
                            <a href="{{ route('admin.users.index') }}" @if (request()->routeIs('admin.users.*')) aria-current="page" @endif class="flex h-8 items-center gap-2 rounded-sm px-2 {{ request()->routeIs('admin.users.*') ? 'bg-[#EAECEF] font-medium text-[#2563EB]' : 'text-slate-700 hover:bg-[#EAECEF]' }}">Users</a>
                        </div>

                        <p class="px-2 pb-1 pt-4 text-[10px] font-semibold uppercase tracking-wide text-slate-400">Logs</p>
                        <button type="button" disabled class="flex h-8 w-full cursor-not-allowed items-center gap-2 rounded-sm px-2 text-left text-slate-400">User Logs</button>
                    @endif
                </nav>
            </aside>
        @endif

        <div class="min-w-0 flex-1">
            <header class="sticky top-0 z-20 flex h-12 items-center justify-between border-b border-[#E5E7EB] bg-white px-3 sm:px-5">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" id="sidebarToggle" class="rounded-sm p-1.5 text-slate-600 hover:bg-[#F8F9FA] hover:text-[#2563EB]" aria-label="Toggle navigation" aria-expanded="false">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                            <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                        </svg>
                    </button>
                    <span class="truncate text-[12px] text-slate-500">
                        @if (request()->routeIs('admin.settings.*', 'admin.users.*'))
                            Settings <span class="px-1 text-slate-300">›</span> <span class="font-medium text-slate-800">@yield('breadcrumb', 'Companies')</span>
                        @elseif (request()->routeIs('admin.reports.*'))
                            <span class="font-medium text-slate-800">Reports</span>
                        @elseif (request()->routeIs('admin.srf.*'))
                            Requisitions <span class="px-1 text-slate-300">›</span> <span class="font-medium text-slate-800">@yield('breadcrumb', 'Approved SRFs')</span>
                        @elseif (request()->routeIs('admin.warehouses.*'))
                            Warehouse <span class="px-1 text-slate-300">›</span> <span class="font-medium text-slate-800">@yield('breadcrumb', 'Overview')</span>
                        @else
                            Workspace <span class="px-1 text-slate-300">/</span> <span class="font-medium text-slate-800">@yield('breadcrumb', 'My Dashboard')</span>
                        @endif
                    </span>
                </div>

                <div class="flex items-center gap-1.5">
                    <div id="notificationMenuRoot" class="relative">
                        <button type="button" id="notificationMenuToggle" class="relative flex h-8 w-8 items-center justify-center rounded-sm text-slate-500 hover:bg-[#F8F9FA] hover:text-[#2563EB]" aria-label="Open notifications" aria-controls="notificationMenu" aria-expanded="false">
                            <svg class="h-4.5 w-4.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>
                            </svg>
                            @if (($unreadSrfNotificationCount ?? 0) + ($unreadAssemblyNotificationCount ?? 0) + ($unreadStockNotificationCount ?? 0) + ($pendingSrfApprovals ?? collect())->count() > 0)
                                <span class="absolute -right-0.5 -top-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-rose-500 px-1 text-[9px] font-semibold leading-4 text-white">{{ min(($unreadSrfNotificationCount ?? 0) + ($unreadAssemblyNotificationCount ?? 0) + ($unreadStockNotificationCount ?? 0) + ($pendingSrfApprovals ?? collect())->count(), 99) }}</span>
                            @endif
                        </button>

                        <div id="notificationMenu" class="absolute right-0 top-full z-50 mt-2 hidden w-[min(22rem,calc(100vw-2rem))] border border-[#E5E7EB] bg-white" aria-label="Notifications">
                            <div class="flex items-center justify-between border-b border-[#E5E7EB] px-3 py-2.5">
                                <div>
                                    <p class="text-[12px] font-semibold text-slate-900">Notifications</p>
                                    <p class="text-[10px] text-slate-500">Stock movements, assemblies and SRF updates</p>
                                </div>
                                @if (($unreadSrfNotificationCount ?? 0) + ($unreadAssemblyNotificationCount ?? 0) + ($unreadStockNotificationCount ?? 0) > 0)
                                    <form method="POST" action="{{ route('admin.notifications.markAllRead') }}">
                                        @csrf
                                        <button type="submit" class="text-[10px] font-medium text-[#2563EB] hover:underline">Mark all read</button>
                                    </form>
                                @endif
                            </div>

                            <div class="max-h-80 divide-y divide-[#E5E7EB] overflow-y-auto">
                                @if (($headerStockNotifications ?? collect())->isNotEmpty())
                                    <p class="px-3 py-2 text-[11px] font-semibold">Stock movement notifications</p>
                                    @foreach ($headerStockNotifications as $notification)
                                        <div class="px-3 py-2.5 {{ $notification->is_read ? 'bg-white' : 'bg-blue-50/50' }}">
                                            @if (ctype_digit((string) $notification->reference_id))
                                                <a href="{{ route($notification->type === 'stock_in' ? 'admin.stock-in.show' : 'admin.stock-out.show', $notification->reference_id) }}" class="text-[11px] font-medium text-[#2563EB] underline">{{ $notification->title }}</a>
                                            @else
                                                <p class="text-[11px] font-medium">{{ $notification->title }}</p>
                                            @endif
                                            <p class="mt-1 text-[10px] text-slate-500">{{ $notification->message }}</p>
                                            @unless ($notification->is_read)
                                                <form method="POST" action="{{ route('admin.notifications.read', $notification) }}">
                                                    @csrf
                                                    <button type="submit" class="text-[9px] font-medium text-[#2563EB] hover:underline">Mark read</button>
                                                </form>
                                            @endunless
                                        </div>
                                    @endforeach
                                @endif
                                @if (($headerAssemblyNotifications ?? collect())->isNotEmpty())
                                    <p class="px-3 py-2 text-[11px] font-semibold">Assembly notifications</p>
                                    @foreach ($headerAssemblyNotifications as $notification)
                                        <div class="px-3 py-2.5 {{ $notification->is_read ? 'bg-white' : 'bg-blue-50/50' }}">
                                            @if (config('assembly.enabled') && ctype_digit((string) $notification->reference_id))
                                                <a href="{{ route('admin.assemblies.show', $notification->reference_id) }}" class="text-[11px] font-medium text-[#2563EB] underline">{{ $notification->title }}</a>
                                            @else
                                                <p class="text-[11px] font-medium">{{ $notification->title }}</p>
                                            @endif
                                            <p class="mt-1 text-[10px] text-slate-500">{{ $notification->message }}</p>
                                            @unless ($notification->is_read)
                                                <form method="POST" action="{{ route('admin.notifications.read', $notification) }}">
                                                    @csrf
                                                    <button type="submit" class="text-[9px] font-medium text-[#2563EB] hover:underline">Mark read</button>
                                                </form>
                                            @endunless
                                        </div>
                                    @endforeach
                                @endif
                                @foreach (($pendingSrfApprovals ?? collect()) as $pendingSrf)
                                    <div class="bg-amber-50/50 px-3 py-2.5">
                                        <div class="flex items-start justify-between gap-2">
                                            <p class="text-[11px] font-medium text-slate-800">{{ $pendingSrf->srf_number }} requires approval</p>
                                            <a href="{{ route('admin.srf.pdf', urlencode($pendingSrf->srf_number)) }}" data-rbac-module="approved_srfs" data-rbac-action="view" target="_blank" class="shrink-0 text-[9px] font-medium text-[#2563EB] hover:underline">View SRF</a>
                                        </div>
                                        <p class="mt-1 truncate text-[10px] text-slate-500">{{ $pendingSrf->project_name }} · {{ $pendingSrf->item_model }}</p>
                                        <div class="mt-2 flex gap-1.5">
                                            <form method="POST" action="{{ route('admin.operations.installation.srf.verify', $pendingSrf) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="approved">
                                                <button type="submit" data-rbac-module="approved_srfs" data-rbac-action="edit" class="h-6 bg-emerald-600 px-2 text-[9px] font-medium text-white hover:bg-emerald-700">Approve</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.operations.installation.srf.verify', $pendingSrf) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="on_hold">
                                                <button type="submit" data-rbac-module="approved_srfs" data-rbac-action="edit" class="h-6 border border-amber-200 bg-white px-2 text-[9px] font-medium text-amber-700 hover:bg-amber-100">Hold</button>
                                            </form>
                                            <form method="POST" action="{{ route('admin.operations.installation.srf.verify', $pendingSrf) }}">
                                                @csrf
                                                <input type="hidden" name="decision" value="declined">
                                                <button type="submit" data-rbac-module="approved_srfs" data-rbac-action="edit" class="h-6 border border-rose-200 bg-white px-2 text-[9px] font-medium text-rose-700 hover:bg-rose-100">Decline</button>
                                            </form>
                                        </div>
                                    </div>
                                @endforeach
                                @forelse (($headerSrfNotifications ?? collect()) as $notification)
                                    <div class="px-3 py-2.5 {{ $notification->is_read ? 'bg-white' : 'bg-blue-50/50' }}">
                                        <div class="flex items-start justify-between gap-2">
                                            <a href="{{ route('admin.dashboard') }}#transactionsTable" class="min-w-0 text-[11px] font-medium leading-4 text-slate-800 hover:text-[#2563EB]">{{ $notification->title }}</a>
                                            <time class="shrink-0 font-mono text-[9px] text-slate-400">{{ $notification->created_at?->diffForHumans(null, true, true) }}</time>
                                        </div>
                                        <p class="mt-1 text-[10px] leading-4 text-slate-500">{{ $notification->message }}</p>
                                        <div class="mt-1.5 flex items-center justify-between gap-2">
                                            <span class="truncate font-mono text-[9px] text-slate-400">{{ $notification->reference_id }}</span>
                                            @unless ($notification->is_read)
                                                <form method="POST" action="{{ route('admin.notifications.read', $notification) }}">
                                                    @csrf
                                                    <button type="submit" class="text-[9px] font-medium text-[#2563EB] hover:underline">Mark read</button>
                                                </form>
                                            @endunless
                                        </div>
                                    </div>
                                @empty
                                    @if (($pendingSrfApprovals ?? collect())->isEmpty())
                                        <div class="px-3 py-7 text-center">
                                            <p class="text-[11px] font-medium text-slate-700">No SRF notifications</p>
                                            <p class="mt-1 text-[10px] text-slate-500">Requests and approval updates will appear here.</p>
                                        </div>
                                    @endif
                                @endforelse
                            </div>
                        </div>
                    </div>

                    <div id="accountMenuRoot" class="relative shrink-0">
                    <button type="button" id="accountMenuToggle" aria-label="Open account menu for {{ Auth::user()->name }}" aria-controls="accountMenu" aria-expanded="false" class="flex items-center gap-2 rounded-sm border border-transparent px-2 py-1 hover:border-[#E5E7EB] hover:bg-[#F8F9FA]">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full border border-[#E5E7EB] bg-[#F8F9FA] text-[12px] font-semibold text-slate-700">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                        <span class="hidden max-w-32 truncate text-[12px] font-medium text-slate-700 sm:inline">{{ Auth::user()->name }}</span>
                        <svg class="h-3.5 w-3.5 text-slate-400" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m5 7.5 5 5 5-5"/>
                        </svg>
                    </button>

                    <div id="accountMenu" class="absolute right-0 top-full z-50 mt-2 hidden w-60 border border-[#E5E7EB] bg-white" aria-label="Account menu">
                        <div class="flex items-center gap-2.5 px-3 py-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full border border-[#E5E7EB] bg-[#F8F9FA] text-[12px] font-semibold text-slate-700" aria-hidden="true">{{ strtoupper(substr(Auth::user()->name, 0, 1)) }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-[12px] font-medium text-slate-900">{{ Auth::user()->name }}</p>
                                <p class="truncate text-[10px] text-slate-500">{{ Auth::user()->email }}</p>
                            </div>
                            <button type="button" data-theme-toggle class="flex h-7 w-7 shrink-0 items-center justify-center rounded-sm text-amber-500 hover:bg-[#F8F9FA]" aria-label="Dark mode" aria-pressed="false" title="Dark mode">
                                <svg data-theme-icon="light" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <circle cx="12" cy="12" r="4"/><path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
                                </svg>
                                <svg data-theme-icon="dark" hidden class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 14.5A8.5 8.5 0 0 1 9.5 4 8.5 8.5 0 1 0 20 14.5Z"/>
                                </svg>
                            </button>
                        </div>

                        <div class="border-t border-[#E5E7EB] py-1">
                            @if (\Illuminate\Support\Facades\Route::has('admin.settings.profile'))
                            <a href="{{ route('admin.settings.profile') }}" class="flex h-9 items-center gap-2.5 px-3 text-[12px] text-slate-700 hover:bg-[#F8F9FA]">
                                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/>
                                </svg>
                                <span>Profile</span>
                            </a>
                            @else
                                <button type="button" disabled title="Profile settings are not connected" class="flex h-9 w-full cursor-not-allowed items-center gap-2.5 px-3 text-left text-[12px] text-slate-400">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <circle cx="12" cy="8" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M4 21a8 8 0 0 1 16 0"/>
                                    </svg>
                                    <span>Profile</span>
                                </button>
                            @endif
                            @if (app(\App\Support\RbacPermissionService::class)->can(Auth::user(), 'settings_users_roles', 'view'))
                                <a href="{{ route('admin.settings.rbac') }}" data-rbac-module="settings_users_roles" data-rbac-action="view" class="flex h-9 items-center gap-2.5 px-3 text-[12px] text-slate-700 hover:bg-[#F8F9FA]">
                                    <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                        <circle cx="12" cy="12" r="3"/><path stroke-linecap="round" stroke-linejoin="round" d="m19.4 15 .1.1 1 1.7-1.6 2.8-2-.5a8 8 0 0 1-1.5.9l-.4 2h-3.2l-.4-2a8 8 0 0 1-1.5-.9l-2 .5-1.6-2.8 1-1.7a8 8 0 0 1 0-1.8l-1-1.7L7 5.9l2 .5a8 8 0 0 1 1.5-.9l.4-2h3.2l.4 2a8 8 0 0 1 1.5.9l2-.5 1.6 2.8-1 1.7a8 8 0 0 1 0 1.8Z"/>
                                    </svg>
                                    <span>Settings</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.dashboard') }}#transactionsTable" class="flex h-9 items-center gap-2.5 px-3 text-[12px] text-slate-700 hover:bg-[#F8F9FA]">
                                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>
                                </svg>
                                <span>Notifications</span>
                            </a>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="border-t border-[#E5E7EB] py-1">
                            @csrf
                            <button type="submit" class="flex h-9 w-full items-center gap-2.5 px-3 text-left text-[12px] text-slate-700 hover:bg-[#F8F9FA]">
                                <svg class="h-4 w-4 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10 17l5-5-5-5m5 5H3m9-9h7a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-7"/>
                                </svg>
                                <span>Log out</span>
                            </button>
                        </form>
                    </div>
                    </div>
                </div>
            </header>

            <main class="min-w-0 bg-white">
                <div class="space-y-3 px-3 pt-3 sm:px-5">
                    @if (session('status'))
                        <div role="status" class="flex items-center justify-between gap-3 border border-[#E5E7EB] bg-[#F8F9FA] px-3 py-2 text-[12px] text-slate-700">
                            <span>{{ session('status') }}</span>
                            <button type="button" onclick="this.parentElement.remove()" class="px-1 text-slate-500" aria-label="Dismiss message">×</button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="border border-[#E5E7EB] bg-[#F8F9FA] px-3 py-2 text-[12px] text-slate-700">
                            {{ $errors->first() }}
                        </div>
                    @endif
                </div>
                @yield('content')
            </main>
        </div>
    </div>

    @yield('modals')

    <script>
        const openSrfFromNavigation = (button) => {
            if (typeof window.openInstallationSrfModal === 'function') {
                window.openInstallationSrfModal();
                return;
            }

            window.location.assign(button.dataset.srfCreateUrl);
        };

        document.addEventListener('wheel', (event) => {
            if (event.ctrlKey || event.metaKey) {
                event.preventDefault();
            }
        }, { passive: false });

        const sidebar = document.getElementById('dashboardSidebar');
        const sidebarBackdrop = document.getElementById('dashboardSidebarBackdrop');
        const sidebarToggle = document.getElementById('sidebarToggle');
        const notificationMenuRoot = document.getElementById('notificationMenuRoot');
        const notificationMenu = document.getElementById('notificationMenu');
        const notificationMenuToggle = document.getElementById('notificationMenuToggle');
        const accountMenuRoot = document.getElementById('accountMenuRoot');
        const accountMenu = document.getElementById('accountMenu');
        const accountMenuToggle = document.getElementById('accountMenuToggle');

        const syncThemeControls = () => {
            const isDark = document.documentElement.classList.contains('dark');
            document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => {
                toggle.setAttribute('aria-pressed', String(isDark));
                toggle.setAttribute('title', isDark ? 'Switch to light mode' : 'Switch to dark mode');
                toggle.querySelectorAll('[data-theme-icon]').forEach((icon) => {
                    icon.hidden = icon.dataset.themeIcon !== (isDark ? 'dark' : 'light');
                });
                const state = toggle.querySelector('[data-theme-state]');
                if (state) {
                    state.textContent = isDark ? 'On' : 'Off';
                }
            });
        };

        document.querySelectorAll('[data-theme-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('whms-theme', isDark ? 'dark' : 'light');
                syncThemeControls();
            });
        });
        window.addEventListener('storage', (event) => {
            if (event.key === 'whms-theme') {
                const isDark = event.newValue === 'dark' || (event.newValue === null && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.classList.toggle('dark', isDark);
                syncThemeControls();
            }
        });
        syncThemeControls();

        const closeMobileSidebar = () => {
            sidebar.classList.add('-translate-x-full');
            sidebarBackdrop.classList.add('hidden');
            sidebarToggle.setAttribute('aria-expanded', 'false');
        };

        const closeAccountMenu = () => {
            accountMenu.classList.add('hidden');
            accountMenuToggle.setAttribute('aria-expanded', 'false');
        };

        const closeNotificationMenu = () => {
            notificationMenu.classList.add('hidden');
            notificationMenuToggle.setAttribute('aria-expanded', 'false');
        };

        notificationMenuToggle.addEventListener('click', () => {
            const isExpanded = notificationMenuToggle.getAttribute('aria-expanded') === 'true';
            notificationMenu.classList.toggle('hidden', isExpanded);
            notificationMenuToggle.setAttribute('aria-expanded', String(!isExpanded));
            closeAccountMenu();
        });

        accountMenuToggle.addEventListener('click', () => {
            const isExpanded = accountMenuToggle.getAttribute('aria-expanded') === 'true';
            accountMenu.classList.toggle('hidden', isExpanded);
            accountMenuToggle.setAttribute('aria-expanded', String(!isExpanded));
            closeNotificationMenu();
        });

        document.addEventListener('click', (event) => {
            if (!notificationMenuRoot.contains(event.target)) {
                closeNotificationMenu();
            }
            if (!accountMenuRoot.contains(event.target)) {
                closeAccountMenu();
            }
        });

        sidebarToggle.addEventListener('click', () => {
            if (window.innerWidth < 1024) {
                const isOpen = !sidebar.classList.contains('-translate-x-full');
                sidebar.classList.toggle('-translate-x-full', isOpen);
                sidebarBackdrop.classList.toggle('hidden', isOpen);
                sidebarToggle.setAttribute('aria-expanded', String(!isOpen));
                return;
            }

            const isCollapsed = sidebar.classList.toggle('is-collapsed');
            localStorage.setItem('operations_sidebar_collapsed', isCollapsed ? '1' : '0');
        });

        document.getElementById('sidebarClose').addEventListener('click', closeMobileSidebar);
        sidebarBackdrop.addEventListener('click', closeMobileSidebar);

        if (window.innerWidth >= 1024 && localStorage.getItem('operations_sidebar_collapsed') === '1') {
            sidebar.classList.add('is-collapsed');
        }

        document.querySelectorAll('[data-menu-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const panel = document.getElementById(toggle.getAttribute('aria-controls'));
                const expanded = toggle.getAttribute('aria-expanded') === 'true';
                panel.hidden = expanded;
                panel.classList.toggle('hidden', expanded);
                toggle.setAttribute('aria-expanded', String(!expanded));
            });
        });

        document.querySelectorAll('[data-dashboard-tab]').forEach((button) => {
            button.addEventListener('click', () => {
                const selectedTab = button.dataset.dashboardTab;

                document.querySelectorAll('[data-dashboard-tab]').forEach((tab) => {
                    const selected = tab === button;
                    tab.setAttribute('aria-pressed', String(selected));
                    tab.classList.toggle('bg-[#EAECEF]', selected);
                    tab.classList.toggle('text-slate-900', selected);
                    tab.classList.toggle('text-slate-500', !selected);
                });

                document.querySelectorAll('[data-dashboard-panel]').forEach((panel) => {
                    panel.hidden = panel.dataset.dashboardPanel !== selectedTab;
                });
            });
        });

        const openAlertsFromHash = () => {
            if (window.location.hash === '#alertsPanel') {
                const alertsTab = document.querySelector('[data-dashboard-tab="alerts"]');

                if (alertsTab) {
                    alertsTab.click();
                }
            }
        };

        window.addEventListener('hashchange', openAlertsFromHash);
        openAlertsFromHash();

        const dateElement = document.getElementById('dashboardDate');
        const timeElement = document.getElementById('dashboardClock');
        const greetingElement = document.getElementById('dashboardGreeting');
        const dateFormatter = new Intl.DateTimeFormat('en-US', {
            weekday: 'long',
            month: 'long',
            day: '2-digit',
            year: 'numeric',
        });
        const timeFormatter = new Intl.DateTimeFormat('en-US', {
            hour: '2-digit',
            minute: '2-digit',
            second: '2-digit',
            hour12: true,
        });

        const updateClock = () => {
            const now = new Date();

            if (dateElement) {
                dateElement.textContent = dateFormatter.format(now).toUpperCase();
            }

            if (timeElement) {
                timeElement.textContent = timeFormatter.format(now);
            }

            if (greetingElement) {
                const greeting = now.getHours() < 12 ? 'Good Day' : 'Good Afternoon';
                greetingElement.textContent = `${greeting} ${greetingElement.dataset.firstName}!`;
            }
        };

        updateClock();
        window.setInterval(updateClock, 1000);

        document.addEventListener('DOMContentLoaded', () => {
            const url = new URL(window.location.href);

            if (url.searchParams.get('open_srf') !== '1') {
                return;
            }

            url.searchParams.delete('open_srf');
            window.history.replaceState({}, document.title, `${url.pathname}${url.search}${url.hash}`);

            if (typeof window.openInstallationSrfModal === 'function') {
                window.openInstallationSrfModal();
            }
        });

        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                closeNotificationMenu();
                closeAccountMenu();
                closeMobileSidebar();
                document.querySelectorAll('[data-modal]').forEach((modal) => {
                    modal.classList.add('hidden');
                    modal.classList.remove('flex');
                });
            }
        });
    </script>
    <script>
        window.usePermissions = async () => {
            const response = await fetch(@json(route('api.auth.permissions')), {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
            });
            if (!response.ok) {
                throw new Error(`Could not load access permissions (${response.status}).`);
            }

            const data = await response.json();
            const branches = new Set((data.branch_ids || []).map(Number));
            const can = (moduleSlug, action = 'view') => {
                const permission = data.permissions?.[moduleSlug];
                return Boolean(permission && permission.scope !== 'NONE' && permission[`can_${action}`]);
            };

            return {
                role: data.role,
                permissions: data.permissions || {},
                can,
                hasBranchAccess: (branchId) => branches.has(Number(branchId)),
            };
        };

        window.usePermissions().then((access) => {
            window.rbacPermissions = access;
            const setVisible = (element, allowed) => {
                element.hidden = !allowed;
                element.style.display = allowed ? '' : 'none';
            };
            document.querySelectorAll('[data-rbac-module]').forEach((element) => {
                const allowed = access.can(element.dataset.rbacModule, element.dataset.rbacAction || 'view');
                setVisible(element, allowed);
            });
            document.querySelectorAll('[data-rbac-branch-id]').forEach((element) => {
                setVisible(element, access.hasBranchAccess(element.dataset.rbacBranchId));
            });
            document.querySelectorAll('[data-menu-toggle]').forEach((toggle) => {
                const panel = document.getElementById(toggle.getAttribute('aria-controls'));
                const childLinks = panel ? [...panel.querySelectorAll('a[data-rbac-module], a[data-rbac-branch-id]')] : [];
                if (childLinks.length > 0) {
                    setVisible(toggle, childLinks.some((link) => !link.hidden));
                }
            });
        }).catch((error) => {
            document.querySelectorAll('[data-rbac-module], [data-rbac-branch-id]').forEach((element) => {
                element.hidden = true;
                element.style.display = 'none';
            });
            console.error('RBAC navigation could not be initialized.', error);
        });
    </script>
    @stack('scripts')
</body>
</html>
