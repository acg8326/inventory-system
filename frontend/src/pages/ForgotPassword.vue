<template>
  <div class="forgot-page">

    <!-- Background grid texture -->
    <div class="bg-texture"></div>

    <div class="forgot-card">

      <!-- Brand -->
      <div class="brand">
        <span class="brand-name">GoSevia</span>
        <span class="brand-arrow">▶</span>
      </div>

      <!-- ── STEP 1: Request Reset ── -->
      <div v-if="step === 1" class="card-inner" key="step1">

        <div class="icon-wrap">
          <svg width="28" height="28" viewBox="0 0 28 28" fill="none">
            <rect x="4" y="12" width="20" height="14" rx="3" stroke="currentColor" stroke-width="1.8"/>
            <path d="M9 12V9a5 5 0 0110 0v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
            <circle cx="14" cy="19" r="2" fill="currentColor"/>
          </svg>
        </div>

        <div class="card-header">
          <h2>Forgot your password?</h2>
          <p>Enter your email and we'll send you a reset link right away.</p>
        </div>

        <div v-if="error" class="alert-error">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
            <path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          {{ error }}
        </div>

        <form @submit.prevent="handleForgotPassword" novalidate class="card-form">
          <div class="field-group">
            <label for="email">Email address</label>
            <div class="input-wrap" :class="{ 'has-error': errors.email, 'is-focused': isFocused }">
              <svg class="input-icon" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <rect x="1" y="3" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.3"/>
                <path d="M1 5.5l7 4.5 7-4.5" stroke="currentColor" stroke-width="1.3"/>
              </svg>
              <input
                id="email"
                v-model="form.email"
                type="email"
                placeholder="you@company.com"
                autocomplete="email"
                :disabled="isLoading"
                @focus="isFocused = true"
                @blur="isFocused = false; validateField('email')"
                @input="clearFieldError('email')"
              />
            </div>
            <span v-if="errors.email" class="field-error">{{ errors.email }}</span>
            <span v-else class="field-hint">We'll send a reset link to this email address</span>
          </div>

          <button type="submit" class="submit-btn" :disabled="isLoading || !form.email">
            <span v-if="isLoading" class="btn-spinner"></span>
            <template v-else>
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                <rect x="1" y="3" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.3"/>
                <path d="M1 5.5l7 4.5 7-4.5" stroke="currentColor" stroke-width="1.3"/>
              </svg>
              Send Reset Link
            </template>
            <span v-if="isLoading">Sending...</span>
          </button>
        </form>

        <div class="back-row">
          <router-link to="/login" class="back-link">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
              <path d="M11 7H3M6 4L3 7l3 3" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Back to Sign In
          </router-link>
        </div>

      </div>

      <!-- ── STEP 2: Email Sent ── -->
      <div v-else class="card-inner success-state" key="step2">

        <div class="success-icon">
          <svg width="32" height="32" viewBox="0 0 32 32" fill="none">
            <circle cx="16" cy="16" r="14" stroke="#10b981" stroke-width="1.8"/>
            <path d="M10 16l4 4 8-8" stroke="#10b981" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </div>

        <div class="card-header">
          <h2>Check your inbox</h2>
          <p>We've sent a password reset link to</p>
          <div class="sent-email">{{ form.email }}</div>
        </div>

        <div class="info-box">
          <div class="info-row">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <path d="M2 4.5L7.5 8.5L13 4.5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
              <rect x="1" y="3" width="13" height="9" rx="1.5" stroke="currentColor" stroke-width="1.3"/>
            </svg>
            Check your spam or junk folder
          </div>
          <div class="info-row">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <circle cx="7.5" cy="7.5" r="6" stroke="currentColor" stroke-width="1.3"/>
              <path d="M7.5 5v3.5M7.5 10.5h.01" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
            </svg>
            Link expires in 60 minutes
          </div>
          <div class="info-row">
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <path d="M7.5 2a5.5 5.5 0 110 11 5.5 5.5 0 010-11z" stroke="currentColor" stroke-width="1.3"/>
              <path d="M5 7.5l2 2 3-3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Make sure the email address is correct
          </div>
        </div>

        <div class="success-actions">
          <button
            type="button"
            class="resend-btn"
            @click="resendEmail"
            :disabled="resendCooldown > 0 || isLoading"
          >
            <svg width="15" height="15" viewBox="0 0 15 15" fill="none">
              <path d="M13 7.5A5.5 5.5 0 112.5 5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/>
              <path d="M2.5 2v3h3" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            {{ resendCooldown > 0 ? `Resend in ${resendCooldown}s` : 'Resend Email' }}
          </button>

          <router-link to="/login" class="submit-btn submit-link">
            <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
              <path d="M13 8H3M7 4L3 8l4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            Back to Sign In
          </router-link>
        </div>

      </div>

      <!-- Footer -->
      <div class="card-footer-note">
        © {{ currentYear }} GoSevia. All rights reserved.
      </div>

    </div>

  </div>
