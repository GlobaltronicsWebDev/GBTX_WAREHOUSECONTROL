<div class="overflow-x-auto border border-[#E5E7EB] bg-white">
    <table class="w-full min-w-140 text-left text-[12px]">
        <thead class="bg-[#F8F9FA] text-slate-500">
            <tr><th class="px-3 py-2">Description</th><th class="px-3 py-2 text-right">Qty</th><th class="px-3 py-2 text-right">Unit cost</th><th class="px-3 py-2 text-right">Amount</th></tr>
        </thead>
        <tbody class="divide-y divide-[#E5E7EB]">
            @foreach ($rows as $row)
                <tr>
                    <td class="px-3 py-3">{{ $row->description }}</td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row->quantity) }} {{ $row->uom }}</td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $row->{$costField}, 2) }}</td>
                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format($row->quantity * (float) $row->{$costField}, 2) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
