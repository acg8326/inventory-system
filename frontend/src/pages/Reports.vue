<template>
  <div class="reports-page">

    <!-- ── Page Header ── -->
    <div class="page-header">
      <div class="header-left">
        <div class="page-eyebrow">Analytics</div>
        <h1 class="page-title">Reports</h1>
      </div>
      <div class="header-right">
        <div class="range-select-wrap">
          <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
            <rect x="1" y="2" width="12" height="11" rx="1.5" stroke="currentColor" stroke-width="1.3"/>
            <path d="M1 5.5h12M4.5 1v3M9.5 1v3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
          </svg>
          <select v-model="dateRange" @change="loadReportsData" class="range-select">
            <option value="30">Last 30 days</option>
            <option value="60">Last 60 days</option>
            <option value="90">Last 90 days</option>
            <option value="365">Last year</option>
          </select>
        </div>
        <button class="action-btn" @click="printReport">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
            <path d="M4 5V2h7v3M4 11H2V6h11v5h-2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="4" y="9" width="7" height="4" rx="1" stroke="currentColor" stroke-width="1.3"/>
          </svg>
          Print
        </button>
        <button v-if="canExportCsv" class="action-btn accent" @click="exportSalesData">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
            <path d="M7.5 1v9M4 7l3.5 3.5L11 7M2 12h11" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          Export CSV
        </button>
        <div v-else class="locked-btn" title="Upgrade to Growth plan">
          <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
            <rect x="3" y="6.5" width="9" height="7" rx="1.5" stroke="currentColor" stroke-width="1.3"/>
            <path d="M5 6.5V4.5a2.5 2.5 0 015 0v2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
          </svg>
          Export CSV
        </div>
      </div>
    </div>

    <!-- ── Upgrade Banner ── -->
    <div v-if="!canAccessEnhancedReports" class="upgrade-banner">
      <div class="upgrade-banner-inner">
        <div class="upgrade-icon">
          <svg width="20" height="20" viewBox="0 0 20 20" fill="none">
            <path d="M10 2l2 5h5l-4 3 1.5 5L10 12l-4.5 3L7 10 3 7h5L10 2z" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/>
          </svg>
        </div>
        <div class="upgrade-text">
          <strong>Unlock Enhanced Reports</strong>
          <span>Upgrade to Growth for Revenue Analytics, Top Products, Customer Insights &amp; CSV export.</span>
        </div>
        <router-link to="/settings" class="upgrade-cta">Upgrade to Growth →</router-link>
      </div>
    </div>

    <!-- ── Loading ── -->
    <div v-if="loading" class="loading-state">
      <div class="loading-spinner"></div>
      <span>Generating reports...</span>
    </div>

    <template v-else>

      <!-- ── KPI Strip ── -->
      <div class="kpi-strip">
        <div class="kpi-card" v-for="kpi in kpiCards" :key="kpi.label">
          <div class="kpi-top">
            <div class="kpi-icon-wrap" :style="{ background: kpi.iconBg }">
              <span v-html="kpi.icon"></span>
            </div>
            <div class="kpi-trend" :class="kpi.trendClass">
              {{ kpi.trend }}
            </div>
          </div>
          <div class="kpi-value">{{ kpi.value }}</div>
          <div class="kpi-label">{{ kpi.label }}</div>
          <!-- Sparkline -->
          <div class="kpi-sparkline">
            <svg :viewBox="`0 0 80 28`" preserveAspectRatio="none" class="sparkline-svg">
              <polyline :points="kpi.sparkPoints" fill="none" :stroke="kpi.sparkColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </div>
        </div>
      </div>

      <!-- ── Row 1: Sales Chart + Revenue KPIs ── -->
      <div class="reports-row">

        <!-- Sales Chart -->
        <div class="chart-card wide">
          <div class="card-header">
            <div class="card-header-left">
              <div class="card-dot navy"></div>
              <h2>Sales Overview</h2>
              <span class="card-period">{{ dateRange }} days</span>
            </div>
            <div class="chart-legend">
              <span class="legend-pill navy">
                <span class="legend-dot"></span> Daily Sales
              </span>
              <span v-if="salesDataPoints.length > 0" class="legend-peak">
                Peak {{ formatCurrency(Math.max(...salesDataPoints.map(p => p.value))) }}
              </span>
            </div>
          </div>

          <div class="chart-body">
            <svg viewBox="0 0 640 200" class="main-chart" preserveAspectRatio="none">
              <defs>
                <linearGradient id="navyGrad" x1="0%" y1="0%" x2="0%" y2="100%">
                  <stop offset="0%" stop-color="#1e3a8a" stop-opacity="0.25"/>
                  <stop offset="100%" stop-color="#1e3a8a" stop-opacity="0"/>
                </linearGradient>
              </defs>
              <!-- Grid -->
              <line v-for="i in 5" :key="'hg'+i" x1="48" :y1="16 + (i-1)*38" x2="630" :y2="16 + (i-1)*38" stroke="#e5e9f0" stroke-width="1" stroke-dasharray="3,4"/>
              <!-- Y labels -->
              <text v-for="(label,i) in salesYAxisLabels" :key="'yl'+i" x="44" :y="20 + i*38" text-anchor="end" font-size="9" fill="#94a3b8">{{ label }}</text>
              <!-- X labels -->
              <text v-for="(label,i) in salesXAxisLabels" :key="'xl'+i" :x="label.x" y="196" text-anchor="middle" font-size="9" fill="#94a3b8">{{ label.text }}</text>
              <!-- Area -->
              <polygon v-if="salesAreaPoints" :points="salesAreaPoints" fill="url(#navyGrad)"/>
              <!-- Line -->
              <polyline fill="none" stroke="#1e3a8a" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" :points="salesChartPoints.daily"/>
              <!-- Dots -->
              <g v-for="(point, i) in salesDataPoints" :key="'dp'+i">
                <circle :cx="point.x" :cy="point.y" r="3.5" fill="#1e3a8a" stroke="#fff" stroke-width="1.5"/>
                <title>{{ point.date }}: {{ formatCurrency(point.value) }}</title>
              </g>
            </svg>
          </div>
        </div>

        <!-- Revenue KPIs -->
        <div class="side-kpis">
          <div class="side-kpi-card" :class="{ locked: !canAccessEnhancedReports }">
            <template v-if="canAccessEnhancedReports">
              <div class="side-kpi-label">Revenue Growth</div>
              <div class="side-kpi-value">
                {{ revenueData.length < 2 ? revenueGrowth : revenueGrowth + '%' }}
              </div>
              <div class="side-kpi-sub">{{ revenueData.length }} month(s) of data</div>
              <div class="side-kpi-bar">
                <div class="side-kpi-bar-fill" :style="{ width: Math.min(Math.abs(parseFloat(revenueGrowth)) * 5, 100) + '%' }"></div>
              </div>
            </template>
            <div v-else class="side-kpi-locked">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <rect x="3" y="8" width="12" height="9" rx="2" stroke="currentColor" stroke-width="1.4"/>
                <path d="M6 8V6a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
              <span>Revenue Growth</span>
              <router-link to="/settings" class="mini-upgrade">Upgrade</router-link>
            </div>
          </div>

          <div class="side-kpi-card" :class="{ locked: !canAccessEnhancedReports }">
            <template v-if="canAccessEnhancedReports">
              <div class="side-kpi-label">Inventory Turnover</div>
              <div class="side-kpi-value">{{ inventoryTurnover }}x</div>
              <div class="side-kpi-sub">{{ inventoryStatus.length }} items tracked</div>
              <div class="side-kpi-bar">
                <div class="side-kpi-bar-fill orange" style="width: 60%"></div>
              </div>
            </template>
            <div v-else class="side-kpi-locked">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none">
                <rect x="3" y="8" width="12" height="9" rx="2" stroke="currentColor" stroke-width="1.4"/>
                <path d="M6 8V6a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
              </svg>
              <span>Inventory Turnover</span>
              <router-link to="/settings" class="mini-upgrade">Upgrade</router-link>
            </div>
          </div>

          <div class="side-kpi-card alert-card" v-if="lowStockAlert.length > 0">
            <div class="side-kpi-label">Low Stock Alert</div>
            <div class="side-kpi-value orange">{{ lowStockAlert.length }}</div>
            <div class="side-kpi-sub">items below reorder level</div>
            <div class="alert-pills">
              <span v-for="item in lowStockAlert.slice(0,3)" :key="item.id" class="alert-pill">{{ item.name }}</span>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Row 2: Inventory Chart + Customer Reports ── -->
      <div class="reports-row">

        <!-- Inventory Chart -->
        <div class="chart-card">
          <div class="card-header">
            <div class="card-header-left">
              <div class="card-dot orange"></div>
              <h2>Inventory Stock Levels</h2>
            </div>
            <div class="chart-legend">
              <span class="legend-pill low"><span class="legend-dot red"></span> Low Stock</span>
              <span class="legend-pill normal"><span class="legend-dot navy"></span> Normal</span>
            </div>
          </div>
          <div class="chart-body">
            <svg viewBox="0 0 560 190" class="main-chart" preserveAspectRatio="none">
              <!-- Grid -->
              <line v-for="i in 4" :key="'ig'+i" x1="52" :y1="18+(i-1)*42" x2="550" :y2="18+(i-1)*42" stroke="#e5e9f0" stroke-width="1" stroke-dasharray="3,4"/>
              <!-- Y labels -->
              <text v-for="(label,i) in inventoryYAxisLabels" :key="'iy'+i" x="48" :y="22+i*42" text-anchor="end" font-size="9" fill="#94a3b8">{{ label }}</text>
              <!-- Bars -->
              <g v-for="(bar, i) in inventoryBars" :key="'bar'+i">
                <rect :x="bar.x" :y="bar.y" :width="bar.width" :height="bar.height" :fill="bar.fill" rx="4"/>
                <text :x="bar.x + bar.width/2" :y="bar.y - 5" text-anchor="middle" font-size="9" font-weight="600" :fill="bar.fill">{{ bar.qty }}</text>
                <line v-if="bar.reorderY" :x1="bar.x-2" :y1="bar.reorderY" :x2="bar.x+bar.width+2" :y2="bar.reorderY" stroke="#e8674a" stroke-width="1.5" stroke-dasharray="3,2"/>
                <title>{{ bar.name }}: {{ bar.qty }} units</title>
              </g>
              <!-- X labels -->
              <text v-for="(label,i) in inventoryLabels" :key="'ilb'+i" :x="label.x" :y="label.y" text-anchor="middle" font-size="9" fill="#374151">{{ label.text }}</text>
            </svg>
          </div>
        </div>

        <!-- Customer Reports -->
        <div class="chart-card" :class="{ 'is-locked': !canAccessEnhancedReports }">
          <div class="card-header">
            <div class="card-header-left">
              <div class="card-dot teal"></div>
              <h2>Top Customers</h2>
              <span v-if="!canAccessEnhancedReports" class="plan-badge">Growth</span>
            </div>
          </div>
          <template v-if="canAccessEnhancedReports">
            <div v-if="topCustomers.length > 0" class="customers-list">
              <div v-for="(c, i) in topCustomers.slice(0,5)" :key="c.client_id" class="customer-row">
                <div class="customer-rank">{{ i + 1 }}</div>
                <div class="customer-info">
                  <div class="customer-name">{{ c.client_name }}</div>
                  <div class="customer-meta">{{ c.invoice_count }} invoices</div>
                </div>
                <div class="customer-revenue">{{ formatCurrency(c.total_revenue) }}</div>
                <div class="customer-bar-wrap">
                  <div class="customer-bar" :style="{ width: (c.total_revenue / topCustomers[0].total_revenue * 100) + '%' }"></div>
                </div>
              </div>
            </div>
            <div v-else class="empty-state">
              <svg width="36" height="36" viewBox="0 0 36 36" fill="none"><circle cx="18" cy="18" r="16" stroke="#e5e7eb" stroke-width="1.5"/><path d="M18 14a4 4 0 100 8 4 4 0 000-8zM10 28c0-5 3.6-8 8-8s8 3 8 8" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round"/></svg>
              <p>No paid invoice data yet</p>
            </div>
          </template>
          <div v-else class="locked-overlay-card">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
              <rect x="5" y="12" width="18" height="13" rx="2.5" stroke="#9ca3af" stroke-width="1.5"/>
              <path d="M9 12V9a5 5 0 0110 0v3" stroke="#9ca3af" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
            <p>Upgrade to Growth to see top customer insights</p>
            <router-link to="/settings" class="upgrade-cta-sm">Upgrade Plan →</router-link>
          </div>
        </div>
      </div>

      <!-- ── Row 3: Top Products + Customer Insights ── -->
      <div class="reports-row">

        <!-- Top Products -->
        <div class="chart-card" :class="{ 'is-locked': !canAccessEnhancedReports }">
          <div class="card-header">
            <div class="card-header-left">
              <div class="card-dot gold"></div>
              <h2>Top Products</h2>
              <span v-if="!canAccessEnhancedReports" class="plan-badge">Growth</span>
            </div>
          </div>
          <template v-if="canAccessEnhancedReports">
            <div v-if="topProducts.length > 0" class="products-list">
              <div v-for="(p, i) in topProducts.slice(0,6)" :key="p.product_id" class="product-row">
                <div class="product-rank" :class="getRankClass(i)">{{ i + 1 }}</div>
                <div class="product-info">
                  <div class="product-name">{{ p.product_name }}</div>
                  <div class="product-meta">{{ p.total_sold }} units sold</div>
                </div>
                <div class="product-revenue">{{ formatCurrency(p.total_revenue) }}</div>
              </div>
            </div>
            <div v-else class="empty-state">
              <svg width="36" height="36" viewBox="0 0 36 36" fill="none"><rect x="6" y="8" width="24" height="20" rx="3" stroke="#e5e7eb" stroke-width="1.5"/><path d="M12 16h12M12 21h8" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round"/></svg>
              <p>No product sales data yet</p>
            </div>
          </template>
          <div v-else class="locked-overlay-card">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
              <rect x="5" y="12" width="18" height="13" rx="2.5" stroke="#9ca3af" stroke-width="1.5"/>
              <path d="M9 12V9a5 5 0 0110 0v3" stroke="#9ca3af" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
            <p>Upgrade to Growth to see top performing products</p>
            <router-link to="/settings" class="upgrade-cta-sm">Upgrade Plan →</router-link>
          </div>
        </div>

        <!-- Customer Insights -->
        <div class="chart-card" :class="{ 'is-locked': !canAccessEnhancedReports }">
          <div class="card-header">
            <div class="card-header-left">
              <div class="card-dot purple"></div>
              <h2>Customer Insights</h2>
              <span v-if="!canAccessEnhancedReports" class="plan-badge">Growth</span>
            </div>
          </div>
          <template v-if="canAccessEnhancedReports">
            <div v-if="customerInsights.length > 0" class="insights-list">
              <div v-for="c in customerInsights.slice(0,5)" :key="c.client_id" class="insight-row">
                <div class="insight-avatar">{{ c.client_name?.charAt(0) }}</div>
                <div class="insight-info">
                  <div class="insight-name">{{ c.client_name }}</div>
                  <div class="insight-email">{{ c.email }}</div>
                </div>
                <div class="insight-right">
                  <span class="segment-badge" :class="'seg-' + (c.segment || c.customer_segment)">
                    {{ formatSegment(c.segment || c.customer_segment) }}
                  </span>
                  <div class="insight-spent">{{ formatCurrency(c.total_spent) }}</div>
                </div>
              </div>
            </div>
            <div v-else class="empty-state">
              <svg width="36" height="36" viewBox="0 0 36 36" fill="none"><circle cx="18" cy="14" r="6" stroke="#e5e7eb" stroke-width="1.5"/><path d="M8 30c0-6 4.5-10 10-10s10 4 10 10" stroke="#d1d5db" stroke-width="1.5" stroke-linecap="round"/></svg>
              <p>No customer insights yet</p>
            </div>
          </template>
          <div v-else class="locked-overlay-card">
            <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
              <rect x="5" y="12" width="18" height="13" rx="2.5" stroke="#9ca3af" stroke-width="1.5"/>
              <path d="M9 12V9a5 5 0 0110 0v3" stroke="#9ca3af" stroke-width="1.5" stroke-linecap="round"/>
            </svg>
            <p>Upgrade to Growth for customer segmentation</p>
            <router-link to="/settings" class="upgrade-cta-sm">Upgrade Plan →</router-link>
          </div>
        </div>
      </div>

      <!-- ── Detailed Sales Summary ── -->
      <div class="table-card" :class="{ 'is-locked': !canAccessEnhancedReports }">
        <div class="card-header">
          <div class="card-header-left">
            <div class="card-dot navy"></div>
            <h2>Detailed Sales Summary</h2>
            <span v-if="!canAccessEnhancedReports" class="plan-badge">Growth</span>
          </div>
          <button v-if="canAccessEnhancedReports" class="action-btn accent" @click="exportSalesData">
            <svg width="13" height="13" viewBox="0 0 13 13" fill="none">
              <path d="M6.5 1v8M3.5 6l3 3 3-3M1 11h11" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Export
          </button>
        </div>
        <template v-if="canAccessEnhancedReports">
          <div v-if="salesSummary.length > 0" class="table-wrap">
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
                  <td class="date-cell">{{ formatDate(day.date) }}</td>
                  <td class="amount-cell">{{ formatCurrency(day.total) }}</td>
                  <td>{{ day.invoice_count || 0 }}</td>
                  <td>{{ formatCurrency(day.avg_invoice || 0) }}</td>
                  <td>
                    <span class="growth-badge" :class="day.growth_class">
                      {{ parseFloat(day.growth) >= 0 ? '+' : '' }}{{ day.growth }}%
                    </span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
          <div v-else class="empty-state">
            <svg width="36" height="36" viewBox="0 0 36 36" fill="none"><path d="M6 30V12l12-6 12 6v18H6z" stroke="#e5e7eb" stroke-width="1.5"/><path d="M14 30v-8h8v8" stroke="#d1d5db" stroke-width="1.5"/></svg>
            <p>No sales data for selected period</p>
          </div>
        </template>
        <div v-else class="locked-overlay-card tall">
          <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
            <rect x="5" y="12" width="18" height="13" rx="2.5" stroke="#9ca3af" stroke-width="1.5"/>
            <path d="M9 12V9a5 5 0 0110 0v3" stroke="#9ca3af" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          <p>Upgrade to Growth for detailed sales analytics</p>
          <router-link to="/settings" class="upgrade-cta-sm">Upgrade Plan →</router-link>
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
import { ref, onMounted, computed, watch } from 'vue'
import ApiService from '../services/api.js'
import { formatCurrency, formatDate } from '../utils/formatters.js'
import { useOrganizationStore } from '../stores/organization.js'
import { REPORT_CATEGORIES, getReportsWithAccess } from '../utils/plans.js'
const orgStore = useOrganizationStore()

