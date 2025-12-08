<template>
  <div class="settings-container">
    <main class="main-content">
      <div class="settings-layout">
        <!-- Settings Navigation Sidebar -->
        <div class="settings-sidebar">
          <div class="brand-section">
            <div class="brand-logo"></div>
            <span class="brand-name">GoSevia</span>
          </div>
          
          <!-- Organization Section -->
          <div class="nav-section">
            <div class="section-label">ORGANIZATION</div>
            <div class="nav-links">
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'overview' }]"
                @click.prevent="activeSection = 'overview'"
              >
                Overview
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'billing' }]"
                @click.prevent="activeSection = 'billing'"
              >
                Plan & Billing
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'modules' }]"
                @click.prevent="activeSection = 'modules'"
              >
                Module Toggles
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'users' }]"
                @click.prevent="activeSection = 'users'"
              >
                User Management
              </a>
            </div>
          </div>
          
          <!-- Account Section -->
          <div class="nav-section">
            <div class="section-label">MY ACCOUNT</div>
            <div class="nav-links">
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'profile' }]"
                @click.prevent="activeSection = 'profile'"
              >
                Profile
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'password' }]"
                @click.prevent="activeSection = 'password'"
              >
                Change Password
              </a>
            </div>
          </div>
          
          <!-- Feature Settings -->
          <div class="nav-section">
            <div class="section-label">FEATURE SETTINGS</div>
            <div class="nav-links">
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'inventory-settings' }]"
                @click.prevent="activeSection = 'inventory-settings'"
              >
                Inventory Settings
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'invoicing-settings' }]"
                @click.prevent="activeSection = 'invoicing-settings'"
              >
                Invoicing Settings
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'reports-settings' }]"
                @click.prevent="activeSection = 'reports-settings'"
              >
                Reports Settings
              </a>
            </div>
          </div>
          
          <!-- Support Section -->
          <div class="nav-section">
            <div class="section-label">SUPPORT</div>
            <div class="nav-links">
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'support' }]"
                @click.prevent="activeSection = 'support'"
              >
                Contact Support
              </a>
            </div>
          </div>
          
          <!-- Current Plan Display -->
          <div class="plan-card">
            <div class="plan-label">Current Plan:</div>
            <strong class="plan-name">{{ currentPlan.name || 'Growth' }}</strong>
          </div>
        </div>
        
        <!-- Main Settings Content -->
        <div class="settings-content">
          <!-- Breadcrumbs -->
          <div class="breadcrumbs">
            <span class="breadcrumb-link">Settings</span>
            <span class="breadcrumb-separator">›</span>
            <span class="breadcrumb-link">Organization</span>
          </div>
          
          <!-- Loading State -->
          <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Loading settings...</span>
            </div>
            <div class="mt-2">Loading settings...</div>
          </div>
          
          <!-- Settings Content Based on Active Section -->
          <div v-else>
            <h1>Settings</h1>
            
            <!-- Organization Overview -->
            <div v-if="activeSection === 'overview'">
              <div class="settings-card org-info-card">
                <div class="card-content">
                  <div class="org-details">
                    <h2>Organization Info</h2>
                    <div class="org-info-grid">
                      <div class="info-item">
                        <span class="info-label">Business Name</span>
                        <div class="info-value">{{ organizationInfo.name || 'N/A' }}</div>
                      </div>
                      <div class="info-item">
                        <span class="info-label">Business Type</span>
                        <div class="info-value">{{ formatBusinessType(settings.business_type) }}</div>
                      </div>
                      <div class="info-item">
                        <span class="info-label">Pricing Mode</span>
                        <div class="info-value">{{ formatPricingMode(settings.default_pricing_mode) }}</div>
                      </div>
                      <div class="info-item">
                        <span class="info-label">Currency</span>
                        <div class="info-value">{{ settings.currency || 'PHP' }}</div>
                      </div>
                    </div>
                  </div>
                  <div class="org-logo-placeholder">
                    🖼
                  </div>
                </div>
                <button class="btn btn-primary" @click="editOrganization">
                  Edit Organization Details
                </button>
              </div>
              
              <!-- Current Plan Card -->
              <div class="section-spacing"></div>
              <div class="settings-card plan-info-card">
                <h2>Your Current Plan</h2>
                <div class="plan-details">
                  <div class="plan-info">
                    <div class="plan-price">
                      ₱{{ currentPlan.price || '3,999' }} 
                      <span class="plan-period">/ mo</span>
                    </div>
                    <ul class="plan-features">
                      <li v-for="feature in currentPlan.features" :key="feature">{{ feature }}</li>
                    </ul>
                    <div class="plan-actions">
                      <button class="btn btn-primary" @click="upgradePlan">Upgrade Plan</button>
                    </div>
                  </div>
                  <div class="plan-summary">
                    <div class="plan-name-display">{{ currentPlan.name || 'Growth' }}</div>
                    <div class="plan-price-display">₱ {{ currentPlan.price || '3,999' }} / mo</div>
                    <div class="plan-link">
                      <a href="#" class="link" @click.prevent="viewAllPlans">View all plans →</a>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Quick Actions -->
              <div class="section-spacing"></div>
              <div class="quick-actions-grid">
                <div class="settings-card quick-action-card">
                  <h2>Quick Actions</h2>
                  <button class="action-button" @click="manageUsers">
                    Manage Users
                  </button>
                </div>
                <div class="settings-card quick-action-card">
                  <h2>Contact Support</h2>
                  <button class="action-button" @click="contactSupport">
                    Contact Support
                  </button>
                </div>
              </div>
            </div>
            
            <!-- Module Toggles -->
            <div v-else-if="activeSection === 'modules'">
              <div class="settings-card">
                <h2>Module Configuration</h2>
                <p class="section-description">Enable or disable features for your organization.</p>
                
                <div class="module-toggles">
                  <div class="toggle-item">
                    <label class="toggle-label">
                      <input 
                        type="checkbox" 
                        v-model="settings.invoices_enabled"
                        @change="updateSettings"
                        class="toggle-input"
                      >
                      <span class="toggle-slider"></span>
                      Invoice Management
                    </label>
                    <p class="toggle-description">Enable invoice creation, editing, and management</p>
                  </div>
                  
                  <div class="toggle-item">
                    <label class="toggle-label">
                      <input 
                        type="checkbox" 
                        v-model="settings.customer_reports_enabled"
                        @change="updateSettings"
                        class="toggle-input"
                      >
                      <span class="toggle-slider"></span>
                      Customer Reports
                    </label>
                    <p class="toggle-description">Enable detailed customer analytics and reporting</p>
                  </div>
                  
                  <div class="toggle-item">
                    <label class="toggle-label">
                      <input 
                        type="checkbox" 
                        v-model="settings.invoice_customization_enabled"
                        @change="updateSettings"
                        class="toggle-input"
                      >
                      <span class="toggle-slider"></span>
                      Invoice Customization
                    </label>
                    <p class="toggle-description">Allow custom pricing and invoice modifications</p>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Inventory Settings -->
            <div v-else-if="activeSection === 'inventory-settings'">
              <div class="settings-card">
                <h2>Inventory Management</h2>
                <p class="section-description">Configure how inventory is tracked and managed.</p>
                
                <div class="form-group">
                  <label class="form-label">Business Type</label>
                  <select v-model="settings.business_type" @change="updateSettings" class="form-control">
                    <option value="service">Service-Based</option>
                    <option value="product">Product-Based</option>
                    <option value="mixed">Mixed (Service + Product)</option>
                  </select>
                  <p class="help-text">This determines how inventory deductions are handled</p>
                </div>
                
                <div class="form-group">
                  <label class="form-label">Default Pricing Mode</label>
                  <select v-model="settings.default_pricing_mode" @change="updateSettings" class="form-control">
                    <option value="fixed">Fixed Pricing</option>
                    <option value="flex">Flexible Pricing</option>
                  </select>
                  <p class="help-text">Fixed pricing uses preset rates, flexible allows custom pricing</p>
                </div>
                
                <div class="form-group" v-if="settings.tax_rate !== undefined">
                  <label class="form-label">Tax Rate (%)</label>
                  <input 
                    type="number" 
                    v-model.number="settings.tax_rate" 
                    @change="updateSettings"
                    class="form-control"
                    min="0"
                    max="100"
                    step="0.1"
                  >
                  <p class="help-text">Default tax rate for new invoices</p>
                </div>
              </div>
            </div>
            
            <!-- Profile Management -->
            <div v-else-if="activeSection === 'profile'">
              <div class="settings-card">
                <h2>Profile Information</h2>
                <p class="section-description">Manage your personal account information.</p>
                
                <div class="form-group">
                  <label class="form-label">Full Name</label>
                  <input 
                    type="text" 
                    v-model="userProfile.name" 
                    class="form-control"
                    placeholder="Enter your full name"
                  >
                </div>
                
                <div class="form-group">
                  <label class="form-label">Email Address</label>
                  <input 
                    type="email" 
                    v-model="userProfile.email" 
                    class="form-control"
                    placeholder="Enter your email"
                    readonly
                  >
                  <p class="help-text">Email cannot be changed. Contact support if needed.</p>
                </div>
                
                <button class="btn btn-primary" @click="updateProfile">
                  Update Profile
                </button>
              </div>
            </div>
            
            <!-- Default view for other sections -->
            <div v-else>
              <div class="settings-card">
                <h2>{{ getSectionTitle(activeSection) }}</h2>
                <p class="section-description">This section is under development.</p>
                <div class="empty-state">
                  <i class="bi bi-gear text-muted"></i>
                  <p class="text-muted">Settings for this section will be available soon.</p>
                </div>
              </div>
            </div>
          </div>
          
          <!-- Error State -->
          <div v-if="error" class="alert alert-danger mt-4">
            <i class="bi bi-exclamation-triangle me-2"></i>
            {{ error }}
          </div>
          
          <!-- Success Message -->
          <div v-if="successMessage" class="alert alert-success mt-4">
            <i class="bi bi-check-circle me-2"></i>
            {{ successMessage }}
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script>
import { ref, onMounted, watch } from 'vue'
import { useAuthStore } from '../stores/auth.js'
import ApiService from '../services/api.js'

