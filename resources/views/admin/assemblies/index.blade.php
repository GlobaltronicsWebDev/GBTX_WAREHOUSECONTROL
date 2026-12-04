@extends('layouts.operations-dashboard')
@section('title', 'Assemblies')
@section('breadcrumb', 'Inventory / Assemblies')
@section('content')
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-[20px] font-semibold">Assemblies</h1>
            <a href="{{ route('admin.assemblies.create') }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] text-white">New Assembly</a>
        </div>
        <div class="border border-[#E5E7EB] bg-white">
            @forelse ($assemblies as $assembly)
                <a href="{{ route('admin.assemblies.show', $assembly) }}" class="block border-b border-[#E5E7EB] px-4 py-3 text-[12px] text-[#2563EB]">
                    Assembly #{{ $assembly->id }}@if ($assembly->name) · {{ $assembly->name }}@endif · {{ $assembly->finishedItem?->item_description ?: 'Unavailable item' }} · {{ ucfirst($assembly->status) }}
                </a>
            @empty
                <p class="p-4 text-[12px] text-slate-500">No assemblies recorded.</p>
            @endforelse
        </div>
        {{ $assemblies->links() }}
    </div>
@endsection
