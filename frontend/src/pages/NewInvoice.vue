<template>
  <div class="new-invoice-page">

    <!-- ── Page Header ── -->
    <div class="page-header">
      <div class="header-left">
        <div class="page-eyebrow">Invoices</div>
        <h1 class="page-title">Create New Invoice</h1>
      </div>
      <button class="btn-back" @click="router.push('/invoices')">
        <i class="bi bi-arrow-left"></i>
        Back to Invoices
      </button>
    </div>

    <!-- ── Client & Details Card ── -->
    <div class="card">
      <div class="card-head">
        <i class="bi bi-receipt-cutoff"></i>
        <span>Invoice Details</span>
      </div>
      <div class="details-grid">
        <!-- Client -->
        <label class="field">
          <span class="field-label">Client <span class="req">*</span></span>
          <div class="select-wrap" :class="{ 'has-error': formErrors.client_id }">
            <i class="bi bi-person"></i>
            <select v-model="form.client_id" class="input" @change="clearError('client_id')">
              <option value="">Choose a client…</option>
              <option v-for="c in clients" :key="c.id" :value="c.id">{{ c.name }}</option>
            </select>
          </div>
          <span v-if="formErrors.client_id" class="field-error">{{ formErrors.client_id }}</span>
        </label>

        <!-- Invoice Date -->
        <label class="field">
          <span class="field-label">Invoice Date <span class="req">*</span></span>
          <input v-model="form.invoice_date" type="date" class="input" @change="calculateDueDate" />
        </label>

        <!-- Payment Terms -->
        <label class="field">
          <span class="field-label">Payment Terms</span>
          <select v-model="form.terms" class="input" @change="calculateDueDate">
            <option v-for="t in termsOptions" :key="t.value" :value="t.value">{{ t.label }}</option>
          </select>
        </label>

        <!-- Due Date -->
        <label class="field">
          <span class="field-label">Due Date</span>
          <input
            v-model="form.due_date"
            type="date"
            class="input"
            :disabled="form.terms !== 'custom'"
            :class="{ muted: form.terms !== 'custom' }"
          />
          <span v-if="form.terms !== 'custom'" class="field-hint">Auto-calculated from terms</span>
        </label>
      </div>
    </div>

    <!-- ── Line Items Card ── -->
    <div class="card">
      <div class="card-head">
        <i class="bi bi-list-check"></i>
        <span>Line Items</span>
        <button class="btn-add" @click="addLine" :disabled="isBusy">
          <i class="bi bi-plus-lg"></i> Add Item
        </button>
      </div>

      <!-- Desktop Table -->
      <div class="lines-table-wrap">
        <table class="lines-table">
          <thead>
            <tr>
              <th class="col-product">{{ itemLabel }}</th>
              <th class="col-num">Catalog&nbsp;₱</th>
              <th class="col-num">Price&nbsp;₱</th>
              <th class="col-sm">Qty</th>
              <th class="col-sm">Disc&nbsp;%</th>
              <th class="col-sm">Tax&nbsp;%</th>
              <th class="col-num text-right">Amount</th>
              <th class="col-act"></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(line, i) in form.lines" :key="i" class="line-row">
              <td>
                <select v-model="line.product_id" class="input" @change="onProductChange(i)">
                  <option value="">Choose…</option>
                  <option
                    v-for="p in sortedProducts"
                    :key="p.id"
                    :value="p.id"
                    :disabled="isOutOfStock(p)"
                  >
                    {{ p.name }}{{ isOutOfStock(p) ? ' (Out of Stock)' : '' }}
                  </option>
                </select>
              </td>
              <td><input v-model.number="line.catalog_price" type="number" step="0.01" class="input num" readonly tabindex="-1" /></td>
              <td><input v-model.number="line.final_price" type="number" step="0.01" min="0" class="input num" @input="recalc" /></td>
              <td><input v-model.number="line.qty" type="number" min="1" class="input num" @input="recalc" /></td>
              <td><input v-model.number="line.line_discount_value" type="number" step="0.1" min="0" max="100" class="input num" @input="recalc" /></td>
              <td><input v-model.number="line.tax_rate" type="number" step="0.1" min="0" max="100" class="input num" @input="recalc" /></td>
              <td class="amount-cell">₱{{ fmt(lineAmount(line)) }}</td>
              <td>
                <button class="btn-icon danger" @click="removeLine(i)" :disabled="form.lines.length <= 1" title="Remove">
                  <i class="bi bi-trash3"></i>
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Mobile Cards (stacked layout for small screens) -->
      <div class="lines-mobile">
        <div v-for="(line, i) in form.lines" :key="'m'+i" class="line-card-mobile">
          <div class="mobile-row">
            <label>{{ itemLabel }}</label>
            <select v-model="line.product_id" class="input" @change="onProductChange(i)">
              <option value="">Choose…</option>
              <option v-for="p in sortedProducts" :key="p.id" :value="p.id" :disabled="isOutOfStock(p)">
                {{ p.name }}{{ isOutOfStock(p) ? ' (Out of Stock)' : '' }}
              </option>
            </select>
          </div>
          <div class="mobile-row-grid">
            <div><label>Price ₱</label><input v-model.number="line.final_price" type="number" step="0.01" min="0" class="input num" @input="recalc" /></div>
            <div><label>Qty</label><input v-model.number="line.qty" type="number" min="1" class="input num" @input="recalc" /></div>
            <div><label>Disc %</label><input v-model.number="line.line_discount_value" type="number" step="0.1" min="0" max="100" class="input num" @input="recalc" /></div>
            <div><label>Tax %</label><input v-model.number="line.tax_rate" type="number" step="0.1" min="0" max="100" class="input num" @input="recalc" /></div>
          </div>
          <div class="mobile-row between">
            <span class="mobile-amount">₱{{ fmt(lineAmount(line)) }}</span>
            <button class="btn-icon danger" @click="removeLine(i)" :disabled="form.lines.length <= 1"><i class="bi bi-trash3"></i></button>
          </div>
        </div>
        <button class="btn-add-mobile" @click="addLine"><i class="bi bi-plus-lg"></i> Add Item</button>
      </div>
    </div>

    <!-- ── Discount & Totals Card ── -->
    <div class="card">
      <div class="totals-layout">
        <!-- Invoice-level discount -->
        <div class="discount-section">
          <span class="field-label">Invoice Discount</span>
          <div class="discount-row">
            <select v-model="form.invoice_discount.type" class="input sm" @change="recalc">
              <option value="percent">%</option>
              <option value="amount">₱</option>
            </select>
            <input v-model.number="form.invoice_discount.value" type="number" step="0.01" min="0" class="input sm" @input="recalc" />
          </div>
        </div>

        <!-- Totals breakdown -->
        <div class="totals-block">
          <div class="t-row"><span>Subtotal</span><span>₱{{ fmt(totals.subtotal) }}</span></div>
          <div class="t-row discount" v-if="totals.discount_total > 0">
            <span>Discount</span><span>−₱{{ fmt(totals.discount_total) }}</span>
          </div>
          <div class="t-row" v-if="totals.tax_total > 0">
            <span>Tax</span><span>₱{{ fmt(totals.tax_total) }}</span>
          </div>
          <div class="t-row grand"><span>Grand Total</span><span>₱{{ fmt(totals.grand_total) }}</span></div>
        </div>
      </div>
    </div>

    <!-- ── Notes Card ── -->
    <div class="card compact">
      <label class="field">
        <span class="field-label"><i class="bi bi-sticky"></i> Notes / Terms</span>
        <textarea v-model="form.notes" class="input" rows="3" placeholder="Payment instructions, terms, or additional notes…"></textarea>
      </label>
    </div>

    <!-- ── Action Bar ── -->
    <div class="action-bar">
      <button class="btn ghost" @click="$router.push('/invoices')" :disabled="isBusy">Cancel</button>
      <div class="action-right">
        <button class="btn outline" @click="openPreview" :disabled="!isValid">
          <i class="bi bi-eye"></i> Preview
        </button>
        <button class="btn secondary" @click="saveDraft" :disabled="isBusy || !isValid">
          <span v-if="isBusy && action === 'draft'" class="spin"></span>
          <i v-else class="bi bi-save"></i>
          Save Draft
        </button>
        <button class="btn primary" @click="doFinalize" :disabled="isBusy || !isValid">
          <span v-if="isBusy && action === 'finalize'" class="spin"></span>
          <i v-else class="bi bi-check-circle"></i>
          Finalize
        </button>
      </div>
    </div>

    <!-- ── Print Preview Modal ── -->
    <Teleport to="body">
      <Transition name="modal-fade">
        <div v-if="showPreview" class="preview-overlay">
          <div class="preview-container">
            <div class="preview-toolbar">
              <h3><i class="bi bi-file-earmark-text"></i> Invoice Preview</h3>
              <div class="preview-actions">
                <button class="btn outline sm" @click="printPreview">
                  <i class="bi bi-printer"></i> Print
                </button>
                <button class="btn-icon" @click="showPreview = false" title="Close">
                  <i class="bi bi-x-lg"></i>
                </button>
              </div>
            </div>
            <div class="preview-scroll">
              <div ref="printArea" class="invoice-paper" :class="'table-' + previewTableStyle" :style="previewPaperStyle">
                <!-- Header -->
                <div class="inv-header" :style="{ borderBottomColor: previewPrimaryColor }">
                  <div class="inv-header-left">
                    <img v-if="previewShowLogo && orgLogo" :src="orgLogo" alt="Logo" class="inv-logo" />
                    <div class="inv-company" :style="{ color: previewPrimaryColor }">{{ orgName }}</div>
                    <div class="inv-company-info">
                      <span v-if="orgAddress">{{ orgAddress }}<br></span>
                      <span v-if="orgPhone">{{ orgPhone }}<br></span>
                      <span v-if="orgEmail">{{ orgEmail }}</span>
                    </div>
                  </div>
                  <div class="inv-header-right">
                    <div class="inv-title" :style="{ color: previewPrimaryColor }">INVOICE</div>
                    <div class="inv-draft-label">DRAFT PREVIEW</div>
                  </div>
                </div>

                <!-- Info Section -->
                <div class="inv-info-section">
                  <div class="inv-info-box">
                    <div class="inv-info-label">Bill To</div>
                    <div class="inv-info-value">
                      <strong>{{ selectedClient?.name || '—' }}</strong>
                      <span v-if="selectedClient?.email"><br>{{ selectedClient.email }}</span>
                      <span v-if="selectedClient?.phone"><br>{{ selectedClient.phone }}</span>
                      <span v-if="selectedClient?.address"><br>{{ selectedClient.address }}</span>
                    </div>
                  </div>
                  <div class="inv-info-box">
                    <div class="inv-info-label">Invoice Date</div>
                    <div class="inv-info-value"><strong>{{ formatDateDisplay(form.invoice_date) }}</strong></div>
                  </div>
                  <div class="inv-info-box">
                    <div class="inv-info-label">Due Date</div>
                    <div class="inv-info-value"><strong>{{ formatDateDisplay(form.due_date) }}</strong></div>
                  </div>
                  <div class="inv-info-box">
                    <div class="inv-info-label">Terms</div>
                    <div class="inv-info-value"><strong>{{ selectedTermLabel }}</strong></div>
                  </div>
                </div>

                <!-- Items Table -->
                <table class="inv-table">
                  <thead>
                    <tr>
                      <th class="text-left" :style="{ background: previewPrimaryColor + '15', color: previewPrimaryColor, borderBottomColor: previewPrimaryColor }" style="width:40%">Item</th>
                      <th :style="{ background: previewPrimaryColor + '15', color: previewPrimaryColor, borderBottomColor: previewPrimaryColor }" style="width:12%">Qty</th>
                      <th :style="{ background: previewPrimaryColor + '15', color: previewPrimaryColor, borderBottomColor: previewPrimaryColor }" style="width:15%">Unit Price</th>
                      <th :style="{ background: previewPrimaryColor + '15', color: previewPrimaryColor, borderBottomColor: previewPrimaryColor }" style="width:12%">Discount</th>
                      <th :style="{ background: previewPrimaryColor + '15', color: previewPrimaryColor, borderBottomColor: previewPrimaryColor }" style="width:10%">Tax</th>
                      <th class="text-right" :style="{ background: previewPrimaryColor + '15', color: previewPrimaryColor, borderBottomColor: previewPrimaryColor }" style="width:15%">Amount</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(line, i) in validLines" :key="i">
                      <td class="text-left">{{ getProductName(line.product_id) }}</td>
                      <td>{{ line.qty }}</td>
                      <td>₱{{ fmt(line.final_price) }}</td>
                      <td>{{ line.line_discount_value > 0 ? line.line_discount_value + '%' : '—' }}</td>
                      <td>{{ line.tax_rate > 0 ? line.tax_rate + '%' : '—' }}</td>
                      <td class="text-right">₱{{ fmt(lineAmount(line)) }}</td>
                    </tr>
                  </tbody>
                </table>

                <!-- Totals -->
                <div class="inv-totals-section">
                  <div class="inv-totals-spacer"></div>
                  <div class="inv-totals-box">
                    <div class="inv-t-row"><span>Subtotal</span><span>₱{{ fmt(totals.subtotal) }}</span></div>
                    <div class="inv-t-row" v-if="totals.discount_total > 0"><span>Discount</span><span>−₱{{ fmt(totals.discount_total) }}</span></div>
                    <div class="inv-t-row" v-if="totals.tax_total > 0"><span>Tax</span><span>₱{{ fmt(totals.tax_total) }}</span></div>
                    <div class="inv-t-row grand" :style="{ color: previewPrimaryColor, borderTopColor: previewPrimaryColor }"><span>Total Due</span><span>₱{{ fmt(totals.grand_total) }}</span></div>
                  </div>
                </div>

                <!-- Notes -->
                <div v-if="form.notes" class="inv-notes">
                  <div class="inv-notes-title">Notes</div>
                  <div class="inv-notes-content">{{ form.notes }}</div>
                </div>

                <!-- Footer -->
                <div class="inv-footer">
                  <p>Thank you for your business!</p>
                  <p>Powered by <strong :style="{ color: previewPrimaryColor }">GoSevia</strong></p>
                </div>
              </div>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

    <!-- ── Toasts ── -->
    <Teleport to="body">
      <Transition name="gs-toast">
        <div v-if="successMessage" class="gs-toast gs-toast-success">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/><path d="M5.5 8l2 2 3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
          {{ successMessage }}
        </div>
      </Transition>
      <Transition name="gs-toast">
        <div v-if="errorMessage" class="gs-toast gs-toast-error">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/><path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
          {{ errorMessage }}
        </div>
      </Transition>
    </Teleport>

    <!-- ── Leave Page Confirmation Modal ── -->
    <Teleport to="body">
      <Transition name="modal-fade">
        <div v-if="showLeaveModal" class="leave-overlay">
          <div class="leave-modal">
            <div class="leave-icon">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.5"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
            </div>
            <h3 class="leave-title">You're leaving an incomplete invoice.</h3>
            <p class="leave-message">
              You have unsaved changes on this invoice.<br>
              If you leave this page now, you can save it as a draft and continue later.
            </p>
            <p class="leave-question">Would you like to save this invoice as a draft before leaving?</p>
            <div class="leave-actions">
              <button class="btn leave-btn-cancel" @click="cancelLeave">Cancel</button>
              <button class="btn leave-btn-discard" @click="confirmLeave">Leave Page</button>
              <button class="btn leave-btn-draft" @click="saveAndLeave" :disabled="!canSaveDraft || savingDraftBeforeLeave">
                {{ savingDraftBeforeLeave ? 'Saving...' : 'Save as Draft' }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>

  </div>
</template>

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { useRouter, onBeforeRouteLeave } from 'vue-router'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'
import { useAuthStore } from '../stores/auth.js'

const router = useRouter()
const orgStore = useOrganizationStore()
const authStore = useAuthStore()
const businessType = computed(() => orgStore.businessType || 'mixed')
const itemLabel = computed(() => businessType.value === 'service' ? 'Service' : businessType.value === 'product' ? 'Product' : 'Item')

// ── Organisation info for print preview ──
const orgName = computed(() => orgStore.organization?.name || orgStore.settings?.org_name || 'Your Company')
const orgAddress = computed(() => orgStore.organization?.address || orgStore.settings?.address || '')
const orgPhone = computed(() => orgStore.organization?.phone || orgStore.settings?.phone || '')
const orgEmail = computed(() => orgStore.organization?.email || orgStore.settings?.email || authStore.userEmail || '')
const orgLogo = computed(() => orgStore.organization?.logo_url || null)

// ── State ──
const clients = ref([])
const products = ref([])
const isBusy = ref(false)
const action = ref('')
const successMessage = ref('')
const errorMessage = ref('')
const formErrors = ref({})
const showPreview = ref(false)
const printArea = ref(null)

const defaultTax = computed(() => orgStore.settings?.default_tax_rate ?? 12)

// ── Invoice Template Config ──
const templateConfig = ref({
  primary_color: '#1a365d',
  secondary_color: '#2d3748',
  accent_color: '#3182ce',
  font_family: 'Inter, sans-serif',
  table_style: 'bordered',
  show_logo: true,
})

const previewPaperStyle = computed(() => ({
  fontFamily: templateConfig.value.font_family || 'Inter, sans-serif',
}))

const previewPrimaryColor = computed(() => templateConfig.value.primary_color || '#1a365d')
const previewSecondaryColor = computed(() => templateConfig.value.secondary_color || '#2d3748')
const previewTableStyle = computed(() => templateConfig.value.table_style || 'bordered')
const previewShowLogo = computed(() => templateConfig.value.show_logo !== false)

// ── Form ──
const form = ref({
  client_id: '',
  invoice_date: new Date().toISOString().split('T')[0],
  due_date: '',
  terms: 'net_30',
  notes: '',
  lines: [emptyLine()],
  invoice_discount: { type: 'percent', value: 0 }
})

function emptyLine() {
  return {
    product_id: '',
    qty: 1,
    catalog_price: 0,
    final_price: 0,
    line_discount_type: 'percent',
    line_discount_value: 0,
    tax_rate: defaultTax.value ?? 12
  }
}

const termsOptions = [
  { value: 'due_on_receipt', label: 'Due on Receipt' },
  { value: 'net_7', label: 'Net 7 Days' },
  { value: 'net_15', label: 'Net 15 Days' },
  { value: 'net_30', label: 'Net 30 Days' },
  { value: 'net_60', label: 'Net 60 Days' },
  { value: 'custom', label: 'Custom' }
]

// ── Computed helpers ──
const isValid = computed(() =>
  form.value.client_id &&
  form.value.lines.length > 0 &&
  form.value.lines.every(l => l.product_id && l.qty > 0 && l.final_price >= 0)
)

const validLines = computed(() => form.value.lines.filter(l => l.product_id && l.qty > 0))

const selectedClient = computed(() => clients.value.find(c => c.id === form.value.client_id) || null)

const selectedTermLabel = computed(() => termsOptions.find(t => t.value === form.value.terms)?.label || form.value.terms)

const sortedProducts = computed(() =>
  [...products.value].sort((a, b) => {
    const aOos = isOutOfStock(a), bOos = isOutOfStock(b)
    if (aOos !== bOos) return aOos ? 1 : -1
    return a.name.localeCompare(b.name)
  })
)

// ── Totals (reactive computed) ──
const totals = computed(() => {
  let subtotal = 0, lineDisc = 0, tax = 0, manual = false
  form.value.lines.forEach(l => {
    if (!l.qty || !l.final_price) return
    const base = l.qty * l.final_price
    subtotal += base
    if (Math.abs(l.final_price - l.catalog_price) > 0.01) manual = true
    let ld = 0
    if (l.line_discount_value > 0) {
      ld = l.line_discount_type === 'percent'
        ? base * l.line_discount_value / 100
        : Math.min(l.line_discount_value, base)
    }
    lineDisc += ld
    tax += (base - ld) * ((l.tax_rate || 0) / 100)
  })
  let invDisc = 0
  const afterLineDisc = subtotal - lineDisc
  if (form.value.invoice_discount.value > 0) {
    invDisc = form.value.invoice_discount.type === 'percent'
      ? afterLineDisc * form.value.invoice_discount.value / 100
      : Math.min(form.value.invoice_discount.value, afterLineDisc)
  }
  const totalDisc = lineDisc + invDisc
  return {
    subtotal,
    discount_total: totalDisc,
    tax_total: tax,
    grand_total: subtotal - totalDisc + tax,
    has_manual_pricing: manual
  }
})

// ── Line helpers ──
function lineAmount(l) {
  if (!l.qty || !l.final_price) return 0
  const base = l.qty * l.final_price
  let disc = 0
  if (l.line_discount_value > 0) {
    disc = l.line_discount_type === 'percent'
      ? base * l.line_discount_value / 100
      : Math.min(l.line_discount_value, base)
  }
  return (base - disc) + (base - disc) * ((l.tax_rate || 0) / 100)
}

function addLine() { form.value.lines.push(emptyLine()) }

function removeLine(i) {
  if (form.value.lines.length > 1) form.value.lines.splice(i, 1)
}

function onProductChange(i) {
  const line = form.value.lines[i]
  const product = products.value.find(p => p.id === line.product_id)
  if (!product) return
  if (isOutOfStock(product)) {
    errorMessage.value = `"${product.name}" is out of stock`
    line.product_id = ''
    return
  }
  line.catalog_price = parseFloat(product.catalog_price) || 0
  line.final_price = line.catalog_price
}

function isOutOfStock(p) {
  if (p.unit === 'Service' || p.unit === 'Hour') return false
  return (parseInt(p.qty_on_hand) || 0) <= 0
}

function recalc() { /* totals is a computed — this exists so @input="recalc" is valid in template */ }

// ── Due date auto-calc ──
function calculateDueDate() {
  if (form.value.terms === 'custom') return
  const days = { due_on_receipt: 0, net_7: 7, net_15: 15, net_30: 30, net_60: 60 }[form.value.terms] ?? 30
  const d = new Date(form.value.invoice_date)
  d.setDate(d.getDate() + days)
  form.value.due_date = d.toISOString().split('T')[0]
}

// ── Format helpers ──
function fmt(n) {
  return (parseFloat(n) || 0).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',')
}

