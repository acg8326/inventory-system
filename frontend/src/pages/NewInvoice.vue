<template>
  <div class="page">
    <div class="page-header">
      <h1>New Invoice</h1>
      
      <!-- Client & Invoice Details Section -->
      <div class="section">
        <div class="invoice-details-grid">
          <!-- Client Selection -->
          <label class="field">
            <span class="field-label">Select Client *</span>
            <div class="client-selector" :class="{ 'has-error': clientFormErrors.client_id }">
              <i class="bi bi-person"></i>
              <select 
                v-model="invoiceForm.client_id" 
                class="input"
                @change="validateClient"
                :disabled="isSubmitting"
              >
                <option value="">Choose a client...</option>
                <option 
                  v-for="client in clients" 
                  :key="client.id" 
                  :value="client.id"
                >
                  {{ client.name }}
                </option>
              </select>
            </div>
            <div v-if="clientFormErrors.client_id" class="error-message">
              {{ clientFormErrors.client_id }}
            </div>
          </label>

          <!-- Invoice Date -->
          <label class="field">
            <span class="field-label">Invoice Date *</span>
            <input 
              v-model="invoiceForm.invoice_date"
              type="date"
              class="input"
              :disabled="isSubmitting"
              @change="calculateDueDate"
            />
          </label>

          <!-- Payment Terms -->
          <label class="field">
            <span class="field-label">Payment Terms</span>
            <select 
              v-model="invoiceForm.terms"
              class="input"
              :disabled="isSubmitting"
              @change="calculateDueDate"
            >
              <option 
                v-for="term in termsOptions" 
                :key="term.value" 
                :value="term.value"
              >
                {{ term.label }}
              </option>
            </select>
          </label>

          <!-- Due Date -->
          <label class="field">
            <span class="field-label">Due Date</span>
            <input 
              v-model="invoiceForm.due_date"
              type="date"
              class="input"
              :disabled="isSubmitting || invoiceForm.terms !== 'custom'"
              :class="{ 'readonly': invoiceForm.terms !== 'custom' }"
            />
            <span v-if="invoiceForm.terms !== 'custom'" class="field-hint">
              Auto-calculated based on terms
            </span>
          </label>
        </div>
      </div>

      <!-- Line Items Section -->
      <div class="section card">
        <h2>Invoice Items</h2>
        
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

        <!-- Line Items -->
        <div class="line-items">
          <div 
            v-for="(line, index) in invoiceForm.lines" 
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
                  v-for="product in availableProducts" 
                  :key="product.id" 
                  :value="product.id"
                  :disabled="isOutOfStock(product)"
                  :class="{ 'out-of-stock-option': isOutOfStock(product) }"
                >
                  {{ product.name }}{{ isOutOfStock(product) ? ' (Out of Stock)' : '' }}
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
                @input="calculateLineTotal(index)"
                :disabled="isSubmitting"
              />

              <!-- Quantity -->
              <input 
                v-model.number="line.qty" 
                type="number" 
                min="1"
                class="input qty-input"
                @input="calculateLineTotal(index)"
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
                @input="calculateLineTotal(index)"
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
                @input="calculateLineTotal(index)"
                :disabled="isSubmitting"
              />

              <!-- Line Total -->
              <div class="line-total">
                ₱{{ formatPrice(getLineTotal(line)) }}
              </div>

              <!-- Remove Button -->
              <button 
                type="button"
                class="btn-remove" 
                @click="removeLine(index)"
                :disabled="isSubmitting || invoiceForm.lines.length === 1"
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
          @click="addLine"
          :disabled="isSubmitting"
        >
          <i class="bi bi-plus"></i>
          Add line item
        </button>

        <div class="divider"></div>

        <!-- Totals Section -->
        <div class="totals-section">
          <!-- Invoice Discount -->
          <div class="invoice-settings">
            <div class="setting-item">
              <label>Invoice Discount</label>
              <div class="discount-controls">
                <select 
                  v-model="invoiceForm.invoice_discount.type" 
                  class="input discount-type"
                  @change="calculateTotals"
                  :disabled="isSubmitting"
                >
                  <option value="percent">Percentage</option>
                  <option value="amount">Amount</option>
                </select>
                <input 
                  v-model.number="invoiceForm.invoice_discount.value" 
                  type="number" 
                  step="0.01"
                  min="0"
                  class="input discount-value"
                  @input="calculateTotals"
                  :disabled="isSubmitting"
                />
              </div>
            </div>
          </div>

          <!-- Totals Display -->
          <div class="totals-display">
            <div class="totals-grid">
              <div class="totals-left">
                <div class="total-row">
                  <span>Invoice discount</span>
                  <strong>{{ invoiceForm.invoice_discount.type === 'percent' ? invoiceForm.invoice_discount.value + '%' : '₱' + formatPrice(invoiceForm.invoice_discount.value) }}</strong>
                </div>
                <div class="total-row">
                  <span>Manual pricing</span>
                  <strong>{{ calculatedTotals.has_manual_pricing ? 'Yes' : 'No' }}</strong>
                </div>
                <div class="total-row grand-total">
                  <span>Grand total</span>
                  <span>₱{{ formatPrice(calculatedTotals.grand_total) }}</span>
                </div>
              </div>
              
              <div class="totals-right">
                <div class="total-row">
                  <span>Subtotal</span>
                  <span>₱{{ formatPrice(calculatedTotals.subtotal) }}</span>
                </div>
                <div class="total-row">
                  <span>Discount total</span>
                  <span>−₱{{ formatPrice(calculatedTotals.discount_total) }}</span>
                </div>
                <div class="total-row">
                  <span>Tax total</span>
                  <span>₱{{ formatPrice(calculatedTotals.tax_total) }}</span>
                </div>
                <div class="total-row grand-total">
                  <span>Grand total</span>
                  <span>₱{{ formatPrice(calculatedTotals.grand_total) }}</span>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Notes Section -->
      <div class="section">
        <label class="field">
          <span class="field-label">Notes / Terms</span>
          <textarea 
            v-model="invoiceForm.notes"
            class="input textarea"
            rows="3"
            placeholder="Additional notes, payment instructions, or terms to appear on the invoice..."
            :disabled="isSubmitting"
          ></textarea>
        </label>
      </div>

      <!-- Action Buttons -->
      <div class="footer-actions">
        <button 
          type="button"
          class="btn secondary" 
          @click="saveAsDraft"
          :disabled="isSubmitting || !isFormValid"
        >
          <span v-if="isSubmitting && submitAction === 'draft'" class="spinner"></span>
          <i v-else class="bi bi-save"></i>
          Save as Draft
        </button>
        
        <button 
          type="button"
          class="btn secondary" 
          @click="showPrintPreview"
          :disabled="!isFormValid"
        >
          <i class="bi bi-printer"></i>
          Print Preview
        </button>
        
        <button 
          type="button"
          class="btn primary" 
          @click="finalizeInvoice"
          :disabled="isSubmitting || !isFormValid"
        >
          <span v-if="isSubmitting && submitAction === 'finalize'" class="spinner"></span>
          <i v-else class="bi bi-check-circle"></i>
          Finalize Invoice
        </button>
      </div>
    </div>

    <!-- Success/Error Messages (teleported to body to escape scroll container) -->
    <Teleport to="body">
      <Transition name="gs-toast">
        <div v-if="successMessage" class="gs-toast gs-toast-success">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/>
            <path d="M5.5 8l2 2 3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          {{ successMessage }}
        </div>
      </Transition>
      <Transition name="gs-toast">
        <div v-if="errorMessage" class="gs-toast gs-toast-error">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/>
            <path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
          </svg>
          {{ errorMessage }}
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'

