<?php

use App\Http\Controllers\Admin\AssemblyController;
use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\BusinessPartnerController;
use App\Http\Controllers\Admin\CompanyController;
use App\Http\Controllers\Admin\CredentialController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DeliveryReceiptController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\InventoryCsvController;
use App\Http\Controllers\Admin\InventoryItemController;
use App\Http\Controllers\Admin\ImportShipmentController;
use App\Http\Controllers\Admin\PaymentRequestController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ProjectController;
use App\Http\Controllers\Admin\PurchaseOrderController;
use App\Http\Controllers\Admin\PurchaseRequestController;
use App\Http\Controllers\Admin\RequisitionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\StockTransactionController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\WarehouseDashboardController;
use App\Http\Controllers\Admin\WarehouseLocationController;
use App\Mail\MyTestEmail;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', function () {
        return redirect()->route('admin.dashboard');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/inventory/dashboard', [InventoryItemController::class, 'dashboard'])->name('inventory.dashboard');
    Route::get('/inventory/export', [InventoryCsvController::class, 'export'])->name('inventory.export');
    Route::post('/inventory/import', [InventoryCsvController::class, 'import'])->name('inventory.import');
    Route::delete('/inventory/selected', [InventoryItemController::class, 'destroySelected'])->name('inventory.destroy-selected');
    Route::get('/inventory/{inventory}/movements', [InventoryItemController::class, 'movements'])->name('inventory.movements');
    Route::resource('inventory', InventoryItemController::class)->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
    Route::post('/delivery-receipts/{delivery_receipt}/release', [DeliveryReceiptController::class, 'release'])->name('delivery-receipts.release');
    Route::resource('delivery-receipts', DeliveryReceiptController::class)->except(['destroy']);
    Route::post('/assemblies/{assembly}/release', [AssemblyController::class, 'release'])->name('assemblies.release');
    Route::post('/assemblies/{assembly}/deconstruct', [AssemblyController::class, 'deconstruct'])->name('assemblies.deconstruct');
    Route::get('/assemblies/{assembly}/pdf', [AssemblyController::class, 'pdf'])->name('assemblies.pdf');
    Route::delete('/assemblies/selected', [AssemblyController::class, 'destroySelected'])->name('assemblies.destroy-selected');
    Route::resource('assemblies', AssemblyController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::prefix('stock-in')->name('stock-in.')->group(function () {
        Route::get('/', [StockTransactionController::class, 'index'])->defaults('transactionType', 'in')->name('index');
        Route::get('/create', [StockTransactionController::class, 'create'])->defaults('transactionType', 'in')->name('create');
        Route::post('/', [StockTransactionController::class, 'store'])->defaults('transactionType', 'in')->name('store');
        Route::get('/export', [StockTransactionController::class, 'export'])->defaults('transactionType', 'in')->name('export');
        Route::get('/{transaction}/attachment', [StockTransactionController::class, 'attachment'])->defaults('transactionType', 'in')->name('attachment');
        Route::get('/{transaction}', [StockTransactionController::class, 'show'])->defaults('transactionType', 'in')->name('show');
    });
    Route::prefix('stock-out')->name('stock-out.')->group(function () {
        Route::get('/', [StockTransactionController::class, 'index'])->defaults('transactionType', 'out')->name('index');
        Route::get('/create', [StockTransactionController::class, 'create'])->defaults('transactionType', 'out')->name('create');
        Route::post('/', [StockTransactionController::class, 'store'])->defaults('transactionType', 'out')->name('store');
        Route::get('/export', [StockTransactionController::class, 'export'])->defaults('transactionType', 'out')->name('export');
        Route::get('/{transaction}/attachment', [StockTransactionController::class, 'attachment'])->defaults('transactionType', 'out')->name('attachment');
        Route::get('/{transaction}', [StockTransactionController::class, 'show'])->defaults('transactionType', 'out')->name('show');
    });
    Route::get('/warehouses/{location}', [WarehouseDashboardController::class, 'show'])->name('warehouses.show');
    Route::delete('/warehouses/{location}/inventory/selected', [WarehouseDashboardController::class, 'destroySelected'])->name('warehouses.inventory.destroy-selected');
    Route::delete('/warehouses/{location}/inventory/all', [WarehouseDashboardController::class, 'destroyAll'])->name('warehouses.inventory.destroy-all');
    Route::get('/reports', [DashboardController::class, 'reports'])->name('reports.index');
    Route::get('/reports/audit', [AuditLogController::class, 'index'])->name('reports.audit');
    Route::get('/reports/transactions', [DashboardController::class, 'transactionReport'])->name('reports.transactions');

    Route::resource('projects', ProjectController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    Route::post('/import-shipments/{importShipment}/costs', [ImportShipmentController::class, 'addCost'])->name('import-shipments.costs.store');
    Route::delete('/import-shipments/{importShipment}/costs/{cost}', [ImportShipmentController::class, 'deleteCost'])->name('import-shipments.costs.destroy');
    Route::post('/import-shipments/{importShipment}/documents', [ImportShipmentController::class, 'uploadDocument'])->name('import-shipments.documents.store');
    Route::get('/import-shipments/{importShipment}/documents/{document}', [ImportShipmentController::class, 'downloadDocument'])->name('import-shipments.documents.download');
    Route::post('/import-shipments/{importShipment}/dispatch', [ImportShipmentController::class, 'dispatch'])->name('import-shipments.dispatch');
    Route::post('/import-shipments/{importShipment}/arrive', [ImportShipmentController::class, 'markArrived'])->name('import-shipments.arrive');
    Route::post('/import-shipments/{importShipment}/customs', [ImportShipmentController::class, 'startCustoms'])->name('import-shipments.customs.start');
    Route::post('/import-shipments/{importShipment}/customs/clear', [ImportShipmentController::class, 'clearCustoms'])->name('import-shipments.customs.clear');
    Route::post('/import-shipments/{importShipment}/receive', [ImportShipmentController::class, 'receive'])->name('import-shipments.receive');
    Route::get('/import-shipments/inventory-items', [ImportShipmentController::class, 'searchInventoryItems'])->name('import-shipments.inventory-items');
    Route::resource('import-shipments', ImportShipmentController::class)
        ->parameters(['import-shipments' => 'importShipment'])
        ->only(['index', 'create', 'store', 'show', 'edit', 'update']);

    Route::prefix('procurement')->name('procurement.')->group(function () {
        Route::get('/requisitions', [RequisitionController::class, 'index'])->name('requisitions.index');
        Route::get('/requisitions/create', [RequisitionController::class, 'create'])->name('requisitions.create');
        Route::get('/requisitions/{srfNumber}', [RequisitionController::class, 'show'])->where('srfNumber', '.+')->name('requisitions.show');

        Route::post('/purchase-requests/{purchase_request}/submit', [PurchaseRequestController::class, 'submit'])->name('purchase-requests.submit');
        Route::post('/purchase-requests/{purchase_request}/decide', [PurchaseRequestController::class, 'decide'])->name('purchase-requests.decide');
        Route::resource('purchase-requests', PurchaseRequestController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);

        Route::post('/purchase-orders/{purchase_order}/issue', [PurchaseOrderController::class, 'issue'])->name('purchase-orders.issue');
        Route::post('/purchase-orders/{purchase_order}/close', [PurchaseOrderController::class, 'close'])->name('purchase-orders.close');
        Route::post('/purchase-orders/{purchase_order}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
        Route::resource('purchase-orders', PurchaseOrderController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);

        Route::post('/payment-requests/{payment_request}/submit', [PaymentRequestController::class, 'submit'])->name('payment-requests.submit');
        Route::post('/payment-requests/{payment_request}/decide', [PaymentRequestController::class, 'decide'])->name('payment-requests.decide');
        Route::post('/payment-requests/{payment_request}/pay', [PaymentRequestController::class, 'pay'])->name('payment-requests.pay');
        Route::resource('payment-requests', PaymentRequestController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
    });

    // SRF request, approval, and history
    Route::get('/srf/approved', [DashboardController::class, 'approvedSrf'])->name('srf.approved');
    Route::get('/srf/{srfNumber}/pdf', [DashboardController::class, 'srfPdf'])->name('srf.pdf');
    Route::get('/operations/installation/srf/items', [DashboardController::class, 'searchSrfItems'])->name('operations.installation.srf.items');
    Route::post('/operations/installation/srf', [DashboardController::class, 'processInstallationSrf'])->name('operations.installation.srf');
    Route::post('/operations/installation/srf/{srf}/verify', [DashboardController::class, 'verifyInstallationSrf'])->name('operations.installation.srf.verify');

    // Notification Actions
    Route::post('/notifications/{notification}/read', [DashboardController::class, 'markNotificationRead'])->name('notifications.read');
    Route::post('/notifications/mark-all-read', [DashboardController::class, 'markAllNotificationsRead'])->name('notifications.markAllRead');

    Route::get('/settings/profile', [ProfileController::class, 'show'])->name('settings.profile');
    Route::put('/settings/profile', [ProfileController::class, 'update'])->name('settings.profile.update');
    Route::put('/settings/profile/account', [ProfileController::class, 'updateAccount'])->name('settings.profile.account');
    Route::get('/settings/security', [ProfileController::class, 'security'])
        ->middleware('password.confirm')
        ->name('settings.security');
    Route::put('/settings/security/password', [ProfileController::class, 'updatePassword'])
        ->middleware('password.confirm')
        ->name('settings.security.password');

    // Credentials & Access Control (Restricted to IT Administrators and Executives)
    Route::middleware('settings.manage')->group(function () {
        Route::get('/settings/companies', [CompanyController::class, 'index'])->name('settings.companies');
        Route::post('/settings/companies', [CompanyController::class, 'store'])->name('settings.companies.store');
        Route::put('/settings/companies/{company}', [CompanyController::class, 'update'])->name('settings.companies.update');
        Route::delete('/settings/companies/{company}', [CompanyController::class, 'destroy'])->name('settings.companies.destroy');
        Route::get('/settings/departments', [DepartmentController::class, 'index'])->name('settings.departments');
        Route::post('/settings/departments', [DepartmentController::class, 'store'])->name('settings.departments.store');
        Route::put('/settings/departments/{department}', [DepartmentController::class, 'update'])->name('settings.departments.update');
        Route::delete('/settings/departments/{department}', [DepartmentController::class, 'destroy'])->name('settings.departments.destroy');
        Route::get('/settings/locations', [WarehouseLocationController::class, 'index'])->name('settings.locations');
        Route::post('/settings/locations', [WarehouseLocationController::class, 'store'])->name('settings.locations.store');
        Route::put('/settings/locations/{location}', [WarehouseLocationController::class, 'update'])->name('settings.locations.update');
        Route::delete('/settings/locations/{location}', [WarehouseLocationController::class, 'destroy'])->name('settings.locations.destroy');
        Route::get('/settings/partners', [BusinessPartnerController::class, 'index'])->name('settings.partners');
        Route::post('/settings/partners', [BusinessPartnerController::class, 'store'])->name('settings.partners.store');
        Route::put('/settings/partners/{partner}', [BusinessPartnerController::class, 'update'])->name('settings.partners.update');
        Route::delete('/settings/partners/{partner}', [BusinessPartnerController::class, 'destroy'])->name('settings.partners.destroy');

        // User & Credential management
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

        // Role management
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');

        // Admin Credentials & Profile Settings
        Route::get('/settings/credentials', [CredentialController::class, 'index'])->name('settings.credentials');
        Route::put('/settings/credentials/profile', [CredentialController::class, 'updateProfile'])->name('settings.credentials.profile');
        Route::put('/settings/credentials/password', [CredentialController::class, 'updatePassword'])->name('settings.credentials.password');

        Route::middleware('credentials.manage')->group(function () {
            Route::get('/testroute', function () {
                return view('mail.test');
            })->name('test-email');

            Route::post('/testroute', function () {
                Mail::to('mark.estoesta@globaltronics.net')->send(new MyTestEmail('there'));

                return redirect()->route('admin.test-email')->with('status', 'Test email accepted for delivery.');
            })->middleware('throttle:6,1')->name('test-email.send');
        });
    });
});