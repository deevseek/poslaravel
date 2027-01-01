<?php

use App\Http\Controllers\Api\AttendanceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CashSessionController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\EmployeeController;
use App\Http\Controllers\Api\FinanceController;
use App\Http\Controllers\Api\HrdDashboardController;
use App\Http\Controllers\Api\HrdSettingController;
use App\Http\Controllers\Api\LeaveRequestController;
use App\Http\Controllers\Api\PayrollController;
use App\Http\Controllers\Api\PermissionController;
use App\Http\Controllers\Api\PhotobookController;
use App\Http\Controllers\Api\PhotobookAuthController;
use App\Http\Controllers\Api\PhotobookV1Controller;
use App\Http\Controllers\Api\AdminPhotobookController;
use App\Http\Controllers\Api\PrintOrderController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\PurchaseController;
use App\Http\Controllers\Api\PurchaseItemController;
use App\Http\Controllers\Api\RoleController;
use App\Http\Controllers\Api\ServiceController;
use App\Http\Controllers\Api\ServiceItemController;
use App\Http\Controllers\Api\ServiceLogController;
use App\Http\Controllers\Api\SalesCategoryReportController;
use App\Http\Controllers\Api\SubscriptionApiController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\StockMovementController;
use App\Http\Controllers\Api\SupplierController;
use App\Http\Controllers\Api\TransactionController;
use App\Http\Controllers\Api\TransactionItemController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WarrantyClaimController;
use App\Http\Controllers\Api\WarrantyController;
use App\Http\Controllers\Api\MidtransWebhookDispatcherController;
use App\Http\Controllers\MidtransShippingDepositWebhookController;
use App\Http\Controllers\TenantRegistrationController;
use App\Tenancy\Middleware\InitializeTenant;
use Illuminate\Support\Facades\Route;

Route::post('/midtrans/webhook', [MidtransWebhookDispatcherController::class, 'handle'])
    ->withoutMiddleware([InitializeTenant::class]);
Route::get('/midtrans/webhook/health', [MidtransWebhookDispatcherController::class, 'health'])
    ->withoutMiddleware([InitializeTenant::class]);
Route::post('/midtrans/shipping-deposit/webhook', MidtransShippingDepositWebhookController::class)
    ->withoutMiddleware([InitializeTenant::class])
    ->name('api.midtrans.shipping-deposit.webhook');

// Alias lama / kompatibilitas
Route::post('/midtrans/webhook/tenant-subscription', [MidtransWebhookDispatcherController::class, 'handle'])
    ->withoutMiddleware([InitializeTenant::class])
    ->name('midtrans.webhook.tenant-subscription');
Route::post('/v1/photobook/webhook/midtrans/photobook', [MidtransWebhookDispatcherController::class, 'handle'])
    ->withoutMiddleware([InitializeTenant::class]);
Route::post('/v1/webhook/midtrans/photobook', [MidtransWebhookDispatcherController::class, 'handle'])
    ->withoutMiddleware([InitializeTenant::class]);

Route::post('v1/tenant-registrations/snap', [TenantRegistrationController::class, 'storeSnap'])
    ->withoutMiddleware([InitializeTenant::class])
    ->name('api.tenant-registrations.store-snap');

Route::post('resolve-tenant', [AuthController::class, 'resolveTenant'])
    ->withoutMiddleware([InitializeTenant::class])
    ->name('api.resolve-tenant');