const router = useRouter()
const orgStore = useOrganizationStore()

// Default tax rate from org settings (Philippine VAT = 12%)
const defaultTaxRate = computed(() => {
  return orgStore.settings?.default_tax_rate ?? 12
})

// State Management
const clients = ref([])
const products = ref([])
const isSubmitting = ref(false)
const submitAction = ref('')
const successMessage = ref('')
const errorMessage = ref('')
const clientFormErrors = ref({})

// Computed Properties
const hasAuthToken = computed(() => {
  return !!localStorage.getItem('auth_token')
})

// Invoice Form Data
const invoiceForm = ref({
  client_id: '',
  invoice_date: new Date().toISOString().split('T')[0],
  due_date: '',
  terms: 'net_30',
  notes: '',
  lines: [
    {
      product_id: '',
      qty: 1,
      catalog_price: 0,
      final_price: 0,
      line_discount_type: 'percent',
      line_discount_value: 0,
      tax_rate: 0
    }
  ],
  invoice_discount: {
    type: 'percent',
    value: 0
  }
})

// Terms options
const termsOptions = [
  { value: 'due_on_receipt', label: 'Due on Receipt' },
  { value: 'net_7', label: 'Net 7 Days' },
  { value: 'net_15', label: 'Net 15 Days' },
  { value: 'net_30', label: 'Net 30 Days' },
  { value: 'net_60', label: 'Net 60 Days' },
  { value: 'custom', label: 'Custom' }
]

