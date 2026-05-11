<?php

/**
 * GoSevia Subscription Plans Configuration
 * 
 * This file defines all plan tiers and their associated features, limits, and capabilities.
 * Used by PlanService, PlanGate middleware, and API endpoints.
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Available Plans
    |--------------------------------------------------------------------------
    |
    | Define all subscription tiers with their features and limitations.
    | Plans: basic, growth (future: business)
    |
    */

    'plans' => [

        'basic' => [
            'name' => 'Basic',
            'slug' => 'basic',
            'price' => (int) env('BASIC_PLAN_PRICE', 0) / 100,
            'currency' => 'PHP',
            'billing_period' => 'monthly',
            'description' => 'Core tools for small businesses',

            // User & Access Limits
            'limits' => [
                'users' => 1,
                'locations' => 1,
                'invoices_per_month' => 50, // 50 invoices per month for Basic
            ],

            // Core Features (Available to All)
            'features' => [
                'inventory_management' => true,
                'custom_low_stock_thresholds' => true,
                'invoice_creation' => true,
                'invoice_send' => true,
                'invoice_edit' => true,
                'invoice_finalize' => true,
                'invoice_print' => true,
                'client_management' => true,
                'dashboard_overview' => true,
            ],

            // Email Alerts
            'email_alerts' => [
                'low_stock_alerts' => true,
                'invoice_status_alerts' => true,
                'due_date_reminders' => false, // Growth+ only
                'calendar_sync' => false,
            ],

            // Reports Access
            'reports' => [
                'type' => 'standard',
                'available' => [
                    'low_stock',
                    'top_sales',
                    'top_clients',
                ],
                'csv_export' => false,
            ],

            // Advanced Features (Locked)
            'advanced_features' => [
                'unlimited_invoices' => false,
                'editable_invoice_templates' => false,
                'template_editor' => false,
                'manual_price_editing' => false,
                'discount_in_template' => false,
                'bulk_import' => false,
                'csv_upload' => false,
                'priority_support' => false,
                'enhanced_reports' => false,
            ],

            // Display Information
            'display' => [
                'badge_color' => '#6B7280',
                'highlight' => false,
                'tagline' => 'Core Tools',
                'feature_summary' => [
                    'Inventory (single location)',
                    'Custom low-stock thresholds',
                    'Up to 50 invoices per month',
                    'Create, send, edit, finalize & print invoices',
                    'Client management',
                    'Dashboard overview',
                    'Low-stock & invoice status email alerts',
                    'Standard reports: Low Stock, Top Sales, Top Clients',
                    '1 user',
                ],
            ],
        ],

        'growth' => [
            'name' => 'Growth',
            'slug' => 'growth',
            'price' => (int) env('GROWTH_PLAN_PRICE', 0) / 100,
            'currency' => 'PHP',
            'billing_period' => 'monthly',
            'description' => 'Everything in Basic, plus advanced features for growing teams',

            // User & Access Limits
            'limits' => [
                'users' => 5,
                'locations' => 1, // Can be expanded
                'invoices_per_month' => null, // Truly unlimited
            ],

            // Core Features (All Included)
            'features' => [
                'inventory_management' => true,
                'custom_low_stock_thresholds' => true,
                'invoice_creation' => true,
                'invoice_send' => true,
                'invoice_edit' => true,
                'invoice_finalize' => true,
                'invoice_print' => true,
                'client_management' => true,
                'dashboard_overview' => true,
            ],

            // Email Alerts
            'email_alerts' => [
                'low_stock_alerts' => true,
                'invoice_status_alerts' => true,
                'due_date_reminders' => true, // Growth feature
                'calendar_sync' => false, // Future feature
            ],

            // Reports Access
            'reports' => [
                'type' => 'enhanced',
                'available' => [
                    // Standard Reports
                    'low_stock',
                    'top_sales',
                    'top_clients',
                    // Enhanced Reports
                    'sales_summary',
                    'revenue_summary',
                    'inventory_status',
                    'top_products',
                    'customer_insights',
                ],
                'csv_export' => true,
            ],

            // Advanced Features (Unlocked)
            'advanced_features' => [
                'unlimited_invoices' => true,
                'editable_invoice_templates' => true,
                'template_editor' => true, // Template A/B editor
                'manual_price_editing' => true, // Edit price in invoice
                'discount_in_template' => true, // Add discounts in templates
                'bulk_import' => true,
                'csv_upload' => true, // CSV Upload + Mapping screens
                'priority_support' => true,
                'enhanced_reports' => true,
            ],

            // Display Information
            'display' => [
                'badge_color' => '#3B82F6',
                'highlight' => true, // Recommended plan
                'tagline' => 'Most Popular',
                'feature_summary' => [
                    'Everything in Basic, plus:',
                    'Unlimited invoices',
                    'Up to 5 users (Admin/Staff)',
                    'Editable Invoice Templates (Template A/B)',
                    'Manual price & discount editing',
                    'Priority support',
                    'Bulk Import (Products & Clients)',
                    'CSV Upload + Mapping',
                    'Due date email reminders',
                    'Enhanced reports with CSV export',
                ],
            ],
        ],

        // Future: Business tier
        // 'business' => [
        //     'name' => 'Business',
        //     'slug' => 'business',
        //     'price' => 7999,
        //     ...
        // ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Report Definitions
    |--------------------------------------------------------------------------
    |
    | Define which reports belong to which category for tier gating.
    |
    */

    'report_categories' => [
        'standard' => [
            'low_stock' => [
                'name' => 'Low Stock Report',
                'description' => 'Products below reorder threshold',
                'icon' => 'alert-triangle',
            ],
            'top_sales' => [
                'name' => 'Top Sales Report',
                'description' => 'Best selling products by revenue',
                'icon' => 'trending-up',
            ],
            'top_clients' => [
                'name' => 'Top Clients Report',
                'description' => 'Highest value customers',
                'icon' => 'users',
            ],
        ],
        'enhanced' => [
            'sales_summary' => [
                'name' => 'Sales Summary',
                'description' => 'Comprehensive sales analytics',
                'icon' => 'bar-chart',
            ],
            'revenue_summary' => [
                'name' => 'Revenue Summary',
                'description' => 'Revenue trends and breakdown',
                'icon' => 'dollar-sign',
            ],
            'inventory_status' => [
                'name' => 'Inventory Status',
                'description' => 'Complete inventory overview',
                'icon' => 'package',
            ],
            'top_products' => [
                'name' => 'Top Products',
                'description' => 'Product performance analysis',
                'icon' => 'star',
            ],
            'customer_insights' => [
                'name' => 'Customer Insights',
                'description' => 'Customer behavior analytics',
                'icon' => 'pie-chart',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Gates
    |--------------------------------------------------------------------------
    |
    | Map feature keys to the minimum plan required.
    | Used by PlanGate middleware for quick lookups.
    |
    */

    'feature_gates' => [
        // Growth+ features
        'editable_invoice_templates' => 'growth',
        'template_editor' => 'growth',
        'manual_price_editing' => 'growth',
        'discount_in_template' => 'growth',
        'bulk_import' => 'growth',
        'csv_upload' => 'growth',
        'csv_export' => 'growth',
        'priority_support' => 'growth',
        'enhanced_reports' => 'growth',
        'due_date_reminders' => 'growth',
        'multiple_users' => 'growth',

        // Future Business+ features
        // 'api_access' => 'business',
        // 'white_label' => 'business',
    ],

    /*
    |--------------------------------------------------------------------------
    | Plan Hierarchy
    |--------------------------------------------------------------------------
    |
    | Define plan order for comparison and upgrade logic.
    | Higher index = higher tier.
    |
    */

    'hierarchy' => [
        'basic' => 1,
        'growth' => 2,
        // 'business' => 3,
    ],

    /*
    |--------------------------------------------------------------------------
    | Default Plan
    |--------------------------------------------------------------------------
    |
    | The plan assigned to new organizations by default.
    |
    */

    'default' => 'basic',

];
