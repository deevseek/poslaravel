<?php

use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;
use Illuminate\Routing\Middleware\SubstituteBindings;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Api\SalesCategoryReportController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\EmployeeCashAdvanceController;
use App\Http\Controllers\EmployeePartLoanController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\PayrollController;
use App\Http\Controllers\WarrantyClaimController;
use App\Http\Controllers\WarrantyController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\VoucherController;
use App\Http\Controllers\TenantController;
use App\Http\Controllers\TenantSettingController;
use App\Http\Controllers\TenantRegistrationController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\HrdDashboardController;
use App\Http\Controllers\HrdSettingController;
use App\Http\Controllers\LeaveRequestController;
use App\Http\Controllers\AppUpdateController;
use App\Http\Controllers\UpdateHistoryController;
use App\Http\Controllers\PrintingModuleController;
use App\Http\Controllers\Auth\ContributorSessionController;
use App\Http\Controllers\ContributorPricelistController;
use App\Http\Controllers\ContributorDashboardController;
use App\Http\Controllers\ContributorPricelistShareController;
use App\Http\Controllers\ContributorUserController;
use App\Http\Controllers\ContributorRoleController;
use App\Http\Controllers\PricelistGatewayController;
use App\Http\Controllers\SalesAiDiagnosisController;
use App\Http\Controllers\LandingGrowthController;
use App\Http\Controllers\NotificationCenterController;
use App\Http\Controllers\TenantReferralController;
use App\Http\Controllers\TenantReferralWithdrawalController;
use App\Http\Controllers\JntAreaMappingController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\PosShippingController;
use App\Http\Controllers\ShippingWalletController;
use App\Http\Controllers\MidtransShippingDepositWebhookController;
use App\Http\Controllers\AdminShippingWalletController;
use App\Http\Controllers\CentralTenantShippingReportController;
use App\Http\Controllers\SalesReportController;

Route::get('/', [TenantRegistrationController::class, 'landing'])->name('landing');

Route::middleware('guest')->name('contributor.')->group(function () {
    Route::get('contributor', [ContributorSessionController::class, 'create'])->name('login');
    Route::post('contributor', [ContributorSessionController::class, 'store'])->name('login.store');
});

Route::middleware(['auth', 'contributor'])->prefix('contributor')->name('contributor.')->group(function () {
    Route::get('dashboard', ContributorDashboardController::class)->name('dashboard');
    Route::get('pricelists/template', [ContributorPricelistController::class, 'downloadTemplate'])->name('pricelists.template');
    Route::post('pricelists/import', [ContributorPricelistController::class, 'import'])->name('pricelists.import');
    Route::delete('pricelists', [ContributorPricelistController::class, 'destroyAll'])->name('pricelists.destroy-all');
    Route::resource('pricelists', ContributorPricelistController::class)->except(['show']);
    Route::get('pricelist-share', [ContributorPricelistShareController::class, 'index'])->name('pricelists.share');
    Route::resource('users', ContributorUserController::class)
        ->except(['show'])
        ->middleware('role:admin-contributor');
    Route::resource('roles', ContributorRoleController::class)
        ->except(['show'])
        ->middleware('role:admin-contributor');
});
Route::post('tenant-registrations', [TenantRegistrationController::class, 'store'])
    ->middleware('central.domain')
    ->name('tenant-registrations.store');
Route::post('check-voucher', [TenantRegistrationController::class, 'checkVoucher'])
    ->middleware('central.domain')
    ->name('tenant-registrations.check-voucher');
Route::post('sales-ai/diagnose', [SalesAiDiagnosisController::class, 'store'])
    ->middleware('central.domain')
    ->name('sales-ai.diagnose');
Route::get('tenant-registrations/payment-finish', [TenantRegistrationController::class, 'paymentFinish'])
    ->middleware('central.domain')
    ->name('tenant-registrations.payment-finish');
Route::post('/midtrans/shipping-deposit/webhook', MidtransShippingDepositWebhookController::class)
    ->withoutMiddleware([\App\Tenancy\Middleware\InitializeTenant::class])
    ->name('midtrans.shipping-deposit.webhook');

Route::get('service-progress/{service}', [ServiceController::class, 'progress'])
    ->name('services.progress')
    ->middleware('signed:relative');

Route::get('service-invoices/{service}/pdf', [ServiceController::class, 'publicInvoicePdf'])
    ->name('services.invoice.public.pdf')
    ->middleware('signed:relative');

Route::get('printing-progress/{order}', [PrintingModuleController::class, 'progress'])
    ->name('printing.progress')
    ->middleware('signed:relative');

Route::get('pos-invoices/{transaction}/pdf', [PosController::class, 'publicInvoicePdf'])
    ->name('pos.invoice.public.pdf')
    ->middleware('signed:relative');

Route::get('services/{service}/status', [ServiceController::class, 'status'])
    ->name('services.status.show');

Route::get('app-updates', [TenantRegistrationController::class, 'landing'])
    ->name('app-updates.public');

