<div class="flex items-center gap-2">
    <button type="button" data-inventory-open aria-label="View details for {{ $item->item_description }}" title="Brief details" class="inline-flex p-1 text-slate-500 hover:text-[#2563EB]">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12s3.5-6.5 9.5-6.5 9.5 6.5 9.5 6.5-3.5 6.5-9.5 6.5S2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.5"/>
        </svg>
    </button>
    <a href="{{ route('admin.inventory.movements', $item) }}" aria-label="Movement history for {{ $item->item_description }}" title="Movement history" class="inline-flex p-1 text-[11px] text-[#2563EB] underline">History</a>
    @if ($canEditInventory ?? false)
        <a href="{{ route('admin.inventory.edit', $item) }}" data-rbac-module="inventory_list" data-rbac-action="edit" aria-label="Edit {{ $item->item_description }}" title="Edit" class="inline-flex p-1 text-slate-500 hover:text-[#2563EB]">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4L16.5 3.5Z"/>
            </svg>
        </a>
    @endif
    @if (($allowDelete ?? true) && ($canDeleteInventory ?? false))
        <form method="POST" action="{{ route('admin.inventory.destroy', $item) }}" onsubmit="return confirm('Delete this inventory item?')">
            @csrf
            @method('DELETE')
            <button type="submit" data-rbac-module="inventory_list" data-rbac-action="delete" aria-label="Delete {{ $item->item_description }}" title="Delete" class="inline-flex p-1 text-red-600 hover:text-red-700">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3"/>
                </svg>
            </button>
        </form>
    @endif
</div>
