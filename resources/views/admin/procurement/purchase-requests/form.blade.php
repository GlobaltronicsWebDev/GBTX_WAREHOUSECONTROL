@extends('layouts.operations-dashboard')

@section('title', $document->exists ? 'Edit '.$document->number : 'New Purchase Request')
@section('breadcrumb', 'Purchase Requests / '.($document->exists ? $document->number : 'New'))

@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold text-slate-900">{{ $document->exists ? 'Edit '.$document->number : 'New Purchase Request' }}</h1>
        @include('admin.procurement._errors')
        <form method="POST" action="{{ $document->exists ? route('admin.procurement.purchase-requests.update', $document) : route('admin.procurement.purchase-requests.store') }}" class="space-y-5 border border-[#E5E7EB] bg-white p-4">
            @csrf
            @if ($document->exists) @method('PUT') @endif
            <section class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="purpose" class="mb-1 block text-[11px] font-medium text-slate-700">Purpose</label>
                    <input id="purpose" name="purpose" value="{{ old('purpose', $document->purpose) }}" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="department" class="mb-1 block text-[11px] font-medium text-slate-700">Department</label>
                    <select id="department" name="department" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                        <option value="">None</option>
                        @foreach (['TECHNICAL', 'IT', 'SALES', 'PURCHASING'] as $department)
                            <option value="{{ $department }}" @selected(old('department', $document->department) === $department)>{{ $department }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="needed_by" class="mb-1 block text-[11px] font-medium text-slate-700">Needed by</label>
                    <input id="needed_by" type="date" name="needed_by" value="{{ old('needed_by', $document->needed_by?->format('Y-m-d')) }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="srf_number" class="mb-1 block text-[11px] font-medium text-slate-700">Linked SRF</label>
                    <input id="srf_number" name="srf_number" value="{{ old('srf_number', $document->srf_number) }}" maxlength="100" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
            </section>
            <div>
                <label for="notes" class="mb-1 block text-[11px] font-medium text-slate-700">Notes</label>
                <textarea id="notes" name="notes" rows="2" maxlength="10000" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('notes', $document->notes) }}</textarea>
            </div>
            @include('admin.procurement._lines', ['costField' => 'estimated_unit_cost'])
            <div class="flex justify-end gap-2">
                <a href="{{ $document->exists ? route('admin.procurement.purchase-requests.show', $document) : route('admin.procurement.purchase-requests.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Cancel</a>
                <button data-rbac-module="purchase_requests" data-rbac-action="{{ $document->exists ? 'edit' : 'create' }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Save draft</button>
            </div>
        </form>
    </div>
@endsection
