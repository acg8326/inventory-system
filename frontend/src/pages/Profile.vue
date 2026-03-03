<template>
  <div class="profile-page">
    <main class="main-content">
      <!-- Toast Messages -->
      <Transition name="toast">
        <div v-if="success" class="toast toast-success" @click="clearSuccess">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="#059669" stroke-width="1.4"/><path d="M5 8l2 2 4-4" stroke="#059669" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
          {{ success }}
        </div>
      </Transition>
      <Transition name="toast">
        <div v-if="error" class="toast toast-error" @click="clearError">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="#dc2626" stroke-width="1.4"/><path d="M6 6l4 4M10 6l-4 4" stroke="#dc2626" stroke-width="1.4" stroke-linecap="round"/></svg>
          {{ error }}
        </div>
      </Transition>

      <!-- Page Header -->
      <div class="page-header">
        <div>
          <span class="eyebrow">Account</span>
          <h1>My Profile</h1>
        </div>
      </div>

      <!-- Profile Banner -->
      <div class="profile-banner">
        <div class="avatar">
          <span>{{ profileForm.name ? profileForm.name.charAt(0).toUpperCase() : 'U' }}</span>
        </div>
        <div class="banner-info">
          <h2>{{ profileForm.name || 'Your Profile' }}</h2>
          <p>{{ profileForm.email }}</p>
        </div>
        <button class="btn-logout" @click="handleLogout">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M6 14H3.333A1.333 1.333 0 012 12.667V3.333A1.333 1.333 0 013.333 2H6M10.667 11.333L14 8l-3.333-3.333M14 8H6" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/></svg>
          Log out
        </button>
      </div>

      <!-- Cards Grid -->
      <div class="cards-grid">
        <!-- Personal Information -->
        <div class="card">
          <div class="card-head">
            <div class="card-icon">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><circle cx="9" cy="6" r="3.5" stroke="#e8674a" stroke-width="1.3"/><path d="M2.5 16c0-3.314 2.91-6 6.5-6s6.5 2.686 6.5 6" stroke="#e8674a" stroke-width="1.3" stroke-linecap="round"/></svg>
            </div>
            <h3>Personal Information</h3>
          </div>
          <form @submit.prevent="updateProfile" class="form-stack">
            <div class="field">
              <label>Full Name</label>
              <input
                v-model="profileForm.name"
                :class="{ 'has-error': profileErrors.name }"
                placeholder="Enter your name"
                :disabled="profileLoading"
                @blur="validateProfileField('name')"
                @input="clearProfileFieldError('name')"
              />
              <span v-if="profileErrors.name" class="field-error">{{ profileErrors.name }}</span>
            </div>
            <div class="field">
              <label>Email Address</label>
              <input
                v-model="profileForm.email"
                :class="{ 'has-error': profileErrors.email }"
                placeholder="Enter your email"
                type="email"
                :disabled="profileLoading"
                @blur="validateProfileField('email')"
                @input="clearProfileFieldError('email')"
              />
              <span v-if="profileErrors.email" class="field-error">{{ profileErrors.email }}</span>
            </div>
            <div class="card-footer">
              <button
                type="submit"
                class="btn-primary"
                :disabled="profileLoading || !hasProfileChanges"
              >
                <span v-if="profileLoading" class="spinner"></span>
                {{ profileLoading ? 'Saving...' : 'Save Changes' }}
              </button>
            </div>
          </form>
        </div>

        <!-- Change Password -->
        <div class="card">
          <div class="card-head">
            <div class="card-icon">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="3" y="8" width="12" height="8" rx="2" stroke="#e8674a" stroke-width="1.3"/><path d="M6 8V5.5a3 3 0 016 0V8" stroke="#e8674a" stroke-width="1.3" stroke-linecap="round"/><circle cx="9" cy="12.5" r="1.25" fill="#e8674a"/></svg>
            </div>
            <h3>Change Password</h3>
          </div>
          <form @submit.prevent="changePassword" class="form-stack">
            <div class="field">
              <label>Current Password</label>
              <div class="input-wrap">
                <input
                  v-model="passwordForm.current_password"
                  :class="{ 'has-error': passwordErrors.current_password }"
                  placeholder="Enter current password"
                  :type="showCurrentPassword ? 'text' : 'password'"
                  :disabled="passwordLoading"
                  @blur="validatePasswordField('current_password')"
                  @input="clearPasswordFieldError('current_password')"
                />
                <button type="button" class="toggle-pw" @click="showCurrentPassword = !showCurrentPassword">
                  <svg v-if="!showCurrentPassword" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="#94a3b8" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="#94a3b8" stroke-width="1.2"/></svg>
                  <svg v-else width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="#94a3b8" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="#94a3b8" stroke-width="1.2"/><line x1="2" y1="2" x2="14" y2="14" stroke="#94a3b8" stroke-width="1.2" stroke-linecap="round"/></svg>
                </button>
              </div>
              <span v-if="passwordErrors.current_password" class="field-error">{{ passwordErrors.current_password }}</span>
            </div>
            <div class="field">
              <label>New Password</label>
              <div class="input-wrap">
                <input
                  v-model="passwordForm.password"
                  :class="{ 'has-error': passwordErrors.password }"
                  placeholder="Min 8 characters"
                  :type="showNewPassword ? 'text' : 'password'"
                  :disabled="passwordLoading"
                  @blur="validatePasswordField('password')"
                  @input="clearPasswordFieldError('password')"
                />
                <button type="button" class="toggle-pw" @click="showNewPassword = !showNewPassword">
                  <svg v-if="!showNewPassword" width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="#94a3b8" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="#94a3b8" stroke-width="1.2"/></svg>
                  <svg v-else width="16" height="16" viewBox="0 0 16 16" fill="none"><path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="#94a3b8" stroke-width="1.2"/><circle cx="8" cy="8" r="2" stroke="#94a3b8" stroke-width="1.2"/><line x1="2" y1="2" x2="14" y2="14" stroke="#94a3b8" stroke-width="1.2" stroke-linecap="round"/></svg>
                </button>
              </div>
              <span v-if="passwordErrors.password" class="field-error">{{ passwordErrors.password }}</span>
              <!-- Strength Bar -->
              <div v-if="passwordForm.password" class="strength-row">
                <div class="strength-bar">
                  <div class="strength-fill" :class="strengthClass" :style="{ width: strengthPercent + '%' }"></div>
                </div>
                <span class="strength-label" :class="strengthClass">{{ passwordStrengthText }}</span>
              </div>
            </div>
            <div class="field">
              <label>Confirm Password</label>
              <input
                v-model="passwordForm.password_confirmation"
                :class="{ 'has-error': passwordErrors.password_confirmation }"
                placeholder="Confirm new password"
                type="password"
                :disabled="passwordLoading"
                @blur="validatePasswordField('password_confirmation')"
                @input="clearPasswordFieldError('password_confirmation')"
              />
              <span v-if="passwordErrors.password_confirmation" class="field-error">{{ passwordErrors.password_confirmation }}</span>
              <span v-if="passwordForm.password_confirmation && passwordForm.password === passwordForm.password_confirmation && !passwordErrors.password_confirmation" class="field-match">
                <svg width="12" height="12" viewBox="0 0 12 12" fill="none"><circle cx="6" cy="6" r="5" stroke="#059669" stroke-width="1.2"/><path d="M3.5 6l2 2 3-3" stroke="#059669" stroke-width="1.2" stroke-linecap="round" stroke-linejoin="round"/></svg>
                Passwords match
              </span>
            </div>
            <div class="card-footer">
              <button
                type="submit"
                class="btn-primary"
                :disabled="passwordLoading || !hasPasswordChanges"
              >
                <span v-if="passwordLoading" class="spinner"></span>
                {{ passwordLoading ? 'Updating...' : 'Update Password' }}
              </button>
            </div>
          </form>
        </div>

        <!-- Organization -->
        <div class="card card-full">
          <div class="card-head">
            <div class="card-icon">
              <svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="2" y="5" width="14" height="11" rx="2" stroke="#e8674a" stroke-width="1.3"/><path d="M6 5V3.5A1.5 1.5 0 017.5 2h3A1.5 1.5 0 0112 3.5V5" stroke="#e8674a" stroke-width="1.3"/><path d="M2 9.5h14" stroke="#e8674a" stroke-width="1.3"/><circle cx="9" cy="9.5" r="1.25" fill="#e8674a"/></svg>
            </div>
            <h3>Organization</h3>
          </div>
          <form @submit.prevent="updateOrganization" class="form-stack form-inline">
            <div class="field" style="flex:1; min-width:0;">
              <label>Organization Name</label>
              <input
                v-model="orgForm.name"
                :class="{ 'has-error': orgErrors.name }"
                placeholder="Enter organization name"
                :disabled="orgLoading"
                @blur="validateOrgField('name')"
                @input="clearOrgFieldError('name')"
              />
              <span v-if="orgErrors.name" class="field-error">{{ orgErrors.name }}</span>
            </div>
            <div class="card-footer" style="margin-top:0; padding-top:0; align-self:flex-end;">
              <button
                type="submit"
                class="btn-primary"
                :disabled="orgLoading || !hasOrgChanges"
              >
                <span v-if="orgLoading" class="spinner"></span>
                {{ orgLoading ? 'Saving...' : 'Save Organization' }}
              </button>
            </div>
          </form>
        </div>
      </div>
    </main>
  </div>
