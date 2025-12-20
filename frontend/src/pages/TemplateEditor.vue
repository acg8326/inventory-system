<template>
  <div class="template-editor">
    <!-- Header -->
    <div class="page-header">
      <div class="header-content">
        <h1>Invoice Templates</h1>
        <p class="subtitle">Customize how your invoices look to clients</p>
      </div>
      
      <!-- Plan Badge -->
      <div v-if="!canEditTemplates" class="upgrade-badge">
        <span class="lock-icon">🔒</span>
        <span>Growth Plan Feature</span>
        <button @click="showUpgradeModal = true" class="upgrade-btn-small">Upgrade</button>
      </div>
    </div>

    <!-- Loading State -->
    <div v-if="loading" class="loading-state">
      <div class="loading-spinner"></div>
      <p>Loading templates...</p>
    </div>

    <!-- Template Selection -->
    <div v-else-if="templates.length > 0" class="template-grid">
      <div
        v-for="template in templates"
        :key="template.id"
        :class="['template-card', { active: activeTemplate === template.id, customized: template.is_customized }]"
        @click="selectTemplate(template.id)"
      >
        <div class="template-preview">
          <div class="preview-placeholder" :style="{ background: template.config?.primary_color || '#1a365d' }">
            <span class="preview-icon">📄</span>
            <span class="preview-name">{{ template.name }}</span>
          </div>
          <div v-if="activeTemplate === template.id" class="active-badge">Active</div>
          <div v-if="template.is_customized" class="customized-badge">Customized</div>
        </div>
        <div class="template-info">
          <h3>{{ template.name }}</h3>
          <p>{{ template.description }}</p>
        </div>
        <div class="template-actions">
          <button 
            v-if="activeTemplate !== template.id"
            @click.stop="activateTemplate(template.id)" 
            class="btn-activate"
            :disabled="!canEditTemplates"
          >
            Use Template
          </button>
          <button 
            @click.stop="openEditor(template)" 
            class="btn-customize"
            :disabled="!canEditTemplates"
          >
            <span v-if="canEditTemplates">Customize</span>
            <span v-else>🔒 Customize</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else class="empty-state">
      <div class="empty-icon">📄</div>
      <h3>No Templates Available</h3>
      <p>Templates could not be loaded. Please refresh the page or try again later.</p>
      <button @click="loadTemplates" class="btn-retry">Retry</button>
    </div>

    <!-- Editor Modal -->
    <div v-if="showEditor" class="editor-modal-overlay" @click.self="closeEditor">
      <div class="editor-modal">
        <div class="editor-header">
          <h2>Customize {{ selectedTemplate?.name }} Template</h2>
          <button @click="closeEditor" class="close-btn">&times;</button>
        </div>
        
        <div class="editor-body">
          <!-- Sidebar Controls -->
          <div class="editor-sidebar">
            <div class="section">
              <h4>Colors</h4>
              <div class="color-input">
                <label>Primary Color</label>
                <input type="color" v-model="editorConfig.primary_color" />
                <span class="color-value">{{ editorConfig.primary_color }}</span>
              </div>
              <div class="color-input">
                <label>Secondary Color</label>
                <input type="color" v-model="editorConfig.secondary_color" />
                <span class="color-value">{{ editorConfig.secondary_color }}</span>
              </div>
              <div class="color-input">
                <label>Accent Color</label>
                <input type="color" v-model="editorConfig.accent_color" />
                <span class="color-value">{{ editorConfig.accent_color }}</span>
              </div>
            </div>

            <div class="section">
              <h4>Typography</h4>
              <div class="select-input">
                <label>Font Family</label>
                <select v-model="editorConfig.font_family">
                  <option v-for="font in fontOptions" :key="font.value" :value="font.value">
                    {{ font.label }}
                  </option>
                </select>
              </div>
            </div>

            <div class="section">
              <h4>Logo</h4>
              <div class="toggle-input">
                <label>Show Logo</label>
                <input type="checkbox" v-model="editorConfig.show_logo" />
              </div>
              <div v-if="editorConfig.show_logo" class="select-input">
                <label>Logo Size</label>
                <select v-model="editorConfig.logo_size">
                  <option value="small">Small</option>
                  <option value="medium">Medium</option>
                  <option value="large">Large</option>
                </select>
              </div>
              <div class="select-input">
                <label>Header Position</label>
                <select v-model="editorConfig.header_position">
                  <option value="left">Left</option>
                  <option value="center">Center</option>
                  <option value="right">Right</option>
                </select>
              </div>
            </div>

            <div class="section">
              <h4>Table Style</h4>
              <div class="radio-group">
                <label v-for="style in tableStyles" :key="style.value" class="radio-option">
                  <input type="radio" v-model="editorConfig.table_style" :value="style.value" />
                  <span>{{ style.label }}</span>
                </label>
              </div>
            </div>

            <div class="section">
              <h4>Sections</h4>
              <div v-for="section in sectionOptions" :key="section.key" class="toggle-input">
                <label>{{ section.label }}</label>
                <input 
                  type="checkbox" 
                  v-model="editorConfig.sections[section.key]"
                  :disabled="section.required"
                />
              </div>
            </div>
          </div>

          <!-- Live Preview -->
          <div class="editor-preview">
            <div class="preview-header">
              <h4>Live Preview</h4>
              <button @click="refreshPreview" class="refresh-btn">↻ Refresh</button>
            </div>
            <div 
              class="preview-container"
              :style="previewStyles"
            >
              <div class="invoice-preview" :class="editorConfig.table_style">
                <!-- Header Section -->
                <div v-if="editorConfig.sections.header" class="preview-section header-section" :style="{ textAlign: editorConfig.header_position }">
                  <div v-if="editorConfig.show_logo" class="logo-placeholder" :class="editorConfig.logo_size">
                    LOGO
                  </div>
                  <div class="company-info">
                    <h2 :style="{ color: editorConfig.primary_color }">Your Company Name</h2>
                    <p>123 Business Street, City</p>
                  </div>
                </div>

                <!-- Invoice Details -->
                <div v-if="editorConfig.sections.invoice_details" class="preview-section details-row">
                  <div class="invoice-number">
                    <span class="label">Invoice #</span>
                    <span class="value" :style="{ color: editorConfig.accent_color }">INV-2025-0001</span>
                  </div>
                  <div class="invoice-date">
                    <span class="label">Date</span>
                    <span class="value">Jan 15, 2025</span>
                  </div>
                </div>

                <!-- Billing Info -->
                <div v-if="editorConfig.sections.billing_info" class="preview-section billing-section">
                  <h4 :style="{ color: editorConfig.secondary_color }">Bill To:</h4>
                  <p>Sample Client Inc.</p>
                  <p>456 Client Avenue</p>
                </div>

                <!-- Items Table -->
                <div v-if="editorConfig.sections.items_table" class="preview-section">
                  <table class="items-table">
                    <thead>
                      <tr :style="{ backgroundColor: editorConfig.primary_color, color: '#fff' }">
                        <th>Item</th>
                        <th>Qty</th>
                        <th>Price</th>
                        <th>Total</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr>
                        <td>Product A</td>
                        <td>2</td>
                        <td>₱500.00</td>
                        <td>₱1,000.00</td>
                      </tr>
                      <tr>
                        <td>Service B</td>
                        <td>1</td>
                        <td>₱1,500.00</td>
                        <td>₱1,500.00</td>
                      </tr>
                    </tbody>
                  </table>
                </div>

                <!-- Totals -->
                <div v-if="editorConfig.sections.totals" class="preview-section totals-section">
                  <div class="total-row">
                    <span>Subtotal</span>
                    <span>₱2,500.00</span>
                  </div>
                  <div class="total-row">
                    <span>Tax (12%)</span>
                    <span>₱300.00</span>
                  </div>
                  <div class="total-row grand-total" :style="{ color: editorConfig.primary_color }">
                    <span>Total</span>
                    <span>₱2,800.00</span>
                  </div>
                </div>

                <!-- Notes -->
                <div v-if="editorConfig.sections.notes" class="preview-section notes-section">
                  <h4 :style="{ color: editorConfig.secondary_color }">Notes</h4>
                  <p>Thank you for your business!</p>
                </div>

                <!-- Footer -->
                <div v-if="editorConfig.sections.footer" class="preview-section footer-section">
                  <p :style="{ color: editorConfig.secondary_color }">Payment is due within 30 days.</p>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="editor-footer">
          <button @click="resetTemplate" class="btn-reset">Reset to Default</button>
          <div class="footer-actions">
            <button @click="closeEditor" class="btn-cancel">Cancel</button>
            <button @click="saveTemplate" class="btn-save" :disabled="saving">
              {{ saving ? 'Saving...' : 'Save Changes' }}
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Upgrade Modal -->
    <div v-if="showUpgradeModal" class="upgrade-modal-overlay" @click.self="showUpgradeModal = false">
      <div class="upgrade-modal">
        <h3>Unlock Template Customization</h3>
        <p>Invoice template customization is available on the <strong>Growth Plan</strong>.</p>
        <ul class="upgrade-features">
          <li>✨ Customize colors, fonts, and layout</li>
          <li>📝 Choose from multiple template designs</li>
          <li>🎨 Add your logo and branding</li>
          <li>📄 Professional invoice appearance</li>
        </ul>
        <div class="upgrade-actions">
          <button @click="showUpgradeModal = false" class="btn-cancel">Maybe Later</button>
          <router-link to="/settings" class="btn-upgrade">Upgrade to Growth</router-link>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, reactive } from 'vue'