</template>

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useAuthStore } from '../stores/auth.js'
import { forgotPasswordSchema, validateField as validateFieldUtil } from '../utils/validators.js'

export default {
  name: 'ForgotPassword',
  setup() {
    const authStore = useAuthStore()

    const step = ref(1)
    const form = ref({ email: '' })
    const errors = ref({})
    const error = ref('')
    const isLoading = ref(false)
    const isFocused = ref(false)
    const resendCooldown = ref(0)
    let resendTimer = null

    const currentYear = computed(() => new Date().getFullYear())

    function validateField(field) {
      const validation = validateFieldUtil(forgotPasswordSchema, field, form.value[field])
      if (validation.valid) delete errors.value[field]
      else errors.value[field] = validation.error
    }

    function clearFieldError(field) {
      if (errors.value[field]) delete errors.value[field]
    }

    function clearError() {
      error.value = ''
      authStore.clearError()
    }

    function startResendCooldown() {
      resendCooldown.value = 60
      resendTimer = setInterval(() => {
        resendCooldown.value--
        if (resendCooldown.value <= 0) {
          clearInterval(resendTimer)
          resendTimer = null
        }
      }, 1000)
    }

    async function handleForgotPassword() {
      clearError()
      errors.value = {}
      try {
        await forgotPasswordSchema.validate(form.value, { abortEarly: false })
      } catch (ve) {
        ve.inner.forEach(e => { errors.value[e.path] = e.message })
        return
      }
      isLoading.value = true
      try {
        const result = await authStore.forgotPassword(form.value.email)
        if (result.success) { step.value = 2; startResendCooldown() }
        else error.value = result.error
      } catch { error.value = 'An unexpected error occurred. Please try again.' }
      finally { isLoading.value = false }
    }

    async function resendEmail() {
      if (resendCooldown.value > 0) return
      clearError()
      isLoading.value = true
      try {
        const result = await authStore.forgotPassword(form.value.email)
        if (result.success) startResendCooldown()
        else error.value = result.error
      } catch { error.value = 'Failed to resend. Please try again.' }
      finally { isLoading.value = false }
    }

    onMounted(() => document.getElementById('email')?.focus())
    onUnmounted(() => { if (resendTimer) clearInterval(resendTimer) })

    return {
      step, form, errors, error, isLoading, isFocused,
      resendCooldown, currentYear,
      validateField, clearFieldError, clearError,
      handleForgotPassword, resendEmail
    }
  }
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap');

*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* ─── Page ─── */
.forgot-page {
  min-height: 100vh;
  height: 100vh;
  overflow: hidden;
  background: #fafafa;
  display: flex;
  align-items: center;
  justify-content: center;
  font-family: 'DM Sans', sans-serif;
  position: relative;
}

/* Subtle grid texture — matches left panel of login/register */
.bg-texture {
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(0,0,0,0.03) 1px, transparent 1px),
    linear-gradient(90deg, rgba(0,0,0,0.03) 1px, transparent 1px);
  background-size: 48px 48px;
  pointer-events: none;
}

/* Warm glow accent — top left, matches login panel */
.forgot-page::before {
  content: '';
  position: absolute;
  top: -100px;
  left: -100px;
  width: 500px;
  height: 500px;
  background: radial-gradient(circle, rgba(232,103,74,0.08) 0%, transparent 65%);
  pointer-events: none;
}

.forgot-page::after {
  content: '';
  position: absolute;
  bottom: -80px;
  right: -80px;
  width: 400px;
  height: 400px;
  background: radial-gradient(circle, rgba(232,103,74,0.05) 0%, transparent 65%);
  pointer-events: none;
}

/* ─── Card ─── */
.forgot-card {
  position: relative;
  z-index: 1;
  width: 100%;
  max-width: 520px;
  padding: 48px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 20px;
  box-shadow: 0 8px 40px rgba(0,0,0,0.07);
  animation: slideUp 0.4s ease both;
}

