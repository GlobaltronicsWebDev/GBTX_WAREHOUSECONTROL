<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UnitOfMeasurement;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\WarehouseLocation;
use App\Support\InventoryItemValidator;
use App\Support\InventoryItemWriter;
use App\Support\RbacPermissionService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class InventoryItemController extends Controller
{
    private const PAGE_SIZE = 25;

    public function __construct(private readonly RbacPermissionService $permissions) {}

    public function dashboard(): View
    {
        $unitExpression = "UPPER(TRIM(COALESCE(unit_of_measurement, '')))";
        $locationIds = $this->permissions->accessibleWarehouseLocationIds(auth()->user(), 'inventory_dashboard');
        $countsByUnit = InventoryItem::query()
            ->when($locationIds !== null, fn (Builder $query) => $query->whereIn('warehouse_location_id', $locationIds))
            ->toBase()
            ->selectRaw($unitExpression.' as unit')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('COUNT(CASE WHEN available_qty >= 6 THEN 1 END) as in_stock')
            ->selectRaw('COUNT(CASE WHEN available_qty BETWEEN 2 AND 5 THEN 1 END) as low_stock')
            ->selectRaw('COUNT(CASE WHEN available_qty = 1 THEN 1 END) as last_stock')
            ->selectRaw('COUNT(CASE WHEN available_qty = 0 THEN 1 END) as out_of_stock')
            ->selectRaw('SUM(CASE WHEN available_qty >= 6 THEN available_qty ELSE 0 END) as in_stock_units')
            ->selectRaw('SUM(CASE WHEN available_qty BETWEEN 2 AND 5 THEN available_qty ELSE 0 END) as low_stock_units')
            ->selectRaw('SUM(CASE WHEN available_qty = 1 THEN available_qty ELSE 0 END) as last_stock_units')
            ->selectRaw('SUM(CASE WHEN available_qty = 0 THEN available_qty ELSE 0 END) as out_of_stock_units')
            ->groupByRaw($unitExpression)
            ->orderBy('unit')
            ->get();

        $totalItems = 0;
        $stockHealth = array_fill_keys(['In Stock', 'Low Stock', 'Last Stock', 'Out of Stock'], 0);
        $stockHealthUnits = array_fill_keys(array_keys($stockHealth), []);
        foreach ($countsByUnit as $counts) {
            $totalItems += (int) $counts->total;
            foreach (['in_stock' => 'In Stock', 'low_stock' => 'Low Stock', 'last_stock' => 'Last Stock', 'out_of_stock' => 'Out of Stock'] as $field => $status) {
                $stockHealth[$status] += (int) $counts->{$field};
                if ($counts->{$field} > 0) {
                    $quantityField = $field.'_units';
                    $stockHealthUnits[$status][] = [
                        'unit' => $counts->unit !== '' ? $counts->unit : 'Unspecified',
                        'quantity' => (int) $counts->{$quantityField},
                    ];
                }
            }
        }

        $stockHealthColors = [
            'In Stock' => ['class' => 'bg-emerald-500', 'color' => '#10b981'],
            'Low Stock' => ['class' => 'bg-amber-500', 'color' => '#f59e0b'],
            'Last Stock' => ['class' => 'bg-orange-500', 'color' => '#f97316'],
            'Out of Stock' => ['class' => 'bg-red-500', 'color' => '#ef4444'],
        ];
        $stockHealthGradient = '#f1f3f5';
        if ($totalItems > 0) {
            $stockHealthSegments = [];
            $cumulativeCount = 0;
            foreach ($stockHealthColors as $status => $color) {
                $start = number_format($cumulativeCount / $totalItems * 100, 4, '.', '');
                $cumulativeCount += $stockHealth[$status];
                $end = number_format($cumulativeCount / $totalItems * 100, 4, '.', '');
                $stockHealthSegments[] = $color['color'].' '.$start.'% '.$end.'%';
            }
            $stockHealthGradient = 'conic-gradient('.implode(', ', $stockHealthSegments).')';
        }

        $warehouseLocations = WarehouseLocation::query()
            ->where('is_active', true)
            ->where('navigation_enabled', true)
            ->when($locationIds !== null, fn (Builder $query) => $query->whereIn('id', $locationIds))
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('admin.inventory.dashboard', compact(
            'totalItems',
            'stockHealth',
            'stockHealthUnits',
            'stockHealthColors',
            'stockHealthGradient',
            'warehouseLocations',
        ));
    }

    public function index(Request $request): View
    {
        $items = $this->inventoryListQuery($request)
            ->with(['warehouseLocation', 'histories'])
            ->paginate(self::PAGE_SIZE)
            ->withQueryString();

        return view('admin.inventory.index', compact('items'));
    }

    public function create(): View
    {
        return $this->itemForm();
    }

    public function edit(InventoryItem $inventory): View
    {
        return $this->itemForm($inventory->load('histories'));
    }

    public function movements(InventoryItem $inventory): View
    {
        $relations = ['transaction.creator', 'transaction.deliveryReceipt'];
        $assemblyTrackingAvailable = config('assembly.enabled') || Schema::hasTable('assemblies');
        if ($assemblyTrackingAvailable) {
            $relations[] = 'transaction.assemblyStockIn';
            $relations[] = 'transaction.assemblyStockOut';
        }

        $movements = $inventory->stockTransactionLines()
            ->with($relations)
            ->orderByDesc('id')
            ->paginate(self::PAGE_SIZE);

        return view('admin.inventory.movements', compact('inventory', 'movements', 'assemblyTrackingAvailable'));
    }

    private function itemForm(?InventoryItem $item = null): View
    {
        $locationIds = $this->permissions->accessibleWarehouseLocationIds(auth()->user(), 'item_entry');
        $warehouseLocations = WarehouseLocation::query()
            ->where(function ($query) use ($item): void {
                $query->where(function ($query): void {
                    $query->where('is_active', true)->where('navigation_enabled', true);
                });

                if ($item?->warehouse_location_id !== null) {
                    $query->orWhere('id', $item->warehouse_location_id);
                }
            })
            ->when($locationIds !== null, fn (Builder $query) => $query->whereIn('id', $locationIds))
            ->orderBy('name')
            ->get();
        $unitOfMeasurementLocked = $item?->stockTransactionLines()->exists() ?? false;
        $unitOfMeasurements = UnitOfMeasurement::values();

        return view('admin.inventory.create', compact('warehouseLocations', 'item', 'unitOfMeasurementLocked', 'unitOfMeasurements'));
    }

    public function store(Request $request, InventoryItemValidator $validator, InventoryItemWriter $writer): RedirectResponse
    {
        $validated = $validator->validate($request->all());
        $validated['created_by'] = $request->user()->id;
        DB::transaction(fn () => $writer->save(new InventoryItem, $validated));

        return redirect()
            ->route('admin.inventory.index')
            ->with('status', 'Inventory item added successfully.');
    }

    public function update(Request $request, InventoryItem $inventory, InventoryItemValidator $validator, InventoryItemWriter $writer): RedirectResponse
    {
        DB::transaction(function () use ($request, $inventory, $validator, $writer): void {
            $lockedInventory = InventoryItem::query()
                ->lockForUpdate()
                ->findOrFail($inventory->id);
            $validated = $validator->validate($request->all(), $lockedInventory);
            $writer->save($lockedInventory, $validated);
        });

        return redirect()
            ->route('admin.inventory.index')
            ->with('status', 'Inventory item updated successfully.');
    }

    public function destroy(Request $request, InventoryItem $inventory): RedirectResponse
    {
        abort_unless($inventory->delete(), 500, 'The inventory item could not be deleted.');

        return back()->with('status', 'Inventory item deleted successfully.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string'],
            'page' => ['nullable', 'integer', 'min:1'],
            'items' => ['required', 'array', 'min:1', 'max:'.self::PAGE_SIZE],
            'items.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $count = DB::transaction(function () use ($request, $validated): int {
            $items = $this->inventoryListQuery($request)
                ->forPage((int) ($validated['page'] ?? 1), self::PAGE_SIZE)
                ->lockForUpdate()
                ->get()
                ->whereIn('id', $validated['items']);

            if ($items->count() !== count($validated['items'])) {
                throw ValidationException::withMessages([
                    'items' => 'Some selected items are unavailable or no longer on this page. Nothing was deleted.',
                ]);
            }

            foreach ($items as $item) {
                if (! $item->delete()) {
                    throw new RuntimeException('An inventory item could not be deleted.');
                }
            }

            return $items->count();
        });

        return back()->with('status', "Deleted {$count} selected inventory item(s).");
    }

    /** @return Builder<InventoryItem> */
    private function inventoryListQuery(Request $request): Builder
    {
        $locationIds = $this->permissions->accessibleWarehouseLocationIds($request->user(), 'inventory_list');

        return InventoryItem::query()
            ->when($locationIds !== null, fn (Builder $query) => $query->whereIn('warehouse_location_id', $locationIds))
            ->matching($request->string('search')->toString())
            ->latest()
            ->orderByDesc('id');
    }
}