import { useOrganizationStore } from '../stores/organization'
import api from '../services/api'

const orgStore = useOrganizationStore()

// State
const templates = ref([])
const activeTemplate = ref('classic')
const showEditor = ref(false)
const showUpgradeModal = ref(false)
const selectedTemplate = ref(null)
const saving = ref(false)
const loading = ref(true)

// Editor config
const editorConfig = reactive({
  primary_color: '#1a365d',
  secondary_color: '#2d3748',
  accent_color: '#3182ce',
  font_family: 'Inter, sans-serif',
  show_logo: true,
  logo_size: 'medium',
  header_position: 'left',
  table_style: 'bordered',
  sections: {
    header: true,
    billing_info: true,
    invoice_details: true,
    items_table: true,
    totals: true,
    notes: true,
    footer: true,
  }
})

// Options
const fontOptions = [
  { value: 'Inter, sans-serif', label: 'Inter' },
  { value: 'Poppins, sans-serif', label: 'Poppins' },
  { value: 'Roboto, sans-serif', label: 'Roboto' },
  { value: 'Open Sans, sans-serif', label: 'Open Sans' },
  { value: 'Georgia, serif', label: 'Georgia' },
]

const tableStyles = [
  { value: 'bordered', label: 'Bordered' },
  { value: 'minimal', label: 'Minimal' },
  { value: 'striped', label: 'Striped' },
]

