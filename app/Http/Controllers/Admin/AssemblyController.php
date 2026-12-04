<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Assembly;
use App\Models\InventoryItem;
use App\Models\StockTransactionLine;
use App\Support\AssemblyWriter;
use App\Support\StockTransactionWriter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssemblyController extends Controller
{
    public function index(): View
    {
        $this->ensureEnabled();
        $assemblies = Assembly::query()->with('finishedItem')->orderByDesc('id')->paginate(25);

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
        $items = InventoryItem::query()->whereNotNull('warehouse_location_id')->orderBy('item_description')
            ->get(['id', 'item_description', 'unit_of_measurement', 'po_sku_number', 'tag_number']);
        $sources = StockTransactionLine::query()
            ->whereHas('transaction', fn ($query) => $query->where('type', 'in'))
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

    private function ensureEnabled(): void
    {
        abort_unless(config('assembly.enabled'), 404);
    }
}
