@extends('layouts.operations-dashboard')

@section('title', 'Audit Log')
@section('breadcrumb', 'Reports / Audit Log')

@section('content')
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <h1 class="text-[20px] font-semibold">Audit Log</h1>
        <p class="text-[11px] text-slate-500">Sensitive and free-text values are redacted. System actions have no user ID.</p>
        <p class="text-[11px] text-slate-500">Prototype: reads and login/logout are not recorded. Direct database writes, bulk operations and database cascades may not be recorded. Changes made outside a transaction may persist if audit recording fails.</p>
        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-[800px] text-left text-[11px]">
                <thead class="bg-[#F8F9FA] text-slate-500"><tr>
                    <th class="px-3 py-2">Recorded At</th><th class="px-3 py-2">Model / ID</th>
                    <th class="px-3 py-2">Action</th><th class="px-3 py-2">User ID</th>
                    <th class="px-3 py-2">Before</th><th class="px-3 py-2">After</th>
                </tr></thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="px-3 py-2">{{ $log->created_at?->format('Y-m-d H:i:s') }}</td>
                            <td class="px-3 py-2">{{ class_basename($log->subject_type) }} / {{ $log->subject_id }}</td>
                            <td class="px-3 py-2">{{ $log->event }}</td>
                            <td class="px-3 py-2">{{ $log->actor_id ?? 'System' }}</td>
                            <td class="px-3 py-2">{{ json_encode($log->old_values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}</td>
                            <td class="px-3 py-2">{{ json_encode($log->new_values, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No audit entries.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $logs->links() }}
    </div>
@endsection
