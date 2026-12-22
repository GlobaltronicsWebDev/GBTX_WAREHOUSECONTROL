@extends('layouts.operations-dashboard')

@section('title', 'Requisition '.$srfNumber)
@section('breadcrumb', 'Requisitions / '.$srfNumber)

@section('content')
    <div class="mx-auto max-w-5xl space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h1 class="font-mono text-[20px] font-semibold text-slate-900">{{ $srfNumber }}</h1>
                <p class="mt-1 text-[12px] text-slate-500">{{ $first->project_name }} · {{ $first->client ?: 'No client' }} · {{ $first->department ?: 'TECHNICAL' }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @include('admin.procurement._status', ['status' => $first->status])
                <a href="{{ route('admin.srf.pdf', urlencode($srfNumber)) }}" target="_blank" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] text-slate-700">Open form</a>
                @if (in_array($first->status, ['approved', 'completed', 'verified'], true))
                    <a href="{{ route('admin.procurement.purchase-requests.create', ['srf' => $srfNumber]) }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white">Create purchase request</a>
                    <a href="{{ route('admin.procurement.purchase-orders.create', ['srf_number' => $srfNumber]) }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] font-medium text-slate-700">Create purchase order</a>
                @endif
            </div>
        </div>
        <section class="grid gap-3 border border-[#E5E7EB] bg-white p-4 text-[12px] sm:grid-cols-4">
            <div><p class="text-[10px] uppercase text-slate-500">SSO</p><p class="mt-1">{{ $first->sso_number }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Needed</p><p class="mt-1">{{ $first->date_needed?->format('Y-m-d') ?: 'Not set' }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Prepared by</p><p class="mt-1">{{ $first->prepared_by }}</p></div>
            <div><p class="text-[10px] uppercase text-slate-500">Reviewed by</p><p class="mt-1">{{ $first->verified_by_name ?: 'Not reviewed' }}</p></div>
        </section>
        @if ($first->notes || $first->verification_notes)
            <p class="border border-[#E5E7EB] bg-white px-4 py-3 text-[12px] text-slate-700">{{ $first->verification_notes ?: $first->notes }}</p>
        @endif
        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-140 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500">
                    <tr><th class="px-3 py-2">Model</th><th class="px-3 py-2">Description</th><th class="px-3 py-2 text-right">Qty</th><th class="px-3 py-2">Remarks</th></tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @foreach ($items as $item)
                        <tr>
                            <td class="px-3 py-3">{{ $item->item_model }}</td>
                            <td class="px-3 py-3">{{ $item->item_description ?: '—' }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($item->quantity) }} {{ $item->uom ?: 'PCS' }}</td>
                            <td class="px-3 py-3">{{ $item->remarks ?: '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if (app(\App\Support\RbacPermissionService::class)->can(auth()->user(), 'approved_srfs', 'edit') && in_array($first->status, ['pending', 'for_approval'], true))
            <div class="flex flex-wrap gap-2">
                @foreach (['approved' => 'Approve', 'declined' => 'Decline', 'on_hold' => 'Hold'] as $decision => $label)
                    <form method="POST" action="{{ route('admin.operations.installation.srf.verify', $first) }}">
                        @csrf
                        <input type="hidden" name="decision" value="{{ $decision }}">
                        <input type="hidden" name="return_to" value="procurement">
                        <button data-rbac-module="approved_srfs" data-rbac-action="edit" class="rounded-sm px-3 py-2 text-[12px] font-medium text-white {{ $decision === 'approved' ? 'bg-emerald-600' : ($decision === 'declined' ? 'bg-rose-600' : 'bg-amber-600') }}">{{ $label }}</button>
                    </form>
                @endforeach
            </div>
        @endif
    </div>
@endsection