Route::middleware(['auth', 'subscription.restrict'])->group(function () {
    Route::get('/notifications/summary', [NotificationCenterController::class, 'index'])
        ->name('notifications.summary');
    Route::post('/tenant-screenshot-logs', [TenantController::class, 'storeScreenshotLog'])
        ->name('tenants.screenshot-logs.store');

    if (app()->environment('local')) {
        Route::get('/notifications/debug', function () {
            return [
                'user' => auth()->user()?->email,
                'can_inventory_view' => Gate::allows('inventory.view'),
                'stock_out' => \App\Models\Product::where('stock', '<=', 0)->count(),
                'low_stock' => \App\Models\Product::where('stock', '>', 0)->where('stock', '<=', 5)->count(),
            ];
        });
    }

    Route::get('/dashboard', DashboardController::class)
        ->middleware(['feature:dashboard', 'can:dashboard.view'])
        ->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::get('settings', [SettingController::class, 'index'])
        ->middleware(['feature:settings', 'can:settings.view'])
        ->name('settings.index');
    Route::post('settings', [SettingController::class, 'update'])
        ->middleware(['feature:settings', 'can:settings.update'])
        ->name('settings.update');
    Route::post('settings/subscription/renew', [SettingController::class, 'renewSubscription'])
        ->middleware(['feature:settings', 'can:settings.update'])
        ->name('settings.subscription.renew');
    Route::get('my-referrals', [TenantReferralWithdrawalController::class, 'my'])
        ->middleware(['can:tenant.referral.view'])
        ->name('tenant-referrals.my');
    Route::post('my-referrals/withdraw', [TenantReferralWithdrawalController::class, 'store'])
        ->middleware(['can:tenant.referral.withdraw.request'])
        ->name('tenant-referrals.withdraw.store');

    Route::get('update-history', [UpdateHistoryController::class, 'index'])
        ->middleware(['feature:settings', 'can:settings.view'])
        ->name('update-history.index');

    Route::post('customers/import', [CustomerController::class, 'importCsv'])
        ->middleware(['feature:customers', 'can:customer.manage'])
        ->name('customers.import');
    Route::get('customers/suggestions', [CustomerController::class, 'suggestions'])
        ->middleware(['feature:customers', 'can:customer.manage'])
        ->name('customers.suggestions');
    Route::get('customers/{customer}/print', [CustomerController::class, 'print'])
        ->middleware(['feature:customers', 'can:customer.manage'])
        ->name('customers.print');
    Route::resource('customers', CustomerController::class)
        ->middleware(['feature:customers', 'can:customer.manage']);
    Route::get('suppliers/{supplier}/print', [SupplierController::class, 'print'])
        ->middleware(['feature:suppliers', 'can:supplier.manage'])
        ->name('suppliers.print');
    Route::resource('suppliers', SupplierController::class)
        ->middleware(['feature:suppliers', 'can:supplier.manage']);

    Route::controller(CategoryController::class)->group(function () {
        Route::get('categories', 'index')->name('categories.index')->middleware(['feature:product', 'can:inventory.view']);
        Route::get('categories/create', 'create')->name('categories.create')->middleware(['feature:product', 'can:inventory.create']);
        Route::post('categories', 'store')->name('categories.store')->middleware(['feature:product', 'can:inventory.create']);
        Route::post('categories/import', 'importCsv')->name('categories.import')->middleware(['feature:product', 'can:inventory.create']);
        Route::get('categories/{category}', 'show')->name('categories.show')->middleware(['feature:product', 'can:inventory.view']);
        Route::get('categories/{category}/edit', 'edit')->name('categories.edit')->middleware(['feature:product', 'can:inventory.update']);
        Route::put('categories/{category}', 'update')->name('categories.update')->middleware(['feature:product', 'can:inventory.update']);
        Route::delete('categories/{category}', 'destroy')->name('categories.destroy')->middleware(['feature:product', 'can:inventory.update']);
    });

    Route::controller(ProductController::class)->group(function () {
        Route::get('products', 'index')->name('products.index')->middleware(['feature:product', 'can:inventory.view']);
        Route::get('products/create', 'create')->name('products.create')->middleware(['feature:product', 'can:inventory.create']);
        Route::post('products', 'store')->name('products.store')->middleware(['feature:product', 'can:inventory.create']);
        Route::post('products/import', 'importCsv')->name('products.import')->middleware(['feature:product', 'can:inventory.create']);
        Route::get('products/{product}', 'show')->name('products.show')->middleware(['feature:product', 'can:inventory.view']);
        Route::get('products/{product}/edit', 'edit')->name('products.edit')->middleware(['feature:product', 'can:inventory.update']);
        Route::put('products/{product}', 'update')->name('products.update')->middleware(['feature:product', 'can:inventory.update']);
        Route::delete('products/{product}', 'destroy')->name('products.destroy')->middleware(['feature:product', 'can:inventory.delete']);
    });

    Route::get('pricelist-gateway', [PricelistGatewayController::class, 'index'])
        ->middleware(['feature:pos', 'feature:service', 'role:admin,owner,marketing,kasir'])
        ->name('pricelist-gateway.index');

    Route::controller(ServiceController::class)->group(function () {
        Route::get('services', 'index')->name('services.index')->middleware(['feature:service', 'can:service.access']);
        Route::get('services/suggestions', 'suggestions')->name('services.suggestions')->middleware(['feature:service', 'can:service.access']);
        Route::get('services/spareparts-report/pdf', 'downloadSparepartsReportPdf')->name('services.spareparts-report.pdf')->middleware(['feature:service', 'can:service.spareparts_report']);
        Route::get('services/spareparts-report/xlsx', 'downloadSparepartsReportXlsx')->name('services.spareparts-report.xlsx')->middleware(['feature:service', 'can:service.spareparts_report']);
        Route::get('services/create', 'create')->name('services.create')->middleware(['feature:service', 'can:service.create']);
        Route::post('services', 'store')->name('services.store')->middleware(['feature:service', 'can:service.create']);
        Route::get('services/{service}', 'show')->name('services.show')->middleware(['feature:service', 'can:service.access']);
        Route::match(['put', 'patch'], 'services/{service}', 'update')
            ->name('services.update')
            ->middleware(['feature:service', 'can:service.create']);
        Route::delete('services/{service}', 'destroy')
            ->name('services.destroy')
            ->middleware(['feature:service', 'can:service.delete']);
        Route::post('services/{service}/status', 'updateStatus')->name('services.status')->middleware(['feature:service', 'can:service.update_status']);
        Route::post('services/{service}/settle-debt', 'settleDebt')->name('services.settle-debt')->middleware(['feature:service', 'can:service.update_status']);
        Route::post('services/{service}/photos', 'uploadPhotos')->name('services.photos.store')->middleware(['feature:service', 'can:service.access']);
        Route::delete('services/{service}/photos/{photo}', 'deletePhoto')->name('services.photos.destroy')->middleware(['feature:service', 'can:service.access']);
        Route::post('services/{service}/items', 'addItem')->name('services.items.store')->middleware(['feature:service', 'can:service.add_sparepart']);
        Route::delete('services/{service}/items/{item}', 'deleteItem')
            ->name('services.items.destroy')
            ->middleware(['feature:service', 'can:service.add_sparepart']);
        Route::get('services/{service}/receipt', 'receipt')->name('services.receipt')->middleware(['feature:service', 'can:service.access']);
        Route::get('services/{service}/invoice', 'invoice')->name('services.invoice')->middleware(['feature:service', 'can:service.access']);
        Route::get('services/{service}/invoice/pdf', 'downloadInvoicePdf')->name('services.invoice.pdf')->middleware(['feature:service', 'can:service.access']);
        Route::get('services/{service}/invoice/whatsapp', 'sendInvoiceWhatsApp')->name('services.invoice.whatsapp')->middleware(['feature:service', 'can:service.access']);
    });

    Route::controller(PurchaseController::class)->group(function () {
        Route::get('purchases', 'index')->name('purchases.index')->middleware(['feature:purchase', 'can:purchase.view']);
        Route::get('purchases/create', 'create')->name('purchases.create')->middleware(['feature:purchase', 'can:purchase.create']);
        Route::post('purchases', 'store')->name('purchases.store')->middleware(['feature:purchase', 'can:purchase.create']);
        Route::post('purchases/{purchase}/settle-debt', 'settleDebt')->name('purchases.settle-debt')->middleware(['feature:purchase', 'can:purchase.approve']);
        Route::delete('purchases/{purchase}', 'destroy')->name('purchases.destroy')->middleware(['feature:purchase', 'can:purchase.delete']);
    });

    Route::get('stock-movements', [StockMovementController::class, 'index'])
        ->middleware(['feature:stock', 'can:inventory.view'])
        ->name('stock-movements.index');
    Route::post('stock-movements', [StockMovementController::class, 'store'])
        ->middleware(['feature:stock', 'can:inventory.adjust_stock'])
        ->name('stock-movements.store');
    Route::get('stock-movements/opname', [StockMovementController::class, 'opname'])
        ->middleware(['feature:stock', 'can:inventory.view', 'role:admin,gudang'])
        ->name('stock-movements.opname');
    Route::get('stock-movements/opname/export-xlsx', [StockMovementController::class, 'exportOpnameAuditXlsx'])
        ->middleware(['feature:stock', 'can:inventory.view', 'role:admin,gudang'])
        ->name('stock-movements.opname.export-xlsx');
    Route::post('stock-movements/opname', [StockMovementController::class, 'storeOpnameDraft'])
        ->middleware(['feature:stock', 'can:inventory.adjust_stock', 'role:admin,gudang'])
        ->name('stock-movements.opname.store');
    Route::post('stock-movements/opname/{stockOpname}/finalize', [StockMovementController::class, 'finalizeOpname'])
        ->middleware(['feature:stock', 'can:inventory.adjust_stock', 'role:admin,gudang'])
        ->name('stock-movements.opname.finalize');
    Route::get('stock-movements/stock-opname/{stockOpname}/print', [StockMovementController::class, 'printOpnameReport'])
        ->middleware(['feature:stock', 'can:inventory.view', 'role:admin,gudang'])
        ->name('stock-movements.opname.print');
    Route::get('stock-movements/opname/{stockOpname}', [StockMovementController::class, 'showOpnameReport'])
        ->middleware(['feature:stock', 'can:inventory.view', 'role:admin,gudang'])
        ->name('stock-movements.opname.report');

    Route::controller(FinanceController::class)->group(function () {
        Route::get('finances', 'index')->name('finances.index')->middleware(['feature:finance', 'can:finance.view']);
        Route::get('finances/laporan-hutang-piutang', 'debtReport')->name('finances.debt-report')->middleware(['feature:debt_receivable_report', 'can:finance.debt_report']);
        Route::get('finances/laporan-hutang-piutang/lunas', 'settledDebtReport')->name('finances.debt-report.settled')->middleware(['feature:debt_receivable_report', 'can:finance.debt_report']);
        Route::get('finances/laporan-hutang-piutang/export-csv', 'exportDebtReportCsv')->name('finances.debt-report.export.csv')->middleware(['feature:debt_receivable_report', 'can:finance.debt_report']);
        Route::get('finances/laporan-hutang-piutang/export-xlsx', 'exportDebtReportXlsx')->name('finances.debt-report.export.xlsx')->middleware(['feature:debt_receivable_report', 'can:finance.debt_report']);
        Route::post('finances/income', 'storeIncome')->name('finances.income.store')->middleware(['feature:finance', 'can:finance.create_income']);
        Route::post('finances/expense', 'storeExpense')->name('finances.expense.store')->middleware(['feature:finance', 'can:finance.create_expense']);
        Route::put('finances/{finance}', 'updateManual')->name('finances.manual.update')->middleware(['feature:finance', 'can:finance.view']);
        Route::post('finances/cash/open', 'openCash')->name('finances.cash.open')->middleware(['feature:finance', 'can:finance.create_income']);
        Route::post('finances/cash/close', 'closeCash')->name('finances.cash.close')->middleware(['feature:finance', 'can:finance.close_cash']);
        Route::get('finances/export', 'export')->name('finances.export')->middleware(['feature:finance', 'can:finance.report']);
        Route::get('finances/export-xlsx', 'exportXlsx')->name('finances.export.xlsx')->middleware(['feature:finance', 'can:finance.report']);
        Route::get('finances/export-pdf', 'exportPdf')->name('finances.export.pdf')->middleware(['feature:finance', 'can:finance.report']);
    });


    Route::controller(EmployeeCashAdvanceController::class)->group(function () {
        Route::get('kasbon', 'index')->name('kasbon.index')->middleware(['feature:kasbon', 'can:kasbon.view']);
        Route::get('kasbon/create', 'create')->name('kasbon.create')->middleware(['feature:kasbon', 'can:kasbon.create']);
        Route::post('kasbon', 'store')->name('kasbon.store')->middleware(['feature:kasbon', 'can:kasbon.create']);
        Route::get('kasbon-report', 'report')->name('kasbon.report')->middleware(['feature:kasbon', 'can:kasbon.report']);
        Route::get('kasbon/{kasbon}', 'show')->name('kasbon.show')->middleware(['feature:kasbon', 'can:kasbon.view']);
        Route::get('kasbon/{kasbon}/edit', 'edit')->name('kasbon.edit')->middleware(['feature:kasbon', 'can:kasbon.create']);
        Route::put('kasbon/{kasbon}', 'update')->name('kasbon.update')->middleware(['feature:kasbon', 'can:kasbon.create']);
        Route::post('kasbon/{kasbon}/approve', 'approve')->name('kasbon.approve')->middleware(['feature:kasbon', 'can:kasbon.approve']);
        Route::post('kasbon/{kasbon}/reject', 'reject')->name('kasbon.reject')->middleware(['feature:kasbon', 'can:kasbon.approve']);
        Route::post('kasbon/{kasbon}/disburse', 'disburse')->name('kasbon.disburse')->middleware(['feature:kasbon', 'can:kasbon.disburse']);
        Route::post('kasbon/{kasbon}/payments', 'storePayment')->name('kasbon.payments.store')->middleware(['feature:kasbon', 'can:kasbon.pay']);
        Route::delete('kasbon/{kasbon}', 'destroy')->name('kasbon.destroy')->middleware(['feature:kasbon', 'can:kasbon.delete']);
    });



    Route::controller(EmployeePartLoanController::class)->group(function () {
        Route::get('employee-part-loans', 'index')->name('employee-part-loans.index')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.view']);
        Route::get('employee-part-loans/create', 'create')->name('employee-part-loans.create')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.create']);
        Route::post('employee-part-loans', 'store')->name('employee-part-loans.store')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.create']);
        Route::get('employee-part-loan-report', 'report')->name('employee-part-loans.report')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.report']);
        Route::get('employee-part-loans/{employeePartLoan}', 'show')->name('employee-part-loans.show')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.view']);
        Route::get('employee-part-loans/{employeePartLoan}/edit', 'edit')->name('employee-part-loans.edit')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.create']);
        Route::put('employee-part-loans/{employeePartLoan}', 'update')->name('employee-part-loans.update')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.create']);
        Route::post('employee-part-loans/{employeePartLoan}/approve', 'approve')->name('employee-part-loans.approve')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.approve']);
        Route::post('employee-part-loans/{employeePartLoan}/reject', 'reject')->name('employee-part-loans.reject')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.approve']);
        Route::post('employee-part-loans/{employeePartLoan}/issue', 'issue')->name('employee-part-loans.issue')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.issue']);
        Route::post('employee-part-loans/{employeePartLoan}/payments', 'storePayment')->name('employee-part-loans.payments.store')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.pay']);
        Route::post('employee-part-loans/{employeePartLoan}/return', 'returnItems')->name('employee-part-loans.return')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.return']);
        Route::delete('employee-part-loans/{employeePartLoan}', 'destroy')->name('employee-part-loans.destroy')->middleware(['feature:employee_part_loan', 'can:employee_part_loan.delete']);
    });

    Route::get('employees/{employee}/identity', [EmployeeController::class, 'identity'])
        ->middleware(['feature:hrd', 'can:hrd.manage', 'signed:relative'])
        ->name('employees.identity');
    Route::resource('employees', EmployeeController::class)
        ->middleware(['feature:hrd', 'can:hrd.manage']);
    Route::get('hrd', [HrdDashboardController::class, 'index'])
        ->middleware(['feature:hrd', 'can:hrd.manage'])
        ->name('hrd.index');
    Route::get('hrd/attendance-report/print', [HrdDashboardController::class, 'printAttendanceReport'])
        ->middleware(['feature:hrd', 'can:hrd.manage'])
        ->name('hrd.attendance-report.print');
    Route::get('hrd/settings', [HrdSettingController::class, 'index'])
        ->middleware(['feature:hrd', 'can:hrd.manage'])
        ->name('hrd-settings.index');
    Route::post('hrd/settings', [HrdSettingController::class, 'update'])
        ->middleware(['feature:hrd', 'can:hrd.manage'])
        ->name('hrd-settings.update');
    Route::post('attendances/identify', [AttendanceController::class, 'identify'])
        ->middleware(['feature:hrd', 'can:attendance.manage'])
        ->name('attendances.identify');
    Route::get('attendances/print/report', [AttendanceController::class, 'printReport'])
        ->middleware(['feature:hrd', 'can:attendance.manage'])
        ->name('attendances.print.report');
    Route::resource('attendances', AttendanceController::class)
        ->only(['index', 'create', 'store', 'show'])
        ->middleware(['feature:hrd', 'can:attendance.manage', SubstituteBindings::class]);
    Route::post('attendances/{attendance}/late-remark', [AttendanceController::class, 'submitLateRemark'])
        ->middleware(['feature:hrd', 'can:attendance.manage'])
        ->name('attendances.late-remark.submit');
    Route::patch('attendances/{attendance}/late-remark/decision', [AttendanceController::class, 'decideLateRemark'])
        ->middleware(['feature:hrd', 'can:leave.approve'])
        ->name('attendances.late-remark.decision');


    Route::get('leave-requests', [LeaveRequestController::class, 'index'])
        ->middleware(['feature:hrd', 'permission:leave.request|leave.approve'])
        ->name('leave-requests.index');
    Route::get('leave-requests/create', [LeaveRequestController::class, 'create'])
        ->middleware(['feature:hrd', 'can:leave.request'])
        ->name('leave-requests.create');
    Route::post('leave-requests', [LeaveRequestController::class, 'store'])
        ->middleware(['feature:hrd', 'can:leave.request'])
        ->name('leave-requests.store');
    Route::patch('leave-requests/{leaveRequest}/approve', [LeaveRequestController::class, 'approve'])
        ->middleware(['feature:hrd', 'can:leave.approve'])
        ->name('leave-requests.approve');
    Route::patch('leave-requests/{leaveRequest}/reject', [LeaveRequestController::class, 'reject'])
        ->middleware(['feature:hrd', 'can:leave.approve'])
        ->name('leave-requests.reject');

    Route::get('payrolls/attendance-summary', [PayrollController::class, 'attendanceSummary'])
        ->middleware(['feature:payroll', 'can:payroll.manage'])
        ->name('payrolls.attendance-summary');
    Route::get('payrolls/cash-advances', [PayrollController::class, 'cashAdvances'])
        ->middleware(['feature:payroll', 'can:payroll.manage'])
        ->name('payrolls.cash-advances');
    Route::get('payrolls/part-loans', [PayrollController::class, 'partLoans'])
        ->middleware(['feature:payroll', 'can:payroll.manage'])
        ->name('payrolls.part-loans');
    Route::resource('payrolls', PayrollController::class)
        ->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy'])
        ->middleware(['feature:payroll', 'can:payroll.manage']);
    Route::get('payrolls/{payroll}/slip', [PayrollController::class, 'slip'])
        ->middleware(['feature:payroll', 'can:payroll.manage'])
        ->name('payrolls.slip');

    Route::get('warranties/reminders', [WarrantyController::class, 'reminder'])
        ->middleware(['feature:warranty', 'can:warranty.view'])
        ->name('warranties.reminder');
    Route::controller(WarrantyController::class)->group(function () {
        Route::get('warranties', 'index')->name('warranties.index')->middleware(['feature:warranty', 'can:warranty.view']);
        Route::get('warranties/create', 'create')->name('warranties.create')->middleware(['feature:warranty', 'can:warranty.claim']);
        Route::post('warranties', 'store')->name('warranties.store')->middleware(['feature:warranty', 'can:warranty.claim']);
        Route::get('warranties/{warranty}', 'show')->name('warranties.show')->middleware(['feature:warranty', 'can:warranty.view']);
        Route::get('warranties/{warranty}/edit', 'edit')->name('warranties.edit')->middleware(['feature:warranty', 'can:warranty.approve']);
        Route::put('warranties/{warranty}', 'update')->name('warranties.update')->middleware(['feature:warranty', 'can:warranty.approve']);
        Route::delete('warranties/{warranty}', 'destroy')->name('warranties.destroy')->middleware(['feature:warranty', 'can:warranty.approve']);
    });
    Route::post('warranties/{warranty}/claims', [WarrantyClaimController::class, 'store'])
        ->middleware(['feature:warranty', 'can:warranty.claim'])
        ->name('warranty-claims.store');
    Route::put('warranty-claims/{warrantyClaim}/diagnose', [WarrantyClaimController::class, 'diagnose'])
        ->middleware(['feature:warranty', 'can:warranty.approve'])
        ->name('warranty-claims.diagnose');
    Route::put('warranty-claims/{warrantyClaim}/approve', [WarrantyClaimController::class, 'approve'])
        ->middleware(['feature:warranty', 'can:warranty.approve'])
        ->name('warranty-claims.approve');
    Route::put('warranty-claims/{warrantyClaim}/reject', [WarrantyClaimController::class, 'reject'])
        ->middleware(['feature:warranty', 'can:warranty.approve'])
        ->name('warranty-claims.reject');
    Route::put('warranty-claims/{warrantyClaim}/resolve', [WarrantyClaimController::class, 'resolve'])
        ->middleware(['feature:warranty', 'can:warranty.approve'])
        ->name('warranty-claims.resolve');
    Route::put('warranty-claims/{warrantyClaim}/close', [WarrantyClaimController::class, 'close'])
        ->middleware(['feature:warranty', 'can:warranty.approve'])
        ->name('warranty-claims.close');


    Route::redirect('printing', 'percetakan');

    Route::prefix('percetakan')->name('printing.')->controller(PrintingModuleController::class)->group(function () {
        Route::get('/', 'index')
            ->middleware(['feature:printing', 'can:print.dashboard.view'])
            ->name('index');

        Route::get('/pesanan', 'orders')
            ->middleware(['feature:printing', 'permission:print.order.view|print.order.create'])
            ->name('orders.index');
        Route::get('/pesanan/create', 'createOrder')
            ->middleware(['feature:printing', 'permission:print.order.create'])
            ->name('orders.create');
        Route::post('/pesanan', 'storeOrder')
            ->middleware(['feature:printing', 'permission:print.order.create'])
            ->name('orders.store');
        Route::post('/pesanan/estimate', 'estimateOrder')
            ->middleware(['feature:printing', 'permission:print.order.create'])
            ->name('orders.estimate');
        Route::get('/pesanan/{order}', 'show')
            ->middleware(['feature:printing', 'can:print.order.view'])
            ->name('show');
        Route::get('/pesanan/{order}/edit', 'editOrder')
            ->middleware(['feature:printing', 'can:print.order.edit'])
            ->name('orders.edit');
        Route::put('/pesanan/{order}', 'updateOrder')
            ->middleware(['feature:printing', 'can:print.order.edit'])
            ->name('orders.update');
        Route::patch('/pesanan/{order}/status', 'updateStatus')
            ->middleware(['feature:printing', 'can:print.order.view'])
            ->name('orders.status');
        Route::post('/pesanan/{order}/payments', 'storePayment')
            ->middleware(['feature:printing', 'can:print.payment.manage'])
            ->name('orders.payments.store');
        Route::post('/pesanan/{order}/mark-debt', 'markAsDebt')
            ->middleware(['feature:printing', 'can:print.payment.manage'])
            ->name('orders.mark-debt');
        Route::post('/pesanan/{order}/files', 'storeFile')
            ->middleware(['feature:printing', 'can:print.order.edit'])
            ->name('orders.files.store');
        Route::get('/pesanan/{order}/invoice', 'invoice')
            ->middleware(['feature:printing', 'can:print.order.view'])
            ->name('orders.invoice');
        Route::get('/pesanan/{order}/receipt', 'receipt')
            ->middleware(['feature:printing', 'can:print.order.view'])
            ->name('orders.receipt');
        Route::delete('/pesanan/{order}', 'destroy')
            ->middleware(['feature:printing', 'can:print.order.delete'])
            ->name('orders.destroy');

        Route::get('/master/produk-layanan', 'products')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('master.products.index');
        Route::get('/master/produk-layanan/create', 'createProduct')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('master.products.create');
        Route::get('/master/produk-layanan/{product}/edit', 'editProduct')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('master.products.edit');
        Route::post('/master/produk-layanan', 'storeProduct')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('products.store');
        Route::put('/master/produk-layanan/{product}', 'updateProduct')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('products.update');
        Route::delete('/master/produk-layanan/{product}', 'destroyProduct')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('products.destroy');

        Route::get('/master/bahan', 'materials')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('master.materials.index');
        Route::post('/master/bahan', 'storeMaterial')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('materials.store');
        Route::put('/master/bahan/{material}', 'updateMaterial')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('materials.update');
        Route::delete('/master/bahan/{material}', 'destroyMaterial')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('materials.destroy');

        Route::get('/master/ukuran', 'sizes')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('master.sizes.index');
        Route::post('/master/ukuran', 'storeSize')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('sizes.store');
        Route::put('/master/ukuran/{size}', 'updateSize')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('sizes.update');
        Route::delete('/master/ukuran/{size}', 'destroySize')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('sizes.destroy');

        Route::get('/master/finishing', 'finishings')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('master.finishings.index');
        Route::post('/master/finishing', 'storeFinishing')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('finishings.store');
        Route::put('/master/finishing/{finishing}', 'updateFinishing')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('finishings.update');
        Route::delete('/master/finishing/{finishing}', 'destroyFinishing')
            ->middleware(['feature:printing', 'can:print.master.manage'])
            ->name('finishings.destroy');

        Route::get('/produksi', 'production')
            ->middleware(['feature:printing', 'can:print.production.manage'])
            ->name('production.index');
        Route::post('/pesanan/{order}/components', 'storeComponent')
            ->middleware(['feature:printing', 'can:printing.access'])
            ->name('orders.components.store');
        Route::delete('/pesanan/{order}/components/{component}', 'destroyComponent')
            ->middleware(['feature:printing', 'can:printing.access'])
            ->name('orders.components.destroy');

        Route::get('/pembayaran', 'payments')
            ->middleware(['feature:printing', 'can:print.payment.manage'])
            ->name('payments.index');

        Route::get('/tanda-terima-invoice', 'invoices')
            ->middleware(['feature:printing', 'can:print.order.view'])
            ->name('invoices.index');

        Route::get('/laporan', 'reports')
            ->middleware(['feature:printing', 'can:print.report.view'])
            ->name('reports');
        Route::get('/laporan/hutang-piutang/export-csv', 'exportDebtReportCsv')
            ->middleware(['feature:printing', 'can:print.report.view'])
            ->name('reports.debts.export.csv');
        Route::get('/laporan/hutang-piutang/export-xlsx', 'exportDebtReportXlsx')
            ->middleware(['feature:printing', 'can:print.report.view'])
            ->name('reports.debts.export.xlsx');

        Route::post('/ink-profiles', 'storeInkProfile')
            ->middleware(['feature:printing', 'can:printing.access'])
            ->name('ink-profiles.store');
    });


    Route::get('shipping-wallet', [ShippingWalletController::class, 'index'])->name('shipping-wallet.index')->middleware(['feature:shipping', 'can:shipping.view']);
    Route::post('shipping-wallet/deposits', [ShippingWalletController::class, 'store'])->name('shipping-wallet.deposits.store')->middleware(['feature:shipping', 'can:shipping.manage']);
    Route::get('shipping-wallet/deposits/{depositOrder}', [ShippingWalletController::class, 'show'])->name('shipping-wallet.deposits.show')->middleware(['feature:shipping', 'can:shipping.view']);
    Route::post('shipping-wallet/deposits/{depositOrder}/refresh', [ShippingWalletController::class, 'refresh'])->name('shipping-wallet.deposits.refresh')->middleware(['feature:shipping', 'can:shipping.manage']);

    Route::post('pos/shipping/jnt/rates', [PosShippingController::class, 'rates'])->name('pos.shipping.jnt.rates')->middleware(['feature:pos,shipping', 'can:pos.create']);

    Route::get('shipments', [ShipmentController::class, 'index'])->name('shipments.index')->middleware(['feature:shipping', 'can:shipping.view']);
    Route::get('shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show')->middleware(['feature:shipping', 'can:shipping.view']);
    Route::post('shipments/{shipment}/create-billing', [ShipmentController::class, 'createBilling'])->name('shipments.create-billing')->middleware(['feature:shipping', 'can:shipping.manage']);
    Route::get('shipments/{shipment}/create-billing', function (\App\Models\Shipment $shipment) {
        return redirect()
            ->route('shipments.show', $shipment)
            ->withErrors([
                'shipment' => 'Buat AWB harus dijalankan dari tombol/form, bukan membuka URL langsung.'
            ]);
    })->middleware(['feature:shipping', 'can:shipping.view']);
    Route::post('shipments/{shipment}/track', [ShipmentController::class, 'track'])->name('shipments.track')->middleware(['feature:shipping', 'can:shipping.manage']);
    Route::post('shipments/{shipment}/cancel', [ShipmentController::class, 'cancel'])->name('shipments.cancel')->middleware(['feature:shipping', 'can:shipping.cancel']);
    Route::get('shipments/{shipment}/label', [ShipmentController::class, 'label'])->name('shipments.label')->middleware(['feature:shipping', 'can:shipping.print']);

    Route::post('jnt-area-mappings/import', [JntAreaMappingController::class, 'import'])->name('jnt-area-mappings.import')->middleware(['feature:shipping', 'can:shipping.manage']);
    Route::resource('jnt-area-mappings', JntAreaMappingController::class)->except(['create', 'edit', 'show'])->middleware(['feature:shipping', 'can:shipping.manage']);

    Route::controller(PosController::class)->group(function () {
        Route::get('pos', 'index')->name('pos.index')->middleware(['feature:pos', 'can:pos.access']);
        Route::post('pos/cart', 'addToCart')->name('pos.cart.add')->middleware(['feature:pos', 'can:pos.create']);
        Route::post('pos/cart/scan', 'addByBarcodeOrSku')->name('pos.cart.scan')->middleware(['feature:pos', 'can:pos.create']);
        Route::patch('pos/cart/{product}', 'updateCart')->name('pos.cart.update')->middleware(['feature:pos', 'can:pos.create']);
        Route::delete('pos/cart/{product}', 'removeFromCart')->name('pos.cart.remove')->middleware(['feature:pos', 'can:pos.create']);
        Route::post('pos/checkout', 'checkout')->name('pos.checkout')->middleware(['feature:pos', 'can:pos.create']);
        Route::post('pos/transactions/{transaction}/settle-debt', 'settleDebt')->name('pos.transactions.settle-debt')->middleware(['feature:pos', 'can:pos.create']);
        Route::get('pos/sold-products-report/pdf', 'downloadSoldProductsReportPdf')->name('pos.sold-products-report.pdf')->middleware(['feature:pos', 'can:pos.access']);
        Route::get('pos/sold-products-report/xlsx', 'downloadSoldProductsReportXlsx')->name('pos.sold-products-report.xlsx')->middleware(['feature:pos', 'can:pos.access']);
        Route::get('pos/transactions/{transaction}/receipt', 'receipt')->name('pos.receipt')->middleware(['feature:pos', 'can:pos.print']);
        Route::get('pos/transactions/{transaction}/invoice/pdf', 'downloadInvoicePdf')->name('pos.invoice.pdf')->middleware(['feature:pos', 'can:pos.print']);
        Route::get('pos/transactions/{transaction}/invoice/whatsapp', 'sendInvoiceWhatsApp')->name('pos.invoice.whatsapp')->middleware(['feature:pos', 'can:pos.print']);
        Route::get('pos/transactions/{transaction}/receiver-print', 'printReceiver')->name('pos.receiver.print')->middleware(['feature:pos', 'can:pos.print']);
        Route::delete('pos/transactions/{transaction}', 'destroy')->name('pos.transactions.destroy')->middleware(['feature:pos', 'can:pos.delete']);
        Route::get('pos/products/prices', 'getProductPrices')->name('pos.products.prices')->middleware(['feature:pos', 'can:pos.access']);
        Route::post('pos/cart/recalculate', 'recalculateCart')->name('pos.cart.recalculate')->middleware(['feature:pos', 'can:pos.create']);
    });

    Route::get('sales-reports', [SalesReportController::class, 'index'])
        ->name('sales-reports.index')
        ->middleware(['feature:sales_report', 'can:sales_report.view']);

    Route::get('sales-reports/penjualan-per-kategori/{format}', [SalesCategoryReportController::class, 'export'])
        ->whereIn('format', ['csv', 'xlsx', 'pdf'])
        ->name('sales-reports.sales-per-category.export')
        ->middleware(['feature:sales_report', 'can:sales_report.view']);


    Route::middleware(['central.domain', 'feature:tenants', 'can:tenant.manage'])->group(function () {
        Route::get('admin/shipping-wallets', [AdminShippingWalletController::class, 'index'])->name('admin.shipping-wallets.index');
        Route::get('tenants/shipping-report', [CentralTenantShippingReportController::class, 'index'])->name('tenants.shipping-report.index');
        Route::get('tenants/shipping-report/pdf', [CentralTenantShippingReportController::class, 'pdf'])->name('tenants.shipping-report.pdf');
        Route::get('tenants/shipping-report/xlsx', [CentralTenantShippingReportController::class, 'xlsx'])->name('tenants.shipping-report.xlsx');
        Route::post('tenants/shipping-report/{tenant}/{shipment}/track', [CentralTenantShippingReportController::class, 'track'])->name('tenants.shipping-report.track');
        Route::get('tenants/official-partners', [TenantController::class, 'officialPartners'])
            ->name('tenants.official-partners.index');
        Route::get('tenants/official-partners/create', [TenantController::class, 'createOfficialPartner'])
            ->name('tenants.official-partners.create');
        Route::post('tenants/official-partners', [TenantController::class, 'storeOfficialPartner'])
            ->name('tenants.official-partners.store');
        Route::get('tenants/official-partners/{tenant}/edit', [TenantController::class, 'editOfficialPartner'])
            ->name('tenants.official-partners.edit');
        Route::put('tenants/official-partners/{tenant}', [TenantController::class, 'updateOfficialPartner'])
            ->name('tenants.official-partners.update');
        Route::delete('tenants/official-partners/{tenant}', [TenantController::class, 'destroyOfficialPartner'])
            ->name('tenants.official-partners.destroy');
        Route::resource('tenants', TenantController::class)
            ->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
        Route::post('tenants/sync-migrations', [TenantController::class, 'syncMigrations'])
            ->name('tenants.sync-migrations');
        Route::post('tenants/sync-roles', [TenantController::class, 'syncRoles'])
            ->name('tenants.sync-roles');
        Route::post('tenants/analyze-reverse-engineering', [TenantController::class, 'analyzeReverseEngineering'])
            ->name('tenants.analyze-reverse-engineering');
        Route::post('tenants/{tenant}/reset-database', [TenantController::class, 'resetDatabase'])
            ->name('tenants.reset-database');
        Route::post('tenants/{tenant}/reset-admin-credentials', [TenantController::class, 'resetAdminCredentials'])
            ->name('tenants.reset-admin-credentials');
        Route::get('tenants/auth-logs/feed', [TenantController::class, 'authLogsFeed'])
            ->name('tenants.auth-logs.feed');
        Route::get('tenants/screenshot-logs/feed', [TenantController::class, 'screenshotLogsFeed'])
            ->name('tenants.screenshot-logs.feed');

        Route::get('tenant-registrations', [TenantRegistrationController::class, 'index'])
            ->name('tenant-registrations.index');
        Route::post('tenant-registrations/{tenantRegistration}/approve', [TenantRegistrationController::class, 'approve'])
            ->name('tenant-registrations.approve');
        Route::post('tenant-registrations/{tenantRegistration}/reject', [TenantRegistrationController::class, 'reject'])
            ->name('tenant-registrations.reject');

        Route::resource('subscription-plans', SubscriptionPlanController::class)
            ->except(['show']);
        Route::get('vouchers/suggestions', [VoucherController::class, 'suggestions'])
            ->name('vouchers.suggestions');
        Route::resource('vouchers', VoucherController::class)
            ->except(['show']);
        Route::get('tenant-referrals', [TenantReferralController::class, 'index'])->name('tenant-referrals.index');
        Route::get('tenant-referrals/{tenant}', [TenantReferralController::class, 'show'])->name('tenant-referrals.show');
        Route::patch('tenant-referrals/{tenant}', [TenantReferralController::class, 'update'])->name('tenant-referrals.update');
        Route::post('tenant-referrals/{tenant}/regenerate-code', [TenantReferralController::class, 'regenerateCode'])->name('tenant-referrals.regenerate-code');
        Route::get('tenant-referral-withdrawals', [TenantReferralWithdrawalController::class, 'index'])->name('tenant-referral-withdrawals.index');
        Route::patch('tenant-referral-withdrawals/{withdrawal}/approve', [TenantReferralWithdrawalController::class, 'approve'])->name('tenant-referral-withdrawals.approve');
        Route::patch('tenant-referral-withdrawals/{withdrawal}/reject', [TenantReferralWithdrawalController::class, 'reject'])->name('tenant-referral-withdrawals.reject');
        Route::patch('tenant-referral-withdrawals/{withdrawal}/paid', [TenantReferralWithdrawalController::class, 'markPaid'])->name('tenant-referral-withdrawals.paid');
        Route::patch('subscription-plans/{subscriptionPlan}/toggle-landing-visibility', [SubscriptionPlanController::class, 'toggleLandingVisibility'])
            ->name('subscription-plans.toggle-landing-visibility');
        Route::patch('subscription-plans/{subscriptionPlan}/toggle-referral-visibility', [SubscriptionPlanController::class, 'toggleReferralVisibility'])
            ->name('subscription-plans.toggle-referral-visibility');

        Route::resource('manage/app-updates', AppUpdateController::class)->names('app-updates');
        Route::get('landing-growth', [LandingGrowthController::class, 'index'])
            ->name('landing-growth.index');
        Route::get('landing-growth/metrics', [LandingGrowthController::class, 'metrics'])
            ->name('landing-growth.metrics');
        Route::post('landing-growth/seo', [LandingGrowthController::class, 'updateSeo'])
            ->name('landing-growth.seo.update');
        Route::post('landing-growth/seo/optimize', [LandingGrowthController::class, 'optimize'])
            ->name('landing-growth.seo.optimize');


    Route::prefix('photo-book')->name('photobook.')->middleware(['feature:photobook'])->group(function () {
        Route::controller(\App\Http\Controllers\PhotobookAdminController::class)->group(function () {
            Route::get('/', 'dashboard')->name('dashboard');
            Route::get('/orders', 'orders')->name('orders.index');
        Route::delete('/orders/{id}', 'destroy')->name('orders.destroy');
        Route::get('/orders/{id}', 'show')->name('orders.show');
        Route::get('/orders/{id}/download-final-pdf', 'downloadFinalPdf')->name('orders.download-final-pdf');
        Route::get('/design-revisions', 'design')->name('design.index');
        Route::get('/production', 'production')->name('production.index');
        Route::get('/shipping', 'shipping')->name('shipping.index');
        Route::get('/reports', 'reports')->name('reports.index');
        Route::get('/settings', 'settings')->name('settings.index');
        Route::post('/settings', 'updateSettings')->name('settings.update');
        Route::post('/settings/jnt/test-connection', 'testJntConnection')->name('settings.jnt.test-connection');
        Route::post('/settings/jnt/test-rate', 'testJntRate')->name('settings.jnt.test-rate');
        Route::post('/settings/midtrans/test-connection', 'testMidtransConnection')->name('settings.midtrans.test-connection');
        Route::post('/settings/midtrans/create-test-payment', 'createMidtransTestPayment')->name('settings.midtrans.create-test-payment');
        Route::post('/settings/midtrans/simulate-webhook', 'simulateMidtransWebhook')->name('settings.midtrans.simulate-webhook');
        Route::get('/settings/midtrans/test-logs', 'midtransTestLogs')->name('settings.midtrans.test-logs');
        });

        Route::resource('/products', \App\Http\Controllers\PhotobookProductController::class)->parameters(['products' => 'product']);
        Route::post('/products/{product}/designs/attach', [\App\Http\Controllers\PhotobookProductController::class, 'attachDesign'])->name('products.designs.attach');
        Route::delete('/products/{product}/designs/{design}', [\App\Http\Controllers\PhotobookProductController::class, 'detachDesign'])->name('products.designs.detach');
        Route::post('/products/{product}/designs/{design}/toggle', [\App\Http\Controllers\PhotobookProductController::class, 'toggleDesign'])->name('products.designs.toggle');
        Route::post('/products/{product}/designs/{design}/move-up', [\App\Http\Controllers\PhotobookProductController::class, 'moveDesignUp'])->name('products.designs.move-up');
        Route::post('/products/{product}/designs/{design}/move-down', [\App\Http\Controllers\PhotobookProductController::class, 'moveDesignDown'])->name('products.designs.move-down');
    });

        Route::get('tenant-settings', [TenantSettingController::class, 'index'])
            ->name('tenant-settings.index');
        Route::post('tenant-settings', [TenantSettingController::class, 'update'])
            ->name('tenant-settings.update');
        Route::post('tenant-settings/sync-plan-modules', [TenantSettingController::class, 'syncPlanModules'])
            ->name('tenant-settings.sync-plan-modules');
        Route::post('tenant-settings/backup', [TenantSettingController::class, 'backup'])
            ->name('tenant-settings.backup');
        Route::post('tenant-settings/import', [TenantSettingController::class, 'import'])
            ->name('tenant-settings.import');
    });

Route::resource('roles', RoleController::class)
        ->middleware(['feature:roles', 'can:role.manage']);
    Route::resource('users', UserController::class)
        ->middleware(['feature:users', 'can:user.manage']);
});

