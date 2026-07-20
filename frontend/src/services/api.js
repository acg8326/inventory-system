import axios from 'axios'
import { getAuthToken, clearAuthData } from '../utils/storage.js'

// API Configuration
const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'

// Create axios instance
const apiClient = axios.create({
  baseURL: API_BASE_URL,
  timeout: 30000,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
})

// Request interceptor to add auth token
apiClient.interceptors.request.use(
  (config) => {
    const token = getAuthToken()
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    return config
  },
  (error) => {
    return Promise.reject(error)
  }
)

// Response interceptor for error handling + retry on 429
apiClient.interceptors.response.use(
  (response) => {
    return response
  },
  async (error) => {
    const config = error.config

    // Retry once on 429 (Too Many Requests) after a short delay
    if (error.response?.status === 429 && !config._retried) {
      config._retried = true
      const retryAfter = error.response.headers['retry-after']
      const delay = retryAfter ? parseInt(retryAfter, 10) * 1000 : 1500
      await new Promise(resolve => setTimeout(resolve, delay))
      return apiClient(config)
    }

    if (error.response?.status === 401) {
      // Clear all auth data and redirect to login
      clearAuthData()
      window.location.href = '/login'
    }
    return Promise.reject(error)
  }
)

// API Service Class
class ApiService {
  
  // Authentication endpoints
  async login(credentials) {
    const response = await apiClient.post('/login', credentials)
    return response.data
  }

  async register(userData) {
    const response = await apiClient.post('/register', userData)
    return response.data
  }

  async logout() {
    const response = await apiClient.post('/logout')
    return response.data
  }

  async getUser() {
    const response = await apiClient.get('/user')
    return response.data
  }

  async getDashboardStats() {
    const response = await apiClient.get('/dashboard-stats')
    return response.data
  }

  async checkOrgName(orgName) {
    const response = await apiClient.post('/check-org-name', { org_name: orgName })
    return response.data
  }

  async checkEmail(email) {
    const response = await apiClient.post('/check-email', { email })
    return response.data
  }

  async forgotPassword(data) {
    const response = await apiClient.post('/forgot-password', data)
    return response.data
  }

  async validateResetToken(data) {
    const response = await apiClient.post('/validate-reset-token', data)
    return response.data
  }

  async resetPassword(data) {
    const response = await apiClient.post('/reset-password', data) 
    return response.data
  }

  async validateInviteToken(data) {
    const response = await apiClient.post('/validate-invite-token', data)
    return response.data
  }

  async setupPassword(data) {
    const response = await apiClient.post('/setup-password', data)
    return response.data
  }

  async updateProfile(data) {
    const response = await apiClient.put('/profile', data)
    return response.data
  }

  async changePassword(data) {
    const response = await apiClient.put('/change-password', data)
    return response.data
  }

  // Dashboard endpoints
  async getDashboardStats() {
    const response = await apiClient.get('/dashboard-stats')
    return response.data
  }

  async getDashboardSummary() {
    const response = await apiClient.get('/dashboard-summary')
    return response.data
  }

  // Plan endpoints
  async getPlans() {
    const response = await apiClient.get('/plans')
    return response.data
  }

  async getPublicPlans() {
    const response = await apiClient.get('/plans/public')
    return response.data
  }

  async getCurrentPlan() {
    const response = await apiClient.get('/plans/current')
    return response.data
  }

  async getPlanComparison() {
    const response = await apiClient.get('/plans/comparison')
    return response.data
  }

  async getPlanReports() {
    const response = await apiClient.get('/plans/reports')
    return response.data
  }

  async checkFeatureAccess(feature) {
    const response = await apiClient.get(`/plans/check-feature/${feature}`)
    return response.data
  }

  async requestPlanUpgrade(plan) {
    const response = await apiClient.post('/plans/upgrade', { plan })
    return response.data
  }

  // Subscription endpoints
  async getSubscriptionStatus() {
    const response = await apiClient.get('/subscription/status')
    return response.data
  }

  async checkoutSubscription(plan, months = 1, type = 'new') {
    const response = await apiClient.post('/subscription/checkout', { plan, months, type })
    return response.data
  }

  async getUpgradePreview(plan) {
    const response = await apiClient.post('/subscription/upgrade-preview', { plan })
    return response.data
  }

  async verifyPayment(invoiceId) {
    const response = await apiClient.post('/subscription/verify-payment', { invoice_id: invoiceId })
    return response.data
  }

  async startTrial() {
    const response = await apiClient.post('/subscription/start-trial')
    return response.data
  }

  async cancelSubscription() {
    const response = await apiClient.post('/subscription/cancel')
    return response.data
  }

  // Organization endpoints
  async getOrganizations() {
    const response = await apiClient.get('/orgs')
    return response.data
  }