const sectionOptions = [
  { key: 'header', label: 'Header', required: true },
  { key: 'billing_info', label: 'Billing Info', required: true },
  { key: 'invoice_details', label: 'Invoice Details', required: true },
  { key: 'items_table', label: 'Items Table', required: true },
  { key: 'totals', label: 'Totals', required: true },
  { key: 'notes', label: 'Notes', required: false },
  { key: 'footer', label: 'Footer', required: false },
]

// Computed
const canEditTemplates = computed(() => orgStore.canEditInvoiceTemplates)

const previewStyles = computed(() => ({
  fontFamily: editorConfig.font_family,
}))

// Methods
async function loadTemplates() {
  try {
    loading.value = true
    const response = await api.getInvoiceTemplates()
    templates.value = response.templates || []
    activeTemplate.value = response.active_template || 'classic'
  } catch (error) {
    console.error('Failed to load templates:', error)
    // Set default templates if API fails
    templates.value = []
  } finally {
    loading.value = false
  }
}

function selectTemplate(templateId) {
  if (canEditTemplates.value) {
    const template = templates.value.find(t => t.id === templateId)
    if (template) {
      openEditor(template)
    }
  }
}

function openEditor(template) {
  if (!canEditTemplates.value) {
    showUpgradeModal.value = true
    return
  }
  
  selectedTemplate.value = template
  // Load template config into editor
  Object.assign(editorConfig, template.config)
  showEditor.value = true
}