function getProductName(id) {
  return products.value.find(p => p.id === id)?.name || '—'
}

function formatDateDisplay(d) {
  if (!d) return '—'
  return new Date(d + 'T00:00:00').toLocaleDateString('en-PH', {
    year: 'numeric', month: 'short', day: 'numeric'
  })
}

function clearError(field) { delete formErrors.value[field] }

// ── Validation ──
function validate() {
  formErrors.value = {}
  if (!form.value.client_id) formErrors.value.client_id = 'Please select a client'
  for (let i = 0; i < form.value.lines.length; i++) {
    const l = form.value.lines[i]
    if (!l.product_id) { errorMessage.value = `Select a product for line ${i + 1}`; return false }
    if (l.qty < 1) { errorMessage.value = `Qty must be at least 1 for line ${i + 1}`; return false }
    if (l.final_price < 0) { errorMessage.value = `Price cannot be negative on line ${i + 1}`; return false }
    // Check stock availability (skip services)
    const product = products.value.find(p => p.id === l.product_id)
    if (product && product.unit !== 'Service' && product.unit !== 'Hour') {
      const available = parseInt(product.qty_on_hand) || 0
      if (l.qty > available) {
        errorMessage.value = `Insufficient stock for "${product.name}": requested ${l.qty}, available ${available}`
        return false
      }
    }
  }
  if (Object.keys(formErrors.value).length) { errorMessage.value = 'Please fix the errors above'; return false }
  return true
}