const loading = ref(true)
const error = ref(null)
const dateRange = ref(30)

const salesSummary = ref([])
const inventoryStatus = ref([])
const revenueData = ref([])
const topCustomers = ref([])
const lowStockAlert = ref([])
const topProducts = ref([])
const customerInsights = ref([])

const salesChartPoints = ref({ daily: '' })
const salesDataPoints = ref([])
const salesAreaPoints = ref('')
const salesYAxisLabels = ref([])
const salesXAxisLabels = ref([])
const inventoryBars = ref([])
const inventoryLabels = ref([])
const inventoryYAxisLabels = ref([])

const canExportCsv = computed(() => orgStore.canExportCsv)
const canAccessEnhancedReports = computed(() => orgStore.canUseEnhancedReports)

// ── KPI Cards ──
const kpiCards = computed(() => {
  const totalSales = salesSummary.value.reduce((s, d) => s + d.total, 0)
  const totalInvoices = salesSummary.value.reduce((s, d) => s + (d.invoice_count || 0), 0)
  const avgInvoice = totalInvoices > 0 ? totalSales / totalInvoices : 0
  const lowStockCount = lowStockAlert.value.length

  const makeSparkline = (data, maxVal) => {
    if (!data.length) return { points: '' }
    const w = 80, h = 24, pad = 2
    const max = maxVal || Math.max(...data)
    const step = (w - pad * 2) / Math.max(data.length - 1, 1)
    const pts = data.map((v, i) => {
      const x = pad + i * step
      const y = h - pad - ((v / (max || 1)) * (h - pad * 2))
      return `${x},${y}`
    }).join(' ')
    return { points: pts }
  }

  const salesVals = salesSummary.value.slice(-12).map(d => d.total)
  const invVals = inventoryStatus.value.slice(0, 12).map(d => d.qty_on_hand || 0)
  const salesSpark = makeSparkline(salesVals)
  const invSpark = makeSparkline(invVals)

  // growth vs previous period
  const half = Math.floor(salesSummary.value.length / 2)
  const recent = salesSummary.value.slice(half).reduce((s, d) => s + d.total, 0)
  const prev = salesSummary.value.slice(0, half).reduce((s, d) => s + d.total, 0)
  const growthPct = prev > 0 ? (((recent - prev) / prev) * 100).toFixed(1) : '0.0'
  const growthUp = parseFloat(growthPct) >= 0

  return [
    {
      label: 'Total Revenue',
      value: formatShortCurrency(totalSales),
      trend: `${growthUp ? '+' : ''}${growthPct}%`,
      trendUp: growthUp,
      trendClass: growthUp ? 'trend-up' : 'trend-down',
      iconBg: 'rgba(30,58,138,0.08)',
      icon: '<svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M3 13L7 8l3 3 5-6" stroke="#1e3a8a" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>',
      sparkPoints: salesSpark.points,
      sparkColor: '#1e3a8a'
    },
    {
      label: 'Total Invoices',
      value: totalInvoices.toString(),
      trend: `${dateRange.value}d`,
      trendUp: true,
      trendClass: 'trend-neutral',
      iconBg: 'rgba(232,103,74,0.08)',
      icon: '<svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="3" y="2" width="12" height="14" rx="2" stroke="#e8674a" stroke-width="1.5"/><path d="M6 6h6M6 9h6M6 12h4" stroke="#e8674a" stroke-width="1.3" stroke-linecap="round"/></svg>',
      sparkPoints: salesSpark.points,
      sparkColor: '#e8674a'
    },
    {
      label: 'Avg. Invoice Value',
      value: formatShortCurrency(avgInvoice),
      trend: 'per invoice',
      trendUp: true,
      trendClass: 'trend-neutral',
      iconBg: 'rgba(16,185,129,0.08)',
      icon: '<svg width="18" height="18" viewBox="0 0 18 18" fill="none"><circle cx="9" cy="9" r="7" stroke="#10b981" stroke-width="1.5"/><path d="M9 5v1.5M9 11.5V13M6.5 8C6.5 7 7.5 6.5 9 6.5s2.5.8 2.5 2-1 2-2.5 2-2.5.8-2.5 2 1 1.5 2.5 1.5 2.5-.5 2.5-1.5" stroke="#10b981" stroke-width="1.3" stroke-linecap="round"/></svg>',
      sparkPoints: salesSpark.points,
      sparkColor: '#10b981'
    },
    {
      label: 'Low Stock Items',
      value: lowStockCount.toString(),
      trend: lowStockCount > 0 ? 'needs attention' : 'all good',
      trendUp: lowStockCount === 0,
      trendClass: lowStockCount > 0 ? 'trend-down' : 'trend-up',
      iconBg: lowStockCount > 0 ? 'rgba(239,68,68,0.08)' : 'rgba(16,185,129,0.08)',
      icon: `<svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M9 2L2 14h14L9 2z" stroke="${lowStockCount > 0 ? '#ef4444' : '#10b981'}" stroke-width="1.5" stroke-linejoin="round"/><path d="M9 8v3M9 13h.01" stroke="${lowStockCount > 0 ? '#ef4444' : '#10b981'}" stroke-width="1.4" stroke-linecap="round"/></svg>`,
      sparkPoints: invSpark.points,
      sparkColor: lowStockCount > 0 ? '#ef4444' : '#10b981'
    }
  ]
})

