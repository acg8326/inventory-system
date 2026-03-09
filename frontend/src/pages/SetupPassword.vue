<template>
  <div class="auth-container">
    <div class="container-fluid min-vh-100 d-flex align-items-center justify-content-center bg-light py-5">
      <div class="row w-100 justify-content-center">
        <div class="col-lg-4 col-md-6 col-sm-8">
          <!-- Setup Password Card -->
          <div class="card shadow-lg border-0">
            <div class="card-body p-5">
              <!-- Header -->
              <div class="text-center mb-4">
                <div class="mb-3">
                  <i class="bi bi-person-check display-4 text-primary"></i>
                </div>
                <h2 class="fw-bold mb-2">
                  {{ success ? 'Account Activated!' : tokenExpired ? 'Link Invalid' : 'Create Your Password' }}
                </h2>
                <p class="text-muted">
                  {{ success ? 'Your account has been successfully activated' : tokenExpired ? 'This invitation link is no longer valid' : 'Set up your password to access GoSevia' }}
                </p>
              </div>

              <!-- Validating spinner -->
              <div v-if="isValidating" class="text-center py-4">
                <div class="spinner-border text-primary mb-3" role="status">
                  <span class="visually-hidden">Validating...</span>
                </div>
                <p class="text-muted">Verifying your invitation...</p>
              </div>

              <!-- Expired / Invalid Token -->
              <div v-else-if="tokenExpired" class="text-center">
                <div class="alert alert-warning d-flex align-items-start text-start mb-4" role="alert">
                  <i class="bi bi-exclamation-triangle-fill me-2 mt-1"></i>
                  <div>
                    <strong>{{ error }}</strong>
                    <p class="mb-0 mt-1 small">Please contact your administrator to resend the invitation.</p>
                  </div>
                </div>
                <router-link to="/login" class="btn btn-primary btn-lg w-100">
                  <i class="bi bi-box-arrow-in-right me-2"></i>
                  Go to Login
                </router-link>
              </div>

              <!-- Error Alert (non-expired errors) -->
              <div v-else-if="error && !tokenExpired" class="alert alert-danger d-flex align-items-center mb-4" role="alert">
                <i class="bi bi-exclamation-triangle-fill me-2"></i>
                <div>{{ error }}</div>
              </div>

              <!-- Success State -->
              <div v-if="!isValidating && !tokenExpired && success" class="text-center">
                <div class="mb-4">
                  <i class="bi bi-check-circle display-1 text-success mb-3"></i>
                  <p class="text-muted mb-0">
                    Welcome to GoSevia! You can now sign in with your new password.
                  </p>
                </div>

                <router-link to="/login" class="btn btn-primary btn-lg w-100">
                  <i class="bi bi-box-arrow-in-right me-2"></i>
                  Login to GoSevia
                </router-link>
              </div>

              <!-- Setup Form -->
              <form v-if="!isValidating && !tokenExpired && !success" @submit.prevent="handleSetupPassword" novalidate>
                <!-- Token Missing Warning -->
                <div v-if="!token || !email" class="alert alert-warning mb-4" role="alert">
                  <i class="bi bi-exclamation-triangle me-2"></i>
                  <strong>Invalid Invitation Link</strong>
                  <p class="mb-0 mt-2 small">
                    This invitation link appears to be invalid or incomplete. 
                    Please contact your administrator to resend the invitation.
                  </p>
                  <router-link to="/login" class="btn btn-warning btn-sm mt-3">
                    Go to Login
                  </router-link>
                </div>

                <template v-else>
                  <!-- Welcome message -->
                  <div v-if="userName" class="alert alert-info d-flex align-items-start text-start mb-4" role="alert">
                    <i class="bi bi-person-circle me-2 mt-1"></i>
                    <div>
                      Welcome, <strong>{{ userName }}</strong>! Create your password below to activate your account.
                    </div>
                  </div>

                  <!-- Email Display -->
                  <div class="mb-4">
                    <label class="form-label fw-semibold">Email Address</label>
                    <div class="form-control form-control-lg bg-light">
                      {{ email }}
                    </div>
                    <small class="text-muted">Setting up account for this email</small>
                  </div>

                  <!-- New Password -->
                  <div class="mb-4">
                    <label for="password" class="form-label fw-semibold">Create Password</label>
                    <div class="input-group">
                      <input
                        id="password"
                        v-model="form.password"
                        :type="showPassword ? 'text' : 'password'"
                        class="form-control form-control-lg"
                        :class="{
                          'is-invalid': errors.password,
                          'is-valid': form.password && !errors.password && form.password.length >= 8
                        }"
                        placeholder="Enter your password"
                        autocomplete="new-password"
                        :disabled="isLoading"
                        @blur="validateField('password')"
                        @input="clearFieldError('password')"
                      />
                      <button 
                        type="button" 
                        class="btn btn-outline-secondary"
                        @click="showPassword = !showPassword"
                      >
                        <i :class="showPassword ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                      </button>
                    </div>
                    <div v-if="errors.password" class="invalid-feedback d-block">
                      {{ errors.password }}
                    </div>
                    
                    <!-- Password Strength Indicator -->
                    <div class="password-strength mt-2" v-if="form.password">
                      <div class="strength-bar">
                        <div 
                          class="strength-fill" 
                          :class="passwordStrengthClass"
                          :style="{ width: passwordStrengthPercent + '%' }"
                        ></div>
                      </div>
                      <small :class="'text-' + passwordStrengthColor">
                        {{ passwordStrengthText }}
                      </small>
                    </div>
                  </div>

                  <!-- Confirm Password -->
                  <div class="mb-4">
                    <label for="password_confirmation" class="form-label fw-semibold">Confirm Password</label>
                    <input
                      id="password_confirmation"
                      v-model="form.password_confirmation"
                      :type="showPassword ? 'text' : 'password'"
                      class="form-control form-control-lg"
                      :class="{
                        'is-invalid': errors.password_confirmation,
                        'is-valid': form.password_confirmation && form.password === form.password_confirmation
                      }"
                      placeholder="Confirm your password"
                      autocomplete="new-password"
                      :disabled="isLoading"
                      @blur="validateField('password_confirmation')"
                      @input="clearFieldError('password_confirmation')"
                    />
                    <div v-if="errors.password_confirmation" class="invalid-feedback">
                      {{ errors.password_confirmation }}
                    </div>
                    <div v-else-if="form.password_confirmation && form.password === form.password_confirmation" class="valid-feedback">
                      Passwords match!
                    </div>
                  </div>

                  <!-- Submit Button -->
                  <button
                    type="submit"
                    class="btn btn-primary btn-lg w-100 mb-4"
                    :disabled="isLoading || !isFormValid"
                  >
                    <span v-if="isLoading" class="spinner-border spinner-border-sm me-2"></span>
                    <i v-else class="bi bi-shield-check me-2"></i>
                    {{ isLoading ? 'Activating Account...' : 'Activate Account' }}
                  </button>
                </template>

                <div class="text-center">
                  <span class="text-muted">Already have an account? </span>
                  <router-link to="/login" class="text-primary text-decoration-none fw-semibold">
                    Sign in here
                  </router-link>
                </div>
              </form>
            </div>
          </div>

          <!-- Footer -->
          <div class="text-center mt-4">
            <p class="text-muted small">
              © {{ currentYear }} GoSevia. All rights reserved.
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import ApiService from '../services/api.js'
const router = useRouter()
const route = useRoute()

