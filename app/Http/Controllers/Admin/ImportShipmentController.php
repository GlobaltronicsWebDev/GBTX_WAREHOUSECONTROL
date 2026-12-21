<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportShipment;
use App\Models\ImportShipmentCost;
use App\Models\ImportShipmentDocument;
use App\Models\InventoryItem;
use App\Models\Project;
use App\Models\PurchaseOrder;
use App\Support\ImportShipmentWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class ImportShipmentController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in([
                'draft', 'in_transit', 'arrived', 'customs_clearance', 'cleared', 'received',
            ])],
            'section' => ['nullable', Rule::in(['shipments', 'customs', 'costing', 'brokerage'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $status = $filters['status'] ?? '';
        $section = $filters['section'] ?? 'shipments';

        $shipments = ImportShipment::query()
            ->with('project')
            ->withCount(['lines', 'costs'])
            ->withSum('costs', 'amount_php')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->where('reference_number', 'like', "%{$search}%")
                    ->orWhere('supplier_name', 'like', "%{$search}%")
                    ->orWhere('bill_of_lading', 'like', "%{$search}%")
                    ->orWhere('supplier_invoice_number', 'like', "%{$search}%")
                    ->orWhereHas('project', fn ($projectQuery) => $projectQuery
                        ->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%"));
            }))
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($section === 'customs', fn ($query) => $query->where('status', 'customs_clearance'))
            ->when($section === 'costing', fn ($query) => $query->whereIn('status', ['customs_clearance', 'cleared']))
            ->when($section === 'brokerage', fn ($query) => $query->whereHas('costs', fn ($costQuery) => $costQuery
                ->whereIn('category', ['customs_duty', 'brokerage']))
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.import-shipments.index', compact('shipments', 'search', 'status', 'section'));
    }

    public function create(Request $request): View
    {
        abort_unless($request->user()->canManageImports(), 403);
        $shipment = new ImportShipment([
            'project_id' => Project::query()->find($request->integer('project_id'))?->id,
            'currency_code' => 'USD',
            'exchange_rate' => 1,
        ]);

        return view('admin.import-shipments.form', [
            'shipment' => $shipment,
            ...$this->formOptions($request),
        ]);
    }

    public function searchInventoryItems(Request $request): JsonResponse
    {
        abort_unless($request->user()->canManageImports(), 403);
        $validated = $request->validate(['search' => ['required', 'string', 'max:100']]);
        $items = InventoryItem::query()
            ->with('warehouseLocation:id,name')
            ->whereNotNull('warehouse_location_id')
            ->matching($validated['search'])
            ->orderBy('item_description')
            ->orderBy('id')
            ->limit(51)
            ->get(['id', 'po_sku_number', 'item_description', 'unit_of_measurement', 'warehouse_location_id']);

        return response()->json([
            'items' => $items->take(50)->map(fn (InventoryItem $item): array => [
                'id' => $item->id,
                'sku' => $item->po_sku_number ?: 'ID-'.$item->id,
                'description' => $item->item_description,
                'uom' => $item->unit_of_measurement,
                'location' => $item->warehouseLocation?->name,
            ])->values(),
            'has_more' => $items->count() > 50,
        ]);
    }

    public function store(Request $request, ImportShipmentWriter $writer): RedirectResponse
    {
        abort_unless($request->user()->canManageImports(), 403);
        $shipment = $writer->create($this->validateShipment($request), $request->user()->id);

        return redirect()->route('admin.import-shipments.show', $shipment)
            ->with('status', 'Import shipment created as a draft.');
    }

    public function show(ImportShipment $importShipment): View
    {
        $importShipment->load([
            'project',
            'purchaseOrder',
            'stockTransaction',
            'lines.inventoryItem.warehouseLocation',
            'costs.creator',
            'documents.uploader',
            'events.user',
            'creator',
        ]);

        return view('admin.import-shipments.show', ['shipment' => $importShipment]);
    }

    public function edit(Request $request, ImportShipment $importShipment): View
    {
        abort_unless($request->user()->canManageImports(), 403);
        abort_unless($importShipment->status === ImportShipment::STATUS_DRAFT, 409);

        return view('admin.import-shipments.form', [
            'shipment' => $importShipment->load('lines'),
            ...$this->formOptions($request, $importShipment),
        ]);
    }

    public function update(Request $request, ImportShipment $importShipment, ImportShipmentWriter $writer): RedirectResponse
    {
        abort_unless($request->user()->canManageImports(), 403);
        $writer->updateDraft($importShipment, $this->validateShipment($request), $request->user()->id);

        return redirect()->route('admin.import-shipments.show', $importShipment)
            ->with('status', 'Draft shipment updated successfully.');
    }

    public function addCost(Request $request, ImportShipment $importShipment, ImportShipmentWriter $writer): RedirectResponse
    {
        abort_unless($request->user()->canManageImports(), 403);
        $validated = $request->validate([
            'category' => ['required', Rule::in(['freight', 'insurance', 'customs_duty', 'brokerage', 'port_charges', 'other'])],
            'description' => ['required', 'string', 'max:255'],
            'amount_php' => ['required', 'numeric', 'gt:0', 'max:999999999999.99'],
        ]);
        $writer->addCost($importShipment, $validated, $request->user()->id);

        return back()->with('status', 'Landed cost recorded and shipment totals recalculated.');
    }

    public function deleteCost(
        Request $request,
        ImportShipment $importShipment,
        ImportShipmentCost $cost,
        ImportShipmentWriter $writer,
    ): RedirectResponse {
        abort_unless($request->user()->canManageImports(), 403);
        abort_unless($cost->import_shipment_id === $importShipment->id, 404);
        $writer->deleteCost($importShipment, $cost->id, $request->user()->id);

        return back()->with('status', 'Cost removed and shipment totals recalculated.');
    }

    public function uploadDocument(Request $request, ImportShipment $importShipment): RedirectResponse
    {
        abort_unless($request->user()->canManageImports() || $request->user()->canReceiveImportShipments(), 403);
        $validated = $request->validate([
            'kind' => ['required', Rule::in([
                'bill_of_lading', 'commercial_invoice', 'packing_list', 'customs_declaration', 'proof_of_payment', 'other',
            ])],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ]);
        $file = $validated['document'];
        $path = $file->store('import-shipments/'.$importShipment->id, 'local');
        if (! is_string($path)) {
            throw new RuntimeException('The import shipment document could not be stored.');
        }

        try {
            $importShipment->documents()->create([
                'kind' => $validated['kind'],
                'original_name' => mb_substr($file->getClientOriginalName(), 0, 255),
                'file_path' => $path,
                'uploaded_by' => $request->user()->id,
            ]);
        } catch (Throwable $exception) {
            Storage::disk('local')->delete($path);

            throw $exception;
        }

        return back()->with('status', 'Shipment document uploaded to private storage.');
    }

    public function downloadDocument(
        ImportShipment $importShipment,
        ImportShipmentDocument $document,
    ) {
        abort_unless($document->import_shipment_id === $importShipment->id, 404);
        abort_unless(Storage::disk('local')->exists($document->file_path), 404);

        return Storage::disk('local')->download($document->file_path, $document->original_name);
    }

    public function dispatch(Request $request, ImportShipment $importShipment, ImportShipmentWriter $writer): RedirectResponse
    {
        abort_unless($request->user()->canManageImports(), 403);
        $writer->dispatch($importShipment, $request->user()->id);

        return back()->with('status', 'Shipment marked in transit.');
    }

    public function markArrived(Request $request, ImportShipment $importShipment, ImportShipmentWriter $writer): RedirectResponse
    {
        abort_unless($request->user()->canManageImports(), 403);
        $validated = $request->validate(['arrival_date' => ['required', 'date']]);
        $writer->markArrived($importShipment, $validated['arrival_date'], $request->user()->id);

        return back()->with('status', 'Shipment arrival recorded.');
    }

    public function startCustoms(Request $request, ImportShipment $importShipment, ImportShipmentWriter $writer): RedirectResponse
    {
        abort_unless($request->user()->canManageImports(), 403);
        $validated = $request->validate([
            'customs_reference' => ['required', 'string', 'max:100'],
            'customs_filed_at' => ['required', 'date'],
        ]);
        $writer->startCustoms($importShipment, $validated, $request->user()->id);

        return back()->with('status', 'Customs clearance started.');
    }

    public function clearCustoms(Request $request, ImportShipment $importShipment, ImportShipmentWriter $writer): RedirectResponse
    {
        abort_unless($request->user()->canManageImports(), 403);
        $validated = $request->validate(['customs_cleared_at' => ['required', 'date']]);
        $writer->clearCustoms($importShipment, $validated['customs_cleared_at'], $request->user()->id);

        return back()->with('status', 'Customs clearance recorded.');
    }

    public function receive(Request $request, ImportShipment $importShipment, ImportShipmentWriter $writer): RedirectResponse
    {
        abort_unless($request->user()->canReceiveImportShipments(), 403);
        $validated = $request->validate(['received_by' => ['required', 'string', 'max:100']]);
        $transaction = $writer->receive($importShipment, $validated['received_by'], $request->user()->id);

        return redirect()->route('admin.import-shipments.show', $importShipment)
            ->with('status', 'Shipment received into inventory as '.$transaction->reference_number.'.');
    }

    /**
     * @return array{projects: \Illuminate\Database\Eloquent\Collection, purchaseOrders: \Illuminate\Database\Eloquent\Collection, inventoryItems: \Illuminate\Database\Eloquent\Collection}
     */
    private function formOptions(Request $request, ?ImportShipment $shipment = null): array
    {
        $oldLines = $request->session()->getOldInput('lines');
        $lineValues = $oldLines ?? $shipment?->lines;
        $itemIds = collect($lineValues)
            ->map(fn ($line) => is_array($line) ? ($line['inventory_item_id'] ?? null) : $line->inventory_item_id)
            ->filter()
            ->unique()
            ->values();

        return [
            'projects' => Project::query()->orderBy('code')->get(['id', 'code', 'name', 'status']),
            'purchaseOrders' => PurchaseOrder::query()->where('status', '!=', 'cancelled')->latest()->limit(100)->get(['id', 'number', 'supplier_name', 'status']),
            'inventoryItems' => InventoryItem::query()
                ->with('warehouseLocation:id,name')
                ->whereIn('id', $itemIds)
                ->get(['id', 'po_sku_number', 'item_description', 'unit_of_measurement', 'warehouse_location_id'])
                ->keyBy('id'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateShipment(Request $request): array
    {
        $request->merge(['currency_code' => strtoupper(trim((string) $request->input('currency_code', '')))]);

        return $request->validate([
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')],
            'purchase_order_id' => ['nullable', 'integer', Rule::exists('purchase_orders', 'id')->whereNotIn('status', ['cancelled'])],
            'supplier_name' => ['required', 'string', 'max:255'],
            'shipment_mode' => ['required', Rule::in(['sea', 'air', 'courier', 'road', 'other'])],
            'bill_of_lading' => ['nullable', 'string', 'max:100'],
            'supplier_invoice_number' => ['nullable', 'string', 'max:100'],
            'origin' => ['nullable', 'string', 'max:255'],
            'departure_date' => ['nullable', 'date'],
            'eta' => ['nullable', 'date'],
            'currency_code' => ['required', 'string', 'size:3', 'alpha'],
            'exchange_rate' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'lines' => ['required', 'array', 'min:1', 'max:100'],
            'lines.*.inventory_item_id' => ['required', 'integer', 'distinct', Rule::exists('inventory_items', 'id')->whereNull('deleted_at')],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'lines.*.invoice_unit_cost' => ['nullable', 'numeric', 'min:0', 'max:999999999.9999'],
        ]);
    }
}
