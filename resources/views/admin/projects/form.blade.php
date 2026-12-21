@extends('layouts.operations-dashboard')

@section('title', $project->exists ? 'Edit Project' : 'New Project')
@section('breadcrumb', 'Projects / '.($project->exists ? $project->code : 'New'))

@section('content')
    <div class="mx-auto max-w-4xl space-y-4 px-3 py-4 sm:px-5">
        <div>
            <h1 class="text-[20px] font-semibold text-slate-900">{{ $project->exists ? 'Edit '.$project->code : 'Create Project' }}</h1>
            <p class="mt-1 text-[12px] text-slate-500">Projects connect SRFs and import shipments; project records are retained for audit history.</p>
        </div>
        @if ($errors->any())
            <div role="alert" class="border border-red-200 bg-red-50 px-3 py-2 text-[12px] text-red-700">{{ $errors->first() }}</div>
        @endif
        <form method="POST" action="{{ $project->exists ? route('admin.projects.update', $project) : route('admin.projects.store') }}" class="space-y-4 border border-[#E5E7EB] bg-white p-4">
            @csrf
            @if ($project->exists) @method('PUT') @endif
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="text-[11px] font-medium text-slate-700">Project code
                    <input name="code" value="{{ old('code', $project->code) }}" maxlength="40" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Project name
                    <input name="name" value="{{ old('name', $project->name) }}" maxlength="255" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Client
                    <input name="client" value="{{ old('client', $project->client) }}" maxlength="255" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Status
                    <select name="status" required class="mt-1 w-full rounded-sm border border-[#E5E7EB] bg-white px-3 py-2 text-[12px]">
                        @foreach (['planning', 'active', 'on_hold', 'completed', 'cancelled'] as $status)
                            <option value="{{ $status }}" @selected(old('status', $project->status ?: 'planning') === $status)>{{ str_replace('_', ' ', ucfirst($status)) }}</option>
                        @endforeach
                    </select>
                </label>
                <label class="text-[11px] font-medium text-slate-700">Start date
                    <input type="date" name="start_date" value="{{ old('start_date', $project->start_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
                <label class="text-[11px] font-medium text-slate-700">Target completion
                    <input type="date" name="target_date" value="{{ old('target_date', $project->target_date?->format('Y-m-d')) }}" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">
                </label>
            </div>
            <label class="block text-[11px] font-medium text-slate-700">Notes
                <textarea name="notes" rows="4" maxlength="5000" class="mt-1 w-full rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">{{ old('notes', $project->notes) }}</textarea>
            </label>
            <div class="flex justify-end gap-2 border-t border-[#E5E7EB] pt-3">
                <a href="{{ $project->exists ? route('admin.projects.show', $project) : route('admin.projects.index') }}" class="rounded-sm border border-[#E5E7EB] px-3 py-2 text-[12px]">Cancel</a>
                <button class="rounded-sm bg-[#2563EB] px-3 py-2 text-[12px] font-medium text-white hover:bg-blue-700">Save Project</button>
            </div>
        </form>
    </div>
@endsection