// Form state
const form = ref({
  password: '',
  password_confirmation: ''
})

const errors = ref({})
const error = ref('')
const success = ref(false)
const isLoading = ref(false)
const isValidating = ref(true)
const tokenExpired = ref(false)
const showPassword = ref(false)
const userName = ref('')

// Get token and email from URL
const token = ref('')
const email = ref('')

// Computed
const currentYear = computed(() => new Date().getFullYear())

const passwordStrength = computed(() => {
  const password = form.value.password
  if (!password) return 0
  
  let strength = 0
  if (password.length >= 8) strength += 25
  if (password.length >= 12) strength += 10
  if (/[a-z]/.test(password)) strength += 15
  if (/[A-Z]/.test(password)) strength += 15
  if (/[0-9]/.test(password)) strength += 15
  if (/[^a-zA-Z0-9]/.test(password)) strength += 20
  
  return Math.min(strength, 100)
})

const passwordStrengthPercent = computed(() => passwordStrength.value)

const passwordStrengthClass = computed(() => {
  const strength = passwordStrength.value
  if (strength < 30) return 'weak'
  if (strength < 60) return 'fair'
  if (strength < 80) return 'good'
  return 'strong'
})

const passwordStrengthColor = computed(() => {
  const strength = passwordStrength.value
  if (strength < 30) return 'danger'
  if (strength < 60) return 'warning'
  if (strength < 80) return 'info'
  return 'success'
})