const revenueGrowth = computed(() => {
  if (revenueData.value.length < 2) {
    const cur = revenueData.value[0]?.revenue || 0
    return cur > 0 ? `₱${formatShortCurrency(cur)}` : 'N/A'
  }
  // Data is sorted chronologically (ASC) — skip current incomplete month
  const sorted = [...revenueData.value].sort((a, b) => (a.month || '').localeCompare(b.month || ''))
  const currentMonth = new Date().toISOString().slice(0, 7) // e.g. "2026-03"
  const completedMonths = sorted.filter(m => m.month !== currentMonth)
  if (completedMonths.length < 2) {
    // Not enough complete months — show last complete month revenue instead
    const last = completedMonths[completedMonths.length - 1]?.revenue || 0
    return last > 0 ? `₱${(last / 1000).toFixed(0)}K` : 'N/A'
  }
  const cur = completedMonths[completedMonths.length - 1]?.revenue || 0
  const prev = completedMonths[completedMonths.length - 2]?.revenue || 0
  if (prev === 0) return cur > 0 ? '+∞' : 'N/A'
  const g = ((cur - prev) / prev) * 100
  return g >= 0 ? `+${g.toFixed(1)}` : g.toFixed(1)
})

const inventoryTurnover = computed(() => {
  const totalRevenue = revenueData.value.reduce((s, m) => s + (m.revenue || 0), 0)
  const months = revenueData.value.length || 1
  const annualized = (totalRevenue / months) * 12
  const invValue = inventoryStatus.value.reduce((s, item) => {
    const price = item.unit_price || item.catalog_price || 0
    return s + (item.qty_on_hand || 0) * price
  }, 0)
  if (invValue === 0) return 'N/A'
  return (annualized / invValue).toFixed(1)
})