function closeEditor() {
  showEditor.value = false
  selectedTemplate.value = null
}

async function activateTemplate(templateId) {
  if (!canEditTemplates.value) {
    showUpgradeModal.value = true
    return
  }

  try {
    await api.activateInvoiceTemplate(templateId)
    activeTemplate.value = templateId
  } catch (error) {
    console.error('Failed to activate template:', error)
  }
}

async function saveTemplate() {
  if (!selectedTemplate.value) return
  
  try {
    saving.value = true
    await api.updateInvoiceTemplate(selectedTemplate.value.id, { ...editorConfig })
    
    // Refresh templates
    await loadTemplates()
    closeEditor()
  } catch (error) {
    console.error('Failed to save template:', error)
  } finally {
    saving.value = false
  }
}

async function resetTemplate() {
  if (!selectedTemplate.value) return
  
  if (confirm('Reset this template to its default settings?')) {
    try {
      await api.resetInvoiceTemplate(selectedTemplate.value.id)
      await loadTemplates()
      closeEditor()
    } catch (error) {
      console.error('Failed to reset template:', error)
    }
  }
}

function refreshPreview() {
  // Force re-render
}

// Lifecycle
onMounted(() => {
  loadTemplates()
})
</script>

<style scoped>
.template-editor {
  padding: 24px;
  max-width: 1400px;
  margin: 0 auto;
}

.page-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 32px;
}

.header-content h1 {
  font-size: 28px;
  font-weight: 700;
  color: #1a1a2e;
  margin: 0;
}

.subtitle {
  color: #6b7280;
  margin-top: 4px;
}

.upgrade-badge {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 8px 16px;
  background: #fef3c7;
  border-radius: 8px;
  font-size: 14px;
  color: #92400e;
}

.lock-icon {
  font-size: 16px;
}

.upgrade-btn-small {
  padding: 4px 12px;
  background: #f59e0b;
  color: white;
  border: none;
  border-radius: 4px;
  cursor: pointer;
  font-size: 12px;
  font-weight: 600;
}

/* Loading State */
.loading-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 80px 24px;
  color: #6b7280;
}

.loading-spinner {
  width: 48px;
  height: 48px;
  border: 4px solid #e5e7eb;
  border-top-color: #3b82f6;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.loading-state p {
  margin-top: 16px;
  font-size: 16px;
}

/* Empty State */
.empty-state {
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  padding: 80px 24px;
  background: #f9fafb;
  border-radius: 12px;
  text-align: center;
}

.empty-icon {
  font-size: 64px;
  margin-bottom: 16px;
}

.empty-state h3 {
  font-size: 20px;
  font-weight: 600;
  color: #374151;
  margin: 0 0 8px;
}

.empty-state p {
  color: #6b7280;
  margin: 0 0 24px;
  max-width: 400px;
}

.btn-retry {
  padding: 10px 24px;
  background: #3b82f6;
  color: white;
  border: none;
  border-radius: 8px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
}

.btn-retry:hover {
  background: #2563eb;
}

/* Preview Placeholder */
.preview-placeholder {
  width: 100%;
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: white;
  gap: 8px;
}

.preview-icon {
  font-size: 48px;
  opacity: 0.8;
}

.preview-name {
  font-size: 16px;
  font-weight: 600;
}

/* Template Grid */
.template-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
  gap: 24px;
}

.template-card {
  background: white;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  overflow: hidden;
  transition: all 0.2s;
  cursor: pointer;
}

.template-card:hover {
  border-color: #3b82f6;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
}

