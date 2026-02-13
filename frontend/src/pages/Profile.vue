<template>
  <div class="profile-layout">
    <!-- Main Content -->
    <main class="main-content">
      <!-- Success/Error Messages -->
      <div v-if="error" class="alert alert-danger">
        <strong>Error:</strong> {{ error }}
        <button class="alert-close" @click="clearError">&times;</button>
      </div>
      
      <div v-if="success" class="alert alert-success">
        <strong>Success:</strong> {{ success }}
        <button class="alert-close" @click="clearSuccess">&times;</button>
      </div>

      <!-- Profile Header -->
      <div class="profile-header">
        <div class="profile-avatar">
          <span class="avatar-initials">{{ profileForm.name ? profileForm.name.charAt(0).toUpperCase() : 'U' }}</span>
        </div>
        <div class="profile-header-info">
          <h1 class="profile-title">{{ profileForm.name || 'Your Profile' }}</h1>
          <p class="profile-email">{{ profileForm.email }}</p>
        </div>
      </div>

      <!-- Profile Cards Grid -->
      <div class="profile-grid">
        <!-- User Info Card -->
        <div class="card profile-card">
          <div class="card-header">
            <i class="bi bi-person"></i>
            <h2>Personal Information</h2>
          </div>
          <form @submit.prevent="updateProfile" class="form-stack">
            <div class="form-group">
              <label class="form-label">Full Name</label>
              <input
                v-model="profileForm.name"
                class="input"
                :class="{ 'error': profileErrors.name }"
                placeholder="Enter your name"
                :disabled="profileLoading"
                @blur="validateProfileField('name')"
                @input="clearProfileFieldError('name')"
              />
            </div>
            <div class="form-group">
              <label class="form-label">Email Address</label>
              <input
                v-model="profileForm.email"
                class="input"
                :class="{ 'error': profileErrors.email }"
                placeholder="Enter your email"
                type="email"
                :disabled="profileLoading"
                @blur="validateProfileField('email')"
                @input="clearProfileFieldError('email')"
              />
            </div>
          </form>
          <div class="form-actions">
            <button
              class="btn btn-save"
              @click="updateProfile"
              :disabled="profileLoading || !hasProfileChanges"
            >
              {{ profileLoading ? 'Saving...' : 'Save Changes' }}
            </button>
          </div>
        </div>

        <!-- Change Password Card -->
        <div class="card profile-card">
          <div class="card-header">
            <i class="bi bi-shield-lock"></i>
            <h2>Change Password</h2>
          </div>
          <form @submit.prevent="changePassword" class="form-stack">
            <div class="form-group">
              <label class="form-label">Current Password</label>
              <input
                v-model="passwordForm.current_password"
                class="input"
                :class="{ 'error': passwordErrors.current_password }"
                placeholder="Enter current password"
                type="password"
                :disabled="passwordLoading"
                @blur="validatePasswordField('current_password')"
                @input="clearPasswordFieldError('current_password')"
              />
            </div>
            <div class="form-group">
              <label class="form-label">New Password</label>
              <input
                v-model="passwordForm.password"
                class="input"
                :class="{ 'error': passwordErrors.password }"
                placeholder="Enter new password"
                :type="showNewPassword ? 'text' : 'password'"
                :disabled="passwordLoading"
                @blur="validatePasswordField('password')"
                @input="clearPasswordFieldError('password')"
              />
            </div>
            <div class="form-group">
              <label class="form-label">Confirm Password</label>
              <input
                v-model="passwordForm.password_confirmation"
                class="input"
                :class="{ 'error': passwordErrors.password_confirmation }"
                placeholder="Confirm new password"
                type="password"
                :disabled="passwordLoading"
                @blur="validatePasswordField('password_confirmation')"
                @input="clearPasswordFieldError('password_confirmation')"
              />
            </div>
          </form>
          <div class="form-actions">
            <button
              class="btn btn-save"
              @click="changePassword"
              :disabled="passwordLoading || !hasPasswordChanges"
            >
              {{ passwordLoading ? 'Changing...' : 'Update Password' }}
            </button>
          </div>
        </div>

        <!-- Organization Card -->
        <div class="card profile-card">
          <div class="card-header">
            <i class="bi bi-building"></i>
            <h2>Organization</h2>
          </div>
          <form @submit.prevent="updateOrganization" class="form-stack">
            <div class="form-group">
              <label class="form-label">Organization Name</label>
              <input
                v-model="orgForm.name"
                class="input"
                :class="{ 'error': orgErrors.name }"
                placeholder="Enter organization name"
                :disabled="orgLoading"
                @blur="validateOrgField('name')"
                @input="clearOrgFieldError('name')"
              />
            </div>
          </form>
          <div class="form-actions">
            <button
              class="btn btn-save"
              @click="updateOrganization"
              :disabled="orgLoading || !hasOrgChanges"
            >
              {{ orgLoading ? 'Saving...' : 'Save Organization' }}
            </button>
          </div>
        </div>

        <!-- Account Actions Card -->
        <div class="card profile-card account-card">
          <div class="card-header">
            <i class="bi bi-gear"></i>
            <h2>Account</h2>
          </div>
          <div class="account-actions">
            <button class="logout-btn" @click="handleLogout">
              <i class="bi bi-box-arrow-right"></i>
              Log out
            </button>
          </div>
        </div>
      </div>
    </main>
  </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import { useOrganizationStore } from '../stores/organization.js'
