@extends('layouts.operations-dashboard')
@section('title', 'Assembly '.$assembly->id)
@section('breadcrumb', 'Inventory / Assemblies')
@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold">Assembly #{{ $assembly->id }}</h1>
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
        @if ($assembly->status === 'draft')
            <form method="POST" action="{{ route('admin.assemblies.release', $assembly) }}" onsubmit="return confirm('Release this assembly and update stock?')">
                @csrf
                <button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] text-white">Release Assembly</button>
            </form>
        @endif
        <a class="text-[12px] text-[#2563EB] underline" href="{{ route('admin.assemblies.index') }}">Back to Assemblies</a>
    </div>
@endsection
