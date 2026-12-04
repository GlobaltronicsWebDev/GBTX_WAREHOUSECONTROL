@extends('layouts.operations-dashboard')
@section('title', 'New Assembly')
@section('breadcrumb', 'Inventory / Assemblies / New')
@section('content')
    @php
        $parts = old('parts');
        $parts = is_array($parts) ? array_values(array_filter($parts, 'is_array')) : [];
        $parts = $parts ?: [['inventory_item_id' => '', 'quantity' => '']];
    @endphp
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold">New Assembly</h1>
        <p class="text-[12px] text-slate-500">Saving a draft does not move stock. Declared sources are not validated batch allocations.</p>
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 p-3 text-[12px] text-red-700">
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ route('admin.assemblies.store') }}" class="space-y-4 border border-[#E5E7EB] bg-white p-4">
            @csrf
            <label class="block text-[11px]">Finished inventory item
                <select name="finished_inventory_item_id" required class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
                    <option value="">Select finished item</option>
                    @foreach ($items as $item)
                        <option value="{{ $item->id }}" @selected((string) old('finished_inventory_item_id') === (string) $item->id)>{{ $item->item_description }} ({{ $item->unit_of_measurement }})</option>
                    @endforeach
                </select>
            </label>
            <label class="block text-[11px]">Finished quantity
                <input type="number" min="1" max="4294967295" name="quantity" value="{{ old('quantity', 1) }}" required class="block w-full border border-[#E5E7EB] px-2 py-2 text-[12px]">
            </label>
            <h2 class="text-[12px] font-semibold">Parts</h2>
            <div id="assembly-parts" data-next-index="{{ count($parts) }}" class="space-y-2">
                @foreach ($parts as $index => $part)
                    @include('admin.assemblies._part', ['index' => $index, 'part' => $part])
                @endforeach
            </div>
            <template id="assembly-part-template">@include('admin.assemblies._part', ['index' => '__INDEX__', 'part' => []])</template>
            <button type="button" id="add-assembly-part" class="block text-[12px] text-[#2563EB] underline">Add part</button>
            <button type="submit" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] text-white">Save Draft</button>
        </form>
    </div>
@endsection
@push('scripts')
    <script>
        const assemblyParts = document.getElementById('assembly-parts');
        const assemblyTemplate = document.getElementById('assembly-part-template');
        let nextAssemblyPart = Number(assemblyParts.dataset.nextIndex);
        document.getElementById('add-assembly-part').addEventListener('click', () => {
            const html = assemblyTemplate.innerHTML.replaceAll('__INDEX__', String(nextAssemblyPart++));
            assemblyParts.insertAdjacentHTML('beforeend', html);
        });
        assemblyParts.addEventListener('click', (event) => {
            if (event.target.classList.contains('remove-part')) {
                event.target.closest('.assembly-part').remove();
            }
        });
    </script>
@endpush