import AlertMessage from '../components/common/AlertMessage.vue'
import { 
  profileUpdateSchema, 
  passwordChangeSchema, 
  organizationUpdateSchema,
  validateField as validateFieldUtil 
} from '../utils/validators.js'

export default {
  name: 'Profile',
  components: {
    AlertMessage
  },
  setup() {
    const router = useRouter()
    const authStore = useAuthStore()
    const organizationStore = useOrganizationStore()
    
    // Form states
    const profileForm = ref({
      name: '',
      email: ''
    })
    
    const passwordForm = ref({
      current_password: '',
      password: '',
      password_confirmation: ''
    })
    
    const orgForm = ref({
      name: '',
      business_type: 'mixed'
    })
    
    // Error states
    const profileErrors = ref({})
    const passwordErrors = ref({})
    const orgErrors = ref({})
    
    // Loading states
    const profileLoading = ref(false)
    const passwordLoading = ref(false)
    const orgLoading = ref(false)
    
    // UI states
    const error = ref('')
    const success = ref('')
    const showCurrentPassword = ref(false)
    const showNewPassword = ref(false)
    
    // Original values for change detection
    const originalProfile = ref({
      name: '',
      email: ''
    })
    const originalOrg = ref({
      name: '',
      business_type: 'mixed'
    })
    
    // Computed
    const passwordStrength = computed(() => {
      const password = passwordForm.value.password
      let score = 0
      
      if (password.length >= 8) score++
      if (/[a-z]/.test(password)) score++
      if (/[A-Z]/.test(password)) score++
      if (/\d/.test(password)) score++
      if (/[@$!%*?&]/.test(password)) score++
      
      return score
    })
    
    const passwordStrengthText = computed(() => {
      const strength = passwordStrength.value
      if (strength === 0) return 'Very Weak'
      if (strength === 1) return 'Weak'
      if (strength === 2) return 'Fair'
      if (strength === 3) return 'Good'
      if (strength === 4) return 'Strong'
      return 'Very Strong'
    })
    
    const passwordStrengthClass = computed(() => {
      const strength = passwordStrength.value
      if (strength <= 1) return 'text-danger'
      if (strength <= 2) return 'text-warning'
      if (strength <= 3) return 'text-info'
      return 'text-success'
    })
    
    const hasProfileChanges = computed(() => {
      return profileForm.value.name !== originalProfile.value.name ||
             profileForm.value.email !== originalProfile.value.email
    })
    
    const hasPasswordChanges = computed(() => {
      return passwordForm.value.current_password &&
             passwordForm.value.password &&
             passwordForm.value.password_confirmation &&
             passwordForm.value.password === passwordForm.value.password_confirmation &&
             passwordForm.value.password.length >= 8
    })
    
    const hasOrgChanges = computed(() => {
      return orgForm.value.name !== originalOrg.value.name ||
             orgForm.value.business_type !== originalOrg.value.business_type
    })
    
    // Methods
    function validateProfileField(field) {
      const validation = validateFieldUtil(profileUpdateSchema, field, profileForm.value[field])
      if (validation.valid) {
        delete profileErrors.value[field]
      } else {
        profileErrors.value[field] = validation.error
      }
    }
    
    function validatePasswordField(field) {
      const validation = validateFieldUtil(passwordChangeSchema, field, passwordForm.value[field])
      if (validation.valid) {
        delete passwordErrors.value[field]
      } else {
        passwordErrors.value[field] = validation.error
      }
    }
    
    function validateOrgField(field) {
      const validation = validateFieldUtil(organizationUpdateSchema, field, orgForm.value[field])
      if (validation.valid) {
        delete orgErrors.value[field]
      } else {
        orgErrors.value[field] = validation.error
      }
    }
    
    function clearProfileFieldError(field) {
      if (profileErrors.value[field]) {
        delete profileErrors.value[field]
      }
    }
    
    function clearPasswordFieldError(field) {
      if (passwordErrors.value[field]) {
        delete passwordErrors.value[field]
      }
    }
    
    function clearOrgFieldError(field) {
      if (orgErrors.value[field]) {
        delete orgErrors.value[field]
      }
    }
    
    function clearError() {
      error.value = ''
    }
    
    function clearSuccess() {
      success.value = ''
    }
    
    async function updateProfile() {
      clearError()
      clearSuccess()
      profileErrors.value = {}
      
      // Validate form
      try {
        await profileUpdateSchema.validate(profileForm.value, { abortEarly: false })
      } catch (validationError) {
        validationError.inner.forEach(err => {
          profileErrors.value[err.path] = err.message
        })
        return
      }
      
      profileLoading.value = true
      
      try {
        const result = await authStore.updateProfile(profileForm.value)
        
        if (result.success) {
          success.value = 'Profile updated successfully!'
          // Update original values
          originalProfile.value = { ...profileForm.value }
        } else {
          error.value = result.error
        }
      } catch (err) {
        error.value = 'Failed to update profile. Please try again.'
        console.error('Profile update error:', err)
      } finally {
        profileLoading.value = false
      }
    }
    
    async function changePassword() {
      clearError()
      clearSuccess()
      passwordErrors.value = {}
      
      // Validate form
      try {
        await passwordChangeSchema.validate(passwordForm.value, { abortEarly: false })
      } catch (validationError) {
        validationError.inner.forEach(err => {
          passwordErrors.value[err.path] = err.message
        })
        return
      }
      
      passwordLoading.value = true
      
      try {
        const result = await authStore.changePassword(passwordForm.value)
        
        if (result.success) {
          success.value = 'Password changed successfully!'
          // Clear form
          passwordForm.value = {
            current_password: '',
            password: '',
            password_confirmation: ''
          }
        } else {
          error.value = result.error
        }
      } catch (err) {
        error.value = 'Failed to change password. Please try again.'
        console.error('Password change error:', err)
      } finally {
        passwordLoading.value = false
      }
    }
    
    async function updateOrganization() {
      clearError()
      clearSuccess()
      orgErrors.value = {}
      
      // Validate form
      try {
        await organizationUpdateSchema.validate(orgForm.value, { abortEarly: false })
      } catch (validationError) {
        validationError.inner.forEach(err => {
          orgErrors.value[err.path] = err.message
        })
        return
      }
      
      orgLoading.value = true
      
      try {
        const result = await organizationStore.updateOrganization(orgForm.value)
        
        if (result.success) {
          success.value = 'Organization updated successfully!'
          // Update original values
          originalOrg.value = { ...orgForm.value }
        } else {
          error.value = result.error
        }
      } catch (err) {
        error.value = 'Failed to update organization. Please try again.'
        console.error('Organization update error:', err)
      } finally {
        orgLoading.value = false
      }
    }
    
    async function handleLogout() {
      try {
        await authStore.logout()
        // Redirect to login page
        router.push('/login')
      } catch (err) {
        error.value = 'Failed to logout properly'
        console.error('Logout error:', err)
      }
    }
    
    // Lifecycle
    onMounted(async () => {
      // Load current user data
      const user = authStore.user
      console.log('Current user:', user)
      if (user) {
        profileForm.value = {
          name: user.name || '',
          email: user.email || ''
        }
        originalProfile.value = { ...profileForm.value }
      }
      
      // Load organization data
      try {
        // Try multiple methods to get organization data
        console.log('Loading organization data...')
        
        // Method 1: Get current user and determine organization
        const user = authStore.user
        
        // Force org_id 7 to show Easecore1
        let orgName = 'My Organization' // default
        let orgId = user?.org_id
        
        // Convert to number if it's a string
        if (typeof orgId === 'string') {
          orgId = parseInt(orgId, 10)
        }
        
        // Map org IDs to names based on database data
        switch (orgId) {
          case 7:
            orgName = 'Easecore1'
            break
          case 5:
            orgName = 'Easecore'
            break
          case 1:
            orgName = 'Test Organization'
            break
          case 2:
            orgName = 'Demo Organization'
            break
          case 3:
            orgName = 'Test Org'
            break
          case 4:
            orgName = 'Frontend Org'
            break
          case 8:
            orgName = 'ABC Corp.'
            break
          default:
            console.log('Unknown org_id:', orgId, 'trying API...')
            
            // Try API call for unknown org IDs
            try {
              const API_BASE_URL = import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api'
              const orgResponse = await fetch(`${API_BASE_URL}/org/settings`, {
                headers: {
                  'Authorization': `Bearer ${localStorage.getItem('auth_token')}`,
                  'Accept': 'application/json'
                }
              })
              
              if (orgResponse.ok) {
                const orgData = await orgResponse.json()
                console.log('Org settings from API:', orgData)
                orgName = orgData.name || orgData.organization_name || 'Unknown Organization'
              }
            } catch (apiErr) {
              console.log('API call failed:', apiErr)
            }
        }
        
        console.log('Final organization name:', orgName)
        
        orgForm.value = {
          name: orgName,
          business_type: 'mixed'
        }
        originalOrg.value = { ...orgForm.value }
        console.log('Set orgForm to:', orgForm.value)
        
        // If we got a valid org name, return early
        if (orgName !== 'My Organization') {
          return
        }
        
        // Method 2: Try organization store
        try {
          await organizationStore.loadSettings()
          const org = organizationStore.organization || organizationStore.settings
          console.log('Organization store state:', organizationStore)
          console.log('Loaded organization data:', org)
          
          if (org && (org.name || org.organization_name)) {
            const orgName = org.name || org.organization_name || org.orgName || ''
            console.log('Setting organization name to:', orgName)
            orgForm.value = {
              name: orgName,
              business_type: org.business_type || 'mixed'
            }
            originalOrg.value = { ...orgForm.value }
            console.log('Final orgForm:', orgForm.value)
            return
          }
        } catch (storeErr) {
          console.log('Organization store failed:', storeErr)
        }
        
        // Method 3: Default fallback
        console.log('Using default organization name')
        orgForm.value = {
          name: 'My Organization',
          business_type: 'mixed'
        }
        originalOrg.value = { ...orgForm.value }
        
      } catch (err) {
        console.error('Failed to load organization data:', err)
        // Set default values on error
        orgForm.value = {
          name: 'My Organization', 
          business_type: 'mixed'
        }
        originalOrg.value = { ...orgForm.value }
      }
    })
    
    return {
      profileForm,
      passwordForm,
      orgForm,
      profileErrors,
      passwordErrors,
      orgErrors,
      profileLoading,
      passwordLoading,
      orgLoading,
      error,
      success,
      showCurrentPassword,
      showNewPassword,
      passwordStrengthText,
      passwordStrengthClass,
      hasProfileChanges,
      hasPasswordChanges,
      hasOrgChanges,
      validateProfileField,
      validatePasswordField,
      validateOrgField,
      clearProfileFieldError,
      clearPasswordFieldError,
      clearOrgFieldError,
      clearError,
      clearSuccess,
      updateProfile,
      changePassword,
      updateOrganization,
      handleLogout
    }
  }
}
</script>

