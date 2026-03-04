<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use App\Models\OrgSetting;

/**
 * Settings Controller
 * 
 * Manages organization-specific settings and configurations that control
 * business behavior, feature availability, and system preferences.
 * 
 * Key responsibilities:
 * - Retrieve current organization settings
 * - Update organization settings with validation
 * - Manage feature toggles (modules enable/disable)
 * - Control pricing and business behavior settings
 * 
 * All operations are scoped to the authenticated user's organization
 * and respect the multi-tenant architecture.
 * 
 * @author GoSevia Development Team
 * @version 1.0
 */
class SettingsController extends Controller
{
    /**
     * Get current organization settings
     * 
     * Retrieves all configuration settings for the authenticated user's organization.
     * These settings control various aspects of the system behavior including
     * feature availability, business rules, and operational preferences.
     * 
     * The settings are automatically loaded by the LoadOrgSettings middleware
     * but this endpoint provides a dedicated way to fetch them for UI purposes.
     * 
     * @param Request $request HTTP request containing org_id in attributes (set by middleware)
     * @return JsonResponse Organization settings object
     * 
     * @example Response:
     * {
     *   "id": 1,
     *   "org_id": 1,
     *   "business_type": "mixed",
     *   "invoices_enabled": true,
     *   "customer_reports_enabled": true,
     *   "invoice_customization_enabled": true,
     *   "default_pricing_mode": "flex",
     *   "tax_rate": 8.5,
     *   "currency": "USD",
     *   "created_at": "2025-10-23T10:00:00Z",
     *   "updated_at": "2025-10-23T10:00:00Z"
     * }
     * 
     * Settings Explanation:
     * - business_type: Type of business (service, product, mixed)
     * - invoices_enabled: Whether invoice module is active
     * - customer_reports_enabled: Whether customer reporting is active
     * - invoice_customization_enabled: Whether pricing can be customized
     * - default_pricing_mode: How pricing works (fixed or flex)
     */
    public function get(Request $request): JsonResponse
    {
        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');
        
        // Fetch organization settings
        $settings = DB::table('org_settings')
            ->where('org_id', $orgId)
            ->first();
        
        // If no settings exist, return default configuration
        if (!$settings) {
            return response()->json([
                'org_id' => $orgId,
                'business_type' => 'mixed',
                'invoices_enabled' => true,
                'customer_reports_enabled' => true,
                'invoice_customization_enabled' => true,
                'default_pricing_mode' => 'flex',
                'message' => 'Default settings - no custom configuration found'
            ]);
        }
        
        // Cast boolean fields (MySQL returns 0/1 as strings)
        $settings->invoices_enabled = (bool) $settings->invoices_enabled;
        $settings->customer_reports_enabled = (bool) $settings->customer_reports_enabled;
        $settings->invoice_customization_enabled = (bool) $settings->invoice_customization_enabled;
        
        // Cast additional boolean fields if they exist
        if (isset($settings->allow_stock_restoration)) {
            $settings->allow_stock_restoration = (bool) $settings->allow_stock_restoration;
        }
        if (isset($settings->require_void_approval)) {
            $settings->require_void_approval = (bool) $settings->require_void_approval;
        }
        if (isset($settings->editable_invoice_templates)) {
            $settings->editable_invoice_templates = (bool) $settings->editable_invoice_templates;
        }
        if (isset($settings->bulk_import_enabled)) {
            $settings->bulk_import_enabled = (bool) $settings->bulk_import_enabled;
        }
        if (isset($settings->csv_export_enabled)) {
            $settings->csv_export_enabled = (bool) $settings->csv_export_enabled;
        }
        if (isset($settings->low_stock_alerts_enabled)) {
            $settings->low_stock_alerts_enabled = (bool) $settings->low_stock_alerts_enabled;
        }
        if (isset($settings->invoice_status_alerts_enabled)) {
            $settings->invoice_status_alerts_enabled = (bool) $settings->invoice_status_alerts_enabled;
        }
        if (isset($settings->due_date_reminders_enabled)) {
            $settings->due_date_reminders_enabled = (bool) $settings->due_date_reminders_enabled;
        }
        if (isset($settings->enhanced_reports_enabled)) {
            $settings->enhanced_reports_enabled = (bool) $settings->enhanced_reports_enabled;
        }
        
        return response()->json($settings);
    }
    
