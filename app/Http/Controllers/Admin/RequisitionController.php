<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\SrfRequisition;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;


class RequisitionController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $allowed = ['pending', 'approved', 'declined', 'on_hold'];

        $query = SrfRequisition::query()->with(['requester', 'verifier'])->latest();
        if ($search !== '') {
            $query->where(function ($query) use ($search): void {
                $query->where('srf_number', 'like', "%{$search}%")
                    ->orWhere('sso_number', 'like', "%{$search}%")
                    ->orWhere('client', 'like', "%{$search}%")
                    ->orWhere('project_name', 'like', "%{$search}%")
                    ->orWhere('po_number', 'like', "%{$search}%")
                    ->orWhere('prepared_by', 'like', "%{$search}%")
                    ->orWhere('item_model', 'like', "%{$search}%")
                    ->orWhere('item_description', 'like', "%{$search}%");
            });
        }
        if (in_array($status, $allowed, true)) {
            $query->whereIn('status', $this->statusesFor($status));
        }

        return view('admin.procurement.requisitions.index', [
            'groups' => $query->get()->groupBy('srf_number'),
            'search' => $search,
            'status' => $status,
            'counts' => [
                'all' => SrfRequisition::query()->distinct('srf_number')->count('srf_number'),
                'pending' => $this->countGroups(['pending', 'for_approval']),
                'approved' => $this->countGroups(['approved', 'completed', 'verified']),
                'declined' => $this->countGroups(['declined', 'rejected']),
                'on_hold' => $this->countGroups(['on_hold']),
            ],
        ]);
    }

    public function create(): View

   {
    /** @var User|null $user */
    $user = Auth::user();

    abort_unless($user && method_exists($user, 'canManageSrf') && $user->canManageSrf(), 403);

    $oldItems = old('items');
    $lines = (is_array($oldItems) && $oldItems !== [])
        ? array_values($oldItems)
        : [[
            'item_model' => '',
            'item_description' => '',
            'quantity' => 1,
            'uom' => 'PCS',
        ]];

    return view('admin.procurement.requisitions.create', [
        'lines' => $lines,
        'inventoryItems' => InventoryItem::query()
            ->orderBy('item_description')
            ->get(['id', 'po_sku_number', 'manufacturer', 'model_pixel_pitch', 'item_description', 'unit_of_measurement']),
    ]);
}

    public function show(string $srfNumber): View
    {
        $items = SrfRequisition::query()
            ->with(['requester', 'verifier'])
            ->where('srf_number', $srfNumber)
            ->orderBy('id')
            ->get();
        abort_if($items->isEmpty(), 404);

        return view('admin.procurement.requisitions.show', [
            'srfNumber' => $srfNumber,
            'items' => $items,
            'first' => $items->first(),
        ]);
    }

    /**
     * @param  list<string>  $statuses
     */
    private function countGroups(array $statuses): int
    {
        return (int) SrfRequisition::query()
            ->whereIn('status', $statuses)
            ->distinct('srf_number')
            ->count('srf_number');
    }

    /**
     * @return list<string>
     */
    private function statusesFor(string $filter): array
    {
        return match ($filter) {
            'approved' => ['approved', 'completed', 'verified'],
            'declined' => ['declined', 'rejected'],
            'on_hold' => ['on_hold'],
            default => ['pending', 'for_approval'],
        };
    }
}
