<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\ClientController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\OrgController;
use App\Http\Controllers\OrgSettingController;
use App\Http\Controllers\InvoiceLineController;
use App\Http\Controllers\TestController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\UsageController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PlanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\InvoiceTemplateController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\NotificationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Public routes (no authentication required)
Route::post('/login', [AuthController::class, 'login']);
Route::post('/register', [AuthController::class, 'register']);
Route::post('/forgot-password', [AuthController::class, 'forgotPassword']);
Route::post('/reset-password', [AuthController::class, 'resetPassword']);
Route::post('/check-org-name', [AuthController::class, 'checkOrgName']);

// CSV Import Templates (public - no sensitive data)
Route::get('/import/template/inventory', [ImportController::class, 'getInventoryTemplate']);
Route::get('/import/template/clients', [ImportController::class, 'getClientsTemplate']);
Route::get('/import/template/invoices', [ImportController::class, 'getInvoicesTemplate']);

// Test route
Route::get('/test', function () {
    return response()->json([
        'message' => 'GoSevia Laravel API is working!',
        'timestamp' => now(),
        'version' => '1.0.0'
    ]);
});

// Xendit Webhook (public - called by Xendit servers, verified by x-callback-token)
Route::post('/webhooks/xendit', [SubscriptionController::class, 'webhook']);


