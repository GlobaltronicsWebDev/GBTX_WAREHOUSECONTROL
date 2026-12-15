<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Company;
use App\Models\Department;
use App\Models\Role;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of user accounts in the merged Admin Credentials hub.
     */
   public function index(Request $request): View
{
    /** @var \App\Models\User|null $user */
    $user = Auth::user();
    if ($user) {
        $user->loadMissing('roles');
    }

    $activeTab = 'users';

    $search = $request->query('search');
    $roleFilter = $request->query('role');

    $usersQuery = User::with(['roles', 'department', 'company'])->latest();

    if ($search) {
        $usersQuery->where(function ($query) use ($search) {
            $query->where('name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%");
        });
    }

    if ($roleFilter) {
        $usersQuery->whereHas('roles', function ($query) use ($roleFilter) {
            $query->where('roles.id', $roleFilter)
                ->orWhere('roles.slug', $roleFilter);
        });
    }

    $users = $usersQuery->paginate(12)->withQueryString();
    $roles = Role::withCount('users')
        ->orderByDesc('is_system')
        ->orderBy('name')
        ->get();
    $departments = Department::orderBy('name')->get();
    $companies = Company::orderBy('name')->get();

    $totalUsers = User::count();
    $totalRoles = $roles->count();
    $adminCount = User::whereHas('roles', function ($query) {
        $query->whereIn('slug', ['it-admin', 'warehouse-admin']);
    })->count();
    $staffCount = User::whereHas('roles', function ($query) {
        $query->where('slug', 'warehouse-staff');
    })->count();
    $recentUsers = User::with('roles')
        ->latest()
        ->take(6)
        ->get();

    return view('admin.settings.credentials', [
        'user' => $user,
        'users' => $users,
        'roles' => $roles,
        'departments' => $departments,
        'companies' => $companies,
        'totalUsers' => $totalUsers,
        'totalRoles' => $totalRoles,
        'adminCount' => $adminCount,
        'staffCount' => $staffCount,
        'recentUsers' => $recentUsers,
        'search' => $search,
        'selectedRole' => $roleFilter,
        'activeTab' => $activeTab,
    ]);
}

/**
 * Store a newly created user account.
 */
public function store(Request $request): RedirectResponse
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
        'password' => ['required', 'string', 'min:8'],
        'roles' => ['nullable', 'array'],
        'roles.*' => ['exists:roles,id'],
        'department_id' => ['nullable', Rule::exists('departments', 'id')],
        'company_id' => ['nullable', Rule::exists('companies', 'id')],
    ]);

    $roleIds = array_map('intval', $validated['roles'] ?? []);

    $user = DB::transaction(function () use ($validated, $roleIds): User {
        $createdUser = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'department_id' => $validated['department_id'] ?? null,
            'company_id' => $validated['company_id'] ?? null,
        ]);

        if (! empty($roleIds)) {
            $createdUser->roles()->sync($roleIds);
            AuditLog::recordRoleChange($createdUser, [], $createdUser->roles()->pluck('roles.id')->all());
        }

        return $createdUser;
    });

    try {
        event(new Registered($user));
    } catch (\Throwable $e) {
        report($e);

        return redirect()->route('admin.users.index')
            ->with('status', "User account '{$user->name}' was created, though the registration notification could not be sent.");
    }

    return redirect()->route('admin.users.index')
        ->with('status', "User account '{$user->name}' was successfully created.");
}

/**
 * Update the specified user account.
 */
public function update(Request $request, User $user): RedirectResponse
{
    $validated = $request->validate([
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
        'password' => ['nullable', 'string', 'min:8'],
        'roles' => ['nullable', 'array'],
        'roles.*' => ['exists:roles,id'],
        'department_id' => ['nullable', Rule::exists('departments', 'id')],
        'company_id' => ['nullable', Rule::exists('companies', 'id')],
    ]);

    $nextRoleIds = array_map('intval', $validated['roles'] ?? []);

    // Prevent removing last admin role if this is the only IT admin
    $itAdminRole = Role::where('slug', 'it-admin')->first();
    if ($itAdminRole && $user->roles->contains($itAdminRole->id) && ! in_array((int) $itAdminRole->id, $nextRoleIds, true)) {
        $otherItAdmins = User::whereHas('roles', fn ($q) => $q->where('slug', 'it-admin'))
            ->where('id', '!=', $user->id)
            ->count();

        if ($otherItAdmins === 0) {
            return back()->withErrors(['error' => 'Cannot remove IT Administrator role: at least one active IT Admin must remain in the system.']);
        }
    }

    $emailChanged = $user->email !== $validated['email'];
    $verificationFailed = false;

    DB::transaction(function () use ($user, $validated, $nextRoleIds, $emailChanged, &$verificationFailed): void {
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        if ($emailChanged) {
            $user->email_verified_at = null;
        }
        $user->department_id = $validated['department_id'] ?? null;
        $user->company_id = $validated['company_id'] ?? null;

        if (! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        $before = $user->roles()->pluck('roles.id')->map(fn ($id) => (int) $id)->all();
        $user->roles()->sync($nextRoleIds);
        $after = $user->roles()->pluck('roles.id')->map(fn ($id) => (int) $id)->all();

        if ($before !== $after) {
            AuditLog::recordRoleChange($user, $before, $after);
        }

        if ($emailChanged && method_exists($user, 'trySendEmailVerificationNotification')) {
            $verificationFailed = ! $user->trySendEmailVerificationNotification();
        }
    });

    $redirect = redirect()->route('admin.users.index')
        ->with('status', "User account '{$user->name}' was successfully updated.");

    if ($verificationFailed) {
        $redirect->withErrors(['email' => 'User updated, but the verification email could not be sent. Check mail configuration.']);
    }

    return $redirect;
}

/**
 * Remove the specified user account.
 */
public function destroy(Request $request, User $user): RedirectResponse
{
    if (Auth::id() === $user->id) {
        return back()->withErrors(['error' => 'You cannot delete your own currently active administrator account.']);
    }

    // Prevent deleting the last remaining IT admin
    if ($user->hasRole('it-admin')) {
        $totalItAdmins = User::whereHas('roles', fn ($q) => $q->where('slug', 'it-admin'))->count();
        if ($totalItAdmins <= 1) {
            return back()->withErrors(['error' => 'Cannot delete this user because they are the last remaining IT Administrator in the system.']);
        }
    }

    $userName = $user->name;

    DB::transaction(function () use ($user): void {
        $before = $user->roles()->pluck('roles.id')->all();
        $user->roles()->detach();
        AuditLog::recordRoleChange($user, $before, []);
        $user->delete();
    });

    return redirect()->route('admin.users.index')
        ->with('status', "User '{$userName}' has been deleted successfully.");
}
}