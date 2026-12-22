<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class RoleController extends Controller
{
    /**
     * Display a listing of system and custom roles in the merged Admin Credentials hub.
     */
    public function index(Request $request): RedirectResponse
    {
        return redirect()->route('admin.settings.rbac');
    }

    /**
     * Store a newly created role.
     */
    public function store(Request $request): RedirectResponse
    {
        abort(403, 'The eight department roles are fixed. Configure permissions in RBAC settings.');
    }

    /**
     * Update the specified role.
     */
    public function update(Request $request, Role $role): RedirectResponse
    {
        abort(403, 'Department role definitions are fixed. Configure permissions in RBAC settings.');
    }

    /**
     * Remove the specified role from storage.
     */
    public function destroy(Request $request, Role $role): RedirectResponse
    {
        abort(403, 'Department roles cannot be deleted.');
    }
}