async function loadReportsData() {
  try {
    loading.value = true
    error.value = null

    const basePromises = [
      ApiService.getSalesSummary({ days: dateRange.value }).catch(() => ({ data: [] })),
      ApiService.getInventoryStatus().catch(() => ({ data: [] })),
      ApiService.getRevenueSummary({ months: Math.ceil(dateRange.value / 30) + 2 }).catch(() => ({ data: [] })),
      ApiService.getLowStockAlert().catch(() => ({ data: [] }))
    ]

    const enhancedPromises = canAccessEnhancedReports.value ? [
      ApiService.getTopProducts({ days: dateRange.value, limit: 10 }).catch(() => ({ data: [] })),
      ApiService.getCustomerInsights({ days: 365, limit: 15 }).catch(() => ({ data: [] })),
      ApiService.getTopClients({ days: dateRange.value, limit: 5 }).catch(() => [])
    ] : [Promise.resolve([]), Promise.resolve([]), Promise.resolve([])]

    const [salesR, inventoryR, revenueR, lowStockR, topProdR, custInsR, topCliR] =
      await Promise.all([...basePromises, ...enhancedPromises])

    salesSummary.value = processSalesData(salesR.data || salesR || [])
    inventoryStatus.value = inventoryR.data || inventoryR || []
    revenueData.value = (revenueR.data || revenueR || []).map(m => ({
      ...m, revenue: parseFloat(m.revenue) || 0
    })).sort((a, b) => (a.month || '').localeCompare(b.month || ''))
    lowStockAlert.value = lowStockR.data || lowStockR || []

    if (canAccessEnhancedReports.value) {
      topProducts.value = topProdR.data || topProdR || []
      customerInsights.value = custInsR.data || custInsR || []
      topCustomers.value = Array.isArray(topCliR) ? topCliR : (topCliR.data || [])
    }

    generateSalesChartData()
    generateInventoryChartData()
  } catch (err) {
    error.value = err.message || 'Failed to load reports'
  } finally {
    loading.value = false
  }
}