function buildPayload() {
  return {
    client_id: form.value.client_id,
    invoice_date: form.value.invoice_date,
    due_date: form.value.due_date,
    terms: form.value.terms,
    notes: form.value.notes,
    lines: form.value.lines.map(l => ({
      product_id: l.product_id,
      qty: l.qty,
      catalog_price: l.catalog_price,
      final_price: l.final_price,
      line_discount_type: l.line_discount_type,
      line_discount_value: l.line_discount_value || 0,
      tax_rate: l.tax_rate || 0
    })),
    invoice_discount: {
      type: form.value.invoice_discount.type,
      value: form.value.invoice_discount.value || 0
    }
  }
}

// ── Save as Draft ──
async function saveDraft() {
  if (!validate()) return
  isBusy.value = true
  action.value = 'draft'
  errorMessage.value = ''
  try {
    const res = await ApiService.createInvoice(buildPayload())
    if (res?.id) {
      navigationAllowed.value = true
      successMessage.value = 'Invoice saved as draft!'
      setTimeout(() => router.push('/invoices'), 1500)
    }
  } catch (err) {
    handleError(err)
  } finally {
    isBusy.value = false
    action.value = ''
  }
}

// ── Create + Finalize ──
async function doFinalize() {
  if (!validate()) return
  isBusy.value = true
  action.value = 'finalize'
  errorMessage.value = ''
  try {
    const res = await ApiService.createInvoice(buildPayload())
    if (res?.id) {
      await ApiService.finalizeInvoice(res.id)
      navigationAllowed.value = true
      successMessage.value = 'Invoice finalized successfully!'
      setTimeout(() => router.push('/invoices'), 1500)
    }
  } catch (err) {
    handleError(err)
  } finally {
    isBusy.value = false
    action.value = ''
  }
}