  async getOrganization(id) {
    const response = await apiClient.get(`/orgs/${id}`)
    return response.data
  }

  async updateOrganization(formData) {
    // For FormData (with logo upload), use multipart form
    const config = formData instanceof FormData 
      ? { headers: { 'Content-Type': 'multipart/form-data' } }
      : {}
    const response = await apiClient.post('/orgs/update', formData, config)
    return response.data
  }

  async updateOrganizationById(id, data) {
    const response = await apiClient.put(`/orgs/${id}`, data)
    return response.data
  }

  // Settings endpoints
  async getSettings() {
    const response = await apiClient.get('/settings')
    return response.data
  }

  async updateSettings(settings) {
    const response = await apiClient.put('/settings', settings)
    return response.data
  }

  async getFeatures() {
    const response = await apiClient.get('/settings/features')
    return response.data
  }

  async getInventoryMode() {
    const response = await apiClient.get('/settings/inventory-mode')
    return response.data
  }

  async updateInventoryMode(modeData) {
    const response = await apiClient.put('/settings/inventory-mode', modeData)
    return response.data
  }

  // Client endpoints
  async getClients() {
    const response = await apiClient.get('/clients')
    return response.data
  }

  async getClient(id) {
    const response = await apiClient.get(`/clients/${id}`)
    return response.data
  }

  async createClient(clientData) {
    const response = await apiClient.post('/clients', clientData)
    return response.data
  }

  async updateClient(id, clientData) {
    const response = await apiClient.put(`/clients/${id}`, clientData)
    return response.data
  }

  async deleteClient(id) {
    const response = await apiClient.delete(`/clients/${id}`)
    return response.data
  }

  async getClientInvoices(id) {
    const response = await apiClient.get(`/clients/${id}/invoices`)
    return response.data
  }

  async getClientBalance(id) {
    const response = await apiClient.get(`/clients/${id}/balance`)
    return response.data
  }

  async getClientUsageHistory(id, params = {}) {
    const response = await apiClient.get(`/clients/${id}/usage-history`, { params })
    return response.data
  }

  async logClientUsage(id, usageData) {
    const response = await apiClient.post(`/clients/${id}/usage`, usageData)
    return response.data
  }

  // Inventory endpoints
  async getInventory() {
    const response = await apiClient.get('/inventory')
    return response.data
  }

  async getInventoryItem(id) {
    const response = await apiClient.get(`/inventory/${id}`)
    return response.data
  }

  async createInventoryItem(itemData) {
    const response = await apiClient.post('/inventory', itemData)
    return response.data
  }

  async updateInventoryItem(id, itemData) {
    const response = await apiClient.put(`/inventory/${id}`, itemData)
    return response.data
  }

  async deleteInventoryItem(id) {
    const response = await apiClient.delete(`/inventory/${id}`)
    return response.data
  }

  async getLowStockItems() {
    const response = await apiClient.get('/inventory/stats/low-stock')
    return response.data
  }

  async auditInventory(id = null, params = {}) {
    const url = id ? `/inventory/${id}/audit` : '/inventory/audit'
    const response = await apiClient.get(url, { params })
    return response.data
  }

  async reconcileInventory(id, params = {}) {
    const response = await apiClient.post(`/inventory/${id}/reconcile`, params)
    return response.data
  }

  async getInventoryMovements(id, params = {}) {
    const response = await apiClient.get(`/inventory/${id}/movements`, { params })
    return response.data
  }

  async adjustStock(id, adjustmentData) {
    const response = await apiClient.post(`/inventory/${id}/adjust-stock`, adjustmentData)
    return response.data
  }

  async getUsageSummary(id, params = {}) {
    const response = await apiClient.get(`/inventory/${id}/usage-summary`, { params })
    return response.data
  }

  async getIntegrityReport() {
    const response = await apiClient.get('/inventory/integrity-report')
    return response.data
  }

  // Invoice endpoints
  async getInvoices(params = {}) {
    const response = await apiClient.get('/invoices', { params })
    return response.data
  }

  async getInvoice(id) {
    const response = await apiClient.get(`/invoices/${id}`)
    return response.data
  }

  async createInvoice(invoiceData) {
    const response = await apiClient.post('/invoices', invoiceData)
    return response.data
  }

  async updateInvoice(id, invoiceData) {
    const response = await apiClient.put(`/invoices/${id}`, invoiceData)
    return response.data
  }

  async deleteInvoice(id) {
    const response = await apiClient.delete(`/invoices/${id}`)
    return response.data
  }

  async finalizeInvoice(id) {
    const response = await apiClient.post(`/invoices/${id}/finalize`)
    return response.data
  }

