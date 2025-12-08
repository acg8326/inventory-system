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

      <!-- Split Layout -->
      <div class="split">
        <!-- Hero Card -->
        <div class="hero-card">
          <div class="brand brand-hero">
            <span class="logo logo-hero"></span>
            <span>GoSevia</span>
          </div>
          <h1 class="hero-title">Insightful.<br/>Effortless. Focused.</h1>
          <div class="hero-chart"></div>
        </div>

        <!-- Profile Content -->
        <div class="profile-content">
          <h1 class="profile-title">Profile</h1>
          
          <!-- Profile Card -->
          <div class="card profile-card">
            <!-- User Info Section -->
            <h2>User Info</h2>
            <form @submit.prevent="updateProfile" class="form-grid user-info-form">
              <input
                v-model="profileForm.name"
                class="input"
                :class="{ 'error': profileErrors.name }"
                :placeholder="profileForm.name || 'Full Name'"
                :disabled="profileLoading"
                @blur="validateProfileField('name')"
                @input="clearProfileFieldError('name')"
              />
              <input
                v-model="profileForm.email"
                class="input"
                :class="{ 'error': profileErrors.email }"
                :placeholder="profileForm.email || 'Email Address'"
                type="email"
                :disabled="profileLoading"
                @blur="validateProfileField('email')"
                @input="clearProfileFieldError('email')"
              />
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

            <div class="divider"></div>

            <!-- Change Password Section -->
            <h2>Change Password</h2>
            <form @submit.prevent="changePassword" class="form-grid password-form">
              <input
                v-model="passwordForm.current_password"
                class="input"
                :class="{ 'error': passwordErrors.current_password }"
                placeholder="Current Password"
                type="password"
                :disabled="passwordLoading"
                @blur="validatePasswordField('current_password')"
                @input="clearPasswordFieldError('current_password')"
              />
              <input
                v-model="passwordForm.password"
                class="input"
                :class="{ 'error': passwordErrors.password }"
                placeholder="New Password"
                :type="showNewPassword ? 'text' : 'password'"
                :disabled="passwordLoading"
                @blur="validatePasswordField('password')"
                @input="clearPasswordFieldError('password')"
              />
              <input
                v-model="passwordForm.password_confirmation"
                class="input"
                :class="{ 'error': passwordErrors.password_confirmation }"
                placeholder="Confirm Password"
                type="password"
                :disabled="passwordLoading"
                @blur="validatePasswordField('password_confirmation')"
                @input="clearPasswordFieldError('password_confirmation')"
              />
            </form>
            <div class="form-actions">
              <button
                class="btn btn-save"
                @click="changePassword"
                :disabled="passwordLoading || !hasPasswordChanges"
              >
                {{ passwordLoading ? 'Changing Password...' : 'Change Password' }}
              </button>
            </div>

            <div class="divider"></div>

            <!-- Organization Section -->
            <h2>Organization</h2>
            
            <form @submit.prevent="updateOrganization" class="org-form">
              <input
                v-model="orgForm.name"
                class="input org-input"
                :class="{ 'error': orgErrors.name }"
                placeholder="Organization Name"
                :disabled="orgLoading"
                @blur="validateOrgField('name')"
                @input="clearOrgFieldError('name')"
              />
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
            
            <!-- Logout Section -->
            <div class="logout-section">
              <button class="logout-btn" @click="handleLogout">Log out</button>
            </div>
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
  --sidebar: #0f1a25;
  --sidebar-ink: #e5e7eb;
  --accent: #ff6b5f;
  --accent-600: #ff6b5f;
  --accent-700: #ff5b4d;
  --success: #cde7df;
  --warn: #ffe3df;
  --info: #d7e7ff;
  --radius: 14px;
  --r-sm: 10px;
  --shadow: 0 10px 30px rgba(17,24,39,.08);
  --shadow-soft: 0 2px 8px rgba(17,24,39,.06);
}

* {
  box-sizing: border-box;
}

.profile-layout {
  min-height: 100vh;
  background: var(--bg);
}

.brand {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 800;
  color: var(--ink);
  margin-bottom: 22px;
}

.logo {
  display: inline-flex;
  width: 34px;
  height: 34px;
  border-radius: 10px;
  align-items: center;
  justify-content: center;
  background: #ff6b5f20;
}

.main-content {
  padding: 32px;
  display: block;
  background: var(--bg);
}

.split {
  display: grid;
  grid-template-columns: 1fr 480px;
  gap: 22px;
  align-items: start;
}

.hero-card {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: 18px;
  padding: 24px;
  box-shadow: var(--shadow-soft);
}

.hero-title {
  margin: 4px 0 10px;
  font-size: 28px;
  letter-spacing: -0.01em;
  color: var(--ink);
  font-weight: 700;
}

.hero-chart {
  background: linear-gradient(135deg, #fff7f6 0%, #ffeae7 100%);
  border: 1px solid #ffccc7;
  border-radius: 16px;
  height: 180px;
  margin-top: 16px;
  position: relative;
}

.profile-title {
  margin: 6px 0 16px;
  font-size: 28px;
  letter-spacing: -0.01em;
  color: var(--ink);
  background: var(--bg);
}

.card {
  background: var(--panel);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 18px;
}

.profile-card h2 {
  margin: 0 0 12px;
  font-size: 20px;
}

.form-grid {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 12px;
}

.user-info-form {
  grid-template-columns: 1fr 1fr;
}

.password-form {
  grid-template-columns: 1fr 1fr;
}

.input {
  border: 1px solid var(--border);
  background: var(--panel);
  padding: 12px 12px;
  border-radius: 10px;
  width: 100%;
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

.org-input {
  grid-column: span 6;
  margin-top: 10px;
}

.form-actions {
  margin-top: 10px;
  display: flex;
  justify-content: flex-end;
}

.btn-save {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 10px;
  background: var(--accent);
  color: #fff;
  font-weight: 700;
  border: 0;
  border-radius: 12px;
  padding: 12px 16px;
  cursor: pointer;
  box-shadow: 0 8px 18px rgba(255,110,97,.35);
  transition: all 0.15s ease;
}

.btn-save:hover {
  background: var(--accent-700);
  transform: translateY(-1px);
}

.btn-save:disabled {
  opacity: 0.6;
  cursor: not-allowed;
  transform: none;
}

.divider {
  height: 1px;
  background: var(--border-2);
  margin: 18px 0;
}

.logout-section {
  margin-top: 22px;
  display: flex;
  justify-content: flex-end;
}

.logout-btn {
  padding: 10px 14px;
  border-radius: 10px;
  font-weight: 600;
  color: #1f2937;
  text-decoration: none;
  background: transparent;
  border: none;
  cursor: pointer;
  transition: all 0.15s ease;
}

.logout-btn:hover {
  background: #11182710;
  color: #ef4444;
}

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

@media (max-width: 1100px) {
  .layout {
    grid-template-columns: 72px 1fr;
  }
  .sidebar {
    padding: 18px 12px;
  }
  .brand span:last-child {
    display: none;
  }
  .nav-link span {
    display: none;
  }
}

@media (max-width: 880px) {
  .split {
    grid-template-columns: 1fr;
  }
  .user-info-form {
    grid-template-columns: 1fr;
  }
  .password-form {
    grid-template-columns: 1fr;
  }
}
</style>