function handleError(err) {
  if (err.response?.data?.upgrade_required) {
    errorMessage.value = err.response.data.message + ' Go to Settings > Plan & Billing to upgrade.'
  } else {
    errorMessage.value = err.response?.data?.message || err.message || 'Something went wrong'
  }
}

// ── Print preview ──
function openPreview() {
  if (isValid.value) showPreview.value = true
}

function printPreview() {
  const el = printArea.value
  if (!el) return
  const pc = templateConfig.value.primary_color || '#1a365d'
  const ff = templateConfig.value.font_family || 'DejaVu Sans, Arial, sans-serif'
  const ts = templateConfig.value.table_style || 'bordered'
  const tdBorder = ts === 'bordered' ? 'border-bottom: 1px solid #ddd;' : ts === 'minimal' ? 'border-bottom: 1px solid #f0f0f0;' : ''
  const stripedRule = ts === 'striped' ? `.inv-table tbody tr:nth-child(even) { background: #f9fafb; }` : ''
  const win = window.open('', '_blank', 'width=800,height=1100')
  win.document.write(`<!DOCTYPE html><html><head><title>Invoice Preview</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }
  body { font-family: ${ff}; font-size: 12px; line-height: 1.5; color: #333; background: #fff; padding: 40px; max-width: 800px; margin: 0 auto; }
  .inv-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 40px; border-bottom: 3px solid ${pc}; padding-bottom: 20px; }
  .inv-header-left { flex: 1; }
  .inv-header-right { text-align: right; }
  .inv-logo { max-height: 60px; max-width: 150px; margin-bottom: 10px; }
  .inv-company { font-size: 24px; font-weight: bold; color: ${pc}; margin-bottom: 5px; }
  .inv-company-info { color: #666; font-size: 11px; line-height: 1.6; }
  .inv-title { font-size: 32px; font-weight: bold; color: ${pc}; margin-bottom: 5px; }
  .inv-draft-label { font-size: 12px; color: #6c757d; text-transform: uppercase; letter-spacing: 1px; }
  .inv-info-section { display: flex; gap: 20px; margin-bottom: 30px; }
  .inv-info-box { flex: 1; }
  .inv-info-label { font-size: 10px; text-transform: uppercase; color: #2d3748; letter-spacing: 1px; margin-bottom: 5px; font-weight: bold; }
  .inv-info-value { font-size: 12px; color: #333; }
  .inv-info-value strong { font-size: 14px; display: block; margin-bottom: 3px; }
  .inv-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
  .inv-table th { background: ${pc}15; padding: 12px 15px; text-align: left; font-size: 11px; text-transform: uppercase; color: ${pc}; letter-spacing: 0.5px; border-bottom: 2px solid ${pc}; }
  .inv-table th:last-child, .inv-table td:last-child { text-align: right; }
  .inv-table td { padding: 12px 15px; ${tdBorder} vertical-align: top; font-size: 12px; }
  ${stripedRule}
  .text-left { text-align: left !important; }
  .text-right { text-align: right !important; }
  .inv-totals-section { display: flex; margin-bottom: 40px; }
  .inv-totals-spacer { flex: 1; }
  .inv-totals-box { width: 280px; }
  .inv-t-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 12px; }
  .inv-t-row.grand { font-size: 16px; font-weight: bold; color: ${pc}; border-top: 2px solid ${pc}; padding-top: 12px; margin-top: 4px; }
  .inv-notes { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
  .inv-notes-title { font-size: 11px; text-transform: uppercase; color: #2d3748; letter-spacing: 1px; margin-bottom: 8px; font-weight: bold; }
  .inv-notes-content { color: #666; font-size: 11px; white-space: pre-wrap; }
  .inv-footer { text-align: center; padding-top: 20px; border-top: 1px solid #eee; color: #999; font-size: 10px; }
  .inv-footer strong { color: ${pc}; }
  @media print { body { padding: 20px; } }
</style></head><body>${el.innerHTML}</body></html>`)
  win.document.close()
  setTimeout(() => { win.print() }, 300)
}

