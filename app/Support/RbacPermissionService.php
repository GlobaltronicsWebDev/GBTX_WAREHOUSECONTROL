<?php

namespace App\Support;

use App\Models\Assembly;
use App\Models\Branch;
use App\Models\DeliveryReceipt;
use App\Models\ImportShipment;
use App\Models\PurchaseRequest;
use App\Models\Role;
use App\Models\RolePermission;
use App\Models\StockTransaction;
use App\Models\User;
use App\Models\WarehouseLocation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class RbacPermissionService
{
    private const ACTION_FIELDS = [
        'view' => 'can_view',
        'create' => 'can_create',
        'edit' => 'can_edit',
        'delete' => 'can_delete',
        'approve' => 'can_approve',
    ];

    /**
     * @return array<string, array{can_view: bool, can_create: bool, can_edit: bool, can_delete: bool, can_approve: bool, scope: string}>
     */
    public function permissionsForRole(int $roleId): array
    {
        return Cache::remember("rbac:role-permissions:{$roleId}", now()->addMinutes(10), function () use ($roleId): array {
            return RolePermission::query()
                ->with('module:id,slug')
                ->where('role_id', $roleId)
                ->get()
                ->mapWithKeys(fn (RolePermission $permission): array => [
                    $permission->module->slug => [
                        'can_view' => $permission->can_view,
                        'can_create' => $permission->can_create,
                        'can_edit' => $permission->can_edit,
                        'can_delete' => $permission->can_delete,
                        'can_approve' => $permission->can_approve,
                        'scope' => $permission->scope,
                    ],
                ])
                ->all();
        });
    }

    public function can(User $user, string $moduleSlug, string $action): bool
    {
        $roleId = $this->roleIdForUser($user);
        if (! $user->is_active || ! isset(self::ACTION_FIELDS[$action]) || $roleId === null) {
            return false;
        }

        $permission = $this->permissionsForRole($roleId)[$moduleSlug] ?? null;

        return $permission !== null
            && $permission['scope'] !== 'NONE'
            && $permission[self::ACTION_FIELDS[$action]];
    }

    public function scope(User $user, string $moduleSlug): string
    {
        $roleId = $this->roleIdForUser($user);
        if (! $user->is_active || $roleId === null) {
            return 'NONE';
        }

        return $this->permissionsForRole($roleId)[$moduleSlug]['scope'] ?? 'NONE';
    }

    public function canAccessBranch(User $user, string $moduleSlug, int $branchId): bool
    {
        return match ($this->scope($user, $moduleSlug)) {
            'ALL' => true,
            'BRANCH' => $user->branches()->whereKey($branchId)->exists(),
            default => false,
        };
    }

    /**
     * @return list<int>|null Null means the permission is not branch-scoped.
     */
    public function accessibleWarehouseLocationIds(User $user, string $moduleSlug): ?array
    {
        if ($this->scope($user, $moduleSlug) !== 'BRANCH') {
            return null;
        }

        return Branch::query()
            ->whereIn('id', $user->branches()->select('branches.id'))
            ->whereNotNull('warehouse_location_id')
            ->pluck('warehouse_location_id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    public function branchIdForLocation(WarehouseLocation|int $location): ?int
    {
        $locationId = $location instanceof WarehouseLocation ? (int) $location->getKey() : $location;

        return Branch::query()->where('warehouse_location_id', $locationId)->value('id');
    }

    public function locationIdForBranch(int $branchId): ?int
    {
        return Branch::query()->whereKey($branchId)->value('warehouse_location_id');
    }

    public function canAccessRecord(User $user, Model $record, string $moduleSlug): bool
    {
        $scope = $this->scope($user, $moduleSlug);
        if ($scope === 'ALL') {
            return true;
        }

        if ($scope === 'OWN') {
            $ownerId = $this->ownerId($record);

            return $ownerId !== null && (int) $ownerId === (int) $user->getKey();
        }

        if ($scope === 'BRANCH') {
            if ($record instanceof Assembly) {
                $record->loadMissing(['finishedItem:id,warehouse_location_id', 'parts.inventoryItem:id,warehouse_location_id']);
                $allLocationIds = collect([
                    $record->finishedItem?->warehouse_location_id,
                    ...$record->parts->map(fn ($part) => $part->inventoryItem?->warehouse_location_id)->all(),
                ]);
                $expectedCount = $record->parts->count() + ($record->finishedItem === null ? 0 : 1);

                return $allLocationIds->filter()->count() === $expectedCount
                    && $this->canAccessLocations($user, $moduleSlug, $allLocationIds->filter()->unique()->values());
            }

            if ($record instanceof StockTransaction) {
                $lines = $record->lines();
                $lineCount = (clone $lines)->count();
                $locationIds = (clone $lines)
                    ->whereNotNull('warehouse_location_id')
                    ->pluck('warehouse_location_id');

                return $locationIds->count() === $lineCount
                    && $this->canAccessLocations($user, $moduleSlug, $locationIds->unique()->values());
            }

            if ($record instanceof PurchaseRequest) {
                $record->loadMissing('lines.inventoryItem:id,warehouse_location_id');
                $allLocationIds = $record->lines->map(fn ($line) => $line->inventoryItem?->warehouse_location_id);

                return $allLocationIds->filter()->count() === $record->lines->count()
                    && $this->canAccessLocations($user, $moduleSlug, $allLocationIds->filter()->unique()->values());
            }

            if ($record instanceof ImportShipment) {
                $record->loadMissing('lines.inventoryItem:id,warehouse_location_id');
                $allLocationIds = $record->lines->map(fn ($line) => $line->inventoryItem?->warehouse_location_id);

                return $allLocationIds->filter()->count() === $record->lines->count()
                    && $this->canAccessLocations($user, $moduleSlug, $allLocationIds->filter()->unique()->values());
            }

            if ($record instanceof DeliveryReceipt) {
                $record->loadMissing('stockTransaction.lines', 'lines.inventoryItem:id,warehouse_location_id');

                if ($record->stockTransaction !== null) {
                    return $this->canAccessRecord($user, $record->stockTransaction, $moduleSlug);
                }

                $allLocationIds = $record->lines->map(fn ($line) => $line->inventoryItem?->warehouse_location_id);

                return $allLocationIds->filter()->count() === $record->lines->count()
                    && $this->canAccessLocations($user, $moduleSlug, $allLocationIds->filter()->unique()->values());
            }

            $locationId = $record->getAttribute('warehouse_location_id');
            $branchId = $locationId === null ? null : $this->branchIdForLocation((int) $locationId);

            return $branchId !== null && $this->canAccessBranch($user, $moduleSlug, $branchId);
        }

        return false;
    }

    /**
     * @param  Collection<int, int|string>  $locationIds
     */
    private function canAccessLocations(User $user, string $moduleSlug, Collection $locationIds): bool
    {
        return $locationIds->isNotEmpty()
            && $locationIds->every(function ($locationId) use ($user, $moduleSlug): bool {
                $branchId = $this->branchIdForLocation((int) $locationId);

                return $branchId !== null && $this->canAccessBranch($user, $moduleSlug, $branchId);
            });
    }

    public function ownerId(Model $record): ?int
    {
        $ownerId = $record->getAttribute('created_by')
            ?? $record->getAttribute('requested_by')
            ?? $record->getAttribute('user_id');

        return $ownerId === null ? null : (int) $ownerId;
    }

    public function scopeOwnedQuery(Builder $query, User $user, string $ownerColumn = 'created_by'): Builder
    {
        return $query->where($ownerColumn, $user->getKey());
    }

    public function isAdmin(User $user): bool
    {
        return $this->roleForUser($user)?->code === 'ADMIN';
    }

    public function invalidateRole(int $roleId): void
    {
        Cache::forget("rbac:role-permissions:{$roleId}");
    }

    public function isLockedAdminRole(Role $role): bool
    {
        return $role->code === 'ADMIN' && $role->is_system_locked;
    }

    public function roleForUser(User $user): ?Role
    {
        if ($user->role_id !== null) {
            return $user->role;
        }

        $legacyRoleMap = [
            'it-admin' => 'ADMIN',
            'admin' => 'ADMIN',
            'warehouse-admin' => 'WAREHOUSE',
            'warehouse-staff' => 'WAREHOUSE',
            'staff' => 'WAREHOUSE',
            'executive' => 'MANAGEMENT',
            'technical' => 'PROJECTS',
            'technical-staff' => 'PROJECTS',
            'logistics' => 'LOGISTICS',
            'importation' => 'IMPORTATION',
            'procurement' => 'PROCUREMENT',
            'finance' => 'FINANCE',
        ];
        $codes = $user->roles
            ->map(fn (Role $role): ?string => $role->code ?? $legacyRoleMap[$role->slug] ?? null)
            ->filter()
            ->unique()
            ->values();

        return $codes->count() === 1
            ? Role::query()->where('code', $codes->first())->first()
            : null;
    }

    private function roleIdForUser(User $user): ?int
    {
        return $this->roleForUser($user)?->getKey();
    }
}