    /**
     * Update organization settings
     * 
     * Updates the organization's configuration settings with validation.
     * This endpoint allows administrators to control system behavior,
     * enable/disable features, and set business rules.
     * 
     * Settings changes take effect immediately and will be applied
     * to subsequent requests through the middleware system.
     * 
     * @param Request $request HTTP request with settings data to update
     * @return JsonResponse Confirmation of successful update
     * @throws ValidationException If validation fails
     * 
     * @example Request Body:
     * {
     *   "business_type": "service",
     *   "invoices_enabled": true,
     *   "customer_reports_enabled": false,
     *   "invoice_customization_enabled": true,
     *   "default_pricing_mode": "fixed"
     * }
     * 
     * @example Response:
     * {
     *   "ok": true,
     *   "message": "Settings updated successfully",
     *   "updated_at": "2025-10-23T15:30:00Z"
     * }
     * 
     * Validation Rules:
     * - business_type: Must be 'service', 'product', or 'mixed'
     * - *_enabled fields: Must be boolean values
     * - default_pricing_mode: Must be 'fixed' or 'flex'
     * 
     * Business Impact:
     * - Disabling invoices_enabled blocks all invoice operations
     * - Disabling customer_reports_enabled blocks report access
     * - Changing pricing_mode affects invoice calculations
     */
    public function put(Request $request): JsonResponse
    {
        // Get organization ID from middleware (LoadOrgSettings)
        $orgId = $request->attributes->get('org_id');
        
        // Validate the settings data - only fields that exist in org_settings table
        $data = $request->validate([
            // Business configuration
            'business_type' => 'sometimes|in:service,product,mixed',
            
            // Feature toggles (module enable/disable)
            'invoices_enabled' => 'sometimes|boolean',
            'customer_reports_enabled' => 'sometimes|boolean',
            'invoice_customization_enabled' => 'sometimes|boolean',
            
            // Pricing and calculation settings
            'default_pricing_mode' => 'sometimes|in:fixed,flex',
            'default_tax_rate' => 'sometimes|numeric|min:0|max:100',
            'low_stock_threshold' => 'sometimes|integer|min:1|max:1000',
            
            // Inventory settings
            'inventory_mode' => 'sometimes|in:invoice,usage',
            'allow_stock_restoration' => 'sometimes|boolean',
            'require_void_approval' => 'sometimes|boolean',
            'void_time_limit_hours' => 'sometimes|integer|min:0|max:720',
            'stock_deduction_timing' => 'sometimes|in:final,sent,paid',
            
            // Plan features
            'editable_invoice_templates' => 'sometimes|boolean',
            'active_invoice_template' => 'sometimes|string|max:50',
            'bulk_import_enabled' => 'sometimes|boolean',
            'csv_export_enabled' => 'sometimes|boolean',
            'low_stock_alerts_enabled' => 'sometimes|boolean',
            'invoice_status_alerts_enabled' => 'sometimes|boolean',
            'due_date_reminders_enabled' => 'sometimes|boolean',
            'enhanced_reports_enabled' => 'sometimes|boolean',
        ]);
        
        // Check if settings already exist
        $exists = DB::table('org_settings')->where('org_id', $orgId)->exists();
        
        if ($exists) {
            // Update existing settings
            DB::table('org_settings')
                ->where('org_id', $orgId)
                ->update(array_merge($data, ['updated_at' => now()]));
        } else {
            // Insert new settings
            DB::table('org_settings')->insert(array_merge($data, [
                'org_id' => $orgId,
                'created_at' => now(),
                'updated_at' => now()
            ]));
        }
        
        return response()->json([
            'ok' => true,
            'message' => 'Settings updated successfully',
            'updated_at' => now()->toISOString(),
            'affected_settings' => array_keys($data)
        ]);
    }
    
    /**
     * Reset organization settings to defaults
     * 
     * Resets all organization settings to their default values.
     * This can be useful for troubleshooting or starting fresh.
     * 
     * @param Request $request HTTP request
     * @return JsonResponse Confirmation of reset
     */
    public function reset(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        // Default settings configuration - matches org_settings table columns
        $defaultSettings = [
            'business_type' => 'mixed',
            'invoices_enabled' => true,
            'customer_reports_enabled' => true,
            'invoice_customization_enabled' => true,
            'default_pricing_mode' => 'flex',
            'inventory_mode' => 'invoice',
            'allow_stock_restoration' => true,
            'require_void_approval' => false,
            'void_time_limit_hours' => 24,
            'stock_deduction_timing' => 'final',
            'editable_invoice_templates' => false,
            'active_invoice_template' => 'default',
            'bulk_import_enabled' => false,
            'csv_export_enabled' => false,
            'low_stock_alerts_enabled' => true,
            'invoice_status_alerts_enabled' => true,
            'due_date_reminders_enabled' => false,
            'enhanced_reports_enabled' => false,
            'default_tax_rate' => 12.00,
            'low_stock_threshold' => 10,
            'updated_at' => now(),
            'created_at' => now()
        ];
        
        // Reset to defaults
        DB::table('org_settings')->updateOrInsert(
            ['org_id' => $orgId],
            $defaultSettings
        );
        
        return response()->json([
            'ok' => true,
            'message' => 'Settings reset to defaults',
            'default_settings' => $defaultSettings
        ]);
    }
    