// Calculate due date based on terms
const calculateDueDate = () => {
  const invoiceDate = new Date(invoiceForm.value.invoice_date)
  let daysToAdd = 30
  
  switch(invoiceForm.value.terms) {
    case 'due_on_receipt': daysToAdd = 0; break
    case 'net_7': daysToAdd = 7; break
    case 'net_15': daysToAdd = 15; break
    case 'net_30': daysToAdd = 30; break
    case 'net_60': daysToAdd = 60; break
    case 'custom': return // Don't auto-calculate for custom
    default: daysToAdd = 30
  }
  
  const dueDate = new Date(invoiceDate)
  dueDate.setDate(dueDate.getDate() + daysToAdd)
  invoiceForm.value.due_date = dueDate.toISOString().split('T')[0]
}

// Initialize due date
calculateDueDate()

// Calculated Totals
const calculatedTotals = ref({
  subtotal: 0,
  discount_total: 0,
  tax_total: 0,
  grand_total: 0,
  has_manual_pricing: false
})

// Computed Properties
const isFormValid = computed(() => {
  return invoiceForm.value.client_id && 
         invoiceForm.value.lines.length > 0 &&
         invoiceForm.value.lines.every(line => 
           line.product_id && line.qty > 0 && line.final_price >= 0
         )
})

// Lifecycle
onMounted(async () => {
  // Load org settings first to get default tax rate
  await orgStore.loadSettings()
  
  // Set default tax rate on initial line
  if (invoiceForm.value.lines.length > 0) {
    invoiceForm.value.lines[0].tax_rate = defaultTaxRate.value
  }
  
  await Promise.all([
    loadClients(),
    loadProducts()
  ])
})

// Watchers
watch(() => invoiceForm.value.lines, () => {
  calculateTotals()
}, { deep: true })

watch(() => invoiceForm.value.invoice_discount, () => {
  calculateTotals()
}, { deep: true })

// Methods
const loadClients = async () => {
  try {
    console.log('Loading clients...')
    const token = localStorage.getItem('auth_token')
    console.log('Auth token present:', !!token)
    
    const response = await ApiService.getClients()
    console.log('Clients API response:', response)
    clients.value = response || []
    console.log('Loaded clients count:', clients.value.length)
  } catch (err) {
    console.error('Error loading clients:', err)
    if (err.response?.status === 401) {
      errorMessage.value = 'Please log in to load clients'
    } else {
      errorMessage.value = `Failed to load clients: ${err.response?.data?.message || err.message}`
    }
  }
}

const loadProducts = async () => {
  try {
    console.log('Loading products...')
    const token = localStorage.getItem('auth_token')
    console.log('Auth token present:', !!token)
    
    const response = await ApiService.getInventory()
    console.log('Inventory API response:', response)
    products.value = response.data || []
    console.log('Loaded products count:', products.value.length)
  } catch (err) {
    console.error('Error loading products:', err)
    if (err.response?.status === 401) {
      errorMessage.value = 'Please log in to load inventory'
    } else {
      errorMessage.value = `Failed to load inventory: ${err.response?.data?.message || err.message}`
    }
  }
}

// Check if product is out of stock
const isOutOfStock = (product) => {
  const qty = parseInt(product.qty_on_hand) || 0
  // Services (unit = 'Service' or 'Hour') are never out of stock
  if (product.unit === 'Service' || product.unit === 'Hour') {
    return false
  }
  return qty <= 0
}

