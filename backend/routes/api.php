<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\InvoiceLineController;
use App\Http\Controllers\InvoiceTemplateController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrgController;
use App\Http\Controllers\OrgSettingController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\UsageController;
use App\Http\Controllers\UserController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
*/

// ─── Public routes (no authentication required) ─────────────────────────────

Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/validate-reset-token', [AuthController::class, 'validateResetToken']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/validate-invite-token', [AuthController::class, 'validateInviteToken']);
Route::post('/setup-password', [AuthController::class, 'setupPassword']);
Route::post('/check-org-name', [AuthController::class, 'checkOrgName']);
Route::post('/check-email', [AuthController::class, 'checkEmail']);
Route::get('/plans/public', [PlanController::class, 'index']);

// HitPay webhook (server-to-server, no auth — verified by Hitpay-Signature header)
Route::post('/subscription/webhook', [SubscriptionController::class, 'webhook']);

// CSV Import Templates (public — no sensitive data, just column headers)
Route::get('/import/template/inventory', [ImportController::class, 'getInventoryTemplate']);
Route::get('/import/template/clients', [ImportController::class, 'getClientsTemplate']);
Route::get('/import/template/invoices', [ImportController::class, 'getInvoicesTemplate']);

// ─── Protected routes (Sanctum auth + multi-tenant + subscription check) ────

