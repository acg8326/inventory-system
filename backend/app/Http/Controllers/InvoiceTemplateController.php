<?php

namespace App\Http\Controllers;

use App\Services\PlanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Invoice Template Controller
 *
 * Manages invoice templates for organizations on the Growth tier.
 * Provides CRUD operations for template customization including
 * logo, colors, layout, and content sections.
 */
class InvoiceTemplateController extends Controller
{
    protected PlanService $planService;

    /**
     * Default template configurations
     */
    protected array $defaultTemplates = [
        'classic' => [
            'id' => 'classic',
            'name' => 'Classic',
            'description' => 'Professional, traditional invoice layout',
            'preview_url' => '/images/templates/classic-preview.png',
            'config' => [
                'layout' => 'classic',
                'header_position' => 'left',
                'show_logo' => false,
                'logo_size' => 'medium',
                'primary_color' => '#000000',
                'secondary_color' => '#000000',
                'accent_color' => '#000000',
                'font_family' => 'Inter, sans-serif',
                'header_bg' => '#ffffff',
                'show_watermark' => false,
                'sections' => [
                    'header' => true,
                    'billing_info' => true,
                    'invoice_details' => true,
                    'items_table' => true,
                    'totals' => true,
                    'notes' => true,
                    'footer' => true,
                ],
                'table_style' => 'bordered',
                'date_format' => 'M d, Y',
                'currency_position' => 'before',
            ],
        ],
        'modern' => [
            'id' => 'modern',
            'name' => 'Modern',
            'description' => 'Clean, minimalist design with bold accents',
            'preview_url' => '/images/templates/modern-preview.png',
            'config' => [
                'layout' => 'modern',
                'header_position' => 'center',
                'show_logo' => true,
                'logo_size' => 'large',
                'primary_color' => '#6366f1',
                'secondary_color' => '#4f46e5',
                'accent_color' => '#818cf8',
                'font_family' => 'Poppins, sans-serif',
                'header_bg' => '#f8fafc',
                'show_watermark' => false,
                'sections' => [
                    'header' => true,
                    'billing_info' => true,
                    'invoice_details' => true,
                    'items_table' => true,
                    'totals' => true,
                    'notes' => true,
                    'footer' => true,
                ],
                'table_style' => 'minimal',
                'date_format' => 'F j, Y',
                'currency_position' => 'before',
            ],
        ],
    ];

    public function __construct(PlanService $planService)
    {
        $this->planService = $planService;
    }

    /**
     * List all available templates
     */
    public function index(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');

        // Get org's saved templates
        $savedTemplates = DB::table('invoice_templates')
            ->where('org_id', $orgId)
            ->get()
            ->keyBy('template_id');

        // Merge defaults with saved customizations
        $templates = collect($this->defaultTemplates)->map(function ($template, $id) use ($savedTemplates) {
            $saved = $savedTemplates->get($id);
            if ($saved) {
                $template['config'] = array_merge($template['config'], json_decode($saved->config, true) ?? []);
                $template['is_customized'] = true;
            } else {
                $template['is_customized'] = false;
            }

            return $template;
        });

        // Get current active template
        $activeTemplate = DB::table('org_settings')
            ->where('org_id', $orgId)
            ->value('invoice_template') ?? 'classic';

        return response()->json([
            'templates' => $templates->values(),
            'active_template' => $activeTemplate,
        ]);
    }

    /**
     * Get a specific template configuration
     */
    public function show(Request $request, string $templateId): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');

        if (! isset($this->defaultTemplates[$templateId])) {
            return response()->json([
                'error' => 'Template not found',
            ], 404);
        }

        $template = $this->defaultTemplates[$templateId];

        // Get saved customizations
        $saved = DB::table('invoice_templates')
            ->where('org_id', $orgId)
            ->where('template_id', $templateId)
            ->first();

        if ($saved) {
            $template['config'] = array_merge($template['config'], json_decode($saved->config, true) ?? []);
            $template['is_customized'] = true;
            $template['updated_at'] = $saved->updated_at;
        } else {
            $template['is_customized'] = false;
        }

