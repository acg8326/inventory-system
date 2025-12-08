<template>
  <div class="page">
    <!-- Marketing Section -->
    <div class="marketing">
      <div class="brand">
        <div class="logo">
          <i class="bi bi-receipt"></i>
        </div>
        <span class="brand-name">GoSevia</span>
      </div>
      
      <div class="hero-copy">
        <h1>Start Your Business Journey</h1>
        <p class="subtitle">
          Join thousands of businesses using GoSevia to streamline their operations, track inventory, and grow their revenue.
        </p>
        
        <div class="sample card">
          <div class="sample-title">Customer Growth</div>
          <div class="mini-chart">
            <svg viewBox="0 0 400 120">
              <rect x="20" y="90" width="15" height="20" rx="2"></rect>
              <rect x="45" y="75" width="15" height="35" rx="2"></rect>
              <rect x="70" y="60" width="15" height="50" rx="2"></rect>
              <rect x="95" y="45" width="15" height="65" rx="2"></rect>
              <rect x="120" y="30" width="15" height="80" rx="2"></rect>
              <rect x="145" y="20" width="15" height="90" rx="2"></rect>
              <rect x="170" y="10" width="15" height="100" rx="2"></rect>
              <rect x="195" y="5" width="15" height="105" rx="2"></rect>
            </svg>
          </div>
        </div>
      </div>
    </div>

    <!-- Registration Section -->
    <div class="auth">
      <div class="auth-card card">
        <h2 class="auth-title">Create Your Account</h2>
        <p class="subtitle" style="color: var(--muted); margin-bottom: var(--space);">
          Step {{ currentStep }} of 2 - {{ stepTitle }}
        </p>

        <!-- Progress Indicator -->
        <div class="progress-container">
          <div class="progress-bar" :style="{ width: progressWidth }"></div>
        </div>

        <!-- Error Alert -->
        <div v-if="error" class="alert error">
          <div class="alert-icon">
            <i class="bi bi-exclamation-triangle-fill"></i>
          </div>
          {{ error }}
        </div>

        <!-- Success Alert -->
        <div v-if="success" class="alert" style="background: #10b981; color: white;">
          <div class="alert-icon">
            <i class="bi bi-check-circle-fill"></i>
          </div>
          {{ success }}
        </div>

        <!-- Registration Form -->
        <form @submit.prevent="handleRegister" class="form" novalidate>
          
          <!-- Step 1: Personal Information -->
          <div v-show="currentStep === 1" class="step-content">
            <h3 style="color: var(--ink); margin-bottom: var(--space); font-size: 18px; font-weight: 600;">
              <i class="bi bi-person me-2"></i>Personal Information
            </h3>
                  
            <!-- Full Name -->
            <div class="field">
              <label for="name">Full Name</label>
              <input
                id="name"
                v-model="form.name"
                type="text"
                placeholder="Enter your full name"
                autocomplete="name"
                :disabled="isLoading"
                @blur="validateField('name')"
                @input="clearFieldError('name')"
              />
              <div v-if="errors.name" class="error-message">
                {{ errors.name }}
              </div>
            </div>

            <!-- Email -->
            <div class="field">
              <label for="email">Email Address</label>
              <input
                id="email"
                v-model="form.email"
                type="email"
                placeholder="Enter your email address"
                autocomplete="email"
                :disabled="isLoading"
                @blur="validateField('email')"
                @input="clearFieldError('email')"
              />
              <div v-if="errors.email" class="error-message">
                {{ errors.email }}
              </div>
            </div>

            <!-- Password -->
            <div class="field">
              <label for="password">Password</label>
              <input
                id="password"
                v-model="form.password"
                type="password"
                placeholder="Create a secure password"
                autocomplete="new-password"
                :disabled="isLoading"
                @blur="validateField('password')"
                @input="clearFieldError('password'); if (form.password_confirmation) validateField('password_confirmation')"
              />
              <div v-if="errors.password" class="error-message">
                {{ errors.password }}
              </div>
              <!-- Password Strength Indicator -->
              <div v-if="form.password" :class="['password-strength', passwordStrengthClass]">
                Password strength: {{ passwordStrengthText }}
              </div>
            </div>

            <!-- Confirm Password -->
            <div class="field">
              <label for="password_confirmation">Confirm Password</label>
              <input
                id="password_confirmation"
                v-model="form.password_confirmation"
                type="password"
                placeholder="Confirm your password"
                autocomplete="new-password"
                :disabled="isLoading"
                @blur="validateField('password_confirmation')"
                @input="clearFieldError('password_confirmation')"
              />
              <div v-if="errors.password_confirmation" class="error-message">
                {{ errors.password_confirmation }}
              </div>
            </div>
          </div>

          <!-- Step 2: Organization Information -->
          <div v-show="currentStep === 2" class="step-content">
            <h3 style="color: var(--ink); margin-bottom: var(--space); font-size: 18px; font-weight: 600;">
              <i class="bi bi-building me-2"></i>Organization Information
            </h3>
                  
            <!-- Organization Name -->
            <div class="field">
              <label for="org_name">Organization Name</label>
              <div class="input-with-status">
                <input
                  id="org_name"
                  v-model="form.org_name"
                  type="text"
                  placeholder="Enter your organization name"
                  :disabled="isLoading"
                  @blur="validateField('org_name')"
                  @input="handleOrgNameInput"
                />
                <div v-if="checkingOrgName" class="input-status">
                  <i class="bi bi-arrow-clockwise spin"></i>
                </div>
                <div v-else-if="form.org_name && !errors.org_name" class="input-status success">
                  <i class="bi bi-check-circle-fill"></i>
                </div>
              </div>
              <div v-if="errors.org_name" class="error-message">
                {{ errors.org_name }}
              </div>
              <div v-else-if="checkingOrgName" class="checking-message">
                Checking availability...
              </div>
            </div>

            <!-- Business Type -->
            <div class="field">
              <label>Business Type</label>
              <div class="business-type-grid">
                <div 
                  class="business-type-option"
                  :class="{ selected: form.business_type === 'service' }"
                  @click="form.business_type = 'service'"
                >
                  <i class="bi bi-tools" style="font-size: 1.5rem; margin-bottom: 8px;"></i>
                  <div>Service</div>
                </div>
                <div 
                  class="business-type-option"
                  :class="{ selected: form.business_type === 'product' }"
                  @click="form.business_type = 'product'"
                >
                  <i class="bi bi-box-seam" style="font-size: 1.5rem; margin-bottom: 8px;"></i>
                  <div>Product</div>
                </div>
                <div 
                  class="business-type-option"
                  :class="{ selected: form.business_type === 'mixed' }"
                  @click="form.business_type = 'mixed'"
                >
                  <i class="bi bi-grid" style="font-size: 1.5rem; margin-bottom: 8px;"></i>
                  <div>Mixed</div>
                </div>
              </div>
              <small style="color: var(--muted); font-size: 14px;">Choose the type that best describes your business</small>
            </div>

            <!-- Terms and Conditions -->
            <div class="field">
              <label class="checkbox">
                <input
                  id="terms"
                  v-model="form.terms"
                  type="checkbox"
                  :disabled="isLoading"
                />
                I agree to the 
                <a href="#" class="link">Terms of Service</a> 
                and 
                <a href="#" class="link">Privacy Policy</a>
              </label>
              <div v-if="errors.terms" class="error-message">
                {{ errors.terms }}
              </div>
            </div>
          </div>

          <!-- Navigation Buttons -->
          <div class="step-navigation">
            <!-- Back Button -->
            <button
              v-if="currentStep > 1"
              type="button"
              class="btn outline"
              @click="previousStep"
              :disabled="isLoading"
            >
              <i class="bi bi-arrow-left"></i>Back
            </button>
            <div v-else></div>

            <!-- Next/Register Button -->
            <button
              v-if="currentStep < 2"
              type="button"
              class="btn primary"
              @click="nextStep"
              :disabled="!isStepValid"
            >
              Next<i class="bi bi-arrow-right"></i>
            </button>
            <button
              v-else
              type="submit"
              class="btn primary"
              :disabled="isLoading || !isFormValid"
            >
              <span v-if="isLoading" class="spinner-border spinner-border-sm me-2"></span>
              <i v-else class="bi bi-person-check"></i>
              {{ isLoading ? 'Creating Account...' : 'Create Account' }}
            </button>
          </div>

          <!-- Login Link -->
          <div class="hint">
            Already have an account? 
            <router-link to="/login" class="link">
              Sign in here
            </router-link>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import AlertMessage from '../components/common/AlertMessage.vue'