</template>

<script setup>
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
const router = useRouter()
const authStore = useAuthStore()
const organizationStore = useOrganizationStore()

// Form states
const profileForm = ref({ name: '', email: '' })
const passwordForm = ref({ current_password: '', password: '', password_confirmation: '' })
const orgForm = ref({ name: '', business_type: 'mixed' })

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
const originalProfile = ref({ name: '', email: '' })
const originalOrg = ref({ name: '', business_type: 'mixed' })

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
  const s = passwordStrength.value
  if (s === 0) return 'Very Weak'
  if (s === 1) return 'Weak'
  if (s === 2) return 'Fair'
  if (s === 3) return 'Good'
  if (s === 4) return 'Strong'
  return 'Very Strong'
})

const strengthClass = computed(() => {
  const s = passwordStrength.value
  if (s <= 1) return 'weak'
  if (s <= 2) return 'fair'
  if (s <= 3) return 'good'
  return 'strong'
})

const strengthPercent = computed(() => (passwordStrength.value / 5) * 100)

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
  if (validation.valid) delete profileErrors.value[field]
  else profileErrors.value[field] = validation.error
}

function validatePasswordField(field) {
  const validation = validateFieldUtil(passwordChangeSchema, field, passwordForm.value[field])
  if (validation.valid) delete passwordErrors.value[field]
  else passwordErrors.value[field] = validation.error
}