  // Invoice PDF endpoints
  async downloadInvoicePdf(id) {
    const response = await apiClient.get(`/invoices/${id}/pdf`, {
      responseType: 'blob'
    })
    return response
  }

  async previewInvoicePdf(id) {
    const response = await apiClient.get(`/invoices/${id}/pdf/preview`, {
      responseType: 'blob'
    })
    return response
  }

  // Invoice Email endpoints
  async sendInvoiceEmail(id, options = {}) {
    const response = await apiClient.post(`/invoices/${id}/email`, options)
    return response.data
  }

  async previewInvoiceEmail(id) {
    const response = await apiClient.get(`/invoices/${id}/email/preview`)
    return response.data
  }

  // CSV Import endpoints
  async previewCsvImport(formData) {
    const response = await apiClient.post('/import/preview', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    return response.data
  }

  async importInventory(formData) {
    const response = await apiClient.post('/import/inventory', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    return response.data
  }

  async importClients(formData) {
    const response = await apiClient.post('/import/clients', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    return response.data
  }

  async importInvoices(formData) {
    const response = await apiClient.post('/import/invoices', formData, {
      headers: {
        'Content-Type': 'multipart/form-data'
      }
    })
    return response.data
  }

  // Usage endpoints (for service-based businesses)
  async getUsageLogs(params = {}) {
    const response = await apiClient.get('/usage', { params })
    return response.data
  }

  async createUsageLog(usageData) {
    const response = await apiClient.post('/usage', usageData)
    return response.data
  }

  async updateUsageLog(id, usageData) {
    const response = await apiClient.put(`/usage/${id}`, usageData)
    return response.data
  }

  async deleteUsageLog(id) {
    const response = await apiClient.delete(`/usage/${id}`)
    return response.data
  }

  async getUsageStatistics(params = {}) {
    const response = await apiClient.get('/usage/statistics', { params })
    return response.data
  }

  async getClientUsageSummary(params = {}) {
    const response = await apiClient.get('/usage/client-summary', { params })
    return response.data
  }

  async validateUsage(usageData) {
    const response = await apiClient.post('/usage/validate', usageData)
    return response.data
  }

  // Reports endpoints
  async getSalesSummary(params = {}) {
    const response = await apiClient.get('/reports/sales-summary', { params })
    return response.data
  }

  async getInventoryStatus() {
    const response = await apiClient.get('/reports/inventory-status')
    return response.data
  }

  async getTopProducts(params = {}) {
    const response = await apiClient.get('/reports/products-top', { params })
    return response.data
  }

  async getCustomerInsights(params = {}) {
    const response = await apiClient.get('/reports/customers-insights', { params })
    return response.data
  }

  async getLowStockAlert() {
    const response = await apiClient.get('/reports/low-stock-alert')
    return response.data
  }

  async getRevenueSummary(params = {}) {
    const response = await apiClient.get('/reports/revenue-summary', { params })
    return response.data
  }

  async getInventoryTurnover(params = {}) {
    const response = await apiClient.get('/reports/inventory-turnover', { params })
    return response.data
  }

  async getTopSales(params = {}) {
    const response = await apiClient.get('/reports/top-sales', { params })
    return response.data
  }

  async getTopClients(params = {}) {
    const response = await apiClient.get('/reports/top-clients', { params })
    return response.data
  }

  // ─── Notification endpoints ───────────────────────────────────
  async getNotifications(page = 1, perPage = 20) {
    const response = await apiClient.get('/notifications', { params: { page, per_page: perPage } })
    return response.data
  }

  async getUnreadNotificationCount() {
    const response = await apiClient.get('/notifications/unread-count')
    return response.data
  }

  async markNotificationAsRead(id) {
    const response = await apiClient.post(`/notifications/${id}/read`)
    return response.data
  }

  async markAllNotificationsAsRead() {
    const response = await apiClient.post('/notifications/read-all')
    return response.data
  }

  // User Management endpoints
  async getUsers() {
    const response = await apiClient.get('/users')
    return response.data
  }

  async createUser(data) {
    const response = await apiClient.post('/users', data)
    return response.data
  }

  async updateUser(id, data) {
    const response = await apiClient.put(`/users/${id}`, data)
    return response.data
  }

  async deleteUser(id) {
    const response = await apiClient.delete(`/users/${id}`)
    return response.data
  }

  async resendUserInvite(id) {
    const response = await apiClient.post(`/users/${id}/resend-invite`)
    return response.data
  }

  async getUserRoles() {
    const response = await apiClient.get('/users/roles')
    return response.data
  }

  // Invoice Template endpoints
  async getInvoiceTemplates() {
    const response = await apiClient.get('/invoice-templates')
    return response.data
  }

  async getInvoiceTemplate(templateId) {
    const response = await apiClient.get(`/invoice-templates/${templateId}`)
    return response.data
  }

  async updateInvoiceTemplate(templateId, config) {
    const response = await apiClient.put(`/invoice-templates/${templateId}`, { config })
    return response.data
  }

  async activateInvoiceTemplate(templateId) {
    const response = await apiClient.post(`/invoice-templates/${templateId}/activate`)
    return response.data
  }

  async resetInvoiceTemplate(templateId) {
    const response = await apiClient.post(`/invoice-templates/${templateId}/reset`)
    return response.data
  }

  async previewInvoiceTemplate(templateId) {
    const response = await apiClient.get(`/invoice-templates/${templateId}/preview`)
    return response.data
  }

  async getTemplateOptions() {
    const response = await apiClient.get('/invoice-templates/options')
    return response.data
  }

  // CSV Import with Field Mapping endpoints
  async getImportFields(type) {
    const response = await apiClient.get(`/import/fields/${type}`)
    return response.data
  }

  async detectCsvMapping(file, type) {
    const formData = new FormData()
    formData.append('file', file)
    formData.append('type', type)
    const response = await apiClient.post('/import/detect-mapping', formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    return response.data
  }

  async importWithMapping(file, type, mapping) {
    const formData = new FormData()
    formData.append('file', file)
    Object.entries(mapping).forEach(([key, value]) => {
      formData.append(`mapping[${key}]`, value)
    })
    const response = await apiClient.post(`/import/mapped/${type}`, formData, {
      headers: { 'Content-Type': 'multipart/form-data' }
    })
    return response.data
  }

  // ─── AI Assistant (chatbot) ───────────────────────────────────────────
  async getChatConversations() {
    const response = await apiClient.get('/chat')
    return response.data
  }

  async getChatConversation(id) {
    const response = await apiClient.get(`/chat/${id}`)
    return response.data
  }

  async sendChatMessage(message, conversationId = null) {
    // The assistant may run a tool loop on Opus — allow well beyond the
    // default 30s client timeout for this one call.
    const response = await apiClient.post(
      '/chat',
      { message, conversation_id: conversationId },
      { timeout: 120000 }
    )
    return response.data
  }

  /**
   * Streaming send over Server-Sent Events. Uses fetch (not EventSource) so we
   * can POST a body and send the Bearer token. `handlers` may include
   * onStart({conversation_id}), onStatus({text}), onDelta({text}),
   * onDone({message_id}), onError({message}).
   */
  async streamChatMessage(message, conversationId = null, handlers = {}) {
    const token = getAuthToken()
    const res = await fetch(`${API_BASE_URL}/chat/stream`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'Accept': 'text/event-stream',
        ...(token ? { Authorization: `Bearer ${token}` } : {})
      },
      body: JSON.stringify({ message, conversation_id: conversationId })
    })

    if (!res.ok || !res.body) {
      let msg = 'Request failed'
      try { msg = (await res.json()).error || msg } catch { /* non-JSON */ }
      const err = new Error(msg)
      err.status = res.status
      throw err
    }

    const reader = res.body.getReader()
    const decoder = new TextDecoder()
    let buffer = ''

    while (true) {
      const { value, done } = await reader.read()
      if (done) break
      buffer += decoder.decode(value, { stream: true })

      let sep
      while ((sep = buffer.indexOf('\n\n')) !== -1) {
        const frame = buffer.slice(0, sep)
        buffer = buffer.slice(sep + 2)

        let event = 'message'
        let data = ''
        for (const line of frame.split('\n')) {
          if (line.startsWith('event:')) event = line.slice(6).trim()
          else if (line.startsWith('data:')) data += line.slice(5).trim()
        }
        let payload = {}
        try { payload = data ? JSON.parse(data) : {} } catch { /* ignore */ }

        const map = {
          start: handlers.onStart,
          status: handlers.onStatus,
          delta: handlers.onDelta,
          done: handlers.onDone,
          error: handlers.onError
        }
        map[event]?.(payload)
      }
    }
  }

  async deleteChatConversation(id) {
    const response = await apiClient.delete(`/chat/${id}`)
    return response.data
  }

  async getChatUsage() {
    const response = await apiClient.get('/chat/usage')
    return response.data
  }

  // Generic API calls
  async get(endpoint, params = {}) {
    const response = await apiClient.get(endpoint, { params })
    return response.data
  }

  async post(endpoint, data = {}) {
    const response = await apiClient.post(endpoint, data)
    return response.data
  }

  async put(endpoint, data = {}) {
    const response = await apiClient.put(endpoint, data)
    return response.data
  }

  async delete(endpoint) {
    const response = await apiClient.delete(endpoint)
    return response.data
  }
}

export default new ApiService()