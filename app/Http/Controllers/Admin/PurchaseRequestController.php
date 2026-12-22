<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\PurchaseRequest;
use App\Models\SrfRequisition;
use App\Support\ProcurementWriter;
use App\Support\RbacPermissionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseRequestController extends Controller
{
    public function index(Request $request, RbacPermissionService $permissions): View
    {
        $search = trim((string) $request->query('search', ''));
        $query = PurchaseRequest::query()
            ->with('requester')
            ->withCount('lines')
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('number', 'like', "%{$search}%")
                        ->orWhere('purpose', 'like', "%{$search}%")
                        ->orWhere('srf_number', 'like', "%{$search}%")
                        ->orWhere('department', 'like', "%{$search}%");
                });
            });
        if ($permissions->scope($request->user(), 'purchase_requests') === 'OWN') {
            $query->where('requested_by', $request->user()->id);
        }
        $locationIds = $permissions->accessibleWarehouseLocationIds($request->user(), 'purchase_requests');
        if ($locationIds !== null) {
            $query->whereHas('lines.inventoryItem', fn ($items) => $items->whereIn('warehouse_location_id', $locationIds))
                ->whereDoesntHave('lines.inventoryItem', fn ($items) => $items
                    ->whereNull('warehouse_location_id')
                    ->orWhereNotIn('warehouse_location_id', $locationIds))
                ->whereDoesntHave('lines', fn ($lines) => $lines->whereDoesntHave('inventoryItem'));
        }

        return view('admin.procurement.purchase-requests.index', [
            'requests' => $query->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(Request $request, RbacPermissionService $permissions): View
    {
        $document = new PurchaseRequest;
        $srfNumber = trim((string) $request->query('srf', ''));
        $srfItems = $srfNumber === ''
            ? collect()
            : SrfRequisition::query()
                ->where('srf_number', $srfNumber)
                ->when(
                    $permissions->scope($request->user(), 'requisitions_srf') === 'OWN',
                    fn ($query) => $query->where('user_id', $request->user()->id),
                )
                ->orderBy('id')->get();

        if ($srfItems->isNotEmpty() && ! $document->exists) {
            $first = $srfItems->first();
            $document->srf_number = $srfNumber;
            $document->purpose = 'Purchase for '.($first->project_name ?: $srfNumber);
            $document->department = $first->department;
            $document->needed_by = $first->date_needed;
        }

        $lines = old('lines', $srfItems->isEmpty() ? [[
            'description' => '',
            'quantity' => 1,
            'uom' => 'PCS',
            'estimated_unit_cost' => '',
            'inventory_item_id' => '',
        ]] : $srfItems->map(fn (SrfRequisition $item): array => [
            'description' => $item->item_description ?: $item->item_model,
            'quantity' => $item->quantity,
            'uom' => $item->uom ?: 'PCS',
            'estimated_unit_cost' => '',
            'inventory_item_id' => '',
        ])->all());

        return view('admin.procurement.purchase-requests.form', [
            'document' => $document,
            'lines' => $lines,
            'inventoryItems' => $this->inventoryItems($permissions->accessibleWarehouseLocationIds($request->user(), 'purchase_requests')),
        ]);
    }

    public function store(Request $request, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->createPurchaseRequest($this->validated($request), $request->user());

        return redirect()->route('admin.procurement.purchase-requests.show', $document)
            ->with('status', "Purchase request {$document->number} saved as a draft.");
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        return view('admin.procurement.purchase-requests.show', [
            'document' => $purchaseRequest->load(['lines.inventoryItem', 'requester', 'decider', 'purchaseOrder']),
        ]);
    }

    public function edit(Request $request, PurchaseRequest $purchaseRequest, RbacPermissionService $permissions): View
    {
        abort_unless($purchaseRequest->isDraft(), 403);

        return view('admin.procurement.purchase-requests.form', [
            'document' => $purchaseRequest->load('lines'),
            'lines' => old('lines', $purchaseRequest->lines->toArray()),
            'inventoryItems' => $this->inventoryItems($permissions->accessibleWarehouseLocationIds($request->user(), 'purchase_requests')),
        ]);
    }

    public function update(Request $request, PurchaseRequest $purchaseRequest, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->updatePurchaseRequest($purchaseRequest, $this->validated($request));

        return redirect()->route('admin.procurement.purchase-requests.show', $document)
            ->with('status', "Purchase request {$document->number} updated.");
    }

    public function submit(PurchaseRequest $purchaseRequest, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->submitPurchaseRequest($purchaseRequest);

        return redirect()->route('admin.procurement.purchase-requests.show', $document)
            ->with('status', "Purchase request {$document->number} submitted for approval.");
    }

    public function decide(Request $request, PurchaseRequest $purchaseRequest, ProcurementWriter $writer): RedirectResponse
    {
        $decision = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'rejected'])],
        ])['decision'];
        $document = $writer->decidePurchaseRequest($purchaseRequest, $decision, $request->user());

        return redirect()->route('admin.procurement.purchase-requests.show', $document)
            ->with('status', "Purchase request {$document->number} {$decision}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'purpose' => ['required', 'string', 'max:255'],
            'department' => ['nullable', 'string', Rule::in(['TECHNICAL', 'IT', 'SALES', 'PURCHASING'])],
            'needed_by' => ['nullable', 'date_format:Y-m-d'],
            'srf_number' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'lines.*.uom' => ['nullable', 'string', 'max:50'],
            'lines.*.estimated_unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'lines.*.inventory_item_id' => ['nullable', 'integer', Rule::exists('inventory_items', 'id')->whereNull('deleted_at')],
        ]);
    }

    private function inventoryItems(?array $locationIds = null)
    {
        return InventoryItem::query()
            ->when($locationIds !== null, fn ($query) => $query->whereIn('warehouse_location_id', $locationIds))
            ->orderBy('item_description')
            ->get(['id', 'po_sku_number', 'manufacturer', 'model_pixel_pitch', 'item_description', 'unit_of_measurement']);
    }
}
