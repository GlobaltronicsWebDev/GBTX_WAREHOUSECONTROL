@extends('layouts.operations-dashboard')

@section('title', 'Projects')
@section('breadcrumb', 'Projects')

@section('content')
    @php($permissions = app(\App\Support\RbacPermissionService::class))
    <div class="space-y-4 px-3 py-4 sm:px-5">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E5E7EB] pb-3">
            <div>
                <h1 class="text-[20px] font-semibold text-slate-900">Projects</h1>
                <p class="mt-1 text-[12px] text-slate-500">Maintain the project register used by requisitions and import shipments.</p>
            </div>
            @if ($permissions->can(Auth::user(), 'projects', 'create'))
                <a href="{{ route('admin.projects.create') }}" class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700">New Project</a>
            @endif
        </div>

        @if (session('status'))
            <div role="status" class="border border-emerald-200 bg-emerald-50 px-3 py-2 text-[12px] text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">{{ $errors->first() }}</div>
        @endif

        <form method="GET" class="flex flex-wrap gap-2">
            <label for="project-search" class="sr-only">Search projects</label>
            <input id="project-search" name="search" value="{{ $search }}" placeholder="Search code, project, or client" class="min-w-52 flex-1 rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
            <label for="project-status" class="sr-only">Filter by status</label>
            <select id="project-status" name="status" class="rounded-sm border border-[#E5E7EB] bg-white px-3 py-2 text-[12px]">
                <option value="">All statuses</option>
                @foreach (['planning', 'active', 'on_hold', 'completed', 'cancelled'] as $projectStatus)
                    <option value="{{ $projectStatus }}" @selected($status === $projectStatus)>{{ str_replace('_', ' ', ucfirst($projectStatus)) }}</option>
                @endforeach
            </select>
            <button type="submit" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px] text-slate-700 hover:bg-[#F8F9FA]">Filter</button>
        </form>

        <div class="overflow-x-auto border border-[#E5E7EB] bg-white">
            <table class="w-full min-w-180 text-left text-[12px]">
                <thead class="bg-[#F8F9FA] text-slate-500">
                    <tr>
                        <th class="px-3 py-2">Project code</th>
                        <th class="px-3 py-2">Project / client</th>
                        <th class="px-3 py-2">Status</th>
                        <th class="px-3 py-2">Target date</th>
                        <th class="px-3 py-2 text-right">SRF lines</th>
                        <th class="px-3 py-2 text-right">Imports</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E5E7EB]">
                    @forelse ($projects as $project)
                        <tr>
                            <td class="whitespace-nowrap px-3 py-3 font-mono"><a href="{{ route('admin.projects.show', $project) }}" class="font-medium text-[#2563EB] hover:underline">{{ $project->code }}</a></td>
                            <td class="px-3 py-3">{{ $project->name }}<span class="mt-0.5 block text-[11px] text-slate-500">{{ $project->client ?: 'No client recorded' }}</span></td>
                            <td class="px-3 py-3">{{ str_replace('_', ' ', ucfirst($project->status)) }}</td>
                            <td class="px-3 py-3">{{ $project->target_date?->format('Y-m-d') ?: '—' }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($project->srf_requisitions_count) }}</td>
                            <td class="px-3 py-3 text-right tabular-nums">{{ number_format($project->import_shipments_count) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-3 py-8 text-center text-slate-500">No projects match this search.</td></tr>
                    @endforelse
                </tbody>
            </table>
            @if ($projects->hasPages())
                <div class="border-t border-[#E5E7EB] px-3 py-2">{{ $projects->links() }}</div>
            @endif
        </div>
    </div>
@endsection