import { registerSchema } from '../utils/validators.js'
import ApiService from '../services/api.js'

export default {
  name: 'Register',
  components: {
    AlertMessage
  },
  setup() {
    const router = useRouter()
    const authStore = useAuthStore()
    
    // Form state
    const currentStep = ref(1)
    const form = ref({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      org_name: '',
      business_type: 'mixed',
      terms: false
    })
    
    const errors = ref({})
    const error = ref('')
    const success = ref('')
    const isLoading = ref(false)
    const showPassword = ref(false)
    const checkingOrgName = ref(false)
    
    // Computed
    const currentYear = computed(() => new Date().getFullYear())
    
    const progressWidth = computed(() => `${(currentStep.value / 2) * 100}%`)
    
    const stepTitle = computed(() => {
      return currentStep.value === 1 ? 'Personal Information' : 'Organization Details'
    })
    
    const passwordStrength = computed(() => {
      const password = form.value.password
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
    
    const isStepValid = computed(() => {
      if (currentStep.value === 1) {
        return form.value.name && 
               form.value.email && 
               form.value.password && 
               form.value.password_confirmation &&
               !errors.value.name &&
               !errors.value.email &&
               !errors.value.password &&
               !errors.value.password_confirmation
      }
      return true
    })
    
    const isFormValid = computed(() => {
      return form.value.org_name && 
             form.value.terms && 
             isStepValid.value &&
             Object.keys(errors.value).length === 0
    })
    
    // Methods
    async function validateField(field) {
      // Special handling for organization name with availability check
      if (field === 'org_name') {
        await validateOrgName()
        return
      }
      
      try {
        // For password confirmation, we need the whole form for comparison
        if (field === 'password_confirmation') {
          registerSchema.validateSyncAt(field, form.value)
        } else {
          registerSchema.validateSyncAt(field, { [field]: form.value[field] })
        }
        // If validation passes, remove any existing error
        delete errors.value[field]
      } catch (error) {
        errors.value[field] = error.message
      }
    }

    async function validateOrgName() {
      const orgName = form.value.org_name
      
      // First do basic validation
      if (!orgName) {
        errors.value.org_name = 'Organization name is required'
        return
      }
      
      if (orgName.length < 2) {
        errors.value.org_name = 'Organization name must be at least 2 characters'
        return
      }
      
      if (orgName.length > 255) {
        errors.value.org_name = 'Organization name must be less than 255 characters'
        return
      }
      
      // Check availability with backend
      checkingOrgName.value = true
      try {
        const result = await ApiService.checkOrgName(orgName)
        if (!result.available) {
          errors.value.org_name = 'This organization name is already taken'
        } else {
          delete errors.value.org_name
        }
      } catch (err) {
        console.error('Error checking org name:', err)
        errors.value.org_name = 'Unable to verify organization name availability'
      } finally {
        checkingOrgName.value = false
      }
    }
    
    function clearFieldError(field) {
      if (errors.value[field]) {
        delete errors.value[field]
      }
    }
    
    function clearError() {
      error.value = ''
      authStore.clearError()
    }
    
    function nextStep() {
      // Validate current step
      const step1Fields = ['name', 'email', 'password', 'password_confirmation']
      let hasErrors = false
      
      step1Fields.forEach(field => {
        validateField(field)
        if (errors.value[field]) hasErrors = true
      })
      
      if (!hasErrors) {
        currentStep.value++
      }
    }
    
    function previousStep() {
      if (currentStep.value > 1) {
        currentStep.value--
      }
    }
    
    async function handleRegister() {
      // Clear previous errors
      clearError()
      errors.value = {}
      success.value = ''
      
      // Validate terms
      if (!form.value.terms) {
        errors.value.terms = 'You must agree to the terms and conditions'
        return
      }
      
      // Validate entire form
      try {
        await registerSchema.validate(form.value, { abortEarly: false })
      } catch (validationError) {
        validationError.inner.forEach(err => {
          errors.value[err.path] = err.message
        })
        // Go back to step 1 if there are validation errors there
        if (errors.value.name || errors.value.email || errors.value.password || errors.value.password_confirmation) {
          currentStep.value = 1
        }
        return
      }
      
      // Attempt registration
      isLoading.value = true
      
      try {
        const result = await authStore.register({
          name: form.value.name,
          email: form.value.email,
          password: form.value.password,
          password_confirmation: form.value.password_confirmation,
          org_name: form.value.org_name,
          business_type: form.value.business_type
        })
        
        if (result.success) {
          success.value = 'Account created successfully! Redirecting to dashboard...'
          
          // Redirect after short delay to show success message
          setTimeout(() => {
            router.push('/')
          }, 2000)
        } else {
          error.value = result.error
        }
      } catch (err) {
        error.value = 'An unexpected error occurred. Please try again.'
        console.error('Registration error:', err)
      } finally {
        isLoading.value = false
      }
    }

    // Debounced organization name validation
    let orgNameTimeout = null
    function handleOrgNameInput() {
      clearFieldError('org_name')
      
      // Clear existing timeout
      if (orgNameTimeout) {
        clearTimeout(orgNameTimeout)
      }
      
      // Set new timeout for debounced validation
      orgNameTimeout = setTimeout(() => {
        if (form.value.org_name) {
          validateOrgName()
        }
      }, 1000) // Wait 1 second after user stops typing
    }
    
    // Lifecycle
    onMounted(() => {
      // Focus name field
      document.getElementById('name')?.focus()
    })
    
    return {
      currentStep,
      form,
      errors,
      error,
      success,
      isLoading,
      showPassword,
      checkingOrgName,
      currentYear,
      progressWidth,
      stepTitle,
      passwordStrengthText,
      passwordStrengthClass,
      isStepValid,
      isFormValid,
      validateField,
      clearFieldError,
      clearError,
      handleOrgNameInput,
      nextStep,
      previousStep,
      handleRegister
    }
  }
}
</script>

<style scoped>
.progress-container {
  width: 100%;
  height: 6px;
  background: var(--border);
  border-radius: 3px;
  margin-bottom: var(--space);
  overflow: hidden;
}

.progress-bar {
  height: 100%;
  background: var(--accent);
  border-radius: 3px;
  transition: width 0.3s ease;
}

.step-content {
  min-height: 350px;
}

.error-message {
  color: var(--alert-bg);
  font-size: 14px;
  margin-top: 4px;
}

.input-with-status {
  position: relative;
}

.input-status {
  position: absolute;
  right: 12px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
}

.input-status.success {
  color: #10b981;
}

.spin {
  animation: spin 1s linear infinite;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(360deg);
  }
}

.checking-message {
  color: var(--muted);
  font-size: 14px;
  margin-top: 4px;
}

.password-strength {
  margin-top: 8px;
  padding: 8px;
  border-radius: var(--r-sm);
  font-size: 14px;
}

.password-strength.weak {
  background: rgba(239, 68, 68, 0.1);
  color: #ef4444;
}

.password-strength.medium {
  background: rgba(245, 158, 11, 0.1);
  color: #f59e0b;
}

.password-strength.strong {
  background: rgba(16, 185, 129, 0.1);
  color: #10b981;
}

.business-type-grid {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
  gap: 12px;
  margin-top: 12px;
}

.business-type-option {
  padding: 12px;
  border: 2px solid var(--border);
  border-radius: var(--r-sm);
  text-align: center;
  cursor: pointer;
  transition: all 0.15s ease;
  background: #fff;
}

.business-type-option:hover {
  border-color: var(--accent);
  transform: translateY(-1px);
}

.business-type-option.selected {
  border-color: var(--accent);
  background: rgba(255, 107, 95, 0.1);
  color: var(--accent);
}

.step-navigation {
  display: flex;
  gap: 12px;
  margin-top: var(--space);
}

.spinner-border {
  width: 1rem;
  height: 1rem;
  border-width: 0.125em;
}

.spinner-border-sm {
  width: 0.875rem;
  height: 0.875rem;
}

/* Responsive adjustments */
@media (max-width: 980px) {
  .marketing {
    padding: clamp(16px, 3vw, 32px);
  }
  
  .auth {
    padding: clamp(16px, 3vw, 32px);
  }
  
  .auth-card {
    padding: clamp(16px, 2vw, 24px);
  }
  
  .step-content {
    min-height: auto;
  }
  
  .step-navigation {
    flex-direction: column;
  }
  
  .business-type-grid {
    grid-template-columns: 1fr;
  }
}
</style>