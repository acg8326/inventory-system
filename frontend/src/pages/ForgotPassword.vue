<template>
  <div class="forgot-page">
    <div class="forgot-wrapper">
      <div class="forgot-card card">
        <!-- Header -->
        <div class="forgot-header">
          <div class="forgot-icon">
            <i class="bi bi-key-fill"></i>
          </div>
          <h2 class="forgot-title">Forgot Password?</h2>
          <p class="forgot-subtitle">
            {{ step === 1 ? 'Enter your email to reset your password' : 'Check your email for reset instructions' }}
          </p>
        </div>

        <!-- Error Alert -->
        <div v-if="error" class="alert error">
          <div class="alert-icon">
            <i class="bi bi-exclamation-triangle-fill"></i>
          </div>
          {{ error }}
        </div>

        <!-- Success Alert -->
        <div v-if="success" class="alert success-alert">
          <div class="alert-icon">
            <i class="bi bi-check-circle-fill"></i>
          </div>
          {{ success }}
        </div>

        <!-- Step 1: Email Input -->
        <form v-if="step === 1" @submit.prevent="handleForgotPassword" class="form" novalidate>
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
              autofocus
            />
            <div v-if="errors.email" class="error-message">
              {{ errors.email }}
            </div>
            <span class="field-hint">We'll send a password reset link to this email</span>
          </div>

          <button
            type="submit"
            class="btn primary"
            style="width: 100%"
            :disabled="isLoading || !form.email || errors.email"
          >
            <span v-if="isLoading" class="spinner-border spinner-border-sm me-2"></span>
            <i v-else class="bi bi-envelope"></i>
            {{ isLoading ? 'Sending...' : 'Send Reset Link' }}
          </button>

          <div class="hint">
            Remember your password?
            <router-link to="/login" class="link">Sign in here</router-link>
          </div>
        </form>

        <!-- Step 2: Success Message -->
        <div v-else class="sent-state">
          <div class="sent-icon-wrap">
            <i class="bi bi-envelope-check-fill"></i>
          </div>
          <h3 class="sent-title">Email Sent!</h3>
          <p class="sent-text">
            We've sent a password reset link to:
          </p>
          <p class="sent-email">{{ form.email }}</p>

          <div class="info-box">
            <div class="info-box-header">
              <i class="bi bi-info-circle"></i>
              <strong>Didn't receive the email?</strong>
            </div>
            <ul class="info-list">
              <li>Check your spam/junk folder</li>
              <li>Make sure the email address is correct</li>
              <li>Wait a few minutes for delivery</li>
            </ul>
          </div>

          <div class="sent-actions">
            <button
              type="button"
              class="btn outline"
              @click="resendEmail"
              :disabled="resendCooldown > 0 || isLoading"
            >
              <i class="bi bi-arrow-clockwise"></i>
              {{ resendCooldown > 0 ? `Resend in ${resendCooldown}s` : 'Resend Email' }}
            </button>

            <router-link to="/login" class="btn primary">
              <i class="bi bi-arrow-left"></i>
              Back to Login
            </router-link>
          </div>
        </div>
      </div>

      <!-- Footer -->
      <p class="forgot-footer">
        © {{ currentYear }} GoSevia. All rights reserved.
      </p>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import { forgotPasswordSchema, validateField as validateFieldUtil } from '../utils/validators.js'

export default {
  name: 'ForgotPassword',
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
/* ── Page Layout ── */
.forgot-page {
  min-height: 100dvh;
  display: flex;
  align-items: center;
  justify-content: center;
  background: var(--bg, #f4f6fa);
  padding: 24px;
}

.forgot-wrapper {
  width: min(460px, 100%);
}

.forgot-card {
  padding: clamp(28px, 4vw, 44px);
}

/* ── Header ── */
.forgot-header {
  text-align: center;
  margin-bottom: 28px;
}

.forgot-icon {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 60px;
  height: 60px;
  border-radius: 16px;
  background: linear-gradient(135deg, #fbbf24, #f59e0b);
  color: #fff;
  font-size: 26px;
  margin-bottom: 16px;
}

.forgot-title {
  margin: 0 0 8px;
  font-size: clamp(22px, 2.4vw, 28px);
  font-weight: 700;
  color: var(--ink, #0f172a);
}

.forgot-subtitle {
  margin: 0;
  font-size: 15px;
  color: var(--muted, #5b6b83);
}

/* ── Form ── */
.field-hint {
  font-size: 13px;
  color: var(--muted, #5b6b83);
}

.error-message {
  color: var(--alert-bg, #ef4444);
  font-size: 14px;
}

/* ── Alerts ── */
.alert.success-alert {
  background: #ecfdf5;
  color: #065f46;
}

/* ── Sent State ── */
.sent-state {
  text-align: center;
}

.sent-icon-wrap {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  width: 72px;
  height: 72px;
  border-radius: 50%;
  background: #ecfdf5;
  color: #10b981;
  font-size: 34px;
  margin-bottom: 16px;
}

.sent-title {
  margin: 0 0 8px;
  font-size: 22px;
  font-weight: 700;
  color: #059669;
}

.sent-text {
  margin: 0;
  font-size: 15px;
  color: var(--muted, #5b6b83);
}

.sent-email {
  margin: 4px 0 24px;
  font-size: 16px;
  font-weight: 600;
  color: var(--ink, #0f172a);
}

/* ── Info Box ── */
.info-box {
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 12px;
  padding: 16px 20px;
  text-align: left;
  margin-bottom: 24px;
}

.info-box-header {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #0369a1;
  font-size: 14px;
  margin-bottom: 10px;
}

.info-list {
  list-style: none;
  margin: 0;
  padding: 0;
}

.info-list li {
  position: relative;
  padding-left: 18px;
  font-size: 13px;
  color: #0c4a6e;
  line-height: 1.8;
}

.info-list li::before {
  content: '•';
  position: absolute;
  left: 4px;
  color: #0ea5e9;
  font-weight: 700;
}

/* ── Action Buttons ── */
.sent-actions {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.btn.outline {
  background: transparent;
  border: 1.5px solid var(--border, #d0d7e2);
  color: var(--ink, #0f172a);
  border-radius: 12px;
  padding: 12px 18px;
  font-weight: 600;
  font-size: 15px;
  cursor: pointer;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  transition: all 0.2s ease;
}

.btn.outline:hover:not(:disabled) {
  background: var(--bg, #f4f6fa);
  border-color: #94b4ff;
}

.btn.outline:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

/* ── Footer ── */
.forgot-footer {
  text-align: center;
  margin-top: 24px;
  font-size: 13px;
  color: var(--muted, #5b6b83);
}

/* ── Responsive ── */
@media (max-width: 480px) {
  .forgot-page {
    padding: 16px;
  }

  .forgot-card {
    padding: 24px 20px;
  }

  .forgot-icon {
    width: 52px;
    height: 52px;
    font-size: 22px;
  }

  .sent-icon-wrap {
    width: 60px;
    height: 60px;
    font-size: 28px;
  }
}
</style>