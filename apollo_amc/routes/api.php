<?php

use App\Http\Controllers\Api\V1\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Api\V1\Auth\AccountController;
use App\Http\Controllers\Api\V1\Admin\PlatformController;
use App\Http\Controllers\Api\V1\Auth\AuthController;
use App\Http\Controllers\Api\V1\Auth\RegistrationController;
use App\Http\Controllers\Api\V1\Billing\BillingController;
use App\Http\Controllers\Api\V1\Billing\RazorpayWebhookController;
use App\Http\Controllers\Api\V1\Company\AmcContractController;
use App\Http\Controllers\Api\V1\Company\AmcTypeController;
use App\Http\Controllers\Api\V1\Company\BranchController;
use App\Http\Controllers\Api\V1\Company\CompanyController;
use App\Http\Controllers\Api\V1\Company\CustomerController;
use App\Http\Controllers\Api\V1\Company\EmployeeController;
use App\Http\Controllers\Api\V1\Company\EquipmentCategoryController;
use App\Http\Controllers\Api\V1\Company\EquipmentController;
use App\Http\Controllers\Api\V1\Company\ChecklistController;
use App\Http\Controllers\Api\V1\Company\ComplaintController;
use App\Http\Controllers\Api\V1\Company\ImportController;
use App\Http\Controllers\Api\V1\Company\OperationsController;
use App\Http\Controllers\Api\V1\Company\ServiceReportController;
use App\Http\Controllers\Api\V1\Company\ServiceVisitController;
use App\Http\Controllers\Api\V1\PublicSite\PublicEquipmentController;
use App\Http\Controllers\Api\V1\PublicSite\PublicQuotationController;
use App\Http\Controllers\Api\V1\Company\InvoiceController;
use App\Http\Controllers\Api\V1\Company\NotificationController;
use App\Http\Controllers\Api\V1\Company\PaymentController;
use App\Http\Controllers\Api\V1\Company\QuotationController;
use App\Http\Controllers\Api\V1\Company\RenewalController;
use App\Http\Controllers\Api\V1\Company\ReportController;
use App\Http\Controllers\Api\V1\Company\WhatsAppController;
use App\Http\Controllers\Api\V1\Company\ActivityLogController;
use App\Http\Controllers\Api\V1\Company\DeviceController;
use App\Http\Controllers\Api\V1\Admin\BackupController;
use App\Http\Controllers\Api\V1\Webhooks\WhatsAppWebhookController;
use App\Http\Controllers\Api\V1\HealthController;
use App\Http\Controllers\Api\V1\PermissionController;
use App\Http\Controllers\Api\V1\RoleController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Apollo AMC REST API v1   (full inventory: docs/api/04-api-inventory.md)
|--------------------------------------------------------------------------
| jwt:admin   → Super Admin audience only
| jwt:company → Company users; tenant derived from token + membership
*/

