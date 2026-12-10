<?php

use App\Http\Controllers\Api\V1\AdjustmentController;
use App\Http\Controllers\Api\V1\AttachmentController;
use App\Http\Controllers\Api\V1\AuditLogController;
use App\Http\Controllers\Api\V1\CatalogEntryController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\DeliveryController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\IssueRequestController;
use App\Http\Controllers\Api\V1\ItemCategoryController;
use App\Http\Controllers\Api\V1\ItemCategoryCsvController;
use App\Http\Controllers\Api\V1\ItemController;
use App\Http\Controllers\Api\V1\ItemCsvController;
use App\Http\Controllers\Api\V1\LocalesController;
use App\Http\Controllers\Api\V1\LogoutController;
use App\Http\Controllers\Api\V1\LotController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\MeMenusController;
use App\Http\Controllers\Api\V1\MeNotificationController;
use App\Http\Controllers\Api\V1\MenuController;
use App\Http\Controllers\Api\V1\MenuItemController;
use App\Http\Controllers\Api\V1\MeSessionController;
use App\Http\Controllers\Api\V1\NotificationTemplateController;
use App\Http\Controllers\Api\V1\OutletController;
use App\Http\Controllers\Api\V1\ParLevelController;
use App\Http\Controllers\Api\V1\PaymentAgeingController;
use App\Http\Controllers\Api\V1\PaymentController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\PrepRunController;
use App\Http\Controllers\Api\V1\PriceHistoryController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\PurchaseOrderController;
use App\Http\Controllers\Api\V1\RecipeController;
use App\Http\Controllers\Api\V1\RecipeLineController;
use App\Http\Controllers\Api\V1\ReportController;
use App\Http\Controllers\Api\V1\RequisitionController;
use App\Http\Controllers\Api\V1\RoleController;
use App\Http\Controllers\Api\V1\SalesImportController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\SettingImageController;
use App\Http\Controllers\Api\V1\StationPinController;
use App\Http\Controllers\Api\V1\StockAlertController;
use App\Http\Controllers\Api\V1\StockBalanceController;
use App\Http\Controllers\Api\V1\StockEntryController;
use App\Http\Controllers\Api\V1\StocktakeController;
use App\Http\Controllers\Api\V1\StocktakeLineController;
use App\Http\Controllers\Api\V1\StorageAreaController;
use App\Http\Controllers\Api\V1\SupplierController;
use App\Http\Controllers\Api\V1\SupplierCsvController;
use App\Http\Controllers\Api\V1\SupplierItemController;
use App\Http\Controllers\Api\V1\SupplierItemCsvController;
use App\Http\Controllers\Api\V1\SupplierReturnController;
use App\Http\Controllers\Api\V1\SupplierStatementController;
use App\Http\Controllers\Api\V1\TransferController;
use App\Http\Controllers\Api\V1\UnitController;
use App\Http\Controllers\Api\V1\UnitConversionController;
use App\Http\Controllers\Api\V1\UsageVarianceController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserCsvController;
use App\Http\Controllers\Api\V1\UserSessionController;
use App\Http\Controllers\Api\V1\UserStatusController;
use App\Http\Controllers\Api\V1\WastageEntryController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('health', HealthController::class);
    Route::middleware('throttle:public')->group(function (): void {
        Route::get('meta/locales', LocalesController::class);
        Route::get('public/settings', [SettingController::class, 'publicShow']);
    });

    // Authenticated routes. Module routes add ->middleware('can:<permission>').
    Route::middleware(['auth:api', EnsureUserIsActive::class, 'throttle:api'])->group(function (): void {
        Route::get('me', MeController::class);
        Route::get('me/menus', MeMenusController::class);
        Route::patch('me', [ProfileController::class, 'update']);
        Route::get('me/sessions', [MeSessionController::class, 'index']);
        Route::delete('me/sessions/{session}', [MeSessionController::class, 'destroy']);
        Route::get('me/notifications', [MeNotificationController::class, 'index']);
        Route::post('me/notifications/read-all', [MeNotificationController::class, 'readAll']);
        Route::post('me/notifications/{notification}/read', [MeNotificationController::class, 'read']);
        Route::post('logout', LogoutController::class);
        Route::get('dashboard', DashboardController::class)->middleware('can:dashboard.view');

        Route::post('settings/logo', [SettingImageController::class, 'storeLogo']);
        Route::delete('settings/logo', [SettingImageController::class, 'destroyLogo']);
        Route::post('settings/favicon', [SettingImageController::class, 'storeFavicon']);
        Route::delete('settings/favicon', [SettingImageController::class, 'destroyFavicon']);
        Route::apiSingleton('settings', SettingController::class);

        // Access: users, roles (+ the permission list for the matrix), menu tree
        Route::patch('users/{user}/status', UserStatusController::class);
        Route::get('users/{user}/sessions', [UserSessionController::class, 'index']);
        Route::delete('users/{user}/sessions', [UserSessionController::class, 'destroy']);
        Route::get('users/export', [UserCsvController::class, 'export']);
        Route::post('users/import', [UserCsvController::class, 'import']);
        Route::apiResource('users', UserController::class);
        Route::apiResource('roles', RoleController::class);
        Route::get('permissions', PermissionController::class)->middleware('can:roles.view');
        Route::put('menus/reorder', [MenuController::class, 'reorder']);
        Route::get('menus', [MenuController::class, 'index']);
        Route::patch('menus/{menu}', [MenuController::class, 'update']);
        Route::apiResource('audit-logs', AuditLogController::class)->only(['index', 'show'])->parameters(['audit-logs' => 'auditLog'])->middleware('can:audit.view');

        // Platform services: files on records, notification wording
        Route::get('attachments/{type}/{id}', [AttachmentController::class, 'index'])->whereNumber('id');
        Route::post('attachments/{type}/{id}', [AttachmentController::class, 'store'])->whereNumber('id');
        Route::get('attachments/{attachment}', [AttachmentController::class, 'show']);
        Route::delete('attachments/{attachment}', [AttachmentController::class, 'destroy']);
        Route::get('notification-templates', [NotificationTemplateController::class, 'index']);
        Route::patch('notification-templates/{notificationTemplate}', [NotificationTemplateController::class, 'update']);

        // Master data. Export and import come before the resource routes.
        foreach ([
            'item-categories' => ItemCategoryCsvController::class,
            'items' => ItemCsvController::class,
            'suppliers' => SupplierCsvController::class,
            'supplier-items' => SupplierItemCsvController::class,
        ] as $resource => $csv) {
            Route::get("{$resource}/export", [$csv, 'export']);
            Route::post("{$resource}/import", [$csv, 'import']);
        }
        Route::apiResource('units', UnitController::class);
        Route::apiResource('unit-conversions', UnitConversionController::class);
        Route::apiResource('item-categories', ItemCategoryController::class);
        Route::apiResource('items', ItemController::class);
        Route::apiResource('suppliers', SupplierController::class);
        Route::apiResource('supplier-items', SupplierItemController::class);
        Route::apiResource('outlets', OutletController::class);
        Route::apiResource('storage-areas', StorageAreaController::class);
        Route::apiResource('catalog-entries', CatalogEntryController::class)->except(['destroy']);

        // Recipes: lines belong to their recipe
        Route::apiResource('recipes', RecipeController::class);
        Route::apiResource('recipes.lines', RecipeLineController::class)->scoped();
        Route::apiResource('menu-items', MenuItemController::class);

        // Purchasing: documents move along their flow through `move`; receiving creates deliveries under their order
        Route::post('requisitions/{requisition}/move', [RequisitionController::class, 'move']);
        Route::post('requisitions/{requisition}/order', [RequisitionController::class, 'order']);
        Route::apiResource('requisitions', RequisitionController::class);
        Route::post('purchase-orders/{purchase_order}/move', [PurchaseOrderController::class, 'move']);
        Route::post('purchase-orders/{purchase_order}/deliveries', [DeliveryController::class, 'store']);
        Route::apiResource('purchase-orders', PurchaseOrderController::class);
        Route::apiResource('deliveries', DeliveryController::class)->only(['index', 'show']);
        Route::apiResource('invoices', InvoiceController::class)->only(['index', 'show']);
        Route::get('price-history', [PriceHistoryController::class, 'index']);

        // Store and stock: the ledger and what is derived from it are read-only; documents move along their flow through `move`
        Route::get('stock', [StockBalanceController::class, 'index'])->middleware('can:stock_entries.view');
        Route::get('stock/expiring', [StockAlertController::class, 'expiring'])->middleware('can:stock_alerts.view');
        Route::get('stock/reorder', [StockAlertController::class, 'reorder'])->middleware('can:stock_alerts.view');
        Route::get('stock-entries', [StockEntryController::class, 'index'])->middleware('can:stock_entries.view');
        Route::get('lots', [LotController::class, 'index'])->middleware('can:lots.view');
        Route::post('transfers/{transfer}/move', [TransferController::class, 'move']);
        Route::apiResource('transfers', TransferController::class)->only(['index', 'show'])->middleware('can:transfers.view');
        Route::apiResource('transfers', TransferController::class)->only(['store', 'update']);
        Route::apiResource('transfers', TransferController::class)->only(['destroy'])->middleware('can:transfers.delete');
        Route::post('issue-requests/{issue_request}/move', [IssueRequestController::class, 'move']);
        Route::apiResource('issue-requests', IssueRequestController::class)->parameters(['issue-requests' => 'issue_request'])->only(['index', 'show'])->middleware('can:issue_requests.view');
        Route::apiResource('issue-requests', IssueRequestController::class)->parameters(['issue-requests' => 'issue_request'])->only(['store', 'update']);
        Route::apiResource('issue-requests', IssueRequestController::class)->parameters(['issue-requests' => 'issue_request'])->only(['destroy'])->middleware('can:issue_requests.delete');
        Route::apiResource('prep-runs', PrepRunController::class)->parameters(['prep-runs' => 'prep_run'])->only(['index', 'show'])->middleware('can:prep_runs.view');
        Route::apiResource('prep-runs', PrepRunController::class)->parameters(['prep-runs' => 'prep_run'])->only(['store']);
        Route::apiResource('wastage', WastageEntryController::class)->parameters(['wastage' => 'wastage_entry'])->only(['index'])->middleware('can:wastage_entries.view');
        Route::apiResource('wastage', WastageEntryController::class)->parameters(['wastage' => 'wastage_entry'])->only(['store']);
        Route::post('adjustments/{adjustment}/move', [AdjustmentController::class, 'move']);
        Route::apiResource('adjustments', AdjustmentController::class)->only(['index'])->middleware('can:adjustments.view');
        Route::apiResource('adjustments', AdjustmentController::class)->only(['store']);
        Route::apiResource('supplier-returns', SupplierReturnController::class)->parameters(['supplier-returns' => 'supplier_return'])->only(['index'])->middleware('can:supplier_returns.view');
        Route::apiResource('supplier-returns', SupplierReturnController::class)->parameters(['supplier-returns' => 'supplier_return'])->only(['store']);
        Route::apiResource('par-levels', ParLevelController::class)->parameters(['par-levels' => 'par_level'])->only(['index'])->middleware('can:par_levels.view');
        Route::apiResource('par-levels', ParLevelController::class)->parameters(['par-levels' => 'par_level'])->only(['store', 'update']);
        Route::apiResource('par-levels', ParLevelController::class)->parameters(['par-levels' => 'par_level'])->only(['destroy'])->middleware('can:par_levels.delete');

        // Payments register: payments are never edited or deleted; a mistake is reversed
        Route::get('payments/ageing', [PaymentAgeingController::class, 'index'])->middleware('can:payment_reports.view');
        Route::get('suppliers/{supplier}/statement', [SupplierStatementController::class, 'show'])->middleware('can:payment_reports.view');
        Route::post('payments/{payment}/allocations', [PaymentController::class, 'allocate']);
        Route::post('payments/{payment}/reverse', [PaymentController::class, 'reverse']);
        Route::apiResource('payments', PaymentController::class)->only(['index', 'show', 'store']);

        // Stocktake, sales import and usage variance
        Route::get('usage-variance', UsageVarianceController::class)->middleware('can:variance_reports.view');
        Route::post('stocktakes/{stocktake}/move', [StocktakeController::class, 'move']);
        Route::get('stocktakes/{stocktake}/lines', [StocktakeLineController::class, 'index'])->middleware('can:stocktakes.view');
        Route::post('stocktakes/{stocktake}/lines', [StocktakeLineController::class, 'store']);
        Route::patch('stocktakes/{stocktake}/lines/{line}', [StocktakeLineController::class, 'update']);
        Route::apiResource('stocktakes', StocktakeController::class)->only(['index', 'show'])->middleware('can:stocktakes.view');
        Route::apiResource('stocktakes', StocktakeController::class)->only(['store']);
        Route::apiResource('sales-imports', SalesImportController::class)->parameters(['sales-imports' => 'sales_import'])->only(['index', 'show'])->middleware('can:sales_imports.view');
        Route::apiResource('sales-imports', SalesImportController::class)->parameters(['sales-imports' => 'sales_import'])->only(['store'])->middleware('can:sales_imports.create');
        Route::apiResource('sales-imports', SalesImportController::class)->parameters(['sales-imports' => 'sales_import'])->only(['destroy'])->middleware('can:sales_imports.delete');

        // Reports and shared stations
        Route::get('reports/movement', [ReportController::class, 'movement'])->middleware('can:movement_reports.view');
        Route::get('reports/valuation', [ReportController::class, 'valuation'])->middleware('can:valuation_reports.view');
        Route::get('reports/wastage', [ReportController::class, 'wastage'])->middleware('can:wastage_reports.view');
        Route::get('station/staff', [StationPinController::class, 'staff'])->middleware('can:station_pins.identify');
        Route::post('station/identify', [StationPinController::class, 'identify'])->middleware(['can:station_pins.identify', 'throttle:station']);
        Route::apiResource('station-pins', StationPinController::class)->parameters(['station-pins' => 'station_pin'])->only(['index'])->middleware('can:station_pins.view');
        Route::apiResource('station-pins', StationPinController::class)->parameters(['station-pins' => 'station_pin'])->only(['store'])->middleware('can:station_pins.create');
        Route::apiResource('station-pins', StationPinController::class)->parameters(['station-pins' => 'station_pin'])->only(['update'])->middleware('can:station_pins.update');
        Route::apiResource('station-pins', StationPinController::class)->parameters(['station-pins' => 'station_pin'])->only(['destroy'])->middleware('can:station_pins.delete');

        // <make:module routes> new modules register their routes above this line
    });
});
