@extends('layouts.operations-dashboard')
@section('title', 'Assembly '.$assembly->id)
@section('breadcrumb', 'Inventory / Assemblies')
@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold">Assembly #{{ $assembly->id }}@if ($assembly->name) · {{ $assembly->name }}@endif</h1>
        @if (session('status'))<p role="status" class="text-[12px] text-emerald-700">{{ session('status') }}</p>@endif
        @if ($errors->any())<div role="alert" class="text-[12px] text-red-700">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <div class="border border-[#E5E7EB] bg-white p-4 text-[12px]">
            <p>Status: {{ ucfirst($assembly->status) }}</p>
            <p>Finished item: {{ $assembly->finishedItem?->item_description ?: 'Unavailable item' }} · {{ $assembly->quantity }}</p>
            @if ($assembly->stockOut)<p><a class="text-[#2563EB] underline" href="{{ route('admin.stock-out.show', $assembly->stockOut) }}">Stock Out {{ $assembly->stockOut->reference_number }}</a></p>@endif
            @if ($assembly->stockIn)<p><a class="text-[#2563EB] underline" href="{{ route('admin.stock-in.show', $assembly->stockIn) }}">Stock In {{ $assembly->stockIn->reference_number }}</a></p>@endif
        </div>
        <section class="border border-[#E5E7EB] bg-white p-4">
            <h2 class="text-[12px] font-semibold">Parts</h2>
            <p class="mt-1 text-[11px] text-slate-500">Declared sources are not validated batch allocations.</p>
            @foreach ($assembly->parts as $part)
                <p class="mt-2 text-[12px]">{{ $part->inventoryItem?->item_description ?: 'Unavailable item' }} · {{ $part->quantity }} · Source:
                    @if ($part->declaredSource)
                        <a class="text-[#2563EB] underline" href="{{ route('admin.stock-in.show', $part->declaredSource->transaction) }}">{{ $part->declaredSource->transaction->reference_number }}</a> (declared)
                    @else
                        Unknown
                    @endif
                </p>
            @endforeach
        </section>
        @if ($assembly->status === 'released')
            <section class="overflow-x-auto border border-[#E5E7EB] bg-white p-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-[12px] font-semibold">Stock changes</h2>
                    <a href="{{ route('admin.assemblies.pdf', $assembly) }}" target="_blank" rel="noopener" class="text-[12px] text-[#2563EB] underline">View PDF</a>
                </div>
                <p class="mt-1 text-[11px] text-slate-500">Before and after are recorded at release; current stock may change later.</p>
                <table class="mt-2 w-full text-left text-[12px]">
                    <thead><tr><th>Item</th><th>Change</th><th>Before</th><th>After release</th><th>Current</th></tr></thead>
                    <tbody>
                        @foreach ([$assembly->stockOut, $assembly->stockIn] as $transaction)
                            @foreach ($transaction?->lines ?? [] as $line)
                                <tr class="border-t border-[#E5E7EB]">
                                    <td class="py-2">{{ $line->product_name }} ({{ $line->unit_of_measurement }})</td>
                                    <td>{{ $transaction->type === 'out' ? '-' : '+' }}{{ $line->quantity }}</td>
                                    <td>{{ $line->stock_before }}</td><td>{{ $line->stock_after }}</td>
                                    <td>{{ $line->inventoryItem ? min((int) $line->inventoryItem->available_qty, (int) $line->inventoryItem->on_hand, (int) $line->inventoryItem->total_on_hand) : 'Unavailable' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </section>
        @endif
        @if ($assembly->deconstructed_at)
            <section class="border border-[#E5E7EB] bg-white p-4">
                <h2 class="text-[12px] font-semibold">Reverse Assembly</h2>
                <p class="mt-1 text-[11px] text-slate-500">Deconstructed {{ $assembly->deconstructed_at->diffForHumans() }} by {{ $assembly->deconstructedBy?->name ?: 'Unknown' }}</p>
                @if ($assembly->reverseStockOut)
                    <p class="mt-2 text-[12px]"><a class="text-[#2563EB] underline" href="{{ route('admin.stock-out.show', $assembly->reverseStockOut) }}">Stock Out {{ $assembly->reverseStockOut->reference_number }}</a> (reverse)</p>
                @endif
                @if ($assembly->reverseStockIn)
                    <p class="text-[12px]"><a class="text-[#2563EB] underline" href="{{ route('admin.stock-in.show', $assembly->reverseStockIn) }}">Stock In {{ $assembly->reverseStockIn->reference_number }}</a> (reverse)</p>
                @endif
            </section>
        @endif
        @if ($assembly->status === 'draft')
            <a href="{{ route('admin.assemblies.edit', $assembly) }}" class="inline-block text-[12px] text-[#2563EB] underline">Edit Assembly</a>
            <form method="POST" action="{{ route('admin.assemblies.release', $assembly) }}" onsubmit="return confirm('Release this assembly and update stock?')">
                @csrf
                <button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] text-white">Release Assembly</button>
            </form>
        @endif
        <a class="text-[12px] text-[#2563EB] underline" href="{{ route('admin.assemblies.index') }}">Back to Assemblies</a>
    </div>
@endsection