require __DIR__.'/auth.php';


Route::prefix('desainer')->name('desainer.')->group(function (): void {
    Route::middleware('guest:photobook_contributor')->group(function (): void {
        Route::get('login', [\App\Http\Controllers\PhotobookContributorAuthController::class, 'showLogin'])->name('login');
        Route::post('login', [\App\Http\Controllers\PhotobookContributorAuthController::class, 'login'])->name('login.post');
    });

    Route::middleware('designer.portal')->group(function (): void {
        Route::post('logout', [\App\Http\Controllers\PhotobookContributorAuthController::class, 'logout'])->name('logout');
        Route::get('dashboard', [\App\Http\Controllers\PhotobookContributorDashboardController::class, 'index'])->name('dashboard');
        Route::get('designs', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'index'])->name('designs.index');
        Route::get('designs/create', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'create'])->name('designs.create');
        Route::post('designs', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'store'])->name('designs.store');
        Route::get('designs/{id}/edit', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'edit'])->name('designs.edit');
        Route::put('designs/{id}', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'update'])->name('designs.update');
        Route::delete('designs/{id}', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'destroy'])->name('designs.destroy');
        Route::post('designs/{id}/generate-schema', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'generateSchema'])->name('designs.generate-schema');
        Route::post('designs/{id}/parse-idml-schema', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'parseIdmlSchema'])->name('designs.parse-idml-schema');
        Route::get('designs/{id}/build-status', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'buildStatus'])->name('designs.build-status');

        Route::middleware('designer.admin.access')->group(function (): void {
            Route::post('designs/{id}/approve', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'approve'])->name('designs.approve');
            Route::post('designs/{id}/reject', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'reject'])->name('designs.reject');
            Route::post('designs/{id}/mark-review', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'markReview'])->name('designs.mark-review');
            Route::post('designs/{id}/toggle-active', [\App\Http\Controllers\PhotobookContributorDesignController::class, 'toggleActive'])->name('designs.toggle-active');
            Route::get('contributors', [\App\Http\Controllers\ContributorManagementController::class, 'index'])->name('contributors.index');
            Route::get('contributors/create', [\App\Http\Controllers\ContributorManagementController::class, 'create'])->name('contributors.create');
            Route::post('contributors', [\App\Http\Controllers\ContributorManagementController::class, 'store'])->name('contributors.store');
            Route::get('contributors/{id}', [\App\Http\Controllers\ContributorManagementController::class, 'show'])->name('contributors.show');
            Route::get('contributors/{id}/edit', [\App\Http\Controllers\ContributorManagementController::class, 'edit'])->name('contributors.edit');
            Route::put('contributors/{id}', [\App\Http\Controllers\ContributorManagementController::class, 'update'])->name('contributors.update');
            Route::post('contributors/{id}/toggle-status', [\App\Http\Controllers\ContributorManagementController::class, 'toggleStatus'])->name('contributors.toggle-status');
            Route::post('contributors/{id}/reset-password', [\App\Http\Controllers\ContributorManagementController::class, 'resetPassword'])->name('contributors.reset-password');
            Route::delete('contributors/{id}', [\App\Http\Controllers\ContributorManagementController::class, 'destroy'])->name('contributors.destroy');
            Route::get('roles', [\App\Http\Controllers\DesignerRoleController::class, 'index'])->name('roles.index');
        });
    });
});

