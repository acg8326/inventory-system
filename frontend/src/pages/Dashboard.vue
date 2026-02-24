<template>
  <div class="dashboard-container">
    <main class="main-content">
      <h1>Dashboard</h1>
      
      <!-- Loading State -->
      <div v-if="loading" class="text-center py-5">
        <div class="spinner-border text-primary" role="status">
          <span class="visually-hidden">Loading dashboard...</span>
        </div>
        <div class="mt-2">Loading dashboard data...</div>
      </div>
      
      <!-- Stats Grid — clickable cards -->
      <div v-else class="stats-grid">
        <router-link to="/inventory?status=low_stock" class="stat-card stat-link">
          <div class="stat-label">Low Stock</div>
          <h2 class="stat-value">{{ stats.lowStock || 0 }}</h2>
          <div class="stat-hint">View items →</div>
        </router-link>
        <router-link to="/inventory?status=out_of_stock" class="stat-card danger stat-link">
          <div class="stat-label">Out of Stock</div>
          <h2 class="stat-value">{{ stats.outOfStock || 0 }}</h2>
          <div class="stat-hint">View items →</div>
        </router-link>
        <router-link to="/invoices?status=overdue" class="stat-card accent stat-link">
          <div class="stat-label">Overdue Invoices</div>
          <h2 class="stat-value">{{ stats.overdueInvoices || 0 }}</h2>
          <div class="stat-hint">View invoices →</div>
        </router-link>
        <router-link to="/clients" class="stat-card stat-link">
          <div class="stat-label">Top Client</div>
          <h2 class="stat-value-text">{{ stats.topClient || 'N/A' }}</h2>
          <div class="stat-hint">{{ stats.totalClients || 0 }} total clients</div>
        </router-link>
      </div>

      <!-- Items Needing Attention -->
      <div class="section-spacing"></div>
      <div class="card">
        <div class="card-header">
          <h2>Items Needing Attention</h2>
          <router-link to="/inventory" class="btn btn-secondary">
            <i class="bi bi-box-seam me-2"></i>
            All Inventory
          </router-link>
        </div>
        <div class="table-container" v-if="attentionInventory.length > 0">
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
              <tr v-for="item in attentionInventory" :key="item.id">
                <td>
                  <strong>{{ item.name }}</strong>
                </td>
                <td>{{ item.category || 'General' }}</td>
                <td>
                  {{ item.qty_on_hand }}
                  <span v-if="item.unit" class="text-muted"> {{ item.unit }}</span>
                </td>
                <td>
                  <span :class="['badge', item.status === 'out_of_stock' ? 'danger' : 'warning']">
                    {{ item.status === 'out_of_stock' ? 'Out of Stock' : 'Low Stock' }}
                  </span>
                </td>
              </tr>
            </tbody>
          </table>
          <div v-if="(stats.outOfStock + stats.lowStock) > attentionInventory.length" class="view-all-bar">
            <router-link to="/inventory?status=needs_attention" class="view-all-link">
              View all {{ stats.outOfStock + stats.lowStock }} items needing attention →
            </router-link>
          </div>
        </div>
        <div v-else class="empty-state">
          <i class="bi bi-check-circle text-success"></i>
          <p class="text-muted">All inventory levels are healthy!</p>
        </div>
      </div>

      <!-- Invoices Needing Action -->
      <div class="section-spacing"></div>
      <div class="card">
        <div class="card-header">
          <h2>Invoices Needing Action</h2>
          <router-link to="/invoices/new" class="btn btn-secondary">
            <i class="bi bi-plus-lg me-2"></i>
            New Invoice
          </router-link>
        </div>
        <div class="table-container" v-if="actionInvoices.length > 0">
          <table class="data-table">
            <thead>
              <tr>
                <th>Client</th>
                <th>Status</th>
                <th>Amount</th>
                <th>Due Date</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="invoice in actionInvoices" :key="invoice.id">
                <td>
                  <strong>{{ invoice.client_name || 'Unknown Client' }}</strong>
                </td>
                <td>
                  <span :class="['badge', getInvoiceStatusClass(invoice.effective_status)]">
                    {{ formatInvoiceStatus(invoice.effective_status) }}
                  </span>
                </td>
                <td class="amount">₱{{ formatPrice(invoice.grand_total) }}</td>
                <td>
                  <span :class="{ 'text-danger fw-bold': invoice.effective_status === 'overdue' }">
                    {{ invoice.due_date ? formatDate(invoice.due_date) : '—' }}
                  </span>
                </td>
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
          <div v-if="stats.overdueInvoices > actionInvoices.filter(i => i.effective_status === 'overdue').length" class="view-all-bar">
            <router-link to="/invoices?status=overdue" class="view-all-link">
              View all {{ stats.overdueInvoices }} overdue invoices →
            </router-link>
          </div>
        </div>
        <div v-else class="empty-state">
          <i class="bi bi-check-circle text-success"></i>
          <p class="text-muted">No invoices need your attention right now!</p>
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
import { ref, onMounted } from 'vue'
import ApiService from '../services/api.js'

