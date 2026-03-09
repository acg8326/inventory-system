<template>
  <div class="dashboard-page">

    <!-- ── Page Header ── -->
    <div class="page-header">
      <div class="header-left">
        <div class="page-eyebrow">Overview</div>
        <h1 class="page-title">{{ greeting }}, {{ firstName }}!</h1>
      </div>
      <div class="header-right">
        <router-link to="/invoices/new" class="action-btn accent">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
            <path d="M7.5 2v11M2 7.5h11" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/>
          </svg>
          New Invoice
        </router-link>
      </div>
    </div>

    <!-- Loading -->
    <div v-if="loading" class="loading-state">
      <div class="loading-spinner"></div>
      <span>Loading dashboard...</span>
    </div>

    <template v-else>

      <!-- ── KPI Strip ── -->
      <div class="kpi-strip">
        <router-link to="/inventory?status=low_stock" class="kpi-card kpi-link">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(245,158,11,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <path d="M9 2L2 14h14L9 2z" stroke="#f59e0b" stroke-width="1.5" stroke-linejoin="round"/>
                <path d="M9 8v3M9 13h.01" stroke="#f59e0b" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-neutral">items</div>
          </div>
          <div class="kpi-value">{{ stats.lowStock || 0 }}</div>
          <div class="kpi-label">Low Stock</div>
        </router-link>

        <router-link to="/inventory?status=out_of_stock" class="kpi-card kpi-link">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(239,68,68,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <rect x="2" y="5" width="14" height="10" rx="2" stroke="#ef4444" stroke-width="1.5"/>
                <path d="M6 9l2 2 4-4" stroke="#ef4444" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round" opacity="0.3"/>
                <line x1="4" y1="4" x2="14" y2="14" stroke="#ef4444" stroke-width="1.5" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend" :class="stats.outOfStock > 0 ? 'trend-down' : 'trend-up'">
              {{ stats.outOfStock > 0 ? 'needs restock' : 'all stocked' }}
            </div>
          </div>
          <div class="kpi-value">{{ stats.outOfStock || 0 }}</div>
          <div class="kpi-label">Out of Stock</div>
        </router-link>

        <router-link to="/invoices?status=overdue" class="kpi-card kpi-link">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(232,103,74,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <rect x="3" y="2" width="12" height="14" rx="2" stroke="#e8674a" stroke-width="1.5"/>
                <path d="M6 6h6M6 9h6M6 12h4" stroke="#e8674a" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend" :class="stats.overdueInvoices > 0 ? 'trend-down' : 'trend-up'">
              {{ stats.overdueInvoices > 0 ? 'overdue' : 'all current' }}
            </div>
          </div>
          <div class="kpi-value">{{ stats.overdueInvoices || 0 }}</div>
          <div class="kpi-label">Overdue Invoices</div>
        </router-link>

        <div v-if="authStore.userRole !== 'staff'" class="kpi-card">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" style="background: rgba(16,185,129,0.1)">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <circle cx="9" cy="9" r="7" stroke="#10b981" stroke-width="1.5"/>
                <path d="M9 5v1.5M9 11.5V13M6.5 8C6.5 7 7.5 6.5 9 6.5s2.5.8 2.5 2-1 2-2.5 2-2.5.8-2.5 2 1 1.5 2.5 1.5 2.5-.5 2.5-1.5" stroke="#10b981" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="kpi-trend trend-neutral">this month</div>
          </div>
          <div class="kpi-value">{{ formatShortCurrency(stats.monthlyRevenue || 0) }}</div>
          <div class="kpi-label">Monthly Revenue</div>
        </div>
      </div>

      <!-- Quick Stats Bar -->
      <div class="quick-stats">
        <div class="quick-stat">
          <span class="quick-label">Total Clients</span>
          <span class="quick-value">{{ stats.totalClients || 0 }}</span>
        </div>
        <div class="quick-divider"></div>
        <div class="quick-stat">
          <span class="quick-label">Top Client</span>
          <span class="quick-value">{{ stats.topClient || 'N/A' }}</span>
        </div>
        <div class="quick-divider"></div>
        <div class="quick-stat">
          <span class="quick-label">Items Tracked</span>
          <span class="quick-value">{{ (stats.lowStock || 0) + (stats.outOfStock || 0) }} need attention</span>
        </div>
      </div>

      <!-- ── Row: Attention + Action ── -->
      <div class="dashboard-row">

        <!-- Items Needing Attention -->
        <div class="dash-card">
          <div class="card-header">
            <div class="card-header-left">
              <div class="card-dot orange"></div>
              <h2>Items Needing Attention</h2>
              <span v-if="attentionInventory.length > 0" class="card-count">{{ stats.outOfStock + stats.lowStock }}</span>
            </div>
            <router-link to="/inventory" class="header-link">
              All {{ inventoryLabel }} →
            </router-link>
          </div>
          <div v-if="attentionInventory.length > 0" class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>{{ businessType === 'service' ? 'Service' : businessType === 'product' ? 'Product' : 'Item' }}</th>
                  <th>Category</th>
                  <th>Stock</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in attentionInventory" :key="item.id" class="clickable-row" @click="$router.push(`/inventory?status=${item.status === 'out_of_stock' ? 'out_of_stock' : 'low_stock'}`)">
                  <td class="name-cell">{{ item.name }}</td>
                  <td class="meta-cell">{{ item.category || 'General' }}</td>
                  <td>
                    <span class="stock-value" :class="{ 'zero': item.qty_on_hand <= 0 }">{{ item.qty_on_hand }}</span>
                    <span v-if="item.unit" class="unit-text">{{ item.unit }}</span>
                  </td>
                  <td>
                    <span class="status-badge" :class="item.status === 'out_of_stock' ? 'badge-danger' : 'badge-warning'">
                      {{ item.status === 'out_of_stock' ? 'Out of Stock' : 'Low Stock' }}
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
            <div v-if="(stats.outOfStock + stats.lowStock) > attentionInventory.length" class="view-all-bar">
              <router-link to="/inventory?status=needs_attention" class="view-all-link">
                View all {{ stats.outOfStock + stats.lowStock }} items →
              </router-link>
            </div>
          </div>
          <div v-else class="empty-state">
            <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
              <circle cx="18" cy="18" r="15" stroke="#10b981" stroke-width="1.5" opacity="0.4"/>
              <path d="M12 18l4 4 8-8" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <p>All {{ inventoryLabel.toLowerCase() }} levels are healthy!</p>
          </div>
        </div>

        <!-- Invoices Needing Action -->
        <div class="dash-card">
          <div class="card-header">
            <div class="card-header-left">
              <div class="card-dot navy"></div>
              <h2>Invoices Needing Action</h2>
              <span v-if="actionInvoices.length > 0" class="card-count">{{ actionInvoices.length }}</span>
            </div>
            <router-link to="/invoices/new" class="header-link accent">
              + New Invoice
            </router-link>
          </div>
          <div v-if="actionInvoices.length > 0" class="table-wrap">
            <table class="data-table">
              <thead>
                <tr>
                  <th>Client</th>
                  <th>Status</th>
                  <th>Amount</th>
                  <th>Due</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="invoice in actionInvoices" :key="invoice.id">
                  <td class="name-cell">{{ invoice.client_name || 'Unknown' }}</td>
                  <td>
                    <span class="status-badge" :class="'badge-' + getInvoiceStatusClass(invoice.effective_status)">
                      {{ formatInvoiceStatus(invoice.effective_status) }}
                    </span>
                  </td>
                  <td class="amount-cell">₱{{ formatPrice(invoice.grand_total) }}</td>
                  <td :class="{ 'overdue-text': invoice.effective_status === 'overdue' }">
                    {{ invoice.due_date ? formatDate(invoice.due_date) : '—' }}
                  </td>
                  <td>
                    <router-link :to="`/invoices/${invoice.id}`" class="view-btn">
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
            <svg width="36" height="36" viewBox="0 0 36 36" fill="none">
              <circle cx="18" cy="18" r="15" stroke="#10b981" stroke-width="1.5" opacity="0.4"/>
              <path d="M12 18l4 4 8-8" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <p>No invoices need your attention!</p>
          </div>
        </div>
      </div>

      <!-- Error -->
      <div v-if="error" class="error-banner">
        <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
          <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/>
          <path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
        </svg>
        {{ error }}
      </div>
    </template>
  </div>
</template>

<script setup>
import { ref, onMounted, computed } from 'vue'
import ApiService from '../services/api.js'
import { useAuthStore } from '../stores/auth.js'
import { useOrganizationStore } from '../stores/organization.js'
const authStore = useAuthStore()
const orgStore = useOrganizationStore()
const businessType = computed(() => orgStore.businessType || 'mixed')
const inventoryLabel = computed(() => businessType.value === 'service' ? 'Services' : businessType.value === 'product' ? 'Products' : 'Inventory')
const loading = ref(true)
const error = ref(null)
const stats = ref({})
const attentionInventory = ref([])
const actionInvoices = ref([])

const firstName = computed(() => {
  const name = authStore.userName || ''
  return name.split(' ').slice(0, 2).join(' ') || 'there'
})

const greeting = computed(() => {
  const h = new Date().getHours()
  if (h < 12) return 'Good morning'
  if (h < 17) return 'Good afternoon'
  return 'Good evening'
})

async function loadDashboardData() {
  try {
    error.value = null
    const response = await ApiService.getDashboardSummary()

    if (response.success) {
      stats.value = response.data.stats
      attentionInventory.value = response.data.attentionInventory || []
      actionInvoices.value = response.data.actionInvoices || []
    }
  } catch (err) {
    console.error('Dashboard loading error:', err)
    error.value = err.response?.data?.message || err.message || 'Failed to load dashboard data'
  } finally {
    loading.value = false
  }
}

function formatInvoiceStatus(status) {
  return { draft: 'Draft', unpaid: 'Unpaid', paid: 'Paid', overdue: 'Overdue' }[status] || status
}

function getInvoiceStatusClass(status) {
  return { draft: 'secondary', unpaid: 'warning', paid: 'success', overdue: 'danger' }[status] || 'secondary'
}

function formatPrice(price) {
  const n = parseFloat(price)
  return isNaN(n) ? '0.00' : n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

function formatDate(dateString) {
  if (!dateString) return ''
  return new Date(dateString).toLocaleDateString('en-US', { year: 'numeric', month: 'short', day: 'numeric' })
}

function formatShortCurrency(v) {
  const n = parseFloat(v) || 0
  if (n >= 1000000) return `₱${(n / 1000000).toFixed(1)}M`
  if (n >= 1000) return `₱${(n / 1000).toFixed(1)}K`
  return `₱${n.toFixed(0)}`
}

onMounted(() => {
  loadDashboardData()
})

</script>

<style scoped>
/* ─── Base ─── */
.dashboard-page {
  padding: 28px 32px 48px;
  background: #f4f6fa;
  min-height: 100vh;
  font-family: 'DM Sans', -apple-system, sans-serif;
}

/* ─── Page Header ─── */
.page-header {
  display: flex;
  align-items: flex-end;
  justify-content: space-between;
  margin-bottom: 24px;
}
.header-left { flex: 1; }

.page-eyebrow {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: #e8674a;
  margin-bottom: 4px;
}

.page-title {
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.5px;
  margin: 0;
}

.header-right {
  display: flex;
  align-items: center;
  gap: 8px;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 9px 16px;
  background: #fff;
  border: 1.5px solid #e5e7eb;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 600;
  color: #374151;
  cursor: pointer;
  transition: all 0.15s;
  text-decoration: none;
  white-space: nowrap;
}
.action-btn:hover { border-color: #9ca3af; background: #f9fafb; }
.action-btn.accent { background: #0f172a; border-color: #0f172a; color: #fff; }
.action-btn.accent:hover { background: #1e293b; border-color: #1e293b; color: #fff; text-decoration: none; }

/* ─── Loading ─── */
.loading-state {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  height: 300px;
  color: #6b7280;
  font-size: 15px;
}
.loading-spinner {
  width: 22px;
  height: 22px;
  border: 2.5px solid #e5e7eb;
  border-top-color: #1e3a8a;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ─── KPI Strip ─── */
.kpi-strip {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 20px;
}

.kpi-card {
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  padding: 18px;
  position: relative;
  transition: box-shadow 0.2s, transform 0.2s;
}

.kpi-link {
  text-decoration: none;
  color: inherit;
  cursor: pointer;
}
.kpi-link:hover {
  box-shadow: 0 6px 24px rgba(15,23,42,0.1);
  transform: translateY(-2px);
  text-decoration: none;
  color: inherit;
}

.kpi-top {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 10px;
}

.kpi-icon-wrap {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.kpi-trend {
  font-size: 11.5px;
  font-weight: 700;
  padding: 3px 8px;
  border-radius: 20px;
}
.kpi-trend.trend-up { background: #dcfce7; color: #166534; }
.kpi-trend.trend-down { background: #fee2e2; color: #991b1b; }
.kpi-trend.trend-neutral { background: #f1f5f9; color: #64748b; }

.kpi-value {
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.8px;
  line-height: 1;
  margin-bottom: 4px;
}

.kpi-label {
  font-size: 13px;
  color: #6b7280;
  font-weight: 500;
}

/* ─── Dashboard Row ─── */
.dashboard-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 14px;
  margin-bottom: 14px;
}

/* ─── Cards ─── */
.dash-card {
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  overflow: hidden;
}

.card-header {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 16px 18px;
  border-bottom: 1px solid #f1f5f9;
}

.card-header-left {
  display: flex;
  align-items: center;
  gap: 10px;
}

.card-dot {
  width: 8px;
  height: 8px;
  border-radius: 50%;
  flex-shrink: 0;
}
.card-dot.navy { background: #1e3a8a; }
.card-dot.orange { background: #e8674a; }

.card-header h2 {
  font-size: 15px;
  font-weight: 700;
  color: #0f172a;
  margin: 0;
}

.card-count {
  font-size: 11px;
  font-weight: 700;
  background: #f1f5f9;
  color: #64748b;
  padding: 2px 8px;
  border-radius: 20px;
}

.header-link {
  font-size: 13px;
  font-weight: 600;
  color: #6b7280;
  text-decoration: none;
  transition: color 0.15s;
}
.header-link:hover { color: #0f172a; }
.header-link.accent { color: #1e3a8a; }
.header-link.accent:hover { color: #1e40af; }

/* ─── Tables ─── */
.table-wrap { overflow-x: auto; }

.data-table { width: 100%; border-collapse: collapse; }

.data-table thead th {
  background: #f8fafc;
  padding: 13px 18px;
  font-size: 13px;
  font-weight: 700;
  color: #374151;
  text-align: left;
  border-bottom: 1px solid #e9edf4;
  text-transform: uppercase;
  letter-spacing: 0.04em;
}

.data-table tbody td {
  padding: 14px 18px;
  font-size: 14px;
  color: #374151;
  border-bottom: 1px solid #f4f6fa;
  transition: background 0.1s;
}
.data-table tbody tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover td { background: #f8fafc; }
.clickable-row { cursor: pointer; }

.name-cell { font-weight: 600; color: #0f172a; }
.meta-cell { color: #6b7280; }
.amount-cell { font-weight: 700; color: #059669; }
.overdue-text { color: #dc2626; font-weight: 700; }

.stock-value { font-weight: 700; color: #0f172a; }
.stock-value.zero { color: #dc2626; }
.unit-text { font-size: 12.5px; color: #9ca3af; margin-left: 2px; }

/* ─── Status Badges ─── */
.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 12px;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 700;
}
.badge-success { background: #dcfce7; color: #166534; }
.badge-warning { background: #fef3c7; color: #92400e; }
.badge-danger { background: #fee2e2; color: #991b1b; }
.badge-secondary { background: #f1f5f9; color: #374151; }

/* ─── View Button ─── */
.view-btn {
  font-size: 13px;
  font-weight: 600;
  color: #1e3a8a;
  text-decoration: none;
  padding: 4px 10px;
  border: 1px solid #bfdbfe;
  border-radius: 6px;
  transition: all 0.15s;
}
.view-btn:hover { background: #eff6ff; color: #1e40af; }

/* ─── View All Bar ─── */
.view-all-bar {
  padding: 12px 16px;
  text-align: center;
  border-top: 1px solid #f1f5f9;
  background: #fafbfd;
}
.view-all-link {
  font-size: 13px;
  font-weight: 600;
  color: #1e3a8a;
  text-decoration: none;
  transition: color 0.15s;
}
.view-all-link:hover { color: #1e40af; text-decoration: underline; }

/* ─── Quick Stats Footer ─── */
.quick-stats {
  display: flex;
  align-items: center;
  gap: 24px;
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  padding: 14px 24px;
}
.quick-stat {
  display: flex;
  align-items: center;
  gap: 8px;
}
.quick-label { font-size: 13px; color: #9ca3af; font-weight: 500; }
.quick-value { font-size: 14px; font-weight: 700; color: #0f172a; }
.quick-divider { width: 1px; height: 20px; background: #e9edf4; }

/* ─── Empty State ─── */
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  gap: 10px;
  padding: 36px 20px;
  text-align: center;
}
.empty-state p { font-size: 13.5px; color: #9ca3af; margin: 0; }

/* ─── Error ─── */
.error-banner {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-left: 3px solid #ef4444;
  color: #dc2626;
  font-size: 14px;
  padding: 12px 16px;
  border-radius: 10px;
  margin-top: 14px;
}

/* ─── Responsive ─── */
@media (max-width: 1100px) {
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .dashboard-row { grid-template-columns: 1fr; }
}

@media (max-width: 768px) {
  .dashboard-page { padding: 20px 16px 40px; }
  .page-header { flex-direction: column; align-items: flex-start; gap: 14px; }
  .header-right { flex-wrap: wrap; }
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .quick-stats { flex-wrap: wrap; gap: 16px; }
  .quick-divider { display: none; }
}

@media (max-width: 480px) {
  .kpi-strip { grid-template-columns: 1fr; }
}
</style>