// Protected routes (require Sanctum authentication + multi-tenant middleware)
Route::middleware(['auth:sanctum', 'load.org.settings', 'check.subscription'])->group(function () {
    
    // Auth routes
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);
    Route::put('/profile', [AuthController::class, 'updateProfile']);
    Route::put('/change-password', [AuthController::class, 'changePassword']);
    
    // Dashboard stats
    Route::get('/dashboard-stats', [AuthController::class, 'dashboardStats']);
    
    // Plan routes
    Route::prefix('plans')->group(function () {
        Route::get('/', [PlanController::class, 'index']);
        Route::get('/current', [PlanController::class, 'current']);
        Route::get('/comparison', [PlanController::class, 'comparison']);
        Route::get('/reports', [PlanController::class, 'reports']);
        Route::get('/check-feature/{feature}', [PlanController::class, 'checkFeature']);
        Route::post('/upgrade', [PlanController::class, 'requestUpgrade']);
        // DEV ONLY: Remove before production!
        Route::post('/switch-dev', [PlanController::class, 'switchDev']);
    });
    
    // Subscription routes
    Route::prefix('subscription')->group(function () {
        Route::get('/status', [SubscriptionController::class, 'status']);
        Route::post('/checkout', [SubscriptionController::class, 'checkout']);
        Route::post('/verify-payment', [SubscriptionController::class, 'verifyPayment']);
        Route::get('/billing-history', [SubscriptionController::class, 'billingHistory']);
        Route::post('/cancel', [SubscriptionController::class, 'cancel']);
        Route::post('/start-trial', [SubscriptionController::class, 'startTrial']);
        // DEV ONLY (gated by APP_ENV in controller):
        Route::post('/simulate-payment', [SubscriptionController::class, 'simulatePayment']);
        Route::post('/simulate-status', [SubscriptionController::class, 'simulateStatus']);
    });
    
    // User Management routes (requires admin role)
    Route::prefix('users')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::post('/', [UserController::class, 'store']);
        Route::get('/roles', [UserController::class, 'roles']);
        Route::get('/{id}', [UserController::class, 'show']);
        Route::put('/{id}', [UserController::class, 'update']);
        Route::delete('/{id}', [UserController::class, 'destroy']);
        Route::post('/{id}/resend-invite', [UserController::class, 'resendInvite']);
    });
    
    // Organization routes (no additional middleware needed)
    Route::apiResource('orgs', OrgController::class);
    Route::post('/orgs/update', [OrgController::class, 'updateCurrent']);
    Route::get('/orgs/{org}/settings', [OrgSettingController::class, 'show']);
    Route::post('/orgs/{org}/settings', [OrgSettingController::class, 'store']);
    Route::put('/orgs/{org}/settings', [OrgSettingController::class, 'update']);
    
    // Inventory routes
    Route::apiResource('inventory', InventoryController::class);
    Route::get('/inventory/stats/low-stock', [InventoryController::class, 'lowStock']);
    
    // Enhanced inventory management routes
    Route::prefix('inventory')->group(function () {
        Route::get('/audit', [InventoryController::class, 'audit']);
        Route::get('/{id}/audit', [InventoryController::class, 'audit']);
        Route::post('/{id}/reconcile', [InventoryController::class, 'reconcile']);
        Route::get('/{id}/movements', [InventoryController::class, 'movements']);
        Route::post('/{id}/adjust-stock', [InventoryController::class, 'adjustStock']);
        Route::get('/{id}/usage-summary', [InventoryController::class, 'usageSummary']);
        Route::get('/integrity-report', [InventoryController::class, 'integrityReport']);
    });
    
    // Client routes  
    Route::apiResource('clients', ClientController::class);
    Route::get('/clients/{client}/invoices', [ClientController::class, 'invoices']);
    Route::get('/clients/{client}/balance', [ClientController::class, 'balance']);
    
    // Client usage management routes
    Route::prefix('clients')->group(function () {
        Route::post('/{id}/usage', [ClientController::class, 'logUsage']);
        Route::get('/{id}/usage-history', [ClientController::class, 'usageHistory']);
        Route::put('/{clientId}/usage/{usageId}', [ClientController::class, 'updateUsage']);
        Route::delete('/{clientId}/usage/{usageId}', [ClientController::class, 'deleteUsage']);
    });
    
    // Invoice routes with module guards and pricing protection
    Route::middleware(['module.guards', 'pricing.guards', 'plan.gate'])->group(function () {
        Route::apiResource('invoices', InvoiceController::class);
        Route::post('/invoices/{invoice}/finalize', [InvoiceController::class, 'finalize']);
        Route::post('/invoices/{invoice}/mark-paid', [InvoiceController::class, 'markPaid']);
        Route::get('/invoices/stats/overdue', [InvoiceController::class, 'overdue']);
        Route::get('/invoices/stats/revenue', [InvoiceController::class, 'revenue']);
        
        // Invoice line routes (nested under invoices)
        Route::apiResource('invoices.lines', InvoiceLineController::class)->except(['index']);
        Route::get('/invoices/{invoice}/lines', [InvoiceLineController::class, 'index']);
    });
    
    // Reports routes with appropriate middleware protection
    Route::prefix('reports')->middleware(['module.guards'])->group(function () {
        Route::get('/sales-summary', [ReportsController::class, 'salesSummary']);
        Route::get('/inventory-status', [ReportsController::class, 'inventoryStatus']);
        Route::get('/products-top', [ReportsController::class, 'productsTop']);
        Route::get('/customers-insights', [ReportsController::class, 'customersInsights']);
        Route::get('/low-stock-alert', [ReportsController::class, 'lowStockAlert']);
        Route::get('/revenue-summary', [ReportsController::class, 'revenueSummary']);
        Route::get('/top-sales', [ReportsController::class, 'topSales']);
        Route::get('/top-clients', [ReportsController::class, 'topClients']);
        
        // Legacy customer reports endpoint
        Route::get('/customers', function () {
            return response()->json(['message' => 'Customer reports endpoint']);
        });
    });
    
    // Invoice Templates routes (Growth tier feature)
    Route::prefix('invoice-templates')->group(function () {
        Route::get('/', [InvoiceTemplateController::class, 'index']);
        Route::get('/options', [InvoiceTemplateController::class, 'options']);
        Route::get('/{templateId}', [InvoiceTemplateController::class, 'show']);
        Route::put('/{templateId}', [InvoiceTemplateController::class, 'update']);
        Route::post('/{templateId}/activate', [InvoiceTemplateController::class, 'activate']);
        Route::post('/{templateId}/reset', [InvoiceTemplateController::class, 'reset']);
        Route::get('/{templateId}/preview', [InvoiceTemplateController::class, 'preview']);
    });
    
    // Settings routes for organization configuration
    Route::prefix('settings')->group(function () {
        Route::get('/', [SettingsController::class, 'get']);
        Route::put('/', [SettingsController::class, 'put']);
        Route::post('/reset', [SettingsController::class, 'reset']);
        Route::get('/features', [SettingsController::class, 'features']);
        Route::post('/validate', [SettingsController::class, 'validateSettings']);
        
        // Inventory mode management
        Route::get('/inventory-mode', [SettingsController::class, 'getInventoryMode']);
        Route::put('/inventory-mode', [SettingsController::class, 'updateInventoryMode']);
    });
    
    // Additional invoice routes beyond the standard resource routes
    Route::prefix('invoices')->middleware(['module.guards', 'pricing.guards', 'plan.gate'])->group(function () {
        Route::post('/{id}/finalize', [InvoiceController::class, 'finalize']);
        
        // PDF routes
        Route::get('/{id}/pdf', [InvoiceController::class, 'downloadPdf']);
        Route::get('/{id}/pdf/preview', [InvoiceController::class, 'previewPdf']);
        
        // Email routes
        Route::post('/{id}/email', [InvoiceController::class, 'sendEmail']);
        Route::get('/{id}/email/preview', [InvoiceController::class, 'previewEmail']);
    });
    
    // CSV Import routes (protected - require auth + plan gate for Growth+ only)
    Route::prefix('import')->middleware(['plan.gate'])->group(function () {
        Route::post('/inventory', [ImportController::class, 'importInventory']);
        Route::post('/clients', [ImportController::class, 'importClients']);
        Route::post('/invoices', [ImportController::class, 'importInvoices']);
        Route::post('/preview', [ImportController::class, 'previewCsv']);
        Route::get('/fields/{type}', [ImportController::class, 'getFieldMappings']);
        Route::post('/detect-mapping', [ImportController::class, 'detectMapping']);
        Route::post('/mapped/{type}', [ImportController::class, 'importWithMapping']);
    });
    
    // Service Usage Management routes (for usage-based inventory organizations)
    Route::apiResource('usage', UsageController::class);
    Route::prefix('usage')->group(function () {
        Route::get('/statistics', [UsageController::class, 'statistics']);
        Route::get('/client-summary', [UsageController::class, 'clientSummary']);
        Route::post('/validate', [UsageController::class, 'validateUsage']);
    });

    // Notification routes (in-app notification bell)
    Route::prefix('notifications')->group(function () {
        Route::get('/', [NotificationController::class, 'index']);
        Route::get('/unread-count', [NotificationController::class, 'unreadCount']);
        Route::post('/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/read-all', [NotificationController::class, 'markAllAsRead']);
    });

    // Test routes for middleware verification
    Route::prefix('test')->group(function () {
        Route::get('/middleware', [TestController::class, 'testMiddleware']);
        Route::get('/module-access', [TestController::class, 'testModuleAccess'])->middleware(['module.guards']);
        Route::post('/pricing', [TestController::class, 'testPricing'])->middleware(['module.guards', 'pricing.guards', 'plan.gate']);
    });
});
