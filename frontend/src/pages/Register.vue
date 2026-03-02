<template>
  <div class="page" :class="{ 'fullwidth-step': currentStep === 3 }">
    <!-- Marketing Section -->
    <div class="marketing">
      <div class="brand">
        <img src="@/assets/logo.png" alt="GoSevia" class="brand-logo">
      </div>
      
      <div class="hero-copy">
        <h1>Start Your Business Journey</h1>
        <p class="subtitle">
          Join thousands of businesses using GoSevia to streamline their operations, track inventory, and grow their revenue.
        </p>
        
        <!-- <div class="sample card">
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
        </div> -->
        <div class="banner">
          <img src="@/assets/banner.png" alt="GoSevia Features" class="banner-image">
        </div>
      </div>
    </div>

    <!-- Registration Section -->
    <div class="auth">
      <div class="auth-card card" :class="{ 'wide-card': currentStep === 3 }">
        <h2 class="auth-title">{{ currentStep === 3 ? 'Choose Your Plan' : 'Create Your Account' }}</h2>
        <p class="subtitle" style="color: var(--muted); margin-bottom: var(--space);">
          Step {{ currentStep }} of 3 - {{ stepTitle }}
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
              <div class="password-wrapper">
                <input
                  id="password"
                  v-model="form.password"
                  :type="showPassword ? 'text' : 'password'"
                  placeholder="Create a secure password"
                  autocomplete="new-password"
                  :disabled="isLoading"
                  @blur="validateField('password')"
                  @input="clearFieldError('password'); if (form.password_confirmation) validateField('password_confirmation')"
                />
                <button type="button" class="password-eye" @click="showPassword = !showPassword" tabindex="-1">
                  <i class="bi" :class="showPassword ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
              </div>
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
              <div class="password-wrapper">
                <input
                  id="password_confirmation"
                  v-model="form.password_confirmation"
                  :type="showConfirmPassword ? 'text' : 'password'"
                  placeholder="Confirm your password"
                  autocomplete="new-password"
                  :disabled="isLoading"
                  @blur="validateField('password_confirmation')"
                  @input="clearFieldError('password_confirmation')"
                />
                <button type="button" class="password-eye" @click="showConfirmPassword = !showConfirmPassword" tabindex="-1">
                  <i class="bi" :class="showConfirmPassword ? 'bi-eye-slash' : 'bi-eye'"></i>
                </button>
              </div>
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

          <!-- Step 3: Plan Selection -->
          <div v-show="currentStep === 3" class="step-content plan-selection-step">
            <!-- Plan Selection View -->
            <div v-if="!selectedPlanDetails" class="plan-selection-layout">
              
              <!-- Trial Hero Card -->
              <div 
                class="trial-hero-card"
                :class="{ 'selected': form.selected_plan === 'trial' }"
                @click="selectPlan('trial')"
              >
                <div class="trial-content">
                  <div class="trial-left">
                    <div class="trial-icon-wrap">
                      <i class="bi bi-rocket-takeoff-fill"></i>
                    </div>
                    <div>
                      <h3 class="trial-title">Start Free for 14 Days</h3>
                      <p class="trial-subtitle">Full access to all Growth features — no credit card required</p>
                    </div>
                  </div>
                  <div class="trial-right">
                    <div class="trial-price-tag">
                      <span class="trial-free">FREE</span>
                      <span class="trial-duration">for 14 days</span>
                    </div>
                    <button type="button" class="btn trial-select-btn" :class="{ 'active': form.selected_plan === 'trial' }">
                      <i class="bi" :class="form.selected_plan === 'trial' ? 'bi-check-circle-fill' : 'bi-arrow-right-circle'"></i>
                      {{ form.selected_plan === 'trial' ? 'Selected' : 'Start Free Trial' }}
                    </button>
                  </div>
                </div>
                <div class="trial-perks">
                  <span><i class="bi bi-check2"></i> Up to 5 Users</span>
                  <span><i class="bi bi-check2"></i> Unlimited Invoices</span>
                  <span><i class="bi bi-check2"></i> Advanced Reports</span>
                  <span><i class="bi bi-check2"></i> All Growth Features</span>
                </div>
              </div>

              <!-- Divider -->
              <div class="plans-divider">
                <span>or choose a paid plan</span>
              </div>

              <!-- Paid Plans Grid -->
              <div class="plans-grid">
                <!-- Basic Plan -->
                <div 
                  class="plan-card"
                  :class="{ 'selected': form.selected_plan === 'basic' }"
                  @click="selectPlan('basic')"
                >
                  <div class="plan-header">
                    <div class="plan-icon">🚀</div>
                    <h3 class="plan-name">Basic</h3>
                    <div class="plan-price">
                      <span class="currency">₱</span>
                      <span class="amount">2,499</span>
                      <span class="period">/month</span>
                    </div>
                    <p class="plan-tagline">Perfect for solo operators</p>
                  </div>
                  <ul class="plan-features">
                    <li><i class="bi bi-check-circle-fill"></i> 1 User Account</li>
                    <li><i class="bi bi-check-circle-fill"></i> Single Location</li>
                    <li><i class="bi bi-check-circle-fill"></i> Inventory Management</li>
                    <li><i class="bi bi-check-circle-fill"></i> Client Management</li>
                    <li><i class="bi bi-check-circle-fill"></i> Up to 50 Invoices/mo</li>
                    <li><i class="bi bi-check-circle-fill"></i> Standard Reports</li>
                    <li><i class="bi bi-check-circle-fill"></i> Email Support</li>
                  </ul>
                  <button type="button" class="btn plan-select-btn" :class="{ 'primary': form.selected_plan === 'basic' }">
                    {{ form.selected_plan === 'basic' ? '✓ Selected' : 'Select Basic' }}
                  </button>
                </div>

                <!-- Growth Plan -->
                <div 
                  class="plan-card recommended"
                  :class="{ 'selected': form.selected_plan === 'growth' }"
                  @click="selectPlan('growth')"
                >
                  <div class="recommended-badge">BEST VALUE</div>
                  <div class="plan-header">
                    <div class="plan-icon">⚡</div>
                    <h3 class="plan-name">Growth</h3>
                    <div class="plan-price">
                      <span class="currency">₱</span>
                      <span class="amount">3,999</span>
                      <span class="period">/month</span>
                    </div>
                    <p class="plan-tagline">For growing teams</p>
                  </div>
                  <ul class="plan-features">
                    <li><i class="bi bi-check-circle-fill"></i> Up to 5 Users</li>
                    <li><i class="bi bi-check-circle-fill"></i> Multiple Locations</li>
                    <li><i class="bi bi-check-circle-fill"></i> Everything in Basic</li>
                    <li><i class="bi bi-check-circle-fill"></i> Unlimited Invoices</li>
                    <li><i class="bi bi-check-circle-fill"></i> Template Editor &amp; Discounts</li>
                    <li><i class="bi bi-check-circle-fill"></i> Bulk CSV Import</li>
                    <li><i class="bi bi-check-circle-fill"></i> Enhanced Reports &amp; Export</li>
                    <li><i class="bi bi-check-circle-fill"></i> Priority Support</li>
                  </ul>
                  <button type="button" class="btn plan-select-btn" :class="{ 'primary': form.selected_plan === 'growth' }">
                    {{ form.selected_plan === 'growth' ? '✓ Selected' : 'Select Growth' }}
                  </button>
                </div>
              </div>
            </div>

            <!-- Plan Confirmation View -->
            <div v-else class="plan-confirmation">
              <div class="confirmation-card" :class="{ 'trial-confirmation': form.selected_plan === 'trial' }">
                <div class="confirmation-header" :class="{ 'trial-header': form.selected_plan === 'trial' }">
                  <div class="plan-icon-lg">{{ selectedPlanDetails.icon }}</div>
                  <h3>{{ form.selected_plan === 'trial' ? '14-Day Free Trial' : selectedPlanDetails.name + ' Plan' }}</h3>
                  <p class="plan-price-lg" v-if="form.selected_plan === 'trial'">
                    <span class="trial-free-lg">FREE</span>
                    <span class="period">for 14 days</span>
                  </p>
                  <p class="plan-price-lg" v-else>
                    <span class="currency">₱</span>{{ selectedPlanDetails.price.toLocaleString() }}<span class="period">/month</span>
                  </p>
                </div>

                <div class="confirmation-features">
                  <h4>{{ form.selected_plan === 'trial' ? 'Full Growth access includes:' : 'What\'s included:' }}</h4>
                  <ul>
                    <li v-for="feature in selectedPlanDetails.features" :key="feature">
                      <i class="bi bi-check-circle-fill"></i> {{ feature }}
                    </li>
                  </ul>
                </div>

                <!-- Trial Info -->
                <div v-if="form.selected_plan === 'trial'" class="trial-info-section">
                  <div class="trial-info-box">
                    <i class="bi bi-info-circle-fill"></i>
                    <div>
                      <strong>No credit card required</strong>
                      <p>Your free trial starts immediately. After 14 days, choose Basic (₱2,499/mo) or Growth (₱3,999/mo) to continue.</p>
                    </div>
                  </div>
                </div>

                <!-- Payment required for paid plans -->
                <div v-else class="billing-section">
                  <h4>Payment</h4>
                  <div class="payment-info-box">
                    <div class="payment-info-row">
                      <i class="bi bi-credit-card-fill"></i>
                      <div>
                        <strong>Card details required</strong>
                        <p>You'll be redirected to our secure payment page after creating your account.</p>
                      </div>
                    </div>
                    <div class="payment-summary">
                      <div class="payment-summary-row">
                        <span>{{ selectedPlanDetails.name }} Plan</span>
                        <span class="payment-amount">₱{{ selectedPlanDetails.price.toLocaleString() }}/mo</span>
                      </div>
                      <div class="payment-summary-row muted">
                        <span>Billed monthly</span>
                        <span>Cancel anytime</span>
                      </div>
                    </div>
                  </div>
                </div>

                <div class="confirmation-actions">
                  <button type="button" class="btn outline" @click="selectedPlanDetails = null">
                    <i class="bi bi-arrow-left"></i> Change Plan
                  </button>
                  <button 
                    type="button" 
                    class="btn" 
                    :class="form.selected_plan === 'trial' ? 'trial-cta' : 'primary'"
                    @click="confirmPlanAndRegister" 
                    :disabled="isLoading"
                  >
                    <span v-if="isLoading" class="spinner"></span>
                    <template v-if="isLoading">{{ form.selected_plan === 'trial' ? 'Creating Account...' : 'Creating Account...' }}</template>
                    <template v-else-if="form.selected_plan === 'trial'">
                      <i class="bi bi-rocket-takeoff"></i> Start Free Trial
                    </template>
                    <template v-else>
                      <i class="bi bi-lock-fill"></i> Create Account &amp; Pay
                    </template>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Navigation Buttons -->
          <div class="step-navigation" v-show="currentStep < 3 || !selectedPlanDetails">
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

            <!-- Next Button for Steps 1 and 2 -->
            <button
              v-if="currentStep === 1"
              type="button"
              class="btn primary"
              @click="nextStep"
              :disabled="!isStepValid"
            >
              Next<i class="bi bi-arrow-right"></i>
            </button>
            <button
              v-else-if="currentStep === 2"
              type="button"
              class="btn primary"
              @click="goToPlanSelection"
              :disabled="!isFormValid"
            >
              Choose Plan<i class="bi bi-arrow-right"></i>
            </button>
          </div>

          <!-- Login Link -->
          <div class="hint" v-show="currentStep < 3">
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
import { useOrganizationStore } from '../stores/organization.js'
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
    const orgStore = useOrganizationStore()
    
    // Form state
    const currentStep = ref(1)
    const form = ref({
      name: '',
      email: '',
      password: '',
      password_confirmation: '',
      org_name: '',
      business_type: 'mixed',
      terms: false,
      selected_plan: 'trial' // Default to free trial
    })
    
    const errors = ref({})
    const error = ref('')
    const success = ref('')
    const isLoading = ref(false)
    const showPassword = ref(false)
    const showConfirmPassword = ref(false)
    const checkingOrgName = ref(false)
    const selectedPlanDetails = ref(null)
    
    // Plan definitions
    const plans = {
      trial: {
        name: 'Free Trial',
        icon: '🎉',
        price: 0,
        features: [
          'Up to 5 User Accounts',
          'Multiple Locations',
          'Inventory Management',
          'Client Management',
          'Unlimited Invoices',
          'Template Editor & Discounts',
          'Bulk CSV Import',
          'Enhanced Reports & Export',
          'Priority Support',
        ]
      },
      basic: {
        name: 'Basic',
        icon: '🚀',
        price: 2499,
        features: [
          '1 User Account',
          'Single Location',
          'Inventory Management',
          'Client Management',
          'Up to 50 Invoices/month',
          'Standard Reports',
          'Email Support'
        ]
      },
      growth: {
        name: 'Growth',
        icon: '⚡',
        price: 3999,
        features: [
          'Up to 5 User Accounts',
          'Multiple Locations',
          'Everything in Basic',
          'Unlimited Invoices',
          'Template Editor & Discounts',
          'Bulk CSV Import',
          'Enhanced Reports & Export',
          'Priority Support'
        ]
      }
    }
    
    // Computed
    const currentYear = computed(() => new Date().getFullYear())
    
    const progressWidth = computed(() => `${(currentStep.value / 3) * 100}%`)
    
    const stepTitle = computed(() => {
      if (currentStep.value === 1) return 'Personal Information'
      if (currentStep.value === 2) return 'Organization Details'
      return 'Choose Your Plan'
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
        // Reset plan selection details when going back from step 3
        if (currentStep.value === 3) {
          selectedPlanDetails.value = null
        }
        currentStep.value--
      }
    }
    
    // Go to plan selection (step 3)
    async function goToPlanSelection() {
      // Validate terms
      if (!form.value.terms) {
        errors.value.terms = 'You must agree to the terms and conditions'
        return
      }
      
      // Validate entire form before proceeding
      try {
        await registerSchema.validate(form.value, { abortEarly: false })
      } catch (validationError) {
        validationError.inner.forEach(err => {
          errors.value[err.path] = err.message
        })
        if (errors.value.name || errors.value.email || errors.value.password || errors.value.password_confirmation) {
          currentStep.value = 1
        }
        return
      }
      
      currentStep.value = 3
    }
    
    // Select a plan
    function selectPlan(planSlug) {
      form.value.selected_plan = planSlug
      selectedPlanDetails.value = plans[planSlug]
    }
    
    // Confirm plan and complete registration
    async function confirmPlanAndRegister() {
      clearError()
      errors.value = {}
      success.value = ''
      
      isLoading.value = true
      
      try {
        // For trial, send plan as 'trial' — backend maps to growth features
        const planToSend = form.value.selected_plan
        
        const result = await authStore.register({
          name: form.value.name,
          email: form.value.email,
          password: form.value.password,
          password_confirmation: form.value.password_confirmation,
          org_name: form.value.org_name,
          business_type: form.value.business_type,
          plan: planToSend
        })
        
        if (result.success) {
          // Load organization data including subscription status
          await orgStore.initializeOrganization()
          
          // Paid plan: redirect to payment checkout
          if (planToSend !== 'trial') {
            success.value = 'Account created! Redirecting to payment...'
            try {
              const checkoutResponse = await ApiService.checkoutSubscription(planToSend)
              if (checkoutResponse.data?.checkout_url) {
                // Store invoice ID for verification after Xendit redirect
                if (checkoutResponse.data?.invoice_id) {
                  localStorage.setItem('gosevia_pending_invoice', checkoutResponse.data.invoice_id)
                }
                setTimeout(() => {
                  window.location.href = checkoutResponse.data.checkout_url
                }, 1000)
                return
              }
            } catch (checkoutErr) {
              console.error('Checkout redirect failed:', checkoutErr)
              // Fall through to dashboard — they can pay from settings
            }
          }
          
          // Trial or checkout fallback: go to dashboard
          success.value = 'Account created successfully! Redirecting to dashboard...'
          setTimeout(() => {
            router.push('/')
          }, 1500)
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
    
    async function handleRegister() {
      // This is now only called if form is submitted directly (shouldn't happen with new flow)
      await goToPlanSelection()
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
      showConfirmPassword,
      checkingOrgName,
      currentYear,
      progressWidth,
      stepTitle,
      passwordStrengthText,
      passwordStrengthClass,
      isStepValid,
      isFormValid,
      selectedPlanDetails,
      plans,
      validateField,
      clearFieldError,
      clearError,
      handleOrgNameInput,
      nextStep,
      previousStep,
      goToPlanSelection,
      selectPlan,
      confirmPlanAndRegister,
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

/* ── Full-width override for Step 3 ── */
.page.fullwidth-step {
  grid-template-columns: 1fr;
}

.page.fullwidth-step .marketing {
  display: none;
}

.page.fullwidth-step .auth {
  display: flex;
  align-items: flex-start;
  justify-content: center;
  padding-top: clamp(24px, 4vh, 48px);
  padding-bottom: clamp(24px, 4vh, 48px);
}

/* Wide card for plan selection */
.wide-card {
  max-width: 900px !important;
  width: 100%;
}

/* Plan Selection Layout */
.plan-selection-step {
  min-height: auto;
}

.plan-selection-layout {
  margin-top: 8px;
}

/* ---- Trial Hero Card ---- */
.trial-hero-card {
  background: linear-gradient(135deg, #f0fdf4 0%, #ecfdf5 50%, #f0f9ff 100%);
  border: 2px solid #bbf7d0;
  border-radius: 16px;
  padding: 28px 28px 20px;
  cursor: pointer;
  transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
  position: relative;
  overflow: hidden;
}

.trial-hero-card::before {
  content: '';
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  height: 3px;
  background: linear-gradient(90deg, #10b981, #059669, #0d9488);
}

.trial-hero-card:hover {
  border-color: #10b981;
  transform: translateY(-2px);
  box-shadow: 0 12px 32px rgba(16, 185, 129, 0.15);
}

.trial-hero-card.selected {
  border-color: #10b981;
  box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.15), 0 12px 32px rgba(16, 185, 129, 0.12);
}

.trial-content {
  display: flex;
  align-items: center;
  justify-content: space-between;
  gap: 24px;
}

.trial-left {
  display: flex;
  align-items: center;
  gap: 16px;
  flex: 1;
  min-width: 0;
}

.trial-icon-wrap {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  background: linear-gradient(135deg, #10b981, #059669);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-size: 24px;
  flex-shrink: 0;
}

.trial-title {
  font-size: 20px;
  font-weight: 700;
  color: #065f46;
  margin: 0 0 4px;
}

.trial-subtitle {
  font-size: 14px;
  color: #047857;
  margin: 0;
  line-height: 1.4;
}

.trial-right {
  display: flex;
  flex-direction: column;
  align-items: flex-end;
  gap: 12px;
  flex-shrink: 0;
}

.trial-price-tag {
  text-align: right;
}

.trial-free {
  font-size: 32px;
  font-weight: 800;
  color: #059669;
  display: block;
  line-height: 1;
}

.trial-duration {
  font-size: 13px;
  color: #047857;
  font-weight: 500;
}

.trial-select-btn {
  background: linear-gradient(135deg, #10b981, #059669) !important;
  color: white !important;
  border: none !important;
  border-radius: 10px !important;
  padding: 11px 24px !important;
  font-size: 14px !important;
  font-weight: 600 !important;
  white-space: nowrap;
  display: flex;
  align-items: center;
  gap: 6px;
  transition: all 0.2s;
}

.trial-select-btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.trial-select-btn.active {
  background: #059669 !important;
}

.trial-perks {
  display: flex;
  flex-wrap: wrap;
  gap: 16px;
  margin-top: 18px;
  padding-top: 18px;
  border-top: 1px solid rgba(16, 185, 129, 0.2);
}

.trial-perks span {
  display: flex;
  align-items: center;
  gap: 5px;
  font-size: 13px;
  font-weight: 600;
  color: #047857;
}

.trial-perks i {
  color: #10b981;
  font-size: 15px;
}

/* ---- Plans Divider ---- */
.plans-divider {
  display: flex;
  align-items: center;
  gap: 16px;
  margin: 28px 0;
}

.plans-divider::before,
.plans-divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: var(--border);
}

.plans-divider span {
  font-size: 12px;
  color: var(--muted);
  font-weight: 600;
  white-space: nowrap;
  text-transform: uppercase;
  letter-spacing: 0.8px;
}

.plans-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 24px;
}

.plan-card {
  background: white;
  border: 2px solid var(--border);
  border-radius: 16px;
  padding: 24px;
  cursor: pointer;
  transition: all 0.3s ease;
  position: relative;
}

.plan-card:hover {
  border-color: var(--accent);
  transform: translateY(-4px);
  box-shadow: 0 12px 24px rgba(0, 0, 0, 0.1);
}

.plan-card.selected {
  border-color: var(--accent);
  background: linear-gradient(135deg, rgba(37, 99, 235, 0.05) 0%, rgba(124, 58, 237, 0.05) 100%);
}

.plan-card.recommended {
  border-color: var(--accent);
}

.recommended-badge {
  position: absolute;
  top: -12px;
  left: 50%;
  transform: translateX(-50%);
  background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
  color: white;
  font-size: 11px;
  font-weight: 700;
  padding: 6px 16px;
  border-radius: 20px;
  letter-spacing: 0.5px;
}

.plan-header {
  text-align: center;
  margin-bottom: 20px;
}

.plan-icon {
  font-size: 40px;
  margin-bottom: 12px;
}

.plan-name {
  font-size: 22px;
  font-weight: 700;
  color: var(--ink);
  margin: 0 0 8px;
}

.plan-price {
  display: flex;
  align-items: baseline;
  justify-content: center;
  gap: 2px;
  margin-bottom: 8px;
}

.plan-price .currency {
  font-size: 18px;
  font-weight: 600;
  color: var(--ink);
}

.plan-price .amount {
  font-size: 36px;
  font-weight: 800;
  color: var(--ink);
}

.plan-price .period {
  font-size: 14px;
  color: var(--muted);
}

.plan-tagline {
  font-size: 14px;
  color: var(--muted);
  margin: 0;
}

.plan-features {
  list-style: none;
  padding: 0;
  margin: 0 0 20px;
}

.plan-features li {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 8px 0;
  font-size: 14px;
  color: var(--ink);
  border-bottom: 1px solid var(--border);
}

.plan-features li:last-child {
  border-bottom: none;
}

.plan-features li i {
  color: #10b981;
  font-size: 16px;
}

.plan-select-btn {
  width: 100%;
  padding: 12px 20px;
  border-radius: 10px;
  font-weight: 600;
  transition: all 0.2s;
}

.plan-select-btn:not(.primary) {
  background: var(--surface);
  border: 1px solid var(--border);
  color: var(--ink);
}

.plan-select-btn:not(.primary):hover {
  background: var(--border);
}

/* Plan Confirmation */
.plan-confirmation {
  max-width: 500px;
  margin: 0 auto;
}

.confirmation-card {
  background: white;
  border: 2px solid var(--accent);
  border-radius: 16px;
  overflow: hidden;
}

.confirmation-header {
  text-align: center;
  padding: 32px 24px;
  background: linear-gradient(135deg, rgba(37, 99, 235, 0.1) 0%, rgba(124, 58, 237, 0.1) 100%);
  border-bottom: 1px solid var(--border);
}

.plan-icon-lg {
  font-size: 56px;
  margin-bottom: 12px;
}

.confirmation-header h3 {
  font-size: 24px;
  font-weight: 700;
  color: var(--ink);
  margin: 0 0 8px;
}

.plan-price-lg {
  font-size: 20px;
  color: var(--ink);
  margin: 0;
}

.plan-price-lg .currency {
  font-weight: 600;
}

.plan-price-lg .period {
  font-size: 14px;
  color: var(--muted);
}

.confirmation-features {
  padding: 24px;
  border-bottom: 1px solid var(--border);
}

.confirmation-features h4 {
  font-size: 16px;
  font-weight: 600;
  color: var(--ink);
  margin: 0 0 16px;
}

.confirmation-features ul {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  gap: 12px;
}

.confirmation-features li {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
  color: var(--ink);
}

.confirmation-features li i {
  color: #10b981;
}

.billing-section {
  padding: 24px;
  border-bottom: 1px solid var(--border);
}

.billing-section h4 {
  font-size: 16px;
  font-weight: 600;
  color: var(--ink);
  margin: 0 0 16px;
}

.billing-placeholder {
  text-align: center;
  padding: 24px;
  background: var(--surface);
  border-radius: 12px;
  border: 2px dashed var(--border);
}

.billing-placeholder i {
  font-size: 40px;
  color: var(--accent);
  margin-bottom: 12px;
  display: block;
}

.billing-placeholder p {
  margin: 0 0 8px;
  color: var(--ink);
}

.billing-note {
  font-size: 13px;
  color: var(--muted);
}

/* Payment info box for paid plans */
.payment-info-box {
  border-radius: 12px;
  overflow: hidden;
  border: 1px solid var(--border);
}

.payment-info-row {
  display: flex;
  gap: 14px;
  padding: 16px 20px;
  background: var(--surface);
  align-items: flex-start;
}

.payment-info-row > i {
  color: var(--accent);
  font-size: 20px;
  flex-shrink: 0;
  margin-top: 2px;
}

.payment-info-row strong {
  display: block;
  color: var(--ink);
  font-size: 14px;
  margin-bottom: 2px;
}

.payment-info-row p {
  margin: 0;
  font-size: 13px;
  color: var(--muted);
  line-height: 1.4;
}

.payment-summary {
  padding: 14px 20px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.payment-summary-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 14px;
  color: var(--ink);
}

.payment-summary-row.muted {
  font-size: 12px;
  color: var(--muted);
}

.payment-amount {
  font-weight: 700;
  color: var(--ink);
}

/* Trial Confirmation Styles */
.trial-confirmation .confirmation-header,
.trial-header {
  background: linear-gradient(135deg, rgba(16, 185, 129, 0.1) 0%, rgba(5, 150, 105, 0.1) 100%) !important;
}

.trial-free-lg {
  font-size: 32px;
  font-weight: 800;
  color: #059669;
}

.trial-info-section {
  padding: 24px;
  border-bottom: 1px solid var(--border);
}

.trial-info-box {
  display: flex;
  gap: 14px;
  padding: 16px;
  background: linear-gradient(135deg, #f0fdf4, #ecfdf5);
  border-radius: 12px;
  border: 1px solid #bbf7d0;
}

.trial-info-box > i {
  color: #10b981;
  font-size: 20px;
  flex-shrink: 0;
  margin-top: 2px;
}

.trial-info-box strong {
  display: block;
  color: #065f46;
  margin-bottom: 4px;
  font-size: 14px;
}

.trial-info-box p {
  margin: 0;
  font-size: 13px;
  color: #047857;
  line-height: 1.5;
}

/* Trial CTA Button */
.trial-cta {
  background: linear-gradient(135deg, #10b981, #059669) !important;
  border: none !important;
  color: white;
  display: flex;
  align-items: center;
  gap: 8px;
  justify-content: center;
}

.trial-cta:hover {
  background: linear-gradient(135deg, #059669, #047857) !important;
  transform: translateY(-1px);
  box-shadow: 0 4px 12px rgba(16, 185, 129, 0.3);
}

.confirmation-actions {
  display: flex;
  gap: 12px;
  padding: 24px;
}

.confirmation-actions .btn {
  flex: 1;
  padding: 14px 20px;
  font-weight: 600;
}

.spinner {
  width: 18px;
  height: 18px;
  border: 2px solid white;
  border-top-color: transparent;
  border-radius: 50%;
  animation: spin 0.8s linear infinite;
  display: inline-block;
  margin-right: 8px;
}

.banner {
  margin-top: 2rem;
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 8px 32px rgba(0, 0, 0, 0.15);
}

.banner-image {
  width: 100%;
  height: auto;
  display: block;
}

@keyframes spin {
  to { transform: rotate(360deg); }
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
  
  .wide-card {
    max-width: 100% !important;
  }
  
  .confirmation-actions {
    flex-direction: column;
  }

  .banner {
    margin-top: 1.5rem;
  }
}

/* Plan cards: stack on smaller widths */
@media (max-width: 640px) {
  .plans-grid {
    grid-template-columns: 1fr;
  }

  .trial-content {
    flex-direction: column;
    align-items: flex-start;
    gap: 16px;
  }

  .trial-right {
    flex-direction: row;
    align-items: center;
    justify-content: space-between;
    width: 100%;
  }

  .trial-select-btn {
    flex: 1;
    justify-content: center;
  }

  .trial-hero-card {
    padding: 20px;
  }

  .trial-perks {
    gap: 8px 16px;
  }

  .trial-perks span {
    font-size: 12px;
  }

  .plan-card {
    padding: 20px;
  }

  .plan-price .amount {
    font-size: 30px;
  }
}
</style>