    /**
     * Get feature availability status
     * 
     * Returns a summary of which features are currently enabled
     * for the organization. Useful for UI feature flags.
     * 
     * @param Request $request HTTP request
     * @return JsonResponse Feature availability status
     */
    public function features(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        $settings = DB::table('org_settings')
            ->where('org_id', $orgId)
            ->first();
        
        // Extract feature flags
        $features = [
            'invoices' => $settings->invoices_enabled ?? true,
            'customer_reports' => $settings->customer_reports_enabled ?? true,
            'invoice_customization' => $settings->invoice_customization_enabled ?? true,
            'pricing_mode' => $settings->default_pricing_mode ?? 'flex',
            'business_type' => $settings->business_type ?? 'mixed'
        ];
        
        return response()->json([
            'features' => $features,
            'organization_id' => $orgId,
            'checked_at' => now()->toISOString()
        ]);
    }
    
    /**
     * Validate settings before applying
     * 
     * Allows testing settings changes without actually applying them.
     * Useful for UI validation and conflict detection.
     * 
     * @param Request $request HTTP request with settings to validate
     * @return JsonResponse Validation result
     */
    public function validateSettings(Request $request): JsonResponse
    {
        try {
            // Run the same validation as the put method
            $data = $request->validate([
                'business_type' => 'sometimes|in:service,product,mixed',
                'invoices_enabled' => 'sometimes|boolean',
                'customer_reports_enabled' => 'sometimes|boolean',
                'invoice_customization_enabled' => 'sometimes|boolean',
                'default_pricing_mode' => 'sometimes|in:fixed,flex',
                'tax_rate' => 'sometimes|numeric|min:0|max:100',
                'currency' => 'sometimes|string|size:3',
                'invoice_prefix' => 'sometimes|string|max:10',
                'auto_finalize_invoices' => 'sometimes|boolean',
            ]);
            
            return response()->json([
                'valid' => true,
                'message' => 'Settings validation passed',
                'validated_settings' => array_keys($data)
            ]);
            
        } catch (ValidationException $e) {
            return response()->json([
                'valid' => false,
                'errors' => $e->errors(),
                'message' => 'Settings validation failed'
            ], 422);
        }
    }
    
    /**
     * Get inventory mode settings
     * 
     * Returns the current inventory management mode for the organization.
     * Determines whether inventory is managed per invoice (product-based)
     * or per usage log (service-based).
     * 
     * @param Request $request HTTP request
     * @return JsonResponse Inventory mode information
     */
    public function getInventoryMode(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        $orgSettings = OrgSetting::where('org_id', $orgId)->first();
        
        if (!$orgSettings) {
            return response()->json([
                'inventory_mode' => 'invoice_based', // Default
                'mode_description' => 'Stock deducted when invoices are finalized',
                'is_invoice_based' => true,
                'is_usage_based' => false,
                'message' => 'Using default inventory mode'
            ]);
        }
        
        $isInvoiceBased = $orgSettings->isInvoiceBasedInventory();
        
        return response()->json([
            'inventory_mode' => $isInvoiceBased ? 'invoice_based' : 'usage_based',
            'mode_description' => $isInvoiceBased 
                ? 'Stock deducted when invoices are finalized'
                : 'Stock deducted when usage is logged',
            'is_invoice_based' => $isInvoiceBased,
            'is_usage_based' => !$isInvoiceBased,
            'settings' => [
                'business_type' => $orgSettings->business_type,
                'inventory_mode' => $orgSettings->inventory_mode
            ]
        ]);
    }
    
    /**
     * Update inventory mode settings
     * 
     * Changes the organization's inventory management mode.
     * This is a critical setting that affects how stock is tracked
     * and when deductions occur.
     * 
     * @param Request $request HTTP request with inventory mode settings
     * @return JsonResponse Confirmation of update
     */
    public function updateInventoryMode(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        
        $data = $request->validate([
            'inventory_mode' => 'required|in:invoice_based,usage_based',
            'business_type' => 'sometimes|in:service,product,mixed'
        ]);
        
        // Map frontend values to DB enum values
        $inventoryMode = $data['inventory_mode'] === 'invoice_based' ? 'invoice' : 'usage';
        
        $updateData = ['inventory_mode' => $inventoryMode, 'updated_at' => now()];
        
        if (isset($data['business_type'])) {
            $updateData['business_type'] = $data['business_type'];
        }
        
        // Use DB builder to avoid fillable issues
        $exists = DB::table('org_settings')->where('org_id', $orgId)->exists();
        
        if ($exists) {
            DB::table('org_settings')->where('org_id', $orgId)->update($updateData);
        } else {
            DB::table('org_settings')->insert(array_merge($updateData, [
                'org_id' => $orgId,
                'business_type' => $data['business_type'] ?? 'mixed',
                'created_at' => now()
            ]));
        }
        
        $isInvoiceBased = $inventoryMode === 'invoice';
        
        return response()->json([
            'ok' => true,
            'message' => 'Inventory mode updated successfully',
            'inventory_mode' => $data['inventory_mode'],
            'inventory_method' => $inventoryMode,
            'is_invoice_based' => $isInvoiceBased,
            'is_usage_based' => !$isInvoiceBased,
            'updated_at' => now()->toISOString()
        ]);
    }
}