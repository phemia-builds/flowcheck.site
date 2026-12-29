<?php

use App\Http\Controllers\Web\AiAccessController;
use App\Http\Controllers\Web\DashboardController;
use App\Http\Controllers\Web\SiteActivityController;
use App\Http\Controllers\Web\LoginController;
use App\Http\Controllers\Web\PurchaseRequestController;
use App\Http\Controllers\Web\PurchaseOrderController;
use App\Http\Controllers\Web\RfqController;
use App\Http\Controllers\Web\GrnController;
use App\Http\Controllers\Web\ContractController;
use App\Http\Controllers\Web\BoqController;
use App\Http\Controllers\Web\TenderController;
use App\Http\Controllers\Web\BudgetController;
use App\Http\Controllers\Web\ReportController;
use App\Http\Controllers\Web\VendorController;
use App\Http\Controllers\Web\InvoiceController;
use App\Http\Controllers\Web\NotificationController;
use App\Http\Controllers\Web\MfaController;
use App\Http\Controllers\Web\Settings\OrganisationController;
use App\Http\Controllers\Web\Settings\UserManagementController;
use App\Http\Controllers\Web\Settings\DepartmentController;
use App\Http\Controllers\Web\Settings\WorkflowController;
use App\Http\Controllers\Web\Settings\IntegrationController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('landing'))->name('landing');
Route::post('/waitlist', [\App\Http\Controllers\WaitlistController::class, 'store'])->middleware('throttle:6,1')->name('waitlist.store');

// Auth routes
Route::get('/auth/login', [LoginController::class, 'show'])->name('login');
Route::post('/auth/login', [LoginController::class, 'store'])->middleware('throttle:10,1');

