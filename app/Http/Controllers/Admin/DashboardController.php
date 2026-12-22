<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportShipment;
use App\Models\InventoryItem;
use App\Models\Project;
use App\Models\Role;
use App\Models\SrfRequisition;
use App\Models\StockTransaction;
use App\Models\TransactionNotification;
use App\Models\User;
use App\Models\WarehouseLocation;
use App\Support\RbacPermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const SRF_NOTIFICATION_RECIPIENT_EMAILS = [
        'joshua.labios@globaltronics.net',
        'ariel.moro@globaltronics.net',
    ];

    public function index(RbacPermissionService $permissions): View
    {
        $user = Auth::user();
        $userId = (int) $user->id;
        $dashboardOwnScope = $permissions->scope($user, 'my_dashboard') === 'OWN';
        $srfQuery = SrfRequisition::query();
        if ($dashboardOwnScope) {
            $srfQuery->where('user_id', $userId);
        }
        $srfRequisitions = $srfQuery->with(['requester', 'verifier'])->latest()->get();
        $groupedSrfRequisitions = $srfRequisitions->groupBy('srf_number');

        $maxSequence = 956;
        foreach (SrfRequisition::query()->pluck('srf_number') as $number) {
            if (preg_match('/(\d{4})$/', trim($number), $matches)) {
                $maxSequence = max($maxSequence, (int) $matches[1]);
            }
        }

        $distinctSrfCount = $groupedSrfRequisitions->count();
        $canSearchSrfInventory = $permissions->can($user, 'master_items', 'view');
        $canViewUserMetrics = $permissions->can($user, 'settings_users_roles', 'view');
        $ownSrfRequisitions = $srfRequisitions->where('user_id', $userId);
        $srfSuggestions = static fn (string $field) => $ownSrfRequisitions->pluck($field)
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn (string $value) => trim($value))
            ->unique(fn (string $value) => mb_strtolower($value))
            ->values();
        $notificationRecipients = fn ($query) => $query
            ->whereNull('user_id')
            ->orWhere('user_id', $userId);
        $projectsQuery = Project::query()->whereNotIn('status', ['completed', 'cancelled']);
        if ($dashboardOwnScope || $permissions->scope($user, 'projects') === 'OWN') {
            $projectsQuery->where('created_by', $userId);
        }
        $importShipmentsQuery = ImportShipment::query()
            ->whereIn('status', ['in_transit', 'arrived', 'customs_clearance']);
        if ($dashboardOwnScope || $permissions->scope($user, 'import_shipments') === 'OWN') {
            $importShipmentsQuery->where('created_by', $userId);
        }
        $dispatchQuery = StockTransaction::query()->where('type', 'out')->whereDate('transaction_date', today());
        $stockLocationIds = $permissions->accessibleWarehouseLocationIds($user, 'stock_out');
        if ($stockLocationIds !== null) {
            $dispatchQuery->whereHas('lines', fn ($query) => $query->whereIn('warehouse_location_id', $stockLocationIds))
                ->whereDoesntHave('lines', fn ($query) => $query
                    ->whereNull('warehouse_location_id')
                    ->orWhereNotIn('warehouse_location_id', $stockLocationIds));
        }
        if ($dashboardOwnScope) {
            $dispatchQuery->where('created_by', $userId);
        }
        $warehouseLocationIds = $permissions->accessibleWarehouseLocationIds($user, 'master_items');

        return view('admin.dashboard', [
            'totalUsers' => $canViewUserMetrics ? User::count() : 0,
            'totalRoles' => $canViewUserMetrics ? Role::query()->whereNotNull('code')->count() : 0,
            'adminCount' => $canViewUserMetrics ? User::whereHas('role', fn ($query) => $query->where('code', 'ADMIN'))->count() : 0,
            'staffCount' => $canViewUserMetrics ? User::whereHas('role', fn ($query) => $query->where('code', 'WAREHOUSE'))->count() : 0,
            'technicalCount' => $canViewUserMetrics ? User::whereHas('role', fn ($query) => $query->where('code', 'PROJECTS'))->count() : 0,
            'recentUsers' => $canViewUserMetrics ? User::with('role')->latest()->take(6)->get() : collect(),
            'onlineUsersCount' => DB::table('sessions')
                ->whereNotNull('user_id')
                ->where('last_activity', '>=', now()->subMinutes(5)->timestamp)
                ->distinct('user_id')
                ->count('user_id'),
            'srfRequisitions' => $srfRequisitions,
            'groupedSrfRequisitions' => $groupedSrfRequisitions,
            'srfPendingCount' => $srfRequisitions->whereIn('status', ['pending', 'for_approval'])->unique('srf_number')->count(),
            'srfCompletedCount' => $srfRequisitions->whereIn('status', ['completed', 'verified', 'approved'])->unique('srf_number')->count(),
            'srfDeclinedCount' => $srfRequisitions->whereIn('status', ['declined', 'rejected'])->unique('srf_number')->count(),
            'srfOnHoldCount' => $srfRequisitions->where('status', 'on_hold')->unique('srf_number')->count(),
            'srfTotalCount' => $distinctSrfCount,
            'userSrfCount' => $srfRequisitions->where('user_id', Auth::id())->unique('srf_number')->count(),
            'userSrfPendingCount' => $srfRequisitions->where('user_id', Auth::id())->whereIn('status', ['pending', 'for_approval'])->unique('srf_number')->count(),
            'userSrfCompletedCount' => $srfRequisitions->where('user_id', Auth::id())->whereIn('status', ['completed', 'verified', 'approved'])->unique('srf_number')->count(),
            'headerNotifications' => TransactionNotification::where($notificationRecipients)->latest()->take(3)->get(),
            'unreadNotificationCount' => TransactionNotification::where($notificationRecipients)->where('is_read', false)->count(),
            'autoSrfNumber' => date('Y').' - '.str_pad($maxSequence + 1, 4, '0', STR_PAD_LEFT),
            'autoSsoNumber' => 'SSO-'.date('Y').'-'.str_pad($distinctSrfCount + 101, 4, '0', STR_PAD_LEFT),
            'srfProjectSuggestions' => $srfSuggestions('project_name'),
            'srfClientSuggestions' => $srfSuggestions('client'),
            'projects' => $projectsQuery->orderBy('code')->get(['id', 'code', 'name', 'client']),
            'activeImportShipmentCount' => $importShipmentsQuery->count(),
            'todayDispatchCount' => $dispatchQuery->count(),
            'canSearchSrfInventory' => $canSearchSrfInventory,
            'srfWarehouses' => $canSearchSrfInventory
                ? WarehouseLocation::query()->where('is_active', true)->where('navigation_enabled', true)
                    ->when($warehouseLocationIds !== null, fn ($query) => $query->whereIn('id', $warehouseLocationIds))
                    ->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function searchSrfItems(Request $request, RbacPermissionService $permissions): JsonResponse
    {
        abort_unless($permissions->can($request->user(), 'master_items', 'view'), 403);

        $validated = $request->validate([
            'warehouse' => ['required', 'integer', Rule::exists('warehouse_locations', 'id')->where('is_active', true)->where('navigation_enabled', true)],
            'search' => ['required', 'string', 'max:100'],
        ]);
        $branchId = $permissions->branchIdForLocation((int) $validated['warehouse']);
        if ($permissions->scope($request->user(), 'master_items') === 'BRANCH') {
            abort_unless($branchId !== null && $permissions->canAccessBranch($request->user(), 'master_items', $branchId), 403);
        }

        $items = InventoryItem::query()
            ->where('warehouse_location_id', $validated['warehouse'])
            ->matching($validated['search'])
            ->orderBy('item_description')
            ->orderBy('id')
            ->limit(51)
            ->get(['id', 'tag_number', 'po_sku_number', 'manufacturer', 'model_pixel_pitch', 'item_description', 'unit_of_measurement', 'sub_location']);

        return response()->json([
            'items' => $items->take(50)->values(),
            'has_more' => $items->count() > 50,
        ]);
    }

    public function reports(RbacPermissionService $permissions): View
    {
        $user = Auth::user();
        $srfQuery = SrfRequisition::query();
        $transactionQuery = StockTransaction::query();
        if ($permissions->scope($user, 'reports') === 'OWN') {
            $srfQuery->where('user_id', $user->id);
            $transactionQuery->where('created_by', $user->id);
        }

        return view('admin.reports.index', [
            'srfCount' => $srfQuery->distinct('srf_number')->count('srf_number'),
            'stockTransactionCount' => $transactionQuery->count(),
        ]);
    }

    public function transactionReport(Request $request, RbacPermissionService $permissions): View
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status' => [
                'nullable',
                'string',
                Rule::in(['pending', 'for_approval', 'approved', 'completed', 'verified', 'declined', 'rejected', 'on_hold']),
            ],
        ]);
        $user = Auth::user();
        $query = SrfRequisition::query();
        if ($permissions->scope($user, 'reports') === 'OWN') {
            $query->where('user_id', $user->id);
        }

        $search = $validated['search'] ?? '';
        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('srf_number', 'like', "%{$search}%")
                    ->orWhere('sso_number', 'like', "%{$search}%")
                    ->orWhere('project_name', 'like', "%{$search}%")
                    ->orWhere('client', 'like', "%{$search}%")
                    ->orWhere('item_model', 'like', "%{$search}%");
            });
        }

        if (! empty($validated['status'])) {
            $query->where('status', $validated['status']);
        }

        return view('admin.reports.transactions', [
            'transactions' => $query->latest()->paginate(25)->withQueryString(),
            'search' => $search,
            'status' => $validated['status'] ?? '',
        ]);
    }

    public function approvedSrf(Request $request, RbacPermissionService $permissions): View
    {
        $query = SrfRequisition::with(['requester', 'verifier'])
            ->whereIn('status', ['completed', 'verified', 'approved'])
            ->latest();

        if ($permissions->scope($request->user(), 'approved_srfs') === 'OWN') {
            $query->where('user_id', $request->user()->id);
        }

        if ($search = $request->input('search')) {
            $query->where(function ($query) use ($search) {
                $query->where('srf_number', 'like', "%{$search}%")
                    ->orWhere('sso_number', 'like', "%{$search}%")
                    ->orWhere('client', 'like', "%{$search}%")
                    ->orWhere('project_name', 'like', "%{$search}%")
                    ->orWhere('po_number', 'like', "%{$search}%")
                    ->orWhere('prepared_by', 'like', "%{$search}%")
                    ->orWhere('verified_by_name', 'like', "%{$search}%")
                    ->orWhere('item_model', 'like', "%{$search}%")
                    ->orWhere('item_manufacturer', 'like', "%{$search}%");
            });
        }

        $allApproved = $query->get();
        $countQuery = SrfRequisition::query()->whereIn('status', ['completed', 'verified', 'approved']);
        if ($permissions->scope($request->user(), 'approved_srfs') === 'OWN') {
            $countQuery->where('user_id', $request->user()->id);
        }

        return view('admin.srf.approved', [
            'groupedApproved' => $allApproved->groupBy('srf_number'),
            'totalApprovedCount' => (clone $countQuery)
                ->distinct('srf_number')->count('srf_number'),
            'totalApprovedUnits' => $countQuery->sum('quantity'),
            'search' => $request->input('search'),
        ]);
    }

    public function srfPdf(Request $request, string $srfNumber, RbacPermissionService $permissions): View
    {
        $srfNumber = urldecode($srfNumber);
        $query = SrfRequisition::with(['requester', 'verifier'])->where('srf_number', $srfNumber);
        if ($permissions->scope($request->user(), 'approved_srfs') === 'OWN') {
            $query->where('user_id', $request->user()->id);
        }
        $items = $query->get();

        abort_if($items->isEmpty(), 404, 'Stock Requisition Form not found.');

        $letterheadPath = public_path('images/letterhead.png');
        $letterheadBase64 = file_exists($letterheadPath)
            ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($letterheadPath))
            : null;

        return view('admin.srf.pdf', [
            'srfNumber' => $srfNumber,
            'items' => $items,
            'first' => $items->first(),
            'letterheadBase64' => $letterheadBase64,
        ]);
    }

    public function processInstallationSrf(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'project_id' => ['nullable', 'integer', Rule::exists('projects', 'id')->whereIn('status', ['planning', 'active', 'on_hold'])],
            'client' => ['nullable', 'string', 'max:255'],
            'po_number' => ['nullable', 'string', 'max:100'],
            'date_needed' => ['nullable', 'date'],
            'requisition_date' => ['nullable', 'date'],
            'project_name' => ['nullable', 'string', 'max:255'],
            'sso_number' => ['nullable', 'string', 'max:100'],
            'srf_number' => ['nullable', 'string', 'max:100'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.item_model' => ['required', 'string', 'max:255'],
            'items.*.item_manufacturer' => ['nullable', 'string', 'max:255'],
            'items.*.item_category' => ['nullable', 'string', 'max:255'],
            'items.*.item_description' => ['nullable', 'string', 'max:1000'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.uom' => ['nullable', 'string', 'max:50'],
            'items.*.remarks' => ['nullable', 'string', 'max:1000'],
            'department' => ['nullable', 'string', Rule::in(['TECHNICAL', 'IT', 'SALES', 'PURCHASING'])],
            'prepared_by' => ['nullable', 'string', 'max:100'],
            'noted_by' => ['nullable', 'string', 'max:100'],
            'pre_approved_by' => ['nullable', 'string', 'max:100'],
            'approved_by' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $maxSequence = SrfRequisition::pluck('srf_number')
            ->map(fn (string $number): int => preg_match('/(\d{4})$/', trim($number), $matches) ? (int) $matches[1] : 956)
            ->max();
        $distinctSrfCount = SrfRequisition::distinct('srf_number')->count('srf_number');

        $project = isset($validated['project_id']) ? Project::query()->findOrFail($validated['project_id']) : null;
        $validated['srf_number'] = ($validated['srf_number'] ?? null) ?: date('Y').' - '.str_pad(max(956, $maxSequence) + 1, 4, '0', STR_PAD_LEFT);
        $validated['sso_number'] = ($validated['sso_number'] ?? null) ?: 'SSO-'.date('Y').'-'.str_pad($distinctSrfCount + 101, 4, '0', STR_PAD_LEFT);
        $validated['project_name'] = $project
            ? $project->name
            : (($validated['project_name'] ?? null) ?: (($validated['client'] ?? null) ?: 'Installation Project'));
        $validated['client'] = $project
            ? ($project->client ?: $project->name)
            : (($validated['client'] ?? null) ?: $validated['project_name']);
        $validated['po_number'] = ($validated['po_number'] ?? null) ?: $validated['srf_number'];
        $validated['requisition_date'] = ($validated['requisition_date'] ?? null) ?: date('Y-m-d');
        $validated['department'] = $validated['department'] ?? 'TECHNICAL';
        $signatories = match ($validated['department']) {
            'IT' => ['Stephanie Refe', 'Paz Liquigan', 'Macy Guido Lee'],
            'SALES' => ['Anne Libo-on', 'Teddy Bajeta', 'Macy Guido Lee'],
            'PURCHASING' => ['Darriane Imperial', 'Teddy Bajeta', 'Macy Guido Lee'],
            default => ['Joshua Labios', 'Teddy Mar Bajeta', 'Macy Guido Lee'],
        };
        [$validated['prepared_by'], $validated['pre_approved_by'], $validated['approved_by']] = $signatories;

        DB::transaction(function () use ($validated, $request): void {
            foreach ($validated['items'] as $item) {
                SrfRequisition::create([
                    'srf_number' => $validated['srf_number'],
                    'sso_number' => $validated['sso_number'],
                    'project_name' => $validated['project_name'],
                    'project_id' => $validated['project_id'] ?? null,
                    'client' => $validated['client'],
                    'po_number' => $validated['po_number'],
                    'date_needed' => $validated['date_needed'] ?? null,
                    'requisition_date' => $validated['requisition_date'],
                    'item_model' => $item['item_model'],
                    'item_manufacturer' => $item['item_manufacturer'] ?? null,
                    'item_category' => $item['item_category'] ?? null,
                    'item_description' => $item['item_description'] ?? null,
                    'quantity' => $item['quantity'],
                    'uom' => ($item['uom'] ?? null) ?: 'PCS',
                    'stock_status' => 'not_tracked',
                    'status' => 'pending',
                    'department' => $validated['department'],
                    'prepared_by' => $validated['prepared_by'],
                    'noted_by' => $validated['noted_by'] ?? null,
                    'pre_approved_by' => $validated['pre_approved_by'] ?? null,
                    'approved_by' => $validated['approved_by'],
                    'user_id' => $request->user()->id,
                    'remarks' => $item['remarks'] ?? null,
                    'notes' => $validated['notes'] ?? null,
                ]);
            }
        });

        $this->notifySrfRecipients(
            title: 'Stock Requisition Form (SRF) Submitted',
            message: "{$validated['prepared_by']} submitted SRF #{$validated['srf_number']} with ".count($validated['items'])." item(s) for '{$validated['project_name']}'.",
            type: 'srf_submitted',
            referenceId: $validated['srf_number'],
            actor: $request->user(),
        );

        return $this->redirectAfterSrf($request, $validated['srf_number'])
            ->with('status', "SRF #{$validated['srf_number']} submitted for warehouse review.");
    }

    public function verifyInstallationSrf(Request $request, SrfRequisition $srf): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['nullable', 'string', 'in:approved,declined,on_hold'],
            'verification_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $decision = $validated['decision'] ?? 'approved';
        $user = $request->user();
        $requisitions = SrfRequisition::where('srf_number', $srf->srf_number)->get();

        foreach ($requisitions as $requisition) {
            $requisition->update([
                'status' => $decision,
                'verified_by_user_id' => $user->id,
                'verified_by_name' => $user->name,
                'verified_at' => now(),
                'verification_notes' => $validated['verification_notes'] ?? match ($decision) {
                    'approved' => 'Verified and approved by warehouse management.',
                    'declined' => 'Declined by warehouse management.',
                    default => 'Placed on hold pending further review.',
                },
            ]);
        }

        $decisionLabel = str_replace('_', ' ', strtoupper($decision));
        $this->notifySrfRecipients(
            title: "SRF {$decisionLabel} by Warehouse",
            message: "Warehouse team member {$user->name} marked SRF #{$srf->srf_number} {$decisionLabel}.",
            type: 'srf_'.$decision,
            referenceId: $srf->srf_number,
            actor: $user,
        );

        return $this->redirectAfterSrf($request, $srf->srf_number)
            ->with('status', "SRF #{$srf->srf_number} marked {$decisionLabel} by {$user->name}.");
    }

    private function redirectAfterSrf(Request $request, string $srfNumber): RedirectResponse
    {
        if ($request->input('return_to') === 'procurement') {
            return redirect()->route('admin.procurement.requisitions.show', ['srfNumber' => $srfNumber]);
        }

        return redirect()->route('admin.dashboard');
    }

    public function markNotificationRead(TransactionNotification $notification): RedirectResponse
    {
        abort_unless(
            $notification->user_id === null || (int) $notification->user_id === Auth::id(),
            403
        );

        DB::transaction(fn () => $notification->update(['is_read' => true]));

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllNotificationsRead(): RedirectResponse
    {
        $userId = Auth::id();
        DB::transaction(function () use ($userId): void {
            TransactionNotification::where(function ($query) use ($userId) {
                $query->whereNull('user_id')->orWhere('user_id', $userId);
            })->where('is_read', false)->eachById(function (TransactionNotification $notification): void {
                $notification->update(['is_read' => true]);
            });
        });

        return back()->with('status', 'All notifications marked as read.');
    }

    private function notifySrfRecipients(
        string $title,
        string $message,
        string $type,
        string $referenceId,
        User $actor,
    ): void {
        $recipients = User::query()
            ->whereIn('email', self::SRF_NOTIFICATION_RECIPIENT_EMAILS)
            ->get();

        foreach ($recipients as $recipient) {
            TransactionNotification::log(
                title: $title,
                message: $message,
                type: $type,
                referenceId: $referenceId,
                actor: $actor,
                targetUserId: $recipient->id,
            );
        }
    }
}
