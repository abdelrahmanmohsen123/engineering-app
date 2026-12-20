<?php

use App\Http\Controllers\Api\V1\AccountingController;
use App\Http\Controllers\Api\V1\AiController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CmsAndPortalController;
use App\Http\Controllers\Api\V1\CrmController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\OperationsController;
use App\Http\Controllers\Api\V1\ProjectController;
use App\Http\Controllers\Api\V1\SuperAdminController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public Auth & Website
    Route::post('/auth/login', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/public/{companySlug}/site', [CmsAndPortalController::class, 'publicSite']);
    Route::post('/public/{companySlug}/leads', [CmsAndPortalController::class, 'publicSubmitLead'])->middleware('throttle:15,1');

    // Authenticated & Tenant-Isolated Routes
    Route::middleware(['auth:sanctum', 'tenant'])->group(function () {
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::get('/auth/me', [AuthController::class, 'me']);

        // Super Admin
        Route::prefix('super-admin')->middleware('perm:super_admin.manage')->group(function () {
            Route::get('/companies', [SuperAdminController::class, 'companies']);
            Route::post('/companies', [SuperAdminController::class, 'storeCompany']);
            Route::patch('/companies/{company}', [SuperAdminController::class, 'updateCompany']);
        });

        // Dashboard
        Route::get('/dashboard/summary', [DashboardController::class, 'summary'])->middleware('perm:dashboard.view');

        // Settings, Users & Audit Logs
        Route::patch('/settings/company', [AuthController::class, 'updateCompanySettings'])->middleware('perm:settings.manage');
        Route::get('/users', [AuthController::class, 'users'])->middleware('perm:settings.manage');
        Route::get('/audit-logs', [AuthController::class, 'auditLogs'])->middleware('perm:audit.view');

        // CRM
        Route::get('/leads', [CrmController::class, 'leads'])->middleware('perm:crm.view');
        Route::post('/leads', [CrmController::class, 'storeLead'])->middleware('perm:crm.manage');
        Route::post('/leads/{lead}/convert', [CrmController::class, 'convertLead'])->middleware('perm:crm.manage');
        Route::get('/customers', [CrmController::class, 'customers'])->middleware('perm:crm.view');
        Route::post('/customers', [CrmController::class, 'storeCustomer'])->middleware('perm:crm.manage');
        Route::get('/customers/{customer}', [CrmController::class, 'showCustomer'])->middleware('perm:crm.view');
        Route::get('/customers/{customer}/statement', [CrmController::class, 'customerStatement'])->middleware('perm:crm.view');

        // Projects, Stages, BOQ, Change Orders, Daily Reports, Media
        Route::get('/projects', [ProjectController::class, 'index'])->middleware('perm:projects.view');
        Route::post('/projects', [ProjectController::class, 'store'])->middleware('perm:projects.manage');
        Route::get('/projects/{project}', [ProjectController::class, 'show'])->middleware('perm:projects.view');
        Route::get('/projects/{project}/financials', [ProjectController::class, 'financials'])->middleware('perm:projects.view');
        Route::post('/projects/{project}/stages', [ProjectController::class, 'storeStage'])->middleware('perm:stages.manage');
        Route::patch('/projects/{project}/stages/{stage}', [ProjectController::class, 'updateStage'])->middleware('perm:stages.manage');
        Route::post('/projects/{project}/boq', [ProjectController::class, 'storeBoqItem'])->middleware('perm:boq.manage');
        Route::post('/projects/{project}/change-orders', [ProjectController::class, 'storeChangeOrder'])->middleware('perm:projects.manage');
        Route::post('/projects/{project}/change-orders/{changeOrder}/approve', [ProjectController::class, 'approveChangeOrder'])->middleware('perm:change_orders.approve');
        Route::post('/projects/{project}/daily-reports', [ProjectController::class, 'storeDailyReport'])->middleware('perm:stages.manage');
        Route::post('/projects/{project}/media', [ProjectController::class, 'storeMedia'])->middleware('perm:stages.manage');

        // Materials & Inventory
        Route::get('/materials', [OperationsController::class, 'materials'])->middleware('perm:materials.view');
        Route::post('/materials', [OperationsController::class, 'storeMaterial'])->middleware('perm:materials.manage');
        Route::get('/material-movements', [OperationsController::class, 'materialMovements'])->middleware('perm:materials.view');
        Route::post('/material-movements', [OperationsController::class, 'storeMaterialMovement'])->middleware('perm:materials.manage');

        // Suppliers & Subcontractors
        Route::get('/suppliers', [OperationsController::class, 'suppliers'])->middleware('perm:suppliers.view');
        Route::post('/suppliers', [OperationsController::class, 'storeSupplier'])->middleware('perm:suppliers.manage');
        Route::get('/subcontractor-claims', [OperationsController::class, 'subcontractorClaims'])->middleware('perm:suppliers.view');
        Route::post('/subcontractor-claims', [OperationsController::class, 'storeSubcontractorClaim'])->middleware('perm:suppliers.manage');
        Route::post('/subcontractor-claims/{claim}/approve', [OperationsController::class, 'approveSubcontractorClaim'])->middleware('perm:suppliers.manage');

        // Workers & Excel-Style Timesheets
        Route::get('/workers', [OperationsController::class, 'workers'])->middleware('perm:workers.view');
        Route::post('/workers', [OperationsController::class, 'storeWorker'])->middleware('perm:workers.manage');
        Route::get('/worker-timesheets', [OperationsController::class, 'workerTimesheets'])->middleware('perm:workers.view');
        Route::post('/worker-timesheets/bulk', [OperationsController::class, 'bulkWorkerTimesheets'])->middleware('perm:workers.manage');
        Route::post('/worker-advances', [OperationsController::class, 'storeWorkerAdvance'])->middleware('perm:workers.manage');
        Route::post('/worker-settlements', [OperationsController::class, 'settleWorkerWages'])->middleware('perm:workers.settle');

        // HR & Payroll
        Route::get('/employees', [OperationsController::class, 'employees'])->middleware('perm:hr.view');
        Route::post('/employees', [OperationsController::class, 'storeEmployee'])->middleware('perm:hr.manage');
        Route::get('/payroll-runs', [OperationsController::class, 'payrollRuns'])->middleware('perm:hr.view');
        Route::post('/payroll-runs', [OperationsController::class, 'storePayrollRun'])->middleware('perm:hr.manage');
        Route::post('/payroll-runs/{payrollRun}/approve', [OperationsController::class, 'approvePayrollRun'])->middleware('perm:payroll.approve');

        // Expenses
        Route::get('/expenses', [OperationsController::class, 'expenses'])->middleware('perm:expenses.view');
        Route::post('/expenses', [OperationsController::class, 'storeExpense'])->middleware('perm:expenses.create');
        Route::post('/expenses/{expense}/approve', [OperationsController::class, 'approveExpense'])->middleware('perm:expenses.approve');
        Route::post('/expenses/{expense}/reject', [OperationsController::class, 'rejectExpense'])->middleware('perm:expenses.approve');

        // Quotations, Invoices, Payments, Treasuries, Accounting & Reports
        Route::get('/quotations', [AccountingController::class, 'quotations'])->middleware('perm:invoices.view');
        Route::post('/quotations', [AccountingController::class, 'storeQuotation'])->middleware('perm:invoices.manage');
        Route::get('/invoices', [AccountingController::class, 'invoices'])->middleware('perm:invoices.view');
        Route::post('/invoices', [AccountingController::class, 'storeInvoice'])->middleware('perm:invoices.manage');
        Route::post('/invoices/{invoice}/post', [AccountingController::class, 'postInvoice'])->middleware('perm:invoices.manage');
        Route::get('/invoices/{invoice}/print', [AccountingController::class, 'printInvoice'])->middleware('perm:invoices.view');
        Route::get('/payments', [AccountingController::class, 'payments'])->middleware('perm:invoices.view');
        Route::post('/payments', [AccountingController::class, 'storePayment'])->middleware('perm:payments.manage');
        Route::get('/treasuries', [AccountingController::class, 'treasuries'])->middleware('perm:accounting.view');

        Route::get('/accounts', [AccountingController::class, 'accounts'])->middleware('perm:accounting.view');
        Route::get('/journal-entries', [AccountingController::class, 'journalEntries'])->middleware('perm:accounting.view');
        Route::post('/journal-entries', [AccountingController::class, 'storeJournalEntry'])->middleware('perm:accounting.post');
        Route::post('/journal-entries/{journalEntry}/reverse', [AccountingController::class, 'reverseJournalEntry'])->middleware('perm:accounting.post');

        Route::get('/reports/trial-balance', [AccountingController::class, 'trialBalance'])->middleware('perm:reports.view');
        Route::get('/reports/income-statement', [AccountingController::class, 'incomeStatement'])->middleware('perm:reports.view');
        Route::get('/reports/balance-sheet', [AccountingController::class, 'balanceSheet'])->middleware('perm:reports.view');
        Route::get('/reports/project-profitability', [AccountingController::class, 'projectProfitabilityReport'])->middleware('perm:profit.view');
        Route::get('/reports/export/{reportType}', [AccountingController::class, 'exportCsv'])->middleware('perm:reports.view');

        // AI Assistant (Read-Only)
        Route::post('/ai/chat', [AiController::class, 'chat'])->middleware('perm:ai.use');
        Route::get('/ai/conversations', [AiController::class, 'conversations'])->middleware('perm:ai.use');

        // CMS Admin
        Route::get('/cms/items', [CmsAndPortalController::class, 'cmsIndex'])->middleware('perm:cms.manage');
        Route::post('/cms/items', [CmsAndPortalController::class, 'cmsStore'])->middleware('perm:cms.manage');

        // Customer Portal
        Route::prefix('portal')->middleware('perm:portal.view')->group(function () {
            Route::get('/projects', [CmsAndPortalController::class, 'portalProjects']);
            Route::get('/projects/{projectId}', [CmsAndPortalController::class, 'portalProjectShow']);
            Route::post('/change-orders/{changeOrder}/approve', [CmsAndPortalController::class, 'portalApproveChangeOrder']);
            Route::post('/inquiries', [CmsAndPortalController::class, 'portalStoreInquiry']);
        });
    });
});
