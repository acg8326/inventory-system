<?php

namespace App\Services;

use Illuminate\Support\Facades\Config;

/**
 * Plan Service
 * 
 * Centralized service for managing subscription plan logic,
 * feature gating, and plan comparisons.
 */
class PlanService
{
    /**
     * Get all available plans
     *
     * @return array
     */
    public function getAllPlans(): array
    {
        return Config::get('plans.plans', []);
    }

    /**
     * Get a specific plan by slug
     *
     * @param string $planSlug
     * @return array|null
     */
    public function getPlan(string $planSlug): ?array
    {
        return Config::get("plans.plans.{$planSlug}");
    }

    /**
     * Get the current plan for an organization
     *
     * @param \App\Models\Org $org
     * @return array|null
     */
    public function getOrgPlan($org): ?array
    {
        $planSlug = $org->plan ?? Config::get('plans.default', 'basic');
        return $this->getPlan($planSlug);
    }

    /**
     * Check if a plan has access to a specific feature
     *
     * @param string $planSlug
     * @param string $feature
     * @return bool
     */
    public function planHasFeature(string $planSlug, string $feature): bool
    {
        $requiredPlan = Config::get("plans.feature_gates.{$feature}");
        
        if (!$requiredPlan) {
            // Feature not gated, allow access
            return true;
        }

        return $this->isPlanAtLeast($planSlug, $requiredPlan);
    }

    /**
     * Check if an organization can access a feature
     *
     * @param \App\Models\Org $org
     * @param string $feature
     * @return bool
     */
    public function orgCanAccessFeature($org, string $feature): bool
    {
        $planSlug = $org->plan ?? Config::get('plans.default', 'basic');
        return $this->planHasFeature($planSlug, $feature);
    }

    /**
     * Check if plan A is at least plan B level
     *
     * @param string $planA
     * @param string $planB
     * @return bool
     */
    public function isPlanAtLeast(string $planA, string $planB): bool
    {
        $hierarchy = Config::get('plans.hierarchy', []);
        
        $levelA = $hierarchy[$planA] ?? 0;
        $levelB = $hierarchy[$planB] ?? 0;

        return $levelA >= $levelB;
    }

    /**
     * Get invoice limit per month for a plan
     *
     * @param string $planSlug
     * @return int|null Returns null for unlimited
     */
    public function getInvoiceLimit(string $planSlug): ?int
    {
        $plan = $this->getPlan($planSlug);
        return $plan['limits']['invoices_per_month'] ?? null;
    }

    /**
     * Check if organization can create more invoices this month
     *
     * @param \App\Models\Org $org
     * @param int $currentMonthCount Current invoice count for the month
     * @return bool
     */
    public function canCreateInvoice($org, int $currentMonthCount): bool
    {
        $planSlug = $org->plan ?? Config::get('plans.default', 'basic');
        $limit = $this->getInvoiceLimit($planSlug);
        
        // null = unlimited
        if ($limit === null) {
            return true;
        }
        
        return $currentMonthCount < $limit;
    }

    /**
     * Get remaining invoice slots for the current month
     *
     * @param \App\Models\Org $org
     * @param int $currentMonthCount
     * @return int|null Returns null for unlimited
     */
    public function getRemainingInvoices($org, int $currentMonthCount): ?int
    {
        $planSlug = $org->plan ?? Config::get('plans.default', 'basic');
        $limit = $this->getInvoiceLimit($planSlug);
        
        // null = unlimited
        if ($limit === null) {
            return null;
        }
        
        return max(0, $limit - $currentMonthCount);
    }

    /**
     * Get user limit for a plan
     *
     * @param string $planSlug
     * @return int
     */
    public function getUserLimit(string $planSlug): int
    {
        $plan = $this->getPlan($planSlug);
        return $plan['limits']['users'] ?? 1;
    }

    /**
     * Get available reports for a plan
     *
     * @param string $planSlug
     * @return array
     */
    public function getAvailableReports(string $planSlug): array
    {
        $plan = $this->getPlan($planSlug);
        return $plan['reports']['available'] ?? [];
    }

    /**
     * Check if a plan can access a specific report
     *
     * @param string $planSlug
     * @param string $reportKey
     * @return bool
     */
    public function canAccessReport(string $planSlug, string $reportKey): bool
    {
        $availableReports = $this->getAvailableReports($planSlug);
        return in_array($reportKey, $availableReports);
    }

    /**
     * Check if a plan has CSV export capability
     *
     * @param string $planSlug
     * @return bool
     */
    public function canExportCsv(string $planSlug): bool
    {
        $plan = $this->getPlan($planSlug);
        return $plan['reports']['csv_export'] ?? false;
    }

    /**
     * Get all report definitions with access status
     *
     * @param string $planSlug
     * @return array
     */
    public function getReportsWithAccess(string $planSlug): array
    {
        $availableReports = $this->getAvailableReports($planSlug);
        $reportCategories = Config::get('plans.report_categories', []);
        
        $result = [];
        
        foreach ($reportCategories as $category => $reports) {
            foreach ($reports as $key => $report) {
                $result[$key] = array_merge($report, [
                    'key' => $key,
                    'category' => $category,
                    'accessible' => in_array($key, $availableReports),
                    'required_plan' => $category === 'enhanced' ? 'growth' : 'basic',
                ]);
            }
        }
        
        return $result;
    }