// ── Lifecycle ──
onMounted(async () => {
  await Promise.all([
    orgStore.loadSettings(),
    orgStore.fetchOrganization()
  ])
  form.value.lines[0].tax_rate = defaultTax.value
  calculateDueDate()
  try {
    const [clientsRes, productsRes] = await Promise.all([
      ApiService.getClients(),
      ApiService.getInventory()
    ])
    clients.value = clientsRes || []
    products.value = productsRes?.data || []
  } catch (err) {
    errorMessage.value = 'Failed to load data. Please refresh the page.'
  }

  // Load active invoice template config
  try {
    const tplRes = await ApiService.getInvoiceTemplates()
    if (tplRes?.templates) {
      const active = tplRes.active_template || 'classic'
      const tpl = tplRes.templates.find(t => t.id === active)
      if (tpl?.config) {
        templateConfig.value = { ...templateConfig.value, ...tpl.config }
      }
    }
  } catch (e) {
    // Silently use defaults if template fetch fails
  }
})

// Auto-clear messages
watch(successMessage, v => { if (v) setTimeout(() => { successMessage.value = '' }, 5000) })
watch(errorMessage, v => { if (v) setTimeout(() => { errorMessage.value = '' }, 7000) })

// ── Navigation guard — unsaved changes ──
const showLeaveModal = ref(false)
const savingDraftBeforeLeave = ref(false)
const navigationAllowed = ref(false)
let pendingRoute = null