Route::middleware('guest')->group(function () {
    Route::get('/forgot-password', [\App\Http\Controllers\Web\PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [\App\Http\Controllers\Web\PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-password/{token}', [\App\Http\Controllers\Web\PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [\App\Http\Controllers\Web\PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])->name('logout')->middleware('auth');

// MFA verification (auth but pre-mfa)
Route::middleware('auth')->group(function () {
    Route::get('/mfa/verify', [MfaController::class, 'showVerify'])->name('mfa.verify');
    Route::post('/mfa/verify', [MfaController::class, 'verify'])->name('mfa.verify.post');
    Route::get('/mfa/setup', [MfaController::class, 'showSetup'])->name('mfa.setup');
    Route::post('/mfa/setup', [MfaController::class, 'confirmSetup'])->name('mfa.setup.confirm');
});

// Invitation acceptance (guest)
Route::get('/accept-invitation/{token}', [UserManagementController::class, 'acceptInvitation'])->name('invitation.accept');
Route::post('/accept-invitation/{token}', [UserManagementController::class, 'processInvitation'])->name('invitation.process');

// Protected app routes
Route::middleware(['auth', 'mfa.check', 'org.scoped'])->prefix('app')->name('app.')->group(function () {

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Platform owner: website visitors, sign-ins and pilot requests
    Route::get('/site-activity', [SiteActivityController::class, 'index'])->name('site-activity');

    // AI assistant (MCP) access tokens — each user manages their own
    Route::get('/ai-access', [AiAccessController::class, 'index'])->name('ai-access.index');
    Route::post('/ai-access', [AiAccessController::class, 'store'])->name('ai-access.store');
    Route::delete('/ai-access/{token}', [AiAccessController::class, 'destroy'])->name('ai-access.destroy');

    // Purchase Requests
    Route::resource('purchase-requests', PurchaseRequestController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/purchase-requests/{purchaseRequest}/submit', [PurchaseRequestController::class, 'submit'])->name('purchase-requests.submit');
    Route::post('/purchase-requests/{purchaseRequest}/approve', [PurchaseRequestController::class, 'approve'])->name('purchase-requests.approve');
    Route::post('/purchase-requests/{purchaseRequest}/reject', [PurchaseRequestController::class, 'reject'])->name('purchase-requests.reject');

    // Purchase Orders
    Route::resource('purchase-orders', PurchaseOrderController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/purchase-orders/{purchaseOrder}/approve', [PurchaseOrderController::class, 'approve'])->name('purchase-orders.approve');
    Route::post('/purchase-orders/{purchaseOrder}/cancel', [PurchaseOrderController::class, 'cancel'])->name('purchase-orders.cancel');
    Route::get('/purchase-orders/{purchaseOrder}/pdf', [PurchaseOrderController::class, 'pdf'])->name('purchase-orders.pdf');

    // RFQs
    Route::resource('rfqs', RfqController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/rfqs/{rfq}/quotes', [RfqController::class, 'storeQuote'])->name('rfqs.quotes.store');
    Route::post('/rfqs/{rfq}/close', [RfqController::class, 'close'])->name('rfqs.close');
    Route::post('/rfqs/{rfq}/select-quote/{quote}', [RfqController::class, 'selectQuote'])->name('rfqs.select-quote');

    // GRNs
    Route::resource('grns', GrnController::class)->only(['index', 'create', 'store', 'show']);
    Route::get('/grns/{grn}/pdf', [GrnController::class, 'pdf'])->name('grns.pdf');

    // Contracts
    Route::resource('contracts', ContractController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/contracts/{contract}/close', [ContractController::class, 'close'])->name('contracts.close');

    // BOQs
    Route::resource('boqs', BoqController::class)->except(['destroy']);
    Route::get('/boqs/{boq}/pdf', [BoqController::class, 'pdf'])->name('boqs.pdf');

    // Tenders
    Route::resource('tenders', TenderController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/tenders/{tender}/submissions', [TenderController::class, 'storeSubmission'])->name('tenders.submissions.store');
    Route::post('/tenders/{tender}/publish', [TenderController::class, 'publish'])->name('tenders.publish');
    Route::post('/tenders/{tender}/close', [TenderController::class, 'close'])->name('tenders.close');
    Route::post('/tenders/{tender}/award/{submission}', [TenderController::class, 'award'])->name('tenders.award');

    // Vendors
    Route::resource('vendors', VendorController::class)->except(['destroy']);
    Route::post('/vendors/{vendor}/approve', [VendorController::class, 'approve'])->name('vendors.approve');

    // Invoices
    Route::resource('invoices', InvoiceController::class)->only(['index', 'create', 'store', 'show']);
    Route::post('/invoices/{invoice}/mark-id', [InvoiceController::class, 'markId'])->name('invoices.mark-id');
    Route::post('/invoices/{invoice}/approve', [InvoiceController::class, 'approve'])->name('invoices.approve');
    Route::post('/invoices/{invoice}/rematch', [InvoiceController::class, 'rematch'])->name('invoices.rematch');
    Route::get('/invoices/{invoice}/file', [InvoiceController::class, 'file'])->name('invoices.file');
    Route::post('/invoices/{invoice}/paid', [InvoiceController::class, 'markPaid'])->name('invoices.paid');
    Route::get('/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('invoices.pdf');

    // Budgets
    Route::resource('budgets', BudgetController::class)->only(['index', 'create', 'store', 'show', 'update']);

    // Reports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/spend-by-department', [ReportController::class, 'spendByDepartment'])->name('reports.spend-by-department');
    Route::get('/reports/pr-status', [ReportController::class, 'prStatus'])->name('reports.pr-status');
    Route::get('/reports/invoice-aging', [ReportController::class, 'invoiceAging'])->name('reports.invoice-aging');
    Route::get('/reports/vendor-performance', [ReportController::class, 'vendorPerformance'])->name('reports.vendor-performance');
    Route::get('/reports/audit-trail', [ReportController::class, 'auditTrail'])->name('reports.audit-trail');
    Route::get('/reports/local-content', [ReportController::class, 'localContent'])->name('reports.local-content');
    Route::get('/reports/budget-utilisation', [ReportController::class, 'budgetUtilisation'])->name('reports.budget-utilisation');

    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/feed', [NotificationController::class, 'feed'])->name('notifications.feed');
    Route::post('/notifications/{id}/read', [NotificationController::class, 'markRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.read-all');

    // Pilot waitlist (product team only)
    Route::get('/waitlist', [\App\Http\Controllers\WaitlistController::class, 'index'])->name('waitlist.index');

    // Settings
    Route::get('/settings', [OrganisationController::class, 'index'])->name('settings.index');
    Route::get('/settings/profile', [OrganisationController::class, 'profile'])->name('settings.profile');
    Route::put('/settings/profile', [OrganisationController::class, 'updateProfile'])->name('settings.profile.update');

    Route::get('/settings/users', [UserManagementController::class, 'index'])->name('settings.users.index');
    Route::get('/settings/users/invite', [UserManagementController::class, 'invite'])->name('settings.users.invite');
    Route::post('/settings/users/invite', [UserManagementController::class, 'sendInvitation'])->name('settings.users.send-invitation');
    Route::post('/settings/users/{user}/deactivate', [UserManagementController::class, 'deactivate'])->name('settings.users.deactivate');
    Route::post('/settings/users/{user}/reactivate', [UserManagementController::class, 'reactivate'])->name('settings.users.reactivate');

    Route::resource('settings/departments', DepartmentController::class)->except(['show'])->names('settings.departments');

    Route::resource('settings/workflows', WorkflowController::class)->except(['show'])->names('settings.workflows');

    Route::get('/settings/plans', [OrganisationController::class, 'plans'])->name('settings.plans');
    Route::get('/settings/integrations', [IntegrationController::class, 'index'])->name('settings.integrations');
});
