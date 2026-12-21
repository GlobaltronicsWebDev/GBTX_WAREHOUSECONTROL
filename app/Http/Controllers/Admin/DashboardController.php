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

    public function index(): View
    {
        $srfRequisitions = SrfRequisition::with(['requester', 'verifier'])->latest()->get();
        $groupedSrfRequisitions = $srfRequisitions->groupBy('srf_number');

        $maxSequence = 956;
        foreach ($srfRequisitions->pluck('srf_number') as $number) {
            if (preg_match('/(\d{4})$/', trim($number), $matches)) {
                $maxSequence = max($maxSequence, (int) $matches[1]);
            }
        }

        $distinctSrfCount = $groupedSrfRequisitions->count();
        $user = Auth::user();
        $canSearchSrfInventory = $user instanceof User && $this->canSearchSrfInventory($user);
        $userId = Auth::id();
        $ownSrfRequisitions = $srfRequisitions->where('user_id', $userId);
        $srfSuggestions = static fn (string $field) => $ownSrfRequisitions->pluck($field)
            ->filter(fn ($value) => is_string($value) && trim($value) !== '')
            ->map(fn (string $value) => trim($value))
            ->unique(fn (string $value) => mb_strtolower($value))
            ->values();
        $notificationRecipients = fn ($query) => $query
            ->whereNull('user_id')
            ->orWhere('user_id', $userId);

        return view('admin.dashboard', [
            'totalUsers' => User::count(),
            'totalRoles' => Role::count(),
            'adminCount' => User::whereHas('roles', fn ($query) => $query->whereIn('slug', ['it-admin', 'warehouse-admin']))->count(),
            'staffCount' => User::whereHas('roles', fn ($query) => $query->where('slug', 'warehouse-staff'))->count(),
            'technicalCount' => User::whereHas('roles', fn ($query) => $query->whereIn('slug', ['technical', 'technical-staff']))->count(),
            'recentUsers' => User::with('roles')->latest()->take(6)->get(),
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
            'projects' => Project::query()->whereNotIn('status', ['completed', 'cancelled'])->orderBy('code')->get(['id', 'code', 'name', 'client']),
            'activeImportShipmentCount' => ImportShipment::query()
                ->whereIn('status', ['in_transit', 'arrived', 'customs_clearance'])
                ->count(),
            'todayDispatchCount' => StockTransaction::query()
                ->where('type', 'out')
                ->whereDate('transaction_date', today())
                ->count(),
            'canSearchSrfInventory' => $canSearchSrfInventory,
            'srfWarehouses' => $canSearchSrfInventory
                ? WarehouseLocation::query()->where('is_active', true)->where('navigation_enabled', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    public function searchSrfItems(Request $request): JsonResponse
    {
        abort_unless($request->user() instanceof User && $this->canSearchSrfInventory($request->user()), 403);

        $validated = $request->validate([
            'warehouse' => ['required', 'integer', Rule::exists('warehouse_locations', 'id')->where('is_active', true)->where('navigation_enabled', true)],
            'search' => ['required', 'string', 'max:100'],
        ]);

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

    private function canSearchSrfInventory(User $user): bool
    {
        return $user->isTechnical() || $user->roles()->whereIn('slug', ['it-admin', 'warehouse-admin', 'warehouse-staff'])->exists();
    }

    public function reports(): View
    {
        $user = Auth::user();
        $srfQuery = SrfRequisition::query();

        $canViewWarehouseOperations = $user instanceof User && $user->roles()
            ->whereIn('slug', ['it-admin', 'warehouse-admin', 'warehouse-staff'])
            ->exists();

        if (! $canViewWarehouseOperations) {
            $srfQuery->where('user_id', $user->id);
        }

        return view('admin.reports.index', [
            'srfCount' => $srfQuery->distinct('srf_number')->count('srf_number'),
            'stockTransactionCount' => StockTransaction::query()->count(),
        ]);
    }

    public function transactionReport(Request $request): View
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

        $canViewWarehouseOperations = $user instanceof User && $user->roles()
            ->whereIn('slug', ['it-admin', 'warehouse-admin', 'warehouse-staff'])
            ->exists();

        if (! $canViewWarehouseOperations) {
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

    public function approvedSrf(Request $request): View
    {
        $query = SrfRequisition::with(['requester', 'verifier'])
            ->whereIn('status', ['completed', 'verified', 'approved'])
            ->latest();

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

        return view('admin.srf.approved', [
            'groupedApproved' => $allApproved->groupBy('srf_number'),
            'totalApprovedCount' => SrfRequisition::whereIn('status', ['completed', 'verified', 'approved'])
                ->distinct('srf_number')->count('srf_number'),
            'totalApprovedUnits' => SrfRequisition::whereIn('status', ['completed', 'verified', 'approved'])->sum('quantity'),
            'search' => $request->input('search'),
        ]);
    }

    public function srfPdf(string $srfNumber): View
    {
        $srfNumber = urldecode($srfNumber);
        $items = SrfRequisition::with(['requester', 'verifier'])
            ->where('srf_number', $srfNumber)
            ->get();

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
        abort_unless($request->user()?->canManageSrf(), 403);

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
        abort_unless($request->user()?->canApproveSrf(), 403);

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