function processSalesData(data) {
  // Sort chronologically oldest → newest before processing
  const sorted = [...data].sort((a, b) => {
    const dateA = new Date(a.d || a.date)
    const dateB = new Date(b.d || b.date)
    return dateA - dateB
  })
  return sorted.map((day, i, arr) => {
    const total = parseFloat(day.total) || 0
    const count = parseInt(day.invoice_count) || 0
    let growth = 0, growthClass = 'neutral'
    if (i > 0) {
      const prev = parseFloat(arr[i - 1].total) || 0
      if (prev > 0) {
        growth = ((total - prev) / prev) * 100
        growthClass = growth > 0 ? 'positive' : growth < 0 ? 'negative' : 'neutral'
      }
    }
    return { ...day, date: day.d || day.date, total, invoice_count: count, avg_invoice: count ? total / count : 0, growth: growth.toFixed(1), growth_class: growthClass }
  })
}

function generateSalesChartData() {
  if (!salesSummary.value.length) {
    salesChartPoints.value = { daily: '' }; salesDataPoints.value = []
    salesAreaPoints.value = ''; salesYAxisLabels.value = []; salesXAxisLabels.value = []
    return
  }
  const W = 640, H = 200, padL = 50, padB = 20, padT = 16
  const areaH = H - padT - padB
  const max = Math.max(...salesSummary.value.map(d => d.total)) || 1
  const stepX = (W - padL - 10) / Math.max(salesSummary.value.length - 1, 1)

  salesYAxisLabels.value = Array.from({ length: 5 }, (_, i) => formatShortCurrency(max - (max / 4) * i))

  // Show ~7 evenly spaced day labels e.g. "Feb 1", "Feb 8", "Feb 15"
  const totalPoints = salesSummary.value.length
  const labelCount = Math.min(7, totalPoints)
  const labelInterval = Math.max(1, Math.floor(totalPoints / (labelCount - 1)))
  salesXAxisLabels.value = salesSummary.value
    .map((d, i) => {
      const isFirst = i === 0
      const isLast = i === totalPoints - 1
      const isInterval = i % labelInterval === 0
      if (isFirst || isLast || isInterval) {
        return {
          x: padL + i * stepX,
          text: formatShortDate(d.date)
        }
      }
      return null
    })
    .filter(Boolean)
    // deduplicate by x position (keep first occurrence)
    .filter((item, idx, arr) => arr.findIndex(a => Math.abs(a.x - item.x) < 2) === idx)

  const pts = salesSummary.value.map((d, i) => {
    const x = padL + i * stepX
    const y = padT + (1 - d.total / max) * areaH
    return `${x},${y}`
  }).join(' ')

  salesChartPoints.value = { daily: pts }

  const firstX = padL, lastX = padL + (salesSummary.value.length - 1) * stepX, botY = padT + areaH
  salesAreaPoints.value = `${firstX},${botY} ${pts} ${lastX},${botY}`

  salesDataPoints.value = salesSummary.value.map((d, i) => ({
    x: padL + i * stepX, y: padT + (1 - d.total / max) * areaH, value: d.total, date: d.date
  }))
}

