/**
 * GoSevia Plan/Tier Configuration
 * 
 * Frontend utility for plan definitions, feature gating, and display.
 * Mirrors backend config/plans.php structure.
 */

export const PLANS = {
  basic: {
    name: 'Basic',
    slug: 'basic',
    price: 0,
    currency: 'PHP',
    billingPeriod: 'monthly',
    description: 'Core tools for small businesses',

    // Limits
    limits: {
      users: 1,
      locations: 1,
      invoicesPerMonth: 50, // 50 invoices per month
    },

    // Core Features
    features: {
      inventoryManagement: true,
      customLowStockThresholds: true,
      invoiceCreation: true,
      invoiceSend: true,
      invoiceEdit: true,
      invoiceFinalize: true,
      invoicePrint: true,
      clientManagement: true,
      dashboardOverview: true,
    },

    // Email Alerts
    emailAlerts: {
      lowStockAlerts: true,
      invoiceStatusAlerts: true,
      dueDateReminders: false,
      calendarSync: false,
    },

    // Reports
    reports: {
      type: 'standard',
      available: ['low_stock', 'top_sales', 'top_clients'],
      csvExport: false,
    },

    // Advanced Features (Locked)
    advancedFeatures: {
      unlimitedInvoices: false,
      editableInvoiceTemplates: false,
      templateEditor: false,
      manualPriceEditing: false,
      discountInTemplate: false,
      bulkImport: false,
      csvUpload: false,
      prioritySupport: false,
      enhancedReports: false,
    },

    // Display
    display: {
      badgeColor: '#6B7280',
      highlight: false,
      tagline: 'Core Tools',
      featureSummary: [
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
    },
  },

  growth: {
    name: 'Growth',
    slug: 'growth',
    price: 0,
    currency: 'PHP',
    billingPeriod: 'monthly',
    description: 'Everything in Basic, plus advanced features for growing teams',

    // Limits
    limits: {
      users: 5,
      locations: 1,
      invoicesPerMonth: null,
    },

    // Core Features
    features: {
      inventoryManagement: true,
      customLowStockThresholds: true,
      invoiceCreation: true,
      invoiceSend: true,
      invoiceEdit: true,
      invoiceFinalize: true,
      invoicePrint: true,
      clientManagement: true,
      dashboardOverview: true,
    },

    // Email Alerts
    emailAlerts: {
      lowStockAlerts: true,
      invoiceStatusAlerts: true,
      dueDateReminders: true,
      calendarSync: false,
    },

    // Reports
    reports: {
      type: 'enhanced',
      available: [
        'low_stock',
        'top_sales',
        'top_clients',
        'sales_summary',
        'revenue_summary',
        'inventory_status',
        'top_products',
        'customer_insights',
      ],
      csvExport: true,
    },

    // Advanced Features (Unlocked)
    advancedFeatures: {
      unlimitedInvoices: true,
      editableInvoiceTemplates: true,
      templateEditor: true,
      manualPriceEditing: true,
      discountInTemplate: true,
      bulkImport: true,
      csvUpload: true,
      prioritySupport: true,
      enhancedReports: true,
    },

    // Display
    display: {
      badgeColor: '#3B82F6',
      highlight: true,
      tagline: 'Most Popular',
      featureSummary: [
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
    },
  },
}

/**
 * Report definitions by category
 */
export const REPORT_CATEGORIES = {
  standard: {
    low_stock: {
      name: 'Low Stock Report',
      description: 'Products below reorder threshold',
      icon: 'alert-triangle',
    },
    top_sales: {
      name: 'Top Sales Report',
      description: 'Best selling products by revenue',
      icon: 'trending-up',
    },
    top_clients: {
      name: 'Top Clients Report',
      description: 'Highest value customers',
      icon: 'users',
    },
  },
  enhanced: {
    sales_summary: {
      name: 'Sales Summary',
      description: 'Comprehensive sales analytics',
      icon: 'bar-chart',
    },
    revenue_summary: {
      name: 'Revenue Summary',
      description: 'Revenue trends and breakdown',
      icon: 'dollar-sign',
    },
    inventory_status: {
      name: 'Inventory Status',
      description: 'Complete inventory overview',
      icon: 'package',
    },
    top_products: {
      name: 'Top Products',
      description: 'Product performance analysis',
      icon: 'star',
    },
    customer_insights: {
      name: 'Customer Insights',
      description: 'Customer behavior analytics',
      icon: 'pie-chart',
    },
  },
}

/**
 * Feature gates - maps feature key to minimum required plan
 */
export const FEATURE_GATES = {
  editableInvoiceTemplates: 'growth',
  templateEditor: 'growth',
  manualPriceEditing: 'growth',
  discountInTemplate: 'growth',
  bulkImport: 'growth',
  csvUpload: 'growth',
  csvExport: 'growth',
  prioritySupport: 'growth',
  enhancedReports: 'growth',
  dueDateReminders: 'growth',
  multipleUsers: 'growth',
}

/**
 * Plan hierarchy for comparison
 */
export const PLAN_HIERARCHY = {
  basic: 1,
  growth: 2,
  // business: 3,
}

/**
 * Default plan for new organizations
 */
export const DEFAULT_PLAN = 'basic'

// ============================================================================
// Utility Functions
// ============================================================================

/**
 * Get a plan by slug
 * @param {string} planSlug 
 * @returns {object|null}
 */
export function getPlan(planSlug) {
  return PLANS[planSlug] || null
}

/**
 * Check if plan A is at least plan B level
 * @param {string} planA 
 * @param {string} planB 
 * @returns {boolean}
 */
export function isPlanAtLeast(planA, planB) {
  const levelA = PLAN_HIERARCHY[planA] || 0
  const levelB = PLAN_HIERARCHY[planB] || 0
  return levelA >= levelB
}

/**
 * Check if a plan has access to a feature
 * @param {string} planSlug 
 * @param {string} feature 
 * @returns {boolean}
 */
export function planHasFeature(planSlug, feature) {
  const requiredPlan = FEATURE_GATES[feature]
  if (!requiredPlan) return true // Not gated
  return isPlanAtLeast(planSlug, requiredPlan)
}

/**
 * Get user limit for a plan
 * @param {string} planSlug 
 * @returns {number}
 */
export function getUserLimit(planSlug) {
  const plan = getPlan(planSlug)
  return plan?.limits?.users || 1
}

/**
 * Get available reports for a plan
 * @param {string} planSlug 
 * @returns {string[]}
 */
export function getAvailableReports(planSlug) {
  const plan = getPlan(planSlug)
  return plan?.reports?.available || []
}

/**
 * Check if a plan can access a specific report
 * @param {string} planSlug 
 * @param {string} reportKey 
 * @returns {boolean}
 */
export function canAccessReport(planSlug, reportKey) {
  const availableReports = getAvailableReports(planSlug)
  return availableReports.includes(reportKey)
}

/**
 * Check if plan can export CSV
 * @param {string} planSlug 
 * @returns {boolean}
 */
export function canExportCsv(planSlug) {
  const plan = getPlan(planSlug)
  return plan?.reports?.csvExport || false
}

/**
 * Get all reports with access status for a plan
 * @param {string} planSlug 
 * @returns {object[]}
 */
export function getReportsWithAccess(planSlug) {
  const availableReports = getAvailableReports(planSlug)
  const result = []

  for (const [category, reports] of Object.entries(REPORT_CATEGORIES)) {
    for (const [key, report] of Object.entries(reports)) {
      result.push({
        key,
        ...report,
        category,
        accessible: availableReports.includes(key),
        requiredPlan: category === 'enhanced' ? 'growth' : 'basic',
      })
    }
  }

  return result
}

/**
 * Check if organization can add more users
 * @param {string} planSlug 
 * @param {number} currentUserCount 
 * @returns {boolean}
 */
export function canAddUser(planSlug, currentUserCount) {
  const limit = getUserLimit(planSlug)
  return currentUserCount < limit
}

/**
 * Get remaining user slots
 * @param {string} planSlug 
 * @param {number} currentUserCount 
 * @returns {number}
 */
export function getRemainingUserSlots(planSlug, currentUserCount) {
  const limit = getUserLimit(planSlug)
  return Math.max(0, limit - currentUserCount)
}

/**
 * Format price for display
 * @param {number} price 
 * @param {string} currency 
 * @returns {string}
 */
export function formatPlanPrice(price, currency = 'PHP') {
  if (currency === 'PHP') {
    return `₱${price.toLocaleString()}`
  }
  return `${currency} ${price.toLocaleString()}`
}

/**
 * Get plan comparison data for display
 * @returns {object}
 */
export function getPlanComparison(planPrices = {}) {
  const featureList = [
    { key: 'inventoryManagement', label: 'Inventory Management', category: 'Core' },
    { key: 'clientManagement', label: 'Client Management', category: 'Core' },
    { key: 'invoiceCreation', label: 'Invoice Creation', category: 'Core' },
    { key: 'dashboardOverview', label: 'Dashboard Overview', category: 'Core' },
    { key: 'lowStockAlerts', label: 'Low Stock Email Alerts', category: 'Alerts' },
    { key: 'invoiceStatusAlerts', label: 'Invoice Status Alerts', category: 'Alerts' },
    { key: 'dueDateReminders', label: 'Due Date Reminders', category: 'Alerts' },
    { key: 'standardReports', label: 'Standard Reports', category: 'Reports' },
    { key: 'enhancedReports', label: 'Enhanced Reports', category: 'Reports' },
    { key: 'csvExport', label: 'CSV Export', category: 'Reports' },
    { key: 'editableInvoiceTemplates', label: 'Editable Invoice Templates', category: 'Advanced' },
    { key: 'manualPriceEditing', label: 'Manual Price Editing', category: 'Advanced' },
    { key: 'bulkImport', label: 'Bulk Import', category: 'Advanced' },
    { key: 'multipleUsers', label: 'Multiple Users (up to 5)', category: 'Team' },
    { key: 'prioritySupport', label: 'Priority Support', category: 'Support' },
  ]

  const plans = {}
  for (const [slug, plan] of Object.entries(PLANS)) {
    const dynamicPrice = Number(planPrices[slug])
    plans[slug] = {
      name: plan.name,
      price: Number.isNaN(dynamicPrice) ? 0 : dynamicPrice,
      currency: plan.currency,
      billingPeriod: plan.billingPeriod,
      tagline: plan.display.tagline,
      highlight: plan.display.highlight,
      featureSummary: plan.display.featureSummary,
    }
  }

  const features = featureList.map(feature => {
    const planAccess = {}
    for (const [slug, plan] of Object.entries(PLANS)) {
      const hasFeature =
        plan.features[feature.key] ||
        plan.emailAlerts[feature.key] ||
        plan.advancedFeatures[feature.key] ||
        feature.key === 'standardReports' ||
        (feature.key === 'enhancedReports' && plan.reports.type === 'enhanced') ||
        (feature.key === 'csvExport' && plan.reports.csvExport) ||
        (feature.key === 'multipleUsers' && plan.limits.users > 1)

      planAccess[slug] = !!hasFeature
    }

    return {
      key: feature.key,
      label: feature.label,
      category: feature.category,
      plans: planAccess,
    }
  })

  return { plans, features }
}

/**
 * Get upgrade suggestion for current plan
 * @param {string} currentPlan 
 * @returns {object|null}
 */
export function getUpgradeSuggestion(currentPlan) {
  const currentLevel = PLAN_HIERARCHY[currentPlan] || 0

  for (const [slug, level] of Object.entries(PLAN_HIERARCHY)) {
    if (level > currentLevel) {
      const plan = getPlan(slug)
      if (plan) {
        return {
          slug,
          name: plan.name,
          price: plan.price,
          keyBenefits: plan.display.featureSummary.slice(0, 5),
        }
      }
    }
  }

  return null // Already on highest plan
}

export default {
  PLANS,
  REPORT_CATEGORIES,
  FEATURE_GATES,
  PLAN_HIERARCHY,
  DEFAULT_PLAN,
  getPlan,
  isPlanAtLeast,
  planHasFeature,
  getUserLimit,
  getAvailableReports,
  canAccessReport,
  canExportCsv,
  getReportsWithAccess,
  canAddUser,
  getRemainingUserSlots,
  formatPlanPrice,
  getPlanComparison,
  getUpgradeSuggestion,
}
