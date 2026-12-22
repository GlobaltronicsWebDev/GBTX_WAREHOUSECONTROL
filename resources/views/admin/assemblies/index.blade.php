@extends('layouts.operations-dashboard')
@section('title', 'Assemblies')
@section('breadcrumb', 'Inventory / Assemblies')
@section('content')
    @php($permissions = app(\App\Support\RbacPermissionService::class))
    @php($canDelete = $permissions->can(auth()->user(), 'assemblies', 'delete'))
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex items-center justify-between gap-3">
            <h1 class="text-[20px] font-semibold">Assemblies</h1>
            @if ($permissions->can(auth()->user(), 'assemblies', 'create'))
                <a href="{{ route('admin.assemblies.create') }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] text-white">New Assembly</a>
            @endif
        </div>
        <form id="delete-assemblies-form" method="POST" action="{{ route('admin.assemblies.destroy-selected') }}" class="border border-[#E5E7EB] bg-white">
            @csrf
            @method('DELETE')
            <input type="hidden" name="page" value="{{ $assemblies->currentPage() }}">
            @if ($canDelete && $assemblies->isNotEmpty())
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] px-4 py-3 text-[12px]">
                    <label class="flex items-center gap-2">
                        <input type="checkbox" id="select-all-assemblies">
                        Select all drafts on this page
                    </label>
                    <button id="delete-selected-assemblies" type="submit" disabled class="rounded-sm bg-red-600 px-3 py-2 text-white disabled:cursor-not-allowed disabled:opacity-50">Delete Selected</button>
                </div>
                <p class="px-4 pt-2 text-[11px] text-slate-500">Only drafts can be deleted. Released assemblies and their stock history are preserved.</p>
                <noscript><p class="px-4 pt-2 text-[11px] text-red-600">JavaScript is required to select and delete drafts.</p></noscript>
            @endif
            @forelse ($assemblies as $assembly)
                <div class="flex items-center gap-3 border-b border-[#E5E7EB] px-4 py-3 text-[12px]">
                    @if ($canDelete && $assembly->status === 'draft' && ! $assembly->released_at && ! $assembly->stock_in_id && ! $assembly->stock_out_id)
                        <input type="checkbox" name="assemblies[]" value="{{ $assembly->id }}" data-assembly-checkbox aria-label="Select Assembly #{{ $assembly->id }}">
                    @endif
                    <a href="{{ route('admin.assemblies.show', $assembly) }}" class="min-w-0 flex-1 text-[#2563EB]">
                        Assembly #{{ $assembly->id }}@if ($assembly->name) · {{ $assembly->name }}@endif · {{ $assembly->finishedItem?->item_description ?: 'Unavailable item' }} · {{ ucfirst($assembly->status) }}
                    </a>
                </div>
            @empty
                <p class="p-4 text-[12px] text-slate-500">No assemblies recorded.</p>
            @endforelse
        </form>
        {{ $assemblies->links() }}
    </div>
@endsection

@push('scripts')
    <script>
        const assemblyForm = document.getElementById('delete-assemblies-form');
        const selectAllAssemblies = document.getElementById('select-all-assemblies');
        const deleteAssemblies = document.getElementById('delete-selected-assemblies');
        const assemblyCheckboxes = Array.from(assemblyForm.querySelectorAll('[data-assembly-checkbox]'));

        if (selectAllAssemblies && deleteAssemblies) {
            function updateAssemblySelection() {
                const count = assemblyCheckboxes.filter(checkbox => checkbox.checked).length;
                selectAllAssemblies.checked = count > 0 && count === assemblyCheckboxes.length;
                selectAllAssemblies.indeterminate = count > 0 && count < assemblyCheckboxes.length;
                selectAllAssemblies.disabled = assemblyCheckboxes.length === 0;
                deleteAssemblies.disabled = count === 0;
            }
            selectAllAssemblies.addEventListener('change', () => {
                assemblyCheckboxes.forEach(checkbox => { checkbox.checked = selectAllAssemblies.checked; });
                updateAssemblySelection();
            });
            assemblyCheckboxes.forEach(checkbox => checkbox.addEventListener('change', updateAssemblySelection));
            assemblyForm.addEventListener('submit', event => {
                const count = assemblyCheckboxes.filter(checkbox => checkbox.checked).length;
                if (!count || !confirm(`Permanently delete ${count} selected draft assembly(s)? Released assemblies and stock will not be changed.`)) {
                    event.preventDefault();
                }
            });
            updateAssemblySelection();
        }
    </script>
@endpush
