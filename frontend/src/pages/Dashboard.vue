<template>
  <div class="dashboard-container">
    <!-- Main Content -->
    <main class="main-content">
      <h1>Dashboard</h1>
      
      <!-- Loading State -->
      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading dashboard...</span>
        </div>
        <div class="mt-2">Loading dashboard data...</div>
      </div>
      
      <!-- Stats Grid -->
      <div v-else class="stats-grid">
        <div class="stat-card">
          <div class="stat-label">Low Stock</div>
          <h2 class="stat-value">{{ stats.lowStock || 0 }}</h2>
        </div>
        <div class="stat-card danger">
          <div class="stat-label">Out of Stock</div>
          <h2 class="stat-value">{{ stats.outOfStock || 0 }}</h2>
        </div>
        <div class="stat-card accent">
          <div class="stat-label">Overdue Invoices</div>
          <h2 class="stat-value">{{ stats.overdueInvoices || 0 }}</h2>
        </div>
        <div class="stat-card">
          <div class="stat-label">Top Clients</div>
          <h2 class="stat-value-text">{{ topClientName || 'N/A' }}</h2>
        </div>
      </div>

      <!-- Inventory Section -->
      <div class="section-spacing"></div>
      <div class="card">
        <div class="card-header">
          <h2>Inventory</h2>
          <router-link to="/inventory" class="btn btn-secondary">
            <i class="bi bi-plus-lg me-2"></i>
            Add Item
          </router-link>
        </div>
        <div class="table-container" v-if="inventoryItems.length > 0">
          <table class="data-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Category</th>
                <th>Stock</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in inventoryItems.slice(0, 5)" :key="item.id">
                <td>{{ item.name }}</td>
                <td>{{ item.category || 'General' }}</td>
                <td>{{ item.qty_on_hand }}</td>
                <td>
                  <span 
                    :class="['badge', getStockStatusClass(item)]"
                  >
                    {{ getStockStatus(item) }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="empty-state">
          <i class="bi bi-box-seam text-muted"></i>
          <p class="text-muted">No inventory items found</p>
        </div>
      </div>

      <!-- Recent Invoices Section -->
      <div class="section-spacing"></div>
      <div class="card">
        <div class="card-header">
          <h2>Recent Invoices</h2>
          <router-link to="/invoices/new" class="btn btn-secondary">
            <i class="bi bi-plus-lg me-2"></i>
            New Invoice
          </router-link>
        </div>
        <div class="table-container" v-if="recentInvoices.length > 0">
          <table class="data-table">
            <thead>
              <tr>
                <th>Client</th>
                <th>Status</th>
                <th>Amount</th>
                <th>Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="invoice in recentInvoices" :key="invoice.id">
                <td>{{ getClientName(invoice.client_id) }}</td>
                <td>
                  <span 
                    :class="['badge', getInvoiceStatusClass(invoice.status)]"
                  >
                    {{ formatInvoiceStatus(invoice.status) }}
                  </span>
                </td>
                <td>{{ formatCurrency(invoice.grand_total) }}</td>
                <td>{{ formatDate(invoice.created_at) }}</td>
                <td>
                  <router-link 
                    :to="`/invoices/${invoice.id}`" 
                    class="btn btn-sm btn-outline-primary"
                  >
                    View
                  </router-link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-else class="empty-state">
          <i class="bi bi-receipt text-muted"></i>
          <p class="text-muted">No recent invoices</p>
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
import { ref, onMounted, computed } from 'vue'
import ApiService from '../services/api.js'
import { formatCurrency, formatDate } from '../utils/formatters.js'

export default {
  name: 'Dashboard',
  setup() {
    // Reactive data
    const loading = ref(true)
    const error = ref(null)
    const stats = ref({})
    const inventoryItems = ref([])
    const recentInvoices = ref([])
    const clients = ref([])
    const topClients = ref([])
    
    // Computed properties
    const topClientName = computed(() => {
      // Use top client from API response
      if (topClients.value.length > 0) {
        return topClients.value[0].client_name
      }
      return 'N/A'
    })
    
    // Methods
    async function loadDashboardData() {
      try {
        error.value = null
        
        // Load dashboard data with individual error handling
        const results = await Promise.allSettled([
          ApiService.getDashboardStats(),
          ApiService.getInventory(),
          ApiService.getInvoices(),
          ApiService.getClients(),
          ApiService.getTopClients({ limit: 1, days: 365 })
        ])
        
        const [statsResult, inventoryResult, invoicesResult, clientsResult, topClientsResult] = results
        
        // Extract successful responses or empty defaults
        const statsResponse = statsResult.status === 'fulfilled' ? statsResult.value : { data: {} }
        const inventoryResponse = inventoryResult.status === 'fulfilled' ? inventoryResult.value : []
        const invoicesResponse = invoicesResult.status === 'fulfilled' ? invoicesResult.value : []
        const clientsResponse = clientsResult.status === 'fulfilled' ? clientsResult.value : []
        const topClientsResponse = topClientsResult.status === 'fulfilled' ? topClientsResult.value : []
        
        // Log any failed requests
        results.forEach((result, index) => {
          const names = ['stats', 'inventory', 'invoices', 'clients', 'topClients']
          if (result.status === 'rejected') {
            console.error(`Failed to load ${names[index]}:`, result.reason)
          }
        })
        
        // Set dashboard stats
        stats.value = {
          lowStock: statsResponse.data?.lowStock || 0,
          outOfStock: statsResponse.data?.outOfStock || 0,
          overdueInvoices: statsResponse.data?.overdueInvoices || 0,
          totalClients: statsResponse.data?.totalClients || 0,
          monthlyRevenue: statsResponse.data?.monthlyRevenue || 0
        }
        
        // Set inventory data (top 5 items for display)
        inventoryItems.value = inventoryResponse.data || []
        
        // Set recent invoices (top 5 most recent)
        console.log('Full invoices response:', invoicesResponse)
        const invoices = Array.isArray(invoicesResponse) ? invoicesResponse : (invoicesResponse.data || [])
        console.log('Processed invoices array:', invoices)
        
        if (invoices.length > 0) {
          recentInvoices.value = invoices
            .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
            .slice(0, 5)
        } else {
          console.warn('No invoices found in API response')
          recentInvoices.value = []
        }
        
        // Set clients data
        clients.value = Array.isArray(clientsResponse) ? clientsResponse : (clientsResponse.data || [])
        
        // Set top clients from API (returns array directly)
        topClients.value = Array.isArray(topClientsResponse) ? topClientsResponse : []
        
        console.log('Dashboard data loaded successfully:', {
          stats: stats.value,
          inventoryCount: inventoryItems.value.length,
          invoiceCount: recentInvoices.value.length,
          clientCount: clients.value.length
        })
        
      } catch (err) {
        console.error('Dashboard loading error:', err)
        error.value = err.response?.data?.message || err.message || 'Failed to load dashboard data'
      } finally {
        loading.value = false
      }
    }
    
    function getStockStatus(item) {
      if (item.qty_on_hand <= 0) return 'Out of Stock'
      if (item.qty_on_hand <= (item.reorder_level || 10)) return 'Low Stock'
      return 'In Stock'
    }
    
    function getStockStatusClass(item) {
      if (item.qty_on_hand <= 0) return 'danger'
      if (item.qty_on_hand <= (item.reorder_level || 10)) return 'warning'
      return 'success'
    }
    
    function formatInvoiceStatus(status) {
      const statusMap = {
        'draft': 'Draft',
        'final': 'Finalized',
        'paid': 'Paid',
        'overdue': 'Overdue',
        'cancelled': 'Cancelled'
      }
      return statusMap[status] || status
    }
    
    function getInvoiceStatusClass(status) {
      const classMap = {
        'draft': 'secondary',
        'final': 'warning',
        'paid': 'success',
        'overdue': 'danger',
        'cancelled': 'dark'
      }
      return classMap[status] || 'secondary'
    }
    
    function getClientName(clientId) {
      const client = clients.value.find(c => c.id === clientId)
      return client ? client.name : 'Unknown Client'
    }
    
    // Lifecycle
    onMounted(() => {
      loadDashboardData()
    })
    
    return {
      loading,
      error,
      stats,
      inventoryItems,
      recentInvoices,
      clients,
      topClientName,
      loadDashboardData,
      getStockStatus,
      getStockStatusClass,
      formatInvoiceStatus,
      getInvoiceStatusClass,
      getClientName,
      formatCurrency,
      formatDate
    }
  }
}
</script>

<style scoped>
/* Dashboard Layout */
.dashboard-container {
  background: var(--gosevia-bg, #f8fafc);
  min-height: 100vh;
  width: 100%;
}

.main-content {
  padding: 32px;
  width: 100%;
  max-width: 100%;
}

h1 {
  margin: 6px 0 16px;
  font-size: 28px;
  letter-spacing: -0.01em;
  color: var(--gosevia-dark, #0f172a);
}

/* Stats Grid */
.stats-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 18px;
  margin-bottom: 24px;
}

.stat-card {
  border-radius: 14px;
  padding: 18px;
  color: #fff;
  background: #121b26;
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
}

.stat-card.accent {
  background: var(--gosevia-accent, #ff6b5f);
}

.stat-card.danger {
  background: #dc2626;
}

.stat-label {
  font-size: 14px;
  opacity: 0.9;
  margin-bottom: 8px;
}

.stat-value {
  font-size: 40px;
  font-weight: 800;
  margin: 8px 0 0;
  line-height: 1;
}

.stat-value-text {
  font-size: 20px;
  font-weight: 700;
  margin: 8px 0 0;
  line-height: 1.2;
}

/* Section Spacing */
.section-spacing {
  height: 18px;
}

/* Card Styles */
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
  border-bottom: 1px solid var(--border, #eef2f7);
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
  padding: 12px 16px;
  text-decoration: none;
  cursor: pointer;
  box-shadow: 0 8px 18px rgba(255,110,97,.35);
  transition: all 0.2s ease;
}

.btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 25px rgba(255,110,97,.4);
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

.btn-sm {
  padding: 6px 12px;
  font-size: 14px;
}

.btn-outline-primary {
  background: transparent;
  color: var(--gosevia-accent, #ff6b5f);
  border: 1px solid var(--gosevia-accent, #ff6b5f);
  box-shadow: none;
}

.btn-outline-primary:hover {
  background: var(--gosevia-accent, #ff6b5f);
  color: #fff;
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

/* Badge Styles */
.badge {
  display: inline-flex;
  align-items: center;
  padding: 6px 10px;
  border-radius: 999px;
  font-weight: 700;
  font-size: 13px;
}

.badge.success {
  background: #d1fae5;
  color: #065f46;
}

.badge.warning {
  background: #fef3c7;
  color: #92400e;
}

.badge.danger {
  background: #fee2e2;
  color: #991b1b;
}

.badge.secondary {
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
  .stats-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 640px) {
  .stats-grid {
    grid-template-columns: 1fr;
  }
  
  .main-content {
    padding: 24px 16px;
  }
  
  .card-header {
    flex-direction: column;
    align-items: stretch;
    gap: 16px;
  }
  
  .card-header .btn {
    align-self: flex-start;
  }
}

@media (max-width: 768px) {
  .data-table {
    font-size: 14px;
  }
  
  .data-table th,
  .data-table td {
    padding: 10px 12px;
  }
  
  .stat-value {
    font-size: 32px;
  }
  
  h1 {
    font-size: 24px;
  }
}
</style>
