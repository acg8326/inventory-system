import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import ApiService from '../services/api.js'
import { planHasFeature, canAccessReport, canExportCsv, getUserLimit, PLAN_HIERARCHY } from '../utils/plans.js'

export const useOrganizationStore = defineStore('organization', () => {
  // State
  const organization = ref({})
  const settings = ref({})
  const features = ref({})
  const inventoryMode = ref({})
  const isLoading = ref(false)
  const error = ref(null)
  
  // Plan State
  const currentPlan = ref({
    slug: 'basic',
    name: 'Basic',
    price: 2499,
    features: {},
    limits: { users: 1 }
  })
  const planUsage = ref({
    users: { current: 1, limit: 1, remaining: 0 }
  })
  const upgradeAvailable = ref(null)

  // Subscription State
  const subscription = ref({
    status: 'active',
    days_remaining: null,
    is_expired: false,
    is_trial: false,
    trial_ends_at: null,
    paid_until: null,
    urgency: 'none',
    show_trial_banner: false,
    show_expired_overlay: false,
  })

  // Checkout-in-progress flag — suppresses the expired overlay during payment redirect
  const checkoutInProgress = ref(sessionStorage.getItem('gosevia_checkout_in_progress') === '1')

  // Getters
  const businessType = computed(() => settings.value?.business_type || 'mixed')
  const isInvoiceBasedInventory = computed(() => inventoryMode.value?.is_invoice_based ?? true)
  const isUsageBasedInventory = computed(() => inventoryMode.value?.is_usage_based ?? false)
  const currentInventoryMode = computed(() => inventoryMode.value?.inventory_mode || 'invoice_based')
  
  const featuresEnabled = computed(() => ({
    invoices: features.value?.invoices ?? true,
    customerReports: features.value?.customer_reports ?? true,
    invoiceCustomization: features.value?.invoice_customization ?? true,
    pricingMode: features.value?.pricing_mode || 'flex'
  }))
  
  // Plan Getters
  const planSlug = computed(() => currentPlan.value?.slug || 'basic')
  const planName = computed(() => currentPlan.value?.name || 'Basic')
  const userLimit = computed(() => getUserLimit(planSlug.value))
  const canAddUsers = computed(() => planUsage.value.users.current < planUsage.value.users.limit)
  
  // Feature access helpers
  const canEditInvoiceTemplates = computed(() => planHasFeature(planSlug.value, 'editableInvoiceTemplates'))
  const canBulkImport = computed(() => planHasFeature(planSlug.value, 'bulkImport'))
  const canExportCsvComputed = computed(() => canExportCsv(planSlug.value))
  const canUseEnhancedReports = computed(() => planHasFeature(planSlug.value, 'enhancedReports'))
  const hasDueDateReminders = computed(() => planHasFeature(planSlug.value, 'dueDateReminders'))
  const hasManualPriceEditing = computed(() => planHasFeature(planSlug.value, 'manualPriceEditing'))

  // Subscription Getters
  const subscriptionStatus = computed(() => subscription.value.status)
  const subscriptionDaysRemaining = computed(() => subscription.value.days_remaining)
  const isTrial = computed(() => subscription.value.is_trial)
  const isSubscriptionExpired = computed(() => subscription.value.is_expired && !checkoutInProgress.value)
  const subscriptionUrgency = computed(() => subscription.value.urgency)
  const showTrialBanner = computed(() => subscription.value.show_trial_banner)
  const showPastDueBanner = computed(() => subscription.value.show_past_due_banner)
  const isPastDue = computed(() => subscription.value.is_past_due)
  const showExpiredOverlay = computed(() => subscription.value.show_expired_overlay && !checkoutInProgress.value)

  // Checkout flow helpers
  function setCheckoutInProgress(val) {
    checkoutInProgress.value = val
    if (val) {
      sessionStorage.setItem('gosevia_checkout_in_progress', '1')
    } else {
      sessionStorage.removeItem('gosevia_checkout_in_progress')
    }
  }
  function clearCheckoutInProgress() {
    setCheckoutInProgress(false)
  }

  // Actions
  async function loadSettings() {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.getSettings()
      // Handle both wrapped and unwrapped response
      const settingsData = response?.data || response
      settings.value = settingsData
      console.log('Organization store - settings loaded:', settingsData)
      return { success: true, data: settingsData }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to load settings'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function updateSettings(newSettings) {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.updateSettings(newSettings)
      settings.value = { ...settings.value, ...newSettings }
      return { success: true, data: response }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to update settings'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function loadFeatures() {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.getFeatures()
      features.value = response.features || response
      return { success: true, data: response }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to load features'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function loadInventoryMode() {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.getInventoryMode()
      inventoryMode.value = response
      return { success: true, data: response }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to load inventory mode'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function updateInventoryMode(modeData) {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.updateInventoryMode(modeData)
      inventoryMode.value = { ...inventoryMode.value, ...response }
      return { success: true, data: response }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to update inventory mode'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function initializeOrganization() {
    // Load all organization data
    const promises = [
      loadSettings(),
      loadFeatures(),
      loadInventoryMode(),
      loadPlanData(),
      loadSubscriptionStatus()
    ]
    
    try {
      await Promise.allSettled(promises)
      return { success: true }
    } catch (err) {
      console.error('Failed to initialize organization data:', err)
      return { success: false, error: 'Failed to load organization data' }
    }
  }

  async function loadSubscriptionStatus() {
    try {
      const response = await ApiService.getSubscriptionStatus()
      console.log('loadSubscriptionStatus response:', response)
      
      if (response.success && response.data) {
        subscription.value = {
          status: response.data.status,
          original_status: response.data.original_status,
          days_remaining: response.data.days_remaining,
          is_expired: response.data.is_expired,
          is_trial: response.data.is_trial,
          is_pending: response.data.is_pending,
          is_past_due: response.data.is_past_due,
          was_paid: response.data.was_paid,
          trial_ends_at: response.data.trial_ends_at,
          paid_until: response.data.paid_until,
          urgency: response.data.urgency,
          show_trial_banner: response.data.show_trial_banner,
          show_past_due_banner: response.data.show_past_due_banner,
          show_expired_overlay: response.data.show_expired_overlay,
        }

        // Auto-clear checkout flag when subscription is no longer pending
        // (payment succeeded or status changed)
        if (checkoutInProgress.value && response.data.original_status !== 'pending') {
          setCheckoutInProgress(false)
        }
      }
      return { success: true, data: response.data }
    } catch (err) {
      console.log('Subscription status not available, using defaults:', err.message)
      return { success: false, error: 'Failed to load subscription status' }
    }
  }
  
  async function loadPlanData() {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.getCurrentPlan()
      console.log('loadPlanData response:', response)
      if (response.success && response.data) {
        currentPlan.value = {
          slug: response.data.plan.slug,
          name: response.data.plan.name,
          price: response.data.plan.price,
          features: response.data.plan.advanced_features || {},
          limits: { users: response.data.plan.display?.limits?.users || 1 }
        }
        console.log('currentPlan updated to:', currentPlan.value.slug)
        
        if (response.data.usage) {
          planUsage.value = response.data.usage
        }
        
        upgradeAvailable.value = response.data.upgrade_available
      }
      return { success: true, data: response.data }
    } catch (err) {
      console.log('Plan data not available, using defaults:', err.message)
      return { success: false, error: 'Failed to load plan data' }
    } finally {
      isLoading.value = false
    }
  }
  
  function checkFeatureAccess(feature) {
    return planHasFeature(planSlug.value, feature)
  }
  
  function checkReportAccess(reportKey) {
    return canAccessReport(planSlug.value, reportKey)
  }

  async function fetchOrganization() {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.getOrganizations()
      // Assuming the API returns current organization data
      organization.value = response.data?.[0] || response
      return { success: true, data: organization.value }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to fetch organization'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function updateOrganization(orgData) {
    isLoading.value = true
    error.value = null
    
    try {
      // Assuming we have the organization ID
      const orgId = organization.value?.id || 1
      const response = await ApiService.updateOrganization(orgId, orgData)
      organization.value = { ...organization.value, ...orgData }
      return { success: true, data: response }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to update organization'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  function clearError() {
    error.value = null
  }

  return {
    // State
    organization,
    settings,
    features,
    inventoryMode,
    isLoading,
    error,
    currentPlan,
    planUsage,
    upgradeAvailable,
    subscription,
    
    // Getters
    businessType,
    isInvoiceBasedInventory,
    isUsageBasedInventory,
    currentInventoryMode,
    featuresEnabled,
    planSlug,
    planName,
    userLimit,
    canAddUsers,
    canEditInvoiceTemplates,
    canBulkImport,
    canExportCsv: canExportCsvComputed,
    canUseEnhancedReports,
    hasDueDateReminders,
    hasManualPriceEditing,
    // Subscription Getters
    subscriptionStatus,
    subscriptionDaysRemaining,
    isTrial,
    isSubscriptionExpired,
    subscriptionUrgency,
    showTrialBanner,
    showPastDueBanner,
    isPastDue,
    showExpiredOverlay,
    checkoutInProgress,
    
    // Actions
    fetchOrganization,
    updateOrganization,
    loadSettings,
    updateSettings,
    loadFeatures,
    loadInventoryMode,
    updateInventoryMode,
    initializeOrganization,
    loadPlanData,
    loadSubscriptionStatus,
    checkFeatureAccess,
    checkReportAccess,
    setCheckoutInProgress,
    clearCheckoutInProgress,
    clearError
  }
})