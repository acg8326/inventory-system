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
        
        // Validate the settings data with comprehensive rules
        $data = $request->validate([
            // Business configuration
            'business_type' => 'sometimes|in:service,product,mixed',
            
            // Feature toggles (module enable/disable)
            'invoices_enabled' => 'sometimes|boolean',
            'customer_reports_enabled' => 'sometimes|boolean',
            'invoice_customization_enabled' => 'sometimes|boolean',
            
            // Pricing and calculation settings
            'default_pricing_mode' => 'sometimes|in:fixed,flex',
            
            // Optional additional settings
            'tax_rate' => 'sometimes|numeric|min:0|max:100',
            'currency' => 'sometimes|string|size:3', // ISO currency codes
            'invoice_prefix' => 'sometimes|string|max:10',
            'auto_finalize_invoices' => 'sometimes|boolean',
        ]);
        
        // Update or insert settings (upsert operation)
        DB::table('org_settings')->updateOrInsert(
            ['org_id' => $orgId], // Where condition
            array_merge($data, [   // Data to update/insert
                'updated_at' => now(),
                'created_at' => now() // Only used if inserting
            ])
        );
        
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
        
        // Default settings configuration
        $defaultSettings = [
            'business_type' => 'mixed',
            'invoices_enabled' => true,
            'customer_reports_enabled' => true,
            'invoice_customization_enabled' => true,
            'default_pricing_mode' => 'flex',
            'tax_rate' => 0,
            'currency' => 'USD',
            'invoice_prefix' => 'INV',
            'auto_finalize_invoices' => false,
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
                'inventory_method' => $orgSettings->inventory_method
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
        
        // Get or create org settings
        $orgSettings = OrgSetting::firstOrCreate(
            ['org_id' => $orgId],
            [
                'business_type' => 'mixed',
                'invoices_enabled' => true,
                'customer_reports_enabled' => true,
                'invoice_customization_enabled' => true,
                'default_pricing_mode' => 'flex'
            ]
        );
        
        // Update inventory method
        $inventoryMethod = $data['inventory_mode'] === 'invoice_based' ? 'per_invoice' : 'per_usage';
        
        $updateData = ['inventory_method' => $inventoryMethod];
        
        if (isset($data['business_type'])) {
            $updateData['business_type'] = $data['business_type'];
        }
        
        $orgSettings->update($updateData);
        
        return response()->json([
            'ok' => true,
            'message' => 'Inventory mode updated successfully',
            'inventory_mode' => $data['inventory_mode'],
            'inventory_method' => $inventoryMethod,
            'is_invoice_based' => $data['inventory_mode'] === 'invoice_based',
            'is_usage_based' => $data['inventory_mode'] === 'usage_based',
            'updated_at' => now()->toISOString()
        ]);
    }
}