function generateInventoryChartData() {
  if (!inventoryStatus.value.length) {
    inventoryBars.value = []; inventoryLabels.value = []; inventoryYAxisLabels.value = []; return
  }
  const W = 560, H = 190, padL = 54, padT = 18, padB = 30
  const items = inventoryStatus.value.slice(0, 8)
  const maxQ = Math.max(...items.map(d => d.qty_on_hand), 1)
  const areaH = H - padT - padB
  const stepX = (W - padL - 10) / items.length

  inventoryYAxisLabels.value = Array.from({ length: 4 }, (_, i) => Math.round(maxQ - (maxQ / 3) * i).toString())

  const bw = Math.min(40, stepX * 0.55)
  inventoryBars.value = items.map((item, i) => {
    const x = padL + i * stepX + (stepX - bw) / 2
    const h = Math.max(4, (item.qty_on_hand / maxQ) * areaH)
    const y = padT + areaH - h
    const low = item.qty_on_hand <= (item.reorder_level || 10)
    const rl = item.reorder_level || 10
    const ry = rl <= maxQ ? padT + areaH - (rl / maxQ * areaH) : null
    return { x, y, width: bw, height: h, fill: low ? '#ef4444' : '#1e3a8a', qty: item.qty_on_hand, name: item.name, reorderLevel: rl, reorderY: ry }
  })

  inventoryLabels.value = items.map((item, i) => ({
    x: padL + i * stepX + stepX / 2, y: H - 8,
    text: item.name.length > 7 ? item.name.substring(0, 7) + '…' : item.name
  }))
}

function formatShortCurrency(v) {
  if (v >= 1000000) return `₱${(v / 1000000).toFixed(1)}M`
  if (v >= 1000) return `₱${(v / 1000).toFixed(0)}K`
  return `₱${(v || 0).toFixed(0)}`
}
function formatShortDate(d) {
  return new Date(d).toLocaleDateString('en-US', { month: 'short', day: 'numeric' })
}
function formatMonthLabel(d) {
  return new Date(d).toLocaleDateString('en-US', { month: 'short' })
}
function getRankClass(i) {
  return ['rank-gold', 'rank-silver', 'rank-bronze'][i] || ''
}
function formatSegment(s) {
  return { vip: '🌟 VIP', high_value: '💎 High Value', regular: '👤 Regular', occasional: '📅 Occasional', new: '🆕 New', no_orders: '⏳ No Orders' }[s] || s
}
function printReport() { window.print() }
function exportSalesData() {
  const rows = [['Date','Total Sales','Invoices','Avg Invoice','Growth'], ...salesSummary.value.map(d => [d.date, d.total, d.invoice_count, d.avg_invoice.toFixed(2), d.growth + '%'])]
  const blob = new Blob([rows.map(r => r.join(',')).join('\n')], { type: 'text/csv' })
  const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(blob), download: `sales-${dateRange.value}d.csv` })
  a.click(); URL.revokeObjectURL(a.href)
}

watch(dateRange, loadReportsData)
onMounted(async () => {
  await orgStore.loadPlanData()
  loadReportsData()
})

</script>