        // Check if this is the active template
        $activeTemplate = DB::table('org_settings')
            ->where('org_id', $orgId)
            ->value('invoice_template') ?? 'classic';
        $template['is_active'] = ($activeTemplate === $templateId);

        return response()->json($template);
    }

    /**
     * Update/customize a template
     */
    public function update(Request $request, string $templateId): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $org = \App\Models\Org::find($orgId);

        // Check if feature is available
        if (! $org || ! $this->planService->orgCanAccessFeature($org, 'template_editor')) {
            return response()->json([
                'error' => 'Feature not available',
                'message' => 'Invoice template customization is available on the Growth plan.',
                'upgrade_required' => true,
            ], 403);
        }

        if (! isset($this->defaultTemplates[$templateId])) {
            return response()->json([
                'error' => 'Template not found',
            ], 404);
        }

        $validated = $request->validate([
            'config' => 'required|array',
            'config.primary_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'config.secondary_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'config.accent_color' => 'sometimes|string|regex:/^#[0-9A-Fa-f]{6}$/',
            'config.font_family' => 'sometimes|string|max:100',
            'config.show_logo' => 'sometimes|boolean',
            'config.logo_size' => 'sometimes|in:small,medium,large',
            'config.header_position' => 'sometimes|in:left,center,right',
            'config.table_style' => 'sometimes|in:bordered,minimal,striped',
            'config.show_watermark' => 'sometimes|boolean',
            'config.date_format' => 'sometimes|string|max:20',
            'config.sections' => 'sometimes|array',
        ]);

        // Merge with existing/default config
        $existingConfig = $this->defaultTemplates[$templateId]['config'];
        $saved = DB::table('invoice_templates')
            ->where('org_id', $orgId)
            ->where('template_id', $templateId)
            ->first();

        if ($saved) {
            $existingConfig = array_merge($existingConfig, json_decode($saved->config, true) ?? []);
        }

        $newConfig = array_merge($existingConfig, $validated['config']);

        // Upsert the template customization
        DB::table('invoice_templates')->updateOrInsert(
            ['org_id' => $orgId, 'template_id' => $templateId],
            [
                'config' => json_encode($newConfig),
                'updated_at' => now(),
                'created_at' => DB::raw('COALESCE(created_at, NOW())'),
            ]
        );

        $template = $this->defaultTemplates[$templateId];
        $template['config'] = $newConfig;
        $template['is_customized'] = true;

        return response()->json([
            'message' => 'Template updated successfully',
            'template' => $template,
        ]);
    }

    /**
     * Set a template as active
     */
    public function activate(Request $request, string $templateId): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $org = \App\Models\Org::find($orgId);

        // Check if feature is available (Growth plan required)
        if (! $org || ! $this->planService->orgCanAccessFeature($org, 'template_editor')) {
            return response()->json([
                'error' => 'Feature not available',
                'message' => 'Invoice template customization is available on the Growth plan.',
                'upgrade_required' => true,
            ], 403);
        }

        if (! isset($this->defaultTemplates[$templateId])) {
            return response()->json([
                'error' => 'Template not found',
            ], 404);
        }

        DB::table('org_settings')
            ->where('org_id', $orgId)
            ->update(['invoice_template' => $templateId]);

        return response()->json([
            'message' => 'Template activated successfully',
            'active_template' => $templateId,
        ]);
    }

    /**
     * Reset a template to defaults
     */
    public function reset(Request $request, string $templateId): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');
        $org = \App\Models\Org::find($orgId);

        // Check if feature is available (Growth plan required)
        if (! $org || ! $this->planService->orgCanAccessFeature($org, 'template_editor')) {
            return response()->json([
                'error' => 'Feature not available',
                'message' => 'Invoice template customization is available on the Growth plan.',
                'upgrade_required' => true,
            ], 403);
        }

        if (! isset($this->defaultTemplates[$templateId])) {
            return response()->json([
                'error' => 'Template not found',
            ], 404);
        }

        DB::table('invoice_templates')
            ->where('org_id', $orgId)
            ->where('template_id', $templateId)
            ->delete();

        return response()->json([
            'message' => 'Template reset to defaults',
            'template' => $this->defaultTemplates[$templateId],
        ]);
    }

    /**
     * Preview a template with sample data
     */
    public function preview(Request $request, string $templateId): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');

        if (! isset($this->defaultTemplates[$templateId])) {
            return response()->json([
                'error' => 'Template not found',
            ], 404);
        }

        $template = $this->defaultTemplates[$templateId];

        // Get saved customizations if any
        $saved = DB::table('invoice_templates')
            ->where('org_id', $orgId)
            ->where('template_id', $templateId)
            ->first();

        if ($saved) {
            $template['config'] = array_merge($template['config'], json_decode($saved->config, true) ?? []);
        }

        // Sample invoice data for preview
        $sampleData = [
            'invoice_number' => 'INV-2025-0001',
            'date' => now()->format('M d, Y'),
            'due_date' => now()->addDays(30)->format('M d, Y'),
            'client' => [
                'name' => 'Sample Client Inc.',
                'address' => '123 Business Street',
                'city' => 'Metro Manila',
                'email' => 'client@example.com',
            ],
            'items' => [
                ['name' => 'Product A', 'quantity' => 2, 'price' => 500.00, 'total' => 1000.00],
                ['name' => 'Service B', 'quantity' => 1, 'price' => 1500.00, 'total' => 1500.00],
                ['name' => 'Product C', 'quantity' => 3, 'price' => 250.00, 'total' => 750.00],
            ],
            'subtotal' => 3250.00,
            'tax' => 390.00,
            'discount' => 0,
            'grand_total' => 3640.00,
            'notes' => 'Thank you for your business!',
        ];

        return response()->json([
            'template' => $template,
            'sample_data' => $sampleData,
        ]);
    }

    /**
     * Get customization options/schema
     */
    public function options(): JsonResponse
    {
        return response()->json([
            'colors' => [
                'primary_color' => [
                    'label' => 'Primary Color',
                    'description' => 'Main brand color used for headings and accents',
                    'type' => 'color',
                ],
                'secondary_color' => [
                    'label' => 'Secondary Color',
                    'description' => 'Secondary color for subheadings',
                    'type' => 'color',
                ],
                'accent_color' => [
                    'label' => 'Accent Color',
                    'description' => 'Color for buttons and highlights',
                    'type' => 'color',
                ],
            ],
            'fonts' => [
                ['value' => 'Inter, sans-serif', 'label' => 'Inter'],
                ['value' => 'Poppins, sans-serif', 'label' => 'Poppins'],
                ['value' => 'Roboto, sans-serif', 'label' => 'Roboto'],
                ['value' => 'Open Sans, sans-serif', 'label' => 'Open Sans'],
                ['value' => 'Georgia, serif', 'label' => 'Georgia'],
            ],
            'logo_sizes' => [
                ['value' => 'small', 'label' => 'Small (80px)'],
                ['value' => 'medium', 'label' => 'Medium (120px)'],
                ['value' => 'large', 'label' => 'Large (160px)'],
            ],
            'header_positions' => [
                ['value' => 'left', 'label' => 'Left'],
                ['value' => 'center', 'label' => 'Center'],
                ['value' => 'right', 'label' => 'Right'],
            ],
            'table_styles' => [
                ['value' => 'bordered', 'label' => 'Bordered'],
                ['value' => 'minimal', 'label' => 'Minimal'],
                ['value' => 'striped', 'label' => 'Striped'],
            ],
            'sections' => [
                ['key' => 'header', 'label' => 'Header', 'required' => true],
                ['key' => 'billing_info', 'label' => 'Billing Information', 'required' => true],
                ['key' => 'invoice_details', 'label' => 'Invoice Details', 'required' => true],
                ['key' => 'items_table', 'label' => 'Items Table', 'required' => true],
                ['key' => 'totals', 'label' => 'Totals', 'required' => true],
                ['key' => 'notes', 'label' => 'Notes', 'required' => false],
                ['key' => 'footer', 'label' => 'Footer', 'required' => false],
            ],
        ]);
    }
}
