<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessPartner;
use App\Models\InventoryItem;
use App\Models\PurchaseOrder;
use App\Models\PurchaseRequest;
use App\Models\SrfRequisition;
use App\Support\ProcurementWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PurchaseOrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));

        return view('admin.procurement.purchase-orders.index', [
            'orders' => PurchaseOrder::query()
                ->with(['supplier', 'lines', 'purchaseRequest'])
                ->when($search !== '', function ($query) use ($search): void {
                    $query->where(function ($query) use ($search): void {
                        $query->where('number', 'like', "%{$search}%")
                            ->orWhere('supplier_name', 'like', "%{$search}%")
                            ->orWhere('srf_number', 'like', "%{$search}%")
                            ->orWhere('terms', 'like', "%{$search}%");
                    });
                })
                ->latest('id')
                ->paginate(25)
                ->withQueryString(),
            'search' => $search,
        ]);
    }

    public function create(Request $request): View
    {
        $document = new PurchaseOrder(['order_date' => now()->toDateString()]);
        $source = null;
        $sourceId = $request->query('purchase_request');
        if ($sourceId) {
            $source = PurchaseRequest::query()->with('lines')->find($sourceId);
            if ($source?->status !== 'approved') {
                $source = null;
            }
        }

        $srfNumber = trim((string) $request->query('srf_number', ''));
        if ($source) {
            if ($srfNumber === '') {
                $srfNumber = (string) $source->srf_number;
            } elseif ($srfNumber !== (string) $source->srf_number) {
                $source = null;
            }
        }

        if ($source) {
            $document->purchase_request_id = $source->id;
            $document->notes = $source->notes;
        }
        $document->srf_number = $srfNumber !== '' ? $srfNumber : null;

        $srfItems = $srfNumber === ''
            ? collect()
            : SrfRequisition::query()->where('srf_number', $srfNumber)->orderBy('id')->get();

        $lines = old('lines');
        if ($lines === null) {
            if ($source) {
                $lines = $source->lines->map(fn ($line): array => [
                    'description' => $line->description,
                    'quantity' => $line->quantity,
                    'uom' => $line->uom,
                    'unit_cost' => $line->estimated_unit_cost,
                    'inventory_item_id' => $line->inventory_item_id,
                ])->all();
            } else {
                $lines = $srfItems->map(fn (SrfRequisition $item): array => [
                    'description' => $item->item_description ?: $item->item_model,
                    'quantity' => $item->quantity,
                    'uom' => $item->uom ?: 'PCS',
                    'unit_cost' => '',
                    'inventory_item_id' => '',
                ])->all();
            }
        }

        return view('admin.procurement.purchase-orders.form', [
            'document' => $document,
            'lines' => $lines ?: [[
                'description' => '', 'quantity' => 1, 'uom' => 'PCS', 'unit_cost' => '', 'inventory_item_id' => '',
            ]],
            'suppliers' => $this->suppliers(),
            'inventoryItems' => $this->inventoryItems(),
            'approvedRequests' => PurchaseRequest::query()->where('status', 'approved')->orderBy('number')->get(['id', 'number', 'purpose']),
            'srfNumbers' => $this->srfNumbers(),
            'sourceRequest' => $source,
        ]);
    }

    public function store(Request $request, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->createPurchaseOrder($this->validated($request), $request->user());

        return redirect()->route('admin.procurement.purchase-orders.show', $document)
            ->with('status', "Purchase order {$document->number} saved as a draft.");
    }

    public function show(PurchaseOrder $purchaseOrder): View
    {
        return view('admin.procurement.purchase-orders.show', [
            'document' => $purchaseOrder->load([
                'lines.inventoryItem', 'supplier', 'creator', 'issuer', 'purchaseRequest', 'paymentRequests',
            ]),
        ]);
    }

    public function edit(PurchaseOrder $purchaseOrder): View
    {
        abort_unless($purchaseOrder->isDraft(), 403);

        return view('admin.procurement.purchase-orders.form', [
            'document' => $purchaseOrder->load(['lines', 'purchaseRequest']),
            'lines' => old('lines', $purchaseOrder->lines->toArray()),
            'suppliers' => $this->suppliers(),
            'inventoryItems' => $this->inventoryItems(),
            'approvedRequests' => collect(),
            'srfNumbers' => $this->srfNumbers(),
            'sourceRequest' => $purchaseOrder->purchaseRequest,
        ]);
    }

    public function update(Request $request, PurchaseOrder $purchaseOrder, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->updatePurchaseOrder($purchaseOrder, $this->validated($request, false));

        return redirect()->route('admin.procurement.purchase-orders.show', $document)
            ->with('status', "Purchase order {$document->number} updated.");
    }

    public function issue(Request $request, PurchaseOrder $purchaseOrder, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->issuePurchaseOrder($purchaseOrder, $request->user());

        return redirect()->route('admin.procurement.purchase-orders.show', $document)
            ->with('status', "Purchase order {$document->number} issued. Use this number on stock-in when the goods arrive.");
    }

    public function close(PurchaseOrder $purchaseOrder, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->closePurchaseOrder($purchaseOrder);

        return redirect()->route('admin.procurement.purchase-orders.show', $document)
            ->with('status', "Purchase order {$document->number} closed.");
    }

    public function cancel(PurchaseOrder $purchaseOrder, ProcurementWriter $writer): RedirectResponse
    {
        $document = $writer->cancelPurchaseOrder($purchaseOrder);

        return redirect()->route('admin.procurement.purchase-orders.show', $document)
            ->with('status', "Purchase order {$document->number} cancelled.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, bool $linking = true): array
    {
        $rules = [
            'business_partner_id' => ['nullable', 'integer', Rule::exists('business_partners', 'id')->where('is_active', true)],
            'srf_number' => ['nullable', 'string', 'max:100'],
            'supplier_name' => ['required', 'string', 'max:255'],
            'order_date' => ['required', 'date_format:Y-m-d'],
            'expected_date' => ['nullable', 'date_format:Y-m-d'],
            'terms' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.description' => ['required', 'string', 'max:255'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'lines.*.uom' => ['nullable', 'string', 'max:50'],
            'lines.*.unit_cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999.99'],
            'lines.*.inventory_item_id' => ['nullable', 'integer', Rule::exists('inventory_items', 'id')->whereNull('deleted_at')],
        ];
        if ($linking) {
            $rules['purchase_request_id'] = ['nullable', 'integer', Rule::exists('purchase_requests', 'id')];
        }

        return $request->validate($rules);
    }

    private function suppliers()
    {
        return BusinessPartner::query()
            ->where('is_active', true)
            ->where('type', 'supplier')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    private function inventoryItems()
    {
        return InventoryItem::query()
            ->orderBy('item_description')
            ->get(['id', 'po_sku_number', 'manufacturer', 'model_pixel_pitch', 'item_description', 'unit_of_measurement']);
    }

    private function srfNumbers()
    {
        return SrfRequisition::query()
            ->whereNotNull('srf_number')
            ->where('srf_number', '!=', '')
            ->distinct()
            ->orderBy('srf_number')
            ->pluck('srf_number');
    }
}
