@extends('layouts.operations-dashboard')

@section('title', 'New Requisition')
@section('breadcrumb', 'Requisitions / New')

@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <div>
            <h1 class="text-[20px] font-semibold text-slate-900">New Requisition</h1>
            <p class="mt-1 text-[12px] text-slate-500">Files a stock requisition for warehouse review. Leave the SRF number blank to assign the next number.</p>
        </div>
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">
                <ul class="list-inside list-disc">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif
        <form method="POST" action="{{ route('admin.operations.installation.srf') }}" class="space-y-5 border border-[#E5E7EB] bg-white p-4 sm:p-5">
            @csrf
            <input type="hidden" name="return_to" value="procurement">
            <section class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <div>
                    <label for="client" class="mb-1 block text-[11px] font-medium text-slate-700">Client</label>
                    <input id="client" name="client" value="{{ old('client') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="project_name" class="mb-1 block text-[11px] font-medium text-slate-700">Project</label>
                    <input id="project_name" name="project_name" value="{{ old('project_name') }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="department" class="mb-1 block text-[11px] font-medium text-slate-700">Department</label>
                    <select id="department" name="department" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                        @foreach (['TECHNICAL', 'IT', 'SALES', 'PURCHASING'] as $department)
                            <option value="{{ $department }}" @selected(old('department', 'TECHNICAL') === $department)>{{ $department }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="date_needed" class="mb-1 block text-[11px] font-medium text-slate-700">Date needed</label>
                    <input id="date_needed" type="date" name="date_needed" value="{{ old('date_needed') }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="srf_number" class="mb-1 block text-[11px] font-medium text-slate-700">SRF number</label>
                    <input id="srf_number" name="srf_number" value="{{ old('srf_number') }}" maxlength="100" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="po_number" class="mb-1 block text-[11px] font-medium text-slate-700">PO number</label>
                    <input id="po_number" name="po_number" value="{{ old('po_number') }}" maxlength="100" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
            </section>
            <div>
                <label for="notes" class="mb-1 block text-[11px] font-medium text-slate-700">Notes</label>
                <textarea id="notes" name="notes" rows="2" maxlength="500" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('notes') }}</textarea>
            </div>
            <div class="overflow-x-auto border border-[#E5E7EB]">
                <table class="w-full min-w-160 text-left text-[12px]">
                    <thead class="bg-[#F8F9FA] text-[11px] text-slate-500">
                        <tr>
                            <th class="px-2 py-2">Model</th>
                            <th class="px-2 py-2">Description</th>
                            <th class="w-24 px-2 py-2">Qty</th>
                            <th class="w-24 px-2 py-2">UOM</th>
                            <th class="w-16 px-2 py-2"></th>
                        </tr>
                    </thead>
                    <tbody id="requisition-lines">
                        @foreach ($lines as $index => $line)
                            <tr>
                                <td class="p-2"><input name="items[{{ $index }}][item_model]" value="{{ $line['item_model'] ?? '' }}" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                <td class="p-2"><input name="items[{{ $index }}][item_description]" value="{{ $line['item_description'] ?? '' }}" maxlength="1000" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                <td class="p-2"><input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $line['quantity'] ?? 1 }}" required class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                <td class="p-2"><input name="items[{{ $index }}][uom]" value="{{ $line['uom'] ?? 'PCS' }}" maxlength="50" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                                <td class="p-2 text-right"><button type="button" class="text-[11px] text-red-600" data-remove-line>Remove</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex items-center justify-between">
                <button type="button" id="add-requisition-line" class="text-[12px] font-medium text-[#2563EB]">Add line</button>
                <div class="flex gap-2">
                    <a href="{{ route('admin.procurement.requisitions.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] text-slate-600">Cancel</a>
                    <button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Submit requisition</button>
                </div>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    <script>
        const body = document.getElementById('requisition-lines');
        document.getElementById('add-requisition-line').addEventListener('click', () => {
            const index = body.querySelectorAll('tr').length;
            const row = document.createElement('tr');
            row.innerHTML = `<td class="p-2"><input name="items[${index}][item_model]" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                <td class="p-2"><input name="items[${index}][item_description]" maxlength="1000" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                <td class="p-2"><input type="number" min="1" name="items[${index}][quantity]" value="1" required class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                <td class="p-2"><input name="items[${index}][uom]" value="PCS" maxlength="50" class="w-full rounded-sm border border-[#E5E7EB] px-2 py-1.5 text-[12px]"></td>
                <td class="p-2 text-right"><button type="button" class="text-[11px] text-red-600" data-remove-line>Remove</button></td>`;
            body.append(row);
        });
        body.addEventListener('click', (event) => {
            if (event.target.matches('[data-remove-line]') && body.querySelectorAll('tr').length > 1) {
                event.target.closest('tr').remove();
            }
        });
    </script>
@endpush