const passwordStrengthText = computed(() => {
  const strength = passwordStrength.value
  if (strength < 30) return 'Weak - Add more characters'
  if (strength < 60) return 'Fair - Add uppercase or symbols'
  if (strength < 80) return 'Good - Almost there!'
  return 'Strong password!'
})

const isFormValid = computed(() => {
  return form.value.password.length >= 8 &&
         form.value.password === form.value.password_confirmation &&
         !errors.value.password &&
         !errors.value.password_confirmation
})

// Methods
function validateField(field) {
  if (field === 'password') {
    if (!form.value.password) {
      errors.value.password = 'Password is required'
    } else if (form.value.password.length < 8) {
      errors.value.password = 'Password must be at least 8 characters'
    } else {
      delete errors.value.password
    }
  }
  
  if (field === 'password_confirmation') {
    if (!form.value.password_confirmation) {
      errors.value.password_confirmation = 'Please confirm your password'
    } else if (form.value.password !== form.value.password_confirmation) {
      errors.value.password_confirmation = 'Passwords do not match'
    } else {
      delete errors.value.password_confirmation
    }
  }
}

function clearFieldError(field) {
  if (errors.value[field]) {
    delete errors.value[field]
  }
}

async function handleSetupPassword() {
  // Validate all fields
  validateField('password')
  validateField('password_confirmation')
  
  if (Object.keys(errors.value).length > 0) {
    return
  }
  
  error.value = ''
  isLoading.value = true
  
  try {
    const response = await ApiService.setupPassword({
      email: email.value,
      token: token.value,
      password: form.value.password,
      password_confirmation: form.value.password_confirmation
    })
    
    if (response.success) {
      success.value = true
    } else {
      error.value = response.message || 'Failed to activate account'
    }
  } catch (err) {
    console.error('Setup password error:', err)
    error.value = err.response?.data?.message || 'An error occurred. Please try again.'
  } finally {
    isLoading.value = false
  }
}

// Lifecycle
onMounted(async () => {
  // Get token and email from URL query params
  token.value = route.query.token || ''
  email.value = route.query.email || ''

  // Validate invitation token on page load
  if (token.value && email.value) {
    try {
      const response = await ApiService.validateInviteToken({
        email: email.value,
        token: token.value
      })
      userName.value = response.user_name || ''
    } catch (err) {
      const msg = err.response?.data?.message || 'Invalid or expired invitation link.'
      error.value = msg
      tokenExpired.value = true
    } finally {
      isValidating.value = false
    }
  } else {
    isValidating.value = false
  }
})
</script>

<style scoped>
.auth-container {
  background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
  min-height: 100vh;
}

.card {
  border-radius: 1rem;
  backdrop-filter: blur(10px);
}

.form-control-lg {
  border-radius: 0.5rem;
  border: 2px solid #e9ecef;
  transition: all 0.3s ease;
}

.form-control-lg:focus {
  border-color: #3b82f6;
  box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.25);
}

.btn-lg {
  border-radius: 0.5rem;
  padding: 0.75rem 1.5rem;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.4);
}

/* Password Strength Indicator */
.password-strength {
  margin-top: 0.5rem;
}

.strength-bar {
  height: 4px;
  background-color: #e9ecef;
  border-radius: 2px;
  overflow: hidden;
  margin-bottom: 0.25rem;
}

.strength-fill {
  height: 100%;
  transition: all 0.3s ease;
  border-radius: 2px;
}

.strength-fill.weak {
  background-color: #dc3545;
}

.strength-fill.fair {
  background-color: #ffc107;
}

.strength-fill.good {
  background-color: #17a2b8;
}

.strength-fill.strong {
  background-color: #28a745;
}

.input-group .btn {
  border-color: #e9ecef;
  border-width: 2px;
  border-left: none;
}

.input-group .form-control {
  border-right: none;
}

.input-group .form-control:focus + .btn {
  border-color: #3b82f6;
}

@media (max-width: 576px) {
  .card-body {
    padding: 2rem !important;
  }
}
</style>
