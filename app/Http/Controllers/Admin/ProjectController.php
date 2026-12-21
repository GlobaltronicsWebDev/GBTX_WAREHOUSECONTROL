<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportShipment;
use App\Models\Project;
use App\Models\SrfRequisition;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['planning', 'active', 'on_hold', 'completed', 'cancelled'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';

        $projects = Project::query()
            ->withCount(['srfRequisitions', 'importShipments'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('client', 'like', "%{$search}%");
            }))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.projects.index', compact('projects', 'search', 'status'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->canManageProjects(), 403);

        return view('admin.projects.form', ['project' => new Project]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);
        $validated = $this->validateProject($request);
        $validated['created_by'] = $request->user()->id;
        $validated['updated_by'] = $request->user()->id;
        $project = Project::query()->create($validated);

        return redirect()->route('admin.projects.show', $project)->with('status', 'Project created successfully.');
    }

    public function show(Project $project): View
    {
        $srfCount = SrfRequisition::query()
            ->where('project_id', $project->id)
            ->distinct('srf_number')
            ->count('srf_number');

        return view('admin.projects.show', [
            'project' => $project,
            'srfCount' => $srfCount,
            'shipmentCount' => $project->importShipments()->count(),
            'shipments' => ImportShipment::query()->where('project_id', $project->id)->withCount('lines')->latest()->limit(10)->get(),
            'requisitions' => SrfRequisition::query()->where('project_id', $project->id)->latest()->limit(10)->get(),
        ]);
    }

    public function edit(Request $request, Project $project): View
    {
        abort_unless($request->user()->canManageProjects(), 403);

        return view('admin.projects.form', compact('project'));
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        abort_unless($request->user()->canManageProjects(), 403);
        $validated = $this->validateProject($request, $project);
        $validated['updated_by'] = $request->user()->id;
        $project->update($validated);

        return redirect()->route('admin.projects.show', $project)->with('status', 'Project updated successfully.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProject(Request $request, ?Project $project = null): array
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code', '')))]);

        return $request->validate([
            'code' => ['required', 'string', 'max:40', Rule::unique('projects', 'code')->ignore($project?->id)],
            'name' => ['required', 'string', 'max:255'],
            'client' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['planning', 'active', 'on_hold', 'completed', 'cancelled'])],
            'start_date' => ['nullable', 'date'],
            'target_date' => ['nullable', 'date', 'after_or_equal:start_date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
    }
}