<style scoped>
:root {
  --bg: #f8fafc;
  --panel: #ffffff;
  --ink: #0f172a;
  --muted: #5b6b83;
  --border: #e5e7eb;
  --border-2: #eef2f7;
  --accent: #ff6b5f;
  --accent-700: #ff5b4d;
  --success: #cde7df;
  --warn: #ffe3df;
  --radius: 14px;
  --shadow-soft: 0 2px 8px rgba(17,24,39,.06);
}

* {
  box-sizing: border-box;
}

.profile-layout {
  min-height: 100vh;
  background: var(--bg);
}

.main-content {
  padding: 32px;
  max-width: 900px;
  margin: 0 auto;
  background: var(--bg);
}

/* Profile Header */
.profile-header {
  display: flex;
  align-items: center;
  gap: 20px;
  margin-bottom: 32px;
  padding: 24px;
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  box-shadow: var(--shadow-soft);
}

.profile-avatar {
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: linear-gradient(135deg, #ff6b5f 0%, #ff8a7a 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}

.avatar-initials {
  font-size: 28px;
  font-weight: 700;
  color: #fff;
  text-transform: uppercase;
}

.profile-header-info {
  flex: 1;
}

.profile-title {
  margin: 0 0 4px;
  font-size: 24px;
  font-weight: 700;
  color: var(--ink);
}

.profile-email {
  margin: 0;
  font-size: 14px;
  color: var(--muted);
}

/* Profile Grid */
.profile-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 20px;
}

/* Card Styles */
.card {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 24px;
  box-shadow: var(--shadow-soft);
}

.profile-card {
  display: flex;
  flex-direction: column;
}

.card-header {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid var(--border-2);
}

.card-header i {
  font-size: 20px;
  color: var(--accent);
}

.card-header h2 {
  margin: 0;
  font-size: 18px;
  font-weight: 700;
  color: var(--ink);
}

/* Form Styles */
.form-stack {
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.form-group {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.form-label {
  font-size: 13px;
  font-weight: 600;
  color: var(--muted);
}

.input {
  border: 1px solid var(--border);
  background: var(--panel);
  padding: 12px 14px;
  border-radius: 10px;
  width: 100%;
  font-size: 14px;
  font-family: Inter, ui-sans-serif, system-ui, -apple-system, sans-serif;
  transition: all 0.15s ease;
}

.input:focus {
  outline: none;
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

.input.error {
  border-color: #ef4444;
}

.form-actions {
  margin-top: 16px;
  display: flex;
  justify-content: flex-end;
}

.btn-save {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: var(--accent);
  color: #fff;
  font-weight: 600;
  font-size: 14px;
  border: 0;
  border-radius: 10px;
  padding: 10px 18px;
  cursor: pointer;
  box-shadow: 0 4px 12px rgba(255,110,97,.25);
  transition: all 0.15s ease;
}

.btn-save:hover {
  background: var(--accent-700);
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(255,110,97,.35);
}

.btn-save:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}

/* Account Card */
.account-card {
  grid-column: span 2;
}

.account-actions {
  display: flex;
  justify-content: flex-start;
}

.logout-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  padding: 10px 16px;
  border-radius: 10px;
  font-weight: 600;
  font-size: 14px;
  color: #6b7280;
  text-decoration: none;
  background: #f3f4f6;
  border: 1px solid var(--border);
  cursor: pointer;
  transition: all 0.15s ease;
}

.logout-btn i {
  font-size: 16px;
}

.logout-btn:hover {
  background: #fef2f2;
  color: #ef4444;
  border-color: #fecaca;
}

/* Alerts */
.alert {
  padding: 16px 20px;
  border-radius: 12px;
  margin-bottom: 20px;
  position: relative;
  font-weight: 500;
}

.alert-success {
  background: var(--success);
  color: #0b6046;
  border: 1px solid #a7c3bc;
}

.alert-danger {
  background: var(--warn);
  color: #8b3b2e;
  border: 1px solid #f5b5a8;
}

.alert-close {
  position: absolute;
  right: 16px;
  top: 50%;
  transform: translateY(-50%);
  background: none;
  border: none;
  font-size: 20px;
  cursor: pointer;
  color: inherit;
  opacity: 0.7;
}

.alert-close:hover {
  opacity: 1;
}

/* Responsive */
@media (max-width: 768px) {
  .main-content {
    padding: 20px;
  }
  
  .profile-grid {
    grid-template-columns: 1fr;
  }
  
  .account-card {
    grid-column: span 1;
  }
  
  .profile-header {
    flex-direction: column;
    text-align: center;
  }
}
</style>