const hasUnsavedChanges = computed(() => {
  const f = form.value
  // Has the user started filling out the invoice?
  if (f.client_id) return true
  if (f.notes) return true
  if (f.lines.some(l => l.product_id)) return true
  return false
})

const canSaveDraft = computed(() => {
  const f = form.value
  return f.client_id && f.lines.length > 0 && f.lines.some(l => l.product_id && l.qty > 0 && l.final_price >= 0)
})

// Vue Router guard — intercept in-app navigation
onBeforeRouteLeave((to, from, next) => {
  if (navigationAllowed.value || !hasUnsavedChanges.value) {
    next()
    return
  }
  pendingRoute = to.fullPath
  showLeaveModal.value = true
  next(false)
})

// Browser guard — intercept tab close / external navigation
function beforeUnloadHandler(e) {
  if (hasUnsavedChanges.value) {
    e.preventDefault()
    e.returnValue = ''
  }
}

onMounted(() => window.addEventListener('beforeunload', beforeUnloadHandler))
onBeforeUnmount(() => window.removeEventListener('beforeunload', beforeUnloadHandler))

function cancelLeave() {
  showLeaveModal.value = false
  pendingRoute = null
}

function confirmLeave() {
  showLeaveModal.value = false
  navigationAllowed.value = true
  router.push(pendingRoute || '/invoices')
}

async function saveAndLeave() {
  if (!canSaveDraft.value) return
  savingDraftBeforeLeave.value = true
  try {
    const res = await ApiService.createInvoice(buildPayload())
    if (res?.id) {
      showLeaveModal.value = false
      successMessage.value = 'Invoice saved as draft!'
      navigationAllowed.value = true
      setTimeout(() => {
        router.push(pendingRoute || '/invoices')
      }, 1200)
    }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to save draft'
    showLeaveModal.value = false
  } finally {
    savingDraftBeforeLeave.value = false
  }
}
</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;0,9..40,800;1,9..40,400&display=swap');
</style>

<style scoped>
/* ══════════════════════════════════════════
   NEW INVOICE — matches Inventory/Clients design language
   ══════════════════════════════════════════ */

.new-invoice-page {
  padding: 28px 32px;
  font-family: 'DM Sans', 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  color: #1f2937;
  background: #f4f6fa;
  min-height: 100vh;
  display: block !important;
  grid-template-columns: none !important;
}

/* ── Page Header ── */
.page-header {
  display: flex;
  align-items: flex-start;
  justify-content: space-between;
  margin-bottom: 28px;
}
.page-eyebrow {
  font-size: 11px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #ff6b5f;
  margin-bottom: 4px;
}
.page-title {
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
  margin: 0;
}
.btn-back {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  background: #fff;
  color: #374151;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  font-family: inherit;
  transition: all .15s;
}
.btn-back:hover { background: #f8fafc; border-color: #cbd5e1; }

/* ── Cards ── */
.card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 28px 32px;
  margin-bottom: 20px;
  box-shadow: 0 2px 8px rgba(17, 24, 39, 0.04);
}
.card.compact { padding: 24px 32px; }

.card-head {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 700;
  font-size: 18px;
  color: #0f172a;
  margin-bottom: 24px;
}
.card-head i { color: #ff6b5f; font-size: 18px; }
.card-head .btn-add {
  margin-left: auto;
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  border: 1px dashed #ff6b5f;
  border-radius: 10px;
  background: transparent;
  color: #ff6b5f;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  font-family: inherit;
  transition: background .15s;
}
.card-head .btn-add:hover { background: rgba(255,107,95,.06); }

/* ── Details Grid ── */
.details-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 24px;
}

