<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Module;
use App\Models\RbacAuditLog;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\User;
use App\Support\RbacPermissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RbacController extends Controller
{
    public function __construct(private readonly RbacPermissionService $permissions) {}

    public function index(): View
    {
        return view('admin.settings.rbac');
    }

    public function mePermissions(Request $request): JsonResponse
    {
        $user = $request->user()->loadMissing(['role.department', 'branches:id,name']);
        $role = $this->permissions->roleForUser($user);

        return response()->json([
            'user_id' => $user->id,
            'role' => $role === null ? null : [
                'id' => $role->id,
                'code' => $role->code,
                'name' => $role->name,
                'department' => $role->department?->name,
            ],
            'permissions' => $role ? $this->permissions->permissionsForRole($role->id) : [],
            'branch_ids' => $user->branches->modelKeys(),
        ]);
    }

    public function roles(): JsonResponse
    {
        $roles = Role::query()
            ->whereNotNull('code')
            ->with('department:id,name')
            ->withCount('rbacUsers as users_count')
            ->orderBy('code')
            ->get()
            ->map(fn (Role $role): array => [
                'id' => $role->id,
                'code' => $role->code,
                'name' => $role->name,
                'description' => $role->description,
                'department' => $role->department?->name,
                'is_system_locked' => $role->is_system_locked,
                'users_count' => $role->users_count,
            ]);

        return response()->json(['data' => $roles]);
    }

    public function rolePermissions(Role $role): JsonResponse
    {
        abort_if($role->code === null, 404);

        $permissions = $role->permissions()->with('module')->get()->keyBy('module.slug');
        $modules = Module::query()
            ->orderBy('group_name')
            ->orderBy('id')
            ->get()
            ->map(fn (Module $module): array => [
                'id' => $module->id,
                'slug' => $module->slug,
                'group_name' => $module->group_name,
                'label' => $module->label,
                'can_view' => (bool) ($permissions->get($module->slug)?->can_view ?? false),
                'can_create' => (bool) ($permissions->get($module->slug)?->can_create ?? false),
                'can_edit' => (bool) ($permissions->get($module->slug)?->can_edit ?? false),
                'can_delete' => (bool) ($permissions->get($module->slug)?->can_delete ?? false),
                'can_approve' => (bool) ($permissions->get($module->slug)?->can_approve ?? false),
                'scope' => $permissions->get($module->slug)?->scope ?? 'NONE',
            ]);

        return response()->json([
            'role' => ['id' => $role->id, 'code' => $role->code, 'name' => $role->name],
            'modules' => $modules,
        ]);
    }

    public function updateRolePermissions(Request $request, Role $role): JsonResponse
    {
        abort_if($role->code === null, 404);
        $validated = $request->validate([
            'permissions' => ['required', 'array'],
            'permissions.*.can_view' => ['required', 'boolean'],
            'permissions.*.can_create' => ['required', 'boolean'],
            'permissions.*.can_edit' => ['required', 'boolean'],
            'permissions.*.can_delete' => ['required', 'boolean'],
            'permissions.*.can_approve' => ['required', 'boolean'],
            'permissions.*.scope' => ['required', Rule::in(['ALL', 'BRANCH', 'OWN', 'NONE'])],
        ]);

        $modules = Module::query()->get()->keyBy('id');
        $submittedIds = array_map('intval', array_keys($validated['permissions']));
        if (array_diff($modules->modelKeys(), $submittedIds) !== []
            || array_diff($submittedIds, $modules->modelKeys()) !== []) {
            throw ValidationException::withMessages([
                'permissions' => 'Submit one permission entry for every current module.',
            ]);
        }

        $settingsModule = $modules->firstWhere('slug', 'settings_users_roles');
        if ($role->code === 'ADMIN'
            && $settingsModule !== null
            && (! filter_var($validated['permissions'][$settingsModule->id]['can_view'], FILTER_VALIDATE_BOOLEAN)
                || $validated['permissions'][$settingsModule->id]['scope'] === 'NONE')) {
            throw ValidationException::withMessages([
                'permissions' => 'ADMIN must retain view access to Users, Roles & Permissions.',
            ]);
        }

        $oldValues = $role->permissions()
            ->with('module:id,slug')
            ->get()
            ->mapWithKeys(fn (RolePermission $permission): array => [
                $permission->module->slug => $this->permissionValues($permission),
            ])
            ->all();

        $newValues = [];
        DB::transaction(function () use ($validated, $modules, $role, $oldValues, &$newValues): void {
            foreach ($validated['permissions'] as $moduleId => $values) {
                $module = $modules->get((int) $moduleId);
                $newValues[$module->slug] = [
                    'can_view' => (bool) $values['can_view'],
                    'can_create' => (bool) $values['can_create'],
                    'can_edit' => (bool) $values['can_edit'],
                    'can_delete' => (bool) $values['can_delete'],
                    'can_approve' => (bool) $values['can_approve'],
                    'scope' => $values['scope'],
                ];

                RolePermission::updateOrCreate(
                    ['role_id' => $role->id, 'module_id' => $module->id],
                    $newValues[$module->slug],
                );
            }

            if ($oldValues !== $newValues) {
                $this->audit('PERMISSION_UPDATED', Role::class, (string) $role->id, $oldValues, $newValues);
            }
        });

        $this->permissions->invalidateRole($role->id);

        return response()->json(['message' => 'Permissions saved.', 'permissions' => $newValues]);
    }

    public function users(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $users = User::query()
            ->with(['role:id,code,name', 'department:id,name', 'branches:id,name'])
            ->when($validated['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(fn (Builder $query) => $query
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%"));
            })
            ->orderBy('name')
            ->paginate($validated['per_page'] ?? 25);

        return response()->json([
            'data' => $users->getCollection()->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'role_code' => $user->role?->code,
                'role_name' => $user->role?->name,
                'department' => $user->department?->name,
                'is_active' => $user->is_active,
                'branch_ids' => $user->branches->modelKeys(),
            ]),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
            'roles' => Role::query()->whereNotNull('code')->orderBy('code')->get(['id', 'code', 'name']),
            'branches' => Branch::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function updateUserAccess(Request $request, User $user): JsonResponse
    {
        $validated = $request->validate([
            'role_id' => ['required', 'integer', Rule::exists('roles', 'id')->whereNotNull('code')],
            'is_active' => ['required', 'boolean'],
            'branch_ids' => ['present', 'array'],
            'branch_ids.*' => ['integer', 'distinct', Rule::exists('branches', 'id')],
        ]);
        $role = Role::query()->whereNotNull('code')->findOrFail($validated['role_id']);
        $branchIds = array_map('intval', $validated['branch_ids']);

        if ($role->code === 'WAREHOUSE' && $branchIds === []) {
            throw ValidationException::withMessages(['branch_ids' => 'Assign at least one branch to a WAREHOUSE user.']);
        }

        if ($role->code !== 'WAREHOUSE' && $branchIds !== []) {
            throw ValidationException::withMessages(['branch_ids' => 'Branch assignments are only available for the WAREHOUSE role.']);
        }

        $oldRoleId = $user->role_id;
        $oldIsActive = (bool) $user->is_active;
        $oldBranchIds = $user->branches()->orderBy('branches.id')->pluck('branches.id')->map(fn ($id): int => (int) $id)->all();
        sort($branchIds);

        DB::transaction(function () use ($user, $role, $branchIds, $oldRoleId, $oldIsActive, $oldBranchIds, $validated): void {
            if ($oldRoleId !== $role->id || ($oldIsActive && ! $validated['is_active'])) {
                $activeAdminCount = User::query()
                    ->where('is_active', true)
                    ->whereHas('role', fn (Builder $query) => $query->where('code', 'ADMIN'))
                    ->lockForUpdate()
                    ->count();

                $wouldRemoveAdmin = $user->role?->code === 'ADMIN'
                    && ($role->code !== 'ADMIN' || ! $validated['is_active']);
                if ($wouldRemoveAdmin && $activeAdminCount <= 1) {
                    throw ValidationException::withMessages([
                        'role_id' => 'At least one active ADMIN account must remain assigned.',
                    ]);
                }
            }

            $user->forceFill([
                'role_id' => $role->id,
                'department_id' => $role->department_id,
                'is_active' => $validated['is_active'],
            ])->save();
            $user->roles()->sync([$role->id]);
            $user->branches()->sync($branchIds);

            if ($oldRoleId !== $role->id) {
                $this->audit('USER_ROLE_CHANGED', User::class, (string) $user->id, [
                    'role_id' => $oldRoleId,
                ], [
                    'role_id' => $role->id,
                    'role_code' => $role->code,
                ]);
            }

            if ($oldIsActive !== (bool) $validated['is_active']) {
                $this->audit('USER_STATUS_CHANGED', User::class, (string) $user->id, [
                    'is_active' => $oldIsActive,
                ], [
                    'is_active' => (bool) $validated['is_active'],
                ]);
            }

            if ($oldBranchIds !== $branchIds) {
                $this->audit('BRANCH_ASSIGNED', User::class, (string) $user->id, [
                    'branch_ids' => $oldBranchIds,
                ], [
                    'branch_ids' => $branchIds,
                ]);
            }
        });

        return response()->json(['message' => 'User access updated.']);
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $filters = $request->validate([
            'action' => ['nullable', 'string', 'max:80'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $logs = RbacAuditLog::query()
            ->with('actor:id,name,email')
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->where('target_type', 'like', "%{$search}%")
                        ->orWhere('target_id', 'like', "%{$search}%")
                        ->orWhereHas('actor', fn (Builder $actor) => $actor
                            ->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%"));
                });
            })
            ->latest('created_at')
            ->paginate($filters['per_page'] ?? 25);

        return response()->json($logs);
    }

    /**
     * @return array<string, bool|string>
     */
    private function permissionValues(RolePermission $permission): array
    {
        return [
            'can_view' => $permission->can_view,
            'can_create' => $permission->can_create,
            'can_edit' => $permission->can_edit,
            'can_delete' => $permission->can_delete,
            'can_approve' => $permission->can_approve,
            'scope' => $permission->scope,
        ];
    }

    private function audit(string $action, string $targetType, string $targetId, array $oldValue, array $newValue): void
    {
        RbacAuditLog::query()->create([
            'actor_user_id' => auth()->id(),
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId,
            'old_value' => $oldValue,
            'new_value' => $newValue,
        ]);
    }
}