function validateOrgField(field) {
  const validation = validateFieldUtil(organizationUpdateSchema, field, orgForm.value[field])
  if (validation.valid) delete orgErrors.value[field]
  else orgErrors.value[field] = validation.error
}

function clearProfileFieldError(field) { if (profileErrors.value[field]) delete profileErrors.value[field] }
function clearPasswordFieldError(field) { if (passwordErrors.value[field]) delete passwordErrors.value[field] }
function clearOrgFieldError(field) { if (orgErrors.value[field]) delete orgErrors.value[field] }
function clearError() { error.value = '' }
function clearSuccess() { success.value = '' }

async function updateProfile() {
  clearError(); clearSuccess(); profileErrors.value = {}
  try {
    await profileUpdateSchema.validate(profileForm.value, { abortEarly: false })
  } catch (validationError) {
    validationError.inner.forEach(err => { profileErrors.value[err.path] = err.message })
    return
  }
  profileLoading.value = true
  try {
    const result = await authStore.updateProfile(profileForm.value)
    if (result.success) {
      success.value = 'Profile updated successfully!'
      originalProfile.value = { ...profileForm.value }
      setTimeout(() => { success.value = '' }, 3000)
    } else { error.value = result.error }
  } catch (err) {
    error.value = 'Failed to update profile. Please try again.'
    console.error('Profile update error:', err)
  } finally { profileLoading.value = false }
}

async function changePassword() {
  clearError(); clearSuccess(); passwordErrors.value = {}
  try {
    await passwordChangeSchema.validate(passwordForm.value, { abortEarly: false })
  } catch (validationError) {
    validationError.inner.forEach(err => { passwordErrors.value[err.path] = err.message })
    return
  }
  passwordLoading.value = true
  try {
    const result = await authStore.changePassword(passwordForm.value)
    if (result.success) {
      success.value = 'Password changed successfully!'
      passwordForm.value = { current_password: '', password: '', password_confirmation: '' }
      setTimeout(() => { success.value = '' }, 3000)
    } else { error.value = result.error }
  } catch (err) {
    error.value = 'Failed to change password. Please try again.'
    console.error('Password change error:', err)
  } finally { passwordLoading.value = false }
}

async function updateOrganization() {
  clearError(); clearSuccess(); orgErrors.value = {}
  try {
    await organizationUpdateSchema.validate(orgForm.value, { abortEarly: false })
  } catch (validationError) {
    validationError.inner.forEach(err => { orgErrors.value[err.path] = err.message })
    return
  }
  orgLoading.value = true
  try {
    const result = await organizationStore.updateOrganization(orgForm.value)
    if (result.success) {
      success.value = 'Organization updated successfully!'
      originalOrg.value = { ...orgForm.value }
      setTimeout(() => { success.value = '' }, 3000)
    } else { error.value = result.error }
  } catch (err) {
    error.value = 'Failed to update organization. Please try again.'
    console.error('Organization update error:', err)
  } finally { orgLoading.value = false }
}

