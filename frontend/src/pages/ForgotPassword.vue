<template>
  <div class="auth-container">
    <div class="container-fluid min-vh-100 d-flex align-items-center justify-content-center bg-light py-5">
      <div class="row w-100 justify-content-center">
        <div class="col-lg-4 col-md-6 col-sm-8">
          <!-- Forgot Password Card -->
          <div class="card shadow-lg border-0">
            <div class="card-body p-5">
              <!-- Header -->
              <div class="text-center mb-4">
                <div class="mb-3">
                  <i class="bi bi-key display-4 text-warning"></i>
                </div>
                <h2 class="fw-bold mb-2">Forgot Password?</h2>
                <p class="text-muted">
                  {{ step === 1 ? 'Enter your email to reset your password' : 'Check your email for reset instructions' }}
                </p>
              </div>

              <!-- Error Alert -->
              <AlertMessage
                v-if="error"
                type="danger"
                :message="error"
                :dismissible="true"
                @dismiss="clearError"
                class="mb-4"
              />

              <!-- Success Alert -->
              <AlertMessage
                v-if="success"
                type="success"
                :message="success"
                :dismissible="false"
                class="mb-4"
              />

              <!-- Step 1: Email Input -->
              <form v-if="step === 1" @submit.prevent="handleForgotPassword" novalidate>
                <div class="mb-4">
                  <label for="email" class="form-label fw-semibold">Email Address</label>
                  <input
                    id="email"
                    v-model="form.email"
                    type="email"
                    class="form-control form-control-lg"
                    :class="{
                      'is-invalid': errors.email,
                      'is-valid': form.email && !errors.email
                    }"
                    placeholder="Enter your email address"
                    autocomplete="email"
                    :disabled="isLoading"
                    @blur="validateField('email')"
                    @input="clearFieldError('email')"
                    autofocus
                  />
                  <div v-if="errors.email" class="invalid-feedback">
                    {{ errors.email }}
                  </div>
                  <small class="text-muted">
                    We'll send a password reset link to this email address
                  </small>
                </div>

                <button
                  type="submit"
                  class="btn btn-warning btn-lg w-100 mb-4"
                  :disabled="isLoading || !form.email || errors.email"
                >
                  <span v-if="isLoading" class="spinner-border spinner-border-sm me-2"></span>
                  <i v-else class="bi bi-envelope me-2"></i>
                  {{ isLoading ? 'Sending...' : 'Send Reset Link' }}
                </button>

                <div class="text-center">
                  <span class="text-muted">Remember your password? </span>
                  <router-link
                    to="/login"
                    class="text-primary text-decoration-none fw-semibold"
                  >
                    Sign in here
                  </router-link>
                </div>
              </form>

              <!-- Step 2: Success Message -->
              <div v-else class="text-center">
                <div class="mb-4">
                  <i class="bi bi-envelope-check display-1 text-success mb-3"></i>
                  <h4 class="fw-bold text-success mb-2">Email Sent!</h4>
                  <p class="text-muted mb-0">
                    We've sent a password reset link to:
                  </p>
                  <p class="fw-semibold text-dark">{{ form.email }}</p>
                </div>

                <div class="alert alert-info border-0" role="alert">
                  <i class="bi bi-info-circle me-2"></i>
                  <strong>Didn't receive the email?</strong>
                  <ul class="list-unstyled mt-2 mb-0 small">
                    <li>• Check your spam/junk folder</li>
                    <li>• Make sure the email address is correct</li>
                    <li>• Wait a few minutes for delivery</li>
                  </ul>
                </div>

                <div class="d-grid gap-2">
                  <button
                    type="button"
                    class="btn btn-outline-warning"
                    @click="resendEmail"
                    :disabled="resendCooldown > 0"
                  >
                    <i class="bi bi-arrow-clockwise me-2"></i>
                    {{ resendCooldown > 0 ? `Resend in ${resendCooldown}s` : 'Resend Email' }}
                  </button>
                  
                  <router-link
                    to="/login"
                    class="btn btn-primary"
                  >
                    <i class="bi bi-arrow-left me-2"></i>
                    Back to Login
                  </router-link>
                </div>
              </div>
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

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import AlertMessage from '../components/common/AlertMessage.vue'
import { forgotPasswordSchema, validateField as validateFieldUtil } from '../utils/validators.js'

