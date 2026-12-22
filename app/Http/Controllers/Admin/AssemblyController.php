<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assembly;
use App\Models\InventoryItem;
use App\Models\StockTransactionLine;
use App\Models\User;
use App\Support\AssemblyWriter;
use App\Support\RbacPermissionService;
use App\Support\StockTransactionWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class AssemblyController extends Controller
{
    private const PAGE_SIZE = 25;

    public function __construct(private readonly RbacPermissionService $permissions) {}

    public function index(): View
    {
        $this->ensureEnabled();
        $assemblies = $this->visibleAssemblies(auth()->user())
            ->with('finishedItem')->orderByDesc('id')->paginate(self::PAGE_SIZE);

        return view('admin.assemblies.index', compact('assemblies'));
    }

    public function create(): View
    {
        $this->ensureEnabled();

        return $this->form();
    }

    public function edit(Assembly $assembly): View
    {
        $this->ensureEnabled();
        abort_unless($assembly->status === 'draft', 403, 'Only draft assemblies can be edited.');

        return $this->form($assembly->load('parts'));
    }

    private function form(?Assembly $assembly = null): View
    {
        $locationIds = $this->permissions->accessibleWarehouseLocationIds(auth()->user(), 'assemblies');
        $items = InventoryItem::query()->whereNotNull('warehouse_location_id')
            ->when($locationIds !== null, fn (Builder $query) => $query->whereIn('warehouse_location_id', $locationIds))
            ->orderBy('item_description')
            ->get(['id', 'item_description', 'unit_of_measurement', 'po_sku_number', 'tag_number']);
        $sources = StockTransactionLine::query()
            ->whereHas('transaction', fn ($query) => $query->where('type', 'in'))
            ->when($locationIds !== null, fn (Builder $query) => $query->whereIn('warehouse_location_id', $locationIds))
            ->with('transaction')
            ->orderByDesc('id')->get();

        return view('admin.assemblies.create', compact('items', 'sources', 'assembly'));
    }

    public function store(Request $request, AssemblyWriter $writer): RedirectResponse
    {
        $this->ensureEnabled();
        $assembly = $writer->create($request->validate($this->rules()), $request->user());

        return redirect()->route('admin.assemblies.show', $assembly)->with('status', 'Assembly draft saved.');
    }

    public function update(Request $request, Assembly $assembly, AssemblyWriter $writer): RedirectResponse
    {
        $this->ensureEnabled();
        $assembly = $writer->update($assembly, $request->validate($this->rules()));

        return redirect()->route('admin.assemblies.show', $assembly)->with('status', 'Assembly draft updated.');
    }

    private function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'max:255'],
            'finished_inventory_item_id' => ['required', 'integer', Rule::exists('inventory_items', 'id')->whereNull('deleted_at')],
            'quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'parts' => ['required', 'array', 'min:1', 'max:100'],
            'parts.*' => ['required', 'array:inventory_item_id,quantity,source_stock_transaction_line_id'],
            'parts.*.inventory_item_id' => ['required', 'integer', 'distinct', Rule::exists('inventory_items', 'id')->whereNull('deleted_at')],
            'parts.*.quantity' => ['required', 'integer', 'min:1', 'max:4294967295'],
            'parts.*.source_stock_transaction_line_id' => ['nullable', 'integer'],
        ];
    }

    public function show(Assembly $assembly): View
    {
        $this->ensureEnabled();
        $assembly->load(['finishedItem', 'parts.inventoryItem', 'parts.declaredSource.transaction', 'stockIn.lines.inventoryItem', 'stockOut.lines.inventoryItem']);

        return view('admin.assemblies.show', compact('assembly'));
    }

    public function pdf(Assembly $assembly): Response
    {
        $this->ensureEnabled();
        abort_unless($assembly->status === 'released', 404);
        $assembly->load(['stockIn.lines.inventoryItem', 'stockOut.lines.inventoryItem']);

        return Pdf::loadView('admin.assemblies.pdf', compact('assembly'))->stream('assembly-'.$assembly->id.'.pdf');
    }

    public function release(Request $request, Assembly $assembly, AssemblyWriter $writer, StockTransactionWriter $stockWriter): RedirectResponse
    {
        $this->ensureEnabled();
        $writer->release($assembly, $request->user(), $stockWriter);

        return redirect()->route('admin.assemblies.show', $assembly)->with('status', 'Assembly released.');
    }

    public function deconstruct(Request $request, Assembly $assembly, AssemblyWriter $writer, StockTransactionWriter $stockWriter): RedirectResponse
    {
        $this->ensureEnabled();
        $writer->deconstruct($assembly, $request->user(), $stockWriter);

        return redirect()->route('admin.assemblies.show', $assembly)->with('status', 'Assembly deconstructed.');
    }

    public function destroySelected(Request $request): RedirectResponse
    {
        $this->ensureEnabled();

        $validated = $request->validate([
            'page' => ['required', 'integer', 'min:1'],
            'assemblies' => ['required', 'array', 'min:1', 'max:'.self::PAGE_SIZE],
            'assemblies.*' => ['required', 'integer', 'min:1', 'distinct'],
        ]);

        $count = DB::transaction(function () use ($validated, $request): int {
            $selected = $this->visibleAssemblies($request->user())->orderByDesc('id')
                ->forPage((int) $validated['page'], self::PAGE_SIZE)
                ->lockForUpdate()->get()->whereIn('id', $validated['assemblies']);

            if ($selected->count() !== count($validated['assemblies'])
                || $selected->contains(fn (Assembly $assembly) => $assembly->status !== 'draft'
                    || $assembly->released_at !== null || $assembly->stock_in_id !== null || $assembly->stock_out_id !== null)) {
                throw ValidationException::withMessages([
                    'assemblies' => 'Some selected assemblies are unavailable, no longer on this page, or are not deletable drafts. Nothing was deleted.',
                ]);
            }

            foreach ($selected as $assembly) {
                foreach ($assembly->parts()->get() as $part) {
                    if (! $part->delete()) {
                        throw new RuntimeException('An assembly part could not be deleted.');
                    }
                }
                if (! $assembly->delete()) {
                    throw new RuntimeException('An assembly could not be deleted.');
                }
            }

            return $selected->count();
        });

        return back()->with('status', "Deleted {$count} selected draft assemblies.");
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('assembly.enabled'), 404);
    }

    /**
     * @return Builder<Assembly>
     */
    private function visibleAssemblies(User $user): Builder
    {
        $locationIds = $this->permissions->accessibleWarehouseLocationIds($user, 'assemblies');
        $query = Assembly::query();

        if ($locationIds !== null) {
            $query->whereHas('finishedItem', fn (Builder $items) => $items->whereIn('warehouse_location_id', $locationIds))
                ->whereDoesntHave('parts.inventoryItem', fn (Builder $items) => $items
                    ->whereNull('warehouse_location_id')
                    ->orWhereNotIn('warehouse_location_id', $locationIds));
        }

        return $query;
    }
}