async function handleLogout() {
  try {
    await authStore.logout()
    router.push('/login')
  } catch (err) {
    error.value = 'Failed to logout properly'
    console.error('Logout error:', err)
  }
}

// Lifecycle
onMounted(async () => {
  const user = authStore.user
  if (user) {
    profileForm.value = { name: user.name || '', email: user.email || '' }
    originalProfile.value = { ...profileForm.value }
  }
  
  try {
    let orgName = 'My Organization'
    let orgId = user?.org_id
    if (typeof orgId === 'string') orgId = parseInt(orgId, 10)
    
    switch (orgId) {
      case 7: orgName = 'Easecore1'; break
      case 5: orgName = 'Easecore'; break
      case 1: orgName = 'Test Organization'; break
      case 2: orgName = 'Demo Organization'; break
      case 3: orgName = 'Test Org'; break
      case 4: orgName = 'Frontend Org'; break
      case 8: orgName = 'ABC Corp.'; break
      default:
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
            orgName = orgData.name || orgData.organization_name || 'Unknown Organization'
          }
        } catch (apiErr) { console.log('API call failed:', apiErr) }
    }
    
    orgForm.value = { name: orgName, business_type: 'mixed' }
    originalOrg.value = { ...orgForm.value }
    if (orgName !== 'My Organization') return
    
    try {
      await organizationStore.loadSettings()
      const org = organizationStore.organization || organizationStore.settings
      if (org && (org.name || org.organization_name)) {
        orgForm.value = { name: org.name || org.organization_name || '', business_type: org.business_type || 'mixed' }
        originalOrg.value = { ...orgForm.value }
        return
      }
    } catch (storeErr) { console.log('Organization store failed:', storeErr) }
    
    orgForm.value = { name: 'My Organization', business_type: 'mixed' }
    originalOrg.value = { ...orgForm.value }
  } catch (err) {
    console.error('Failed to load organization data:', err)
    orgForm.value = { name: 'My Organization', business_type: 'mixed' }
    originalOrg.value = { ...orgForm.value }
  }
})

</script>

<style scoped>
/* ─── Design Tokens ─── */
.profile-page {
  --bg: #f4f6fa;
  --card: #ffffff;
  --dark: #0f172a;
  --muted: #6b7280;
  --border: #e5e7eb;
  --accent: #e8674a;
  --accent-light: rgba(232,103,74,0.08);
  --radius: 14px;
  --shadow: 0 2px 8px rgba(15,23,42,0.06);
  font-family: 'DM Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
  min-height: 100vh;
  background: var(--bg);
}

.main-content {
  max-width: 860px;
  margin: 0 auto;
  padding: 32px 24px;
}

/* ─── Page Header ─── */
.page-header { margin-bottom: 24px; }
.eyebrow {
  display: inline-block;
  font-size: 12px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.08em;
  color: var(--accent);
  margin-bottom: 2px;
}
.page-header h1 {
  margin: 0;
  font-size: 26px;
  font-weight: 800;
  color: var(--dark);
}

/* ─── Profile Banner ─── */
.profile-banner {
  display: flex;
  align-items: center;
  gap: 18px;
  padding: 22px 26px;
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  margin-bottom: 22px;
}
.avatar {
  width: 58px;
  height: 58px;
  border-radius: 50%;
  background: linear-gradient(135deg, #e8674a 0%, #f09c7c 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.avatar span {
  font-size: 24px;
  font-weight: 700;
  color: #fff;
  text-transform: uppercase;
}
.banner-info { flex: 1; min-width: 0; }
.banner-info h2 {
  margin: 0 0 2px;
  font-size: 18px;
  font-weight: 700;
  color: var(--dark);
}
.banner-info p {
  margin: 0;
  font-size: 13.5px;
  color: var(--muted);
}
.btn-logout {
  display: inline-flex;
  align-items: center;
  gap: 7px;
  padding: 8px 14px;
  border-radius: 10px;
  font-size: 13px;
  font-weight: 600;
  font-family: inherit;
  color: var(--muted);
  background: #f3f4f6;
  border: 1px solid var(--border);
  cursor: pointer;
  transition: all 0.15s ease;
  flex-shrink: 0;
}
.btn-logout:hover {
  background: #fef2f2;
  color: #dc2626;
  border-color: #fecaca;
}

/* ─── Cards Grid ─── */
.cards-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 18px;
}
.card {
  background: var(--card);
  border: 1px solid var(--border);
  border-radius: var(--radius);
  padding: 24px;
  box-shadow: var(--shadow);
  display: flex;
  flex-direction: column;
}
.card-full { grid-column: 1 / -1; }
.card-head {
  display: flex;
  align-items: center;
  gap: 12px;
  margin-bottom: 20px;
  padding-bottom: 14px;
  border-bottom: 1px solid #f1f5f9;
}
.card-icon {
  width: 36px;
  height: 36px;
  border-radius: 10px;
  background: var(--accent-light);
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
}
.card-head h3 {
  margin: 0;
  font-size: 16px;
  font-weight: 700;
  color: var(--dark);
}

