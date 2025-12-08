import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import ApiService from '../services/api.js'

export const useOrganizationStore = defineStore('organization', () => {
  // State
  const organization = ref({})
  const settings = ref({})
  const features = ref({})
  const inventoryMode = ref({})
  const isLoading = ref(false)
  const error = ref(null)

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

  // Actions
  async function loadSettings() {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.getSettings()
      settings.value = response
      return { success: true, data: response }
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
      loadInventoryMode()
    ]
    
    try {
      await Promise.allSettled(promises)
      return { success: true }
    } catch (err) {
      console.error('Failed to initialize organization data:', err)
      return { success: false, error: 'Failed to load organization data' }
    }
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
    
    // Getters
    businessType,
    isInvoiceBasedInventory,
    isUsageBasedInventory,
    currentInventoryMode,
    featuresEnabled,
    
    // Actions
    fetchOrganization,
    updateOrganization,
    loadSettings,
    updateSettings,
    loadFeatures,
    loadInventoryMode,
    updateInventoryMode,
    initializeOrganization,
    clearError
  }
})