<style scoped>
/* ─── Base ─── */
.reports-page {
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

.range-select-wrap {
  display: flex;
  align-items: center;
  gap: 8px;
  background: #fff;
  border: 1.5px solid #e5e7eb;
  border-radius: 10px;
  padding: 0 12px;
  color: #6b7280;
}

.range-select {
  border: none;
  outline: none;
  background: transparent;
  font-size: 13.5px;
  font-weight: 600;
  color: #111827;
  padding: 9px 0;
  cursor: pointer;
}

.action-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 9px 14px;
  background: #fff;
  border: 1.5px solid #e5e7eb;
  border-radius: 10px;
  font-size: 13.5px;
  font-weight: 600;
  color: #374151;
  cursor: pointer;
  transition: all 0.15s;
  white-space: nowrap;
}
.action-btn:hover { border-color: #9ca3af; background: #f9fafb; }
.action-btn.accent { background: #0f172a; border-color: #0f172a; color: #fff; }
.action-btn.accent:hover { background: #1e293b; border-color: #1e293b; }

.locked-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 9px 14px;
  background: #f9fafb;
  border: 1.5px dashed #d1d5db;
  border-radius: 10px;
  font-size: 13.5px;
  color: #9ca3af;
  cursor: not-allowed;
}

/* ─── Upgrade Banner ─── */
.upgrade-banner {
  margin-bottom: 20px;
}
.upgrade-banner-inner {
  display: flex;
  align-items: center;
  gap: 14px;
  background: linear-gradient(135deg, #eff6ff 0%, #eef2ff 100%);
  border: 1px solid #bfdbfe;
  border-left: 3px solid #1e3a8a;
  border-radius: 12px;
  padding: 14px 18px;
}
.upgrade-icon {
  width: 36px; height: 36px; border-radius: 10px;
  background: rgba(30,58,138,0.1);
  display: flex; align-items: center; justify-content: center;
  color: #1e3a8a; flex-shrink: 0;
}
.upgrade-text { flex: 1; }
.upgrade-text strong { display: block; font-size: 14px; color: #1e3a8a; margin-bottom: 2px; }
.upgrade-text span { font-size: 13px; color: #3730a3; }
.upgrade-cta {
  background: #1e3a8a; color: #fff; border: none; border-radius: 8px;
  padding: 8px 16px; font-size: 13px; font-weight: 600; cursor: pointer;
  text-decoration: none; white-space: nowrap; transition: background 0.15s;
}
.upgrade-cta:hover { background: #1e40af; color: #fff; }

/* ─── Loading ─── */
.loading-state {
  display: flex; align-items: center; justify-content: center;
  gap: 12px; height: 300px; color: #6b7280; font-size: 15px;
}
.loading-spinner {
  width: 22px; height: 22px;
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
  margin-bottom: 18px;
}

.kpi-card {
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  padding: 18px 18px 0;
  position: relative;
  overflow: hidden;
  transition: box-shadow 0.2s;
}
.kpi-card:hover { box-shadow: 0 4px 20px rgba(15,23,42,0.08); }

.kpi-top {
  display: flex; align-items: flex-start; justify-content: space-between; margin-bottom: 10px;
}

.kpi-icon-wrap {
  width: 36px; height: 36px; border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
}

.kpi-trend {
  display: flex; align-items: center; gap: 4px;
  font-size: 11.5px; font-weight: 700;
  padding: 3px 8px; border-radius: 20px;
}
.kpi-trend.trend-up { background: #dcfce7; color: #166534; }
.kpi-trend.trend-down { background: #fee2e2; color: #991b1b; }
.kpi-trend.trend-neutral { background: #f1f5f9; color: #64748b; }

.kpi-value {
  font-size: 28px; font-weight: 800; color: #0f172a;
  letter-spacing: -0.8px; line-height: 1; margin-bottom: 4px;
}

.kpi-label {
  font-size: 13px; color: #6b7280; font-weight: 500; margin-bottom: 10px;
}

.kpi-sparkline {
  height: 40px; margin: 0 -18px;
}
.sparkline-svg {
  width: 100%; height: 100%; display: block;
}

/* ─── Reports Rows ─── */
.reports-row {
  display: grid;
  grid-template-columns: 1.6fr 1fr;
  gap: 14px;
  margin-bottom: 14px;
}

/* ─── Chart Cards ─── */
.chart-card {
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  padding: 18px;
  position: relative;
  overflow: hidden;
}

.chart-card.wide {
  grid-column: span 1;
}

.chart-card.is-locked {
  min-height: 260px;
}

.table-card {
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  overflow: hidden;
  margin-bottom: 14px;
}

/* Card Header */
.card-header {
  display: flex; align-items: center; justify-content: space-between;
  margin-bottom: 16px; padding-bottom: 14px;
  border-bottom: 1px solid #f1f5f9;
}

.table-card .card-header { padding: 16px 20px; margin-bottom: 0; }

.card-header-left {
  display: flex; align-items: center; gap: 10px;
}

.card-dot {
  width: 8px; height: 8px; border-radius: 50%; flex-shrink: 0;
}
.card-dot.navy { background: #1e3a8a; }
.card-dot.orange { background: #e8674a; }
.card-dot.teal { background: #0d9488; }
.card-dot.gold { background: #d97706; }
.card-dot.purple { background: #7c3aed; }

.card-header h2 {
  font-size: 15px; font-weight: 700; color: #0f172a; margin: 0;
}

.card-period {
  font-size: 11.5px; color: #9ca3af; font-weight: 500;
  background: #f1f5f9; padding: 2px 8px; border-radius: 20px;
}

.plan-badge {
  font-size: 10.5px; font-weight: 700; color: #92400e;
  background: #fef3c7; padding: 2px 8px; border-radius: 20px;
  text-transform: uppercase; letter-spacing: 0.04em;
}

/* Chart Legend */
.chart-legend {
  display: flex; align-items: center; gap: 12px;
}
.legend-pill {
  display: flex; align-items: center; gap: 5px;
  font-size: 12px; color: #6b7280; font-weight: 500;
}
.legend-dot {
  width: 8px; height: 8px; border-radius: 50%;
}
.legend-pill.navy .legend-dot { background: #1e3a8a; }
.legend-pill.low .legend-dot { background: #ef4444; }
.legend-pill.normal .legend-dot { background: #1e3a8a; }
.legend-dot.red { background: #ef4444; }
.legend-dot.navy { background: #1e3a8a; }
.legend-peak {
  font-size: 12px; color: #9ca3af;
  padding-left: 12px; border-left: 1px solid #e5e7eb;
}

/* Chart Body */
.chart-body { width: 100%; }
.main-chart { width: 100%; height: auto; display: block; }

/* Side KPIs */
.side-kpis {
  display: flex; flex-direction: column; gap: 14px;
}

.side-kpi-card {
  background: #fff; border: 1px solid #e9edf4; border-radius: 14px; padding: 16px 18px;
  flex: 1; position: relative; overflow: hidden;
}

.side-kpi-label { font-size: 12px; color: #6b7280; font-weight: 500; margin-bottom: 4px; }
.side-kpi-value { font-size: 28px; font-weight: 800; color: #0f172a; letter-spacing: -0.8px; line-height: 1; margin-bottom: 4px; }
.side-kpi-value.orange { color: #e8674a; }
.side-kpi-sub { font-size: 11.5px; color: #9ca3af; margin-bottom: 10px; }

.side-kpi-bar {
  height: 3px; background: #f1f5f9; border-radius: 2px; overflow: hidden;
}
.side-kpi-bar-fill {
  height: 100%; background: #1e3a8a; border-radius: 2px; transition: width 0.6s ease;
}
.side-kpi-bar-fill.orange { background: #e8674a; }

.side-kpi-locked {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 8px; padding: 12px 0; text-align: center;
  color: #9ca3af; font-size: 13px;
}
.mini-upgrade {
  font-size: 12px; font-weight: 600; color: #1e3a8a; text-decoration: none;
  background: #eff6ff; padding: 4px 10px; border-radius: 6px;
}

.alert-card { border-color: #fecaca; background: #fff7f7; }

.alert-pills { display: flex; flex-wrap: wrap; gap: 4px; }
.alert-pill {
  font-size: 11px; background: #fee2e2; color: #991b1b;
  padding: 2px 8px; border-radius: 20px; font-weight: 500;
}

/* Customers List */
.customers-list { display: flex; flex-direction: column; gap: 10px; }
.customer-row {
  display: grid; grid-template-columns: 24px 1fr auto; gap: 10px;
  align-items: center; position: relative;
}
.customer-rank {
  width: 24px; height: 24px; border-radius: 50%;
  background: #f1f5f9; display: flex; align-items: center; justify-content: center;
  font-size: 11px; font-weight: 700; color: #374151; flex-shrink: 0;
}
.customer-info { min-width: 0; }
.customer-name { font-size: 13.5px; font-weight: 600; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.customer-meta { font-size: 11.5px; color: #9ca3af; }
.customer-revenue { font-size: 13.5px; font-weight: 700; color: #0f172a; white-space: nowrap; }
.customer-bar-wrap {
  position: absolute; bottom: -4px; left: 34px; right: 0; height: 2px;
  background: #f1f5f9; border-radius: 1px;
}
.customer-bar { height: 100%; background: linear-gradient(90deg, #1e3a8a, #3b82f6); border-radius: 1px; transition: width 0.5s ease; }

/* Products List */
.products-list { display: flex; flex-direction: column; gap: 8px; }
.product-row {
  display: flex; align-items: center; gap: 12px;
  padding: 8px 10px; border-radius: 8px; transition: background 0.15s;
}
.product-row:hover { background: #f8fafc; }
.product-rank {
  width: 22px; height: 22px; border-radius: 50%;
  display: flex; align-items: center; justify-content: center;
  font-size: 11px; font-weight: 700;
  background: #f1f5f9; color: #6b7280; flex-shrink: 0;
}
.product-rank.rank-gold { background: linear-gradient(135deg, #fbbf24, #f59e0b); color: #fff; }
.product-rank.rank-silver { background: linear-gradient(135deg, #d1d5db, #9ca3af); color: #fff; }
.product-rank.rank-bronze { background: linear-gradient(135deg, #d97706, #b45309); color: #fff; }
.product-info { flex: 1; min-width: 0; }
.product-name { font-size: 13.5px; font-weight: 600; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.product-meta { font-size: 11.5px; color: #9ca3af; }
.product-revenue { font-size: 13.5px; font-weight: 700; color: #0f172a; white-space: nowrap; }

/* Customer Insights */
.insights-list { display: flex; flex-direction: column; gap: 8px; }
.insight-row {
  display: flex; align-items: center; gap: 10px;
  padding: 6px 8px; border-radius: 8px; transition: background 0.15s;
}
.insight-row:hover { background: #f8fafc; }
.insight-avatar {
  width: 32px; height: 32px; border-radius: 50%;
  background: linear-gradient(135deg, #1e3a8a, #3b82f6);
  display: flex; align-items: center; justify-content: center;
  font-size: 13px; font-weight: 700; color: #fff; flex-shrink: 0;
}
.insight-info { flex: 1; min-width: 0; }
.insight-name { font-size: 13px; font-weight: 600; color: #0f172a; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.insight-email { font-size: 11.5px; color: #9ca3af; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
.insight-right { display: flex; flex-direction: column; align-items: flex-end; gap: 4px; flex-shrink: 0; }
.insight-spent { font-size: 13px; font-weight: 700; color: #0f172a; }

/* Segment Badges */
.segment-badge {
  font-size: 11px; font-weight: 600; padding: 2px 8px; border-radius: 20px;
}
.seg-vip { background: #fef3c7; color: #92400e; }
.seg-high_value { background: #dbeafe; color: #1e40af; }
.seg-regular { background: #f1f5f9; color: #374151; }
.seg-occasional { background: #f3f4f6; color: #6b7280; }
.seg-new { background: #dcfce7; color: #166534; }
.seg-no_orders { background: #fee2e2; color: #991b1b; }

/* Locked Overlay */
.locked-overlay-card {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 10px; padding: 32px 20px; text-align: center;
  min-height: 180px;
}
.locked-overlay-card.tall { min-height: 120px; }
.locked-overlay-card p { font-size: 13.5px; color: #6b7280; margin: 0; }
.upgrade-cta-sm {
  font-size: 12.5px; font-weight: 600; color: #1e3a8a; text-decoration: none;
  background: #eff6ff; border: 1px solid #bfdbfe; padding: 6px 14px; border-radius: 8px;
  transition: background 0.15s;
}
.upgrade-cta-sm:hover { background: #dbeafe; }

/* Table */
.table-wrap { overflow-x: auto; }
.data-table { width: 100%; border-collapse: collapse; }
.data-table thead th {
  background: #f8fafc; padding: 13px 18px;
  font-size: 13px; font-weight: 700; color: #374151;
  text-align: left; border-bottom: 1px solid #e9edf4;
  text-transform: uppercase; letter-spacing: 0.04em;
}
.data-table tbody td {
  padding: 14px 18px; font-size: 14px; color: #374151;
  border-bottom: 1px solid #f4f6fa; transition: background 0.1s;
}
.data-table tbody tr:last-child td { border-bottom: none; }
.data-table tbody tr:hover td { background: #f8fafc; }
.date-cell { color: #6b7280; font-size: 13px; }
.amount-cell { font-weight: 700; color: #0f172a; }

.growth-badge {
  display: inline-block; padding: 3px 8px; border-radius: 20px;
  font-size: 11.5px; font-weight: 700;
}
.growth-badge.positive { background: #dcfce7; color: #166534; }
.growth-badge.negative { background: #fee2e2; color: #991b1b; }
.growth-badge.neutral { background: #f1f5f9; color: #6b7280; }

/* Empty State */
.empty-state {
  display: flex; flex-direction: column; align-items: center; justify-content: center;
  gap: 10px; padding: 36px 20px; text-align: center;
}
.empty-state p { font-size: 13.5px; color: #9ca3af; margin: 0; }

/* Error */
.error-banner {
  display: flex; align-items: center; gap: 10px;
  background: #fef2f2; border: 1px solid #fecaca; border-left: 3px solid #ef4444;
  color: #dc2626; font-size: 14px; padding: 12px 16px; border-radius: 10px;
  margin-top: 14px;
}

/* ─── Responsive ─── */
@media (max-width: 1100px) {
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .reports-row { grid-template-columns: 1fr; }
  .side-kpis { flex-direction: row; }
}

@media (max-width: 768px) {
  .reports-page { padding: 20px 16px 40px; }
  .page-header { flex-direction: column; align-items: flex-start; gap: 14px; }
  .header-right { flex-wrap: wrap; }
  .kpi-strip { grid-template-columns: repeat(2, 1fr); }
  .side-kpis { flex-direction: column; }
}

@media (max-width: 480px) {
  .kpi-strip { grid-template-columns: 1fr; }
}

/* Print */
@media print {
  .header-right .action-btn,
  .upgrade-banner { display: none; }
  .reports-page { background: #fff; padding: 16px; }
  .chart-card, .kpi-card, .side-kpi-card { box-shadow: none; border: 1px solid #ccc; }
}
</style>