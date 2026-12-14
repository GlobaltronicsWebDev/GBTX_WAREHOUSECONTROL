@php
    $tone = match ($status) {
        'approved', 'issued', 'paid', 'converted', 'closed' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'rejected', 'cancelled', 'declined' => 'border-rose-200 bg-rose-50 text-rose-700',
        'submitted', 'pending', 'for_approval' => 'border-blue-200 bg-blue-50 text-blue-700',
        'on_hold' => 'border-amber-200 bg-amber-50 text-amber-700',
        default => 'border-slate-200 bg-slate-50 text-slate-600',
    };
    $label = match ($status) {
        'approved', 'completed', 'verified' => 'Approved',
        'declined' => 'Declined',
        'rejected' => 'Rejected',
        'on_hold' => 'On Hold',
        'for_approval', 'pending' => 'Pending',
        default => ucfirst(str_replace('_', ' ', (string) $status)),
    };
@endphp
<span class="whitespace-nowrap border px-1.5 py-0.5 text-[10px] {{ $tone }}">{{ $label }}</span>
