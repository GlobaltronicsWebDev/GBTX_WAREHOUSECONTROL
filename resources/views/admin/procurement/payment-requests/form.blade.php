@extends('layouts.operations-dashboard')

@section('title', $document->exists ? $document->number : 'New Payment Request')
@section('breadcrumb', 'Payment Requests / '.($document->exists ? $document->number : 'New'))

@section('content')
    <div class="mx-auto max-w-4xl space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold text-slate-900">{{ $document->exists ? 'Edit '.$document->number : 'New Payment Request' }}</h1>
        @include('admin.procurement._errors')
        <form method="POST" action="{{ $document->exists ? route('admin.procurement.payment-requests.update', $document) : route('admin.procurement.payment-requests.store') }}" class="space-y-5 border border-[#E5E7EB] bg-white p-4">
            @csrf
            @if ($document->exists) @method('PUT') @endif
            <section class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="purchase_order_id" class="mb-1 block text-[11px] font-medium text-slate-700">Purchase order</label>
                    <select id="purchase_order_id" name="purchase_order_id" required class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                        <option value="">Select an issued or closed purchase order</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->id }}" @selected((string) old('purchase_order_id', $document->purchase_order_id) === (string) $order->id)>
                                {{ $order->number }} — {{ $order->supplier_name }} · Balance {{ number_format($order->balance($document->id ?: null), 2) }}
                            </option>
                        @endforeach
                    </select>
                    @if ($orders->isEmpty())
                        <p class="mt-1 text-[11px] text-amber-700">There are no payable purchase orders yet. Issue or close an order before requesting payment.</p>
                    @endif
                </div>
                <div>
                    <label for="payee" class="mb-1 block text-[11px] font-medium text-slate-700">Payee</label>
                    <input id="payee" name="payee" value="{{ old('payee', $document->payee) }}" required maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="amount" class="mb-1 block text-[11px] font-medium text-slate-700">Amount</label>
                    <input id="amount" type="number" min="0.01" step="0.01" name="amount" value="{{ old('amount', $document->amount) }}" required class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="due_date" class="mb-1 block text-[11px] font-medium text-slate-700">Due date</label>
                    <input id="due_date" type="date" name="due_date" value="{{ old('due_date', $document->due_date?->format('Y-m-d')) }}" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
                <div>
                    <label for="purpose" class="mb-1 block text-[11px] font-medium text-slate-700">Purpose</label>
                    <input id="purpose" name="purpose" value="{{ old('purpose', $document->purpose) }}" maxlength="255" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </div>
            </section>
            <div>
                <label for="notes" class="mb-1 block text-[11px] font-medium text-slate-700">Notes</label>
                <textarea id="notes" name="notes" rows="3" maxlength="10000" class="w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('notes', $document->notes) }}</textarea>
            </div>
            <div class="flex justify-end gap-2">
                <a href="{{ $document->exists ? route('admin.procurement.payment-requests.show', $document) : route('admin.procurement.payment-requests.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Cancel</a>
                <button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Save draft</button>
            </div>
        </form>
    </div>
@endsection
