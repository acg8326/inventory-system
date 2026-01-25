<template>
  <div class="reports-container">
    <main class="main-content">
      <!-- Header with Controls -->
      <div class="header-toolbar">
        <h1>Reports</h1>
        <div class="controls">
          <div class="control-dropdown">
            <select v-model="dateRange" @change="loadReportsData" class="form-select">
              <option value="30">Last 30 days</option>
              <option value="60">Last 60 days</option>
              <option value="90">Last 90 days</option>
              <option value="365">Last year</option>
            </select>
          </div>
          <button class="btn btn-secondary" @click="printReport">
            🖨 Print
          </button>
          <!-- CSV Export - Plan Gated -->
          <button 
            v-if="canExportCsv" 
            class="btn btn-secondary" 
            @click="exportSalesData"
          >
            📊 Export CSV
          </button>
          <div v-else class="export-locked-badge" title="Upgrade to Growth plan to export CSV">
            <button class="btn btn-secondary btn-locked" disabled>
              📊 Export CSV
              <span class="lock-icon">🔒</span>
            </button>
          </div>
        </div>
      </div>
      
      <!-- Plan Badge -->
      <div v-if="!canAccessEnhancedReports" class="plan-upgrade-banner">
        <div class="banner-content">
          <span class="banner-icon">📊</span>
          <div class="banner-text">
            <strong>Unlock Enhanced Reports</strong>
            <p>Your Basic plan includes Low Stock, Top Sales, and Top Clients reports. Upgrade to Growth for Revenue Analytics, Sales Summary, Top Products, Customer Insights, and CSV export.</p>
          </div>
          <router-link to="/settings" class="btn btn-primary btn-sm">
            Upgrade Plan
          </router-link>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading reports...</span>
        </div>
        <div class="mt-2">Generating reports...</div>
      </div>

      <!-- Reports Grid -->
      <div v-else class="reports-grid">
        <!-- Sales Reports Section -->
        <div class="report-card">
          <h2>Sales Reports</h2>
          <div class="chart-container">
            <h3>Sales Overview</h3>
            <div class="chart-placeholder" ref="salesChart">
              <svg viewBox="0 0 600 260" class="sales-chart">
                <!-- Background -->
                <rect x="0" y="0" width="600" height="260" fill="#fafbfc" rx="8"/>
                
                <!-- Grid Lines (Horizontal) -->
                <line v-for="i in 5" :key="'hgrid-'+i" 
                  x1="50" :y1="40 + (i-1) * 40" 
                  x2="560" :y2="40 + (i-1) * 40" 
                  stroke="#e5e7eb" stroke-dasharray="4,4"/>
                
                <!-- Y-Axis Labels -->
                <text v-for="(label, i) in salesYAxisLabels" :key="'ylabel-'+i"
                  x="45" :y="44 + i * 40"
                  text-anchor="end" font-size="11" fill="#6b7280"
                >{{ label }}</text>
                
                <!-- X-Axis Labels -->
                <text v-for="(label, i) in salesXAxisLabels" :key="'xlabel-'+i"
                  :x="label.x" y="235"
                  text-anchor="middle" font-size="10" fill="#6b7280"
                >{{ label.text }}</text>
                
                <!-- Gradient Fill for Daily Sales Area -->
                <defs>
                  <linearGradient id="salesGradient" x1="0%" y1="0%" x2="0%" y2="100%">
                    <stop offset="0%" stop-color="#1e3a8a" stop-opacity="0.3"/>
                    <stop offset="100%" stop-color="#1e3a8a" stop-opacity="0.05"/>
                  </linearGradient>
                </defs>
                
                <!-- Area Fill -->
                <polygon 
                  v-if="salesAreaPoints"
                  :points="salesAreaPoints"
                  fill="url(#salesGradient)"
                />
                
                <!-- Daily Sales Line -->
                <polyline 
                  fill="none" 
                  stroke="#1e3a8a" 
                  stroke-width="3"
                  stroke-linecap="round"
                  stroke-linejoin="round"
                  :points="salesChartPoints.daily"
                />
                
                <!-- Data Points with Hover -->
                <g v-for="(point, index) in salesDataPoints" :key="'point-'+index">
                  <circle 
                    :cx="point.x" 
                    :cy="point.y" 
                    r="6" 
                    fill="#1e3a8a"
                    stroke="#fff"
                    stroke-width="2"
                    class="data-point"
                  />
                  <!-- Tooltip on hover -->
                  <title>{{ point.date }}: {{ formatCurrency(point.value) }}</title>
                </g>
                
                <!-- Chart Title -->
                <text x="300" y="20" text-anchor="middle" font-size="12" font-weight="600" fill="#374151">
                  Daily Sales Trend ({{ dateRange }} days)
                </text>
              </svg>
            </div>
            <div class="chart-legend">
              <span class="legend-item daily"><span class="legend-dot daily-dot"></span> Daily Sales</span>
              <span class="chart-summary" v-if="salesDataPoints.length > 0">
                Peak: {{ formatCurrency(Math.max(...salesDataPoints.map(p => p.value))) }}
              </span>
            </div>
          </div>
        </div>

        <!-- Revenue Trends (Growth Tier Only) -->
        <div class="kpi-card" :class="{ 'locked-report': !canAccessEnhancedReports }">
          <div v-if="canAccessEnhancedReports">
            <div class="kpi-item">
              <div class="kpi-label">
                {{ revenueData.length < 2 ? 'Current Revenue' : 'Revenue Growth' }}
              </div>
              <strong class="kpi-value">
                {{ revenueData.length < 2 ? revenueGrowth : revenueGrowth + '%' }}
              </strong>
              <!-- Debug info -->
              <small style="display:block; font-size:10px; color:#666;">
                {{ revenueData.length }} month(s) of data
              </small>
            </div>
            <div class="kpi-spacing"></div>
            <div class="kpi-item">
              <div class="kpi-label">Inventory Turnover</div>
              <strong class="kpi-value">{{ inventoryTurnover }}</strong>
              <!-- Debug info -->
              <small style="display:block; font-size:10px; color:#666;">
                Inventory: {{ inventoryStatus.length }} items
              </small>
            </div>
          </div>
          <div v-else class="locked-overlay kpi-locked">
            <div class="locked-content">
              <i class="bi bi-lock-fill"></i>
              <p>Upgrade to Growth for revenue analytics</p>
              <router-link to="/settings" class="btn btn-primary btn-sm">Upgrade Plan</router-link>
            </div>
          </div>
        </div>
      </div>

      <!-- Second Row -->
      <div class="section-spacing"></div>
      <div class="reports-grid">
        <!-- Inventory Reports -->
        <div class="report-card">
          <h2>Inventory Reports</h2>
          <div class="chart-container">
            <h3>Stock Levels</h3>
            <div class="bar-chart-container">
              <svg viewBox="0 0 600 240" class="inventory-chart">
                <!-- Background -->
                <rect x="0" y="0" width="600" height="240" fill="#fafbfc" rx="8"/>
                
                <!-- Grid Lines (Horizontal) -->
                <line v-for="i in 4" :key="'invgrid-'+i" 
                  x1="60" :y1="30 + (i-1) * 45" 
                  x2="580" :y2="30 + (i-1) * 45" 
                  stroke="#e5e7eb" stroke-dasharray="4,4"/>
                
                <!-- Y-Axis Labels -->
                <text v-for="(label, i) in inventoryYAxisLabels" :key="'invylabel-'+i"
                  x="55" :y="34 + i * 45"
                  text-anchor="end" font-size="11" fill="#6b7280"
                >{{ label }}</text>
                
                <!-- Inventory Bars with rounded tops -->
                <g v-for="(bar, index) in inventoryBars" :key="'bar-'+index">
                  <rect 
                    :x="bar.x" 
                    :y="bar.y" 
                    :width="bar.width" 
                    :height="bar.height" 
                    :fill="bar.fill"
                    rx="4"
                    class="inventory-bar"
                  />
                  <!-- Value label on top of bar -->
                  <text 
                    :x="bar.x + bar.width/2"
                    :y="bar.y - 8"
                    text-anchor="middle"
                    font-size="11"
                    font-weight="600"
                    :fill="bar.fill"
                  >{{ bar.qty }}</text>
                  <!-- Reorder level indicator -->
                  <line 
                    v-if="bar.reorderY"
                    :x1="bar.x" :y1="bar.reorderY" 
                    :x2="bar.x + bar.width" :y2="bar.reorderY"
                    stroke="#f59e0b" stroke-width="2" stroke-dasharray="3,3"
                  />
                  <title>{{ bar.name }}: {{ bar.qty }} units (Reorder at {{ bar.reorderLevel }})</title>
                </g>
                
                <!-- Product Labels -->
                <text 
                  v-for="(label, index) in inventoryLabels"
                  :key="'invlabel-'+index"
                  :x="label.x"
                  :y="label.y"
                  text-anchor="middle"
                  font-size="10"
                  fill="#374151"
                  font-weight="500"
                >
                  {{ label.text }}
                </text>
                
                <!-- Chart Title -->
                <text x="300" y="18" text-anchor="middle" font-size="12" font-weight="600" fill="#374151">
                  Current Stock Levels
                </text>
              </svg>
            </div>
            <div class="chart-legend">
              <span class="legend-item low-stock"><span class="legend-dot low-dot"></span> Low Stock (Below Reorder)</span>
              <span class="legend-item normal-stock"><span class="legend-dot normal-dot"></span> Normal Stock</span>
              <span class="legend-item reorder-line"><span class="legend-line"></span> Reorder Level</span>
            </div>
          </div>
        </div>

        <!-- Customer Reports -->
        <div class="report-card">
          <h2>Customer Reports</h2>
          <div class="customer-table" v-if="topCustomers.length > 0">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Top customers</th>
                  <th>Revenue</th>
                  <th>Trend</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="customer in topCustomers" :key="customer.id">
                  <td>{{ customer.name }}</td>
                  <td>{{ formatCurrency(customer.revenue) }}</td>
                  <td>
                    <div class="mini-spark" :class="customer.trendClass"></div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="empty-state">
            <i class="bi bi-people text-muted"></i>
            <p class="text-muted">No customer data available</p>
          </div>
        </div>
      </div>

      <!-- Third Row - Enhanced Reports (Growth Tier Only) -->
      <div class="section-spacing"></div>
      <div class="reports-grid">
        <!-- Top Products Report (Growth Only) -->
        <div class="report-card" :class="{ 'locked-report': !canAccessEnhancedReports }">
          <div class="report-header">
            <h2>
              <i class="bi bi-trophy me-2"></i>Top Products
              <span v-if="!canAccessEnhancedReports" class="lock-badge">🔒 Growth</span>
            </h2>
          </div>
          <div v-if="canAccessEnhancedReports">
            <div v-if="topProducts.length > 0" class="products-table">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>#</th>
                    <th>Product</th>
                    <th>Qty Sold</th>
                    <th>Revenue</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(product, index) in topProducts" :key="product.product_id">
                    <td>
                      <span class="rank-badge" :class="getRankClass(index)">{{ index + 1 }}</span>
                    </td>
                    <td>{{ product.product_name }}</td>
                    <td>{{ product.total_sold }}</td>
                    <td>{{ formatCurrency(product.total_revenue) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div v-else class="empty-state">
              <i class="bi bi-box-seam text-muted"></i>
              <p class="text-muted">No product sales data yet</p>
            </div>
          </div>
          <div v-else class="locked-overlay">
            <div class="locked-content">
              <i class="bi bi-lock-fill"></i>
              <p>Upgrade to Growth to see top performing products</p>
              <router-link to="/settings" class="btn btn-primary btn-sm">Upgrade Plan</router-link>
            </div>
          </div>
        </div>

        <!-- Customer Insights Report (Growth Only) -->
        <div class="report-card" :class="{ 'locked-report': !canAccessEnhancedReports }">
          <div class="report-header">
            <h2>
              <i class="bi bi-person-lines-fill me-2"></i>Customer Insights
              <span v-if="!canAccessEnhancedReports" class="lock-badge">🔒 Growth</span>
            </h2>
          </div>
          <div v-if="canAccessEnhancedReports">
            <div v-if="customerInsights.length > 0" class="insights-table">
              <table class="data-table">
                <thead>
                  <tr>
                    <th>Customer</th>
                    <th>Segment</th>
                    <th>Orders</th>
                    <th>Total Spent</th>
                    <th>Avg Order</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="customer in customerInsights" :key="customer.client_id">
                    <td>
                      <div class="customer-name">{{ customer.client_name }}</div>
                      <small class="text-muted">{{ customer.email }}</small>
                    </td>
                    <td>
                      <span class="segment-badge" :class="'segment-' + (customer.segment || customer.customer_segment)">
                        {{ formatSegment(customer.segment || customer.customer_segment) }}
                      </span>
                    </td>
                    <td>{{ customer.total_orders }}</td>
                    <td>{{ formatCurrency(customer.total_spent) }}</td>
                    <td>{{ formatCurrency(customer.avg_order_value) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
            <div v-else class="empty-state">
              <i class="bi bi-graph-up-arrow text-muted"></i>
              <p class="text-muted">No customer insights available yet</p>
            </div>
          </div>
          <div v-else class="locked-overlay">
            <div class="locked-content">
              <i class="bi bi-lock-fill"></i>
              <p>Upgrade to Growth for customer segmentation & insights</p>
              <router-link to="/settings" class="btn btn-primary btn-sm">Upgrade Plan</router-link>
            </div>
          </div>
        </div>
      </div>

      <!-- Sales Summary Table (Growth Tier Only) -->
      <div class="section-spacing"></div>
      <div class="card" :class="{ 'locked-report': !canAccessEnhancedReports }">
        <div class="card-header">
          <h2>
            Detailed Sales Summary
            <span v-if="!canAccessEnhancedReports" class="lock-badge">🔒 Growth</span>
          </h2>
          <button 
            v-if="canAccessEnhancedReports" 
            class="btn btn-secondary" 
            @click="exportSalesData"
          >
            📊 Export Data
          </button>
        </div>
        <div v-if="canAccessEnhancedReports">
          <div v-if="salesSummary.length > 0" class="table-container">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Date</th>
                  <th>Total Sales</th>
                  <th>Invoices</th>
                  <th>Avg. Invoice</th>
                  <th>Growth</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="day in salesSummary" :key="day.date">
                  <td>{{ formatDate(day.date) }}</td>
                  <td>{{ formatCurrency(day.total) }}</td>
                  <td>{{ day.invoice_count || 0 }}</td>
                  <td>{{ formatCurrency(day.avg_invoice || 0) }}</td>
                  <td>
                    <span :class="['growth-indicator', day.growth_class]">
                      {{ day.growth || '0' }}%
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="empty-state">
            <i class="bi bi-graph-up text-muted"></i>
            <p class="text-muted">No sales data available for selected period</p>
          </div>
        </div>
        <div v-else class="locked-overlay">
          <div class="locked-content">
            <i class="bi bi-lock-fill"></i>
            <p>Upgrade to Growth for detailed sales analytics</p>
            <router-link to="/settings" class="btn btn-primary btn-sm">Upgrade Plan</router-link>
          </div>
        </div>
      </div>

      <!-- Error State -->
      <div v-if="error" class="alert alert-danger mt-4">
        <i class="bi bi-exclamation-triangle me-2"></i>
        {{ error }}
      </div>
    </main>
  </div>
</template>

<script>
import { ref, onMounted, computed, watch } from 'vue'
import ApiService from '../services/api.js'
import { formatCurrency, formatDate } from '../utils/formatters.js'
import { useOrganizationStore } from '../stores/organization.js'
import { REPORT_CATEGORIES, getReportsWithAccess } from '../utils/plans.js'

export default {
  name: 'Reports',
  setup() {
    const orgStore = useOrganizationStore()
    
    // Reactive data
    const loading = ref(true)
    const error = ref(null)
    const dateRange = ref(30)
    
    // Reports data
    const salesSummary = ref([])
    const inventoryStatus = ref([])
    const revenueData = ref([])
    const topCustomers = ref([])
    const lowStockAlert = ref([])
    const topProducts = ref([])
    const customerInsights = ref([])
    
    // Chart data
    const salesChartPoints = ref({ daily: '', monthly: '' })
    const salesDataPoints = ref([])
    const salesAreaPoints = ref('')
    const salesYAxisLabels = ref([])
    const salesXAxisLabels = ref([])
    const inventoryBars = ref([])
    const inventoryLabels = ref([])
    const inventoryYAxisLabels = ref([])
    
    // Plan-based access
    const reportsWithAccess = computed(() => {
      return getReportsWithAccess(orgStore.planSlug || 'basic')
    })
    
    const canExportCsv = computed(() => orgStore.canExportCsv)
    const canAccessEnhancedReports = computed(() => {
      console.log('canAccessEnhancedReports computed - planSlug:', orgStore.planSlug, 'canUseEnhancedReports:', orgStore.canUseEnhancedReports)
      return orgStore.canUseEnhancedReports
    })
    
    // Check specific report access
    function canAccessReport(reportKey) {
      const report = reportsWithAccess.value.find(r => r.key === reportKey)
      return report?.accessible ?? false
    }
    
    function getLockedReportMessage(reportKey) {
      const report = reportsWithAccess.value.find(r => r.key === reportKey)
      if (report && !report.accessible) {
        return `This report requires the ${report.requiredPlan.charAt(0).toUpperCase() + report.requiredPlan.slice(1)} plan`
      }
      return ''
    }
    
    // KPI computed values
    const revenueGrowth = computed(() => {
      console.log('=== REVENUE GROWTH COMPUTED ===')
      console.log('revenueData.value:', revenueData.value)
      console.log('revenueData.value.length:', revenueData.value.length)
      
      if (revenueData.value.length < 2) {
        console.log('Not enough revenue data for growth calculation')
        // Show current month revenue instead of growth
        const currentRevenue = revenueData.value[0]?.revenue || 0
        return currentRevenue > 0 ? `₱${currentRevenue.toFixed(0)}` : '+0.0'
      }
      
      const current = revenueData.value[revenueData.value.length - 1]?.revenue || 0
      const previous = revenueData.value[revenueData.value.length - 2]?.revenue || 0
      
      console.log('Current month revenue:', current)
      console.log('Previous month revenue:', previous)
      
      if (previous === 0) {
        console.log('Previous revenue is 0, cannot calculate growth')
        return '+0.0'
      }
      
      const growth = ((current - previous) / previous) * 100
      const result = growth >= 0 ? `+${growth.toFixed(1)}` : growth.toFixed(1)
      
      console.log('Calculated growth:', result)
      return result
    })
    
    const inventoryTurnover = computed(() => {
      console.log('=== INVENTORY TURNOVER CALCULATION ===')
      console.log('inventoryStatus.value:', inventoryStatus.value)
      console.log('revenueData.value:', revenueData.value)
      
      // Calculate monthly revenue first
      const monthlyRevenue = revenueData.value.reduce((sum, month) => sum + (month.revenue || 0), 0)
      
      // Simple calculation based on sales vs inventory
      let totalInventoryValue = 0
      let hasValidPricing = false
      
      totalInventoryValue = inventoryStatus.value.reduce((sum, item) => {
        // Use catalog_price if unit_price doesn't exist
        const price = item.unit_price || item.catalog_price || 0
        const qty = item.qty_on_hand || 0
        const value = qty * price
        
        if (price > 0) hasValidPricing = true
        
        console.log(`Item ${item.name}: qty=${qty}, price=${price}, value=${value}`)
        return sum + value
      }, 0)
      
      console.log('Total inventory value:', totalInventoryValue)
      console.log('Monthly revenue:', monthlyRevenue)
      
      // If no pricing data, use a simple turnover based on quantity vs revenue
      if (!hasValidPricing && inventoryStatus.value.length > 0) {
        const totalQty = inventoryStatus.value.reduce((sum, item) => sum + (item.qty_on_hand || 0), 0)
        if (totalQty > 0 && monthlyRevenue > 0) {
          const turnoverByQty = (monthlyRevenue / totalQty / 1000) // Simple approximation
          console.log('Using quantity-based turnover approximation:', turnoverByQty)
          return turnoverByQty.toFixed(1)
        }
      }
      
      if (totalInventoryValue === 0) {
        console.log('Total inventory value is 0, checking why...')
        
        // Check if we have inventory items but no pricing
        if (inventoryStatus.value.length > 0) {
          console.log('We have inventory items but no pricing data')
          return 'N/A'
        } else {
          console.log('No inventory items found')
          return monthlyRevenue > 0 ? 'Service' : '0.0'
        }
      }
      
      const turnover = monthlyRevenue / totalInventoryValue
      console.log('Calculated turnover:', turnover)
      return turnover.toFixed(1)
    })
    
    // Methods
    async function loadReportsData() {
      try {
        loading.value = true
        error.value = null
        
        console.log(`Loading reports data for ${dateRange.value} days...`)
        
        // Debug current user and organization
        const userData = localStorage.getItem('user_data')
        const authToken = localStorage.getItem('auth_token')
        console.log('Auth token present:', !!authToken)
        console.log('Auth token length:', authToken ? authToken.length : 0)
        
        if (userData) {
          const user = JSON.parse(userData)
          console.log('Current user organization:', user.org_id)
          console.log('User data:', user)
        } else {
          console.warn('No user data found in localStorage')
        }
        
        // Load all reports data in parallel with individual error handling
        console.log('Making API calls...')
        
        // Base API calls for all plans
        const basePromises = [
          ApiService.getSalesSummary({ days: dateRange.value }).catch(err => {
            console.error('Sales Summary API Error:', err)
            return { data: [], error: err.message }
          }),
          ApiService.getInventoryStatus().catch(err => {
            console.error('Inventory Status API Error:', err)
            return { data: [], error: err.message }
          }),
          ApiService.getRevenueSummary({ months: Math.ceil(dateRange.value / 30) }).catch(err => {
            console.error('Revenue Summary API Error:', err)
            return { data: [], error: err.message }
          }),
          ApiService.getLowStockAlert().catch(err => {
            console.error('Low Stock API Error:', err)
            return { data: [], error: err.message }
          }),
          ApiService.getClients().catch(err => {
            console.error('Clients API Error:', err)
            return { data: [], error: err.message }
          }),
          ApiService.getInvoices().catch(err => {
            console.error('Invoices API Error:', err)
            return { data: [], error: err.message }
          })
        ]
        
        // Enhanced reports API calls (Growth tier only)
        const enhancedPromises = canAccessEnhancedReports.value ? [
          ApiService.getTopProducts({ days: dateRange.value, limit: 10 }).catch(err => {
            console.error('Top Products API Error:', err)
            return { data: [], error: err.message }
          }),
          ApiService.getCustomerInsights({ days: 365, limit: 15 }).catch(err => {
            console.error('Customer Insights API Error:', err)
            return { data: [], error: err.message }
          })
        ] : [Promise.resolve([]), Promise.resolve([])]
        
        const [
          salesResponse,
          inventoryResponse,
          revenueResponse,
          lowStockResponse,
          clientsResponse,
          invoicesResponse,
          topProductsResponse,
          customerInsightsResponse
        ] = await Promise.all([...basePromises, ...enhancedPromises])
        
        console.log('API calls completed')
        
        // Debug logging
        console.log('Raw API responses:', {
          salesResponse: salesResponse,
          inventoryResponse: inventoryResponse,
          revenueResponse: revenueResponse,
          invoicesResponse: invoicesResponse,
          clientsResponse: clientsResponse,
          lowStockResponse: lowStockResponse
        })
        
        // Check for API errors
        const apiErrors = []
        if (salesResponse.error) apiErrors.push(`Sales: ${salesResponse.error}`)
        if (inventoryResponse.error) apiErrors.push(`Inventory: ${inventoryResponse.error}`)
        if (revenueResponse.error) apiErrors.push(`Revenue: ${revenueResponse.error}`)
        if (invoicesResponse.error) apiErrors.push(`Invoices: ${invoicesResponse.error}`)
        if (clientsResponse.error) apiErrors.push(`Clients: ${clientsResponse.error}`)
        if (lowStockResponse.error) apiErrors.push(`Low Stock: ${lowStockResponse.error}`)
        
        if (apiErrors.length > 0) {
          console.error('API Errors detected:', apiErrors)
          alert('API Errors: ' + apiErrors.join(', '))
        }
        
        // Process sales summary
        console.log('=== SALES PROCESSING DEBUG ===')
        console.log('Full salesResponse object:', salesResponse)
        console.log('salesResponse type:', typeof salesResponse)
        console.log('salesResponse.data:', salesResponse.data)
        
        const sales = salesResponse.data || salesResponse || []
        console.log('Raw sales data:', sales)
        console.log('Sales data type:', typeof sales)
        console.log('Sales data length:', sales.length)
        
        if (sales.length === 0) {
          console.warn('No sales data found!')
          console.log('Expected format should be: [{ d: "2025-11-25", total: 36000, invoice_count: 1 }]')
        }
        
        salesSummary.value = processSalesData(sales)
        console.log('Processed sales data:', salesSummary.value)
        console.log('Sales summary length:', salesSummary.value.length)
        console.log('Sales summary type:', typeof salesSummary.value)
        
        // Process inventory status
        console.log('=== INVENTORY PROCESSING DEBUG ===')
        console.log('Full inventoryResponse:', inventoryResponse)
        console.log('inventoryResponse.data:', inventoryResponse.data)
        
        const inventory = inventoryResponse.data || inventoryResponse || []
        console.log('Raw inventory data:', inventory)
        console.log('Inventory data length:', inventory.length)
        
        inventoryStatus.value = inventory
        
        // Process revenue data
        console.log('=== REVENUE PROCESSING DEBUG ===')
        console.log('Full revenueResponse:', revenueResponse)
        console.log('revenueResponse.data:', revenueResponse.data)
        
        const revenue = revenueResponse.data || revenueResponse || []
        console.log('Raw revenue data:', revenue)
        console.log('Revenue data length:', revenue.length)
        
        // Process revenue data (convert string numbers to numbers)
        revenueData.value = revenue.map(month => ({
          ...month,
          revenue: parseFloat(month.revenue) || 0,
          invoice_count: parseInt(month.invoice_count) || 0,
          avg_invoice_value: parseFloat(month.avg_invoice_value) || 0
        }))
        
        console.log('Processed revenue data:', revenueData.value)
        
        // Process low stock alerts
        lowStockAlert.value = lowStockResponse.data || []
        
        // Calculate top customers based on invoices
        const clients = clientsResponse.data || []
        const invoices = invoicesResponse.data || []
        console.log('Invoice data for customer calculation:', invoices)
        console.log('Finalized invoices:', invoices.filter(inv => inv.status === 'final'))
        topCustomers.value = calculateTopCustomers(clients, invoices)
        
        // Process enhanced reports data (Growth tier)
        if (canAccessEnhancedReports.value) {
          topProducts.value = topProductsResponse.data || topProductsResponse || []
          customerInsights.value = customerInsightsResponse.data || customerInsightsResponse || []
          console.log('Enhanced reports loaded:', {
            topProductsCount: topProducts.value.length,
            customerInsightsCount: customerInsights.value.length
          })
        }
        
        // Generate chart data
        generateSalesChartData()
        generateInventoryChartData()
        
        console.log('Reports data loaded successfully:', {
          salesCount: salesSummary.value.length,
          inventoryCount: inventoryStatus.value.length,
          revenueCount: revenueData.value.length,
          topCustomersCount: topCustomers.value.length,
          finalInvoiceCount: invoices.filter(inv => inv.status === 'final').length,
          totalInvoiceCount: invoices.length
        })
        
      } catch (err) {
        console.error('Reports loading error:', err)
        error.value = err.response?.data?.message || err.message || 'Failed to load reports data'
      } finally {
        loading.value = false
      }
    }
    
    function processSalesData(salesData) {
      console.log('processSalesData input:', salesData)
      
      const processed = salesData.map((day, index, array) => {
        // Convert string numbers to actual numbers
        const currentTotal = parseFloat(day.total) || 0
        const invoiceCount = parseInt(day.invoice_count) || 0
        
        // Calculate growth rate vs previous day
        let growth = 0
        let growthClass = 'neutral'
        
        if (index > 0) {
          const previousTotal = parseFloat(array[index - 1].total) || 0
          
          if (previousTotal > 0) {
            growth = ((currentTotal - previousTotal) / previousTotal) * 100
            growthClass = growth > 0 ? 'positive' : growth < 0 ? 'negative' : 'neutral'
          }
        }
        
        const result = {
          ...day,
          date: day.d || day.date,
          total: currentTotal,
          invoice_count: invoiceCount,
          avg_invoice: currentTotal && invoiceCount ? currentTotal / invoiceCount : 0,
          growth: growth.toFixed(1),
          growth_class: growthClass
        }
        
        console.log('processSalesData result item:', result)
        return result
      })
      
      console.log('processSalesData final output:', processed)
      return processed
    }
    
    function calculateTopCustomers(clients, invoices) {
      const customerRevenue = new Map()
      
      // Calculate revenue per customer
      invoices.forEach(invoice => {
        if (invoice.status === 'final' || invoice.status === 'paid') {
          const clientId = invoice.client_id
          const revenue = customerRevenue.get(clientId) || 0
          customerRevenue.set(clientId, revenue + (invoice.grand_total || 0))
        }
      })
      
      // Map to customer objects and sort
      return clients
        .map(client => ({
          ...client,
          revenue: customerRevenue.get(client.id) || 0,
          trendClass: Math.random() > 0.5 ? 'positive' : 'neutral' // Mock trend
        }))
        .filter(client => client.revenue > 0)
        .sort((a, b) => b.revenue - a.revenue)
        .slice(0, 5) // Top 5 customers
    }
    
    function generateSalesChartData() {
      const chartWidth = 600
      const chartHeight = 260
      const padding = 50
      const chartAreaHeight = chartHeight - 80 // Leave room for title and x-axis
      
      if (salesSummary.value.length === 0) {
        salesChartPoints.value = { daily: '', monthly: '' }
        salesDataPoints.value = []
        salesAreaPoints.value = ''
        salesYAxisLabels.value = []
        salesXAxisLabels.value = []
        return
      }
      
      const maxValue = Math.max(...salesSummary.value.map(d => d.total))
      const stepX = (chartWidth - (padding * 2)) / Math.max(salesSummary.value.length - 1, 1)
      
      // Generate Y-axis labels (5 labels)
      salesYAxisLabels.value = []
      for (let i = 0; i < 5; i++) {
        const value = maxValue - (maxValue / 4) * i
        salesYAxisLabels.value.push(formatShortCurrency(value))
      }
      
      // Generate X-axis labels (show every nth date)
      const labelInterval = Math.max(1, Math.floor(salesSummary.value.length / 6))
      salesXAxisLabels.value = salesSummary.value
        .filter((_, i) => i % labelInterval === 0 || i === salesSummary.value.length - 1)
        .map((day, idx, arr) => {
          const originalIndex = salesSummary.value.indexOf(day)
          return {
            x: padding + (originalIndex * stepX),
            text: formatShortDate(day.date)
          }
        })
      
      // Generate daily sales line points
      const dailyPoints = salesSummary.value.map((day, index) => {
        const x = padding + (index * stepX)
        const y = 40 + ((1 - day.total / maxValue) * (chartAreaHeight - 20))
        return `${x},${y}`
      }).join(' ')
      
      salesChartPoints.value = {
        daily: dailyPoints,
        monthly: ''
      }
      
      // Generate area fill points (line + bottom edge)
      const firstX = padding
      const lastX = padding + ((salesSummary.value.length - 1) * stepX)
      const bottomY = 40 + chartAreaHeight - 20
      salesAreaPoints.value = `${firstX},${bottomY} ${dailyPoints} ${lastX},${bottomY}`
      
      // Generate data points for interaction
      salesDataPoints.value = salesSummary.value.map((day, index) => ({
        x: padding + (index * stepX),
        y: 40 + ((1 - day.total / maxValue) * (chartAreaHeight - 20)),
        value: day.total,
        date: day.date
      }))
    }
    
    // Helper to format currency in short form (e.g., ₱10K, ₱1.2M)
    function formatShortCurrency(value) {
      if (value >= 1000000) return `₱${(value / 1000000).toFixed(1)}M`
      if (value >= 1000) return `₱${(value / 1000).toFixed(0)}K`
      return `₱${value.toFixed(0)}`
    }
    
    // Helper to format date in short form
    function formatShortDate(dateStr) {
      const date = new Date(dateStr)
      return date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
    }
    
    function generateInventoryChartData() {
      console.log('=== INVENTORY CHART GENERATION ===')
      console.log('inventoryStatus.value:', inventoryStatus.value)
      console.log('inventoryStatus.value.length:', inventoryStatus.value.length)
      
      if (inventoryStatus.value.length === 0) {
        console.log('No inventory data, setting empty bars')
        inventoryBars.value = []
        inventoryLabels.value = []
        inventoryYAxisLabels.value = []
        return
      }
      
      const chartWidth = 600
      const chartHeight = 240
      const paddingLeft = 60
      const paddingRight = 20
      const paddingTop = 30
      const paddingBottom = 50
      const barWidth = 45
      const maxItems = 8 // Show up to 8 items
      
      const items = inventoryStatus.value.slice(0, maxItems)
      const maxQty = Math.max(...items.map(item => item.qty_on_hand), 1)
      const chartAreaHeight = chartHeight - paddingTop - paddingBottom
      const stepX = (chartWidth - paddingLeft - paddingRight) / maxItems
      
      // Generate Y-axis labels (4 labels)
      inventoryYAxisLabels.value = []
      for (let i = 0; i < 4; i++) {
        const value = Math.round(maxQty - (maxQty / 3) * i)
        inventoryYAxisLabels.value.push(value.toString())
      }
      
      inventoryBars.value = items.map((item, index) => {
        const x = paddingLeft + (index * stepX) + (stepX - barWidth) / 2
        const height = Math.max(5, (item.qty_on_hand / maxQty) * chartAreaHeight)
        const y = paddingTop + chartAreaHeight - height
        const isLowStock = item.qty_on_hand <= (item.reorder_level || 10)
        const fill = isLowStock ? '#ef4444' : '#1e3a8a'
        
        // Calculate reorder level line position
        const reorderLevel = item.reorder_level || 10
        const reorderY = reorderLevel <= maxQty 
          ? paddingTop + chartAreaHeight - (reorderLevel / maxQty * chartAreaHeight)
          : null
        
        return {
          x,
          y,
          width: barWidth,
          height,
          fill,
          qty: item.qty_on_hand,
          name: item.name,
          reorderLevel,
          reorderY
        }
      })
      
      inventoryLabels.value = items.map((item, index) => ({
        x: paddingLeft + (index * stepX) + stepX / 2,
        y: chartHeight - 15,
        text: item.name.length > 7 ? `${item.name.substring(0, 7)}...` : item.name
      }))
    }
    
    function printReport() {
      window.print()
    }
    
    function exportSalesData() {
      // Create CSV data
      const csvData = [
        ['Date', 'Total Sales', 'Invoices', 'Avg Invoice', 'Growth'],
        ...salesSummary.value.map(day => [
          day.date,
          day.total,
          day.invoice_count,
          day.avg_invoice.toFixed(2),
          `${day.growth}%`
        ])
      ]
      
      const csvContent = csvData.map(row => row.join(',')).join('\n')
      const blob = new Blob([csvContent], { type: 'text/csv' })
      const url = window.URL.createObjectURL(blob)
      const a = document.createElement('a')
      a.href = url
      a.download = `sales-report-${dateRange.value}days.csv`
      a.click()
      window.URL.revokeObjectURL(url)
    }
    
    // Watch for date range changes
    watch(dateRange, () => {
      loadReportsData()
    })
    
    // Lifecycle
    onMounted(async () => {
      console.log('=== REPORTS PAGE MOUNTED ===')
      console.log('Current URL:', window.location.href)
      console.log('localStorage contents:', {
        auth_token: localStorage.getItem('auth_token') ? 'Present' : 'Missing',
        user_data: localStorage.getItem('user_data') ? JSON.parse(localStorage.getItem('user_data')) : 'Missing'
      })
      
      // Test basic API connectivity
      try {
        console.log('Testing API connectivity...')
        const testResponse = await fetch('http://localhost:8000/api/test')
        const testData = await testResponse.json()
        console.log('API test response:', testData)
      } catch (testError) {
        console.error('API connectivity test failed:', testError)
        // alert('Cannot connect to backend API. Make sure the Laravel server is running on port 8000.')
      }
      
      // Load plan data first
      await orgStore.loadPlanData()
      loadReportsData()
    })
    
    return {
      loading,
      error,
      dateRange,
      salesSummary,
      inventoryStatus,
      revenueData,
      topCustomers,
      lowStockAlert,
      topProducts,
      customerInsights,
      salesChartPoints,
      salesDataPoints,
      salesAreaPoints,
      salesYAxisLabels,
      salesXAxisLabels,
      inventoryBars,
      inventoryLabels,
      inventoryYAxisLabels,
      revenueGrowth,
      inventoryTurnover,
      loadReportsData,
      printReport,
      exportSalesData,
      formatCurrency,
      formatDate,
      formatShortCurrency,
      formatShortDate,
      // Plan-based access
      canExportCsv,
      canAccessEnhancedReports,
      canAccessReport,
      getLockedReportMessage,
      reportsWithAccess,
      planName: computed(() => orgStore.planName),
      // Helper functions for new reports
      getRankClass: (index) => {
        if (index === 0) return 'rank-gold'
        if (index === 1) return 'rank-silver'
        if (index === 2) return 'rank-bronze'
        return ''
      },
      formatSegment: (segment) => {
        const segments = {
          'vip': '🌟 VIP',
          'high_value': '💎 High Value',
          'regular': '👤 Regular',
          'occasional': '📅 Occasional',
          'new': '🆕 New',
          'no_orders': '⏳ No Orders'
        }
        return segments[segment] || segment
      }
    }
  }
}
</script>

<style scoped>
/* Reports Layout */
.reports-container {
  background: var(--gosevia-bg, #f8fafc);
  min-height: 100vh;
  width: 100%;
}

.main-content {
  padding: 32px;
  width: 100%;
  max-width: 100%;
}

/* Header Toolbar */
.header-toolbar {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  margin-bottom: 24px;
}

.header-toolbar h1 {
  margin: 0;
  font-size: 28px;
  letter-spacing: -0.01em;
  color: var(--gosevia-dark, #0f172a);
}

.controls {
  display: flex;
  gap: 10px;
  align-items: center;
}

.control-dropdown {
  background: #fff;
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 12px;
  padding: 0;
  overflow: hidden;
}

.form-select {
  border: 0;
  padding: 10px 12px;
  background: transparent;
  font-weight: 600;
  color: var(--gosevia-dark, #0f172a);
  cursor: pointer;
}

.form-select:focus {
  outline: none;
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

/* Reports Grid */
.reports-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 18px;
  margin-bottom: 18px;
}

/* Report Cards */
.report-card {
  background: #fff;
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 14px;
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
  padding: 18px;
}

.report-card h2 {
  margin: 0 0 16px;
  font-size: 20px;
  font-weight: 700;
  color: var(--gosevia-dark, #0f172a);
}

.kpi-card {
  background: #fff;
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 14px;
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
  padding: 18px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.kpi-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.kpi-label {
  font-size: 14px;
  color: var(--muted, #6b7280);
  font-weight: 500;
}

.kpi-value {
  font-size: 28px;
  font-weight: 800;
  color: var(--gosevia-dark, #0f172a);
  line-height: 1;
}

.kpi-spacing {
  height: 12px;
  border-bottom: 1px solid var(--border-light, #eef2f7);
}

/* Chart Containers */
.chart-container {
  background: #fff;
  border: 1px solid var(--border-light, #eef2f7);
  border-radius: 12px;
  padding: 14px;
}

.chart-container h3 {
  margin: 0 0 10px;
  font-size: 16px;
  font-weight: 600;
  color: var(--gosevia-dark, #0f172a);
}

.sales-chart,
.inventory-chart {
  width: 100%;
  height: auto;
  background: #fff;
  border-radius: 8px;
}

.bar-chart-container {
  margin-bottom: 8px;
}

/* Chart Legends */
.chart-legend {
  display: flex;
  gap: 16px;
  margin-top: 12px;
  justify-content: center;
  align-items: center;
  flex-wrap: wrap;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 13px;
  font-weight: 500;
  color: var(--gosevia-dark, #374151);
}

.legend-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
}

.legend-dot.daily-dot {
  background: #1e3a8a;
}

.legend-dot.low-dot {
  background: #ef4444;
}

.legend-dot.normal-dot {
  background: #1e3a8a;
}

.legend-line {
  width: 16px;
  height: 2px;
  background: #f59e0b;
  border-radius: 1px;
}

.legend-item.reorder-line {
  font-size: 12px;
  color: #f59e0b;
}

.chart-summary {
  font-size: 12px;
  color: #6b7280;
  padding-left: 16px;
  border-left: 1px solid #e5e7eb;
  margin-left: 8px;
}

.legend-item.daily::before,
.legend-item.monthly::before,
.legend-item.low-stock::before,
.legend-item.normal-stock::before {
  content: none;
}

/* Data point hover effect */
.data-point {
  cursor: pointer;
  transition: r 0.2s ease;
}

.data-point:hover {
  r: 8;
}

/* Inventory bar hover effect */
.inventory-bar {
  cursor: pointer;
  transition: opacity 0.2s ease;
}

.inventory-bar:hover {
  opacity: 0.85;
}

/* Section Spacing */
.section-spacing {
  height: 18px;
}

/* Card Styles (reused) */
.card {
  background: #fff;
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 14px;
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
  overflow: hidden;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 12px;
  padding: 18px;
  border-bottom: 1px solid var(--border-light, #eef2f7);
}

.card-header h2 {
  margin: 0;
  font-size: 20px;
  font-weight: 700;
  color: var(--gosevia-dark, #0f172a);
}

/* Button Styles */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: var(--gosevia-accent, #ff6b5f);
  color: #fff;
  font-weight: 700;
  border: 0;
  border-radius: 12px;
  padding: 10px 12px;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 14px;
}

.btn:hover {
  transform: translateY(-1px);
  color: #fff;
  text-decoration: none;
}

.btn.btn-secondary {
  background: #fff;
  color: #111827;
  border: 1px solid var(--border, #e5e7eb);
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
}

.btn.btn-secondary:hover {
  background: #f8f9fa;
  color: #111827;
}

/* Table Styles */
.table-container {
  width: 100%;
  overflow-x: auto;
}

.data-table {
  width: 100%;
  border-collapse: separate;
  border-spacing: 0;
}

.data-table th,
.data-table td {
  padding: 14px 16px;
  text-align: left;
  border-bottom: 1px solid var(--border-light, #eef2f7);
  font-size: 15px;
}

.data-table thead th {
  background: #fafbfd;
  font-weight: 700;
  color: var(--gosevia-dark, #0f172a);
}

.data-table tbody tr:hover {
  background-color: #f8f9fa;
}

/* Customer Table */
.customer-table {
  border: 1px solid var(--border-light, #eef2f7);
  border-radius: 8px;
  overflow: hidden;
}

/* Mini Spark (Trend Indicator) */
.mini-spark {
  width: 44px;
  height: 16px;
  border-radius: 8px;
  background: linear-gradient(90deg, #d2def0, #a3b9da);
}

.mini-spark.positive {
  background: linear-gradient(90deg, #d1fae5, #86efac);
}

.mini-spark.neutral {
  background: linear-gradient(90deg, #f3f4f6, #d1d5db);
}

/* Growth Indicators */
.growth-indicator {
  display: inline-flex;
  align-items: center;
  padding: 4px 8px;
  border-radius: 999px;
  font-weight: 700;
  font-size: 12px;
}

.growth-indicator.positive {
  background: #d1fae5;
  color: #065f46;
}

.growth-indicator.negative {
  background: #fee2e2;
  color: #991b1b;
}

.growth-indicator.neutral {
  background: #f3f4f6;
  color: #374151;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: var(--muted, #6b7280);
}

.empty-state i {
  font-size: 48px;
  margin-bottom: 16px;
  opacity: 0.5;
}

.empty-state p {
  margin: 0;
  font-size: 16px;
}

/* Loading State */
.spinner-border {
  width: 3rem;
  height: 3rem;
}

/* Responsive Design */
@media (max-width: 1100px) {
  .reports-grid {
    grid-template-columns: 1fr;
  }
  
  .main-content {
    padding: 24px 16px;
  }
  
  .header-toolbar {
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
  }
  
  .controls {
    justify-content: flex-end;
  }
}

@media (max-width: 768px) {
  .controls {
    flex-direction: column;
    align-items: stretch;
  }
  
  .chart-legend {
    flex-direction: column;
    align-items: center;
    gap: 8px;
  }
  
  .data-table {
    font-size: 14px;
  }
  
  .data-table th,
  .data-table td {
    padding: 10px 12px;
  }
  
  .kpi-value {
    font-size: 24px;
  }
  
  .header-toolbar h1 {
    font-size: 24px;
  }
  
  .plan-upgrade-banner {
    flex-direction: column;
    text-align: center;
  }
  
  .banner-content {
    flex-direction: column;
    gap: 12px;
  }
}

/* Plan Upgrade Banner */
.plan-upgrade-banner {
  background: linear-gradient(135deg, #dbeafe 0%, #e0e7ff 100%);
  border: 1px solid #93c5fd;
  border-radius: 12px;
  padding: 16px 20px;
  margin-bottom: 24px;
}

.banner-content {
  display: flex;
  align-items: center;
  gap: 16px;
}

.banner-icon {
  font-size: 32px;
}

.banner-text {
  flex: 1;
}

.banner-text strong {
  display: block;
  color: #1e40af;
  font-size: 16px;
  margin-bottom: 4px;
}

.banner-text p {
  margin: 0;
  color: #3730a3;
  font-size: 14px;
}

/* Locked Export Button */
.export-locked-badge {
  position: relative;
}

.btn-locked {
  opacity: 0.7;
  cursor: not-allowed;
  position: relative;
}

.btn-locked .lock-icon {
  margin-left: 6px;
  font-size: 12px;
}

/* Locked Report Styles */
.locked-report {
  position: relative;
  min-height: 200px;
}

.report-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 16px;
}

.report-header h2 {
  display: flex;
  align-items: center;
  gap: 8px;
  margin: 0;
}

.lock-badge {
  font-size: 12px;
  background: #fef3c7;
  color: #92400e;
  padding: 2px 8px;
  border-radius: 10px;
  font-weight: 500;
}

.locked-overlay {
  position: absolute;
  top: 60px;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(255, 255, 255, 0.95);
  display: flex;
  align-items: center;
  justify-content: center;
  border-radius: 0 0 14px 14px;
}

.locked-overlay.kpi-locked {
  position: relative;
  top: 0;
  min-height: 120px;
  border-radius: 14px;
}

.locked-content {
  text-align: center;
  padding: 20px;
}

.locked-content i {
  font-size: 32px;
  color: #9ca3af;
  margin-bottom: 12px;
}

.locked-content p {
  color: #6b7280;
  margin-bottom: 16px;
}

/* Rank Badges */
.rank-badge {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 24px;
  height: 24px;
  border-radius: 50%;
  font-size: 12px;
  font-weight: 700;
  background: #e5e7eb;
  color: #374151;
}

.rank-badge.rank-gold {
  background: linear-gradient(135deg, #fbbf24, #f59e0b);
  color: #fff;
}

.rank-badge.rank-silver {
  background: linear-gradient(135deg, #d1d5db, #9ca3af);
  color: #fff;
}

.rank-badge.rank-bronze {
  background: linear-gradient(135deg, #d97706, #b45309);
  color: #fff;
}

/* Segment Badges */
.segment-badge {
  display: inline-block;
  padding: 4px 10px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 500;
}

.segment-badge.segment-vip {
  background: linear-gradient(135deg, #fef3c7, #fde68a);
  color: #92400e;
}

.segment-badge.segment-high_value {
  background: #dbeafe;
  color: #1e40af;
}

.segment-badge.segment-regular {
  background: #e5e7eb;
  color: #374151;
}

.segment-badge.segment-occasional {
  background: #f3f4f6;
  color: #6b7280;
}

.segment-badge.segment-new {
  background: #d1fae5;
  color: #065f46;
}

.segment-badge.segment-no_orders {
  background: #fee2e2;
  color: #991b1b;
}

/* Customer name in insights */
.customer-name {
  font-weight: 500;
  color: #111827;
}

/* Products and Insights tables */
.products-table,
.insights-table {
  overflow-x: auto;
}

.products-table .data-table,
.insights-table .data-table {
  width: 100%;
  font-size: 14px;
}

.products-table .data-table th,
.insights-table .data-table th {
  background: #f9fafb;
  padding: 10px 12px;
  text-align: left;
  font-weight: 600;
  color: #374151;
  border-bottom: 2px solid #e5e7eb;
}

.products-table .data-table td,
.insights-table .data-table td {
  padding: 10px 12px;
  border-bottom: 1px solid #f3f4f6;
}

.products-table .data-table tr:hover,
.insights-table .data-table tr:hover {
  background: #f9fafb;
}

/* Print Styles */
@media print {
  .controls {
    display: none;
  }
  
  .plan-upgrade-banner {
    display: none;
  }
  
  .reports-container {
    background: white;
  }
  
  .card,
  .report-card,
  .kpi-card {
    box-shadow: none;
    border: 1px solid #ccc;
    break-inside: avoid;
    margin-bottom: 20px;
  }
}
</style>