<template>
  <div class="page">
    <div class="page-header">
      <h1>Invoices</h1>
      
      <div class="toolbar">
        <div class="tabs">
          <button 
            class="tab" 
            :class="{ active: activeTab === 'draft' }"
            @click="activeTab = 'draft'"
          >
            Draft
          </button>
          <button 
            class="tab" 
            :class="{ active: activeTab === 'final' }"
            @click="activeTab = 'final'"
          >
            Final
          </button>
          <button 
            class="tab" 
            :class="{ active: activeTab === 'paid' }"
            @click="activeTab = 'paid'"
          >
            Paid
          </button>
          <button 
            class="tab" 
            :class="{ active: activeTab === 'overdue' }"
            @click="activeTab = 'overdue'"
          >
            Overdue
          </button>
        </div>
        
        <div class="filters">
          <input 
            v-model="filters.startDate" 
            type="date" 
            class="input filter-input"
            placeholder="Start date" 
          />
          <select v-model="filters.clientId" class="input filter-input">
            <option value="">All Clients</option>
            <option v-for="client in clients" :key="client.id" :value="client.id">
              {{ client.name }}
            </option>
          </select>
        </div>
      </div>

      <div class="section">
        <h2>Invoices</h2>
        
        <!-- Loading State -->
        <div v-if="isLoading" class="loading-state">
          <div class="spinner"></div>
          <p>Loading invoices...</p>
        </div>

        <!-- Error State -->
        <div v-else-if="error" class="error-state">
          <i class="bi bi-exclamation-triangle"></i>
          <p>{{ error }}</p>
          <button class="btn secondary" @click="loadInvoices">Retry</button>
        </div>

        <!-- Empty State -->
        <div v-else-if="filteredInvoices.length === 0" class="empty-state">
          <i class="bi bi-receipt"></i>
          <h3>No invoices yet</h3>
          <p>Create your first invoice to get started</p>
          <button class="btn primary" @click="createNewInvoice">
            <i class="bi bi-plus"></i>
            Create Invoice
          </button>
        </div>

        <!-- Invoices Table -->
        <table v-else class="table">
          <thead>
            <tr>
              <th>Invoice #</th>
              <th>Client</th>
              <th>Status</th>
              <th>Amount</th>
              <th>Date</th>
              <th>Due Date</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="invoice in filteredInvoices" :key="invoice.id">
              <td>
                <strong class="invoice-number">INV-{{ String(invoice.id).padStart(4, '0') }}</strong>
              </td>
              <td>
                <div class="client-info">
                  {{ getClientName(invoice.client_id) }}
                </div>
              </td>
              <td>
                <span 
                  class="badge" 
                  :class="getStatusClass(invoice.effective_status || invoice.status)"
                >
                  {{ formatStatus(invoice.effective_status || invoice.status) }}
                </span>
              </td>
              <td>
                <strong class="amount">₱{{ formatPrice(invoice.grand_total) }}</strong>
              </td>
              <td>{{ formatDate(invoice.invoice_date || invoice.created_at) }}</td>
              <td>{{ formatDate(invoice.due_date) || '—' }}</td>
              <td>
                <div class="actions">
                  <button 
                    class="icon-btn" 
                    @click="viewInvoice(invoice)"
                    title="View Invoice"
                  >
                    <i class="bi bi-eye"></i>
                  </button>
                  <button 
                    v-if="invoice.status === 'draft'"
                    class="icon-btn" 
                    @click="editInvoice(invoice)"
                    title="Edit Invoice"
                  >
                    <i class="bi bi-pencil"></i>
                  </button>
                  <button 
                    v-if="invoice.status === 'draft'"
                    class="icon-btn" 
                    @click="finalizeInvoice(invoice)"
                    title="Finalize Invoice"
                  >
                    <i class="bi bi-check-circle"></i>
                  </button>
                  <button 
                    v-if="invoice.status === 'final'"
                    class="icon-btn success" 
                    @click="markAsPaid(invoice)"
                    title="Mark as Paid"
                  >
                    <i class="bi bi-cash-coin"></i>
                  </button>
                  <button 
                    class="icon-btn" 
                    @click="printInvoice(invoice)"
                    title="Print Invoice"
                  >
                    <i class="bi bi-printer"></i>
                  </button>
                  <button 
                    class="icon-btn" 
                    @click="emailInvoice(invoice)"
                    title="Email Invoice"
                  >
                    <i class="bi bi-envelope"></i>
                  </button>
                  <button 
                    v-if="invoice.status === 'draft'"
                    class="icon-btn danger" 
                    @click="deleteInvoice(invoice)"
                    title="Delete Invoice"
                  >
                    <i class="bi bi-trash"></i>
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <div class="table-footer">
          <div class="summary-stats">
            <div class="stat">
              <span class="stat-label">Total Invoices:</span>
              <span class="stat-value">{{ filteredInvoices.length }}</span>
            </div>
            <div class="stat">
              <span class="stat-label">Total Amount:</span>
              <span class="stat-value">₱{{ formatPrice(totalAmount) }}</span>
            </div>
          </div>
          
          <div class="action-buttons">
            <button v-if="canBulkImport" class="btn secondary" @click="showImportModal = true">
              <i class="bi bi-upload"></i>
              Import CSV
            </button>
            <div v-else class="upgrade-hint-badge" title="Upgrade to Growth plan for CSV import">
              <i class="bi bi-lock"></i>
              Import CSV
              <span class="badge-text">Growth</span>
            </div>
            <button class="btn primary" @click="createNewInvoice">
              <i class="bi bi-plus"></i>
              Create New
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Invoice Details Modal -->
    <div v-if="showInvoiceModal" class="modal-overlay" @click="closeModal">
      <div class="modal large" @click.stop>
        <div class="modal-header">
          <h2>Invoice #INV-{{ String(selectedInvoice?.id).padStart(4, '0') }}</h2>
          <span 
            class="pill" 
            :class="getStatusClass(selectedInvoice?.effective_status || selectedInvoice?.status)"
          >
            {{ formatStatus(selectedInvoice?.effective_status || selectedInvoice?.status) }}
          </span>
          <button class="btn-close" @click="closeModal">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body">
          <div class="invoice-details">
            <!-- Invoice Header Info -->
            <div class="detail-section">
              <div class="invoice-header-grid">
                <div class="detail-item">
                  <label>Client</label>
                  <span>{{ getClientName(selectedInvoice?.client_id) }}</span>
                </div>
                <div class="detail-item">
                  <label>Invoice Date</label>
                  <span>{{ formatDate(selectedInvoice?.invoice_date || selectedInvoice?.created_at) }}</span>
                </div>
                <div class="detail-item">
                  <label>Due Date</label>
                  <span>{{ formatDate(selectedInvoice?.due_date) || 'Not set' }}</span>
                </div>
                <div class="detail-item">
                  <label>Status</label>
                  <span 
                    class="badge" 
                    :class="getStatusClass(selectedInvoice?.effective_status || selectedInvoice?.status)"
                  >
                    {{ formatStatus(selectedInvoice?.effective_status || selectedInvoice?.status) }}
                  </span>
                </div>
              </div>
            </div>

            <!-- Line Items -->
            <div class="detail-section">
              <h3>Line Items</h3>
              <div v-if="invoiceLines.length === 0" class="empty-message">
                Loading line items...
              </div>
              <table v-else class="table">
                <thead>
                  <tr>
                    <th>Item</th>
                    <th>Qty</th>
                    <th>Unit Price</th>
                    <th>Amount</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="line in invoiceLines" :key="line.id">
                    <td>{{ getProductName(line.product_id) }}</td>
                    <td>{{ line.qty }}</td>
                    <td>₱{{ formatPrice(line.final_price) }}</td>
                    <td>₱{{ formatPrice(line.qty * line.final_price) }}</td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Totals -->
            <div class="detail-section">
              <div class="totals">
                <div class="totals-grid">
                  <div class="total-row">
                    <span>Subtotal</span>
                    <span>₱{{ formatPrice(selectedInvoice?.subtotal) }}</span>
                  </div>
                  <div class="total-row">
                    <span>Discount</span>
                    <span>−₱{{ formatPrice(selectedInvoice?.discount_total) }}</span>
                  </div>
                  <div class="total-row">
                    <span>Tax</span>
                    <span>₱{{ formatPrice(selectedInvoice?.tax_total) }}</span>
                  </div>
                  <div class="total-row grand-total">
                    <span>Total</span>
                    <span>₱{{ formatPrice(selectedInvoice?.grand_total) }}</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button 
            v-if="selectedInvoice?.status === 'draft'"
            class="btn secondary" 
            @click="editInvoice(selectedInvoice)"
          >
            <i class="bi bi-pencil"></i>
            Edit
          </button>
          <button 
            v-if="selectedInvoice?.status === 'draft'"
            class="btn primary" 
            @click="finalizeInvoice(selectedInvoice)"
          >
            <i class="bi bi-check-circle"></i>
            Finalize
          </button>
          <button class="btn secondary" @click="printInvoice(selectedInvoice)">
            <i class="bi bi-printer"></i>
            Print
          </button>
          <button class="btn secondary" @click="emailInvoice(selectedInvoice)">
            <i class="bi bi-envelope"></i>
            Email
          </button>
          <button class="btn secondary" @click="closeModal">
            Close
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
              <strong>₱{{ formatPrice(invoiceToFinalize?.subtotal) }}</strong>
            </div>
            <div class="amounts-row">
              <span>Discount</span>
              <strong>−₱{{ formatPrice(invoiceToFinalize?.discount_total) }}</strong>
            </div>
            <div class="amounts-row">
              <span>Tax</span>
              <strong>₱{{ formatPrice(invoiceToFinalize?.tax_total) }}</strong>
            </div>
            <div class="amounts-row total-row">
              <span>Total</span>
              <span>₱{{ formatPrice(invoiceToFinalize?.grand_total) }}</span>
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
          <h2>Email Invoice</h2>
          <button class="btn-close" @click="closeEmailModal">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body">
          <p class="lead">Send invoice #INV-{{ String(selectedInvoiceForEmail?.id).padStart(4, '0') }} to client</p>
          
          <form @submit.prevent="sendInvoiceEmail" class="email-form">
            <div class="field">
              <label for="emailTo">To *</label>
              <input
                id="emailTo"
                v-model="emailForm.to"
                type="email"
                placeholder="client@example.com"
                required
                :disabled="isSendingEmail"
              />
            </div>
            
            <div class="field-row">
              <div class="field">
                <label for="emailCc">CC</label>
                <input
                  id="emailCc"
                  v-model="emailForm.cc"
                  type="email"
                  placeholder="cc@example.com"
                  :disabled="isSendingEmail"
                />
              </div>
              
              <div class="field">
                <label for="emailBcc">BCC</label>
                <input
                  id="emailBcc"
                  v-model="emailForm.bcc"
                  type="email"
                  placeholder="bcc@example.com"
                  :disabled="isSendingEmail"
                />
              </div>
            </div>
            
            <div class="field">
              <label for="emailSubject">Subject</label>
              <input
                id="emailSubject"
                v-model="emailForm.subject"
                type="text"
                placeholder="Invoice from your company"
                :disabled="isSendingEmail"
              />
              <div class="field-help">Leave blank to use default subject</div>
            </div>
            
            <div class="field">
              <label for="emailMessage">Custom Message (Optional)</label>
              <textarea
                id="emailMessage"
                v-model="emailForm.message"
                rows="4"
                placeholder="Add a personal message to the email..."
                :disabled="isSendingEmail"
              ></textarea>
              <div class="field-help">Leave blank to use default professional email template</div>
            </div>
            
            <div class="email-info">
              <i class="bi bi-paperclip"></i>
              <span>The invoice PDF will be automatically attached to this email.</span>
            </div>
          </form>
        </div>

        <div class="modal-footer">
          <button class="btn secondary" @click="closeEmailModal" :disabled="isSendingEmail">
            Cancel
          </button>
          <button 
            class="btn primary" 
            @click="sendInvoiceEmail"
            :disabled="isSendingEmail || !emailForm.to"
          >
            <span v-if="isSendingEmail" class="spinner-small"></span>
            <i v-else class="bi bi-send"></i>
            Send Email
          </button>
        </div>
      </div>
    </div>

    <!-- CSV Import Modal -->
    <div v-if="showImportModal" class="modal-overlay" @click="closeImportModal">
      <div class="modal import-modal" @click.stop>
        <div class="modal-header">
          <h2>Import Invoices from CSV</h2>
          <button class="btn-close" @click="closeImportModal">
            <i class="bi bi-x"></i>
          </button>
        </div>
        
        <div class="modal-body">
          <!-- Step 1: Upload -->
          <div v-if="importStep === 'upload'" class="import-step">
            <div class="import-instructions">
              <h3>Upload your CSV file</h3>
              <p>Your CSV file should include invoice details with one row per line item. Invoices with the same invoice_number will be grouped together.</p>
              
              <a 
                :href="apiBaseUrl + '/import/template/invoices'"
                class="btn secondary download-template-btn"
                download
              >
                <i class="bi bi-download"></i>
                Download Template
              </a>
            </div>
            
            <div 
              class="file-drop-zone"
              :class="{ 'drag-over': isDragOver }"
              @dragover.prevent="isDragOver = true"
              @dragleave.prevent="isDragOver = false"
              @drop.prevent="handleFileDrop"
            >
              <i class="bi bi-cloud-upload"></i>
              <p>Drag and drop your CSV file here, or</p>
              <label class="file-input-label">
                <input 
                  type="file" 
                  accept=".csv,.txt"
                  @change="handleFileSelect"
                  ref="fileInput"
                />
                <span class="btn primary">Choose File</span>
              </label>
              <p v-if="importFile" class="selected-file">
                <i class="bi bi-file-earmark-text"></i>
                {{ importFile.name }}
              </p>
            </div>
            
            <div v-if="importFile" class="import-actions">
              <button class="btn secondary" @click="importFile = null">Clear</button>
              <button class="btn primary" @click="previewImport" :disabled="isImporting">
                <span v-if="isImporting" class="spinner-small"></span>
                Preview Import
              </button>
            </div>
          </div>
          
          <!-- Step 2: Preview -->
          <div v-if="importStep === 'preview'" class="import-step">
            <div class="import-preview-header">
              <h3>Preview Import</h3>
              <p>{{ importPreviewData.total_count }} records found. Showing first {{ importPreviewData.preview_count }}.</p>
            </div>
            
            <div class="preview-table-wrapper">
              <table class="preview-table">
                <thead>
                  <tr>
                    <th v-for="header in importPreviewData.headers" :key="header">
                      {{ header }}
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(record, index) in importPreviewData.records" :key="index">
                    <td v-for="header in importPreviewData.headers" :key="header">
                      {{ record[header] || '—' }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
            
            <div class="import-actions">
              <button class="btn secondary" @click="importStep = 'upload'">Back</button>
              <button class="btn primary" @click="executeImport" :disabled="isImporting">
                <span v-if="isImporting" class="spinner-small"></span>
                Import {{ importPreviewData.total_count }} Records
              </button>
            </div>
          </div>
          
          <!-- Step 3: Results -->
          <div v-if="importStep === 'results'" class="import-step">
            <div class="import-results">
              <div class="result-icon" :class="importResults.success ? 'success' : 'error'">
                <i :class="importResults.success ? 'bi bi-check-circle' : 'bi bi-x-circle'"></i>
              </div>
              
              <h3>{{ importResults.success ? 'Import Complete!' : 'Import Failed' }}</h3>
              <p>{{ importResults.message }}</p>
              
              <div v-if="importResults.data" class="result-stats">
                <div class="stat">
                  <span class="stat-number success">{{ importResults.data.imported }}</span>
                  <span class="stat-label">Invoices Imported</span>
                </div>
                <div class="stat">
                  <span class="stat-number info">{{ importResults.data.lines_imported }}</span>
                  <span class="stat-label">Line Items</span>
                </div>
                <div class="stat">
                  <span class="stat-number warning">{{ importResults.data.skipped }}</span>
                  <span class="stat-label">Skipped</span>
                </div>
                <div v-if="importResults.data.clients_created > 0" class="stat">
                  <span class="stat-number info">{{ importResults.data.clients_created }}</span>
                  <span class="stat-label">Clients Created</span>
                </div>
              </div>
              
              <div v-if="importResults.data?.errors?.length" class="import-errors">
                <h4>Errors:</h4>
                <ul>
                  <li v-for="(err, index) in importResults.data.errors.slice(0, 10)" :key="index">
                    <strong>Invoice {{ err.invoice || 'Unknown' }}:</strong>
                    {{ formatImportError(err) }}
                  </li>
                </ul>
                <p v-if="importResults.data.errors.length > 10" class="more-errors">
                  ... and {{ importResults.data.errors.length - 10 }} more errors
                </p>
              </div>
            </div>
            
            <div class="import-actions">
              <button class="btn primary" @click="finishImport">Done</button>
            </div>
          </div>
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

// Organization store for plan gating
const orgStore = useOrganizationStore()
const canBulkImport = computed(() => orgStore.canBulkImport)

// State Management
const activeTab = ref('draft')
const invoices = ref([])
const clients = ref([])
const products = ref([])
const invoiceLines = ref([])
const isLoading = ref(false)
const isProcessing = ref(false)
const error = ref('')
const successMessage = ref('')
const errorMessage = ref('')

// Modals
const showInvoiceModal = ref(false)
const showFinalizeModal = ref(false)
const showEmailModal = ref(false)
const showImportModal = ref(false)
const selectedInvoice = ref(null)
const invoiceToFinalize = ref(null)
const selectedInvoiceForEmail = ref(null)

// Import state
const importStep = ref('upload') // upload, preview, results
const importFile = ref(null)
const importPreviewData = ref({ headers: [], records: [], total_count: 0, preview_count: 0 })
const importResults = ref({ success: false, message: '', data: null })
const isImporting = ref(false)
const isDragOver = ref(false)
const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'

// Email form
const emailForm = ref({
  to: '',
  cc: '',
  bcc: '',
  subject: '',
  message: ''
})
const isSendingEmail = ref(false)

// Filters
const filters = ref({
  startDate: '',
  clientId: ''
})

// Computed Properties
const hasAuthToken = computed(() => {
  return !!localStorage.getItem('auth_token')
})

const filteredInvoices = computed(() => {
  let filtered = invoices.value.filter(invoice => {
    // Use effective_status for filtering (handles overdue calculation from backend)
    const effectiveStatus = invoice.effective_status || invoice.status
    
    // Status filter
    const statusMatch = activeTab.value === 'all' || effectiveStatus === activeTab.value
    
    // Date filter (use invoice_date if available, fallback to created_at)
    const invoiceDate = invoice.invoice_date || invoice.created_at
    const dateMatch = !filters.value.startDate || 
      new Date(invoiceDate) >= new Date(filters.value.startDate)
    
    // Client filter
    const clientMatch = !filters.value.clientId || 
      invoice.client_id === parseInt(filters.value.clientId)
    
    return statusMatch && dateMatch && clientMatch
  })
  
  // Sort by invoice_date (or created_at as fallback)
  return filtered.sort((a, b) => {
    const dateA = new Date(a.invoice_date || a.created_at)
    const dateB = new Date(b.invoice_date || b.created_at)
    return dateB - dateA
  })
})

const totalAmount = computed(() => {
  return filteredInvoices.value.reduce((sum, invoice) => sum + parseFloat(invoice.grand_total), 0)
})

// Lifecycle
onMounted(async () => {
  // Apply URL filter if present (e.g. from dashboard stat card click)
  const statusParam = route.query.status
  if (statusParam && ['draft', 'final', 'paid', 'overdue'].includes(statusParam)) {
    activeTab.value = statusParam
  }
  
  await Promise.all([
    loadInvoices(),
    loadClients(),
    loadProducts()
  ])
})

// Watchers
watch(activeTab, () => {
  loadInvoices()
})

watch(filters, () => {
  // Reactive filtering via computed property
}, { deep: true })

// Methods
const loadInvoices = async () => {
  try {
    isLoading.value = true
    error.value = ''
    
    console.log('Loading invoices with filter:', activeTab.value)
    const params = activeTab.value !== 'all' ? { status: activeTab.value } : {}
    const response = await ApiService.getInvoices(params)
    console.log('Invoices API response:', response)
    
    invoices.value = response || []
    console.log('Loaded invoices count:', invoices.value.length)
  } catch (err) {
    console.error('Error loading invoices:', err)
    if (err.response?.status === 401) {
      error.value = 'Please log in to load invoices'
    } else {
      error.value = err.response?.data?.message || err.message || 'Failed to load invoices'
    }
    invoices.value = []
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
    // Don't show error for secondary data
  }
}

const loadProducts = async () => {
  try {
    const response = await ApiService.getInventory()
    products.value = response.data || []
  } catch (err) {
    console.error('Error loading products:', err)
    // Don't show error for secondary data
  }
}

const loadInvoiceLines = async (invoiceId) => {
  try {
    invoiceLines.value = []
    
    const response = await ApiService.getInvoice(invoiceId)
    
    // API returns the invoice object directly with lines array
    if (response && response.lines) {
      invoiceLines.value = response.lines
    }
  } catch (err) {
    console.error('Error loading invoice lines:', err)
    invoiceLines.value = []
  }
}

const createNewInvoice = () => {
  router.push('/invoices/new')
}

const viewInvoice = (invoice) => {
  router.push(`/invoices/${invoice.id}`)
}

const editInvoice = (invoice) => {
  // Both view and edit use the same InvoiceDetail component
  router.push(`/invoices/${invoice.id}`)
}

const finalizeInvoice = (invoice) => {
  invoiceToFinalize.value = invoice
  showFinalizeModal.value = true
}

const markAsPaid = async (invoice) => {
  if (!confirm('Mark this invoice as paid?')) {
    return
  }
  
  try {
    isProcessing.value = true
    errorMessage.value = ''
    
    const response = await ApiService.post(`/invoices/${invoice.id}/mark-paid`, {
      payment_date: new Date().toISOString().split('T')[0]
    })
    
    if (response.data) {
      successMessage.value = 'Invoice marked as paid!'
      
      // Update the invoice in our list
      const index = invoices.value.findIndex(inv => inv.id === invoice.id)
      if (index !== -1) {
        invoices.value[index] = { 
          ...invoices.value[index], 
          status: 'paid', 
          effective_status: 'paid',
          paid_at: response.data.paid_at 
        }
      }
      
      // Update selected invoice if in modal
      if (selectedInvoice.value?.id === invoice.id) {
        selectedInvoice.value = { 
          ...selectedInvoice.value, 
          status: 'paid',
          effective_status: 'paid',
          paid_at: response.data.paid_at 
        }
      }
      
      // Clear success message after delay
      setTimeout(() => {
        successMessage.value = ''
      }, 3000)
    }
  } catch (err) {
    console.error('Error marking invoice as paid:', err)
    errorMessage.value = err.response?.data?.error || err.message || 'Failed to mark invoice as paid'
    
    // Clear error message after delay
    setTimeout(() => {
      errorMessage.value = ''
    }, 5000)
  } finally {
    isProcessing.value = false
  }
}

const confirmFinalize = async () => {
  if (!invoiceToFinalize.value) return
  
  try {
    isProcessing.value = true
    errorMessage.value = ''
    
    console.log('Finalizing invoice:', invoiceToFinalize.value.id)
    const response = await ApiService.finalizeInvoice(invoiceToFinalize.value.id)
    console.log('Finalize response:', response)
    
    if (response) {
      successMessage.value = 'Invoice finalized successfully!'
      
      // Update the invoice in our list
      const index = invoices.value.findIndex(inv => inv.id === invoiceToFinalize.value.id)
      if (index !== -1) {
        invoices.value[index] = { ...invoices.value[index], status: 'final', finalized_at: new Date().toISOString() }
      }
      
      // Update selected invoice if in modal
      if (selectedInvoice.value?.id === invoiceToFinalize.value.id) {
        selectedInvoice.value = { ...selectedInvoice.value, status: 'final', finalized_at: new Date().toISOString() }
      }
      
      closeFinalizeModal()
      
      // Clear success message after delay
      setTimeout(() => {
        successMessage.value = ''
      }, 3000)
    } else {
      throw new Error('Failed to finalize invoice')
    }
  } catch (err) {
    console.error('Error finalizing invoice:', err)
    errorMessage.value = err.response?.data?.message || err.message || 'Failed to finalize invoice'
    
    // Clear error message after delay
    setTimeout(() => {
      errorMessage.value = ''
    }, 5000)
  } finally {
    isProcessing.value = false
  }
}

const deleteInvoice = async (invoice) => {
  if (!confirm('Are you sure you want to delete this invoice?')) {
    return
  }
  
  try {
    const response = await ApiService.delete(`/invoices/${invoice.id}`)
    
    // ApiService.delete() returns response.data directly
    if (response.success || response.deleted) {
      successMessage.value = 'Invoice deleted successfully!'
      
      // Remove from our list
      invoices.value = invoices.value.filter(inv => inv.id !== invoice.id)
      
      // Clear success message after delay
      setTimeout(() => {
        successMessage.value = ''
      }, 3000)
    } else {
      throw new Error(response.message || response.error || 'Failed to delete invoice')
    }
  } catch (err) {
    console.error('Error deleting invoice:', err)
    errorMessage.value = err.response?.data?.message || err.message || 'Failed to delete invoice'
    
    // Clear error message after delay
    setTimeout(() => {
      errorMessage.value = ''
    }, 5000)
  }
}

const printInvoice = async (invoice) => {
  try {
    successMessage.value = 'Generating PDF...'
    
    const response = await ApiService.downloadInvoicePdf(invoice.id)
    
    // Create blob and download
    const blob = new Blob([response.data], { type: 'application/pdf' })
    const url = window.URL.createObjectURL(blob)
    
    // Create temporary link and trigger download
    const link = document.createElement('a')
    link.href = url
    link.setAttribute('download', `Invoice-${invoice.id}-${new Date().toISOString().split('T')[0]}.pdf`)
    document.body.appendChild(link)
    link.click()
    
    // Cleanup
    window.URL.revokeObjectURL(url)
    document.body.removeChild(link)
    
    successMessage.value = 'PDF downloaded successfully!'
    setTimeout(() => {
      successMessage.value = ''
    }, 3000)
  } catch (err) {
    console.error('Error generating PDF:', err)
    errorMessage.value = err.response?.data?.error || 'Failed to generate PDF'
    setTimeout(() => {
      errorMessage.value = ''
    }, 5000)
  }
}

const emailInvoice = (invoice) => {
  selectedInvoiceForEmail.value = invoice
  showEmailModal.value = true
  loadEmailPreview(invoice.id)
}

const loadEmailPreview = async (invoiceId) => {
  try {
    const response = await ApiService.previewInvoiceEmail(invoiceId)
    emailForm.value = {
      to: response.to || '',
      cc: '',
      bcc: '',
      subject: response.subject || '',
      message: '' // Use default
    }
  } catch (err) {
    console.error('Error loading email preview:', err)
  }
}

const sendInvoiceEmail = async () => {
  if (!selectedInvoiceForEmail.value) return
  
  isSendingEmail.value = true
  
  try {
    const options = {}
    if (emailForm.value.to) options.to = emailForm.value.to
    if (emailForm.value.cc) options.cc = emailForm.value.cc
    if (emailForm.value.bcc) options.bcc = emailForm.value.bcc
    if (emailForm.value.subject) options.subject = emailForm.value.subject
    if (emailForm.value.message) options.message = emailForm.value.message
    
    const response = await ApiService.sendInvoiceEmail(selectedInvoiceForEmail.value.id, options)
    
    if (response.success) {
      successMessage.value = response.message || 'Invoice sent successfully!'
      closeEmailModal()
      
      // Refresh invoices to update status
      await loadInvoices()
    } else {
      errorMessage.value = response.message || 'Failed to send email'
    }
    
    setTimeout(() => {
      successMessage.value = ''
      errorMessage.value = ''
    }, 5000)
  } catch (err) {
    console.error('Error sending email:', err)
    errorMessage.value = err.response?.data?.message || 'Failed to send email'
    setTimeout(() => {
      errorMessage.value = ''
    }, 5000)
  } finally {
    isSendingEmail.value = false
  }
}

const closeEmailModal = () => {
  showEmailModal.value = false
  selectedInvoiceForEmail.value = null
  emailForm.value = { to: '', cc: '', bcc: '', subject: '', message: '' }
}

// Import Methods
const closeImportModal = () => {
  showImportModal.value = false
  importStep.value = 'upload'
  importFile.value = null
  importPreviewData.value = { headers: [], records: [], total_count: 0, preview_count: 0 }
  importResults.value = { success: false, message: '', data: null }
  isDragOver.value = false
}

const handleFileSelect = (event) => {
  const file = event.target.files[0]
  if (file) {
    importFile.value = file
  }
}

const handleFileDrop = (event) => {
  isDragOver.value = false
  const file = event.dataTransfer.files[0]
  if (file && (file.type === 'text/csv' || file.name.endsWith('.csv') || file.name.endsWith('.txt'))) {
    importFile.value = file
  } else {
    errorMessage.value = 'Please upload a CSV file'
    setTimeout(() => errorMessage.value = '', 3000)
  }
}

const previewImport = async () => {
  if (!importFile.value) return
  
  isImporting.value = true
  
  try {
    const formData = new FormData()
    formData.append('file', importFile.value)
    formData.append('type', 'invoices')
    
    const response = await ApiService.previewCsvImport(formData)
    
    if (response.success) {
      importPreviewData.value = response.data
      importStep.value = 'preview'
    } else {
      errorMessage.value = response.message || 'Failed to preview CSV'
      setTimeout(() => errorMessage.value = '', 5000)
    }
  } catch (err) {
    console.error('Preview error:', err)
    errorMessage.value = err.response?.data?.message || 'Failed to preview CSV file'
    setTimeout(() => errorMessage.value = '', 5000)
  } finally {
    isImporting.value = false
  }
}

const executeImport = async () => {
  if (!importFile.value) return
  
  isImporting.value = true
  
  try {
    const formData = new FormData()
    formData.append('file', importFile.value)
    
    const response = await ApiService.importInvoices(formData)
    
    importResults.value = {
      success: response.success,
      message: response.message,
      data: response.data
    }
    importStep.value = 'results'
    
    // Refresh invoices list
    if (response.success) {
      await loadInvoices()
    }
  } catch (err) {
    console.error('Import error:', err)
    importResults.value = {
      success: false,
      message: err.response?.data?.message || 'Import failed',
      data: null
    }
    importStep.value = 'results'
  } finally {
    isImporting.value = false
  }
}

const finishImport = () => {
  closeImportModal()
}

const formatImportError = (err) => {
  if (err.errors) {
    return Object.values(err.errors).flat().join(', ')
  }
  return 'Unknown error'
}

const closeModal = () => {
  showInvoiceModal.value = false
  selectedInvoice.value = null
  invoiceLines.value = []
}

const closeFinalizeModal = () => {
  showFinalizeModal.value = false
  invoiceToFinalize.value = null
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

.page-header h1 {
  margin: 0 0 2rem;
  font-size: 2rem;
  font-weight: 700;
  color: #1f2937;
}

/* Toolbar */
.toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 2rem;
  flex-wrap: wrap;
  margin-bottom: 2rem;
}

.tabs {
  display: flex;
  gap: 0.5rem;
  background: #f3f4f6;
  padding: 0.25rem;
  border-radius: 8px;
}

.tab {
  padding: 0.75rem 1.5rem;
  border: none;
  background: transparent;
  border-radius: 6px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
  color: #6b7280;
}

.tab:hover {
  background: #e5e7eb;
  color: #374151;
}

.tab.active {
  background: #ff6b5f;
  color: white;
  box-shadow: 0 2px 4px rgba(255, 107, 95, 0.2);
}

.filters {
  display: flex;
  gap: 1rem;
  align-items: center;
}

.filter-input {
  min-width: 150px;
}

/* Section */
.section {
  background: #ffffff;
  border-radius: 0;
  padding: 2rem;
  box-shadow: none;
  border: none;
  margin: 0;
}

.section h2 {
  margin: 0 0 1.5rem;
  font-size: 1.5rem;
  font-weight: 600;
  color: #1f2937;
}

/* Loading, Error, Empty States */
.loading-state, .error-state, .empty-state {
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

.empty-state i {
  font-size: 4rem;
  color: #d1d5db;
  margin-bottom: 1rem;
}

.empty-state h3 {
  margin: 0 0 0.5rem;
  font-size: 1.25rem;
  font-weight: 600;
  color: #374151;
}

.empty-state p {
  margin: 0 0 2rem;
  color: #6b7280;
}

/* Table */
.table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 1rem;
  table-layout: auto;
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

.table tbody tr:hover {
  background: #f9fafb;
}

.invoice-number {
  color: #ff6b5f;
  font-weight: 600;
}

.client-info {
  font-weight: 500;
  color: #374151;
}

.amount {
  color: #059669;
  font-weight: 600;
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

/* Pills (for modal headers) */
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

/* Actions */
.actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.icon-btn {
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
  font-size: 1rem;
}

.icon-btn:hover {
  background: #e5e7eb;
  color: #374151;
}

.icon-btn.danger:hover {
  background: #fee2e2;
  color: #dc2626;
}

.icon-btn.success:hover {
  background: #d1fae5;
  color: #059669;
}

/* Table Footer */
.table-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-top: 1.5rem;
  border-top: 1px solid #e5e7eb;
  flex-wrap: wrap;
  gap: 1rem;
}

.summary-stats {
  display: flex;
  gap: 2rem;
  align-items: center;
}

.stat {
  display: flex;
  flex-direction: column;
  gap: 0.25rem;
}

.stat-label {
  color: #6b7280;
  font-size: 0.875rem;
}

.stat-value {
  font-weight: 600;
  color: #1f2937;
  font-size: 1.125rem;
}

/* Modals */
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

.modal.large {
  max-width: 900px;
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

/* Invoice Details */
.invoice-details {
  display: flex;
  flex-direction: column;
  gap: 2rem;
}

.detail-section h3 {
  margin: 0 0 1rem;
  font-size: 1.25rem;
  font-weight: 600;
  color: #1f2937;
}

.invoice-header-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
  gap: 1.5rem;
}

.detail-item {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.detail-item label {
  font-weight: 500;
  color: #6b7280;
  font-size: 0.875rem;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.detail-item span {
  font-weight: 500;
  color: #1f2937;
}

.empty-message {
  text-align: center;
  color: #6b7280;
  padding: 2rem;
  font-style: italic;
}

/* Totals */
.totals {
  display: flex;
  justify-content: flex-end;
}

.totals-grid {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
  min-width: 300px;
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

/* Finalize Modal */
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

/* Form Elements */
.input {
  width: 100%;
  padding: 0.75rem 1rem;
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

.input::placeholder {
  color: #9ca3af;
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
  
  .section {
    padding: 1.5rem;
  }
  
  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }
  
  .filters {
    justify-content: stretch;
  }
  
  .filter-input {
    min-width: auto;
    flex: 1;
  }
  
  .table-footer {
    flex-direction: column;
    text-align: center;
  }
  
  .summary-stats {
    justify-content: center;
  }
  
  .modal {
    margin: 1rem;
    max-width: calc(100vw - 2rem);
  }
  
  .modal-footer {
    flex-wrap: wrap;
  }
  
  .invoice-header-grid {
    grid-template-columns: 1fr;
  }
  
  .totals {
    justify-content: stretch;
  }
  
  .totals-grid {
    min-width: auto;
  }
}

@media (max-width: 480px) {
  .tabs {
    flex-wrap: wrap;
  }
  
  .tab {
    flex: 1;
    text-align: center;
    min-width: 0;
  }
  
  .actions {
    flex-wrap: wrap;
  }
  
  .table {
    font-size: 0.875rem;
  }
  
  .table th,
  .table td {
    padding: 0.75rem 0.5rem;
  }
}

/* Email Modal Styles */
.email-modal {
  max-width: 600px;
  width: 90vw;
}

.email-form {
  display: flex;
  flex-direction: column;
  gap: 1.25rem;
}

.field-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1rem;
}

.email-form .field {
  margin-bottom: 0;
}

.email-form label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
  color: #374151;
  font-size: 0.875rem;
}

.email-form input,
.email-form textarea {
  width: 100%;
  border: 1px solid #d1d5db;
  background: #ffffff;
  padding: 0.75rem;
  border-radius: 8px;
  font-size: 1rem;
  color: #1f2937;
  transition: all 0.2s;
}

.email-form input:focus,
.email-form textarea:focus {
  outline: none;
  border-color: #ff6b5f;
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

.email-form input::placeholder,
.email-form textarea::placeholder {
  color: #9ca3af;
}

.field-help {
  font-size: 0.75rem;
  color: #6b7280;
  margin-top: 0.25rem;
}

.email-info {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  padding: 1rem;
  background: #f0fdf4;
  border-radius: 8px;
  color: #166534;
  font-size: 0.875rem;
}

.email-info i {
  font-size: 1.25rem;
}

.spinner-small {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top-color: white;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  display: inline-block;
  margin-right: 0.5rem;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* Action Buttons */
.action-buttons {
  display: flex;
  gap: 0.75rem;
  align-items: center;
}

/* Upgrade hint badge for locked features */
.upgrade-hint-badge {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  background: #f9fafb;
  color: #9ca3af;
  border: 1px dashed #d1d5db;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 500;
  cursor: not-allowed;
}

.upgrade-hint-badge .badge-text {
  background: #dbeafe;
  color: #1e40af;
  padding: 2px 8px;
  border-radius: 10px;
  font-size: 11px;
  font-weight: 600;
  text-transform: uppercase;
}

/* Import Modal Styles */
.import-modal {
  max-width: 700px;
  width: 90vw;
}

.import-step {
  min-height: 300px;
}

.import-instructions {
  text-align: center;
  margin-bottom: 2rem;
}

.import-instructions h3 {
  margin: 0 0 0.5rem;
  font-size: 1.25rem;
  font-weight: 600;
  color: #1f2937;
}

.import-instructions p {
  margin: 0 0 1.5rem;
  color: #6b7280;
  font-size: 0.95rem;
}

.download-template-btn {
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.file-drop-zone {
  border: 2px dashed #d1d5db;
  border-radius: 12px;
  padding: 3rem 2rem;
  text-align: center;
  transition: all 0.2s;
  background: #f9fafb;
}

.file-drop-zone:hover,
.file-drop-zone.drag-over {
  border-color: #ff6b5f;
  background: #fff5f4;
}

.file-drop-zone i {
  font-size: 3rem;
  color: #9ca3af;
  margin-bottom: 1rem;
  display: block;
}

.file-drop-zone p {
  margin: 0 0 1rem;
  color: #6b7280;
}

.file-input-label {
  cursor: pointer;
}

.file-input-label input {
  display: none;
}

.selected-file {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  margin-top: 1rem;
  padding: 0.75rem;
  background: #ffffff;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  color: #374151;
  font-weight: 500;
}

.import-actions {
  display: flex;
  justify-content: center;
  gap: 1rem;
  margin-top: 2rem;
  padding-top: 1.5rem;
  border-top: 1px solid #e5e7eb;
}

.import-preview-header {
  margin-bottom: 1.5rem;
}

.import-preview-header h3 {
  margin: 0 0 0.5rem;
  font-size: 1.125rem;
  font-weight: 600;
  color: #1f2937;
}

.import-preview-header p {
  margin: 0;
  color: #6b7280;
  font-size: 0.875rem;
}

.preview-table-wrapper {
  max-height: 300px;
  overflow: auto;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
}

.preview-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.preview-table th {
  position: sticky;
  top: 0;
  background: #f3f4f6;
  padding: 0.75rem;
  text-align: left;
  font-weight: 600;
  color: #374151;
  border-bottom: 1px solid #e5e7eb;
  white-space: nowrap;
}

.preview-table td {
  padding: 0.75rem;
  border-bottom: 1px solid #e5e7eb;
  color: #4b5563;
  white-space: nowrap;
}

.preview-table tbody tr:hover {
  background: #f9fafb;
}

.import-results {
  text-align: center;
  padding: 2rem 0;
}

.result-icon {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.5rem;
}

.result-icon.success {
  background: #dcfce7;
}

.result-icon.success i {
  font-size: 2.5rem;
  color: #16a34a;
}

.result-icon.error {
  background: #fee2e2;
}

.result-icon.error i {
  font-size: 2.5rem;
  color: #dc2626;
}

.import-results h3 {
  margin: 0 0 0.5rem;
  font-size: 1.5rem;
  font-weight: 600;
  color: #1f2937;
}

.import-results p {
  margin: 0 0 2rem;
  color: #6b7280;
}

.result-stats {
  display: flex;
  justify-content: center;
  gap: 2rem;
  flex-wrap: wrap;
  margin-bottom: 1.5rem;
}

.result-stats .stat {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.25rem;
}

.stat-number {
  font-size: 2rem;
  font-weight: 700;
}

.stat-number.success {
  color: #16a34a;
}

.stat-number.warning {
  color: #d97706;
}

.stat-number.info {
  color: #2563eb;
}

.import-errors {
  text-align: left;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 8px;
  padding: 1rem;
  margin-top: 1.5rem;
}

.import-errors h4 {
  margin: 0 0 0.75rem;
  font-size: 0.875rem;
  font-weight: 600;
  color: #991b1b;
}

.import-errors ul {
  margin: 0;
  padding-left: 1.25rem;
  font-size: 0.875rem;
  color: #7f1d1d;
}

.import-errors li {
  margin-bottom: 0.5rem;
}

.more-errors {
  margin: 0.75rem 0 0;
  font-size: 0.75rem;
  color: #991b1b;
  font-style: italic;
}

@media (max-width: 480px) {
  .field-row {
    grid-template-columns: 1fr;
  }
  
  .action-buttons {
    flex-direction: column;
    width: 100%;
  }
  
  .action-buttons .btn {
    width: 100%;
  }
}
</style>