export default {
  name: 'Settings',
  setup() {
    const authStore = useAuthStore()
    
    // Reactive data
    const loading = ref(true)
    const error = ref(null)
    const successMessage = ref('')
    const activeSection = ref('overview')
    
    // Settings data
    const settings = ref({
      business_type: 'mixed',
      invoices_enabled: true,
      customer_reports_enabled: true,
      invoice_customization_enabled: true,
      default_pricing_mode: 'flex',
      tax_rate: 0,
      currency: 'PHP'
    })
    
    const organizationInfo = ref({
      name: 'My Organization',
      address: '',
      logo: null
    })
    
    const userProfile = ref({
      name: '',
      email: ''
    })
    
    const currentPlan = ref({
      name: 'Growth',
      price: '3,999',
      features: [
        'Unlimited invoices',
        'Advanced reporting',
        'Multi-user access',
        'Priority support'
      ]
    })
    
    // Methods
    async function loadSettingsData() {
      try {
        loading.value = true
        error.value = null
        
        console.log('Loading settings data...')
        
        // Load settings and user profile in parallel
        const [settingsResponse, userResponse] = await Promise.all([
          ApiService.getSettings(),
          ApiService.getUser()
        ])
        
        // Update settings
        if (settingsResponse.data) {
          settings.value = {
            ...settings.value,
            ...settingsResponse.data
          }
        }
        
        // Update user profile
        if (userResponse.data) {
          userProfile.value = {
            name: userResponse.data.name || '',
            email: userResponse.data.email || ''
          }
        }
        
        // Try to load organization info
        try {
          const orgResponse = await ApiService.getOrganizations()
          if (orgResponse.data && orgResponse.data.length > 0) {
            organizationInfo.value = {
              ...organizationInfo.value,
              ...orgResponse.data[0]
            }
          }
        } catch (orgError) {
          console.log('Organization data not available:', orgError.message)
        }
        
        console.log('Settings data loaded successfully:', {
          settings: settings.value,
          userProfile: userProfile.value,
          organizationInfo: organizationInfo.value
        })
        
      } catch (err) {
        console.error('Settings loading error:', err)
        error.value = err.response?.data?.message || err.message || 'Failed to load settings'
      } finally {
        loading.value = false
      }
    }
    
    async function updateSettings() {
      try {
        const response = await ApiService.updateSettings(settings.value)
        console.log('Settings updated:', response)
        
        showSuccessMessage('Settings updated successfully')
        
      } catch (err) {
        console.error('Settings update error:', err)
        error.value = err.response?.data?.message || err.message || 'Failed to update settings'
      }
    }
    
    async function updateProfile() {
      try {
        const response = await ApiService.updateProfile(userProfile.value)
        console.log('Profile updated:', response)
        
        // Update auth store with new user data
        authStore.setUser(userProfile.value)
        
        showSuccessMessage('Profile updated successfully')
        
      } catch (err) {
        console.error('Profile update error:', err)
        error.value = err.response?.data?.message || err.message || 'Failed to update profile'
      }
    }
    
    function showSuccessMessage(message) {
      successMessage.value = message
      setTimeout(() => {
        successMessage.value = ''
      }, 3000)
    }
    
    // Helper methods
    function formatBusinessType(type) {
      const types = {
        'service': 'Service-Based',
        'product': 'Product-Based', 
        'mixed': 'Mixed Business'
      }
      return types[type] || type
    }
    
    function formatPricingMode(mode) {
      const modes = {
        'fixed': 'Fixed Pricing',
        'flex': 'Flexible Pricing'
      }
      return modes[mode] || mode
    }
    
    function getSectionTitle(section) {
      const titles = {
        'billing': 'Plan & Billing',
        'users': 'User Management',
        'password': 'Change Password',
        'invoicing-settings': 'Invoicing Settings',
        'reports-settings': 'Reports Settings',
        'support': 'Contact Support'
      }
      return titles[section] || 'Settings'
    }
    
    // Action methods
    function editOrganization() {
      // Navigate to organization edit form or show modal
      console.log('Edit organization clicked')
      showSuccessMessage('Organization editing will be available soon')
    }
    
    function upgradePlan() {
      console.log('Upgrade plan clicked')
      showSuccessMessage('Plan upgrade will be available soon')
    }
    
    function viewAllPlans() {
      console.log('View all plans clicked')
      showSuccessMessage('Plan comparison will be available soon')
    }
    
    function manageUsers() {
      console.log('Manage users clicked')
      showSuccessMessage('User management will be available soon')
    }
    
    function contactSupport() {
      console.log('Contact support clicked')
      showSuccessMessage('Support contact form will be available soon')
    }
    
    // Clear messages when section changes
    watch(activeSection, () => {
      error.value = null
      successMessage.value = ''
    })
    
    // Lifecycle
    onMounted(() => {
      loadSettingsData()
    })
    
    return {
      loading,
      error,
      successMessage,
      activeSection,
      settings,
      organizationInfo,
      userProfile,
      currentPlan,
      loadSettingsData,
      updateSettings,
      updateProfile,
      formatBusinessType,
      formatPricingMode,
      getSectionTitle,
      editOrganization,
      upgradePlan,
      viewAllPlans,
      manageUsers,
      contactSupport
    }
  }
}
</script>

