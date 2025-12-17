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
              <svg viewBox="0 0 600 220" class="sales-chart">
                <rect x="0" y="0" width="600" height="220" fill="#fff" stroke="#eef2f7"/>
                <!-- Daily Sales Line -->
                <polyline 
                  fill="none" 
                  stroke="#1e3a8a" 
                  stroke-width="3"
                  :points="salesChartPoints.daily"
                />
                <!-- Monthly Sales Line -->
                <polyline 
                  fill="none" 
                  stroke="#ef4444" 
                  stroke-width="3"
                  :points="salesChartPoints.monthly"
                />
                <!-- Data Points -->
                <circle 
                  v-for="(point, index) in salesDataPoints" 
                  :key="index"
                  :cx="point.x" 
                  :cy="point.y" 
                  r="4" 
                  fill="#1e3a8a"
                />
              </svg>
            </div>
            <div class="chart-legend">
              <span class="legend-item daily">Daily Sales</span>
              <span class="legend-item monthly">Monthly Sales</span>
            </div>
          </div>
        </div>

        <!-- Revenue Trends -->
        <div class="kpi-card">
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
              <svg viewBox="0 0 600 200" class="inventory-chart">
                <rect x="0" y="0" width="600" height="200" fill="#fff" stroke="#eef2f7"/>
                <!-- Inventory Bars -->
                <rect 
                  v-for="(bar, index) in inventoryBars" 
                  :key="index"
                  :x="bar.x" 
                  :y="bar.y" 
                  :width="bar.width" 
                  :height="bar.height" 
                  :fill="bar.fill"
                />
                <!-- Labels -->
                <text 
                  v-for="(label, index) in inventoryLabels"
                  :key="index"
                  :x="label.x"
                  :y="label.y"
                  text-anchor="middle"
                  font-size="12"
                  fill="#666"
                >
                  {{ label.text }}
                </text>
              </svg>
            </div>
            <div class="chart-legend">
              <span class="legend-item low-stock">Low Stock</span>
              <span class="legend-item normal-stock">Normal Stock</span>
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

      <!-- Sales Summary Table -->
      <div class="section-spacing"></div>
      <div class="card">
        <div class="card-header">
          <h2>Detailed Sales Summary</h2>
          <button class="btn btn-secondary" @click="exportSalesData">
            📊 Export Data
          </button>
        </div>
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

export default {
  name: 'Reports',
  setup() {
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
    
    // Chart data
    const salesChartPoints = ref({ daily: '', monthly: '' })
    const salesDataPoints = ref([])
    const inventoryBars = ref([])
    const inventoryLabels = ref([])
    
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
      const result = growth >= 0 ? `+{growth.toFixed(1)}` : growth.toFixed(1)
      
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
        const [
          salesResponse,
          inventoryResponse,
          revenueResponse,
          lowStockResponse,
          clientsResponse,
          invoicesResponse
        ] = await Promise.all([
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
        ])
        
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
      const chartHeight = 220
      const padding = 50
      
      if (salesSummary.value.length === 0) {
        salesChartPoints.value = { daily: '', monthly: '' }
        salesDataPoints.value = []
        return
      }
      
      const maxValue = Math.max(...salesSummary.value.map(d => d.total))
      const stepX = (chartWidth - (padding * 2)) / Math.max(salesSummary.value.length - 1, 1)
      
      // Generate daily sales line points
      const dailyPoints = salesSummary.value.map((day, index) => {
        const x = padding + (index * stepX)
        const y = chartHeight - padding - ((day.total / maxValue) * (chartHeight - (padding * 2)))
        return `${x},${y}`
      }).join(' ')
      
      // Generate monthly aggregation for second line (simplified)
      const monthlyPoints = salesSummary.value.map((day, index) => {
        const x = padding + (index * stepX)
        const y = chartHeight - padding - ((day.total * 0.8 / maxValue) * (chartHeight - (padding * 2))) // Slightly lower
        return `${x},${y}`
      }).join(' ')
      
      salesChartPoints.value = {
        daily: dailyPoints,
        monthly: monthlyPoints
      }
      
      // Generate data points for interaction
      salesDataPoints.value = salesSummary.value.map((day, index) => ({
        x: padding + (index * stepX),
        y: chartHeight - padding - ((day.total / maxValue) * (chartHeight - (padding * 2))),
        value: day.total,
        date: day.date
      }))
    }
    
    function generateInventoryChartData() {
      console.log('=== INVENTORY CHART GENERATION ===')
      console.log('inventoryStatus.value:', inventoryStatus.value)
      console.log('inventoryStatus.value.length:', inventoryStatus.value.length)
      
      if (inventoryStatus.value.length === 0) {
        console.log('No inventory data, setting empty bars')
        inventoryBars.value = []
        inventoryLabels.value = []
        return
      }
      
      const chartWidth = 600
      const chartHeight = 200
      const padding = 60
      const barWidth = 40
      const maxItems = 6 // Limit to 6 items for visibility
      
      const items = inventoryStatus.value.slice(0, maxItems)
      const maxQty = Math.max(...items.map(item => item.qty_on_hand))
      const stepX = (chartWidth - (padding * 2)) / maxItems
      
      inventoryBars.value = items.map((item, index) => {
        const x = padding + (index * stepX) + (stepX - barWidth) / 2
        const height = (item.qty_on_hand / maxQty) * (chartHeight - (padding * 2))
        const y = chartHeight - padding - height
        const fill = item.qty_on_hand <= (item.reorder_level || 10) ? '#ef6a5c' : '#1f2a44'
        
        return {
          x,
          y,
          width: barWidth,
          height,
          fill
        }
      })
      
      inventoryLabels.value = items.map((item, index) => ({
        x: padding + (index * stepX) + stepX / 2,
        y: chartHeight - 15,
        text: item.name.length > 8 ? `${item.name.substring(0, 8)}...` : item.name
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
      salesChartPoints,
      salesDataPoints,
      inventoryBars,
      inventoryLabels,
      revenueGrowth,
      inventoryTurnover,
      loadReportsData,
      printReport,
      exportSalesData,
      formatCurrency,
      formatDate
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
  margin-top: 8px;
  justify-content: center;
}

.legend-item {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  font-weight: 500;
  padding: 4px 8px;
  border-radius: 6px;
  background: var(--border-light, #f3f4f6);
  color: var(--gosevia-dark, #374151);
}

.legend-item.daily::before {
  content: '';
  width: 12px;
  height: 3px;
  background: #1e3a8a;
  border-radius: 2px;
}

.legend-item.monthly::before {
  content: '';
  width: 12px;
  height: 3px;
  background: #ef4444;
  border-radius: 2px;
}

.legend-item.low-stock::before {
  content: '';
  width: 12px;
  height: 12px;
  background: #ef6a5c;
  border-radius: 2px;
}

.legend-item.normal-stock::before {
  content: '';
  width: 12px;
  height: 12px;
  background: #1f2a44;
  border-radius: 2px;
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
}

/* Print Styles */
@media print {
  .controls {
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