.template-card.active {
  border-color: #10b981;
}

.template-preview {
  position: relative;
  height: 200px;
  background: #f3f4f6;
  display: flex;
  align-items: center;
  justify-content: center;
}

.preview-img {
  max-width: 100%;
  max-height: 100%;
  object-fit: contain;
}

.active-badge {
  position: absolute;
  top: 12px;
  right: 12px;
  padding: 4px 12px;
  background: #10b981;
  color: white;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.customized-badge {
  position: absolute;
  top: 12px;
  left: 12px;
  padding: 4px 12px;
  background: #6366f1;
  color: white;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.template-info {
  padding: 16px;
  border-bottom: 1px solid #e5e7eb;
}

.template-info h3 {
  font-size: 18px;
  font-weight: 600;
  margin: 0 0 4px;
}

.template-info p {
  color: #6b7280;
  font-size: 14px;
  margin: 0;
}

.template-actions {
  padding: 16px;
  display: flex;
  gap: 12px;
}

.btn-activate,
.btn-customize {
  flex: 1;
  padding: 10px;
  border-radius: 8px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-activate {
  background: #3b82f6;
  color: white;
  border: none;
}

.btn-activate:hover:not(:disabled) {
  background: #2563eb;
}

.btn-customize {
  background: white;
  color: #374151;
  border: 1px solid #d1d5db;
}

.btn-customize:hover:not(:disabled) {
  background: #f9fafb;
}

.btn-activate:disabled,
.btn-customize:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Editor Modal */
.editor-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
}

.editor-modal {
  background: white;
  border-radius: 16px;
  width: 95vw;
  max-width: 1200px;
  max-height: 90vh;
  display: flex;
  flex-direction: column;
  overflow: hidden;
}

.editor-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
}

.editor-header h2 {
  margin: 0;
  font-size: 20px;
}

.close-btn {
  background: none;
  border: none;
  font-size: 28px;
  color: #6b7280;
  cursor: pointer;
  line-height: 1;
}

.editor-body {
  display: flex;
  flex: 1;
  overflow: hidden;
}

.editor-sidebar {
  width: 300px;
  padding: 20px;
  border-right: 1px solid #e5e7eb;
  overflow-y: auto;
}

.section {
  margin-bottom: 24px;
}

.section h4 {
  font-size: 14px;
  font-weight: 600;
  color: #374151;
  margin: 0 0 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.color-input {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 12px;
}

.color-input label {
  flex: 1;
  font-size: 14px;
  color: #4b5563;
}

.color-input input[type="color"] {
  width: 40px;
  height: 32px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
}

.color-value {
  font-family: monospace;
  font-size: 12px;
  color: #6b7280;
}

.select-input {
  margin-bottom: 12px;
}

.select-input label {
  display: block;
  font-size: 14px;
  color: #4b5563;
  margin-bottom: 6px;
}

.select-input select {
  width: 100%;
  padding: 8px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 14px;
}

.toggle-input {
  display: flex;
  align-items: center;
  justify-content: space-between;
  margin-bottom: 12px;
}

.toggle-input label {
  font-size: 14px;
  color: #4b5563;
}

.radio-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.radio-option {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 14px;
  color: #4b5563;
  cursor: pointer;
}

/* Preview */
.editor-preview {
  flex: 1;
  padding: 20px;
  background: #f3f4f6;
  overflow: auto;
}

.preview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 16px;
}

.preview-header h4 {
  margin: 0;
  font-size: 14px;
  color: #6b7280;
}

.refresh-btn {
  padding: 6px 12px;
  background: white;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
  font-size: 14px;
}

.preview-container {
  background: white;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
  padding: 40px;
  min-height: 500px;
}

.invoice-preview {
  max-width: 600px;
  margin: 0 auto;
}

.preview-section {
  margin-bottom: 24px;
}

.header-section .logo-placeholder {
  display: inline-block;
  background: #e5e7eb;
  color: #6b7280;
  font-weight: 600;
  border-radius: 4px;
  margin-bottom: 12px;
}

.logo-placeholder.small { width: 80px; height: 40px; line-height: 40px; text-align: center; }
.logo-placeholder.medium { width: 120px; height: 60px; line-height: 60px; text-align: center; }
.logo-placeholder.large { width: 160px; height: 80px; line-height: 80px; text-align: center; }

.company-info h2 {
  margin: 0 0 4px;
  font-size: 24px;
}

.company-info p {
  margin: 0;
  color: #6b7280;
}

.details-row {
  display: flex;
  justify-content: space-between;
  padding: 16px;
  background: #f9fafb;
  border-radius: 8px;
}

.details-row .label {
  display: block;
  font-size: 12px;
  color: #6b7280;
  margin-bottom: 4px;
}

.details-row .value {
  font-weight: 600;
}

.billing-section h4 {
  margin: 0 0 8px;
  font-size: 14px;
}

.billing-section p {
  margin: 2px 0;
  color: #4b5563;
}

.items-table {
  width: 100%;
  border-collapse: collapse;
}

.items-table th,
.items-table td {
  padding: 12px;
  text-align: left;
}

.bordered .items-table th,
.bordered .items-table td {
  border: 1px solid #e5e7eb;
}

.minimal .items-table th {
  border-bottom: 2px solid #e5e7eb;
}

.minimal .items-table td {
  border-bottom: 1px solid #f3f4f6;
}

.striped .items-table tr:nth-child(even) {
  background: #f9fafb;
}

.totals-section {
  max-width: 250px;
  margin-left: auto;
}

.total-row {
  display: flex;
  justify-content: space-between;
  padding: 8px 0;
  border-bottom: 1px solid #f3f4f6;
}

.grand-total {
  font-size: 18px;
  font-weight: 700;
  border-bottom: none;
  padding-top: 12px;
}

.notes-section h4 {
  font-size: 14px;
  margin: 0 0 8px;
}

.notes-section p {
  margin: 0;
  color: #6b7280;
  font-style: italic;
}

.footer-section {
  text-align: center;
  padding-top: 24px;
  border-top: 1px solid #e5e7eb;
}

.footer-section p {
  margin: 0;
  font-size: 12px;
}

/* Editor Footer */
.editor-footer {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 24px;
  border-top: 1px solid #e5e7eb;
  background: #f9fafb;
}

.btn-reset {
  padding: 10px 20px;
  background: none;
  border: 1px solid #d1d5db;
  color: #6b7280;
  border-radius: 8px;
  cursor: pointer;
}

.footer-actions {
  display: flex;
  gap: 12px;
}

.btn-cancel,
.btn-save {
  padding: 10px 24px;
  border-radius: 8px;
  font-weight: 500;
  cursor: pointer;
}

.btn-cancel {
  background: white;
  border: 1px solid #d1d5db;
  color: #374151;
}

.btn-save {
  background: #3b82f6;
  border: none;
  color: white;
}

.btn-save:hover:not(:disabled) {
  background: #2563eb;
}

.btn-save:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* Upgrade Modal */
.upgrade-modal-overlay {
  position: fixed;
  inset: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1001;
}

.upgrade-modal {
  background: white;
  border-radius: 16px;
  padding: 32px;
  max-width: 400px;
  text-align: center;
}

.upgrade-modal h3 {
  margin: 0 0 12px;
  font-size: 24px;
}

.upgrade-modal p {
  color: #6b7280;
  margin-bottom: 20px;
}

.upgrade-features {
  list-style: none;
  padding: 0;
  margin: 0 0 24px;
  text-align: left;
}

.upgrade-features li {
  padding: 8px 0;
  color: #374151;
}

.upgrade-actions {
  display: flex;
  gap: 12px;
  justify-content: center;
}

.btn-upgrade {
  padding: 12px 24px;
  background: linear-gradient(135deg, #f59e0b, #f97316);
  color: white;
  text-decoration: none;
  border-radius: 8px;
  font-weight: 600;
}
</style>