// Available products sorted with in-stock first, then out of stock
const availableProducts = computed(() => {
  return [...products.value].sort((a, b) => {
    const aOutOfStock = isOutOfStock(a)
    const bOutOfStock = isOutOfStock(b)
    if (aOutOfStock && !bOutOfStock) return 1
    if (!aOutOfStock && bOutOfStock) return -1
    return a.name.localeCompare(b.name)
  })
})

const validateClient = () => {
  clientFormErrors.value = {}
  if (!invoiceForm.value.client_id) {
    clientFormErrors.value.client_id = 'Please select a client'
  }
}

const updateLineFromProduct = (index) => {
  const line = invoiceForm.value.lines[index]
  const product = products.value.find(p => p.id === line.product_id)
  
  if (product) {
    // Check if product is out of stock (unless it's a service)
    if (isOutOfStock(product)) {
      errorMessage.value = `"${product.name}" is out of stock and cannot be added to the invoice.`
      line.product_id = '' // Reset selection
      setTimeout(() => { errorMessage.value = '' }, 4000)
      return
    }
    
    line.catalog_price = parseFloat(product.catalog_price)
    line.final_price = parseFloat(product.catalog_price)
    calculateLineTotal(index)
  }
}

const calculateLineTotal = (index) => {
  // Trigger reactivity
  const line = invoiceForm.value.lines[index]
  if (line.qty && line.final_price) {
    calculateTotals()
  }
}

