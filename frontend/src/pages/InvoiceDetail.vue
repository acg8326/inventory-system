<template>
  <div class="invoice-detail-page">
    <!-- Toast Notification (teleported to body to escape scroll container) -->
    <Teleport to="body">
      <Transition name="gs-toast">
        <div v-if="successMessage" class="gs-toast gs-toast-success">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          {{ successMessage }}
        </div>
      </Transition>
      <Transition name="gs-toast">
        <div v-if="errorMessage" class="gs-toast gs-toast-error">
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
          {{ errorMessage }}
        </div>
      </Transition>
    </Teleport>

    <!-- Eyebrow -->
    <div class="eyebrow-label">Invoice Detail</div>

    <!-- Header Row -->
    <div class="detail-header">
      <div class="header-left">
        <h1>Invoice #INV-{{ String(invoice?.id || '').padStart(4, '0') }}</h1>
        <span class="status-pill" :class="getStatusClass(invoice?.status)">
          {{ formatStatus(invoice?.status) }}
        </span>
      </div>
      <button class="btn-back" @click="goBack">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Back to Invoices
      </button>
    </div>

    <!-- Loading State -->
    <div v-if="isLoading" class="loading-state">
      <div class="spinner"></div>
      <p>Loading invoice...</p>
    </div>

    <!-- Error State -->
    <div v-else-if="error" class="error-state">
      <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="1.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
      <p>{{ error }}</p>
      <button class="btn-secondary" @click="loadInvoice">Retry</button>
    </div>

    <!-- Invoice Content -->
    <div v-else-if="invoice" class="invoice-body">
      <!-- Info Grid Card -->
      <div class="info-card">
        <div class="info-grid">
          <div class="info-block">
            <span class="info-label">CLIENT</span>
            <span class="info-value">{{ getClientName(invoice.client_id) }}</span>
          </div>
          <div class="info-block">
            <span class="info-label">CREATED</span>
            <span class="info-value">{{ formatDate(invoice.created_at) }}</span>
          </div>
          <div class="info-block">
            <span class="info-label">DUE DATE</span>
            <template v-if="isEditingDueDate">
              <div class="due-date-edit-inline">
                <input type="date" v-model="editDueDateValue" class="due-date-input" @keyup.enter="saveDueDate" @keyup.escape="isEditingDueDate = false" />
                <button class="due-date-save" @click="saveDueDate">✓</button>
                <button class="due-date-cancel" @click="isEditingDueDate = false">✕</button>
              </div>
            </template>
            <template v-else>
              <span class="info-value">
                {{ formatDate(invoice.due_date) || 'Not set' }}
                <button
                  v-if="invoice.status === 'draft' || invoice.status === 'unpaid' || effectiveStatus === 'overdue'"
                  class="due-date-edit-btn"
                  @click="startEditDueDate"
                  title="Edit due date"
                >
                  <svg width="12" height="12" viewBox="0 0 14 14" fill="none"><path d="M10.5 1.5l2 2-8.5 8.5H2v-2l8.5-8.5z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round"/></svg>
                </button>
              </span>
            </template>
          </div>
          <div class="info-block">
            <span class="info-label">STATUS</span>
            <span class="status-badge" :class="getStatusClass(invoice.status)">
              {{ formatStatus(invoice.status) }}
            </span>
          </div>
        </div>
      </div>

      <!-- Line Items Card -->
      <div class="items-card">
        <div class="card-header">
          <h2>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            Invoice Items
          </h2>
          <button
            v-if="invoice.status !== 'paid'"
            class="btn-secondary btn-sm"
            @click="toggleEditMode"
          >
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
            {{ isEditMode ? 'Cancel Edit' : 'Edit Invoice' }}
          </button>
        </div>

        <!-- Edit Mode -->
        <div v-if="isEditMode && invoice.status !== 'paid'" class="edit-mode">
          <div class="edit-grid-header">
            <span>{{ itemLabel }}</span>
            <span>Catalog Price</span>
            <span>Final Price</span>
            <span>Qty</span>
            <span>Discount %</span>
            <span>Tax Rate</span>
            <span>Total</span>
            <span></span>
          </div>

          <div class="edit-lines">
            <div v-for="(line, index) in editForm.lines" :key="index" class="edit-line-item">
              <select v-model="line.product_id" class="form-input" @change="updateLineFromProduct(index)" :disabled="isSubmitting">
                <option value="">Choose {{ itemLabel.toLowerCase() }}...</option>
                <option v-for="product in products" :key="product.id" :value="product.id">{{ product.name }}</option>
              </select>
              <input v-model.number="line.catalog_price" type="number" step="0.01" min="0" class="form-input" readonly :disabled="isSubmitting" />
              <input v-model.number="line.final_price" type="number" step="0.01" min="0" class="form-input" @input="calculateEditTotals" :disabled="isSubmitting" />
              <input v-model.number="line.qty" type="number" min="1" class="form-input" @input="calculateEditTotals" :disabled="isSubmitting" />
              <input v-model.number="line.line_discount_value" type="number" step="0.1" min="0" max="100" class="form-input" @input="calculateEditTotals" :disabled="isSubmitting" />
              <input v-model.number="line.tax_rate" type="number" step="0.1" min="0" max="100" class="form-input" @input="calculateEditTotals" :disabled="isSubmitting" />
              <div class="line-total-cell">₱{{ formatPrice(getEditLineTotal(line)) }}</div>
              <button class="btn-remove" @click="removeEditLine(index)" :disabled="isSubmitting || editForm.lines.length === 1" title="Remove">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
              </button>
            </div>
          </div>

          <button class="btn-add-line" @click="addEditLine" :disabled="isSubmitting">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add line item
          </button>

          <div class="edit-actions">
            <button class="btn-secondary" @click="cancelEdit" :disabled="isSubmitting">Cancel</button>
            <button class="btn-primary" @click="saveChanges" :disabled="isSubmitting">
              <div v-if="isSubmitting" class="spinner-sm"></div>
              <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
              Save Changes
            </button>
          </div>
        </div>

        <!-- View Mode -->
        <div v-else class="view-mode">
          <table class="items-table">
            <thead>
              <tr>
                <th>Item</th>
                <th>Qty</th>
                <th>Unit Price</th>
                <th>Discount</th>
                <th>Tax Rate</th>
                <th class="text-right">Amount</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="line in invoiceLines" :key="line.id">
                <td>
                  <div class="item-name">{{ getProductName(line.product_id) }}</div>
                  <div v-if="line.final_price !== line.catalog_price" class="manual-price-tag">Manual pricing</div>
                </td>
                <td>{{ line.qty }}</td>
                <td>₱{{ formatPrice(line.final_price) }}</td>
                <td>
                  <span v-if="line.line_discount_value > 0">
                    {{ line.line_discount_type === 'percent' ? line.line_discount_value + '%' : '₱' + formatPrice(line.line_discount_value) }}
                  </span>
                  <span v-else class="muted">—</span>
                </td>
                <td>
                  <span v-if="line.tax_rate > 0">{{ line.tax_rate }}%</span>
                  <span v-else class="muted">—</span>
                </td>
                <td class="text-right amount-col">₱{{ formatPrice(line.qty * line.final_price) }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Totals -->
      <div class="totals-row">
        <div class="totals-card">
          <div class="total-line">
            <span>Subtotal</span>
            <span>₱{{ formatPrice(invoice.subtotal) }}</span>
          </div>
          <div class="total-line">
            <span>Discount</span>
            <span>−₱{{ formatPrice(invoice.discount_total) }}</span>
          </div>
          <div class="total-line">
            <span>Tax</span>
            <span>₱{{ formatPrice(invoice.tax_total) }}</span>
          </div>
          <div class="total-line grand">
            <span>Total</span>
            <span>₱{{ formatPrice(invoice.grand_total) }}</span>
          </div>
        </div>
      </div>

      <div v-if="invoice.has_manual_pricing" class="manual-note">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
        This invoice includes manual pricing adjustments
      </div>

      <!-- Footer Actions -->
      <div class="footer-actions">
        <button v-if="invoice.status !== 'paid'" class="btn-secondary" @click="toggleEditMode">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
          Edit Invoice
        </button>
        <button v-if="invoice.status === 'draft'" class="btn-primary" @click="showFinalizeModal = true">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
          Finalize Invoice
        </button>
        <button class="btn-secondary" @click="printInvoice" :disabled="printing">
          <svg v-if="!printing" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
          {{ printing ? 'Generating PDF...' : 'Print' }}
        </button>
        <button class="btn-secondary" @click="emailInvoice">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          Email
        </button>
        <button v-if="invoice.status === 'draft'" class="btn-danger" @click="deleteInvoice">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
          Delete
        </button>
      </div>
    </div>

    <!-- Finalize Modal -->
    <div v-if="showFinalizeModal" class="gs-modal-overlay">
      <div class="gs-modal" @click.stop>
        <div class="gs-modal-header">
          <h2>Finalize Invoice</h2>
          <button class="gs-modal-close" @click="closeFinalizeModal">&times;</button>
        </div>
        <div class="gs-modal-body">
          <p class="modal-lead">Are you sure you want to finalize this invoice?</p>
          <div class="modal-amounts">
            <div class="modal-amount-row">
              <span>Subtotal</span>
              <strong>₱{{ formatPrice(invoice?.subtotal) }}</strong>
            </div>
            <div class="modal-amount-row">
              <span>Discount</span>
              <strong>−₱{{ formatPrice(invoice?.discount_total) }}</strong>
            </div>
            <div class="modal-amount-row">
              <span>Tax</span>
              <strong>₱{{ formatPrice(invoice?.tax_total) }}</strong>
            </div>
            <div class="modal-amount-row grand">
              <span>Total</span>
              <span>₱{{ formatPrice(invoice?.grand_total) }}</span>
            </div>
          </div>
          <div class="finalize-date">Finalizing on {{ formatDateTime(new Date()) }}</div>
        </div>
        <div class="gs-modal-footer">
          <button class="btn-secondary" @click="closeFinalizeModal" :disabled="isProcessing">Cancel</button>
          <button class="btn-primary" @click="confirmFinalize" :disabled="isProcessing">
            <div v-if="isProcessing" class="spinner-sm"></div>
            Finalize Invoice
          </button>
        </div>
      </div>
    </div>

    <!-- Email Modal -->
    <div v-if="showEmailModal" class="gs-modal-overlay">
      <div class="gs-modal gs-modal-wide" @click.stop>
        <div class="gs-modal-header">
          <h2>
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
            Email Invoice
          </h2>
          <button class="gs-modal-close" @click="closeEmailModal">&times;</button>
        </div>
        <div class="gs-modal-body">
          <p class="modal-lead">Send Invoice #INV-{{ String(invoice?.id).padStart(4, '0') }} to the client via email.</p>
          <div class="form-group">
            <label>To</label>
            <input v-model="emailForm.to" type="email" class="form-input" :placeholder="clientEmail || 'Client email'" />
            <small v-if="clientEmail" class="form-hint">Default: {{ clientEmail }}</small>
          </div>
          <div class="form-group">
            <label>Subject (optional)</label>
            <input v-model="emailForm.subject" type="text" class="form-input" placeholder="Leave blank to use default subject" />
          </div>
          <div class="form-group">
            <label>Message (optional)</label>
            <textarea v-model="emailForm.message" class="form-input" rows="4" placeholder="Leave blank to use default message"></textarea>
          </div>
          <div class="form-row-half">
            <div class="form-group">
              <label>CC (optional)</label>
              <input v-model="emailForm.cc" type="email" class="form-input" placeholder="CC email address" />
            </div>
            <div class="form-group">
              <label>BCC (optional)</label>
              <input v-model="emailForm.bcc" type="email" class="form-input" placeholder="BCC email address" />
            </div>
          </div>
          <div class="email-attachment-note">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
            A PDF copy of the invoice will be attached automatically.
          </div>
        </div>
        <div class="gs-modal-footer">
          <button class="btn-secondary" @click="closeEmailModal" :disabled="isSendingEmail">Cancel</button>
          <button class="btn-primary" @click="confirmSendEmail" :disabled="isSendingEmail">
            <div v-if="isSendingEmail" class="spinner-sm"></div>
            <svg v-else width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
            {{ isSendingEmail ? 'Sending...' : 'Send Email' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Leave Confirmation Modal -->
    <Teleport to="body">
      <Transition name="fade">
        <div v-if="showLeaveModal" class="leave-overlay" @click.self="cancelLeave">
          <div class="leave-modal">
            <div class="leave-icon">
              <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="1.5">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
                <line x1="12" y1="9" x2="12" y2="13"/>
                <line x1="12" y1="17" x2="12.01" y2="17"/>
              </svg>
            </div>
            <div class="leave-title">You have unsaved changes</div>
            <div class="leave-message">Your edits to this invoice haven't been saved yet. If you leave now, all changes will be lost.</div>
            <div class="leave-question">What would you like to do?</div>
            <div class="leave-actions">
              <button class="leave-btn-cancel" @click="cancelLeave">Cancel</button>
              <button class="leave-btn-discard" @click="confirmLeave">Leave Page</button>
              <button class="leave-btn-draft" @click="saveAndLeave" :disabled="savingBeforeLeave">
                {{ savingBeforeLeave ? 'Saving...' : 'Save Changes' }}
              </button>
            </div>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, computed, watch } from 'vue'
import { useRouter, useRoute, onBeforeRouteLeave } from 'vue-router'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'
import { useAuthStore } from '../stores/auth.js'

const router = useRouter()
const route = useRoute()
const orgStore = useOrganizationStore()
const authStore = useAuthStore()

const businessType = computed(() => orgStore.businessType || 'mixed')
const itemLabel = computed(() => businessType.value === 'service' ? 'Service' : businessType.value === 'product' ? 'Product' : 'Item')
const defaultTaxRate = computed(() => orgStore.settings?.default_tax_rate ?? 12)

// State
const invoice = ref(null)
const invoiceLines = ref([])
const clients = ref([])
const products = ref([])
const isLoading = ref(false)
const isSubmitting = ref(false)
const isProcessing = ref(false)
const error = ref('')
const successMessage = ref('')
const errorMessage = ref('')

// Edit Mode
const isEditMode = ref(false)
const editForm = ref({ lines: [] })

// Due date editing (for final/overdue invoices)
const isEditingDueDate = ref(false)
const editDueDateValue = ref('')
const effectiveStatus = computed(() => {
  if (!invoice.value) return ''
  if (invoice.value.status === 'unpaid' && invoice.value.due_date && new Date() > new Date(invoice.value.due_date)) {
    return 'overdue'
  }
  return invoice.value.status
})

// Modals
const showFinalizeModal = ref(false)
const showEmailModal = ref(false)
const isSendingEmail = ref(false)
const emailForm = ref({ to: '', subject: '', message: '', cc: '', bcc: '' })

const clientEmail = computed(() => {
  if (!invoice.value) return ''
  const client = clients.value.find(c => c.id === invoice.value.client_id)
  return client?.email || ''
})

const invoiceId = computed(() => route.params.id)

// Lifecycle
onMounted(async () => {
  await Promise.all([loadClients(), loadProducts()])
  await loadInvoice()
})

// Methods
function startEditDueDate() {
  editDueDateValue.value = invoice.value.due_date ? invoice.value.due_date.split('T')[0] : ''
  isEditingDueDate.value = true
}

async function saveDueDate() {
  if (!editDueDateValue.value) return
  try {
    isProcessing.value = true
    const response = await ApiService.put(`/invoices/${invoice.value.id}/due-date`, {
      due_date: editDueDateValue.value
    })
    if (response) {
      invoice.value = { ...invoice.value, due_date: response.due_date }
      successMessage.value = 'Due date updated!'
      setTimeout(() => { successMessage.value = '' }, 3000)
    }
  } catch (err) {
    console.error('Error updating due date:', err)
    errorMessage.value = err.response?.data?.error || err.message || 'Failed to update due date'
    setTimeout(() => { errorMessage.value = '' }, 5000)
  } finally {
    isProcessing.value = false
    isEditingDueDate.value = false
  }
}

async function loadInvoice() {
  try {
    isLoading.value = true
    error.value = ''
    const response = await ApiService.getInvoice(invoiceId.value)
    if (response) {
      invoice.value = response
      invoiceLines.value = response.lines && Array.isArray(response.lines) ? response.lines : []
    } else {
      throw new Error('Invoice not found')
    }
  } catch (err) {
    if (err.response?.status === 404) error.value = 'Invoice not found'
    else if (err.response?.status === 401) error.value = 'Please log in to view invoice'
    else error.value = err.response?.data?.message || err.message || 'Failed to load invoice'
  } finally {
    isLoading.value = false
  }
}

async function loadClients() {
  try { const r = await ApiService.getClients(); clients.value = r || [] } catch (_) {}
}

async function loadProducts() {
  try { const r = await ApiService.getInventory(); products.value = r.data || [] } catch (_) {}
}

function toggleEditMode() { isEditMode.value ? cancelEdit() : startEdit() }

function startEdit() {
  editForm.value.lines = invoiceLines.value.map(l => ({
    id: l.id,
    product_id: l.product_id,
    qty: l.qty,
    catalog_price: l.catalog_price || 0,
    final_price: l.final_price,
    line_discount_type: l.line_discount_type || 'percent',
    line_discount_value: l.line_discount_value || 0,
    tax_rate: l.tax_rate || 0
  }))
  if (!editForm.value.lines.length) {
    editForm.value.lines.push({
      product_id: '',
      qty: 1,
      catalog_price: 0,
      final_price: 0,
      line_discount_type: 'percent',
      line_discount_value: 0,
      tax_rate: 0
    })
  }
  isEditMode.value = true
}

function cancelEdit() {
  isEditMode.value = false
  editForm.value.lines = []
}

function updateLineFromProduct(index) {
  const line = editForm.value.lines[index]
  const product = products.value.find(p => p.id === line.product_id)
  if (product) {
    line.catalog_price = parseFloat(product.catalog_price)
    line.final_price = parseFloat(product.catalog_price)
    calculateEditTotals()
  }
}

function calculateEditTotals() {
  // Recalculation handled by reactivity on line totals
}

function getEditLineTotal(line) {
  if (!line.qty || !line.final_price) return 0
  const baseTotal = line.qty * line.final_price
  let discountAmount = 0
  if (line.line_discount_value > 0) {
    if (line.line_discount_type === 'percent') {
      discountAmount = baseTotal * (line.line_discount_value / 100)
    } else {
      discountAmount = Math.min(line.line_discount_value, baseTotal)
    }
  }
  const afterDiscount = baseTotal - discountAmount
  return afterDiscount + afterDiscount * ((line.tax_rate || 0) / 100)
}

function addEditLine() {
  editForm.value.lines.push({
    product_id: '',
    qty: 1,
    catalog_price: 0,
    final_price: 0,
    line_discount_type: 'percent',
    line_discount_value: 0,
    tax_rate: defaultTaxRate.value
  })
}

function removeEditLine(index) {
  if (editForm.value.lines.length > 1) {
    editForm.value.lines.splice(index, 1)
    calculateEditTotals()
  }
}

async function saveChanges() {
  try {
    isSubmitting.value = true
    errorMessage.value = ''
    const updateData = {
      lines: editForm.value.lines.map(l => ({
        product_id: l.product_id,
        qty: l.qty,
        catalog_price: l.catalog_price,
        final_price: l.final_price,
        line_discount_type: l.line_discount_type,
        line_discount_value: l.line_discount_value || 0,
        tax_rate: l.tax_rate || 0
      }))
    }
    const response = await ApiService.updateInvoice(invoiceId.value, updateData)
    if (response?.id) {
      successMessage.value = 'Invoice updated successfully!'
      invoice.value = response
      if (response.lines && Array.isArray(response.lines)) invoiceLines.value = response.lines
      isEditMode.value = false
    } else {
      throw new Error(response?.error || response?.message || 'Failed to update invoice')
    }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || err.response?.data?.error || err.message || 'Failed to update invoice'
  } finally {
    isSubmitting.value = false
  }
}

async function confirmFinalize() {
  if (!invoice.value) return
  try {
    isProcessing.value = true
    errorMessage.value = ''
    const response = await ApiService.finalizeInvoice(invoice.value.id)
    if (response) {
      successMessage.value = 'Invoice finalized successfully!'
      invoice.value.status = 'unpaid'
      invoice.value.finalized_at = new Date().toISOString()
      closeFinalizeModal()
    } else {
      throw new Error('Failed to finalize invoice')
    }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || err.message || 'Failed to finalize invoice'
  } finally {
    isProcessing.value = false
  }
}

async function deleteInvoice() {
  if (!confirm('Are you sure you want to delete this invoice? This action cannot be undone.')) return
  try {
    const response = await ApiService.deleteInvoice(invoiceId.value)
    if (response && (response.success || response.deleted)) {
      successMessage.value = 'Invoice deleted successfully!'
      setTimeout(() => router.push('/invoices'), 2000)
    } else {
      throw new Error(response?.error || response?.message || 'Failed to delete invoice')
    }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || err.response?.data?.error || err.message || 'Failed to delete invoice'
  }
}

const printing = ref(false)

async function printInvoice() {
  if (!invoice.value) return
  printing.value = true
  try {
    const response = await ApiService.previewInvoicePdf(invoice.value.id)
    const blob = new Blob([response.data], { type: 'application/pdf' })
    const url = URL.createObjectURL(blob)
    const printWindow = window.open(url, '_blank')
    if (printWindow) {
      printWindow.addEventListener('load', () => {
        printWindow.print()
      })
    } else {
      // Fallback: if popup blocked, download the PDF instead
      const link = document.createElement('a')
      link.href = url
      link.download = `Invoice-${invoice.value.invoice_number || invoice.value.id}.pdf`
      link.click()
      URL.revokeObjectURL(url)
    }
  } catch (err) {
    console.error('Print failed:', err)
    errorMessage.value = err.response?.data?.message || 'Failed to generate PDF for printing'
  } finally {
    printing.value = false
  }
}

function emailInvoice() {
  emailForm.value = { to: clientEmail.value, subject: '', message: '', cc: '', bcc: '' }
  showEmailModal.value = true
}

function closeEmailModal() { showEmailModal.value = false }

async function confirmSendEmail() {
  try {
    isSendingEmail.value = true
    errorMessage.value = ''
    const options = {}
    if (emailForm.value.to) options.to = emailForm.value.to
    if (emailForm.value.subject) options.subject = emailForm.value.subject
    if (emailForm.value.message) options.message = emailForm.value.message
    if (emailForm.value.cc) options.cc = emailForm.value.cc
    if (emailForm.value.bcc) options.bcc = emailForm.value.bcc
    const response = await ApiService.sendInvoiceEmail(invoiceId.value, options)
    showEmailModal.value = false
    successMessage.value = response?.message || 'Invoice emailed successfully!'
    await loadInvoice()
  } catch (err) {
    errorMessage.value = err.response?.data?.message || err.message || 'Failed to send email.'
  } finally {
    isSendingEmail.value = false
  }
}

function goBack() { router.push('/invoices') }
function closeFinalizeModal() { showFinalizeModal.value = false }

function getClientName(id) {
  return clients.value.find(c => c.id === id)?.name || 'Unknown Client'
}

function getProductName(id) {
  return products.value.find(p => p.id === id)?.name || 'Unknown Product'
}

function getStatusClass(status) {
  return {
    draft: 'status-draft',
    unpaid: 'status-unpaid',
    paid: 'status-paid',
    overdue: 'status-overdue'
  }[status] || 'status-draft'
}

function formatStatus(status) {
  return { draft: 'Draft', unpaid: 'Unpaid', paid: 'Paid', overdue: 'Overdue' }[status] || status
}

function formatDate(dateString) {
  if (!dateString) return ''
  return new Date(dateString).toLocaleDateString('en-PH', { month: 'numeric', day: 'numeric', year: 'numeric' })
}

function formatDateTime(date) {
  return date.toLocaleString('en-PH')
}

function formatPrice(price) {
  const n = parseFloat(price)
  return isNaN(n) ? '0.00' : n.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
}

// Auto-clear messages
watch(() => successMessage.value, v => { if (v) setTimeout(() => successMessage.value = '', 5000) })
watch(() => errorMessage.value, v => { if (v) setTimeout(() => errorMessage.value = '', 7000) })

// ── Leave‑page guard (edit mode only) ──
const showLeaveModal = ref(false)
const savingBeforeLeave = ref(false)
let pendingRoute = null
let navigationAllowed = false

onBeforeRouteLeave((to, _from, next) => {
  if (isEditMode.value && !navigationAllowed) {
    pendingRoute = to.fullPath
    showLeaveModal.value = true
    next(false)
  } else {
    next()
  }
})

function onBeforeUnloadHandler(e) {
  if (isEditMode.value) { e.preventDefault(); e.returnValue = '' }
}
onMounted(() => window.addEventListener('beforeunload', onBeforeUnloadHandler))
onBeforeUnmount(() => window.removeEventListener('beforeunload', onBeforeUnloadHandler))

function cancelLeave() {
  showLeaveModal.value = false
  pendingRoute = null
}

function confirmLeave() {
  showLeaveModal.value = false
  navigationAllowed = true
  router.push(pendingRoute || '/invoices')
}

async function saveAndLeave() {
  savingBeforeLeave.value = true
  try {
    const updateData = {
      lines: editForm.value.lines.map(l => ({
        product_id: l.product_id,
        qty: l.qty,
        catalog_price: l.catalog_price,
        final_price: l.final_price,
        line_discount_type: l.line_discount_type,
        line_discount_value: l.line_discount_value || 0,
        tax_rate: l.tax_rate || 0
      }))
    }
    const response = await ApiService.updateInvoice(invoiceId.value, updateData)
    if (response?.id) {
      showLeaveModal.value = false
      successMessage.value = 'Invoice saved successfully!'
      invoice.value = response
      if (response.lines && Array.isArray(response.lines)) invoiceLines.value = response.lines
      isEditMode.value = false
      navigationAllowed = true
      setTimeout(() => {
        router.push(pendingRoute || '/invoices')
      }, 1200)
    }
  } catch (err) {
    errorMessage.value = err.response?.data?.message || 'Failed to save changes'
    showLeaveModal.value = false
  } finally {
    savingBeforeLeave.value = false
  }
}
</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;0,9..40,800;1,9..40,400&display=swap');
</style>

<style scoped>
.invoice-detail-page {
  font-family: 'DM Sans', sans-serif;
  background: #f4f6fa;
  min-height: 100vh;
  padding: 28px 32px;
  color: #0f172a;
  display: block !important;
  grid-template-columns: none !important;
}



/* ── Eyebrow ── */
.eyebrow-label {
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: #e8674a;
  margin-bottom: 8px;
}

/* ── Header ── */
.detail-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 24px;
  flex-wrap: wrap;
  gap: 16px;
}
.header-left {
  display: flex;
  align-items: center;
  gap: 14px;
  flex-wrap: wrap;
}
.detail-header h1 {
  margin: 0;
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
}

/* ── Status Pills ── */
.status-pill,
.status-badge {
  display: inline-flex;
  align-items: center;
  padding: 5px 14px;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 600;
}
.status-draft { background: #f3f4f6; color: #374151; }
.status-unpaid { background: #fef3c7; color: #92400e; }
.status-paid { background: #d1fae5; color: #065f46; }
.status-overdue { background: #fee2e2; color: #991b1b; }

/* ── Back Button ── */
.btn-back {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 18px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  font-weight: 600;
  font-size: 14px;
  color: #374151;
  cursor: pointer;
  transition: all 0.15s ease;
  font-family: inherit;
}
.btn-back:hover { background: #f4f6fa; border-color: #d1d5db; }

/* ── Loading / Error ── */
.loading-state,
.error-state {
  text-align: center;
  padding: 60px 20px;
  color: #6b7280;
}
.spinner {
  width: 40px;
  height: 40px;
  margin: 0 auto 16px;
  border: 3px solid #e5e7eb;
  border-top: 3px solid #e8674a;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}
.spinner-sm {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top: 2px solid #fff;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }
.error-state svg { margin-bottom: 16px; }

/* ── Info Card ── */
.info-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 24px 28px;
  margin-bottom: 20px;
  box-shadow: 0 2px 8px rgba(17, 24, 39, 0.04);
}
.info-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 24px;
}
.info-block {
  display: flex;
  flex-direction: column;
  gap: 6px;
}
.info-label {
  font-size: 12px;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  color: #6b7280;
}
.info-value {
  font-size: 15px;
  font-weight: 600;
  color: #0f172a;
}

/* ── Due Date Inline Edit ── */
.due-date-edit-inline {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-top: 2px;
}
.due-date-input {
  padding: 4px 8px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 0.85rem;
  color: #1e293b;
  background: #fff;
}
.due-date-input:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.15);
}
.due-date-save, .due-date-cancel {
  width: 26px;
  height: 26px;
  display: flex;
  align-items: center;
  justify-content: center;
  border: none;
  border-radius: 5px;
  cursor: pointer;
  font-size: 14px;
  font-weight: 600;
  transition: all 0.15s;
}
.due-date-save {
  background: #10b981;
  color: #fff;
}
.due-date-save:hover { background: #059669; }
.due-date-cancel {
  background: #f3f4f6;
  color: #6b7280;
}
.due-date-cancel:hover { background: #e5e7eb; color: #ef4444; }
.due-date-edit-btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 22px;
  height: 22px;
  margin-left: 6px;
  background: transparent;
  border: 1px solid transparent;
  border-radius: 4px;
  color: #9ca3af;
  cursor: pointer;
  transition: all 0.15s;
  vertical-align: middle;
}
.due-date-edit-btn:hover {
  color: #2563eb;
  background: rgba(37, 99, 235, 0.08);
  border-color: rgba(37, 99, 235, 0.15);
}

/* ── Items Card ── */
.items-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 24px 28px;
  margin-bottom: 20px;
  box-shadow: 0 2px 8px rgba(17, 24, 39, 0.04);
}
.card-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 20px;
}
.card-header h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: #0f172a;
  display: flex;
  align-items: center;
  gap: 10px;
}

/* ── View-Mode Table ── */
.items-table {
  width: 100%;
  border-collapse: collapse;
}
.items-table th {
  text-align: left;
  padding: 13px 18px;
  font-weight: 600;
  color: #374151;
  font-size: 13px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  border-bottom: 2px solid #e5e7eb;
  background: #f9fafb;
}
.items-table th:first-child { border-radius: 8px 0 0 0; }
.items-table th:last-child { border-radius: 0 8px 0 0; }
.items-table td {
  padding: 14px 18px;
  border-bottom: 1px solid #f3f4f6;
  font-size: 14px;
  color: #374151;
  vertical-align: middle;
}
.items-table tbody tr:last-child td { border-bottom: none; }
.items-table tbody tr:hover { background: #fafbfc; }
.item-name { font-weight: 600; color: #0f172a; }
.manual-price-tag { font-size: 11px; color: #f59e0b; font-weight: 500; margin-top: 2px; }
.text-right { text-align: right; }
.amount-col { font-weight: 700; color: #e8674a; }
.muted { color: #9ca3af; }

/* ── Totals ── */
.totals-row {
  display: flex;
  justify-content: flex-end;
  margin-bottom: 16px;
}
.totals-card {
  min-width: 280px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  padding: 20px 24px;
  box-shadow: 0 2px 8px rgba(17, 24, 39, 0.04);
}
.total-line {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  font-size: 14px;
  color: #374151;
}
.total-line.grand {
  border-top: 2px solid #e5e7eb;
  margin-top: 8px;
  padding-top: 12px;
  font-weight: 800;
  font-size: 16px;
  color: #0f172a;
}

/* ── Manual Pricing Note ── */
.manual-note {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
  background: #fff7ed;
  border: 1px solid #fed7aa;
  border-radius: 10px;
  color: #ea580c;
  font-size: 13px;
  font-weight: 500;
  margin-bottom: 20px;
}

/* ── Footer Actions ── */
.footer-actions {
  display: flex;
  gap: 10px;
  flex-wrap: wrap;
}

/* ── Buttons ── */
.btn-primary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 20px;
  background: #e8674a;
  color: #fff;
  border: none;
  border-radius: 10px;
  font-weight: 700;
  font-size: 14px;
  cursor: pointer;
  font-family: inherit;
  box-shadow: 0 4px 12px rgba(232, 103, 74, 0.25);
  transition: all 0.15s ease;
}
.btn-primary:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(232, 103, 74, 0.35);
}
.btn-primary:disabled { opacity: 0.5; cursor: not-allowed; }

.btn-secondary {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 20px;
  background: #fff;
  color: #374151;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  font-weight: 600;
  font-size: 14px;
  cursor: pointer;
  font-family: inherit;
  transition: all 0.15s ease;
}
.btn-secondary:hover:not(:disabled) { background: #f4f6fa; }
.btn-secondary:disabled { opacity: 0.5; cursor: not-allowed; }
.btn-sm { padding: 7px 14px; font-size: 13px; }

.btn-danger {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 20px;
  background: #ef4444;
  color: #fff;
  border: none;
  border-radius: 10px;
  font-weight: 700;
  font-size: 14px;
  cursor: pointer;
  font-family: inherit;
  transition: all 0.15s ease;
}
.btn-danger:hover:not(:disabled) { background: #dc2626; transform: translateY(-1px); }

/* ── Edit Mode ── */
.edit-grid-header {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 0.7fr 0.8fr 0.8fr 1fr auto;
  gap: 10px;
  padding: 10px 12px;
  background: #f9fafb;
  border-radius: 8px;
  font-weight: 600;
  color: #374151;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.03em;
  margin-bottom: 10px;
}
.edit-lines {
  display: flex;
  flex-direction: column;
  gap: 8px;
  margin-bottom: 16px;
}
.edit-line-item {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 0.7fr 0.8fr 0.8fr 1fr auto;
  gap: 10px;
  align-items: center;
  padding: 10px 12px;
  border: 1px solid #e5e7eb;
  border-radius: 10px;
  background: #fff;
}
.line-total-cell {
  text-align: right;
  font-weight: 700;
  color: #e8674a;
  font-size: 14px;
}
.btn-remove {
  width: 36px;
  height: 36px;
  border: none;
  border-radius: 8px;
  background: #fef2f2;
  color: #dc2626;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s;
}
.btn-remove:hover:not(:disabled) { background: #fee2e2; }
.btn-remove:disabled { opacity: 0.4; cursor: not-allowed; }

.btn-add-line {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  border: 1px dashed #e8674a;
  background: transparent;
  color: #e8674a;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 600;
  font-size: 14px;
  font-family: inherit;
  transition: all 0.15s;
  margin-bottom: 20px;
}
.btn-add-line:hover:not(:disabled) { background: rgba(232, 103, 74, 0.04); }

.edit-actions {
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  padding-top: 16px;
  border-top: 1px solid #e5e7eb;
}

/* ── Form Inputs ── */
.form-input {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 14px;
  font-family: inherit;
  color: #0f172a;
  background: #fff;
  transition: border-color 0.2s ease;
  box-sizing: border-box;
}
.form-input:focus {
  outline: none;
  border-color: #e8674a;
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.1);
}
.form-input:read-only { background: #f9fafb; color: #6b7280; }
.form-input::placeholder { color: #9ca3af; }
textarea.form-input { resize: vertical; min-height: 80px; }

.form-group { margin-bottom: 16px; }
.form-group label {
  display: block;
  font-size: 14px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 6px;
}
.form-hint {
  display: block;
  font-size: 12px;
  color: #9ca3af;
  margin-top: 4px;
}
.form-row-half {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

/* ── Email Attachment Note ── */
.email-attachment-note {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 12px 16px;
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 10px;
  color: #0369a1;
  font-size: 13px;
  font-weight: 500;
  margin-top: 8px;
}

/* ── Modals (.gs-modal to avoid Bootstrap conflict) ── */
.gs-modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(15, 23, 42, 0.45);
  backdrop-filter: blur(4px);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
}
.gs-modal {
  background: #fff;
  border-radius: 16px;
  max-width: 520px;
  width: 100%;
  max-height: 90vh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.18);
  color: #0f172a;
}
.gs-modal-wide { max-width: 560px; }
.gs-modal-header {
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.gs-modal-header h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  display: flex;
  align-items: center;
  gap: 10px;
}
.gs-modal-close {
  width: 32px;
  height: 32px;
  border: none;
  border-radius: 8px;
  background: #f3f4f6;
  color: #6b7280;
  cursor: pointer;
  font-size: 20px;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s;
}
.gs-modal-close:hover { background: #e5e7eb; color: #374151; }
.gs-modal-body {
  padding: 24px;
  overflow-y: auto;
  flex: 1;
}
.gs-modal-footer {
  padding: 16px 24px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  gap: 10px;
  justify-content: flex-end;
  background: #f9fafb;
}
.modal-lead {
  font-size: 15px;
  color: #374151;
  margin: 0 0 20px;
}

/* ── Modal Amounts ── */
.modal-amounts {
  background: #f9fafb;
  border-radius: 10px;
  padding: 16px 20px;
  margin-bottom: 16px;
}
.modal-amount-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 6px 0;
  font-size: 14px;
  color: #374151;
}
.modal-amount-row.grand {
  border-top: 2px solid #e5e7eb;
  padding-top: 12px;
  margin-top: 8px;
  font-weight: 800;
  font-size: 16px;
  color: #0f172a;
}
.finalize-date {
  text-align: center;
  color: #6b7280;
  font-style: italic;
  font-size: 13px;
  margin-top: 8px;
}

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
  background: #fff;
  border-radius: 16px;
  padding: 32px;
  max-width: 440px;
  width: 100%;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
  text-align: center;
}
.leave-icon { margin-bottom: 16px; }
.leave-title {
  font-size: 1.2rem;
  font-weight: 700;
  color: #1e293b;
  margin-bottom: 8px;
}
.leave-message {
  font-size: 0.92rem;
  color: #64748b;
  line-height: 1.5;
  margin-bottom: 6px;
}
.leave-question {
  font-size: 0.92rem;
  font-weight: 600;
  color: #1e293b;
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
  border: 1px solid #e2e8f0;
  background: #fff;
  color: #64748b;
  transition: all 0.15s;
}
.leave-btn-cancel:hover {
  background: #f8fafc;
  border-color: #94a3b8;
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
.leave-btn-discard:hover { background: #dc2626; }
.leave-btn-draft {
  padding: 10px 20px;
  border-radius: 8px;
  font-size: 0.88rem;
  font-weight: 600;
  cursor: pointer;
  border: 1px solid transparent;
  background: #10b981;
  color: #fff;
  transition: all 0.15s;
}
.leave-btn-draft:hover { background: #059669; }
.leave-btn-draft:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

/* Transitions */
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; }

/* ── Responsive ── */
@media (max-width: 900px) {
  .invoice-detail-page { padding: 20px 16px; }
  .info-grid { grid-template-columns: repeat(2, 1fr); }
  .edit-grid-header { display: none; }
  .edit-line-item {
    grid-template-columns: 1fr;
    gap: 8px;
  }
  .footer-actions { flex-direction: column; }
}

@media (max-width: 600px) {
  .info-grid { grid-template-columns: 1fr; }
  .detail-header { flex-direction: column; align-items: flex-start; }
  .totals-row { justify-content: stretch; }
  .totals-card { min-width: auto; width: 100%; }
  .form-row-half { grid-template-columns: 1fr; }
  .leave-modal { padding: 24px; }
  .leave-actions { flex-direction: column; }
}
</style>
