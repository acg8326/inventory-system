<template>
  <div class="page">
    <div class="page-header">
      <h1>Clients</h1>
      <div class="split">
        <div class="main-content">
          <div class="toolbar">
            <button class="btn primary" @click="showAddClientModal = true">
              <i class="bi bi-plus"></i>
              Add Client
            </button>
            
            <div class="tabs">
              <button 
                class="tab" 
                :class="{ active: activeTab === 'all' }"
                @click="activeTab = 'all'"
              >
                All Clients
              </button>
              <button 
                class="tab" 
                :class="{ active: activeTab === 'prospective' }"
                @click="activeTab = 'prospective'"
              >
                Prospective
              </button>
              <button 
                class="tab" 
                :class="{ active: activeTab === 'current' }"
                @click="activeTab = 'current'"
              >
                Current
              </button>
            </div>
            
            <div class="search">
              <i class="bi bi-search"></i>
              <input 
                v-model="searchQuery" 
                placeholder="Search clients" 
                @input="debouncedSearch"
              />
            </div>
          </div>

          <div class="section">
            <!-- Loading State -->
            <div v-if="isLoading" class="loading-state">
              <div class="spinner"></div>
              <p>Loading clients...</p>
            </div>

            <!-- Error State -->
            <div v-else-if="error" class="error-state">
              <i class="bi bi-exclamation-triangle"></i>
              <p>{{ error }}</p>
              <button class="btn secondary" @click="loadClients">Retry</button>
            </div>

            <!-- Empty State -->
            <div v-else-if="filteredClients.length === 0 && !searchQuery" class="empty-state">
              <i class="bi bi-people"></i>
              <h3>No clients yet</h3>
              <p>Start by adding your first client</p>
              <button class="btn primary" @click="showAddClientModal = true">
                <i class="bi bi-plus"></i>
                Add Client
              </button>
            </div>

            <!-- Search Empty State -->
            <div v-else-if="filteredClients.length === 0 && searchQuery" class="empty-state">
              <i class="bi bi-search"></i>
              <h3>No results found</h3>
              <p>Try adjusting your search terms</p>
            </div>

            <!-- Clients Table -->
            <table v-else class="table">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Contact</th>
                  <th>Email</th>
                  <th>Phone</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="client in filteredClients" :key="client.id">
                  <td>
                    <div class="client-info">
                      <strong>{{ client.name }}</strong>
                      <div v-if="client.notes" class="client-notes">{{ client.notes }}</div>
                    </div>
                  </td>
                  <td>{{ client.phone || '—' }}</td>
                  <td>{{ client.email || '—' }}</td>
                  <td>{{ client.phone || '—' }}</td>
                  <td>
                    <span class="badge active">Active</span>
                  </td>
                  <td>
                    <div class="actions">
                      <button 
                        class="btn secondary small" 
                        @click="viewClient(client)"
                        title="View Details"
                      >
                        <i class="bi bi-eye"></i>
                        View
                      </button>
                      <button 
                        class="btn secondary small" 
                        @click="editClient(client)"
                        title="Edit Client"
                      >
                        <i class="bi bi-pencil"></i>
                      </button>
                      <button 
                        class="btn danger small" 
                        @click="deleteClient(client)"
                        title="Delete Client"
                      >
                        <i class="bi bi-trash"></i>
                      </button>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Sidebar -->
        <div class="sidebar">
          <div class="right-card">
            <h2>Top 3 Clients</h2>
            <div class="divider"></div>
            <div class="top-clients">
              <div v-if="topClients.length === 0" class="empty-message">
                No client data yet
              </div>
              <div v-else class="client-list">
                <div 
                  v-for="(client, index) in topClients" 
                  :key="client.client_id" 
                  class="top-client"
                >
                  <span class="rank">{{ index + 1 }}.</span>
                  <strong>{{ client.client_name }}</strong>
                  <div class="client-meta">₱{{ formatCurrency(client.total_revenue) }}</div>
                </div>
              </div>
            </div>
          </div>

          <div class="stats-card">
            <h3>Client Statistics</h3>
            <div class="stat-item">
              <span class="stat-label">Total Clients</span>
              <span class="stat-value">{{ clients.length }}</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Active This Month</span>
              <span class="stat-value">{{ activeClientsThisMonth }}</span>
            </div>
          </div>
          
          <button 
            v-if="canBulkImport" 
            class="btn secondary import-btn" 
            @click="showImportModal = true"
          >
            <i class="bi bi-upload"></i>
            Import CSV
          </button>
          <div v-else class="upgrade-hint-badge" title="Upgrade to Growth plan for CSV import">
            <i class="bi bi-lock"></i>
            Import CSV
            <span class="badge-text">Growth</span>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit Client Modal -->
    <div v-if="showAddClientModal || showEditClientModal" class="modal-overlay" @click="closeModals">
      <div class="modal" @click.stop>
        <div class="modal-header">
          <h2>{{ showEditClientModal ? 'Edit Client' : 'Add New Client' }}</h2>
          <button class="btn-close" @click="closeModals">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <form @submit.prevent="submitClientForm" class="modal-body">
          <div class="field">
            <label for="clientName">Client Name *</label>
            <input
              id="clientName"
              v-model="clientForm.name"
              type="text"
              placeholder="Enter client name"
              required
              :disabled="isSubmitting"
            />
            <div v-if="clientFormErrors.name" class="error-message">
              {{ clientFormErrors.name }}
            </div>
          </div>

          <div class="field">
            <label for="clientEmail">Email Address</label>
            <input
              id="clientEmail"
              v-model="clientForm.email"
              type="email"
              placeholder="Enter email address"
              :disabled="isSubmitting"
            />
            <div v-if="clientFormErrors.email" class="error-message">
              {{ clientFormErrors.email }}
            </div>
          </div>

          <div class="field">
            <label for="clientPhone">Phone Number</label>
            <input
              id="clientPhone"
              v-model="clientForm.phone"
              type="tel"
              placeholder="Enter phone number"
              :disabled="isSubmitting"
            />
            <div v-if="clientFormErrors.phone" class="error-message">
              {{ clientFormErrors.phone }}
            </div>
          </div>

          <div class="field">
            <label for="clientNotes">Notes</label>
            <textarea
              id="clientNotes"
              v-model="clientForm.notes"
              placeholder="Additional notes about this client"
              rows="3"
              :disabled="isSubmitting"
            ></textarea>
            <div v-if="clientFormErrors.notes" class="error-message">
              {{ clientFormErrors.notes }}
            </div>
          </div>
        </form>

        <div class="modal-footer">
          <button type="button" class="btn secondary" @click="closeModals" :disabled="isSubmitting">
            Cancel
          </button>
          <button 
            type="submit" 
            class="btn primary" 
            @click="submitClientForm"
            :disabled="isSubmitting || !clientForm.name"
          >
            <span v-if="isSubmitting" class="spinner"></span>
            {{ showEditClientModal ? 'Update Client' : 'Add Client' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Client Details Modal -->
    <div v-if="showClientDetailsModal" class="modal-overlay" @click="closeModals">
      <div class="modal large" @click.stop>
        <div class="modal-header">
          <h2>{{ selectedClient?.name }}</h2>
          <button class="btn-close" @click="closeModals">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body">
          <div class="client-details">
            <div class="detail-section">
              <h3>Contact Information</h3>
              <div class="detail-grid">
                <div class="detail-item">
                  <label>Email</label>
                  <span>{{ selectedClient?.email || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Phone</label>
                  <span>{{ selectedClient?.phone || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Added</label>
                  <span>{{ formatDate(selectedClient?.created_at) }}</span>
                </div>
              </div>
            </div>

            <div v-if="selectedClient?.notes" class="detail-section">
              <h3>Notes</h3>
              <p>{{ selectedClient.notes }}</p>
            </div>

            <div class="detail-section">
              <h3>Recent Activity</h3>
              <div v-if="clientInvoices.length === 0" class="empty-message">
                No invoices yet
              </div>
              <div v-else class="activity-list">
                <div 
                  v-for="invoice in clientInvoices.slice(0, 5)" 
                  :key="invoice.id"
                  class="activity-item"
                >
                  <div class="activity-content">
                    <strong>Invoice #{{ invoice.id }}</strong>
                    <div class="activity-meta">
                      {{ formatDate(invoice.created_at) }} • ₱{{ formatCurrency(invoice.grand_total) }}
                    </div>
                  </div>
                  <span class="badge" :class="invoice.status">
                    {{ invoice.status }}
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn secondary" @click="editClient(selectedClient)">
            <i class="bi bi-pencil"></i>
            Edit Client
          </button>
          <button class="btn primary" @click="closeModals">
            Close
          </button>
        </div>
      </div>
    </div>

    <!-- CSV Import Modal -->
    <div v-if="showImportModal" class="modal-overlay" @click="closeImportModal">
      <div class="modal import-modal" @click.stop>
        <div class="modal-header">
          <h2>Import Clients from CSV</h2>
          <button class="btn-close" @click="closeImportModal">
            <i class="bi bi-x"></i>
          </button>
        </div>
        
        <div class="modal-body">
          <!-- Step 1: Upload -->
          <div v-if="importStep === 'upload'" class="import-step">
            <div class="import-instructions">
              <h3>Upload your CSV file</h3>
              <p>Your CSV file should include columns for client information. Download our template to see the expected format.</p>
              
              <a 
                :href="apiBaseUrl + '/import/template/clients'"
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
                Import {{ importPreviewData.total_count }} Clients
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
                  <span class="stat-label">Imported</span>
                </div>
                <div class="stat">
                  <span class="stat-number warning">{{ importResults.data.skipped }}</span>
                  <span class="stat-label">Skipped</span>
                </div>
              </div>
              
              <div v-if="importResults.data?.errors?.length" class="import-errors">
                <h4>Errors:</h4>
                <ul>
                  <li v-for="(err, index) in importResults.data.errors.slice(0, 10)" :key="index">
                    {{ err }}
                  </li>
                </ul>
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

<script>
import { ref, computed, onMounted, watch } from 'vue'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'

export default {
  name: 'Clients',
  setup() {
    // Organization store for plan gating
    const orgStore = useOrganizationStore()
    const canBulkImport = computed(() => orgStore.canBulkImport)
    
    // Reactive state
    const clients = ref([])
    const isLoading = ref(false)
    const error = ref('')
    const successMessage = ref('')
    const errorMessage = ref('')
    const searchQuery = ref('')
    const activeTab = ref('all')
    
    // Modal states
    const showAddClientModal = ref(false)
    const showEditClientModal = ref(false)
    const showClientDetailsModal = ref(false)
    const showImportModal = ref(false)
    const selectedClient = ref(null)
    const isSubmitting = ref(false)
    
    // Import state
    const importStep = ref('upload') // upload, preview, results
    const importFile = ref(null)
    const importPreviewData = ref({ headers: [], records: [], total_count: 0, preview_count: 0 })
    const importResults = ref({ success: false, message: '', data: null })
    const isImporting = ref(false)
    const isDragOver = ref(false)
    const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'
    
    // Client form data
    const clientForm = ref({
      name: '',
      email: '',
      phone: '',
      notes: ''
    })
    const clientFormErrors = ref({})
    
    // Client details
    const clientInvoices = ref([])
    const topClients = ref([])
    
    // Computed properties
    const filteredClients = computed(() => {
      let filtered = clients.value
      
      // Apply search filter
      if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase()
        filtered = filtered.filter(client => 
          client.name.toLowerCase().includes(query) ||
          (client.email && client.email.toLowerCase().includes(query)) ||
          (client.phone && client.phone.includes(query))
        )
      }
      
      // Apply tab filter (for future implementation)
      if (activeTab.value === 'prospective') {
        // Filter logic for prospective clients
        // This would depend on business logic - maybe clients with no invoices
        filtered = filtered.filter(client => !client.has_invoices)
      } else if (activeTab.value === 'current') {
        // Filter logic for current clients
        filtered = filtered.filter(client => client.has_invoices)
      }
      
      return filtered.sort((a, b) => a.name.localeCompare(b.name))
    })
    
    const activeClientsThisMonth = computed(() => {
      // This would typically come from API, for now return a placeholder
      return clients.value.length
    })
    
    // Methods
    const loadClients = async () => {
      isLoading.value = true
      error.value = ''
      
      try {
        const response = await ApiService.getClients()
        clients.value = response || []
        await loadTopClients()
      } catch (err) {
        console.error('Error loading clients:', err)
        error.value = err.response?.data?.message || 'Failed to load clients'
      } finally {
        isLoading.value = false
      }
    }
    
    const loadTopClients = async () => {
      try {
        // Get top 3 clients by sales from API (use 365 days for broader results)
        const response = await ApiService.getTopClients({ limit: 3, days: 365 })
        // API returns array directly with client_name field
        topClients.value = Array.isArray(response) ? response : []
      } catch (err) {
        console.error('Error loading top clients:', err)
        // Fallback to empty array if API fails
        topClients.value = []
      }
    }
    
    const resetClientForm = () => {
      clientForm.value = {
        name: '',
        email: '',
        phone: '',
        notes: ''
      }
      clientFormErrors.value = {}
    }
    
    const validateClientForm = () => {
      const errors = {}
      
      if (!clientForm.value.name?.trim()) {
        errors.name = 'Client name is required'
      }
      
      if (clientForm.value.email && !isValidEmail(clientForm.value.email)) {
        errors.email = 'Please enter a valid email address'
      }
      
      clientFormErrors.value = errors
      return Object.keys(errors).length === 0
    }
    
    const isValidEmail = (email) => {
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
      return emailRegex.test(email)
    }
    
    const submitClientForm = async () => {
      if (!validateClientForm()) return
      
      isSubmitting.value = true
      errorMessage.value = ''
      
      try {
        const clientData = {
          name: clientForm.value.name.trim(),
          email: clientForm.value.email?.trim() || null,
          phone: clientForm.value.phone?.trim() || null,
          notes: clientForm.value.notes?.trim() || null
        }
        
        let response
        if (showEditClientModal.value) {
          response = await ApiService.updateClient(selectedClient.value.id, clientData)
          successMessage.value = 'Client updated successfully'
          
          // Update the client in the list
          const index = clients.value.findIndex(c => c.id === selectedClient.value.id)
          if (index !== -1) {
            clients.value[index] = response
          }
        } else {
          response = await ApiService.createClient(clientData)
          successMessage.value = 'Client added successfully'
          clients.value.push(response)
        }
        
        closeModals()
        setTimeout(() => {
          successMessage.value = ''
        }, 3000)
        
        await loadTopClients() // Refresh top clients
        
      } catch (err) {
        console.error('Error saving client:', err)
        errorMessage.value = err.response?.data?.error || 'Failed to save client'
        setTimeout(() => {
          errorMessage.value = ''
        }, 5000)
      } finally {
        isSubmitting.value = false
      }
    }
    
    const editClient = (client) => {
      selectedClient.value = client
      clientForm.value = {
        name: client.name,
        email: client.email || '',
        phone: client.phone || '',
        notes: client.notes || ''
      }
      showClientDetailsModal.value = false
      showEditClientModal.value = true
    }
    
    const viewClient = async (client) => {
      selectedClient.value = client
      showClientDetailsModal.value = true
      
      // Load client invoices
      try {
        const response = await ApiService.getClientInvoices(client.id)
        clientInvoices.value = response.invoices || []
      } catch (err) {
        console.error('Error loading client invoices:', err)
        clientInvoices.value = []
      }
    }
    
    const deleteClient = async (client) => {
      if (!confirm(`Are you sure you want to delete "${client.name}"? This action cannot be undone.`)) {
        return
      }
      
      try {
        await ApiService.deleteClient(client.id)
        clients.value = clients.value.filter(c => c.id !== client.id)
        successMessage.value = 'Client deleted successfully'
        setTimeout(() => {
          successMessage.value = ''
        }, 3000)
        
        await loadTopClients() // Refresh top clients
        
      } catch (err) {
        console.error('Error deleting client:', err)
        errorMessage.value = err.response?.data?.error || 'Failed to delete client'
        setTimeout(() => {
          errorMessage.value = ''
        }, 5000)
      }
    }
    
    const closeModals = () => {
      showAddClientModal.value = false
      showEditClientModal.value = false
      showClientDetailsModal.value = false
      selectedClient.value = null
      clientInvoices.value = []
      resetClientForm()
    }
    
    // Import methods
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
        formData.append('type', 'clients')
        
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
        
        const response = await ApiService.importClients(formData)
        
        importResults.value = {
          success: response.success,
          message: response.message,
          data: response.data
        }
        importStep.value = 'results'
        
        // Refresh clients list
        if (response.success) {
          await loadClients()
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
    
    const formatDate = (dateString) => {
      if (!dateString) return '—'
      return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric'
      })
    }
    
    const formatCurrency = (value) => {
      const num = parseFloat(value) || 0
      return num.toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 })
    }
    
    // Debounced search
    let searchTimeout = null
    const debouncedSearch = () => {
      clearTimeout(searchTimeout)
      searchTimeout = setTimeout(() => {
        // Search is handled by computed property, no additional action needed
      }, 300)
    }
    
    // Watchers
    watch(() => errorMessage.value, (newValue) => {
      if (newValue) {
        setTimeout(() => {
          errorMessage.value = ''
        }, 5000)
      }
    })
    
    // Lifecycle
    onMounted(() => {
      loadClients()
    })
    
    return {
      // State
      clients,
      isLoading,
      error,
      successMessage,
      errorMessage,
      searchQuery,
      activeTab,
      
      // Modal states
      showAddClientModal,
      showEditClientModal,
      showClientDetailsModal,
      showImportModal,
      selectedClient,
      isSubmitting,
      
      // Import state
      importStep,
      importFile,
      importPreviewData,
      importResults,
      isImporting,
      isDragOver,
      apiBaseUrl,
      
      // Form data
      clientForm,
      clientFormErrors,
      clientInvoices,
      topClients,
      
      // Computed
      filteredClients,
      activeClientsThisMonth,
      canBulkImport,
      
      // Methods
      loadClients,
      submitClientForm,
      editClient,
      viewClient,
      deleteClient,
      closeModals,
      closeImportModal,
      handleFileSelect,
      handleFileDrop,
      previewImport,
      executeImport,
      finishImport,
      formatDate,
      formatCurrency,
      debouncedSearch
    }
  }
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

.split {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 2rem;
  align-items: start;
}

.main-content {
  background: #ffffff;
  border-radius: 0;
  padding: 2rem;
  box-shadow: none;
  border: none;
  margin: 0;
}

.toolbar {
  display: flex;
  justify-content: space-between;
  align-items: center;
  gap: 2rem;
  flex-wrap: wrap;
  margin-bottom: 2rem;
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

.btn.small {
  padding: 0.5rem 1rem;
  font-size: 0.75rem;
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

.search {
  flex: 1;
  min-width: 220px;
  display: flex;
  align-items: center;
  border: 1px solid #d1d5db;
  background: #ffffff;
  border-radius: 8px;
  padding: 10px 12px;
  gap: 10px;
}

.search input {
  border: 0;
  outline: 0;
  flex: 1;
  font-size: 15px;
  background: transparent;
  color: #1f2937;
}

.search input::placeholder {
  color: #9ca3af;
}

.search i {
  color: #9ca3af;
  font-size: 16px;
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

.client-info strong {
  display: block;
  color: #1f2937;
  margin-bottom: 2px;
  font-weight: 600;
}

.client-notes {
  font-size: 13px;
  color: #6b7280;
  max-width: 200px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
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

.badge.active {
  background: #d1fae5;
  color: #065f46;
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

.actions {
  display: flex;
  gap: 0.5rem;
  align-items: center;
}

.sidebar {
  display: flex;
  flex-direction: column;
  gap: 1.5rem;
  background-color: white;
}

.right-card {
  background: linear-gradient(135deg, #ff6b5f 0%, #ff5a4d 100%);
  color: #ffffff;
  padding: 1.5rem;
  border-radius: 12px;
  box-shadow: 0 4px 12px rgba(255, 107, 95, 0.2);
}

.right-card h2 {
  margin: 4px 0 0;
  font-size: 20px;
  font-weight: 700;
}

.divider {
  height: 1px;
  background: rgba(255, 255, 255, 0.4);
  margin: 18px 0;
}

.top-clients {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.top-client {
  display: flex;
  align-items: center;
  gap: 8px;
}

.rank {
  font-weight: 700;
  opacity: 0.8;
}

.client-meta {
  font-size: 13px;
  opacity: 0.8;
  margin-top: 2px;
}

.stats-card {
  background: #ffffff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 1.5rem;
  box-shadow: 0 2px 4px -1px rgba(0, 0, 0, 0.1);
}

.stats-card h3 {
  margin: 0 0 1rem;
  font-size: 1.125rem;
  font-weight: 600;
  color: #1f2937;
}

.stat-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 0;
  border-bottom: 1px solid #f3f4f6;
}

.stat-item:last-child {
  border-bottom: none;
}

.stat-label {
  color: #6b7280;
  font-size: 0.875rem;
}

.stat-value {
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

.field {
  margin-bottom: 1.5rem;
}

.field label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
  color: #374151;
  font-size: 0.875rem;
}

.field input,
.field textarea {
  width: 100%;
  border: 1px solid #d1d5db;
  background: #ffffff;
  padding: 0.75rem;
  border-radius: 8px;
  font-size: 1rem;
  color: #1f2937;
  transition: all 0.2s;
}

.field input:focus,
.field textarea:focus {
  outline: none;
  border-color: #ff6b5f;
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

.field input::placeholder,
.field textarea::placeholder {
  color: #9ca3af;
}

.error-message {
  color: #ef4444;
  font-size: 0.875rem;
  margin-top: 0.25rem;
}

.client-details {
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

.detail-grid {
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

.activity-list {
  display: flex;
  flex-direction: column;
  gap: 0.75rem;
}

.activity-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.75rem;
  background: #f9fafb;
  border-radius: 8px;
}

.activity-content strong {
  display: block;
  color: #1f2937;
  margin-bottom: 0.125rem;
}

.activity-meta {
  font-size: 0.8125rem;
  color: #6b7280;
}

.empty-message {
  text-align: center;
  color: #6b7280;
  font-style: italic;
  padding: 2rem;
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

/* Responsive */
@media (max-width: 768px) {
  .page-header {
    padding: 1.5rem;
  }
  
  .main-content {
    padding: 1.5rem;
  }
  
  .toolbar {
    flex-direction: column;
    align-items: stretch;
  }
  
  .search {
    min-width: auto;
  }
  
  .split {
    grid-template-columns: 1fr;
    gap: 1.5rem;
  }
  
  .sidebar {
    order: -1;
  }
  
  .modal {
    margin: 1rem;
    max-width: calc(100vw - 2rem);
  }
  
  .modal-footer {
    flex-wrap: wrap;
  }
  
  .detail-grid {
    grid-template-columns: 1fr;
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

/* Import Button */
.import-btn {
  width: 100%;
  margin-top: 1rem;
}

/* Upgrade hint badge for locked features */
.upgrade-hint-badge {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  margin-top: 1rem;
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
  color: #1f2937;
}

.import-instructions p {
  color: #6b7280;
  margin-bottom: 1rem;
}

.download-template-btn {
  margin-top: 0.5rem;
}

.file-drop-zone {
  border: 2px dashed #d1d5db;
  border-radius: 12px;
  padding: 3rem 2rem;
  text-align: center;
  transition: all 0.2s;
  background: #fafafa;
}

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
  color: #6b7280;
  margin: 0.5rem 0;
}

.file-input-label {
  cursor: pointer;
}

.file-input-label input {
  display: none;
}

.selected-file {
  margin-top: 1rem;
  padding: 0.75rem 1rem;
  background: #e7f5e8;
  border-radius: 8px;
  color: #166534;
  display: inline-flex;
  align-items: center;
  gap: 0.5rem;
}

.import-actions {
  display: flex;
  justify-content: flex-end;
  gap: 1rem;
  margin-top: 2rem;
  padding-top: 1.5rem;
  border-top: 1px solid #e5e7eb;
}

.import-preview-header {
  margin-bottom: 1.5rem;
}

.import-preview-header h3 {
  margin: 0 0 0.25rem;
  color: #1f2937;
}

.import-preview-header p {
  margin: 0;
  color: #6b7280;
  font-size: 0.875rem;
}

.preview-table-wrapper {
  overflow-x: auto;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  max-height: 300px;
  overflow-y: auto;
}

.preview-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 0.875rem;
}

.preview-table th {
  background: #f9fafb;
  padding: 0.75rem;
  text-align: left;
  font-weight: 600;
  color: #374151;
  border-bottom: 1px solid #e5e7eb;
  position: sticky;
  top: 0;
  white-space: nowrap;
}

.preview-table td {
  padding: 0.75rem;
  border-bottom: 1px solid #f3f4f6;
  color: #1f2937;
  max-width: 200px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}

.preview-table tr:last-child td {
  border-bottom: none;
}

.import-results {
  text-align: center;
  padding: 2rem;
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

.result-icon i {
  font-size: 2.5rem;
}

.result-icon.success {
  background: #d1fae5;
  color: #059669;
}

.result-icon.error {
  background: #fee2e2;
  color: #dc2626;
}

.import-results h3 {
  margin: 0 0 0.5rem;
  color: #1f2937;
}

.import-results > p {
  color: #6b7280;
  margin-bottom: 1.5rem;
}

.result-stats {
  display: flex;
  justify-content: center;
  gap: 3rem;
  margin-bottom: 1.5rem;
}

.result-stats .stat {
  text-align: center;
}

.result-stats .stat-number {
  display: block;
  font-size: 2rem;
  font-weight: 700;
}

.result-stats .stat-number.success {
  color: #059669;
}

.result-stats .stat-number.warning {
  color: #d97706;
}

.result-stats .stat-label {
  color: #6b7280;
  font-size: 0.875rem;
}

.import-errors {
  text-align: left;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-radius: 8px;
  padding: 1rem;
  max-height: 150px;
  overflow-y: auto;
}

.import-errors h4 {
  margin: 0 0 0.5rem;
  color: #991b1b;
  font-size: 0.875rem;
}

.import-errors ul {
  margin: 0;
  padding-left: 1.25rem;
}

.import-errors li {
  color: #b91c1c;
  font-size: 0.8125rem;
  margin-bottom: 0.25rem;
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
</style>