const getLineTotal = (line) => {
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

const calculateTotals = () => {
  let subtotal = 0
  let totalLineDiscounts = 0
  let totalTax = 0
  let hasManualPricing = false

  // Calculate line totals
  invoiceForm.value.lines.forEach(line => {
    if (!line.qty || !line.final_price) return
    
    const lineTotal = line.qty * line.final_price
    subtotal += lineTotal
    
    // Check for manual pricing
    if (Math.abs(line.final_price - line.catalog_price) > 0.01) {
      hasManualPricing = true
    }
    
    // Calculate line discount
    if (line.line_discount_value > 0) {
      let lineDiscount = 0
      if (line.line_discount_type === 'percent') {
        lineDiscount = lineTotal * (line.line_discount_value / 100)
      } else {
        lineDiscount = Math.min(line.line_discount_value, lineTotal)
      }
      totalLineDiscounts += lineDiscount
      
      // Calculate tax on discounted amount
      const afterDiscount = lineTotal - lineDiscount
      totalTax += afterDiscount * ((line.tax_rate || 0) / 100)
    } else {
      // Calculate tax on full amount
      totalTax += lineTotal * ((line.tax_rate || 0) / 100)
    }
  })

  // Calculate invoice discount
  let invoiceDiscountAmount = 0
  const subtotalAfterLineDiscounts = subtotal - totalLineDiscounts
  
  if (invoiceForm.value.invoice_discount.value > 0) {
    if (invoiceForm.value.invoice_discount.type === 'percent') {
      invoiceDiscountAmount = subtotalAfterLineDiscounts * (invoiceForm.value.invoice_discount.value / 100)
    } else {
      invoiceDiscountAmount = Math.min(invoiceForm.value.invoice_discount.value, subtotalAfterLineDiscounts)
    }
  }

  const totalDiscounts = totalLineDiscounts + invoiceDiscountAmount
  const grandTotal = subtotal - totalDiscounts + totalTax

  calculatedTotals.value = {
    subtotal: subtotal,
    discount_total: totalDiscounts,
    tax_total: totalTax,
    grand_total: grandTotal,
    has_manual_pricing: hasManualPricing
  }
}

const addLine = () => {
  invoiceForm.value.lines.push({
    product_id: '',
    qty: 1,
    catalog_price: 0,
    final_price: 0,
    line_discount_type: 'percent',
    line_discount_value: 0,
    tax_rate: defaultTaxRate.value
  })
}

const removeLine = (index) => {
  if (invoiceForm.value.lines.length > 1) {
    invoiceForm.value.lines.splice(index, 1)
    calculateTotals()
  }
}

const saveAsDraft = async () => {
  if (!validateForm()) return
  
  isSubmitting.value = true
  submitAction.value = 'draft'
  errorMessage.value = ''
  
  try {
    const invoiceData = prepareInvoiceData()
    console.log('Saving invoice as draft:', invoiceData)
    
    const response = await ApiService.createInvoice(invoiceData)
    console.log('Save draft response:', response)
    
    if (response && response.id) {
      successMessage.value = 'Invoice saved as draft successfully!'
      setTimeout(() => {
        router.push('/invoices')
      }, 2000)
    } else {
      throw new Error('Invalid response from server')
    }
  } catch (err) {
    console.error('Error saving invoice:', err)
    console.error('Full error details:', err.response)
    
    // Handle invoice limit error specially
    if (err.response?.data?.upgrade_required) {
      errorMessage.value = err.response.data.message + ' Go to Settings > Plan & Billing to upgrade.'
    } else {
      errorMessage.value = err.response?.data?.message || err.message || 'Failed to save invoice'
    }
  } finally {
    isSubmitting.value = false
    submitAction.value = ''
  }
}

const finalizeInvoice = async () => {
  if (!validateForm()) return
  
  isSubmitting.value = true
  submitAction.value = 'finalize'
  errorMessage.value = ''
  
  try {
    const invoiceData = prepareInvoiceData()
    console.log('Creating and finalizing invoice:', invoiceData)
    
    // First create the invoice
    const response = await ApiService.createInvoice(invoiceData)
    console.log('Create invoice response:', response)
    
    if (response && response.id) {
      // Then finalize it
      console.log('Finalizing invoice ID:', response.id)
      const finalizeResponse = await ApiService.finalizeInvoice(response.id)
      console.log('Finalize response:', finalizeResponse)
      
      if (finalizeResponse) {
        successMessage.value = 'Invoice finalized successfully!'
        setTimeout(() => {
          router.push('/invoices')
        }, 2000)
      } else {
        throw new Error('Failed to finalize invoice')
      }
    } else {
      throw new Error('Invalid response when creating invoice')
    }
  } catch (err) {
    console.error('Error finalizing invoice:', err)
    console.error('Full error details:', err.response)
    
    // Handle invoice limit error specially
    if (err.response?.data?.upgrade_required) {
      errorMessage.value = err.response.data.message + ' Go to Settings > Plan & Billing to upgrade.'
    } else {
      errorMessage.value = err.response?.data?.message || err.message || 'Failed to finalize invoice'
    }
  } finally {
    isSubmitting.value = false
    submitAction.value = ''
  }
}

const showPrintPreview = () => {
  // TODO: Implement print preview functionality
  successMessage.value = 'Print preview functionality coming soon!'
  setTimeout(() => {
    successMessage.value = ''
  }, 3000)
}

const validateForm = () => {
  validateClient()
  
  if (!invoiceForm.value.client_id) {
    errorMessage.value = 'Please select a client'
    return false
  }
  
  if (invoiceForm.value.lines.length === 0) {
    errorMessage.value = 'Please add at least one line item'
    return false
  }
  
  for (let i = 0; i < invoiceForm.value.lines.length; i++) {
    const line = invoiceForm.value.lines[i]
    if (!line.product_id) {
      errorMessage.value = `Please select a product for line ${i + 1}`
      return false
    }
    if (line.qty < 1) {
      errorMessage.value = `Quantity must be at least 1 for line ${i + 1}`
      return false
    }
    if (line.final_price < 0) {
      errorMessage.value = `Price cannot be negative for line ${i + 1}`
      return false
    }
  }
  
  return true
}

const prepareInvoiceData = () => {
  return {
    client_id: invoiceForm.value.client_id,
    invoice_date: invoiceForm.value.invoice_date,
    due_date: invoiceForm.value.due_date,
    terms: invoiceForm.value.terms,
    notes: invoiceForm.value.notes,
    lines: invoiceForm.value.lines.map(line => ({
      product_id: line.product_id,
      qty: line.qty,
      catalog_price: line.catalog_price,
      final_price: line.final_price,
      line_discount_type: line.line_discount_type,
      line_discount_value: line.line_discount_value || 0,
      tax_rate: line.tax_rate || 0
    })),
    invoice_discount: {
      type: invoiceForm.value.invoice_discount.type,
      value: invoiceForm.value.invoice_discount.value || 0
    }
  }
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
/* Out of stock option styling */
.out-of-stock-option {
  color: #9ca3af;
  font-style: italic;
}

select option:disabled {
  color: #9ca3af;
  background-color: #f3f4f6;
}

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

.section h2 {
  margin: 0 0 1.5rem;
  font-size: 1.5rem;
  font-weight: 600;
  color: #1f2937;
}

/* Client Selection */
.field {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.field-label {
  font-weight: 500;
  color: #374151;
  font-size: 0.875rem;
}

.field-hint {
  font-size: 0.75rem;
  color: #9ca3af;
}

/* Invoice Details Grid */
.invoice-details-grid {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 1.5rem;
}

@media (max-width: 1024px) {
  .invoice-details-grid {
    grid-template-columns: repeat(2, 1fr);
  }
}

@media (max-width: 640px) {
  .invoice-details-grid {
    grid-template-columns: 1fr;
  }
}

.client-selector {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  background: #ffffff;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  padding: 0.75rem;
  transition: all 0.2s;
}

.client-selector:has(select:focus) {
  border-color: #ff6b5f;
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

.client-selector.has-error {
  border-color: #ef4444;
}

.client-selector i {
  color: #6b7280;
  font-size: 1rem;
}

.client-selector .input {
  border: none;
  padding: 0;
  background: transparent;
  flex: 1;
}

.client-selector .input:focus {
  box-shadow: none;
}

/* Textarea */
.textarea {
  resize: vertical;
  min-height: 80px;
  font-family: inherit;
}

/* Readonly input */
.input.readonly {
  background: #f9fafb;
  color: #6b7280;
}

/* Line Items */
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

/* Divider */
.divider {
  height: 1px;
  background: #e5e7eb;
  margin: 1.5rem 0;
}

/* Add Line Button */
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

.btn-add-line:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Totals Section */
.totals-section {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
}

.invoice-settings {
  display: flex;
  flex-direction: column;
  gap: 1rem;
}

.setting-item {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.setting-item label {
  font-weight: 500;
  color: #374151;
  font-size: 0.875rem;
}

.discount-controls {
  display: flex;
  gap: 0.5rem;
  max-width: 300px;
}

.discount-type {
  flex: 1;
}

.discount-value {
  flex: 2;
}

.totals-display {
  display: flex;
  justify-content: flex-end;
}

.totals-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 2rem;
  min-width: 600px;
}

.totals-left, .totals-right {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 1.5rem;
}

.total-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 0;
  border-bottom: 1px dashed #f3f4f6;
}

.total-row:last-child {
  border-bottom: none;
}

.total-row.grand-total {
  border-top: 2px solid #e5e7eb;
  padding-top: 1rem;
  margin-top: 0.5rem;
  font-weight: 700;
  font-size: 1.125rem;
  color: #1f2937;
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

/* Error Messages */
.error-message {
  color: #ef4444;
  font-size: 0.875rem;
  margin-top: 0.25rem;
}



/* Spinner Animation */
.spinner {
  width: 1rem;
  height: 1rem;
  border: 2px solid transparent;
  border-top: 2px solid currentColor;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to {
    transform: rotate(360deg);
  }
}

/* Responsive Design */
@media (max-width: 1200px) {
  .totals-grid {
    grid-template-columns: 1fr;
    min-width: auto;
    max-width: 500px;
  }
}

@media (max-width: 768px) {
  .page-header {
    padding: 1.5rem;
  }

  .section.card {
    padding: 1.5rem;
  }

  .line-grid, .grid-header {
    grid-template-columns: 1fr;
    gap: 0.5rem;
    text-align: left;
  }

  .grid-header {
    display: none;
  }

  .line-item {
    padding: 1rem;
  }

  .line-grid > * {
    margin-bottom: 0.5rem;
  }

  .line-total, .price-input, .qty-input, .discount-input, .tax-input {
    text-align: left;
  }

  .footer-actions {
    flex-direction: column;
  }

  .btn {
    justify-content: center;
  }
}
</style>