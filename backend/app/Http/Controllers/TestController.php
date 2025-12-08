<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TestController extends Controller
{
    /**
     * Test middleware functionality
     */
    public function testMiddleware(Request $request): JsonResponse
    {
        return response()->json([
            'message' => 'Middleware test successful',
            'org_id' => $request->attributes->get('org_id'),
            'org_settings' => $request->attributes->get('org_settings'),
            'user_id' => auth()->id(),
            'timestamp' => now()->toISOString()
        ]);
    }

    /**
     * Test pricing attempt
     */
    public function testPricing(Request $request): JsonResponse
    {
        // This should trigger PlanGate and PricingGuards if attempt_price_edit is present
        return response()->json([
            'message' => 'Pricing test successful - middleware allowed request',
            'org_id' => $request->attributes->get('org_id'),
            'attempt_price_edit' => $request->input('attempt_price_edit', false),
            'org_plan' => $request->attributes->get('org')->plan ?? 'unknown',
            'pricing_enabled' => $request->attributes->get('org_settings')->invoice_customization_enabled ?? false
        ]);
    }

    /**
     * Test module access
     */
    public function testModuleAccess(Request $request): JsonResponse
    {
        $orgSettings = $request->attributes->get('org_settings');
        
        return response()->json([
            'message' => 'Module access test successful',
            'org_id' => $request->attributes->get('org_id'),
            'invoices_enabled' => $orgSettings->invoices_enabled ?? false,
            'customer_reports_enabled' => $orgSettings->customer_reports_enabled ?? false
        ]);
    }
}