/* ── Fields ── */
.field { display: flex; flex-direction: column; gap: 6px; }
.field-label { font-size: 14px; font-weight: 600; color: #374151; }
.field-label .req { color: #ef4444; }
.field-hint { font-size: 12px; color: #9ca3af; margin-top: 2px; }
.field-error { font-size: 12px; color: #ef4444; }

.select-wrap {
  display: flex;
  align-items: center;
  gap: 10px;
  border: 1px solid #d1d5db;
  border-radius: 10px;
  padding: 0 14px;
  transition: border-color .15s, box-shadow .15s;
}
.select-wrap:focus-within { border-color: #ff6b5f; box-shadow: 0 0 0 3px rgba(255,107,95,.1); }
.select-wrap.has-error { border-color: #ef4444; }
.select-wrap i { color: #94a3b8; }
.select-wrap .input { border: none; padding-left: 0; }
.select-wrap .input:focus { box-shadow: none; }

.input {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #d1d5db;
  border-radius: 10px;
  font-size: 14px;
  color: #0f172a;
  background: #fff;
  font-family: inherit;
  transition: border-color .15s, box-shadow .15s;
}
.input:focus { outline: none; border-color: #ff6b5f; box-shadow: 0 0 0 3px rgba(255,107,95,.1); }
.input:disabled, .input.muted { background: #f9fafb; color: #94a3b8; }
.input:read-only { background: #f9fafb; color: #6b7280; }
.input.num { text-align: right; padding: 10px 10px; }
.input.sm { max-width: 130px; }
textarea.input { resize: vertical; min-height: 80px; font-family: inherit; }

/* ── Lines Table (desktop) ── */
.lines-table-wrap { overflow-x: auto; }
.lines-table { width: 100%; border-collapse: separate; border-spacing: 0; }
.lines-table thead th {
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: .05em;
  color: #374151;
  padding: 13px 12px;
  background: #f9fafb;
  border-bottom: 2px solid #e5e7eb;
  white-space: nowrap;
}
.lines-table thead th:first-child { border-radius: 8px 0 0 0; }
.lines-table thead th:last-child { border-radius: 0 8px 0 0; }
.col-product { width: 26%; text-align: left; }
.col-num { width: 12%; }
.col-sm { width: 9%; }
.col-act { width: 44px; }
.text-right { text-align: right !important; }

.line-row td {
  padding: 10px 12px;
  border-bottom: 1px solid #f3f4f6;
  vertical-align: middle;
}
.line-row .input { font-size: 14px; padding: 10px 10px; }
.amount-cell {
  text-align: right;
  font-weight: 700;
  color: #ff6b5f;
  font-size: 14px;
  white-space: nowrap;
  padding-right: 14px !important;
}

.btn-icon {
  width: 32px; height: 32px;
  border: none; border-radius: 8px;
  display: flex; align-items: center; justify-content: center;
  cursor: pointer; transition: all .15s;
  background: transparent; color: #94a3b8;
}
.btn-icon.danger:hover:not(:disabled) { background: #fef2f2; color: #ef4444; }
.btn-icon:disabled { opacity: .35; cursor: not-allowed; }

/* ── Lines Mobile ── */
.lines-mobile { display: none; }
.line-card-mobile {
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 18px;
  margin-bottom: 12px;
}
.mobile-row { margin-bottom: 12px; }
.mobile-row label, .mobile-row-grid label {
  font-size: 12px; font-weight: 600; color: #374151; display: block; margin-bottom: 6px;
}
.mobile-row-grid {
  display: grid;
  grid-template-columns: 1fr 1fr 1fr 1fr;
  gap: 12px;
  margin-bottom: 14px;
}
.mobile-row.between { display: flex; justify-content: space-between; align-items: center; margin-bottom: 0; }
.mobile-amount { font-size: 15px; font-weight: 700; color: #059669; }
.btn-add-mobile {
  width: 100%; padding: 10px; border: 1px dashed #ff6b5f; border-radius: 10px;
  background: transparent; color: #ff6b5f; font-weight: 600; font-size: 13px; cursor: pointer; margin-top: 4px;
}

/* ── Discount + Totals ── */
.totals-layout {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  gap: 40px;
  flex-wrap: wrap;
}
.discount-section { min-width: 240px; }
.discount-row { display: flex; gap: 10px; margin-top: 8px; }
.totals-block {
  min-width: 300px;
  background: #f8fafc;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 20px 24px;
}
.t-row {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  font-size: 14px;
  color: #374151;
}
.t-row.discount { color: #dc2626; }
.t-row.grand {
  border-top: 2px solid #e5e7eb;
  margin-top: 8px;
  padding-top: 12px;
  font-size: 16px;
  font-weight: 800;
  color: #0f172a;
}

/* ── Action Bar ── */
.action-bar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 24px 0 12px;
  gap: 16px;
}
.action-right { display: flex; gap: 12px; flex-wrap: wrap; }

/* ── Buttons ── */
.btn {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 10px 20px; border: none; border-radius: 10px;
  font-size: 14px; font-weight: 700; cursor: pointer; transition: all .15s;
  white-space: nowrap; font-family: inherit;
}
.btn:disabled { opacity: .45; cursor: not-allowed; }
.btn.primary { background: #ff6b5f; color: #fff; box-shadow: 0 4px 12px rgba(255,107,95,.25); }
.btn.primary:hover:not(:disabled) { background: #ff5a4d; transform: translateY(-1px); box-shadow: 0 6px 18px rgba(255,107,95,.35); }
.btn.secondary { background: #0f172a; color: #fff; }
.btn.secondary:hover:not(:disabled) { background: #1e293b; }
.btn.outline { background: transparent; border: 1px solid #d1d5db; color: #475569; }
.btn.outline:hover:not(:disabled) { background: #f8fafc; border-color: #94a3b8; }
.btn.ghost { background: transparent; color: #64748b; }
.btn.ghost:hover:not(:disabled) { background: #f1f5f9; }
.btn.sm { padding: 7px 12px; font-size: 12.5px; }

.spin {
  width: 14px; height: 14px;
  border: 2px solid transparent; border-top-color: currentColor;
  border-radius: 50%; animation: spin .6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ══════════════════════════════════════════
   PRINT PREVIEW MODAL
   ══════════════════════════════════════════ */
.preview-overlay {
  position: fixed; inset: 0; z-index: 10000;
  background: rgba(15,23,42,.55);
  backdrop-filter: blur(4px);
  display: flex; justify-content: center; align-items: flex-start;
  padding: 40px 24px;
  overflow-y: auto;
}
.preview-container {
  background: #fff;
  border-radius: 16px;
  width: 100%;
  max-width: 820px;
  box-shadow: 0 25px 50px rgba(0,0,0,.2);
  overflow: hidden;
}
.preview-toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 24px;
  border-bottom: 1px solid #e5e7eb;
  background: #f8fafc;
}
.preview-toolbar h3 {
  font-size: 15px; font-weight: 700; color: #0f172a; margin: 0;
  display: flex; align-items: center; gap: 8px;
}
.preview-toolbar h3 i { color: #ff6b5f; }
.preview-actions { display: flex; gap: 8px; align-items: center; }
.preview-scroll { max-height: calc(100vh - 180px); overflow-y: auto; }

/* ── Invoice Paper (inside preview — matches backend PDF template) ── */
.invoice-paper {
  padding: 48px;
  font-size: 12px;
  line-height: 1.5;
  color: #333;
}
.inv-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 40px;
  border-bottom: 3px solid currentColor;
  padding-bottom: 20px;
}
.inv-header-left { flex: 1; }
.inv-header-right { text-align: right; }
.inv-logo { max-height: 60px; max-width: 150px; margin-bottom: 10px; display: block; }
.inv-company { font-size: 24px; font-weight: bold; color: #1a365d; margin-bottom: 5px; }
.inv-company-info { color: #666; font-size: 11px; line-height: 1.6; }
.inv-title { font-size: 32px; font-weight: bold; color: #1a365d; margin-bottom: 5px; }
.inv-draft-label { font-size: 12px; color: #6c757d; text-transform: uppercase; letter-spacing: 1px; }

.inv-info-section {
  display: flex;
  gap: 20px;
  margin-bottom: 30px;
}
.inv-info-box { flex: 1; }
.inv-info-label {
  font-size: 10px;
  text-transform: uppercase;
  color: #2d3748;
  letter-spacing: 1px;
  margin-bottom: 5px;
  font-weight: bold;
}
.inv-info-value { font-size: 12px; color: #333; }
.inv-info-value strong { font-size: 14px; display: block; margin-bottom: 3px; }

.inv-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
.inv-table th {
  padding: 12px 15px;
  text-align: left;
  font-size: 11px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  border-bottom: 2px solid currentColor;
}
.inv-table th:last-child,
.inv-table td:last-child { text-align: right; }
.inv-table th.text-left { text-align: left; }
.inv-table td {
  padding: 12px 15px;
  vertical-align: top;
  font-size: 12px;
}
/* Table style: bordered */
.table-bordered .inv-table td { border-bottom: 1px solid #ddd; }
.table-bordered .inv-table tr:last-child td { border-bottom: none; }
/* Table style: minimal */
.table-minimal .inv-table td { border-bottom: 1px solid #f0f0f0; }
.table-minimal .inv-table tr:last-child td { border-bottom: none; }
/* Table style: striped */
.table-striped .inv-table tbody tr:nth-child(even) { background: #f9fafb; }
.table-striped .inv-table tr:last-child td { border-bottom: none; }
.inv-table td.text-left { text-align: left; }
.inv-table td.text-right { text-align: right; font-weight: 600; }

.inv-totals-section { display: flex; margin-bottom: 40px; }
.inv-totals-spacer { flex: 1; }
.inv-totals-box { width: 280px; }
.inv-t-row { display: flex; justify-content: space-between; padding: 8px 0; font-size: 12px; }
.inv-t-row.grand { font-size: 16px; font-weight: bold; border-top: 2px solid currentColor; padding-top: 12px; margin-top: 4px; }

.inv-notes { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px; }
.inv-notes-title { font-size: 11px; text-transform: uppercase; color: #2d3748; letter-spacing: 1px; margin-bottom: 8px; font-weight: bold; }
.inv-notes-content { color: #666; font-size: 11px; white-space: pre-wrap; }
.inv-footer { margin-top: 40px; text-align: center; padding-top: 20px; border-top: 1px solid #eee; color: #999; font-size: 10px; }
.inv-footer strong { color: inherit; }

/* ── Modal Transition ── */
.modal-fade-enter-active { transition: all .25s ease; }
.modal-fade-leave-active { transition: all .2s ease; }
.modal-fade-enter-from, .modal-fade-leave-to { opacity: 0; }
.modal-fade-enter-from .preview-container { transform: translateY(16px) scale(.97); }
.modal-fade-leave-to .preview-container { transform: translateY(8px); }

/* ══════════════════════════════════════════
   RESPONSIVE
   ══════════════════════════════════════════ */
/* Leave Confirmation Modal */
.leave-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 10000;
  padding: 16px;
}
.leave-modal {
  background: var(--color-bg, #fff);
  border-radius: 16px;
  padding: 32px;
  max-width: 440px;
  width: 100%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  text-align: center;
}
.leave-icon {
  margin-bottom: 16px;
}
.leave-title {
  font-size: 1.2rem;
  font-weight: 700;
  color: var(--color-heading, #1e293b);
  margin-bottom: 8px;
}
.leave-message {
  font-size: 0.92rem;
  color: var(--color-text-secondary, #64748b);
  line-height: 1.5;
  margin-bottom: 6px;
}
.leave-question {
  font-size: 0.92rem;
  font-weight: 600;
  color: var(--color-heading, #1e293b);
  margin-bottom: 24px;
}
.leave-actions {
  display: flex;
  gap: 10px;
  justify-content: center;
}
.leave-btn-cancel {
  padding: 10px 20px;
  border-radius: 8px;
  font-size: 0.88rem;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid var(--color-border, #e2e8f0);
  background: var(--color-bg, #fff);
  color: var(--color-text-secondary, #64748b);
  transition: all 0.15s;
}
.leave-btn-cancel:hover {
  background: var(--color-bg-hover, #f8fafc);
  border-color: var(--color-text-secondary, #94a3b8);
}
.leave-btn-discard {
  padding: 10px 20px;
  border-radius: 8px;
  font-size: 0.88rem;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;
  background: #ef4444;
  color: #fff;
  transition: all 0.15s;
}
.leave-btn-discard:hover {
  background: #dc2626;
}
.leave-btn-draft {
  padding: 10px 20px;
  border-radius: 8px;
  font-size: 0.88rem;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;
  background: var(--color-primary, #2563eb);
  color: #fff;
  transition: all 0.15s;
}
.leave-btn-draft:hover {
  background: var(--color-primary-hover, #1d4ed8);
}
.leave-btn-draft:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Transitions */
.fade-enter-active, .fade-leave-active {
  transition: opacity 0.2s ease;
}
.fade-enter-from, .fade-leave-to {
  opacity: 0;
}

@media (max-width: 1024px) {
  .details-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 768px) {
  .new-invoice-page { padding: 20px 16px; }
  .card { padding: 20px; }
  .page-header { flex-direction: column; gap: 12px; }
  .details-grid { grid-template-columns: 1fr; }
  .lines-table-wrap { display: none; }
  .lines-mobile { display: block; }
  .totals-layout { flex-direction: column; }
  .totals-block { width: 100%; }
  .action-bar { flex-direction: column; }
  .action-right { width: 100%; justify-content: stretch; }
  .action-right .btn { flex: 1; justify-content: center; }
  .mobile-row-grid { grid-template-columns: 1fr 1fr; }
  .preview-overlay { padding: 16px; }
  .invoice-paper { padding: 24px; }
  .inv-header { flex-direction: column; gap: 12px; }
  .inv-header-right { text-align: left; }
  .inv-info-section { flex-wrap: wrap; }
  .inv-info-box { flex: 1 1 45%; min-width: 120px; }
  .inv-totals-box { width: 100%; }
  .leave-modal { padding: 24px; }
  .leave-actions { flex-direction: column; }
}
</style>