/* ─── Form ─── */
.form-stack {
  display: flex;
  flex-direction: column;
  gap: 16px;
  flex: 1;
}
.form-inline {
  flex-direction: row;
  align-items: flex-end;
  gap: 16px;
}
.field {
  display: flex;
  flex-direction: column;
  gap: 5px;
}
.field label {
  font-size: 12.5px;
  font-weight: 600;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 0.03em;
}
.field input {
  border: 1px solid var(--border);
  background: var(--card);
  padding: 10px 13px;
  border-radius: 10px;
  font-size: 14px;
  font-family: inherit;
  color: var(--dark);
  transition: border-color 0.15s, box-shadow 0.15s;
  width: 100%;
}
.field input:focus {
  outline: none;
  border-color: var(--accent);
  box-shadow: 0 0 0 3px rgba(232,103,74,0.1);
}
.field input:disabled {
  background: #f9fafb;
  color: #94a3b8;
}
.field input.has-error { border-color: #ef4444; }

.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
}
.input-wrap input { padding-right: 40px; }
.toggle-pw {
  position: absolute;
  right: 10px;
  background: none;
  border: none;
  cursor: pointer;
  padding: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
}
.field-error {
  font-size: 12px;
  color: #ef4444;
  font-weight: 500;
}
.field-match {
  display: inline-flex;
  align-items: center;
  gap: 4px;
  font-size: 12px;
  color: #059669;
  font-weight: 500;
}

/* ─── Password Strength ─── */
.strength-row {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-top: 4px;
}
.strength-bar {
  flex: 1;
  height: 4px;
  background: #e5e7eb;
  border-radius: 2px;
  overflow: hidden;
}
.strength-fill {
  height: 100%;
  border-radius: 2px;
  transition: width 0.3s, background 0.3s;
}
.strength-fill.weak { background: #ef4444; }
.strength-fill.fair { background: #f59e0b; }
.strength-fill.good { background: #3b82f6; }
.strength-fill.strong { background: #059669; }
.strength-label {
  font-size: 11.5px;
  font-weight: 600;
  flex-shrink: 0;
}
.strength-label.weak { color: #ef4444; }
.strength-label.fair { color: #f59e0b; }
.strength-label.good { color: #3b82f6; }
.strength-label.strong { color: #059669; }

/* ─── Card Footer ─── */
.card-footer {
  margin-top: auto;
  padding-top: 16px;
  display: flex;
  justify-content: flex-end;
}
.btn-primary {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 7px;
  background: var(--accent);
  color: #fff;
  font-weight: 700;
  font-size: 13.5px;
  border: 0;
  border-radius: 10px;
  padding: 10px 18px;
  cursor: pointer;
  font-family: inherit;
  box-shadow: 0 4px 12px rgba(232,103,74,0.25);
  transition: all 0.15s ease;
}
.btn-primary:hover:not(:disabled) {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(232,103,74,0.35);
}
.btn-primary:disabled {
  opacity: 0.5;
  cursor: not-allowed;
  transform: none;
  box-shadow: none;
}
.spinner {
  width: 14px;
  height: 14px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* ─── Toast ─── */
.toast {
  position: fixed;
  top: 24px;
  right: 24px;
  z-index: 9999;
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 14px 20px;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 600;
  cursor: pointer;
  box-shadow: 0 8px 24px rgba(15,23,42,0.12);
}
.toast-success {
  background: #f0fdf4;
  color: #065f46;
  border: 1px solid #bbf7d0;
}
.toast-error {
  background: #fef2f2;
  color: #991b1b;
  border: 1px solid #fecaca;
}
.toast-enter-active, .toast-leave-active { transition: all 0.3s ease; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateX(40px); }

/* ─── Responsive ─── */
@media (max-width: 768px) {
  .main-content { padding: 20px 16px; }
  .cards-grid { grid-template-columns: 1fr; }
  .card-full { grid-column: span 1; }
  .profile-banner { flex-direction: column; text-align: center; }
  .btn-logout { margin-top: 4px; }
  .form-inline { flex-direction: column; }
}
</style>