Route::middleware(['auth', 'feature:photobook'])->prefix('photo-book')->name('photobook.contributor.')->group(function (): void {
    Route::get('contributors', [\App\Http\Controllers\PhotobookContributorAdminController::class, 'index'])->name('admin.index');
    Route::post('contributors', [\App\Http\Controllers\PhotobookContributorAdminController::class, 'store'])->name('admin.store');
    Route::put('contributors/{id}', [\App\Http\Controllers\PhotobookContributorAdminController::class, 'update'])->name('admin.update');
    Route::get('contributor-designs', [\App\Http\Controllers\PhotobookContributorAdminDesignController::class, 'index'])->name('design.index');
    Route::post('contributor-designs/{id}/approve', [\App\Http\Controllers\PhotobookContributorAdminDesignController::class, 'approve'])->name('design.approve');
    Route::post('contributor-designs/{id}/reject', [\App\Http\Controllers\PhotobookContributorAdminDesignController::class, 'reject'])->name('design.reject');
    Route::post('contributor-designs/{id}/toggle-active', [\App\Http\Controllers\PhotobookContributorAdminDesignController::class, 'toggle'])->name('design.toggle');
    Route::get('contributor-earnings', [\App\Http\Controllers\PhotobookContributorAdminEarningController::class, 'index'])->name('earning.index');
    Route::post('contributor-earnings/{id}/paid', [\App\Http\Controllers\PhotobookContributorAdminEarningController::class, 'markPaid'])->name('earning.paid');
});