    /**
     * Check if organization can add more users
     *
     * @param \App\Models\Org $org
     * @param int $currentUserCount
     * @return bool
     */
    public function canAddUser($org, int $currentUserCount): bool
    {
        $planSlug = $org->plan ?? Config::get('plans.default', 'basic');
        $limit = $this->getUserLimit($planSlug);
        
        return $currentUserCount < $limit;
    }

    /**
     * Get remaining user slots for an organization
     *
     * @param \App\Models\Org $org
     * @param int $currentUserCount
     * @return int
     */
    public function getRemainingUserSlots($org, int $currentUserCount): int
    {
        $planSlug = $org->plan ?? Config::get('plans.default', 'basic');
        $limit = $this->getUserLimit($planSlug);
        
        return max(0, $limit - $currentUserCount);
    }

    /**
     * Get feature comparison between plans for upgrade display
     *
     * @return array
     */
    public function getPlanComparison(): array
    {
        $plans = $this->getAllPlans();
        
        $comparison = [
            'plans' => [],
            'features' => [],
        ];

        foreach ($plans as $slug => $plan) {
            $comparison['plans'][$slug] = [
                'name' => $plan['name'],
                'price' => $plan['price'],
                'currency' => $plan['currency'],
                'billing_period' => $plan['billing_period'],
                'tagline' => $plan['display']['tagline'] ?? '',
                'highlight' => $plan['display']['highlight'] ?? false,
                'feature_summary' => $plan['display']['feature_summary'] ?? [],
            ];
        }

        // Build feature matrix
        $featureList = [
            ['key' => 'inventory_management', 'label' => 'Inventory Management', 'category' => 'Core'],
            ['key' => 'client_management', 'label' => 'Client Management', 'category' => 'Core'],
            ['key' => 'invoice_creation', 'label' => 'Invoice Creation', 'category' => 'Core'],
            ['key' => 'dashboard_overview', 'label' => 'Dashboard Overview', 'category' => 'Core'],
            ['key' => 'low_stock_alerts', 'label' => 'Low Stock Email Alerts', 'category' => 'Alerts'],
            ['key' => 'invoice_status_alerts', 'label' => 'Invoice Status Alerts', 'category' => 'Alerts'],
            ['key' => 'due_date_reminders', 'label' => 'Due Date Reminders', 'category' => 'Alerts'],
            ['key' => 'standard_reports', 'label' => 'Standard Reports', 'category' => 'Reports'],
            ['key' => 'enhanced_reports', 'label' => 'Enhanced Reports', 'category' => 'Reports'],
            ['key' => 'csv_export', 'label' => 'CSV Export', 'category' => 'Reports'],
            ['key' => 'editable_invoice_templates', 'label' => 'Editable Invoice Templates', 'category' => 'Advanced'],
            ['key' => 'manual_price_editing', 'label' => 'Manual Price Editing', 'category' => 'Advanced'],
            ['key' => 'bulk_import', 'label' => 'Bulk Import', 'category' => 'Advanced'],
            ['key' => 'multiple_users', 'label' => 'Multiple Users (up to 5)', 'category' => 'Team'],
            ['key' => 'priority_support', 'label' => 'Priority Support', 'category' => 'Support'],
        ];

        foreach ($featureList as $feature) {
            $featureData = [
                'key' => $feature['key'],
                'label' => $feature['label'],
                'category' => $feature['category'],
                'plans' => [],
            ];

            foreach ($plans as $slug => $plan) {
                // Check various places for the feature
                $hasFeature = 
                    ($plan['features'][$feature['key']] ?? false) ||
                    ($plan['email_alerts'][$feature['key']] ?? false) ||
                    ($plan['advanced_features'][$feature['key']] ?? false) ||
                    ($feature['key'] === 'standard_reports') ||
                    ($feature['key'] === 'enhanced_reports' && ($plan['reports']['type'] ?? '') === 'enhanced') ||
                    ($feature['key'] === 'csv_export' && ($plan['reports']['csv_export'] ?? false)) ||
                    ($feature['key'] === 'multiple_users' && ($plan['limits']['users'] ?? 1) > 1);

                $featureData['plans'][$slug] = $hasFeature;
            }

            $comparison['features'][] = $featureData;
        }

        return $comparison;
    }

    /**
     * Get upgrade suggestions for a plan
     *
     * @param string $currentPlan
     * @return array|null
     */
    public function getUpgradeSuggestion(string $currentPlan): ?array
    {
        $hierarchy = Config::get('plans.hierarchy', []);
        $currentLevel = $hierarchy[$currentPlan] ?? 0;
        
        // Find next tier
        foreach ($hierarchy as $slug => $level) {
            if ($level > $currentLevel) {
                $plan = $this->getPlan($slug);
                if ($plan) {
                    return [
                        'slug' => $slug,
                        'name' => $plan['name'],
                        'price' => $plan['price'],
                        'key_benefits' => array_slice($plan['display']['feature_summary'] ?? [], 0, 5),
                    ];
                }
            }
        }

        return null; // Already on highest plan
    }
}
