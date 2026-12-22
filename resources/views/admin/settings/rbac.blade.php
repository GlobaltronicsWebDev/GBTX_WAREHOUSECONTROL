@extends('layouts.operations-dashboard')

@section('title', 'Role Access Control')
@section('breadcrumb', 'Settings / Role Access')

@section('content')
    @php($canManageRbac = app(\App\Support\RbacPermissionService::class)->isAdmin(auth()->user()))

    <div class="space-y-4 px-3 py-4 sm:px-5">
        <section class="flex flex-col gap-3 border-b border-[#E5E7EB] pb-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h1 class="text-[16px] font-semibold text-slate-900 dark:text-slate-100">Role-Based Access Control</h1>
                <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-300">Manage the eight department roles, branch assignments, and access history.</p>
            </div>
            <div id="rbacStatus" class="hidden border px-3 py-2 text-[11px]" role="status" aria-live="polite"></div>
        </section>

        <div class="flex flex-wrap gap-2 border-b border-[#E5E7EB] pb-2" role="tablist" aria-label="RBAC settings">
            <button type="button" class="rbac-tab rounded-sm bg-[#2563EB] px-3 py-2 text-[11px] font-medium text-white" data-tab="permissions" role="tab" aria-selected="true">Roles &amp; Permissions</button>
            <button type="button" class="rbac-tab rounded-sm border border-[#E5E7EB] px-3 py-2 text-[11px] text-slate-700 dark:text-slate-200" data-tab="users" role="tab" aria-selected="false">Users &amp; Branches</button>
            <button type="button" class="rbac-tab rounded-sm border border-[#E5E7EB] px-3 py-2 text-[11px] text-slate-700 dark:text-slate-200" data-tab="audit" role="tab" aria-selected="false">Audit Log</button>
        </div>

        <section id="rbacPanel-permissions" class="rbac-panel space-y-3" role="tabpanel">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <label class="block text-[11px] font-medium text-slate-600 dark:text-slate-300">
                    Department role
                    <select id="rbacRoleSelect" class="mt-1 h-9 min-w-64 border border-[#E5E7EB] bg-white px-2 text-[12px] dark:border-slate-600 dark:bg-slate-900"></select>
                </label>
                @if ($canManageRbac)
                    <button id="savePermissions" type="button" class="h-9 bg-[#2563EB] px-4 text-[11px] font-medium text-white hover:bg-blue-700">Save Changes</button>
                @endif
            </div>
            <div id="permissionGrid" class="overflow-x-auto border border-[#E5E7EB] bg-white dark:border-slate-700 dark:bg-slate-900"></div>
        </section>

        <section id="rbacPanel-users" class="rbac-panel hidden space-y-3" role="tabpanel">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">User &amp; Branch Management</h2>
                <label class="sr-only" for="rbacUserSearch">Search users</label>
                <input id="rbacUserSearch" type="search" placeholder="Search users..." class="h-8 w-56 border border-[#E5E7EB] px-2 text-[11px] dark:border-slate-600 dark:bg-slate-900">
            </div>
            <div id="rbacUsersTable" class="overflow-x-auto border border-[#E5E7EB] bg-white dark:border-slate-700 dark:bg-slate-900"></div>
        </section>

        <section id="rbacPanel-audit" class="rbac-panel hidden space-y-3" role="tabpanel">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-[13px] font-semibold text-slate-900 dark:text-slate-100">Access Change History</h2>
                <label class="sr-only" for="rbacAuditSearch">Search audit log</label>
                <input id="rbacAuditSearch" type="search" placeholder="Search actor or target..." class="h-8 w-56 border border-[#E5E7EB] px-2 text-[11px] dark:border-slate-600 dark:bg-slate-900">
            </div>
            <div id="rbacAuditTable" class="overflow-x-auto border border-[#E5E7EB] bg-white dark:border-slate-700 dark:bg-slate-900"></div>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        (() => {
            const csrf = document.querySelector('meta[name="csrf-token"]').content;
            const canManage = @json($canManageRbac);
            const actions = ['view', 'create', 'edit', 'delete', 'approve'];
            const roleSelect = document.getElementById('rbacRoleSelect');
            const statusBox = document.getElementById('rbacStatus');
            let roles = [];
            let branches = [];
            let activeRoleId = null;
            let permissionRows = [];

            const showStatus = (message, failed = false) => {
                statusBox.textContent = message;
                statusBox.className = `border px-3 py-2 text-[11px] ${failed ? 'border-rose-200 bg-rose-50 text-rose-700' : 'border-emerald-200 bg-emerald-50 text-emerald-700'}`;
                statusBox.classList.remove('hidden');
            };

            const request = async (url, options = {}) => {
                const response = await fetch(url, {
                    ...options,
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                        ...(options.headers || {}),
                    },
                });
                const body = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const message = body.message || Object.values(body.errors || {}).flat().join(' ') || `Request failed (${response.status}).`;
                    throw new Error(message);
                }
                return body;
            };

            const element = (tag, className, text) => {
                const node = document.createElement(tag);
                if (className) node.className = className;
                if (text !== undefined) node.textContent = text;
                return node;
            };

            const loadRoleOptions = async () => {
                const response = await request('/api/admin/roles');
                roles = response.data;
                roleSelect.replaceChildren(...roles.map((role) => {
                    const option = element('option', '', `${role.code} — ${role.name} (${role.users_count})`);
                    option.value = role.id;
                    return option;
                }));
                activeRoleId = Number(roleSelect.value);
                await loadPermissions();
            };

            const loadPermissions = async () => {
                if (!activeRoleId) return;
                const response = await request(`/api/admin/roles/${activeRoleId}/permissions`);
                permissionRows = response.modules;
                renderPermissions();
            };

            const renderPermissions = () => {
                const table = document.createElement('table');
                table.className = 'w-full min-w-[980px] border-collapse text-left text-[11px]';
                const head = element('thead', 'h-9 border-b border-[#E5E7EB] bg-[#F8F9FA] text-[10px] font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300');
                const headRow = document.createElement('tr');
                ['Module', ...actions.map((action) => action[0].toUpperCase() + action.slice(1)), 'Scope'].forEach((label) => {
                    headRow.append(element('th', 'px-3 py-2', label));
                });
                head.append(headRow);
                const body = element('tbody', 'divide-y divide-[#E5E7EB] dark:divide-slate-700');
                let previousGroup = null;

                permissionRows.forEach((module) => {
                    if (module.group_name !== previousGroup) {
                        previousGroup = module.group_name;
                        const groupRow = element('tr', 'bg-[#F8F9FA] dark:bg-slate-800');
                        const groupCell = element('th', 'px-3 py-2 text-[10px] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-300', module.group_name);
                        groupCell.colSpan = 7;
                        groupRow.append(groupCell);
                        body.append(groupRow);
                    }

                    const row = element('tr', 'text-slate-700 dark:text-slate-200');
                    row.dataset.moduleId = module.id;
                    row.append(element('td', 'px-3 py-2 font-medium', module.label));
                    actions.forEach((action) => {
                        const cell = element('td', 'px-3 py-2');
                        const input = document.createElement('input');
                        input.type = 'checkbox';
                        input.dataset.permission = action;
                        input.checked = module[`can_${action}`];
                        input.disabled = !canManage;
                        input.className = 'h-4 w-4 accent-[#2563EB]';
                        input.setAttribute('aria-label', `${module.label}: ${action}`);
                        cell.append(input);
                        row.append(cell);
                    });
                    const scopeCell = element('td', 'px-3 py-2');
                    const scope = document.createElement('select');
                    scope.dataset.scope = 'true';
                    scope.className = 'h-8 border border-[#E5E7EB] bg-white px-2 text-[10px] dark:border-slate-600 dark:bg-slate-900';
                    scope.disabled = !canManage;
                    ['ALL', 'BRANCH', 'OWN', 'NONE'].forEach((value) => {
                        const option = element('option', '', value);
                        option.value = value;
                        scope.append(option);
                    });
                    scope.value = module.scope;
                    scopeCell.append(scope);
                    row.append(scopeCell);
                    body.append(row);
                });

                table.append(head, body);
                document.getElementById('permissionGrid').replaceChildren(table);
            };

            const savePermissions = async () => {
                const rows = [...document.querySelectorAll('#permissionGrid tbody tr[data-module-id]')];
                const permissions = {};
                rows.forEach((row) => {
                    const values = {};
                    row.querySelectorAll('[data-permission]').forEach((input) => {
                        values[`can_${input.dataset.permission}`] = input.checked;
                    });
                    values.scope = row.querySelector('[data-scope]').value;
                    permissions[row.dataset.moduleId] = values;
                });
                await request(`/api/admin/roles/${activeRoleId}/permissions`, {
                    method: 'PUT',
                    body: JSON.stringify({ permissions }),
                });
                showStatus('Role permissions saved.');
            };

            const loadUsers = async (search = '') => {
                const response = await request(`/api/admin/users?per_page=100&search=${encodeURIComponent(search)}`);
                branches = response.branches;
                renderUsers(response.data, response.roles);
            };

            const renderUsers = (users, availableRoles) => {
                const table = document.createElement('table');
                table.className = 'w-full min-w-[1040px] border-collapse text-left text-[11px]';
                const head = element('thead', 'h-9 border-b border-[#E5E7EB] bg-[#F8F9FA] text-[10px] font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300');
                const headRow = document.createElement('tr');
                ['User', 'Role / Department', 'Assigned Branches', 'Status', 'Action'].forEach((label) => headRow.append(element('th', 'px-3 py-2', label)));
                head.append(headRow);
                const body = element('tbody', 'divide-y divide-[#E5E7EB] dark:divide-slate-700');

                users.forEach((user) => {
                    const row = element('tr', 'align-top text-slate-700 dark:text-slate-200');
                    row.dataset.userId = user.id;
                    const identity = element('td', 'px-3 py-3');
                    identity.append(element('div', 'font-medium text-slate-900 dark:text-slate-100', user.name));
                    identity.append(element('div', 'text-[10px] text-slate-500 dark:text-slate-300', user.email));
                    row.append(identity);

                    const roleCell = element('td', 'px-3 py-3');
                    const role = document.createElement('select');
                    role.dataset.role = 'true';
                    role.className = 'h-8 min-w-48 border border-[#E5E7EB] bg-white px-2 dark:border-slate-600 dark:bg-slate-900';
                    role.disabled = !canManage;
                    availableRoles.forEach((record) => {
                        const option = element('option', '', `${record.code} — ${record.name}`);
                        option.value = record.id;
                        role.append(option);
                    });
                    role.value = user.role_id || '';
                    roleCell.append(role);
                    roleCell.append(element('div', 'mt-1 text-[10px] text-slate-500 dark:text-slate-300', user.department || 'Department not assigned'));
                    row.append(roleCell);

                    const branchCell = element('td', 'px-3 py-3');
                    const branchSelect = document.createElement('select');
                    branchSelect.multiple = true;
                    branchSelect.dataset.branches = 'true';
                    branchSelect.size = 4;
                    branchSelect.className = 'min-w-48 border border-[#E5E7EB] bg-white p-1 dark:border-slate-600 dark:bg-slate-900';
                    branchSelect.disabled = !canManage || user.role_code !== 'WAREHOUSE';
                    branches.forEach((branch) => {
                        const option = element('option', '', branch.name);
                        option.value = branch.id;
                        option.selected = user.branch_ids.includes(branch.id);
                        branchSelect.append(option);
                    });
                    role.addEventListener('change', () => {
                        branchSelect.disabled = !canManage || availableRoles.find((item) => item.id === Number(role.value))?.code !== 'WAREHOUSE';
                        if (branchSelect.disabled) [...branchSelect.options].forEach((option) => { option.selected = false; });
                    });
                    branchCell.append(branchSelect);
                    row.append(branchCell);

                    const statusCell = element('td', 'px-3 py-3');
                    const activeLabel = element('label', 'flex items-center gap-2');
                    const active = document.createElement('input');
                    active.type = 'checkbox';
                    active.checked = user.is_active;
                    active.disabled = !canManage;
                    active.dataset.active = 'true';
                    active.className = 'h-4 w-4 accent-[#2563EB]';
                    activeLabel.append(active, element('span', '', user.is_active ? 'Active' : 'Deactivated'));
                    active.addEventListener('change', () => {
                        activeLabel.lastChild.textContent = active.checked ? 'Active' : 'Deactivated';
                    });
                    statusCell.append(activeLabel);
                    row.append(statusCell);

                    const actionCell = element('td', 'px-3 py-3');
                    if (canManage) {
                        const save = element('button', 'rounded-sm bg-[#2563EB] px-3 py-2 text-[10px] font-medium text-white hover:bg-blue-700', 'Save');
                        save.type = 'button';
                        save.addEventListener('click', async () => {
                            save.disabled = true;
                            try {
                                const roleId = Number(role.value);
                                const roleCode = availableRoles.find((item) => item.id === roleId)?.code;
                                await request(`/api/admin/users/${user.id}/access`, {
                                    method: 'PATCH',
                                    body: JSON.stringify({
                                        role_id: roleId,
                                        is_active: active.checked,
                                        branch_ids: roleCode === 'WAREHOUSE' ? [...branchSelect.selectedOptions].map((option) => Number(option.value)) : [],
                                    }),
                                });
                                showStatus(`Access updated for ${user.name}.`);
                                await loadUsers(document.getElementById('rbacUserSearch').value);
                            } catch (error) {
                                showStatus(error.message, true);
                            } finally {
                                save.disabled = false;
                            }
                        });
                        actionCell.append(save);
                    } else {
                        actionCell.append(element('span', 'text-slate-400', 'Read only'));
                    }
                    row.append(actionCell);
                    body.append(row);
                });

                table.append(head, body);
                document.getElementById('rbacUsersTable').replaceChildren(table);
            };

            const loadAudit = async (search = '') => {
                const response = await request(`/api/admin/audit-logs?per_page=50&search=${encodeURIComponent(search)}`);
                const table = document.createElement('table');
                table.className = 'w-full min-w-[920px] border-collapse text-left text-[11px]';
                const head = element('thead', 'h-9 border-b border-[#E5E7EB] bg-[#F8F9FA] text-[10px] font-medium text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300');
                const headRow = document.createElement('tr');
                ['When', 'Actor', 'Action', 'Target', 'Old value', 'New value'].forEach((label) => headRow.append(element('th', 'px-3 py-2', label)));
                head.append(headRow);
                const body = element('tbody', 'divide-y divide-[#E5E7EB] dark:divide-slate-700');
                response.data.forEach((log) => {
                    const row = element('tr', 'align-top text-slate-700 dark:text-slate-200');
                    [
                        new Date(log.created_at).toLocaleString(),
                        log.actor?.name || 'System',
                        log.action,
                        `${log.target_type} #${log.target_id}`,
                        JSON.stringify(log.old_value || {}),
                        JSON.stringify(log.new_value || {}),
                    ].forEach((value) => row.append(element('td', 'max-w-64 px-3 py-2 break-all', value)));
                    body.append(row);
                });
                if (response.data.length === 0) {
                    const row = document.createElement('tr');
                    const cell = element('td', 'px-3 py-8 text-center text-slate-500', 'No access changes recorded.');
                    cell.colSpan = 6;
                    row.append(cell);
                    body.append(row);
                }
                table.append(head, body);
                document.getElementById('rbacAuditTable').replaceChildren(table);
            };

            document.querySelectorAll('.rbac-tab').forEach((button) => {
                button.addEventListener('click', async () => {
                    document.querySelectorAll('.rbac-tab').forEach((tab) => {
                        tab.setAttribute('aria-selected', String(tab === button));
                        tab.className = tab === button
                            ? 'rbac-tab rounded-sm bg-[#2563EB] px-3 py-2 text-[11px] font-medium text-white'
                            : 'rbac-tab rounded-sm border border-[#E5E7EB] px-3 py-2 text-[11px] text-slate-700 dark:text-slate-200';
                    });
                    document.querySelectorAll('.rbac-panel').forEach((panel) => panel.classList.toggle('hidden', panel.id !== `rbacPanel-${button.dataset.tab}`));
                    try {
                        if (button.dataset.tab === 'users') await loadUsers();
                        if (button.dataset.tab === 'audit') await loadAudit();
                    } catch (error) {
                        showStatus(error.message, true);
                    }
                });
            });

            roleSelect.addEventListener('change', async () => {
                activeRoleId = Number(roleSelect.value);
                try {
                    await loadPermissions();
                } catch (error) {
                    showStatus(error.message, true);
                }
            });

            document.getElementById('rbacUserSearch').addEventListener('input', (event) => {
                clearTimeout(window.rbacUserSearchTimer);
                window.rbacUserSearchTimer = setTimeout(() => loadUsers(event.target.value).catch((error) => showStatus(error.message, true)), 250);
            });
            document.getElementById('rbacAuditSearch').addEventListener('input', (event) => {
                clearTimeout(window.rbacAuditSearchTimer);
                window.rbacAuditSearchTimer = setTimeout(() => loadAudit(event.target.value).catch((error) => showStatus(error.message, true)), 250);
            });

            const saveButton = document.getElementById('savePermissions');
            if (saveButton) {
                saveButton.addEventListener('click', async () => {
                    saveButton.disabled = true;
                    try {
                        await savePermissions();
                    } catch (error) {
                        showStatus(error.message, true);
                    } finally {
                        saveButton.disabled = false;
                    }
                });
            }

            loadRoleOptions().catch((error) => showStatus(error.message, true));
        })();
    </script>
@endpush
