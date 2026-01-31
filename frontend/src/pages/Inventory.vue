<template>
  <div class="page">
    <div class="page-header">
      <h1>Inventory</h1>
      <div class="split">
        <div class="main-content">
          <div class="toolbar">
            <div class="top-product-card">
              <div class="card-label">Top Selling Product</div>
              <h2>{{ topProduct?.name || 'No data yet' }}</h2>
            </div>
            
            <div class="search">
              <i class="bi bi-search"></i>
              <input 
                v-model="searchQuery" 
                placeholder="Search inventory" 
                @input="debouncedSearch"
              />
            </div>
          </div>

          <div class="chips">
            <button 
              class="chip" 
              :class="{ active: activeFilter === 'all' }"
              @click="activeFilter = 'all'"
            >
              All
            </button>
            <button 
              class="chip" 
              :class="{ active: activeFilter === 'new' }"
              @click="activeFilter = 'new'"
            >
              New this month
            </button>
            <button 
              class="chip" 
              :class="{ active: activeFilter === 'low_stock' }"
              @click="activeFilter = 'low_stock'"
            >
              Low stock
            </button>
            <button 
              class="chip" 
              :class="{ active: activeFilter === 'out_of_stock' }"
              @click="activeFilter = 'out_of_stock'"
            >
              Out of stock
            </button>
            <button 
              class="chip" 
              :class="{ active: activeFilter === 'services' }"
              @click="activeFilter = 'services'"
            >
              Services
            </button>
          </div>

          <div class="section">
            <h2>Inventory</h2>
            
            <!-- Loading State -->
            <div v-if="isLoading" class="loading-state">
              <div class="spinner"></div>
              <p>Loading inventory...</p>
            </div>

            <!-- Error State -->
            <div v-else-if="error" class="error-state">
              <i class="bi bi-exclamation-triangle"></i>
              <p>{{ error }}</p>
              <button class="btn secondary" @click="loadInventory">Retry</button>
            </div>

            <!-- Empty State -->
            <div v-else-if="filteredInventory.length === 0 && !searchQuery && activeFilter === 'all'" class="empty-state">
              <i class="bi bi-box-seam"></i>
              <h3>No inventory items yet</h3>
              <p>Start by adding your first product or service</p>
              <button class="btn primary" @click="showAddItemModal = true">
                <i class="bi bi-plus"></i>
                Add Item
              </button>
            </div>

            <!-- Search/Filter Empty State -->
            <div v-else-if="filteredInventory.length === 0" class="empty-state">
              <i class="bi bi-search"></i>
              <h3>No items found</h3>
              <p>Try adjusting your search or filter</p>
            </div>

            <!-- Inventory Table -->
            <table v-else class="table">
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Category</th>
                  <th>Stock</th>
                  <th>Price</th>
                  <th>Status</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody>
                <tr v-for="item in filteredInventory" :key="item.id">
                  <td>
                    <div class="item-info">
                      <strong>{{ item.name }}</strong>
                      <div v-if="item.sku" class="item-sku">SKU: {{ item.sku }}</div>
                    </div>
                  </td>
                  <td>{{ item.category || '—' }}</td>
                  <td>
                    <div class="stock-info">
                      <span class="stock-quantity">{{ item.qty_on_hand }}</span>
                      <span v-if="item.unit" class="stock-unit">{{ item.unit }}</span>
                    </div>
                  </td>
                  <td>₱{{ formatPrice(item.catalog_price) }}</td>
                  <td>
                    <span 
                      class="badge" 
                      :class="getStockStatusClass(item)"
                    >
                      {{ getStockStatus(item) }}
                    </span>
                  </td>
                  <td>
                    <div class="actions">
                      <button 
                        class="btn secondary small" 
                        @click="viewItem(item)"
                        title="View Details"
                      >
                        <i class="bi bi-eye"></i>
                      </button>
                      <button 
                        class="btn secondary small" 
                        @click="editItem(item)"
                        title="Edit Item"
                      >
                        <i class="bi bi-pencil"></i>
                      </button>
                      <button 
                        class="btn secondary small" 
                        @click="adjustStock(item)"
                        title="Adjust Stock"
                      >
                        <i class="bi bi-box"></i>
                      </button>
                      <button 
                        class="btn danger small" 
                        @click="deleteItem(item)"
                        title="Delete Item"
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
          <button class="btn secondary add-item-btn" @click="showAddItemModal = true">
            <i class="bi bi-plus"></i>
            Add item
          </button>
          
          <button 
            v-if="canBulkImport" 
            class="btn secondary add-item-btn" 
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

          <div class="stats-card">
            <h3>Inventory Stats</h3>
            <div class="stat-item">
              <span class="stat-label">Total Items</span>
              <span class="stat-value">{{ inventory.length }}</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Low Stock</span>
              <span class="stat-value low-stock">{{ lowStockCount }}</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Out of Stock</span>
              <span class="stat-value out-stock">{{ outOfStockCount }}</span>
            </div>
            <div class="stat-item">
              <span class="stat-label">Total Value</span>
              <span class="stat-value">₱{{ formatPrice(totalInventoryValue) }}</span>
            </div>
          </div>

          <div v-if="lowStockItems.length > 0" class="alert-card">
            <h3>
              <i class="bi bi-exclamation-triangle"></i>
              Low Stock Alert
            </h3>
            <div class="alert-list">
              <div 
                v-for="item in lowStockItems.slice(0, 5)" 
                :key="item.id"
                class="alert-item"
              >
                <span class="item-name">{{ item.name }}</span>
                <span class="stock-level">{{ item.qty_on_hand }} left</span>
              </div>
            </div>
            <button v-if="lowStockItems.length > 5" class="view-all-btn">
              View all {{ lowStockItems.length }} items
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Add/Edit Item Modal -->
    <div v-if="showAddItemModal || showEditItemModal" class="modal-overlay" @click="closeModals">
      <div class="modal" @click.stop>
        <div class="modal-header">
          <h2>{{ showEditItemModal ? 'Edit Item' : 'Add New Item' }}</h2>
          <button class="btn-close" @click="closeModals">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <form @submit.prevent="submitItemForm" class="modal-body">
          <div class="form-grid">
            <div class="field">
              <label for="itemName">Item Name *</label>
              <input
                id="itemName"
                v-model="itemForm.name"
                type="text"
                placeholder="Enter item name"
                required
                :disabled="isSubmitting"
              />
              <div v-if="itemFormErrors.name" class="error-message">
                {{ itemFormErrors.name }}
              </div>
            </div>

            <div class="field">
              <label for="itemSku">SKU</label>
              <input
                id="itemSku"
                v-model="itemForm.sku"
                type="text"
                placeholder="Enter SKU"
                :disabled="isSubmitting"
              />
            </div>

            <div class="field">
              <label for="itemCategory">Category</label>
              <input
                id="itemCategory"
                v-model="itemForm.category"
                type="text"
                placeholder="Enter category"
                :disabled="isSubmitting"
              />
            </div>

            <div class="field">
              <label for="itemUnit">Unit</label>
              <select
                id="itemUnit"
                v-model="itemForm.unit"
                :disabled="isSubmitting"
              >
                <option value="">Select unit</option>
                <option value="Piece">Piece</option>
                <option value="Hour">Hour</option>
                <option value="Service">Service</option>
                <option value="License">License</option>
                <option value="kg">Kilogram</option>
                <option value="lbs">Pounds</option>
                <option value="Box">Box</option>
                <option value="Package">Package</option>
              </select>
            </div>

            <div class="field">
              <label for="itemPrice">Catalog Price *</label>
              <input
                id="itemPrice"
                v-model="itemForm.catalog_price"
                type="number"
                step="0.01"
                min="0"
                placeholder="0.00"
                required
                :disabled="isSubmitting"
              />
              <div v-if="itemFormErrors.catalog_price" class="error-message">
                {{ itemFormErrors.catalog_price }}
              </div>
            </div>

            <div class="field">
              <label for="itemStock">Stock Quantity *</label>
              <input
                id="itemStock"
                v-model="itemForm.qty_on_hand"
                type="number"
                min="0"
                placeholder="0"
                required
                :disabled="isSubmitting"
              />
              <div v-if="itemFormErrors.qty_on_hand" class="error-message">
                {{ itemFormErrors.qty_on_hand }}
              </div>
            </div>

            <div class="field">
              <label for="itemReorder">Reorder Level</label>
              <input
                id="itemReorder"
                v-model="itemForm.reorder_level"
                type="number"
                min="0"
                placeholder="0"
                :disabled="isSubmitting"
              />
              <small class="field-help">Alert when stock falls below this level</small>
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
            @click="submitItemForm"
            :disabled="isSubmitting || !itemForm.name || !itemForm.catalog_price"
          >
            <span v-if="isSubmitting" class="spinner"></span>
            {{ showEditItemModal ? 'Update Item' : 'Add Item' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Stock Adjustment Modal -->
    <div v-if="showStockModal" class="modal-overlay" @click="closeModals">
      <div class="modal" @click.stop>
        <div class="modal-header">
          <h2>Adjust Stock - {{ selectedItem?.name }}</h2>
          <button class="btn-close" @click="closeModals">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <form @submit.prevent="submitStockAdjustment" class="modal-body">
          <div class="current-stock">
            <label>Current Stock</label>
            <div class="stock-display">
              {{ selectedItem?.qty_on_hand || 0 }} {{ selectedItem?.unit || 'units' }}
            </div>
          </div>

          <div class="field">
            <label for="adjustmentType">Adjustment Type</label>
            <select
              id="adjustmentType"
              v-model="stockForm.adjustment_type"
              required
              :disabled="isSubmitting"
            >
              <option value="">Select adjustment type</option>
              <option value="add">Add Stock</option>
              <option value="deduct">Deduct Stock</option>
              <option value="set">Set Stock Level</option>
            </select>
          </div>

          <div class="field">
            <label for="adjustmentQuantity">
              {{ stockForm.adjustment_type === 'set' ? 'New Stock Level' : 'Quantity' }} *
            </label>
            <input
              id="adjustmentQuantity"
              v-model="stockForm.quantity"
              type="number"
              min="0"
              step="1"
              placeholder="0"
              required
              :disabled="isSubmitting"
            />
          </div>

          <div class="field">
            <label for="adjustmentReason">Reason *</label>
            <select
              id="adjustmentReason"
              v-model="stockForm.reason"
              required
              :disabled="isSubmitting"
            >
              <option value="">Select reason</option>
              <option value="Stock received">Stock received</option>
              <option value="Stock damaged">Stock damaged</option>
              <option value="Stock stolen">Stock stolen</option>
              <option value="Stock correction">Stock correction</option>
              <option value="Physical count">Physical count</option>
              <option value="Other">Other</option>
            </select>
          </div>

          <div class="field">
            <label for="adjustmentNotes">Notes</label>
            <textarea
              id="adjustmentNotes"
              v-model="stockForm.notes"
              placeholder="Additional notes (optional)"
              rows="3"
              :disabled="isSubmitting"
            ></textarea>
          </div>

          <div v-if="stockForm.adjustment_type && stockForm.quantity" class="preview-adjustment">
            <div class="preview-label">Preview:</div>
            <div class="preview-calculation">
              <span class="old-stock">{{ selectedItem?.qty_on_hand || 0 }}</span>
              <i class="bi bi-arrow-right"></i>
              <span class="new-stock">{{ calculateNewStock() }}</span>
              <span class="units">{{ selectedItem?.unit || 'units' }}</span>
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
            @click="submitStockAdjustment"
            :disabled="isSubmitting || !stockForm.adjustment_type || !stockForm.quantity || !stockForm.reason"
          >
            <span v-if="isSubmitting" class="spinner"></span>
            Adjust Stock
          </button>
        </div>
      </div>
    </div>

    <!-- Item Details Modal -->
    <div v-if="showItemDetailsModal" class="modal-overlay" @click="closeModals">
      <div class="modal large" @click.stop>
        <div class="modal-header">
          <h2>{{ selectedItem?.name }}</h2>
          <button class="btn-close" @click="closeModals">
            <i class="bi bi-x"></i>
          </button>
        </div>

        <div class="modal-body">
          <div class="item-details">
            <div class="detail-section">
              <h3>Product Information</h3>
              <div class="detail-grid">
                <div class="detail-item">
                  <label>SKU</label>
                  <span>{{ selectedItem?.sku || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Category</label>
                  <span>{{ selectedItem?.category || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Unit</label>
                  <span>{{ selectedItem?.unit || '—' }}</span>
                </div>
                <div class="detail-item">
                  <label>Price</label>
                  <span>₱{{ formatPrice(selectedItem?.catalog_price) }}</span>
                </div>
              </div>
            </div>

            <div class="detail-section">
              <h3>Stock Information</h3>
              <div class="detail-grid">
                <div class="detail-item">
                  <label>Current Stock</label>
                  <span>{{ selectedItem?.qty_on_hand || 0 }} {{ selectedItem?.unit || 'units' }}</span>
                </div>
                <div class="detail-item">
                  <label>Reorder Level</label>
                  <span>{{ selectedItem?.reorder_level || 0 }} {{ selectedItem?.unit || 'units' }}</span>
                </div>
                <div class="detail-item">
                  <label>Stock Status</label>
                  <span 
                    class="badge" 
                    :class="getStockStatusClass(selectedItem)"
                  >
                    {{ getStockStatus(selectedItem) }}
                  </span>
                </div>
                <div class="detail-item">
                  <label>Stock Value</label>
                  <span>₱{{ formatPrice((selectedItem?.qty_on_hand || 0) * (selectedItem?.catalog_price || 0)) }}</span>
                </div>
              </div>
            </div>

            <div class="detail-section">
              <h3>Recent Activity</h3>
              <div v-if="itemMovements.length === 0" class="empty-message">
                No recent stock movements
              </div>
              <div v-else class="activity-list">
                <div 
                  v-for="movement in itemMovements.slice(0, 10)" 
                  :key="movement.id"
                  class="activity-item"
                >
                  <div class="activity-content">
                    <strong>{{ movement.type }}</strong>
                    <div class="activity-meta">
                      {{ formatDate(movement.created_at) }} • 
                      {{ movement.quantity > 0 ? '+' : '' }}{{ movement.quantity }} {{ selectedItem?.unit || 'units' }}
                    </div>
                    <div v-if="movement.reason" class="activity-reason">{{ movement.reason }}</div>
                  </div>
                  <div class="activity-impact" :class="movement.quantity > 0 ? 'positive' : 'negative'">
                    {{ movement.quantity > 0 ? '+' : '' }}{{ movement.quantity }}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="modal-footer">
          <button class="btn secondary" @click="adjustStock(selectedItem)">
            <i class="bi bi-box"></i>
            Adjust Stock
          </button>
          <button class="btn secondary" @click="editItem(selectedItem)">
            <i class="bi bi-pencil"></i>
            Edit Item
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
          <h2>Import Inventory from CSV</h2>
          <button class="btn-close" @click="closeImportModal">
            <i class="bi bi-x"></i>
          </button>
        </div>
        
        <div class="modal-body">
          <!-- Step 1: Upload -->
          <div v-if="importStep === 'upload'" class="import-step">
            <div class="import-instructions">
              <h3>Upload your CSV file</h3>
              <p>Your CSV file should include columns for product information. Download our template to see the expected format.</p>
              
              <a 
                :href="apiBaseUrl + '/import/template/inventory'"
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
                Import {{ importPreviewData.total_count }} Items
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
import { ref, computed, onMounted } from 'vue'
import ApiService from '../services/api.js'
import { useOrganizationStore } from '../stores/organization.js'

export default {
  name: 'Inventory',
  setup() {
    // Organization store for plan gating
    const orgStore = useOrganizationStore()
    const canBulkImport = computed(() => orgStore.canBulkImport)
    
    // Reactive state
    const inventory = ref([])
    const isLoading = ref(false)
    const error = ref('')
    const successMessage = ref('')
    const errorMessage = ref('')
    const searchQuery = ref('')
    const activeFilter = ref('all')
    
    // Modal states
    const showAddItemModal = ref(false)
    const showEditItemModal = ref(false)
    const showItemDetailsModal = ref(false)
    const showStockModal = ref(false)
    const showImportModal = ref(false)
    const selectedItem = ref(null)
    const isSubmitting = ref(false)
    
    // Import state
    const importStep = ref('upload') // upload, preview, results
    const importFile = ref(null)
    const importPreviewData = ref({ headers: [], records: [], total_count: 0, preview_count: 0 })
    const importResults = ref({ success: false, message: '', data: null })
    const isImporting = ref(false)
    const isDragOver = ref(false)
    const apiBaseUrl = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'
    
    // Form data
    const itemForm = ref({
      name: '',
      sku: '',
      category: '',
      unit: '',
      catalog_price: '',
      qty_on_hand: '',
      reorder_level: ''
    })
    const itemFormErrors = ref({})
    
    const stockForm = ref({
      adjustment_type: '',
      quantity: '',
      reason: '',
      notes: ''
    })
    
    // Additional data
    const topProduct = ref(null)
    const itemMovements = ref([])
    
    // Computed properties
    const filteredInventory = computed(() => {
      let filtered = inventory.value
      
      // Apply search filter
      if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase()
        filtered = filtered.filter(item => 
          item.name.toLowerCase().includes(query) ||
          (item.sku && item.sku.toLowerCase().includes(query)) ||
          (item.category && item.category.toLowerCase().includes(query))
        )
      }
      
      // Apply category/status filters
      if (activeFilter.value === 'new') {
        const oneMonthAgo = new Date()
        oneMonthAgo.setMonth(oneMonthAgo.getMonth() - 1)
        filtered = filtered.filter(item => 
          new Date(item.created_at) > oneMonthAgo
        )
      } else if (activeFilter.value === 'low_stock') {
        // Low stock: has some stock but below reorder level (excludes out of stock)
        filtered = filtered.filter(item => {
          const qty = parseInt(item.qty_on_hand) || 0
          const reorderLevel = parseInt(item.reorder_level) || 0
          return qty > 0 && qty <= reorderLevel
        })
      } else if (activeFilter.value === 'out_of_stock') {
        // Out of stock: quantity is zero or less
        filtered = filtered.filter(item => {
          const qty = parseInt(item.qty_on_hand) || 0
          return qty <= 0
        })
      } else if (activeFilter.value === 'services') {
        // Filter for services only - NOT by qty_on_hand === 0
        filtered = filtered.filter(item => 
          item.unit === 'Service' || item.unit === 'Hour' ||
          item.category === 'Services' || item.category === 'Service'
        )
      }
      
      return filtered.sort((a, b) => a.name.localeCompare(b.name))
    })
    
    const lowStockItems = computed(() => {
      return inventory.value.filter(item => {
        const qty = parseInt(item.qty_on_hand) || 0
        const reorderLevel = parseInt(item.reorder_level) || 0
        return qty > 0 && qty <= reorderLevel
      })
    })
    
    const lowStockCount = computed(() => lowStockItems.value.length)
    
    const outOfStockCount = computed(() => {
      return inventory.value.filter(item => {
        const qty = parseInt(item.qty_on_hand) || 0
        return qty <= 0
      }).length
    })
    
    const totalInventoryValue = computed(() => {
      return inventory.value.reduce((total, item) => {
        return total + (item.qty_on_hand * item.catalog_price)
      }, 0)
    })
    
    // Methods
    const loadInventory = async () => {
      isLoading.value = true
      error.value = ''
      
      try {
        const response = await ApiService.getInventory()
        inventory.value = response.data || []
        await loadTopProduct()
      } catch (err) {
        console.error('Error loading inventory:', err)
        error.value = err.response?.data?.message || 'Failed to load inventory'
      } finally {
        isLoading.value = false
      }
    }
    
    const loadTopProduct = async () => {
      try {
        // Call API to get actual top selling product
        const response = await ApiService.getTopProducts({ limit: 1, days: 30 })
        if (response && response.length > 0) {
          topProduct.value = {
            name: response[0].product_name,
            total_sold: response[0].total_sold,
            total_revenue: response[0].total_revenue
          }
        } else {
          // Fallback if no sales data
          topProduct.value = null
        }
      } catch (err) {
        console.error('Error loading top product:', err)
        topProduct.value = null
      }
    }
    
    const resetItemForm = () => {
      itemForm.value = {
        name: '',
        sku: '',
        category: '',
        unit: '',
        catalog_price: '',
        qty_on_hand: '',
        reorder_level: ''
      }
      itemFormErrors.value = {}
    }
    
    const resetStockForm = () => {
      stockForm.value = {
        adjustment_type: '',
        quantity: '',
        reason: '',
        notes: ''
      }
    }
    
    const validateItemForm = () => {
      const errors = {}
      
      if (!itemForm.value.name?.trim()) {
        errors.name = 'Item name is required'
      }
      
      if (!itemForm.value.catalog_price || itemForm.value.catalog_price < 0) {
        errors.catalog_price = 'Catalog price is required and must be positive'
      }
      
      if (itemForm.value.qty_on_hand === '' || itemForm.value.qty_on_hand < 0) {
        errors.qty_on_hand = 'Stock quantity is required and must be non-negative'
      }
      
      itemFormErrors.value = errors
      return Object.keys(errors).length === 0
    }
    
    const submitItemForm = async () => {
      if (!validateItemForm()) return
      
      isSubmitting.value = true
      errorMessage.value = ''
      
      try {
        const itemData = {
          name: itemForm.value.name.trim(),
          sku: itemForm.value.sku?.trim() || null,
          category: itemForm.value.category?.trim() || null,
          unit: itemForm.value.unit || null,
          catalog_price: parseFloat(itemForm.value.catalog_price),
          qty_on_hand: parseInt(itemForm.value.qty_on_hand),
          reorder_level: parseInt(itemForm.value.reorder_level) || 0
        }
        
        let response
        if (showEditItemModal.value) {
          response = await ApiService.updateInventoryItem(selectedItem.value.id, itemData)
          successMessage.value = 'Item updated successfully'
          
          // Update the item in the list
          const index = inventory.value.findIndex(i => i.id === selectedItem.value.id)
          if (index !== -1) {
            inventory.value[index] = response.data
          }
        } else {
          response = await ApiService.createInventoryItem(itemData)
          successMessage.value = 'Item added successfully'
          inventory.value.push(response.data)
        }
        
        closeModals()
        setTimeout(() => {
          successMessage.value = ''
        }, 3000)
        
        await loadTopProduct() // Refresh top product
        
      } catch (err) {
        console.error('Error saving item:', err)
        errorMessage.value = err.response?.data?.message || 'Failed to save item'
        setTimeout(() => {
          errorMessage.value = ''
        }, 5000)
      } finally {
        isSubmitting.value = false
      }
    }
    
    const submitStockAdjustment = async () => {
      if (!stockForm.value.adjustment_type || !stockForm.value.quantity || !stockForm.value.reason) {
        return
      }
      
      isSubmitting.value = true
      errorMessage.value = ''
      
      try {
        const adjustmentData = {
          adjustment_type: stockForm.value.adjustment_type,
          quantity: parseFloat(stockForm.value.quantity),
          reason: stockForm.value.reason,
          notes: stockForm.value.notes?.trim() || null
        }
        
        const response = await ApiService.adjustStock(selectedItem.value.id, adjustmentData)
        successMessage.value = 'Stock adjusted successfully'
        
        // Update the item in the list
        const index = inventory.value.findIndex(i => i.id === selectedItem.value.id)
        if (index !== -1) {
          inventory.value[index] = response.inventory
        }
        
        closeModals()
        setTimeout(() => {
          successMessage.value = ''
        }, 3000)
        
      } catch (err) {
        console.error('Error adjusting stock:', err)
        errorMessage.value = err.response?.data?.message || 'Failed to adjust stock'
        setTimeout(() => {
          errorMessage.value = ''
        }, 5000)
      } finally {
        isSubmitting.value = false
      }
    }
    
    const editItem = (item) => {
      selectedItem.value = item
      itemForm.value = {
        name: item.name,
        sku: item.sku || '',
        category: item.category || '',
        unit: item.unit || '',
        catalog_price: item.catalog_price,
        qty_on_hand: item.qty_on_hand,
        reorder_level: item.reorder_level
      }
      showItemDetailsModal.value = false
      showEditItemModal.value = true
    }
    
    const viewItem = async (item) => {
      selectedItem.value = item
      showItemDetailsModal.value = true
      
      // Load item movements
      try {
        const response = await ApiService.getInventoryMovements(item.id)
        itemMovements.value = response.movements || []
      } catch (err) {
        console.error('Error loading item movements:', err)
        itemMovements.value = []
      }
    }
    
    const adjustStock = (item) => {
      selectedItem.value = item
      showItemDetailsModal.value = false
      showStockModal.value = true
      resetStockForm()
    }
    
    const deleteItem = async (item) => {
      if (!confirm(`Are you sure you want to delete "₱{item.name}"? This action cannot be undone.`)) {
        return
      }
      
      try {
        await ApiService.deleteInventoryItem(item.id)
        inventory.value = inventory.value.filter(i => i.id !== item.id)
        successMessage.value = 'Item deleted successfully'
        setTimeout(() => {
          successMessage.value = ''
        }, 3000)
        
        await loadTopProduct() // Refresh top product
        
      } catch (err) {
        console.error('Error deleting item:', err)
        errorMessage.value = err.response?.data?.message || 'Failed to delete item'
        setTimeout(() => {
          errorMessage.value = ''
        }, 5000)
      }
    }
    
    const closeModals = () => {
      showAddItemModal.value = false
      showEditItemModal.value = false
      showItemDetailsModal.value = false
      showStockModal.value = false
      selectedItem.value = null
      itemMovements.value = []
      resetItemForm()
      resetStockForm()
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
        formData.append('type', 'inventory')
        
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
        
        const response = await ApiService.importInventory(formData)
        
        importResults.value = {
          success: response.success,
          message: response.message,
          data: response.data
        }
        importStep.value = 'results'
        
        // Refresh inventory list
        if (response.success) {
          await loadInventory()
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
    
    const getStockStatus = (item) => {
      if (item.qty_on_hand === 0) return 'Out of Stock'
      if (item.qty_on_hand <= item.reorder_level) return 'Low Stock'
      return 'In Stock'
    }
    
    const getStockStatusClass = (item) => {
      if (item.qty_on_hand === 0) return 'out-stock'
      if (item.qty_on_hand <= item.reorder_level) return 'low'
      return 'active'
    }
    
    const calculateNewStock = () => {
      if (!stockForm.value.adjustment_type || !stockForm.value.quantity || !selectedItem.value) {
        return selectedItem.value?.qty_on_hand || 0
      }
      
      const currentStock = selectedItem.value.qty_on_hand
      const quantity = parseFloat(stockForm.value.quantity)
      
      switch (stockForm.value.adjustment_type) {
        case 'add':
          return currentStock + quantity
        case 'deduct':
          return Math.max(0, currentStock - quantity)
        case 'set':
          return quantity
        default:
          return currentStock
      }
    }
    
    const formatPrice = (price) => {
      return parseFloat(price || 0).toFixed(2)
    }
    
    const formatDate = (dateString) => {
      if (!dateString) return '—'
      return new Date(dateString).toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
      })
    }
    
    // Debounced search
    let searchTimeout = null
    const debouncedSearch = () => {
      clearTimeout(searchTimeout)
      searchTimeout = setTimeout(() => {
        // Search is handled by computed property, no additional action needed
      }, 300)
    }
    
    // Lifecycle
    onMounted(() => {
      loadInventory()
    })
    
    return {
      // State
      inventory,
      isLoading,
      error,
      successMessage,
      errorMessage,
      searchQuery,
      activeFilter,
      
      // Modal states
      showAddItemModal,
      showEditItemModal,
      showItemDetailsModal,
      showStockModal,
      showImportModal,
      selectedItem,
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
      itemForm,
      itemFormErrors,
      stockForm,
      topProduct,
      itemMovements,
      
      // Computed
      filteredInventory,
      lowStockItems,
      lowStockCount,
      outOfStockCount,
      totalInventoryValue,
      canBulkImport,
      
      // Methods
      loadInventory,
      submitItemForm,
      submitStockAdjustment,
      editItem,
      viewItem,
      adjustStock,
      deleteItem,
      closeModals,
      closeImportModal,
      handleFileSelect,
      handleFileDrop,
      previewImport,
      executeImport,
      finishImport,
      getStockStatus,
      getStockStatusClass,
      calculateNewStock,
      formatPrice,
      formatDate,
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
}/* Header */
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

.top-product-card {
  background: linear-gradient(135deg, #ff6b5f 0%, #ff5a4d 100%);
  color: #ffffff;
  padding: 1.5rem;
  border-radius: 12px;
  max-width: 320px;
  flex-shrink: 0;
  box-shadow: 0 4px 12px rgba(255, 107, 95, 0.2);
}

.top-product-card .card-label {
  font-size: 0.875rem;
  opacity: 0.9;
  margin-bottom: 0.25rem;
}

.top-product-card h2 {
  margin: 0;
  font-size: 1.25rem;
  font-weight: 700;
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

.chips {
  display: flex;
  gap: 0.5rem;
  flex-wrap: wrap;
  margin-bottom: 2rem;
}

.chip {
  background: #f3f4f6;
  border: 1px solid #d1d5db;
  padding: 0.5rem 0.75rem;
  border-radius: 6px;
  font-weight: 500;
  color: #374151;
  cursor: pointer;
  transition: all 0.2s;
  font-size: 0.875rem;
}

.chip:hover {
  border-color: #ff6b5f;
  background: #f9fafb;
}

.chip.active {
  background: #ff6b5f;
  color: white;
  border-color: #ff6b5f;
  box-shadow: 0 2px 4px rgba(255, 107, 95, 0.2);
}

.section h2 {
  margin: 0 0 1.5rem;
  font-size: 1.5rem;
  font-weight: 600;
  color: #1f2937;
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

.item-info strong {
  display: block;
  color: #1f2937;
  margin-bottom: 0.125rem;
  font-weight: 600;
}

.item-sku {
  font-size: 0.8125rem;
  color: #6b7280;
}

.stock-info {
  display: flex;
  align-items: center;
  gap: 0.25rem;
}

.stock-quantity {
  font-weight: 600;
  color: #1f2937;
}

.stock-unit {
  font-size: 0.8125rem;
  color: #6b7280;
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

.badge.low {
  background: #fef3c7;
  color: #92400e;
}

.badge.out-stock {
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

.add-item-btn {
  width: 100%;
  justify-content: center;
  background: #f3f4f6 !important;
  color: #374151 !important;
  border: 1px solid #e5e7eb;
}

.add-item-btn:hover {
  background: #e5e7eb !important;
  border-color: #ff6b5f;
}

/* Upgrade hint badge for locked features */
.upgrade-hint-badge {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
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

.stat-value.low-stock {
  color: #f59e0b;
}

.stat-value.out-stock {
  color: #ef4444;
}

.alert-card {
  background: #fef3c7;
  border: 1px solid #fcd34d;
  border-radius: 12px;
  padding: 1.5rem;
}

.alert-card h3 {
  margin: 0 0 1rem;
  font-size: 1rem;
  font-weight: 600;
  color: #92400e;
  display: flex;
  align-items: center;
  gap: 0.5rem;
}

.alert-list {
  display: flex;
  flex-direction: column;
  gap: 0.5rem;
}

.alert-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 0.5rem 0;
  border-bottom: 1px dashed rgba(146, 64, 14, 0.3);
}

.alert-item:last-child {
  border-bottom: none;
}

.item-name {
  font-weight: 600;
  color: #92400e;
}

.stock-level {
  font-size: 0.8125rem;
  color: #92400e;
  opacity: 0.8;
}

.view-all-btn {
  background: transparent;
  border: 1px dashed #92400e;
  color: #92400e;
  padding: 0.5rem 0.75rem;
  border-radius: 8px;
  font-size: 0.8125rem;
  font-weight: 600;
  cursor: pointer;
  margin-top: 0.5rem;
  width: 100%;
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

.form-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 1.5rem;
}

.field {
  margin-bottom: 1.5rem;
}

.field.full-width {
  grid-column: 1 / -1;
}

.field label {
  display: block;
  margin-bottom: 0.5rem;
  font-weight: 500;
  color: #374151;
  font-size: 0.875rem;
}

.field input,
.field textarea,
.field select {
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
.field textarea:focus,
.field select:focus {
  outline: none;
  border-color: #ff6b5f;
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

.field input::placeholder,
.field textarea::placeholder {
  color: #9ca3af;
}

.field-help {
  font-size: 0.8125rem;
  color: #6b7280;
  margin-top: 0.25rem;
}

.error-message {
  color: #ef4444;
  font-size: 0.875rem;
  margin-top: 0.25rem;
}

.current-stock {
  margin-bottom: 1.5rem;
  padding: 1rem;
  background: #f9fafb;
  border-radius: 8px;
  border: 1px solid #f3f4f6;
}

.current-stock label {
  font-size: 0.8125rem;
  color: #6b7280;
  font-weight: 600;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  margin-bottom: 0.25rem;
  display: block;
}

.stock-display {
  font-size: 1.125rem;
  font-weight: 700;
  color: #1f2937;
}

.preview-adjustment {
  margin-top: 1.5rem;
  padding: 1rem;
  background: #dbeafe;
  border-radius: 8px;
  border: 1px solid #bfdbfe;
}

.preview-label {
  font-size: 0.8125rem;
  color: #1e40af;
  font-weight: 600;
  margin-bottom: 0.5rem;
}

.preview-calculation {
  display: flex;
  align-items: center;
  gap: 0.75rem;
  font-size: 1rem;
  font-weight: 600;
}

.old-stock {
  color: #6b7280;
}

.new-stock {
  color: #1f2937;
}

.units {
  color: #6b7280;
  font-size: 0.875rem;
}

.item-details {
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
  align-items: flex-start;
  justify-content: space-between;
  padding: 0.75rem;
  background: #f9fafb;
  border-radius: 8px;
}

.activity-content {
  flex: 1;
}

.activity-content strong {
  display: block;
  color: #1f2937;
  margin-bottom: 0.125rem;
}

.activity-meta {
  font-size: 0.8125rem;
  color: #6b7280;
  margin-bottom: 0.125rem;
}

.activity-reason {
  font-size: 0.8125rem;
  color: #6b7280;
  font-style: italic;
}

.activity-impact {
  font-weight: 700;
  font-size: 0.875rem;
  padding: 0.25rem 0.5rem;
  border-radius: 4px;
}

.activity-impact.positive {
  background: #d1fae5;
  color: #065f46;
}

.activity-impact.negative {
  background: #fef3c7;
  color: #92400e;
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
  
  .top-product-card {
    max-width: none;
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
  
  .form-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 480px) {
  .chips {
    overflow-x: auto;
    flex-wrap: nowrap;
    padding-bottom: 0.5rem;
  }
  
  .chip {
    flex-shrink: 0;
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