<style scoped>
/* Settings Container */
.settings-container {
  background: var(--gosevia-bg, #f8fafc);
  min-height: 100vh;
  width: 100%;
}

.main-content {
  padding: 0;
  width: 100%;
  max-width: 100%;
}

/* Settings Layout */
.settings-layout {
  display: grid;
  grid-template-columns: 280px 1fr;
  min-height: 100vh;
}

/* Settings Sidebar */
.settings-sidebar {
  background: #0e1a2a;
  color: #dbe5f0;
  padding: 18px;
  border-right: 1px solid #2b3a52;
}

.brand-section {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #fff;
  font-weight: 800;
  margin-bottom: 24px;
  font-size: 18px;
}

.brand-logo {
  width: 28px;
  height: 28px;
  background: rgba(255, 107, 95, 0.2);
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.brand-logo::before {
  content: '🏢';
  font-size: 14px;
}

/* Navigation Sections */
.nav-section {
  margin-bottom: 18px;
}

.section-label {
  font-size: 12px;
  letter-spacing: 0.08em;
  opacity: 0.8;
  margin: 16px 0 6px;
  color: #9ca3af;
  font-weight: 600;
}

.nav-links {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.nav-chip {
  display: block;
  background: transparent;
  color: #cbd5e1;
  border: 1px solid #2b3a52;
  padding: 8px 10px;
  border-radius: 10px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 14px;
}

.nav-chip:hover,
.nav-chip.active {
  background: #162435;
  color: #fff;
  border-color: #3b4a67;
  text-decoration: none;
}

.nav-chip.active {
  background: #162435;
  border-color: var(--gosevia-accent, #ff6b5f);
}

/* Plan Card */
.plan-card {
  background: #152033;
  border: 1px solid #24324a;
  color: #fff;
  border-radius: 14px;
  padding: 16px;
  margin-top: 16px;
}

.plan-label {
  font-size: 14px;
  color: #9ca3af;
  margin-bottom: 4px;
}

.plan-name {
  color: var(--gosevia-accent, #ff7b6e);
  font-size: 16px;
  font-weight: 700;
}

/* Settings Content */
.settings-content {
  padding: 22px;
  overflow-y: auto;
  max-height: 100vh;
}

/* Breadcrumbs */
.breadcrumbs {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
  font-size: 14px;
  color: var(--muted, #6b7280);
}

.breadcrumb-link {
  color: var(--gosevia-accent, #ff6b5f);
  text-decoration: none;
  font-weight: 500;
}

.breadcrumb-separator {
  color: var(--muted, #9ca3af);
}

/* Page Title */
h1 {
  margin: 0 0 24px;
  font-size: 28px;
  font-weight: 800;
  color: var(--gosevia-dark, #0f172a);
}

/* Settings Cards */
.settings-card {
  background: #fff;
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 14px;
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
  padding: 22px;
  margin-bottom: 18px;
}

.settings-card h2 {
  margin: 0 0 16px;
  font-size: 20px;
  font-weight: 700;
  color: var(--gosevia-dark, #0f172a);
}

.section-description {
  color: var(--muted, #6b7280);
  margin: 0 0 20px;
  font-size: 15px;
  line-height: 1.5;
}

/* Organization Info Card */
.org-info-card .card-content {
  display: grid;
  grid-template-columns: 1fr 140px;
  gap: 16px;
  align-items: start;
  margin-bottom: 20px;
}

.org-info-grid {
  display: grid;
  gap: 12px;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.info-label {
  font-size: 14px;
  color: var(--muted, #6b7280);
  font-weight: 500;
}

.info-value {
  color: var(--gosevia-dark, #122132);
  font-weight: 600;
  font-size: 15px;
}

.org-logo-placeholder {
  height: 100px;
  display: grid;
  place-items: center;
  border: 2px dashed var(--border, #d1d5db);
  border-radius: 12px;
  color: #9aa4b2;
  font-size: 48px;
}

/* Plan Info Card */
.plan-details {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 24px;
  align-items: start;
}

.plan-price {
  font-size: 28px;
  font-weight: 800;
  color: var(--gosevia-dark, #0f172a);
  margin-bottom: 12px;
}

.plan-period {
  font-size: 14px;
  font-weight: 600;
  color: var(--muted, #6b7280);
}

.plan-features {
  margin: 8px 0 0 18px;
  padding: 0;
  list-style: disc;
}

.plan-features li {
  color: var(--gosevia-dark, #374151);
  margin-bottom: 4px;
  font-size: 14px;
}

.plan-actions {
  margin-top: 12px;
}

.plan-summary {
  justify-self: end;
  text-align: right;
}

.plan-name-display {
  font-size: 18px;
  font-weight: 700;
  color: var(--gosevia-dark, #0f172a);
  margin-bottom: 4px;
}

.plan-price-display {
  font-size: 16px;
  color: var(--muted, #6b7280);
  margin-bottom: 8px;
}

.plan-link .link {
  color: var(--gosevia-accent, #ff6b5f);
  text-decoration: none;
  font-weight: 600;
  font-size: 14px;
}

.plan-link .link:hover {
  text-decoration: underline;
}

/* Quick Actions Grid */
.quick-actions-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px;
}

.quick-action-card h2 {
  margin: 0 0 12px;
  font-size: 18px;
}

.action-button {
  background: transparent;
  border: 1px solid var(--border, #e5e7eb);
  color: var(--gosevia-dark, #374151);
  padding: 10px 16px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.2s ease;
  width: 100%;
}

.action-button:hover {
  background: var(--gosevia-light, #f8f9fa);
  border-color: var(--gosevia-accent, #ff6b5f);
  color: var(--gosevia-accent, #ff6b5f);
}

/* Module Toggles */
.module-toggles {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.toggle-item {
  padding: 16px;
  border: 1px solid var(--border-light, #eef2f7);
  border-radius: 12px;
  background: #fafbfc;
}

.toggle-label {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  font-weight: 600;
  color: var(--gosevia-dark, #0f172a);
  margin-bottom: 8px;
}

.toggle-input {
  position: absolute;
  opacity: 0;
  cursor: pointer;
}

.toggle-slider {
  position: relative;
  display: inline-block;
  width: 48px;
  height: 24px;
  background-color: #cbd5e1;
  border-radius: 24px;
  transition: 0.2s;
}

.toggle-slider:before {
  position: absolute;
  content: "";
  height: 18px;
  width: 18px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: 0.2s;
}

.toggle-input:checked + .toggle-slider {
  background-color: var(--gosevia-accent, #ff6b5f);
}

.toggle-input:checked + .toggle-slider:before {
  transform: translateX(24px);
}

.toggle-description {
  font-size: 14px;
  color: var(--muted, #6b7280);
  margin: 0;
  line-height: 1.4;
}

/* Form Styles */
.form-group {
  margin-bottom: 20px;
}

.form-label {
  display: block;
  font-weight: 600;
  color: var(--gosevia-dark, #374151);
  margin-bottom: 8px;
  font-size: 14px;
}

.form-control {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid var(--border, #d1d5db);
  border-radius: 8px;
  font-size: 15px;
  background: #fff;
  transition: border-color 0.2s ease;
}

.form-control:focus {
  outline: none;
  border-color: var(--gosevia-accent, #ff6b5f);
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

.form-control:read-only {
  background-color: #f8f9fa;
  color: var(--muted, #6b7280);
}

.help-text {
  font-size: 13px;
  color: var(--muted, #6b7280);
  margin: 6px 0 0;
  line-height: 1.4;
}

/* Button Styles */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: var(--gosevia-accent, #ff6b5f);
  color: #fff;
  font-weight: 700;
  border: 0;
  border-radius: 12px;
  padding: 12px 16px;
  text-decoration: none;
  cursor: pointer;
  box-shadow: 0 8px 18px rgba(255,110,97,.35);
  transition: all 0.2s ease;
  font-size: 14px;
}

.btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 25px rgba(255,110,97,.4);
  color: #fff;
  text-decoration: none;
}

.btn.btn-primary {
  background: var(--gosevia-accent, #ff6b5f);
}

.btn.btn-secondary {
  background: #fff;
  color: #111827;
  border: 1px solid var(--border, #e5e7eb);
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
}

.btn.btn-secondary:hover {
  background: #f8f9fa;
  color: #111827;
}

/* Section Spacing */
.section-spacing {
  height: 18px;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: var(--muted, #6b7280);
}

.empty-state i {
  font-size: 48px;
  margin-bottom: 16px;
  opacity: 0.5;
}

.empty-state p {
  margin: 0;
  font-size: 16px;
}

/* Alert Styles */
.alert {
  padding: 12px 16px;
  border-radius: 8px;
  margin-top: 16px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.alert-danger {
  background-color: #fef2f2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.alert-success {
  background-color: #f0fdf4;
  color: #166534;
  border: 1px solid #bbf7d0;
}

/* Loading State */
.spinner-border {
  width: 3rem;
  height: 3rem;
}

/* Responsive Design */
@media (max-width: 1200px) {
  .settings-layout {
    grid-template-columns: 250px 1fr;
  }
  
  .org-info-card .card-content {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .plan-details {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .quick-actions-grid {
    grid-template-columns: 1fr;
  }
}

@media (max-width: 900px) {
  .settings-layout {
    grid-template-columns: 1fr;
  }
  
  .settings-sidebar {
    display: none;
  }
  
  .settings-content {
    padding: 16px;
  }
  
  h1 {
    font-size: 24px;
  }
  
  .breadcrumbs {
    margin-bottom: 16px;
  }
}

@media (max-width: 600px) {
  .settings-card {
    padding: 16px;
  }
  
  .module-toggles {
    gap: 16px;
  }
  
  .toggle-item {
    padding: 12px;
  }
  
  .form-group {
    margin-bottom: 16px;
  }
}
</style>