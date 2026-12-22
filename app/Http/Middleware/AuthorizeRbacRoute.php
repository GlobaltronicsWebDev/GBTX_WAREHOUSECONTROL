<?php

namespace App\Http\Middleware;

use App\Models\Assembly;
use App\Models\Branch;
use App\Models\DeliveryReceipt;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\WarehouseLocation;
use App\Support\RbacPermissionService;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class AuthorizeRbacRoute
{
    public function __construct(private readonly RbacPermissionService $permissions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $routeName = (string) $request->route()?->getName();

        if (str_starts_with($routeName, 'admin.settings.profile')
            || str_starts_with($routeName, 'admin.settings.security')) {
            return $next($request);
        }

        [$moduleSlug, $action] = $this->resolveModuleAndAction($request, $routeName);
        $user = $request->user();

        if ($moduleSlug === null || $action === null || $user === null) {
            abort(403);
        }

        if (! $this->permissions->can($user, $moduleSlug, $action)) {
            if ($moduleSlug === 'settings_users_roles' && ! $request->expectsJson()) {
                return redirect()->route('admin.dashboard')
                    ->withErrors(['error' => 'You do not have permission to manage system settings.']);
            }

            abort(403);
        }

        $scope = $this->permissions->scope($user, $moduleSlug);
        $record = $this->routeRecord($request);
        $recordBranchAccess = $scope === 'BRANCH'
            && $record !== null
            && ! $record instanceof WarehouseLocation
            && ! $record instanceof Branch
            && $this->permissions->canAccessRecord($user, $record, $moduleSlug);
        if ($scope === 'BRANCH' && $record !== null
            && ! $record instanceof WarehouseLocation
            && ! $record instanceof Branch
            && ! $recordBranchAccess) {
            abort(403);
        }

        if (($action === 'approve' || str_ends_with($routeName, '.verify')) && $record !== null
            && ! $this->permissions->isAdmin($user)
            && $this->permissions->ownerId($record) === (int) $user->getKey()) {
            abort(403, 'You cannot approve your own submission.');
        }

        if ($scope === 'OWN' && $record !== null
            && ! $this->permissions->canAccessRecord($user, $record, $moduleSlug)) {
            abort(403);
        }

        if ($scope === 'BRANCH') {
            $branchIds = $this->resolveBranchIds($request);
            if ($branchIds !== null) {
                if ($branchIds === []) {
                    abort(403);
                }

                foreach ($branchIds as $branchId) {
                    if (! $this->permissions->canAccessBranch($user, $moduleSlug, $branchId)) {
                        abort(403);
                    }
                }
            }

            $branchScopedCreateForm = $branchIds === null
                && $request->isMethod('GET')
                && $action === 'create'
                && $user->branches()->exists();
            if ($branchIds === null && $action !== 'view' && ! $recordBranchAccess && ! $branchScopedCreateForm) {
                abort(403);
            }
        }

        return $next($request);
    }

    /**
     * @return array{?string, ?string}
     */
    private function resolveModuleAndAction(Request $request, string $routeName): array
    {
        $module = match (true) {
            $routeName === 'admin.dashboard' => 'my_dashboard',
            $routeName === 'admin.inventory.dashboard' => 'inventory_dashboard',
            str_starts_with($routeName, 'admin.inventory.') && in_array($routeName, [
                'admin.inventory.create', 'admin.inventory.store', 'admin.inventory.import',
            ], true) => 'item_entry',
            str_starts_with($routeName, 'admin.inventory.') => 'inventory_list',
            str_starts_with($routeName, 'admin.assemblies.') => 'assemblies',
            str_starts_with($routeName, 'admin.stock-in.') => 'stock_in',
            str_starts_with($routeName, 'admin.stock-out.') => 'stock_out',
            in_array($routeName, [
                'admin.warehouses.inventory.destroy-selected',
                'admin.warehouses.inventory.destroy-all',
            ], true) => 'inventory_list',
            str_starts_with($routeName, 'admin.warehouses.') => 'warehouse_branches',
            str_starts_with($routeName, 'admin.projects.') => 'projects',
            $routeName === 'admin.delivery-receipts.release' => 'receiving',
            str_starts_with($routeName, 'admin.delivery-receipts.') => 'delivery_receipts',
            $routeName === 'admin.import-shipments.inventory-items' => 'import_shipments',
            str_contains($routeName, 'import-shipments') && (str_contains($routeName, '.costs.') || str_contains($routeName, '.costs')) => 'landed_costing',
            str_contains($routeName, 'import-shipments') && str_contains($routeName, '.customs') => 'customs_clearance',
            str_starts_with($routeName, 'admin.import-shipments.') && in_array($request->query('section'), ['costing', 'brokerage'], true) => 'landed_costing',
            str_starts_with($routeName, 'admin.import-shipments.') && $request->query('section') === 'customs' => 'customs_clearance',
            str_starts_with($routeName, 'admin.import-shipments.') => 'import_shipments',
            str_starts_with($routeName, 'admin.procurement.requisitions.') => 'requisitions_srf',
            str_starts_with($routeName, 'admin.procurement.purchase-requests.') => 'purchase_requests',
            str_starts_with($routeName, 'admin.procurement.purchase-orders.') => 'purchase_orders',
            str_starts_with($routeName, 'admin.procurement.payment-requests.') => 'payment_requests',
            $routeName === 'admin.srf.approved' || $routeName === 'admin.srf.pdf'
                || str_contains($routeName, '.verify') => 'approved_srfs',
            $routeName === 'admin.operations.installation.srf.items' => 'master_items',
            str_starts_with($routeName, 'admin.operations.installation.srf') => 'requisitions_srf',
            $routeName === 'admin.reports.audit' => 'settings_users_roles',
            str_starts_with($routeName, 'admin.reports.') => 'reports',
            str_starts_with($routeName, 'admin.notifications.') => 'my_dashboard',
            str_starts_with($routeName, 'admin.settings.')
                || str_starts_with($routeName, 'admin.users.')
                || str_starts_with($routeName, 'admin.roles.')
                || str_starts_with($routeName, 'admin.credentials.')
                || $routeName === 'admin.test-email'
                || $routeName === 'admin.test-email.send' => 'settings_users_roles',
            default => null,
        };

        if ($module === null) {
            return [null, null];
        }

        return [$module, $this->resolveAction($request, $routeName)];
    }

    private function resolveAction(Request $request, string $routeName): string
    {
        if (str_starts_with($routeName, 'admin.notifications.')) {
            return 'view';
        }

        if ($routeName === 'admin.import-shipments.inventory-items') {
            return 'create';
        }

        if (str_ends_with($routeName, '.create') || str_ends_with($routeName, '.store')
            || str_ends_with($routeName, '.import')) {
            return 'create';
        }

        if (str_ends_with($routeName, '.edit') || str_ends_with($routeName, '.update')) {
            return 'edit';
        }

        if (str_ends_with($routeName, '.destroy')) {
            return 'delete';
        }

        foreach (['.approve', '.decide', '.pay'] as $approvalAction) {
            if (str_ends_with($routeName, $approvalAction)) {
                return 'approve';
            }
        }

        if (str_ends_with($routeName, '.submit')) {
            return 'create';
        }

        foreach (['.issue', '.verify', '.release', '.deconstruct', '.close', '.cancel', '.dispatch', '.arrive', '.receive', '.start', '.clear'] as $editAction) {
            if (str_ends_with($routeName, $editAction)) {
                return 'edit';
            }
        }

        return match ($request->method()) {
            'POST' => 'create',
            'PUT', 'PATCH' => 'edit',
            'DELETE' => 'delete',
            default => 'view',
        };
    }

    private function routeRecord(Request $request): ?Model
    {
        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof Model) {
                return $parameter;
            }
        }

        return null;
    }

    /**
     * @return list<int>|null Null means the request has no resolvable branch context.
     */
    private function resolveBranchIds(Request $request): ?array
    {
        $branchId = $request->input('branch_id') ?? $request->query('branch_id');
        if (is_numeric($branchId)) {
            return [(int) $branchId];
        }

        $location = $request->route('location');
        if ($location instanceof WarehouseLocation) {
            $resolved = $this->permissions->branchIdForLocation($location);

            return $resolved === null ? [] : [$resolved];
        }

        $locationId = $request->input('warehouse_location_id') ?? $request->query('warehouse_location_id');
        if (is_numeric($locationId)) {
            $resolved = $this->permissions->branchIdForLocation((int) $locationId);

            return $resolved === null ? [] : [$resolved];
        }

        $itemId = $request->input('inventory_item_id') ?? $request->query('inventory_item_id');
        if (is_numeric($itemId)) {
            $item = InventoryItem::query()->find($itemId);
            if ($item?->warehouse_location_id !== null) {
                $resolved = $this->permissions->branchIdForLocation((int) $item->warehouse_location_id);

                return $resolved === null ? [] : [$resolved];
            }
        }

        $lines = $request->input('lines', []);
        $lineItemIds = collect($lines)
            ->pluck('inventory_item_id')
            ->filter(fn ($id): bool => is_numeric($id))
            ->map(fn ($id): int => (int) $id)
            ->unique()
            ->values();
        if (is_array($lines) && $lines !== []) {
            if ($lineItemIds->count() !== count($lines)) {
                return [];
            }

            $locationIds = InventoryItem::query()
                ->whereIn('id', $lineItemIds)
                ->whereNotNull('warehouse_location_id')
                ->pluck('warehouse_location_id');
            $resolved = Branch::query()
                ->whereIn('warehouse_location_id', $locationIds)
                ->pluck('id')
                ->map(fn ($id): int => (int) $id)
                ->all();

            return count($resolved) === $lineItemIds->count() ? $resolved : [];
        }

        foreach ($request->route()?->parameters() ?? [] as $parameter) {
            if ($parameter instanceof InventoryItem && $parameter->warehouse_location_id !== null) {
                $resolved = $this->permissions->branchIdForLocation((int) $parameter->warehouse_location_id);

                return $resolved === null ? [] : [$resolved];
            }
            if ($parameter instanceof StockTransaction) {
                $locationIds = $parameter->lines()->whereNotNull('warehouse_location_id')
                    ->distinct()->pluck('warehouse_location_id');
                $resolved = Branch::query()->whereIn('warehouse_location_id', $locationIds)
                    ->pluck('id')->map(fn ($id): int => (int) $id)->all();

                return $locationIds->isNotEmpty() && count($resolved) === $locationIds->count() ? $resolved : [];
            }
            if ($parameter instanceof DeliveryReceipt) {
                $parameter->loadMissing('stockTransaction.lines');
                $locationIds = $parameter->stockTransaction?->lines()
                    ->whereNotNull('warehouse_location_id')
                    ->distinct()
                    ->pluck('warehouse_location_id') ?? collect();
                $resolved = Branch::query()->whereIn('warehouse_location_id', $locationIds)
                    ->pluck('id')->map(fn ($id): int => (int) $id)->all();

                return $locationIds->isNotEmpty() && count($resolved) === $locationIds->count() ? $resolved : [];
            }
            if ($parameter instanceof Assembly) {
                $parameter->loadMissing(['finishedItem:id,warehouse_location_id', 'parts.inventoryItem:id,warehouse_location_id']);
                $locationIds = collect([
                    $parameter->finishedItem?->warehouse_location_id,
                    ...$parameter->parts->map(fn ($part) => $part->inventoryItem?->warehouse_location_id)->all(),
                ])->filter()->unique()->values();
                $resolved = Branch::query()->whereIn('warehouse_location_id', $locationIds)
                    ->pluck('id')->map(fn ($id): int => (int) $id)->all();

                return $locationIds->isNotEmpty() && count($resolved) === $locationIds->count() ? $resolved : [];
            }
        }

        $branch = $request->route('branch');

        return $branch instanceof Branch ? [(int) $branch->getKey()] : null;
    }
}