export default {
  name: 'ForgotPassword',
  components: {
    AlertMessage
  },
  setup() {
    const router = useRouter()
    const authStore = useAuthStore()
    
    // Form state
    const step = ref(1)
    const form = ref({
      email: ''
    })
    
    const errors = ref({})
    const error = ref('')
    const success = ref('')
    const isLoading = ref(false)
    const resendCooldown = ref(0)
    let resendTimer = null
    
    // Computed
    const currentYear = computed(() => new Date().getFullYear())
    
    // Methods
    function validateField(field) {
      const validation = validateFieldUtil(forgotPasswordSchema, field, form.value[field])
      if (validation.valid) {
        delete errors.value[field]
      } else {
        errors.value[field] = validation.error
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
    
    function startResendCooldown() {
      resendCooldown.value = 60 // 60 seconds cooldown
      resendTimer = setInterval(() => {
        resendCooldown.value--
        if (resendCooldown.value <= 0) {
          clearInterval(resendTimer)
          resendTimer = null
        }
      }, 1000)
    }
    
    async function handleForgotPassword() {
      // Clear previous errors
      clearError()
      errors.value = {}
      success.value = ''
      
      // Validate form
      try {
        await forgotPasswordSchema.validate(form.value, { abortEarly: false })
      } catch (validationError) {
        validationError.inner.forEach(err => {
          errors.value[err.path] = err.message
        })
        return
      }
      
      // Attempt password reset request
      isLoading.value = true
      
      try {
        const result = await authStore.forgotPassword(form.value.email)
        
        if (result.success) {
          step.value = 2
          success.value = 'Password reset email sent successfully!'
          startResendCooldown()
        } else {
          error.value = result.error
        }
      } catch (err) {
        error.value = 'An unexpected error occurred. Please try again.'
        console.error('Forgot password error:', err)
      } finally {
        isLoading.value = false
      }
    }
    
    async function resendEmail() {
      if (resendCooldown.value > 0) return
      
      clearError()
      isLoading.value = true
      
      try {
        const result = await authStore.forgotPassword(form.value.email)
        
        if (result.success) {
          success.value = 'Password reset email sent again!'
          startResendCooldown()
        } else {
          error.value = result.error
        }
      } catch (err) {
        error.value = 'Failed to resend email. Please try again.'
        console.error('Resend email error:', err)
      } finally {
        isLoading.value = false
      }
    }
    
    // Lifecycle
    onMounted(() => {
      // Focus email field if on step 1
      if (step.value === 1) {
        document.getElementById('email')?.focus()
      }
    })
    
    onUnmounted(() => {
      if (resendTimer) {
        clearInterval(resendTimer)
      }
    })
    
    return {
      step,
      form,
      errors,
      error,
      success,
      isLoading,
      resendCooldown,
      currentYear,
      validateField,
      clearFieldError,
      clearError,
      handleForgotPassword,
      resendEmail
    }
  }
}
</script>

<style scoped>
.auth-container {
  background: linear-gradient(135deg, #ffc107 0%, #fd7e14 100%);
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
  border-color: #ffc107;
  box-shadow: 0 0 0 0.2rem rgba(255, 193, 7, 0.25);
  transform: translateY(-1px);
}

.btn-lg {
  border-radius: 0.5rem;
  padding: 0.75rem 1.5rem;
  font-weight: 600;
  transition: all 0.3s ease;
}

.btn-warning:hover, .btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.2);
}

.alert-info {
  background-color: rgba(13, 202, 240, 0.1);
  color: #0c63e4;
}

@media (max-width: 576px) {
  .card-body {
    padding: 2rem !important;
  }
}
</style>