Route::middleware(['auth:sanctum', 'load.org.settings', 'check.subscription'])->group(function () {

    // Auth & Profile
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);

    // Dashboard
    Route::get('/dashboard-stats', [AuthController::class, 'dashboardStats']);
    Route::get('/dashboard-summary', [AuthController::class, 'dashboardSummary']);

    // Plans
    Route::prefix('plans')->group(function () {
        Route::get('/', [PlanController::class, 'index']);
        Route::get('/current', [PlanController::class, 'current']);
        Route::get('/comparison', [PlanController::class, 'comparison']);
        Route::get('/reports', [PlanController::class, 'reports']);
        Route::get('/check-feature/{feature}', [PlanController::class, 'checkFeature']);
        Route::post('/upgrade', [PlanController::class, 'requestUpgrade']);
    });

    // Subscription
    Route::prefix('subscription')->group(function () {
        Route::get('/status', [SubscriptionController::class, 'status']);
        Route::post('/checkout', [SubscriptionController::class, 'checkout']);
        Route::post('/verify-payment', [SubscriptionController::class, 'verifyPayment']);
        Route::post('/start-trial', [SubscriptionController::class, 'startTrial']);
        Route::get('/billing-history', [SubscriptionController::class, 'billingHistory']);
        Route::post('/cancel', [SubscriptionController::class, 'cancel']);
        Route::post('/upgrade-preview', [SubscriptionController::class, 'upgradePreview']);
    });

    // User Management
    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::get('/roles', [UserController::class, 'roles']);
        Route::get('/{id}', [UserController::class, 'show']);

        // Write operations — admin/owner only
        Route::middleware('admin.only')->group(function () {
            Route::post('/', [UserController::class, 'store']);
            Route::put('/{id}', [UserController::class, 'update']);
            Route::delete('/{id}', [UserController::class, 'destroy']);
            Route::post('/{id}/resend-invite', [UserController::class, 'resendInvite']);
        });
    });

    // Organization
    Route::apiResource('orgs', OrgController::class);
    Route::get('/orgs/{org}/settings', [OrgSettingController::class, 'show']);

    // Org write operations — admin/owner only
    Route::middleware('admin.only')->group(function () {
        Route::post('/orgs/update', [OrgController::class, 'updateCurrent']);
        Route::post('/orgs/{org}/settings', [OrgSettingController::class, 'store']);
        Route::put('/orgs/{org}/settings', [OrgSettingController::class, 'update']);
    });

    // Inventory
    Route::apiResource('inventory', InventoryController::class);
    Route::get('/inventory/stats/low-stock', [InventoryController::class, 'lowStock']);
    Route::prefix('inventory')->group(function () {
        Route::get('/recent-movements', [InventoryController::class, 'recentMovements']);
        Route::get('/audit', [InventoryController::class, 'audit']);
        Route::get('/{id}/audit', [InventoryController::class, 'audit']);
        Route::post('/{id}/reconcile', [InventoryController::class, 'reconcile']);
        Route::get('/{id}/movements', [InventoryController::class, 'movements']);
        Route::post('/{id}/adjust-stock', [InventoryController::class, 'adjustStock']);
        Route::get('/{id}/usage-summary', [InventoryController::class, 'usageSummary']);
        Route::get('/integrity-report', [InventoryController::class, 'integrityReport']);
    });

    // Clients
    Route::apiResource('clients', ClientController::class);
    Route::get('/clients/{client}/invoices', [ClientController::class, 'invoices']);
    Route::get('/clients/{client}/balance', [ClientController::class, 'balance']);
    Route::prefix('clients')->group(function () {
        Route::post('/{id}/usage', [ClientController::class, 'logUsage']);
        Route::get('/{id}/usage-history', [ClientController::class, 'usageHistory']);
        Route::put('/{clientId}/usage/{usageId}', [ClientController::class, 'updateUsage']);
        Route::delete('/{clientId}/usage/{usageId}', [ClientController::class, 'deleteUsage']);
    });

    // Invoices (module guards + pricing protection + plan gate)
    Route::middleware(['module.guards', 'pricing.guards', 'plan.gate'])->group(function () {
        Route::apiResource('invoices', InvoiceController::class);
        Route::post('/invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid']);

        // Invoice lines (nested)
        Route::apiResource('invoices.lines', InvoiceLineController::class)->except(['index']);
        Route::get('/invoices/{invoice}/lines', [InvoiceLineController::class, 'index']);
    });

    // Additional invoice actions (PDF, email, finalize, due date)
    Route::prefix('invoices')->middleware(['module.guards', 'pricing.guards', 'plan.gate'])->group(function () {
        Route::post('/{id}/finalize', [InvoiceController::class, 'finalize']);
        Route::put('/{id}/due-date', [InvoiceController::class, 'updateDueDate']);
        Route::get('/{id}/pdf', [InvoiceController::class, 'downloadPdf']);
        Route::get('/{id}/pdf/preview', [InvoiceController::class, 'previewPdf']);
        Route::post('/{id}/email', [InvoiceController::class, 'sendEmail']);
        Route::get('/{id}/email/preview', [InvoiceController::class, 'previewEmail']);
    });

    // Reports
    Route::prefix('reports')->middleware(['module.guards', 'plan.gate'])->group(function () {
        Route::get('/low-stock-alert', [ReportsController::class, 'lowStockAlert']);
        Route::get('/top-sales', [ReportsController::class, 'topSales']);
        Route::get('/top-clients', [ReportsController::class, 'topClients']);
        Route::get('/sales-summary', [ReportsController::class, 'salesSummary']);
        Route::get('/inventory-status', [ReportsController::class, 'inventoryStatus']);
        Route::get('/products-top', [ReportsController::class, 'productsTop']);
        Route::get('/customers-insights', [ReportsController::class, 'customersInsights']);
        Route::get('/revenue-summary', [ReportsController::class, 'revenueSummary']);
        Route::get('/inventory-turnover', [ReportsController::class, 'inventoryTurnover']);
    });

    // Invoice Templates (Growth+ feature)
    Route::prefix('invoice-templates')->middleware(['plan.gate'])->group(function () {
        Route::get('/', [InvoiceTemplateController::class, 'index']);
        Route::get('/options', [InvoiceTemplateController::class, 'options']);
        Route::get('/{templateId}', [InvoiceTemplateController::class, 'show']);
        Route::put('/{templateId}', [InvoiceTemplateController::class, 'update']);
        Route::post('/{templateId}/activate', [InvoiceTemplateController::class, 'activate']);
        Route::post('/{templateId}/reset', [InvoiceTemplateController::class, 'reset']);
        Route::get('/{templateId}/preview', [InvoiceTemplateController::class, 'preview']);
    });

    // Settings
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'get']);
        Route::get('/features', [SettingsController::class, 'features']);
        Route::get('/inventory-mode', [SettingsController::class, 'getInventoryMode']);

        // Write operations — admin/owner only
        Route::middleware('admin.only')->group(function () {
            Route::put('/', [SettingsController::class, 'put']);
            Route::put('/inventory-mode', [SettingsController::class, 'updateInventoryMode']);
        });
    });

    // CSV Import (Growth+ — requires plan gate)
    Route::prefix('import')->middleware(['plan.gate'])->group(function () {
        Route::post('/inventory', [ImportController::class, 'importInventory']);
        Route::post('/clients', [ImportController::class, 'importClients']);
        Route::post('/invoices', [ImportController::class, 'importInvoices']);
        Route::post('/preview', [ImportController::class, 'previewCsv']);
        Route::get('/fields/{type}', [ImportController::class, 'getFieldMappings']);
        Route::post('/detect-mapping', [ImportController::class, 'detectMapping']);
        Route::post('/mapped/{type}', [ImportController::class, 'importWithMapping']);
    });

    // Service Usage Management (usage-based inventory mode)
    Route::apiResource('usage', UsageController::class);
    Route::prefix('usage')->group(function () {
        Route::get('/statistics', [UsageController::class, 'statistics']);
        Route::get('/client-summary', [UsageController::class, 'clientSummary']);
        Route::post('/validate', [UsageController::class, 'validateUsage']);
    });

    // Notifications
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
    });

    // AI Assistant (chatbot)
    Route::prefix('chat')->group(function () {
        Route::get('/', [ChatController::class, 'index']);
        Route::get('/usage', [ChatController::class, 'usage']);
        Route::post('/', [ChatController::class, 'send'])->middleware('throttle:20,1');
        Route::post('/stream', [ChatController::class, 'stream'])->middleware('throttle:20,1');
        Route::get('/{id}', [ChatController::class, 'show']);
        Route::delete('/{id}', [ChatController::class, 'destroy']);
    });
});