@keyframes slideUp {
  from { opacity: 0; transform: translateY(16px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* Brand */
.brand {
  display: flex;
  align-items: center;
  gap: 6px;
  margin-bottom: 32px;
}

.brand-name {
  font-family: 'Playfair Display', serif;
  font-size: 20px;
  font-weight: 700;
  color: #111827;
  letter-spacing: -0.3px;
}

.brand-arrow { color: #e8674a; font-size: 12px; margin-top: 1px; }

/* Icon wrap */
.icon-wrap {
  width: 52px;
  height: 52px;
  border-radius: 14px;
  background: rgba(232,103,74,0.08);
  border: 1px solid rgba(232,103,74,0.15);
  display: flex;
  align-items: center;
  justify-content: center;
  color: #e8674a;
  margin-bottom: 20px;
}

/* Card header */
.card-header {
  margin-bottom: 28px;
  background: none;
  border: none;
  padding: 0;
}

.card-header h2 {
  font-family: 'Playfair Display', serif;
  font-size: 30px;
  font-weight: 700;
  color: #111827;
  letter-spacing: -0.5px;
  margin-bottom: 8px;
}

.card-header p {
  font-size: 15px;
  color: #6b7280;
  line-height: 1.5;
}

/* Error */
.alert-error {
  display: flex;
  align-items: center;
  gap: 10px;
  background: #fef2f2;
  border: 1px solid #fecaca;
  border-left: 3px solid #ef4444;
  color: #dc2626;
  font-size: 14px;
  padding: 12px 16px;
  border-radius: 8px;
  margin-bottom: 20px;
}

/* Form */
.card-form { display: flex; flex-direction: column; gap: 20px; }

.field-group { display: flex; flex-direction: column; gap: 7px; }

.field-group label {
  font-size: 15px;
  font-weight: 600;
  color: #374151;
}

.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
  background: #fff;
  border: 1.5px solid #e5e7eb;
  border-radius: 10px;
  transition: border-color 0.2s, box-shadow 0.2s;
}

.input-wrap.is-focused { border-color: #e8674a; box-shadow: 0 0 0 3px rgba(232,103,74,0.1); }
.input-wrap.has-error  { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,0.08); }

.input-icon { position: absolute; left: 15px; color: #9ca3af; pointer-events: none; }

.input-wrap input {
  width: 100%;
  padding: 15px 16px 15px 44px;
  font-size: 15.5px;
  font-family: 'DM Sans', sans-serif;
  color: #111827;
  background: transparent;
  border: none;
  outline: none;
}

.input-wrap input::placeholder { color: #c4c9d4; }
.input-wrap input:disabled { opacity: 0.6; cursor: not-allowed; }

.field-error { font-size: 12.5px; color: #ef4444; }
.field-hint  { font-size: 12.5px; color: #9ca3af; }

/* Submit button */
.submit-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 16px 24px;
  background: #111827;
  color: #fff;
  font-family: 'DM Sans', sans-serif;
  font-size: 16px;
  font-weight: 600;
  border: none;
  border-radius: 10px;
  cursor: pointer;
  text-decoration: none;
  transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
}

.submit-btn:hover:not(:disabled) {
  background: #1f2937;
  transform: translateY(-1px);
  box-shadow: 0 6px 20px rgba(17,24,39,0.25);
}

.submit-btn:disabled { opacity: 0.45; cursor: not-allowed; }

.submit-link { display: flex; } /* for router-link */

.btn-spinner {
  width: 16px; height: 16px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
  flex-shrink: 0;
}

@keyframes spin { to { transform: rotate(360deg); } }

/* Back link */
.back-row { margin-top: 20px; text-align: center; }

.back-link {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  font-size: 14.5px;
  color: #6b7280;
  text-decoration: none;
  font-weight: 500;
  transition: color 0.2s;
}

.back-link:hover { color: #111827; }

/* ── Success state ── */
.success-icon {
  width: 60px;
  height: 60px;
  border-radius: 50%;
  background: rgba(16,185,129,0.08);
  border: 1px solid rgba(16,185,129,0.2);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 20px;
}

.sent-email {
  display: inline-block;
  margin-top: 6px;
  font-size: 15px;
  font-weight: 700;
  color: #111827;
  background: #f3f4f6;
  border-radius: 6px;
  padding: 4px 12px;
}

.info-box {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 18px 20px;
  display: flex;
  flex-direction: column;
  gap: 12px;
  margin-bottom: 24px;
}

.info-row {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
  color: #374151;
}

.info-row svg { color: #9ca3af; flex-shrink: 0; }

/* Success actions */
.success-actions {
  display: flex;
  flex-direction: column;
  gap: 10px;
}

.resend-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  width: 100%;
  padding: 14px 24px;
  background: transparent;
  color: #374151;
  font-family: 'DM Sans', sans-serif;
  font-size: 15px;
  font-weight: 500;
  border: 1.5px solid #e5e7eb;
  border-radius: 10px;
  cursor: pointer;
  transition: all 0.2s;
}

.resend-btn:hover:not(:disabled) { border-color: #9ca3af; color: #111827; }
.resend-btn:disabled { opacity: 0.4; cursor: not-allowed; }

/* Footer */
.card-footer-note {
  margin-top: 28px;
  text-align: center;
  font-size: 12.5px;
  color: #d1d5db;
}

/* ─── Responsive ─── */
@media (max-width: 600px) {
  .forgot-card {
    margin: 16px;
    padding: 32px 24px;
  }

  .card-header h2 { font-size: 26px; }
  .input-wrap input { font-size: 16px; } /* prevent iOS zoom */
}
</style>