export default {
  name: 'Dashboard',
  setup() {
    const loading = ref(true)
    const error = ref(null)
    const stats = ref({})
    const attentionInventory = ref([])
    const actionInvoices = ref([])
    
    async function loadDashboardData() {
      try {
        error.value = null
        const response = await ApiService.getDashboardSummary()
        
        if (response.success) {
          stats.value = response.data.stats
          attentionInventory.value = response.data.attentionInventory || []
          actionInvoices.value = response.data.actionInvoices || []
        }
        
        console.log('Dashboard summary loaded:', {
          stats: stats.value,
          attentionItems: attentionInventory.value.length,
          actionInvoices: actionInvoices.value.length
        })
        
      } catch (err) {
        console.error('Dashboard loading error:', err)
        error.value = err.response?.data?.message || err.message || 'Failed to load dashboard data'
      } finally {
        loading.value = false
      }
    }
    
    function formatInvoiceStatus(status) {
      const statusMap = {
        'draft': 'Draft',
        'final': 'Unpaid',
        'paid': 'Paid',
        'overdue': 'Overdue'
      }
      return statusMap[status] || status
    }
    
    function getInvoiceStatusClass(status) {
      const classMap = {
        'draft': 'secondary',
        'final': 'warning',
        'paid': 'success',
        'overdue': 'danger'
      }
      return classMap[status] || 'secondary'
    }
    
    function formatPrice(price) {
      const numPrice = parseFloat(price)
      return isNaN(numPrice) ? '0.00' : numPrice.toFixed(2)
    }
    
    function formatDate(dateString) {
      if (!dateString) return ''
      return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      })
    }
    
    onMounted(() => {
      loadDashboardData()
    })
    
    return {
      loading,
      error,
      stats,
      attentionInventory,
      actionInvoices,
      loadDashboardData,
      formatInvoiceStatus,
      getInvoiceStatusClass,
      formatPrice,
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

/* Stats Grid — clickable cards */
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
  position: relative;
}

.stat-link {
  text-decoration: none;
  color: #fff;
  cursor: pointer;
  transition: transform 0.2s, box-shadow 0.2s;
}

.stat-link:hover {
  transform: translateY(-3px);
  box-shadow: 0 8px 24px rgba(0,0,0,0.18);
  color: #fff;
  text-decoration: none;
}

.stat-link:hover .stat-hint {
  opacity: 1;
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

.stat-hint {
  font-size: 12px;
  opacity: 0.5;
  margin-top: 8px;
  transition: opacity 0.2s;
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

/* Amount */
.amount {
  color: #059669;
  font-weight: 600;
}

/* Text helpers */
.text-danger {
  color: #dc2626;
}

.fw-bold {
  font-weight: 700;
}

.text-muted {
  color: #6b7280;
  font-size: 0.85em;
}

.text-success {
  color: #059669;
}

/* View all bar */
.view-all-bar {
  padding: 12px 16px;
  text-align: center;
  border-top: 1px solid var(--border-light, #eef2f7);
  background: #fafbfd;
}

.view-all-link {
  color: var(--gosevia-accent, #ff6b5f);
  text-decoration: none;
  font-weight: 600;
  font-size: 14px;
  transition: color 0.2s;
}

.view-all-link:hover {
  color: #ff5a4d;
  text-decoration: underline;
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
