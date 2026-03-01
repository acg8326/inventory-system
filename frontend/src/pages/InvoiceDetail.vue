<template>
  <div class="page">
    <div class="page-header">
      <div class="header-content">
        <h1>Invoice #INV-{{ String(invoice?.id).padStart(4, '0') }}</h1>
        <div class="header-actions">
          <span 
            class="pill" 
            :class="getStatusClass(invoice?.status)"
          >
            {{ formatStatus(invoice?.status) }}
          </span>
          <button 
            class="btn secondary" 
            @click="goBack"
          >
            <i class="bi bi-arrow-left"></i>
            Back to Invoices
          </button>
        </div>
      </div>

      <!-- Loading State -->
      <div v-if="isLoading" class="loading-state">
        <div class="spinner"></div>
        <p>Loading invoice...</p>
      </div>

      <!-- Error State -->
      <div v-else-if="error" class="error-state">
        <i class="bi bi-exclamation-triangle"></i>
        <p>{{ error }}</p>
        <button class="btn secondary" @click="loadInvoice">Retry</button>
      </div>

      <!-- Invoice Content -->
      <div v-else-if="invoice" class="invoice-content">
        <!-- Invoice Header Info -->
        <div class="section">
          <div class="invoice-info-grid">
            <div class="info-item">
              <label>Client</label>
              <span>{{ getClientName(invoice.client_id) }}</span>
            </div>
            <div class="info-item">
              <label>Created</label>
              <span>{{ formatDate(invoice.created_at) }}</span>
            </div>
            <div class="info-item">
              <label>Due Date</label>
              <span>{{ formatDate(invoice.due_date) || 'Not set' }}</span>
            </div>
            <div class="info-item">
              <label>Status</label>
              <span 
                class="badge" 
                :class="getStatusClass(invoice.status)"
              >
                {{ formatStatus(invoice.status) }}
              </span>
            </div>
          </div>
        </div>

        <!-- Line Items (Editable if draft) -->
        <div class="section card">
          <div class="section-header">
            <h2>Invoice Items</h2>
            <button 
              v-if="invoice.status === 'draft'"
              class="btn secondary"
              @click="toggleEditMode"
            >
              <i class="bi bi-pencil"></i>
              {{ isEditMode ? 'Cancel Edit' : 'Edit Invoice' }}
            </button>
          </div>

          <!-- Edit Mode -->
          <div v-if="isEditMode && invoice.status === 'draft'">
            <!-- Line Items Header -->
            <div class="line-items-header">
              <div class="grid-header">
                <span>Product</span>
                <span>Catalog Price</span>
                <span>Final Price</span>
                <span>Qty</span>
                <span>Discount %</span>
                <span>Tax Rate</span>
                <span>Total</span>
                <span>Actions</span>
              </div>
            </div>

            <!-- Editable Line Items -->
            <div class="line-items">
              <div 
                v-for="(line, index) in editForm.lines" 
                :key="index"
                class="line-item"
              >
                <div class="line-grid">
                  <!-- Product Selection -->
                  <select 
                    v-model="line.product_id" 
                    class="input"
                    @change="updateLineFromProduct(index)"
                    :disabled="isSubmitting"
                  >
                    <option value="">Choose product...</option>
                    <option 
                      v-for="product in products" 
                      :key="product.id" 
                      :value="product.id"
                    >
                      {{ product.name }}
                    </option>
                  </select>

                  <!-- Catalog Price -->
                  <input 
                    v-model.number="line.catalog_price" 
                    type="number" 
                    step="0.01"
                    min="0"
                    class="input price-input"
                    readonly
                    :disabled="isSubmitting"
                  />

                  <!-- Final Price -->
                  <input 
                    v-model.number="line.final_price" 
                    type="number" 
                    step="0.01"
                    min="0"
                    class="input price-input"
                    @input="calculateEditTotals"
                    :disabled="isSubmitting"
                  />

                  <!-- Quantity -->
                  <input 
                    v-model.number="line.qty" 
                    type="number" 
                    min="1"
                    class="input qty-input"
                    @input="calculateEditTotals"
                    :disabled="isSubmitting"
                  />

                  <!-- Line Discount -->
                  <input 
                    v-model.number="line.line_discount_value" 
                    type="number" 
                    step="0.1"
                    min="0"
                    max="100"
                    class="input discount-input"
                    @input="calculateEditTotals"
                    :disabled="isSubmitting"
                  />

                  <!-- Tax Rate -->
                  <input 
                    v-model.number="line.tax_rate" 
                    type="number" 
                    step="0.1"
                    min="0"
                    max="100"
                    class="input tax-input"
                    @input="calculateEditTotals"
                    :disabled="isSubmitting"
                  />

                  <!-- Line Total -->
                  <div class="line-total">
                    ₱{{ formatPrice(getEditLineTotal(line)) }}
                  </div>

                  <!-- Remove Button -->
                  <button 
                    type="button"
                    class="btn-remove" 
                    @click="removeEditLine(index)"
                    :disabled="isSubmitting || editForm.lines.length === 1"
                    title="Remove line item"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </div>
            </div>

            <div class="divider"></div>

            <!-- Add Line Item Button -->
            <button 
              type="button"
              class="btn-add-line" 
              @click="addEditLine"
              :disabled="isSubmitting"
            >
              <i class="bi bi-plus"></i>
              Add line item
            </button>

            <div class="divider"></div>

            <!-- Save/Cancel Buttons -->
            <div class="edit-actions">
              <button 
                class="btn secondary" 
                @click="cancelEdit"
                :disabled="isSubmitting"
              >
                Cancel
              </button>
              <button 
                class="btn primary" 
                @click="saveChanges"
                :disabled="isSubmitting"
              >
                <span v-if="isSubmitting" class="spinner"></span>
                <i v-else class="bi bi-save"></i>
                Save Changes
              </button>
            </div>
          </div>

          <!-- View Mode -->
          <div v-else>
            <div class="readonly-line-items">
              <table class="table">
                <thead>
                  <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Discount</th>
                    <th>Tax Rate</th>
                    <th>Amount</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="line in invoiceLines" :key="line.id">
                    <td>
                      <div class="item-info">
                        <strong>{{ getProductName(line.product_id) }}</strong>
                        <div v-if="line.final_price !== line.catalog_price" class="manual-price-note">
                          Manual pricing applied
                        </div>
                      </div>
                    </td>
                    <td>{{ line.qty }}</td>
                    <td>₱{{ formatPrice(line.final_price) }}</td>
                    <td>
                      <span v-if="line.line_discount_value > 0">
                        {{ line.line_discount_type === 'percent' ? line.line_discount_value + '%' : '₱' + formatPrice(line.line_discount_value) }}
                      </span>
                      <span v-else>—</span>
                    </td>
                    <td>
                      <span v-if="line.tax_rate > 0">{{ line.tax_rate }}%</span>
                      <span v-else>—</span>
                    </td>
                    <td class="amount">₱{{ formatPrice(line.qty * line.final_price) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>

        <!-- Totals Section -->
        <div class="section">
          <div class="totals-container">
            <div class="totals">
              <div class="totals-grid">
                <div class="total-row">
                  <span>Subtotal</span>
                  <span>₱{{ formatPrice(invoice.subtotal) }}</span>
                </div>
                <div class="total-row">
                  <span>Discount</span>
                  <span>−₱{{ formatPrice(invoice.discount_total) }}</span>
                </div>
                <div class="total-row">
                  <span>Tax</span>
                  <span>₱{{ formatPrice(invoice.tax_total) }}</span>
                </div>
                <div class="total-row grand-total">
                  <span>Total</span>
                  <span>₱{{ formatPrice(invoice.grand_total) }}</span>
                </div>
              </div>
              
              <div v-if="invoice.has_manual_pricing" class="manual-pricing-note">
                <i class="bi bi-info-circle"></i>
                This invoice includes manual pricing adjustments
              </div>
            </div>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="footer-actions">
          <button 
            v-if="invoice.status === 'draft'"
            class="btn secondary" 
            @click="toggleEditMode"
          >
            <i class="bi bi-pencil"></i>
            Edit Invoice
          </button>
          
          <button 
            v-if="invoice.status === 'draft'"
            class="btn primary" 
            @click="showFinalizeModal = true"
          >
            <i class="bi bi-check-circle"></i>
            Finalize Invoice
          </button>
          
          <button 
            class="btn secondary" 
            @click="printInvoice"
          >
            <i class="bi bi-printer"></i>
            Print
          </button>
          
          <button 
            class="btn secondary" 
            @click="emailInvoice"
          >
            <i class="bi bi-envelope"></i>
            Email
          </button>
          
          <button 
            v-if="invoice.status === 'draft'"
            class="btn danger" 
            @click="deleteInvoice"
          >
            <i class="bi bi-trash"></i>
            Delete
          </button>
        </div>
      </div>
    </div>

    <!-- Finalize Confirmation Modal -->
    <div v-if="showFinalizeModal" class="modal-overlay" @click="closeFinalizeModal">
      <div class="modal" @click.stop>
        <div class="modal-header">
          <h2>Finalize Invoice</h2>
          <button class="btn-close" @click="closeFinalizeModal">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body">
          <p class="lead">Are you sure you want to finalize this invoice?</p>
          <div class="amounts">
            <div class="amounts-row">
              <span>Subtotal</span>
              <strong>₱{{ formatPrice(invoice?.subtotal) }}</strong>
            </div>
            <div class="amounts-row">
              <span>Discount</span>
              <strong>−₱{{ formatPrice(invoice?.discount_total) }}</strong>
            </div>
            <div class="amounts-row">
              <span>Tax</span>
              <strong>₱{{ formatPrice(invoice?.tax_total) }}</strong>
            </div>
            <div class="amounts-row total-row">
              <span>Total</span>
              <span>₱{{ formatPrice(invoice?.grand_total) }}</span>
            </div>
          </div>
          <div class="finalize-date">
            Finalizing on {{ formatDateTime(new Date()) }}
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn secondary" @click="closeFinalizeModal" :disabled="isProcessing">
            Cancel
          </button>
          <button 
            class="btn primary" 
            @click="confirmFinalize"
            :disabled="isProcessing"
          >
            <span v-if="isProcessing" class="spinner"></span>
            Finalize Invoice
          </button>
        </div>
      </div>
    </div>

    <!-- Email Invoice Modal -->
    <div v-if="showEmailModal" class="modal-overlay" @click="closeEmailModal">
      <div class="modal email-modal" @click.stop>
        <div class="modal-header">
          <h2><i class="bi bi-envelope"></i> Email Invoice</h2>
          <button class="btn-close" @click="closeEmailModal">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body">
          <p class="lead">Send Invoice #INV-{{ String(invoice?.id).padStart(4, '0') }} to the client via email.</p>

          <div class="form-group">
            <label for="emailTo">To</label>
            <input
              id="emailTo"
              v-model="emailForm.to"
              type="email"
              class="form-control"
              :placeholder="clientEmail || 'Client email'"
            />
            <small class="form-hint" v-if="clientEmail">Default: {{ clientEmail }}</small>
          </div>

          <div class="form-group">
            <label for="emailSubject">Subject (optional)</label>
            <input
              id="emailSubject"
              v-model="emailForm.subject"
              type="text"
              class="form-control"
              placeholder="Leave blank to use default subject"
            />
          </div>

          <div class="form-group">
            <label for="emailMessage">Message (optional)</label>
            <textarea
              id="emailMessage"
              v-model="emailForm.message"
              class="form-control"
              rows="4"
              placeholder="Leave blank to use default message"
            ></textarea>
          </div>

          <div class="form-row">
            <div class="form-group half">
              <label for="emailCc">CC (optional)</label>
              <input
                id="emailCc"
                v-model="emailForm.cc"
                type="email"
                class="form-control"
                placeholder="CC email address"
              />
            </div>
            <div class="form-group half">
              <label for="emailBcc">BCC (optional)</label>
              <input
                id="emailBcc"
                v-model="emailForm.bcc"
                type="email"
                class="form-control"
                placeholder="BCC email address"
              />
            </div>
          </div>

          <div class="email-info">
            <i class="bi bi-paperclip"></i>
            <span>A PDF copy of the invoice will be attached automatically.</span>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn secondary" @click="closeEmailModal" :disabled="isSendingEmail">
            Cancel
          </button>
          <button
            class="btn primary"
            @click="confirmSendEmail"
            :disabled="isSendingEmail"
          >
            <span v-if="isSendingEmail" class="spinner"></span>
            <i v-else class="bi bi-send"></i>
            {{ isSendingEmail ? 'Sending...' : 'Send Email' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Success/Error Messages -->
    <div v-if="successMessage" class="alert success">
      <i class="bi bi-check-circle"></i>
      {{ successMessage }}
    </div>

    <div v-if="errorMessage" class="alert error">
      <i class="bi bi-exclamation-triangle"></i>
      {{ errorMessage }}
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted, computed, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'

const router = useRouter()
const route = useRoute()
const orgStore = useOrganizationStore()

// Default tax rate from org settings (Philippine VAT = 12%)
const defaultTaxRate = computed(() => {
  return orgStore.settings?.default_tax_rate ?? 12
})

// State Management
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
const editForm = ref({
  lines: []
})

// Modals
const showFinalizeModal = ref(false)
const showEmailModal = ref(false)
const isSendingEmail = ref(false)
const emailForm = ref({
  to: '',
  subject: '',
  message: '',
  cc: '',
  bcc: ''
})

// Computed: get client email for the current invoice
const clientEmail = computed(() => {
  if (!invoice.value) return ''
  const client = clients.value.find(c => c.id === invoice.value.client_id)
  return client?.email || ''
})

// Computed Properties
const invoiceId = computed(() => {
  return route.params.id
})

// Lifecycle
onMounted(async () => {
  // Load clients and products first
  await Promise.all([
    loadClients(),
    loadProducts()
  ])
  
  // Then load invoice (which will load invoice lines)
  await loadInvoice()
})

// Methods
const loadInvoice = async () => {
  try {
    isLoading.value = true
    error.value = ''
    
    console.log('Loading invoice ID:', invoiceId.value)
    const response = await ApiService.getInvoice(invoiceId.value)
    console.log('Invoice API response:', response)
    
    if (response) {
      invoice.value = response
      // Load invoice lines from the response if available
      if (response.lines && Array.isArray(response.lines)) {
        invoiceLines.value = response.lines
        console.log('Loaded invoice lines from response:', invoiceLines.value)
      } else {
        invoiceLines.value = []
        console.log('No invoice lines in response')
      }
    } else {
      throw new Error('Invoice not found')
    }
  } catch (err) {
    console.error('Error loading invoice:', err)
    if (err.response?.status === 404) {
      error.value = 'Invoice not found'
    } else if (err.response?.status === 401) {
      error.value = 'Please log in to view invoice'
    } else {
      error.value = err.response?.data?.message || err.message || 'Failed to load invoice'
    }
  } finally {
    isLoading.value = false
  }
}

const loadClients = async () => {
  try {
    const response = await ApiService.getClients()
    clients.value = response || []
  } catch (err) {
    console.error('Error loading clients:', err)
  }
}

const loadProducts = async () => {
  try {
    const response = await ApiService.getInventory()
    products.value = response.data || []
  } catch (err) {
    console.error('Error loading products:', err)
  }
}

const toggleEditMode = () => {
  if (isEditMode.value) {
    cancelEdit()
  } else {
    startEdit()
  }
}

const startEdit = () => {
  // Initialize edit form with current invoice lines
  editForm.value.lines = invoiceLines.value.map(line => ({
    id: line.id,
    product_id: line.product_id,
    qty: line.qty,
    catalog_price: line.catalog_price || 0,
    final_price: line.final_price,
    line_discount_type: line.line_discount_type || 'percent',
    line_discount_value: line.line_discount_value || 0,
    tax_rate: line.tax_rate || 0
  }))
  
  // If no lines, add a default line
  if (editForm.value.lines.length === 0) {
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

const cancelEdit = () => {
  isEditMode.value = false
  editForm.value.lines = []
}

const updateLineFromProduct = (index) => {
  const line = editForm.value.lines[index]
  const product = products.value.find(p => p.id === line.product_id)
  
  if (product) {
    line.catalog_price = parseFloat(product.catalog_price)
    line.final_price = parseFloat(product.catalog_price)
    calculateEditTotals()
  }
}

const calculateEditTotals = () => {
  // Simple total calculation for preview
  // In real implementation, this would call the calculation service
}

const getEditLineTotal = (line) => {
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
  const taxAmount = afterDiscount * ((line.tax_rate || 0) / 100)
  
  return afterDiscount + taxAmount
}

const addEditLine = () => {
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

const removeEditLine = (index) => {
  if (editForm.value.lines.length > 1) {
    editForm.value.lines.splice(index, 1)
    calculateEditTotals()
  }
}

const saveChanges = async () => {
  try {
    isSubmitting.value = true
    errorMessage.value = ''
    
    const updateData = {
      lines: editForm.value.lines.map(line => ({
        product_id: line.product_id,
        qty: line.qty,
        catalog_price: line.catalog_price,
        final_price: line.final_price,
        line_discount_type: line.line_discount_type,
        line_discount_value: line.line_discount_value || 0,
        tax_rate: line.tax_rate || 0
      }))
    }
    
    const response = await ApiService.updateInvoice(invoiceId.value, updateData)
    
    // API now returns the updated invoice with lines directly
    if (response && response.id) {
      successMessage.value = 'Invoice updated successfully!'
      
      // Update local state with the response
      invoice.value = response
      if (response.lines && Array.isArray(response.lines)) {
        invoiceLines.value = response.lines
      }
      
      isEditMode.value = false
      
      setTimeout(() => {
        successMessage.value = ''
      }, 3000)
    } else {
      throw new Error(response?.error || response?.message || 'Failed to update invoice')
    }
  } catch (err) {
    console.error('Error updating invoice:', err)
    errorMessage.value = err.response?.data?.message || err.response?.data?.error || err.message || 'Failed to update invoice'
  } finally {
    isSubmitting.value = false
  }
}

const confirmFinalize = async () => {
  if (!invoice.value) return
  
  try {
    isProcessing.value = true
    errorMessage.value = ''
    
    console.log('Finalizing invoice:', invoice.value.id)
    const response = await ApiService.finalizeInvoice(invoice.value.id)
    console.log('Finalize response:', response)
    
    if (response) {
      successMessage.value = 'Invoice finalized successfully!'
      invoice.value.status = 'final'
      invoice.value.finalized_at = new Date().toISOString()
      closeFinalizeModal()
      
      setTimeout(() => {
        successMessage.value = ''
      }, 3000)
    } else {
      throw new Error('Failed to finalize invoice')
    }
  } catch (err) {
    console.error('Error finalizing invoice:', err)
    errorMessage.value = err.response?.data?.message || err.message || 'Failed to finalize invoice'
  } finally {
    isProcessing.value = false
  }
}

const deleteInvoice = async () => {
  if (!confirm('Are you sure you want to delete this invoice? This action cannot be undone.')) {
    return
  }
  
  try {
    const response = await ApiService.deleteInvoice(invoiceId.value)
    
    // API returns { success: true, id: ..., deleted: true }
    if (response && (response.success || response.deleted)) {
      successMessage.value = 'Invoice deleted successfully!'
      setTimeout(() => {
        router.push('/invoices')
      }, 2000)
    } else {
      throw new Error(response?.error || response?.message || 'Failed to delete invoice')
    }
  } catch (err) {
    console.error('Error deleting invoice:', err)
    errorMessage.value = err.response?.data?.message || err.response?.data?.error || err.message || 'Failed to delete invoice'
  }
}

const printInvoice = () => {
  // TODO: Implement print functionality
  successMessage.value = 'Print functionality coming soon!'
  setTimeout(() => {
    successMessage.value = ''
  }, 3000)
}

const emailInvoice = () => {
  // Pre-fill with client email
  emailForm.value = {
    to: clientEmail.value,
    subject: '',
    message: '',
    cc: '',
    bcc: ''
  }
  showEmailModal.value = true
}

const closeEmailModal = () => {
  showEmailModal.value = false
}

const confirmSendEmail = async () => {
  try {
    isSendingEmail.value = true
    errorMessage.value = ''

    // Build options — only send non-empty fields
    const options = {}
    if (emailForm.value.to) options.to = emailForm.value.to
    if (emailForm.value.subject) options.subject = emailForm.value.subject
    if (emailForm.value.message) options.message = emailForm.value.message
    if (emailForm.value.cc) options.cc = emailForm.value.cc
    if (emailForm.value.bcc) options.bcc = emailForm.value.bcc

    const response = await ApiService.sendInvoiceEmail(invoiceId.value, options)

    showEmailModal.value = false
    successMessage.value = response?.message || 'Invoice emailed successfully!'

    // Reload invoice to reflect any status change (draft → sent)
    await loadInvoice()

    setTimeout(() => {
      successMessage.value = ''
    }, 5000)
  } catch (err) {
    console.error('Error sending invoice email:', err)
    errorMessage.value = err.response?.data?.message || err.message || 'Failed to send email. Please try again.'
    setTimeout(() => {
      errorMessage.value = ''
    }, 5000)
  } finally {
    isSendingEmail.value = false
  }
}

const goBack = () => {
  router.push('/invoices')
}

const closeFinalizeModal = () => {
  showFinalizeModal.value = false
}

// Helper Functions
const getClientName = (clientId) => {
  const client = clients.value.find(c => c.id === clientId)
  return client ? client.name : 'Unknown Client'
}

const getProductName = (productId) => {
  const product = products.value.find(p => p.id === productId)
  return product ? product.name : 'Unknown Product'
}

const getStatusClass = (status) => {
  const statusClasses = {
    draft: 'secondary',
    final: 'warning',
    paid: 'success',
    overdue: 'danger'
  }
  return statusClasses[status] || 'secondary'
}

const formatStatus = (status) => {
  const statusLabels = {
    draft: 'Draft',
    final: 'Final', 
    paid: 'Paid',
    overdue: 'Overdue'
  }
  return statusLabels[status] || status
}

const formatDate = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  return date.toLocaleDateString()
}

const formatDateTime = (date) => {
  return date.toLocaleString()
}

const formatPrice = (price) => {
  const numPrice = parseFloat(price)
  return isNaN(numPrice) ? '0.00' : numPrice.toFixed(2)
}

// Clear messages after timeout
watch(() => successMessage.value, (newValue) => {
  if (newValue) {
    setTimeout(() => {
      successMessage.value = ''
    }, 5000)
  }
})

watch(() => errorMessage.value, (newValue) => {
  if (newValue) {
    setTimeout(() => {
      errorMessage.value = ''
    }, 7000)
  }
})
</script>

<style scoped>
.page {
  width: 100%;
  padding: 0;
  font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
  background: transparent;
  min-height: 100vh;
  color: #1f2937;
  /* Override global grid layout */
  display: block !important;
  grid-template-columns: none !important;
}

/* Header */
.page-header {
  background: #ffffff;
  border-radius: 0;
  padding: 2rem;
  box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.1);
  margin: 0 0 1rem 0;
  border: none;
  border-bottom: 1px solid #e5e7eb;
}

.header-content {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 2rem;
  flex-wrap: wrap;
  gap: 1rem;
}

.page-header h1 {
  margin: 0;
  font-size: 2rem;
  font-weight: 700;
  color: #1f2937;
}

.header-actions {
  display: flex;
  align-items: center;
  gap: 1rem;
}

/* Pills */
.pill {
  display: inline-flex;
  align-items: center;
  padding: 0.5rem 1rem;
  border-radius: 20px;
  font-size: 0.875rem;
  font-weight: 500;
  text-transform: capitalize;
}

.pill.secondary {
  background: #f3f4f6;
  color: #374151;
}

.pill.warning {
  background: #fef3c7;
  color: #92400e;
}

.pill.success {
  background: #d1fae5;
  color: #065f46;
}

.pill.danger {
  background: #fee2e2;
  color: #991b1b;
}

/* Sections */
.section {
  background: #ffffff;
  border-radius: 0;
  padding: 0 0 2rem 0;
  margin-bottom: 2rem;
}

.section.card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 2rem;
  box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.1);
}

.section-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 1.5rem;
}

.section h2 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 600;
  color: #1f2937;
}

/* Invoice Info Grid */
.invoice-info-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
  background: #f9fafb;
  padding: 1.5rem;
  border-radius: 8px;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.info-item label {
  font-weight: 500;
  color: #6b7280;
  font-size: 0.875rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.info-item span {
  font-weight: 500;
  color: #1f2937;
}

/* Loading, Error States */
.loading-state, .error-state {
  text-align: center;
  padding: 4rem 2rem;
  color: #6b7280;
}

.loading-state .spinner {
  width: 3rem;
  height: 3rem;
  margin: 0 auto 1rem;
  border: 3px solid #f3f4f6;
  border-top: 3px solid #ff6b5f;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

.error-state i {
  font-size: 3rem;
  color: #ef4444;
  margin-bottom: 1rem;
}

/* Edit Mode Styles (reuse from NewInvoice) */
.line-items-header {
  margin-bottom: 1rem;
}

.grid-header {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr 1fr auto;
  gap: 0.75rem;
  padding: 0.75rem;
  background: #f9fafb;
  border-radius: 8px;
  font-weight: 600;
  color: #374151;
  font-size: 0.875rem;
}

.line-items {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.line-item {
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 0.75rem;
  background: #ffffff;
}

.line-grid {
  display: grid;
  grid-template-columns: 2fr 1fr 1fr 1fr 1fr 1fr 1fr auto;
  gap: 0.75rem;
  align-items: center;
}

.price-input, .qty-input, .discount-input, .tax-input {
  text-align: right;
}

.line-total {
  text-align: right;
  font-weight: 600;
  color: #059669;
  padding: 0.5rem;
}

.btn-remove {
  width: 2.5rem;
  height: 2.5rem;
  border: none;
  border-radius: 6px;
  background: #fee2e2;
  color: #dc2626;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
}

.btn-remove:hover:not(:disabled) {
  background: #fecaca;
}

.btn-remove:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.divider {
  height: 1px;
  background: #e5e7eb;
  margin: 1.5rem 0;
}

.btn-add-line {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1rem;
  border: 1px dashed #ff6b5f;
  background: transparent;
  color: #ff6b5f;
  border-radius: 8px;
  cursor: pointer;
  transition: all 0.2s;
  font-weight: 500;
}

.btn-add-line:hover:not(:disabled) {
  background: rgba(255, 107, 95, 0.05);
}

.edit-actions {
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
}

/* Read-only line items */
.readonly-line-items {
  overflow-x: auto;
}

.table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 1rem;
}

.table th {
  text-align: left;
  padding: 1rem;
  font-weight: 600;
  color: #374151;
  border-bottom: 2px solid #e5e7eb;
  background: #f9fafb;
}

.table td {
  padding: 1rem;
  border-bottom: 1px solid #e5e7eb;
  vertical-align: middle;
}

.item-info strong {
  display: block;
  color: #1f2937;
  margin-bottom: 0.25rem;
}

.manual-price-note {
  font-size: 0.75rem;
  color: #f59e0b;
  font-style: italic;
}

.amount {
  color: #059669;
  font-weight: 600;
}

/* Totals */
.totals-container {
  display: flex;
  justify-content: flex-end;
}

.totals {
  min-width: 300px;
}

.totals-grid {
  background: #f9fafb;
  border-radius: 8px;
  padding: 1.5rem;
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 0;
}

.total-row.grand-total {
  border-top: 2px solid #e5e7eb;
  padding-top: 1rem;
  font-weight: 600;
  font-size: 1.125rem;
  color: #1f2937;
}

.manual-pricing-note {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  margin-top: 1rem;
  padding: 0.75rem;
  background: #fff7ed;
  border: 1px solid #fed7aa;
  border-radius: 8px;
  color: #ea580c;
  font-size: 0.875rem;
}

/* Action Buttons */
.footer-actions {
  display: flex;
  gap: 1rem;
  flex-wrap: wrap;
  margin-top: 2rem;
}

/* Form Elements */
.input {
  width: 100%;
  padding: 0.75rem;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 1rem;
  transition: all 0.2s;
  background: #ffffff;
  color: #1f2937;
}

.input:focus {
  outline: none;
  border-color: #ff6b5f;
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

.input:read-only {
  background: #f9fafb;
  color: #6b7280;
}

/* Buttons */
.btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1.5rem;
  border: none;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  text-decoration: none;
  font-size: 0.875rem;
}

.btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn.primary {
  background: #ff6b5f;
  color: white;
}

.btn.primary:hover:not(:disabled) {
  background: #ff5a4d;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(255, 107, 95, 0.3);
}

.btn.secondary {
  background: #f3f4f6;
  color: #374151;
}

.btn.secondary:hover:not(:disabled) {
  background: #e5e7eb;
}

.btn.danger {
  background: #ef4444;
  color: white;
}

.btn.danger:hover:not(:disabled) {
  background: #dc2626;
}

/* Badges */
.badge {
  display: inline-flex;
  align-items: center;
  padding: 0.375rem 0.75rem;
  border-radius: 6px;
  font-size: 0.875rem;
  font-weight: 500;
  text-transform: capitalize;
}

.badge.secondary {
  background: #f3f4f6;
  color: #374151;
}

.badge.warning {
  background: #fef3c7;
  color: #92400e;
}

.badge.success {
  background: #d1fae5;
  color: #065f46;
}

.badge.danger {
  background: #fee2e2;
  color: #991b1b;
}

/* Modals (same as Invoices.vue) */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 1rem;
}

.modal {
  background: #ffffff;
  border-radius: 12px;
  box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
  max-width: 600px;
  width: 100%;
  max-height: 90vh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  color: #1f2937;
  border: 1px solid #e5e7eb;
}

.modal-header {
  padding: 1.5rem 2rem;
  border-bottom: 1px solid #e5e7eb;
  display: flex;
  align-items: center;
  justify-content: space-between;
  flex-shrink: 0;
}

.modal-header h2 {
  margin: 0;
  font-size: 1.5rem;
  font-weight: 600;
  color: #1f2937;
}

.btn-close {
  width: 2.5rem;
  height: 2.5rem;
  border: none;
  border-radius: 6px;
  background: #f3f4f6;
  color: #6b7280;
  cursor: pointer;
  transition: all 0.2s;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.25rem;
}

.btn-close:hover {
  background: #e5e7eb;
  color: #374151;
}

.modal-body {
  padding: 2rem;
  overflow-y: auto;
  flex: 1;
}

.modal-footer {
  padding: 1.5rem 2rem;
  border-top: 1px solid #e5e7eb;
  display: flex;
  gap: 1rem;
  justify-content: flex-end;
  flex-shrink: 0;
}

.lead {
  font-size: 1.125rem;
  margin: 0 0 1.5rem;
  color: #374151;
}

.amounts {
  background: #f9fafb;
  border-radius: 8px;
  padding: 1.5rem;
  margin-bottom: 1rem;
}

.amounts-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 0;
}

.amounts-row.total-row {
  border-top: 2px solid #e5e7eb;
  padding-top: 1rem;
  margin-top: 1rem;
  font-weight: 600;
  font-size: 1.125rem;
}

.finalize-date {
  text-align: center;
  color: #6b7280;
  font-style: italic;
  font-size: 0.875rem;
}

/* Email Modal */
.email-modal {
  max-width: 560px;
}

.email-modal .modal-header h2 {
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.form-group {
  margin-bottom: 1rem;
}

.form-group label {
  display: block;
  font-size: 0.875rem;
  font-weight: 600;
  color: #374151;
  margin-bottom: 0.375rem;
}

.form-control {
  width: 100%;
  padding: 0.625rem 0.75rem;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 0.875rem;
  color: #1f2937;
  background: #fff;
  transition: border-color 0.2s, box-shadow 0.2s;
  box-sizing: border-box;
}

.form-control:focus {
  outline: none;
  border-color: #ff6b5f;
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.15);
}

.form-control::placeholder {
  color: #9ca3af;
}

textarea.form-control {
  resize: vertical;
  min-height: 80px;
}

.form-hint {
  display: block;
  font-size: 0.75rem;
  color: #9ca3af;
  margin-top: 0.25rem;
}

.form-row {
  display: flex;
  gap: 1rem;
}

.form-group.half {
  flex: 1;
}

.email-info {
  display: flex;
  align-items: center;
  gap: 0.5rem;
  padding: 0.75rem 1rem;
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 6px;
  color: #0369a1;
  font-size: 0.8125rem;
  margin-top: 0.5rem;
}

/* Alerts */
.alert {
  position: fixed;
  top: 2rem;
  right: 2rem;
  padding: 1rem 1.5rem;
  border-radius: 8px;
  box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
  z-index: 1001;
  display: flex;
  align-items: center;
  gap: 0.75rem;
  max-width: 400px;
  font-weight: 500;
}

.alert.success {
  background: #d1fae5;
  color: #065f46;
  border: 1px solid #a7f3d0;
}

.alert.error {
  background: #fee2e2;
  color: #991b1b;
  border: 1px solid #fca5a5;
}

.alert i {
  font-size: 1.25rem;
}

/* Animations */
@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

.spinner {
  width: 1rem;
  height: 1rem;
  border: 2px solid transparent;
  border-top: 2px solid currentColor;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

/* Responsive */
@media (max-width: 768px) {
  .page-header {
    padding: 1.5rem;
  }
  
  .section.card {
    padding: 1.5rem;
  }
  
  .header-content {
    flex-direction: column;
    align-items: stretch;
  }
  
  .header-actions {
    justify-content: space-between;
  }
  
  .invoice-info-grid {
    grid-template-columns: 1fr;
  }
  
  .line-grid, .grid-header {
    grid-template-columns: 1fr;
    gap: 0.5rem;
  }
  
  .grid-header {
    display: none;
  }
  
  .readonly-line-items {
    font-size: 0.875rem;
  }
  
  .footer-actions {
    flex-direction: column;
  }
  
  .totals-container {
    justify-content: stretch;
  }
  
  .totals {
    min-width: auto;
  }
}
</style>