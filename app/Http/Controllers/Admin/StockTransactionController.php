<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UnitOfMeasurement;
use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\StockTransaction;
use App\Models\User;
use App\Support\RbacPermissionService;
use App\Support\StockTransactionWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockTransactionController extends Controller
{
    public function __construct(private readonly RbacPermissionService $permissions) {}

    public function index(Request $request): View
    {
        $type = $this->transactionType($request);
        $filters = $this->filters($request);
        $transactions = $this->transactionQuery($type, $filters, $request->user())
            ->orderByDesc('transaction_date')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.stock-transactions.index', compact('type', 'filters', 'transactions'));
    }

    public function create(Request $request): View
    {
        $type = $this->transactionType($request);
        $locationIds = $this->permissions->accessibleWarehouseLocationIds(
            $request->user(),
            $type === 'in' ? 'stock_in' : 'stock_out',
        );
        $inventoryItems = InventoryItem::query()
            ->with('warehouseLocation')
            ->whereNotNull('warehouse_location_id')
            ->when($locationIds !== null, fn (Builder $query) => $query->whereIn('warehouse_location_id', $locationIds))
            ->orderBy('item_description')
            ->get();
        $lines = old('lines', []);

        return view('admin.stock-transactions.form', [
            'type' => $type,
            'inventoryItems' => $inventoryItems,
            'lines' => $lines,
            'authName' => $request->user()->name,
        ]);
    }

    public function store(Request $request, StockTransactionWriter $writer): RedirectResponse
    {
        $request->merge(['type' => $request->route('transactionType')]);

        $validated = $request->validate([
            'type' => ['required', Rule::in(['in', 'out'])],
            'transaction_date' => ['required', 'date_format:Y-m-d'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*' => ['required', 'array:inventory_item_id,quantity,unit_of_measurement'],
            'lines.*.inventory_item_id' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('inventory_items', 'id')->whereNull('deleted_at'),
            ],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'lines.*.unit_of_measurement' => ['required', Rule::in(UnitOfMeasurement::values())],
            'remarks' => ['nullable', 'string', 'max:10000'],
            'attachment' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'purchase_order_number' => ['nullable', 'string', 'max:255'],
            'supplier_name' => ['required_if:type,in', 'nullable', 'string', 'max:255'],
            'request_number' => ['nullable', 'string', 'max:255'],
            'department_customer' => ['required_if:type,out', 'nullable', 'string', 'max:255'],
            'released_by' => ['required_if:type,out', 'nullable', 'string', 'max:255'],
            'received_by' => ['required', 'string', 'max:255'],
        ]);

        $dataIn = [
            'transaction_date' => $validated['transaction_date'],
            'purchase_order_number' => $validated['purchase_order_number'] ?? null,
            'supplier_name' => $validated['supplier_name'] ?? null,
            'received_by' => $validated['received_by'],
            'remarks' => $validated['remarks'] ?? null,
            'lines' => $validated['lines'],
        ];

        $dataOut = [
            'transaction_date' => $validated['transaction_date'],
            'request_number' => $validated['request_number'] ?? null,
            'department_customer' => $validated['department_customer'] ?? null,
            'released_by' => $validated['released_by'] ?? null,
            'received_by' => $validated['received_by'],
            'remarks' => $validated['remarks'] ?? null,
            'lines' => $validated['lines'],
        ];

        if ($validated['type'] === 'in') {
            $transaction = $writer->create('in', $dataIn, $request->user()->id, $request->file('attachment'));
        } elseif ($validated['type'] === 'out') {
            $transaction = $writer->create('out', $dataOut, $request->user()->id, $request->file('attachment'));
        } else {
            abort(404);
        }

        return redirect()
            ->route($this->routeName($validated['type'], 'show'), $transaction)
            ->with('status', ucfirst("Stock {$validated['type']}").' transaction saved successfully.');
    }

    public function show(Request $request, StockTransaction $transaction): View
    {
        $type = $this->transactionType($request);
        abort_unless($transaction->type === $type, 404);

        $transaction->load(['creator', 'lines']);
        if ($type === 'out') {
            $transaction->load('deliveryReceipt');
        }
        $assemblyTrackingAvailable = config('assembly.enabled') || Schema::hasTable('assemblies');
        if ($assemblyTrackingAvailable) {
            $transaction->load($type === 'in' ? 'assemblyStockIn' : 'assemblyStockOut');
        }

        return view('admin.stock-transactions.show', [
            'type' => $type,
            'transaction' => $transaction,
            'assemblyTrackingAvailable' => $assemblyTrackingAvailable,
        ]);
    }

    public function attachment(Request $request, StockTransaction $transaction): StreamedResponse
    {
        $type = $this->transactionType($request);
        abort_unless($transaction->type === $type, 404);
        $attachmentPath = $transaction->attachment_path;
        abort_unless(is_string($attachmentPath) && $attachmentPath !== '', 404);

        $disk = Storage::disk('local');
        abort_unless($disk->exists($attachmentPath), 404);

        return response()->streamDownload(function () use ($disk, $attachmentPath): void {
            $stream = $disk->readStream($attachmentPath);
            if ($stream === false) {
                throw new RuntimeException('The stock transaction attachment could not be opened.');
            }

            fpassthru($stream);
            fclose($stream);
        }, basename($attachmentPath));
    }

    public function export(Request $request): StreamedResponse
    {
        $type = $this->transactionType($request);
        $filters = $this->filters($request);
        $user = $request->user();

        return response()->streamDownload(function () use ($type, $filters, $user): void {
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new RuntimeException('The stock report could not be opened for export.');
            }

            fputcsv($output, [
                'Reference Number',
                'Transaction Date',
                'Purchase Order Number',
                'Request Number',
                'Supplier',
                'Department / Customer',
                'Product ID / SKU',
                'Product Name',
                'Quantity',
                'Unit of Measurement',
                'Warehouse Location',
                'Released By',
                'Received By',
                'Remarks',
                'Recorded By',
            ], ',', '"', '');

            $this->transactionQuery($type, $filters, $user)
                ->with('creator')
                ->orderBy('id')
                ->chunkById(250, function ($transactions) use ($output): void {
                    foreach ($transactions as $transaction) {
                        foreach ($transaction->lines as $line) {
                            fputcsv($output, array_map(
                                fn (string|int|null $value): string => $this->csvCell($value),
                                [
                                    $transaction->reference_number,
                                    $transaction->transaction_date?->format('Y-m-d'),
                                    $transaction->purchase_order_number,
                                    $transaction->request_number,
                                    $transaction->supplier_name,
                                    $transaction->department_customer,
                                    $line->product_sku,
                                    $line->product_name,
                                    $line->quantity,
                                    $line->unit_of_measurement,
                                    $line->warehouse_location_name,
                                    $transaction->released_by,
                                    $transaction->received_by,
                                    $transaction->remarks,
                                    $transaction->creator?->name,
                                ],
                            ), ',', '"', '');
                        }
                    }
                });

            fclose($output);
        }, "stock-{$type}-report-".now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @param  array{from?: string|null, to?: string|null, search?: string|null}  $filters
     * @return Builder<StockTransaction>
     */
    private function transactionQuery(string $type, array $filters, User $user): Builder
    {
        $moduleSlug = $type === 'in' ? 'stock_in' : 'stock_out';
        $locationIds = $this->permissions->accessibleWarehouseLocationIds($user, $moduleSlug);

        return StockTransaction::query()
            ->where('type', $type)
            ->with('lines')
            ->when($locationIds !== null, function (Builder $query) use ($locationIds): void {
                $query->whereHas('lines', fn (Builder $lines) => $lines->whereIn('warehouse_location_id', $locationIds))
                    ->whereDoesntHave('lines', fn (Builder $lines) => $lines
                        ->whereNull('warehouse_location_id')
                        ->orWhereNotIn('warehouse_location_id', $locationIds));
            })
            ->when($filters['from'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transaction_date', '>=', $date))
            ->when($filters['to'] ?? null, fn (Builder $query, string $date) => $query->whereDate('transaction_date', '<=', $date))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query
                        ->where('reference_number', 'like', "%{$search}%")
                        ->orWhere('purchase_order_number', 'like', "%{$search}%")
                        ->orWhere('request_number', 'like', "%{$search}%")
                        ->orWhere('supplier_name', 'like', "%{$search}%")
                        ->orWhere('department_customer', 'like', "%{$search}%")
                        ->orWhereHas('lines', function (Builder $lineQuery) use ($search): void {
                            $lineQuery
                                ->where('product_sku', 'like', "%{$search}%")
                                ->orWhere('product_name', 'like', "%{$search}%");
                        });
                });
            });
    }

    /**
     * @return array{from: string|null, to: string|null, search: string|null}
     */
    private function filters(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        if (($filters['from'] ?? null) !== null
            && ($filters['to'] ?? null) !== null
            && $filters['from'] > $filters['to']) {
            throw ValidationException::withMessages([
                'to' => 'The end date must be on or after the start date.',
            ]);
        }

        return [
            'from' => $filters['from'] ?? null,
            'to' => $filters['to'] ?? null,
            'search' => $filters['search'] ?? null,
        ];
    }

    private function transactionType(Request $request): string
    {
        $type = $request->route('transactionType');
        abort_unless(in_array($type, ['in', 'out'], true), 404);

        return $type;
    }

    private function routeName(string $type, string $action): string
    {
        return 'admin.stock-'.$type.'.'.$action;
    }

    private function csvCell(string|int|null $value): string
    {
        $cell = (string) ($value ?? '');

        return preg_match('/^(?:[\'\t\r\n]|[ \t\r\n]*[=+\-@])/', $cell) === 1 ? "'".$cell : $cell;
    }
}