Route::prefix('v1')->group(function (): void {
    Route::get('/', function () {
        return response()->json([
            'status' => 'ok',
            'message' => 'API v1 is available.',
        ]);
    });

    Route::post('auth/login', [AuthController::class, 'login']);
    Route::get('app-config', [SettingController::class, 'appConfig']);

    Route::middleware('api.token')->group(function (): void {
        Route::get('auth/me', [AuthController::class, 'me']);
        Route::post('auth/logout', [AuthController::class, 'logout']);

        Route::get('dashboard/summary', [DashboardController::class, 'summary'])
            ->name('api.dashboard.summary');

        Route::name('api.')->middleware('subscription.active')->group(function (): void {
            Route::get('attendances/rekap', [AttendanceController::class, 'rekap']);
            Route::get('employee/me', [EmployeeController::class, 'me']);
            Route::apiResource('attendances', AttendanceController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('cash-sessions', CashSessionController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::get('cash-sessions/{cashSession}/expenses', [CashSessionController::class, 'expenses']);
            Route::apiResource('categories', CategoryController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('customers', CustomerController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('employees', EmployeeController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::get('finances/export/csv', [FinanceController::class, 'exportCsv']);
        Route::get('reports/sales-per-category', [SalesCategoryReportController::class, 'index']);
        Route::get('reports/sales-per-category/{format}', [SalesCategoryReportController::class, 'export'])
            ->whereIn('format', ['csv', 'xlsx', 'pdf']);
        Route::get('subscription', [SubscriptionApiController::class, 'index'])
            ->withoutMiddleware('subscription.active');
        Route::post('subscription/renew', [SubscriptionApiController::class, 'renew'])
            ->withoutMiddleware('subscription.active');
        Route::post('subscription/renew/snap', [SubscriptionApiController::class, 'renewSnap'])
            ->withoutMiddleware('subscription.active');
        Route::get('subscription/snap/{order}', [SubscriptionApiController::class, 'snapStatus'])
            ->withoutMiddleware('subscription.active');
        Route::post('subscription/renew/qris', [SubscriptionApiController::class, 'renewQris'])
            ->withoutMiddleware('subscription.active');
        Route::get('subscription/qris/{order}', [SubscriptionApiController::class, 'qrisStatus'])
            ->withoutMiddleware('subscription.active');
        Route::get('subscription/payments', [SubscriptionApiController::class, 'payments'])
            ->withoutMiddleware('subscription.active');
    Route::get('finances/export/xlsx', [FinanceController::class, 'exportXlsx']);
    Route::get('finances/export/pdf', [FinanceController::class, 'exportPdf']);

    Route::apiResource('finances', FinanceController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
    Route::get('finances/{finance}/photo', [FinanceController::class, 'photo']);
    Route::apiResource('hrd-dashboards', HrdDashboardController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('hrd-settings', HrdSettingController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('leave-requests', LeaveRequestController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('payrolls', PayrollController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('permissions', PermissionController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('print-orders', PrintOrderController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::post('print-orders/{printOrder}/payments', [PrintOrderController::class, 'payment']);
            Route::apiResource('products', ProductController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('purchases', PurchaseController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('purchase-items', PurchaseItemController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('roles', RoleController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('services', ServiceController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::post('services/{service}/items', [ServiceController::class, 'addItem']);
            Route::delete('services/{service}/items/{item}', [ServiceController::class, 'deleteItem']);
            Route::get('services/{service}/tracking', [ServiceController::class, 'tracking']);
            Route::post('services/{service}/notify-whatsapp', [ServiceController::class, 'notifyWhatsApp']);
            Route::get('services/{service}/receipt', [ServiceController::class, 'receipt']);
            Route::get('services/{service}/invoice', [ServiceController::class, 'invoice']);
            Route::patch('services/{service}/status', [ServiceController::class, 'updateStatus']);
            Route::post('services/{service}/settle-debt', [ServiceController::class, 'settleDebt']);
            Route::apiResource('service-items', ServiceItemController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('service-logs', ServiceLogController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('settings', SettingController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('stock-movements', StockMovementController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('suppliers', SupplierController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('transactions', TransactionController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::get('transactions/{transaction}/receipt', [TransactionController::class, 'receipt']);
            Route::post('transactions/{transaction}/settle-debt', [TransactionController::class, 'settleDebt']);
            Route::apiResource('transaction-items', TransactionItemController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('users', UserController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('warranties', WarrantyController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
            Route::apiResource('warranty-claims', WarrantyClaimController::class)->only(['index', 'store', 'show', 'update', 'destroy']);
        });
    });
});


Route::prefix('photobook')->controller(PhotobookController::class)->group(function (): void {
    Route::get('products', 'products');
    Route::get('products/{id}', 'showProduct');
    Route::get('products/{product_id}/designs', 'productDesigns');
    Route::post('calculate-price', 'calculatePrice');
    Route::get('designs', 'designs');
    Route::get('designs/{id}', 'showDesign');
    Route::post('orders', 'storeOrder');
    Route::post('orders/{order}/upload-files', 'uploadFiles');
    Route::get('orders/check', 'checkOrder');
    Route::get('orders/{order_number}', 'showOrder');
    Route::post('orders/{order_number}/approve-design', 'approveDesign');
    Route::post('orders/{order_number}/request-revision', 'requestRevision');
    Route::get('orders/{order_number}/histories', 'histories');
});

Route::prefix('admin/photobook')->middleware(['api.token'])->controller(AdminPhotobookController::class)->group(function (): void {
    Route::get('dashboard', 'dashboard');
    Route::get('orders', 'orders');
    Route::get('orders/{id}', 'show');
    Route::put('orders/{id}/payment-status', 'updatePaymentStatus');
    Route::put('orders/{id}/production-status', 'updateProductionStatus');
    Route::post('orders/{id}/upload-design', 'uploadDesign');
    Route::post('orders/{id}/shipping', 'shipping');
    Route::post('orders/{id}/send-whatsapp', 'sendWhatsapp');
    Route::get('reports', 'reports');
});


Route::prefix('v1/photobook/auth')->controller(PhotobookAuthController::class)->group(function (): void {
    Route::post('google', 'google');
    Route::middleware('photobook.customer')->group(function (): void {
        Route::get('me', 'me');
        Route::post('logout', 'logout');
    });
});

Route::prefix('v1/photobook')->controller(PhotobookV1Controller::class)->group(function (): void {
    Route::get('products', 'products');
    Route::get('products/{id}', 'showProduct');
    Route::get('products/{product_id}/designs', 'productDesigns');
    Route::get('designs', 'designs');
    Route::get('designs/{id}', 'showDesign');
    Route::get('designs/{id}/download-idml', 'downloadIdml');
    Route::post('calculate-price', 'calculatePrice');
    Route::post('shipping/rates', 'shippingRates');
    Route::post('/webhook/jnt', 'webhookJnt');
    Route::middleware('photobook.customer')->group(function (): void {
        Route::post('orders', 'storeOrder');
        Route::get('orders', 'orders');
        Route::get('orders/{order_number}', 'showOrder');
        Route::post('orders/upload-photo', 'uploadPhoto');
        Route::post('orders/{order_number}/save-project', 'saveProject');
        Route::post('orders/{order_number}/upload-final-pdf', 'uploadFinalPdf');
        Route::get('orders/{order_number}/print-file', 'printFile');
        Route::get('orders/{order_number}/tracking', 'tracking');
        Route::post('payment/create', 'createPayment');
    });
});
