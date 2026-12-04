@extends('layouts.operations-dashboard')

@section('title', 'Item Movement History')
@section('breadcrumb', 'Inventory / Movement History')

@section('content')
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <h1 class="text-[20px] font-semibold">Movement History</h1>
                <p class="mt-1 text-[12px] text-slate-500">{{ $inventory->item_description }}{{ $inventory->po_sku_number ? ' / '.$inventory->po_sku_number : '' }}</p>
            </div>
            <a href="{{ route('admin.inventory.index') }}" class="text-[12px] text-[#2563EB] underline">Back to Inventory</a>
        </div>
        <p class="text-[11px] text-slate-500">Only recorded stock transactions are shown. Opening balances and manual inventory changes are not included.</p>
        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-[800px] text-left text-[11px]">
                <thead class="bg-[#F8F9FA] text-slate-500">
                    <tr>
                        <th class="px-3 py-2">Date</th>
                        <th class="px-3 py-2">Transaction</th>
                        <th class="px-3 py-2">Source</th>
                        <th class="px-3 py-2">Warehouse</th>
                        <th class="px-3 py-2">Quantity</th>
                        <th class="px-3 py-2">Recorded By</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($movements as $movement)
                        <tr>
                            <td class="px-3 py-2">{{ $movement->transaction->transaction_date?->format('Y-m-d') }}</td>
                            <td class="px-3 py-2">
                                <a class="text-[#2563EB] underline" href="{{ route('admin.stock-'.$movement->transaction->type.'.show', $movement->transaction) }}">{{ strtoupper($movement->transaction->type) }} {{ $movement->transaction->reference_number }}</a>
                            </td>
                            <td class="px-3 py-2">
                                @if ($movement->transaction->deliveryReceipt)
                                    <a class="text-[#2563EB] underline" href="{{ route('admin.delivery-receipts.show', $movement->transaction->deliveryReceipt) }}">{{ $movement->transaction->deliveryReceipt->number }}</a>
                                @elseif ($assemblyTrackingAvailable && ($assembly = $movement->transaction->assemblyStockIn ?: $movement->transaction->assemblyStockOut))
                                    @if (config('assembly.enabled'))
                                        <a class="text-[#2563EB] underline" href="{{ route('admin.assemblies.show', $assembly) }}">Assembly #{{ $assembly->id }}</a>
                                    @else
                                        Assembly #{{ $assembly->id }}
                                    @endif
                                @elseif ($movement->transaction->type === 'in')
                                    {{ $movement->transaction->supplier_name ?: 'Unknown' }}
                                @else
                                    Standalone
                                @endif
                            </td>
                            <td class="px-3 py-2">{{ $movement->warehouse_location_name ?: '—' }}</td>
                            <td class="px-3 py-2">{{ number_format($movement->quantity) }} {{ $movement->unit_of_measurement }}</td>
                            <td class="px-3 py-2">{{ $movement->transaction->creator?->name ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No recorded stock transactions.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $movements->links() }}
    </div>
@endsection