Route::prefix('v1')->group(function () {

    Route::get('/', HealthController::class);
    Route::get('health', HealthController::class);

    // ---------------- Super Admin ----------------
    Route::prefix('admin/auth')->group(function () {
        Route::post('login', [AdminAuthController::class, 'login'])->middleware('throttle:login');
        Route::post('refresh', [AdminAuthController::class, 'refresh'])->middleware('throttle:refresh');

        Route::middleware(['jwt:admin', 'throttle:api'])->group(function () {
            Route::post('logout', [AdminAuthController::class, 'logout']);
            Route::get('me', [AdminAuthController::class, 'me']);
            Route::get('sessions', [AdminAuthController::class, 'sessions']);
            Route::delete('sessions/{sessionId}', [AdminAuthController::class, 'revokeSession'])->where('sessionId', '[0-9A-Za-z]{26}');
        });
    });

    Route::prefix('admin')->middleware(['jwt:admin', 'throttle:api', 'platform'])->group(function () {
        Route::get('dashboard', [PlatformController::class, 'dashboard'])->middleware('perm:platform.revenue.view');

        Route::get('companies', [PlatformController::class, 'companies'])->middleware('perm:platform.companies.view');
        Route::get('companies/{publicId}', [PlatformController::class, 'company'])->middleware('perm:platform.companies.view');
        Route::post('companies/{publicId}/suspend', [PlatformController::class, 'suspend'])->middleware('perm:platform.companies.suspend');
        Route::post('companies/{publicId}/activate', [PlatformController::class, 'activate'])->middleware('perm:platform.companies.suspend');
        Route::post('companies/{publicId}/extend', [PlatformController::class, 'extend'])->middleware('perm:platform.subscriptions.manage');

        Route::get('plans', [PlatformController::class, 'plans'])->middleware('perm:platform.plans.manage');
        Route::put('plans/{id}', [PlatformController::class, 'updatePlan'])->middleware('perm:platform.plans.manage')->whereNumber('id');
        Route::put('settings/trial', [PlatformController::class, 'updateTrial'])->middleware('perm:platform.settings.manage');
        Route::get('industry-templates', [PlatformController::class, 'industries'])->middleware('perm:platform.templates.manage');

        Route::get('payments', [PlatformController::class, 'payments'])->middleware('perm:platform.payments.view');
        Route::get('invoices/{id}/pdf', [PlatformController::class, 'invoicePdf'])->middleware(['throttle:heavy', 'perm:platform.payments.view'])->whereNumber('id');
    });

    // ---------------- Public (no login) ----------------
    Route::get('plans', [BillingController::class, 'plans']);
    Route::get('app-config', [DeviceController::class, 'appConfig']);
    Route::get('public/registration-options', [RegistrationController::class, 'options']);
    Route::get('public/company-logo/{publicId}', [CompanyController::class, 'logo']);
    Route::middleware('throttle:public-qr')->group(function () {
        Route::get('public/equipment/{publicId}', [PublicEquipmentController::class, 'show']);
        Route::post('public/equipment/{publicId}/complaints', [PublicEquipmentController::class, 'complaint']);
        Route::get('public/quotations/{publicId}', [PublicQuotationController::class, 'show']);
        Route::get('public/quotations/{publicId}/pdf', [PublicQuotationController::class, 'pdf']);
        Route::post('public/quotations/{publicId}/respond', [PublicQuotationController::class, 'respond']);
    });
    Route::post('webhooks/razorpay', RazorpayWebhookController::class)->middleware('throttle:webhooks');
    Route::get('webhooks/whatsapp/{companyPublicId}', [WhatsAppWebhookController::class, 'verify'])->middleware('throttle:webhooks');
    Route::post('webhooks/whatsapp/{companyPublicId}', [WhatsAppWebhookController::class, 'receive'])->middleware('throttle:webhooks');

    // ---------------- Company authentication ----------------
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
        Route::post('refresh', [AuthController::class, 'refresh'])->middleware('throttle:refresh');
        Route::post('forgot-password', [AccountController::class, 'forgotPassword'])->middleware('throttle:auth-sensitive');
        Route::post('reset-password', [AccountController::class, 'resetPassword'])->middleware('throttle:auth-sensitive');
        Route::post('verify-email', [AccountController::class, 'verifyEmail'])->middleware('throttle:auth-sensitive');
        Route::post('register', [RegistrationController::class, 'register'])->middleware('throttle:register');
        Route::post('resend-verification-email', [RegistrationController::class, 'resend'])->middleware('throttle:auth-sensitive');

        Route::middleware(['jwt:company', 'throttle:api'])->group(function () {
            Route::post('logout', [AuthController::class, 'logout']);
            Route::get('me', [AuthController::class, 'me']);
            Route::get('sessions', [AuthController::class, 'sessions']);
            Route::delete('sessions/{sessionId}', [AuthController::class, 'revokeSession'])->where('sessionId', '[0-9A-Za-z]{26}');
            Route::post('resend-verification', [AccountController::class, 'resendVerification'])->middleware('throttle:auth-sensitive');
        });
    });

    // ---------------- Company (tenant) resources ----------------
    Route::middleware(['jwt:company', 'throttle:api'])->group(function () {
        Route::get('permissions', [PermissionController::class, 'index'])->middleware('perm:roles.view');

        Route::get('roles', [RoleController::class, 'index'])->middleware('perm:roles.view');
        Route::post('roles', [RoleController::class, 'store'])->middleware('perm:roles.create');
        Route::get('roles/{role}', [RoleController::class, 'show'])->middleware('perm:roles.view')->whereNumber('role');
        Route::put('roles/{role}', [RoleController::class, 'update'])->middleware('perm:roles.edit')->whereNumber('role');
        Route::delete('roles/{role}', [RoleController::class, 'destroy'])->middleware('perm:roles.delete')->whereNumber('role');

        // ---------------- Phase 3: core AMC (writes are blocked when the subscription is read-only) ----------------
        Route::get('company', [CompanyController::class, 'show'])->middleware('perm:company.view');
        Route::put('company', [CompanyController::class, 'update'])->middleware(['perm:company.edit', 'subscribed']);
        Route::post('company/logo', [CompanyController::class, 'uploadLogo'])->middleware(['perm:company.edit', 'subscribed']);

        Route::get('branches', [BranchController::class, 'index'])->middleware('perm:branches.view');
        Route::post('branches', [BranchController::class, 'store'])->middleware(['perm:branches.create', 'subscribed']);
        Route::put('branches/{branch}', [BranchController::class, 'update'])->middleware(['perm:branches.edit', 'subscribed'])->whereNumber('branch');
        Route::delete('branches/{branch}', [BranchController::class, 'destroy'])->middleware(['perm:branches.delete', 'subscribed'])->whereNumber('branch');

        Route::get('employees/options', [EmployeeController::class, 'options']);
        Route::get('employees', [EmployeeController::class, 'index'])->middleware('perm:employees.view');
        Route::get('employees/{id}', [EmployeeController::class, 'show'])->middleware('perm:employees.view')->whereNumber('id');
        Route::post('employees', [EmployeeController::class, 'store'])->middleware(['perm:employees.create', 'subscribed']);
        Route::put('employees/{id}', [EmployeeController::class, 'update'])->middleware(['perm:employees.edit', 'subscribed'])->whereNumber('id');
        Route::post('employees/{id}/deactivate', [EmployeeController::class, 'deactivate'])->middleware('perm:employees.manage')->whereNumber('id');
        Route::post('employees/{id}/activate', [EmployeeController::class, 'activate'])->middleware(['perm:employees.manage', 'subscribed'])->whereNumber('id');
        Route::post('employees/{id}/reset-password', [EmployeeController::class, 'resetPassword'])->middleware('perm:employees.manage')->whereNumber('id');

        Route::get('customers/options', [CustomerController::class, 'options'])->middleware('perm:customers.view');
        Route::get('customers/duplicates', [CustomerController::class, 'duplicates'])->middleware('perm:customers.view');
        Route::get('customers', [CustomerController::class, 'index'])->middleware('perm:customers.view');
        Route::get('customers/{id}', [CustomerController::class, 'show'])->middleware('perm:customers.view')->whereNumber('id');
        Route::post('customers', [CustomerController::class, 'store'])->middleware(['perm:customers.create', 'subscribed']);
        Route::put('customers/{id}', [CustomerController::class, 'update'])->middleware(['perm:customers.edit', 'subscribed'])->whereNumber('id');
        Route::post('customers/{id}/archive', [CustomerController::class, 'archive'])->middleware(['perm:customers.edit', 'subscribed'])->whereNumber('id');
        Route::post('customers/{id}/restore', [CustomerController::class, 'restore'])->middleware(['perm:customers.edit', 'subscribed'])->whereNumber('id');
        Route::delete('customers/{id}', [CustomerController::class, 'destroy'])->middleware(['perm:customers.delete', 'subscribed'])->whereNumber('id');
        Route::get('customers/{id}/locations', [CustomerController::class, 'locations'])->middleware('perm:customer_locations.view')->whereNumber('id');
        Route::post('customers/{id}/locations', [CustomerController::class, 'storeLocation'])->middleware(['perm:customer_locations.create', 'subscribed'])->whereNumber('id');
        Route::put('customer-locations/{locationId}', [CustomerController::class, 'updateLocation'])->middleware(['perm:customer_locations.edit', 'subscribed'])->whereNumber('locationId');
        Route::delete('customer-locations/{locationId}', [CustomerController::class, 'destroyLocation'])->middleware(['perm:customer_locations.delete', 'subscribed'])->whereNumber('locationId');

        Route::get('equipment-categories', [EquipmentCategoryController::class, 'index'])->middleware('perm:equipment.view');
        Route::post('equipment-categories', [EquipmentCategoryController::class, 'store'])->middleware(['perm:equipment.manage', 'subscribed']);
        Route::put('equipment-categories/{category}', [EquipmentCategoryController::class, 'update'])->middleware(['perm:equipment.manage', 'subscribed'])->whereNumber('category');
        Route::delete('equipment-categories/{category}', [EquipmentCategoryController::class, 'destroy'])->middleware(['perm:equipment.manage', 'subscribed'])->whereNumber('category');

        Route::get('equipment', [EquipmentController::class, 'index'])->middleware('perm:equipment.view');
        Route::get('equipment/{id}', [EquipmentController::class, 'show'])->middleware('perm:equipment.view')->whereNumber('id');
        Route::post('equipment', [EquipmentController::class, 'store'])->middleware(['perm:equipment.create', 'subscribed']);
        Route::put('equipment/{id}', [EquipmentController::class, 'update'])->middleware(['perm:equipment.edit', 'subscribed'])->whereNumber('id');
        Route::delete('equipment/{id}', [EquipmentController::class, 'destroy'])->middleware(['perm:equipment.delete', 'subscribed'])->whereNumber('id');
        Route::get('warranties', [EquipmentController::class, 'warranties'])->middleware('perm:warranties.view');
        Route::post('equipment/{id}/warranties', [EquipmentController::class, 'storeWarranty'])->middleware(['perm:warranties.create', 'subscribed'])->whereNumber('id');
        Route::put('warranties/{warrantyId}', [EquipmentController::class, 'updateWarranty'])->middleware(['perm:warranties.edit', 'subscribed'])->whereNumber('warrantyId');
        Route::delete('warranties/{warrantyId}', [EquipmentController::class, 'destroyWarranty'])->middleware(['perm:warranties.delete', 'subscribed'])->whereNumber('warrantyId');

        Route::get('amc-types', [AmcTypeController::class, 'index'])->middleware('perm:amc_contracts.view');
        Route::post('amc-types', [AmcTypeController::class, 'store'])->middleware(['perm:amc_contracts.manage', 'subscribed']);
        Route::put('amc-types/{amcType}', [AmcTypeController::class, 'update'])->middleware(['perm:amc_contracts.manage', 'subscribed'])->whereNumber('amcType');
        Route::delete('amc-types/{amcType}', [AmcTypeController::class, 'destroy'])->middleware(['perm:amc_contracts.manage', 'subscribed'])->whereNumber('amcType');

        Route::post('amc-contracts/pricing', [AmcContractController::class, 'pricing'])->middleware('perm:amc_contracts.view');
        Route::post('amc-contracts/overlaps', [AmcContractController::class, 'overlaps'])->middleware('perm:amc_contracts.view');
        Route::get('amc-contracts', [AmcContractController::class, 'index'])->middleware('perm:amc_contracts.view');
        Route::get('amc-contracts/{id}', [AmcContractController::class, 'show'])->middleware('perm:amc_contracts.view')->whereNumber('id');
        Route::get('amc-contracts/{id}/pdf', [AmcContractController::class, 'pdf'])->middleware(['throttle:heavy', 'perm:amc_contracts.print'])->whereNumber('id');
        Route::post('amc-contracts', [AmcContractController::class, 'store'])->middleware(['perm:amc_contracts.create', 'subscribed']);
        Route::put('amc-contracts/{id}', [AmcContractController::class, 'update'])->middleware(['perm:amc_contracts.edit', 'subscribed'])->whereNumber('id');
        Route::delete('amc-contracts/{id}', [AmcContractController::class, 'destroy'])->middleware(['perm:amc_contracts.delete', 'subscribed'])->whereNumber('id');
        Route::post('amc-contracts/{id}/activate', [AmcContractController::class, 'activate'])->middleware(['perm:amc_contracts.approve', 'subscribed'])->whereNumber('id');
        Route::post('amc-contracts/{id}/cancel', [AmcContractController::class, 'cancel'])->middleware(['perm:amc_contracts.approve', 'subscribed'])->whereNumber('id');
        Route::post('amc-contracts/{id}/suspend', [AmcContractController::class, 'suspend'])->middleware(['perm:amc_contracts.approve', 'subscribed'])->whereNumber('id');
        Route::post('amc-contracts/{id}/resume', [AmcContractController::class, 'resume'])->middleware(['perm:amc_contracts.approve', 'subscribed'])->whereNumber('id');

        Route::get('imports/types', [ImportController::class, 'types'])->middleware('perm:imports.view');
        Route::get('imports/templates/{type}', [ImportController::class, 'template'])->middleware(['throttle:heavy', 'perm:imports.view']);
        Route::get('imports', [ImportController::class, 'index'])->middleware('perm:imports.view');
        Route::get('imports/{id}', [ImportController::class, 'show'])->middleware('perm:imports.view')->whereNumber('id');
        Route::get('imports/{id}/errors', [ImportController::class, 'errors'])->middleware(['throttle:heavy', 'perm:imports.view'])->whereNumber('id');
        Route::post('imports', [ImportController::class, 'store'])->middleware(['throttle:heavy', 'perm:imports.create', 'subscribed', 'throttle:auth-sensitive']);
        Route::post('imports/{id}/confirm', [ImportController::class, 'confirm'])->middleware(['perm:imports.create', 'subscribed'])->whereNumber('id');

        // ---------------- Phase 4: field service ----------------
        Route::get('dashboard/operations', [OperationsController::class, 'dashboard'])->middleware('perm:dashboard.view');
        Route::get('technician/summary', [OperationsController::class, 'technician'])->middleware('perm:service_visits.view');
        Route::get('equipment/{id}/qr', [OperationsController::class, 'qr'])->middleware(['throttle:heavy', 'perm:equipment.view'])->whereNumber('id');
        Route::get('technicians/workload', [ServiceVisitController::class, 'workload'])->middleware('perm:technicians.view');

        Route::get('service-visits/calendar', [ServiceVisitController::class, 'calendar'])->middleware('perm:service_visits.view');
        Route::post('service-visits/bulk-assign', [ServiceVisitController::class, 'bulkAssign'])->middleware(['perm:service_visits.assign', 'subscribed']);
        Route::get('service-visits', [ServiceVisitController::class, 'index'])->middleware('perm:service_visits.view');
        Route::get('service-visits/{id}', [ServiceVisitController::class, 'show'])->middleware('perm:service_visits.view')->whereNumber('id');
        Route::get('service-visits/{id}/job', [ServiceVisitController::class, 'job'])->middleware('perm:service_visits.view')->whereNumber('id');
        Route::post('service-visits', [ServiceVisitController::class, 'store'])->middleware(['perm:service_visits.create', 'subscribed']);
        Route::post('service-visits/{id}/assign', [ServiceVisitController::class, 'assign'])->middleware(['perm:service_visits.assign', 'subscribed'])->whereNumber('id');
        Route::post('service-visits/{id}/reschedule', [ServiceVisitController::class, 'reschedule'])->middleware(['perm:service_visits.assign', 'subscribed'])->whereNumber('id');
        Route::post('service-visits/{id}/confirm', [ServiceVisitController::class, 'confirm'])->middleware(['perm:service_visits.edit', 'subscribed'])->whereNumber('id');
        Route::post('service-visits/{id}/cancel', [ServiceVisitController::class, 'cancel'])->middleware(['perm:service_visits.assign', 'subscribed'])->whereNumber('id');
        Route::post('service-visits/{id}/start', [ServiceVisitController::class, 'start'])->middleware(['perm:service_visits.edit', 'subscribed'])->whereNumber('id');
        Route::post('service-visits/{id}/report', [ServiceVisitController::class, 'submitReport'])->middleware(['throttle:heavy', 'perm:service_reports.create', 'subscribed'])->whereNumber('id');
        Route::post('amc-contracts/{id}/plan-visits', [ServiceVisitController::class, 'planContract'])->middleware(['perm:service_visits.create', 'subscribed'])->whereNumber('id');

        Route::get('complaints/coverage', [ComplaintController::class, 'coverage'])->middleware('perm:complaints.view');
        Route::get('complaints', [ComplaintController::class, 'index'])->middleware('perm:complaints.view');
        Route::get('complaints/{id}', [ComplaintController::class, 'show'])->middleware('perm:complaints.view')->whereNumber('id');
        Route::post('complaints', [ComplaintController::class, 'store'])->middleware(['perm:complaints.create', 'subscribed']);
        Route::put('complaints/{id}', [ComplaintController::class, 'update'])->middleware(['perm:complaints.edit', 'subscribed'])->whereNumber('id');
        Route::post('complaints/{id}/assign', [ComplaintController::class, 'assign'])->middleware(['perm:complaints.assign', 'subscribed'])->whereNumber('id');
        Route::post('complaints/{id}/status', [ComplaintController::class, 'status'])->middleware(['perm:complaints.edit', 'subscribed'])->whereNumber('id');
        Route::post('complaints/{id}/attachments', [ComplaintController::class, 'upload'])->middleware(['perm:complaints.edit', 'subscribed'])->whereNumber('id');
        Route::get('complaints/{id}/attachments/{attachmentId}', [ComplaintController::class, 'attachment'])->middleware('perm:complaints.view')->whereNumber(['id', 'attachmentId']);

        Route::get('service-reports', [ServiceReportController::class, 'index'])->middleware('perm:service_reports.view');
        Route::get('service-reports/{id}', [ServiceReportController::class, 'show'])->middleware('perm:service_reports.view')->whereNumber('id');
        Route::get('service-reports/{id}/pdf', [ServiceReportController::class, 'pdf'])->middleware(['throttle:heavy', 'perm:service_reports.print'])->whereNumber('id');
        Route::get('service-reports/{id}/files/{kind}/{fileId?}', [ServiceReportController::class, 'file'])->middleware('perm:service_reports.view')
            ->whereNumber(['id', 'fileId'])->whereIn('kind', ['photo', 'signature']);
        Route::post('service-reports/{id}/approve', [ServiceReportController::class, 'approve'])->middleware(['perm:service_reports.approve', 'subscribed'])->whereNumber('id');

        Route::get('checklists', [ChecklistController::class, 'index'])->middleware('perm:checklists.view');
        Route::get('checklists/{id}', [ChecklistController::class, 'show'])->middleware('perm:checklists.view')->whereNumber('id');
        Route::post('checklists', [ChecklistController::class, 'store'])->middleware(['perm:checklists.create', 'subscribed']);
        Route::put('checklists/{id}', [ChecklistController::class, 'update'])->middleware(['perm:checklists.edit', 'subscribed'])->whereNumber('id');
        Route::delete('checklists/{id}', [ChecklistController::class, 'destroy'])->middleware(['perm:checklists.delete', 'subscribed'])->whereNumber('id');
        Route::get('service-types', [ChecklistController::class, 'serviceTypes'])->middleware('perm:service_visits.view');
        Route::post('service-types', [ChecklistController::class, 'storeServiceType'])->middleware(['perm:checklists.manage', 'subscribed']);
        Route::put('service-types/{id}', [ChecklistController::class, 'updateServiceType'])->middleware(['perm:checklists.manage', 'subscribed'])->whereNumber('id');

        // ---------------- Phase 5: renewals, commercial, notifications, reports ----------------
        Route::get('renewals/summary', [RenewalController::class, 'summary'])->middleware('perm:renewals.view');
        Route::get('renewals', [RenewalController::class, 'index'])->middleware('perm:renewals.view');
        Route::get('renewals/{id}', [RenewalController::class, 'show'])->middleware('perm:renewals.view')->whereNumber('id');
        Route::put('renewals/{id}', [RenewalController::class, 'update'])->middleware(['perm:renewals.edit', 'subscribed'])->whereNumber('id');
        Route::post('renewals/{id}/followups', [RenewalController::class, 'followUp'])->middleware(['perm:renewals.edit', 'subscribed'])->whereNumber('id');
        Route::post('renewals/{id}/quotation', [RenewalController::class, 'quotation'])->middleware(['perm:quotations.create', 'subscribed'])->whereNumber('id');
        Route::post('renewals/{id}/renew', [RenewalController::class, 'renew'])->middleware(['perm:amc_contracts.create', 'subscribed'])->whereNumber('id');
        Route::post('amc-contracts/{id}/renewal', [RenewalController::class, 'start'])->middleware(['perm:renewals.create', 'subscribed'])->whereNumber('id');

        Route::post('quotations/calculate', [QuotationController::class, 'calculate'])->middleware('perm:quotations.view');
        Route::get('quotations', [QuotationController::class, 'index'])->middleware('perm:quotations.view');
        Route::get('quotations/{id}', [QuotationController::class, 'show'])->middleware('perm:quotations.view')->whereNumber('id');
        Route::get('quotations/{id}/pdf', [QuotationController::class, 'pdf'])->middleware(['throttle:heavy', 'perm:quotations.print'])->whereNumber('id');
        Route::post('quotations', [QuotationController::class, 'store'])->middleware(['perm:quotations.create', 'subscribed']);
        Route::put('quotations/{id}', [QuotationController::class, 'update'])->middleware(['perm:quotations.edit', 'subscribed'])->whereNumber('id');
        Route::delete('quotations/{id}', [QuotationController::class, 'destroy'])->middleware(['perm:quotations.delete', 'subscribed'])->whereNumber('id');
        Route::post('quotations/{id}/send', [QuotationController::class, 'send'])->middleware(['perm:quotations.edit', 'subscribed'])->whereNumber('id');
        Route::post('quotations/{id}/accept', [QuotationController::class, 'accept'])->middleware(['perm:quotations.approve', 'subscribed'])->whereNumber('id');
        Route::post('quotations/{id}/reject', [QuotationController::class, 'reject'])->middleware(['perm:quotations.approve', 'subscribed'])->whereNumber('id');
        Route::post('quotations/{id}/convert', [QuotationController::class, 'convert'])->middleware(['perm:quotations.approve', 'subscribed'])->whereNumber('id');

        Route::get('invoices', [InvoiceController::class, 'index'])->middleware('perm:customer_payments.view');
        Route::get('invoices/{id}', [InvoiceController::class, 'show'])->middleware('perm:customer_payments.view')->whereNumber('id');
        Route::get('invoices/{id}/pdf', [InvoiceController::class, 'pdf'])->middleware(['throttle:heavy', 'perm:customer_payments.print'])->whereNumber('id');
        Route::post('invoices', [InvoiceController::class, 'store'])->middleware(['perm:customer_payments.create', 'subscribed']);
        Route::post('invoices/{id}/cancel', [InvoiceController::class, 'cancel'])->middleware(['perm:customer_payments.edit', 'subscribed'])->whereNumber('id');
        Route::post('amc-contracts/{id}/invoice', [InvoiceController::class, 'fromContract'])->middleware(['perm:customer_payments.create', 'subscribed'])->whereNumber('id');

        Route::get('payments', [PaymentController::class, 'index'])->middleware('perm:customer_payments.view');
        Route::get('payments/{id}/receipt', [PaymentController::class, 'receipt'])->middleware(['throttle:heavy', 'perm:customer_payments.print'])->whereNumber('id');
        Route::post('payments', [PaymentController::class, 'store'])->middleware(['perm:customer_payments.create', 'subscribed']);
        Route::post('payments/{id}/status', [PaymentController::class, 'status'])->middleware(['perm:customer_payments.edit', 'subscribed'])->whereNumber('id');

        Route::get('reports/summary', [ReportController::class, 'summary'])->middleware('perm:reports.view');
        Route::get('reports/export/{key}', [ReportController::class, 'export'])->middleware(['throttle:heavy', 'perm:reports.export']);

        Route::get('notifications', [NotificationController::class, 'inbox']);
        Route::get('notifications/unread', [NotificationController::class, 'unread']);
        Route::post('notifications/read-all', [NotificationController::class, 'readAll']);
        Route::post('notifications/{id}/read', [NotificationController::class, 'read'])->whereNumber('id');
        Route::get('notification-settings', [NotificationController::class, 'settings'])->middleware('perm:notifications.manage');
        Route::put('notification-settings', [NotificationController::class, 'updateSettings'])->middleware(['perm:notifications.manage', 'subscribed']);
        Route::put('notification-templates/{event}', [NotificationController::class, 'updateTemplate'])->middleware(['perm:notifications.manage', 'subscribed']);
        Route::get('notification-logs', [NotificationController::class, 'logs'])->middleware('perm:notifications.manage');

        // ---------------- Phase 6: WhatsApp, activity log ----------------
        Route::get('whatsapp', [WhatsAppController::class, 'show'])->middleware('perm:notifications.manage');
        Route::put('whatsapp', [WhatsAppController::class, 'update'])->middleware(['perm:notifications.manage', 'subscribed']);
        Route::put('whatsapp/templates/{event}', [WhatsAppController::class, 'mapTemplate'])->middleware(['perm:notifications.manage', 'subscribed']);
        Route::post('whatsapp/test', [WhatsAppController::class, 'test'])->middleware(['throttle:heavy', 'perm:notifications.manage', 'subscribed']);
        Route::get('whatsapp/log', [WhatsAppController::class, 'log'])->middleware('perm:notifications.manage');
        Route::get('activity-log', [ActivityLogController::class, 'index'])->middleware('perm:audit_logs.view');

        // ---------------- Phase 7: mobile app ----------------
        Route::post('devices', [DeviceController::class, 'store']);
        Route::delete('devices', [DeviceController::class, 'destroy']);

        // Subscription & billing (Apollo SaaS). Billing stays available when expired so companies can renew.
        Route::get('subscriptions/current', [BillingController::class, 'current'])->middleware('perm:subscription.view');
        Route::post('billing/create-order', [BillingController::class, 'createOrder'])->middleware(['perm:subscription.manage', 'throttle:auth-sensitive']);
        Route::post('billing/verify-payment', [BillingController::class, 'verifyPayment'])->middleware('perm:subscription.manage');
        Route::post('billing/simulate-payment', [BillingController::class, 'simulatePayment'])->middleware('perm:subscription.manage');
        Route::get('billing/orders/{publicId}', [BillingController::class, 'order'])->middleware('perm:subscription.view');
        Route::get('billing/invoices', [BillingController::class, 'invoices'])->middleware('perm:subscription.view');
        Route::get('billing/invoices/{invoice}/pdf', [BillingController::class, 'invoicePdf'])->middleware(['throttle:heavy', 'perm:subscription.view'])->whereNumber('invoice');
    });
});
