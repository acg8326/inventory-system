<template>
  <div class="login-page">

    <!-- ── Left Panel: Social Proof ── -->
    <div class="left-panel">
      <div class="left-inner">

        <!-- Brand -->
        <div class="brand">
          <span class="brand-name">GoSevia</span>
          <span class="brand-arrow">▶</span>
        </div>

        <!-- Hero Copy -->
        <div class="hero-copy">
          <div class="eyebrow">Trusted by 500+ Filipino businesses</div>
          <h1 class="hero-title">
            The smarter way to run your business.
          </h1>
          <p class="hero-sub">
            Inventory, invoicing, and client management — unified in one clean platform built for Philippine SMEs.
          </p>
        </div>

        <!-- Stats Row -->
        <div class="stats-row">
          <div class="stat">
            <span class="stat-num">500+</span>
            <span class="stat-label">Active businesses</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat">
            <span class="stat-num">₱2.4B+</span>
            <span class="stat-label">Invoices processed</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat">
            <span class="stat-num">99.9%</span>
            <span class="stat-label">Uptime SLA</span>
          </div>
        </div>

        <!-- Testimonials Carousel -->
        <div class="testimonials">
          <div
            v-for="(t, i) in testimonials"
            :key="i"
            class="testimonial-card"
            :class="{ active: activeTestimonial === i, prev: prevTestimonial === i }"
          >
            <div class="stars">
              <span v-for="s in 5" :key="s" class="star">★</span>
            </div>
            <p class="testimonial-text">"{{ t.text }}"</p>
            <div class="testimonial-author">
              <div class="author-avatar">{{ t.initials }}</div>
              <div>
                <div class="author-name">{{ t.name }}</div>
                <div class="author-role">{{ t.role }}</div>
              </div>
            </div>
          </div>

          <!-- Dots -->
          <div class="testimonial-dots">
            <button
              v-for="(_, i) in testimonials"
              :key="i"
              class="dot"
              :class="{ active: activeTestimonial === i }"
              @click="goToTestimonial(i)"
            ></button>
          </div>
        </div>

        <!-- Trust Badges -->
        <div class="trust-badges">
          <div class="badge"><span class="badge-icon">🔒</span> SSL Encrypted</div>
          <div class="badge"><span class="badge-icon">🇵🇭</span> PH-based support</div>
          <div class="badge"><span class="badge-icon">✓</span> VAT-ready invoicing</div>
        </div>

      </div>
    </div>

    <!-- ── Right Panel: Login Form ── -->
    <div class="right-panel">
      <div class="form-container">

        <!-- Mobile brand -->
        <div class="mobile-brand">
          <span class="brand-name">GoSevia</span>
          <span class="brand-arrow">▶</span>
        </div>

        <div class="form-header">
          <h2>Welcome back</h2>
          <p>Sign in to your account to continue</p>
        </div>

        <!-- Error -->
        <div v-if="error" class="alert-error">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
            <path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          {{ error }}
        </div>

        <!-- Form -->
        <form @submit.prevent="handleLogin" novalidate class="login-form">

          <div class="field-group">
            <label for="email">Email address</label>
            <div class="input-wrap" :class="{ 'has-error': errors.email, 'is-focused': focusedField === 'email' }">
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
                @focus="focusedField = 'email'"
                @blur="focusedField = null; validateField('email')"
                @input="clearFieldError('email')"
              />
            </div>
            <span v-if="errors.email" class="field-error">{{ errors.email }}</span>
          </div>

          <div class="field-group">
            <div class="label-row">
              <label for="password">Password</label>
              <router-link to="/forgot-password" class="forgot-link">Forgot password?</router-link>
            </div>
            <div class="input-wrap" :class="{ 'has-error': errors.password, 'is-focused': focusedField === 'password' }">
              <svg class="input-icon" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <rect x="3" y="7" width="10" height="7" rx="1.5" stroke="currentColor" stroke-width="1.3"/>
                <path d="M5 7V5a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
              <input
                id="password"
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                placeholder="Enter your password"
                autocomplete="current-password"
                :disabled="isLoading"
                @focus="focusedField = 'password'"
                @blur="focusedField = null; validateField('password')"
                @input="clearFieldError('password')"
              />
              <button type="button" class="eye-btn" @click="showPassword = !showPassword" tabindex="-1">
                <svg v-if="!showPassword" width="16" height="16" viewBox="0 0 16 16" fill="none">
                  <path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.3"/>
                  <circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.3"/>
                </svg>
                <svg v-else width="16" height="16" viewBox="0 0 16 16" fill="none">
                  <path d="M2 2l12 12M6.5 6.6A2 2 0 0010 10M4 4.3C2.4 5.4 1 8 1 8s2.5 5 7 5a7 7 0 003.7-1.1M7 3.1A7 7 0 0115 8s-.8 1.7-2 3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                </svg>
              </button>
            </div>
            <span v-if="errors.password" class="field-error">{{ errors.password }}</span>
          </div>

          <div class="remember-row">
            <label class="checkbox-label">
              <input v-model="form.remember" type="checkbox" :disabled="isLoading" />
              <span class="checkbox-custom"></span>
              Keep me signed in
            </label>
          </div>

          <button type="submit" class="submit-btn" :disabled="isLoading || !isFormValid">
            <span v-if="isLoading" class="btn-spinner"></span>
            <span>{{ isLoading ? 'Signing in...' : 'Sign In' }}</span>
            <svg v-if="!isLoading" width="16" height="16" viewBox="0 0 16 16" fill="none">
              <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </button>

        </form>

        <div class="register-hint">
          Don't have an account?
          <router-link to="/register" class="register-link">Start your free trial</router-link>
        </div>

        <!-- Security note -->
        <div class="security-note">
          <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
            <path d="M6 1L2 2.5v4C2 9 4 10.8 6 11.5c2-0.7 4-2.5 4-5v-4L6 1z" stroke="currentColor" stroke-width="1.2"/>
          </svg>
          Protected by 256-bit SSL encryption
        </div>

      </div>
    </div>

  </div>
</template>

<script>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import { loginSchema, validateField as validateFieldUtil } from '../utils/validators.js'

export default {
  name: 'Login',
  setup() {
    const router = useRouter()
    const route = useRoute()
    const authStore = useAuthStore()

    const form = ref({ email: '', password: '', remember: false })
    const errors = ref({})
    const error = ref('')
    const isLoading = ref(false)
    const showPassword = ref(false)
    const focusedField = ref(null)

    const activeTestimonial = ref(0)
    const prevTestimonial = ref(null)
    let testimonialTimer = null

    const testimonials = [
      {
        text: "GoSevia replaced three different tools we were using. Now everything is in one place and our team saves hours every week.",
        name: "Maria Santos",
        role: "Owner, Santos Merchandise · Quezon City",
        initials: "MS"
      },
      {
        text: "The invoicing alone is worth it. Our clients get professional-looking invoices and we always know what's paid or overdue.",
        name: "Carlo Reyes",
        role: "Founder, CR Auto Parts · Cebu City",
        initials: "CR"
      },
      {
        text: "Setup took 30 minutes. No IT person needed. The support team is incredibly responsive — they actually pick up.",
        name: "Ana Flores",
        role: "Manager, Flores General Store · Davao",
        initials: "AF"
      }
    ]

    function goToTestimonial(i) {
      prevTestimonial.value = activeTestimonial.value
      activeTestimonial.value = i
      resetTimer()
    }

    function nextTestimonial() {
      prevTestimonial.value = activeTestimonial.value
      activeTestimonial.value = (activeTestimonial.value + 1) % testimonials.length
    }

    function resetTimer() {
      clearInterval(testimonialTimer)
      testimonialTimer = setInterval(nextTestimonial, 5000)
    }

    const isFormValid = computed(() =>
      form.value.email && form.value.password && Object.keys(errors.value).length === 0
    )

    function validateField(field) {
      const validation = validateFieldUtil(loginSchema, field, form.value[field])
      if (validation.valid) delete errors.value[field]
      else errors.value[field] = validation.error
    }

    function clearFieldError(field) {
      if (errors.value[field]) delete errors.value[field]
    }

    async function handleLogin() {
      error.value = ''
      errors.value = {}
      try {
        await loginSchema.validate(form.value, { abortEarly: false })
      } catch (ve) {
        ve.inner.forEach(e => { errors.value[e.path] = e.message })
        return
      }
      isLoading.value = true
      try {
        const result = await authStore.login({ email: form.value.email, password: form.value.password })
        if (result.success) {
          if (form.value.remember) localStorage.setItem('remember_email', form.value.email)
          else localStorage.removeItem('remember_email')
          await router.push(route.query.redirect || '/')
        } else {
          error.value = result.error
        }
      } catch (err) {
        error.value = 'An unexpected error occurred. Please try again.'
      } finally {
        isLoading.value = false
      }
    }

    onMounted(() => {
      const saved = localStorage.getItem('remember_email')
      if (saved) { form.value.email = saved; form.value.remember = true }
      document.getElementById('email')?.focus()
      testimonialTimer = setInterval(nextTestimonial, 5000)
    })

    onUnmounted(() => clearInterval(testimonialTimer))

    return {
      form, errors, error, isLoading, showPassword, focusedField,
      testimonials, activeTestimonial, prevTestimonial,
      isFormValid, validateField, clearFieldError, handleLogin, goToTestimonial
    }
  }
}
</script>

<style scoped>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap');

/* ─── Reset & Root ─── */
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

.login-page {
  display: grid;
  grid-template-columns: 1fr 1fr;
  height: 100vh;
  overflow: hidden;
  font-family: 'DM Sans', sans-serif;
}

/* ─── LEFT PANEL ─── */
.left-panel {
  background: #0e1117;
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: stretch;
}

/* Subtle grid texture */
.left-panel::before {
  content: '';
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
  background-size: 48px 48px;
  pointer-events: none;
}

/* Warm accent glow */
.left-panel::after {
  content: '';
  position: absolute;
  top: -120px;
  left: -80px;
  width: 420px;
  height: 420px;
  background: radial-gradient(circle, rgba(232, 103, 74, 0.18) 0%, transparent 70%);
  pointer-events: none;
}

.left-inner {
  position: relative;
  z-index: 1;
  padding: 32px 48px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  gap: 0;
  width: 100%;
  height: 100%;
  overflow: hidden;
}

/* Brand */
.brand {
  display: flex;
  align-items: center;
  gap: 6px;
}

.brand-name {
  font-family: 'Playfair Display', serif;
  font-size: 22px;
  font-weight: 700;
  color: #fff;
  letter-spacing: -0.3px;
}

.brand-arrow {
  color: #e8674a;
  font-size: 13px;
  margin-top: 2px;
}

/* Hero copy */
.eyebrow {
  font-size: 11px;
  font-weight: 600;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: #e8674a;
  margin-bottom: 10px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.eyebrow::before {
  content: '';
  display: inline-block;
  width: 20px;
  height: 1.5px;
  background: #e8674a;
}

.hero-title {
  font-family: 'Playfair Display', serif;
  font-size: 36px;
  font-weight: 700;
  color: #fff;
  line-height: 1.18;
  letter-spacing: -0.5px;
  margin-bottom: 10px;
}

.hero-sub {
  font-size: 14px;
  color: #b0b7c3;
  line-height: 1.6;
  font-weight: 400;
}

/* Stats */
.stats-row {
  display: flex;
  align-items: center;
  gap: 20px;
  padding: 14px 0;
  border-top: 1px solid rgba(255,255,255,0.07);
  border-bottom: 1px solid rgba(255,255,255,0.07);
}

.stat {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.stat-num {
  font-family: 'Playfair Display', serif;
  font-size: 22px;
  font-weight: 700;
  color: #fff;
  letter-spacing: -0.5px;
}

.stat-label {
  font-size: 12px;
  color: #9ca3af;
  font-weight: 400;
}

.stat-divider {
  width: 1px;
  height: 32px;
  background: rgba(255,255,255,0.1);
}

/* Testimonials */
.testimonials {
  position: relative;
  height: 160px;
  display: flex;
  flex-direction: column;
  gap: 16px;
}

.testimonial-card {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  background: rgba(255, 255, 255, 0.04);
  border: 1px solid rgba(255, 255, 255, 0.08);
  border-radius: 14px;
  padding: 18px 20px;
  opacity: 0;
  transform: translateY(12px);
  transition: opacity 0.5s ease, transform 0.5s ease;
  pointer-events: none;
  backdrop-filter: blur(8px);
}

.testimonial-card.active {
  opacity: 1;
  transform: translateY(0);
  pointer-events: auto;
  position: absolute;
  width: 100%;
}

.testimonial-card.prev {
  opacity: 0;
  transform: translateY(-8px);
  position: absolute;
}

.stars {
  display: flex;
  gap: 2px;
  margin-bottom: 10px;
}

.star {
  color: #f59e0b;
  font-size: 13px;
}

.testimonial-text {
  font-size: 14px;
  color: #e5e7eb;
  line-height: 1.65;
  font-style: italic;
  margin-bottom: 14px;
  font-weight: 400;
}

.testimonial-author {
  display: flex;
  align-items: center;
  gap: 12px;
}

.author-avatar {
  width: 36px;
  height: 36px;
  border-radius: 50%;
  background: linear-gradient(135deg, #e8674a, #c0392b);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 12px;
  font-weight: 700;
  color: #fff;
  flex-shrink: 0;
}

.author-name {
  font-size: 15px;
  font-weight: 600;
  color: #f3f4f6;
}

.author-role {
  font-size: 13px;
  color: #9ca3af;
  margin-top: 2px;
}

.testimonial-dots {
  display: flex;
  gap: 6px;
  margin-top: 12px;
}

.dot {
  width: 6px;
  height: 6px;
  border-radius: 50%;
  background: rgba(255,255,255,0.2);
  border: none;
  cursor: pointer;
  padding: 0;
  transition: all 0.3s;
}

.dot.active {
  width: 20px;
  border-radius: 3px;
  background: #e8674a;
}

/* Trust badges */
.trust-badges {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  padding-bottom: 4px;
}

.badge {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 11.5px;
  color: #6b7280;
  background: rgba(255,255,255,0.04);
  border: 1px solid rgba(255,255,255,0.07);
  border-radius: 20px;
  padding: 5px 12px;
  font-weight: 500;
}

.badge-icon { font-size: 12px; }

/* ─── RIGHT PANEL ─── */
.right-panel {
  background: #fafafa;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 32px 48px;
  height: 100vh;
  overflow: hidden;
}

.form-container {
  width: 100%;
  max-width: 600px;
  animation: slideUp 0.4s ease both;
}

@keyframes slideUp {
  from { opacity: 0; transform: translateY(16px); }
  to   { opacity: 1; transform: translateY(0); }
}

/* Mobile brand (hidden on desktop) */
.mobile-brand {
  display: none;
  align-items: center;
  gap: 6px;
  margin-bottom: 32px;
}

.form-header {
  margin-bottom: 24px;
}

.form-header h2 {
  font-family: 'Playfair Display', serif;
  font-size: 38px;
  font-weight: 700;
  color: #111827;
  letter-spacing: -0.8px;
  margin-bottom: 8px;
}

.form-header p {
  font-size: 16px;
  color: #6b7280;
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
.login-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.field-group {
  display: flex;
  flex-direction: column;
  gap: 7px;
}

.field-group label {
  font-size: 15px;
  font-weight: 600;
  color: #374151;
  letter-spacing: 0.01em;
}

.label-row {
  display: flex;
  justify-content: space-between;
  align-items: center;
}

.forgot-link {
  font-size: 14px;
  color: #e8674a;
  text-decoration: none;
  font-weight: 500;
  transition: color 0.2s;
}

.forgot-link:hover { color: #c0392b; }

/* Input wrapper */
.input-wrap {
  position: relative;
  display: flex;
  align-items: center;
  background: #fff;
  border: 1.5px solid #e5e7eb;
  border-radius: 10px;
  transition: border-color 0.2s, box-shadow 0.2s;
  overflow: hidden;
}

.input-wrap.is-focused {
  border-color: #e8674a;
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.1);
}

.input-wrap.has-error {
  border-color: #ef4444;
  box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.08);
}

.input-icon {
  position: absolute;
  left: 14px;
  color: #9ca3af;
  pointer-events: none;
  flex-shrink: 0;
}

.input-wrap input {
  width: 100%;
  padding: 15px 44px 15px 44px;
  font-size: 15.5px;
  font-family: 'DM Sans', sans-serif;
  color: #111827;
  background: transparent;
  border: none;
  outline: none;
}

.input-wrap input::placeholder { color: #c4c9d4; }

.input-wrap input:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.eye-btn {
  position: absolute;
  right: 12px;
  background: none;
  border: none;
  cursor: pointer;
  color: #9ca3af;
  padding: 4px;
  display: flex;
  align-items: center;
  transition: color 0.2s;
}

.eye-btn:hover { color: #374151; }

.field-error {
  font-size: 12px;
  color: #ef4444;
  display: flex;
  align-items: center;
  gap: 4px;
}

/* Remember me */
.remember-row { margin: -4px 0; }

.checkbox-label {
  display: flex;
  align-items: center;
  gap: 9px;
  font-size: 15px;
  color: #4b5563;
  cursor: pointer;
  user-select: none;
}

.checkbox-label input[type="checkbox"] {
  display: none;
}

.checkbox-custom {
  width: 17px;
  height: 17px;
  border: 1.5px solid #d1d5db;
  border-radius: 4px;
  background: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  flex-shrink: 0;
  transition: all 0.2s;
}

.checkbox-label input:checked + .checkbox-custom {
  background: #e8674a;
  border-color: #e8674a;
}

.checkbox-label input:checked + .checkbox-custom::after {
  content: '✓';
  font-size: 10px;
  color: white;
  font-weight: 700;
}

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
  transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
  letter-spacing: 0.01em;
  margin-top: 4px;
}

.submit-btn:hover:not(:disabled) {
  background: #1f2937;
  transform: translateY(-1px);
  box-shadow: 0 6px 20px rgba(17, 24, 39, 0.25);
}

.submit-btn:active:not(:disabled) {
  transform: translateY(0);
}

.submit-btn:disabled {
  opacity: 0.5;
  cursor: not-allowed;
}

.btn-spinner {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff;
  border-radius: 50%;
  animation: spin 0.7s linear infinite;
  flex-shrink: 0;
}

@keyframes spin { to { transform: rotate(360deg); } }

/* Register hint */
.register-hint {
  margin-top: 16px;
  text-align: center;
  font-size: 15px;
  color: #6b7280;
}

.register-link {
  color: #e8674a;
  font-weight: 600;
  text-decoration: none;
  margin-left: 4px;
  transition: color 0.2s;
}

.register-link:hover { color: #c0392b; }

/* Security note */
.security-note {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  margin-top: 12px;
  font-size: 13px;
  color: #9ca3af;
}

/* ─── RESPONSIVE ─── */

/* Large desktop: keep proportions but don't let left panel get too wide */
@media (min-width: 1400px) {
  .login-page {
    grid-template-columns: 1.1fr 0.9fr;
  }
  .hero-title { font-size: 48px; }
  .left-inner { padding: 56px 64px; }
}

/* Tablet landscape (1024px–1200px): tighten left panel */
@media (max-width: 1200px) {
  .left-inner {
    padding: 40px 36px;
    gap: 28px;
  }
  .hero-title { font-size: 36px; }
  .hero-sub { font-size: 15px; }
  .stat-num { font-size: 24px; }
  .stat-label { font-size: 11px; }
  .stats-row { gap: 16px; }
  .testimonial-text { font-size: 15px; }
  .trust-badges { gap: 8px; }
  .badge { font-size: 11px; padding: 4px 10px; }
}

/* Tablet portrait (900px–1024px): further compact */
@media (max-width: 1024px) {
  .login-page {
    grid-template-columns: 1fr 1fr;
  }
  .left-inner {
    padding: 32px 28px;
    gap: 22px;
  }
  .hero-title { font-size: 30px; }
  .hero-sub { font-size: 14px; }
  .eyebrow { font-size: 10px; }
  .stat-num { font-size: 20px; }
  .stats-row { gap: 12px; padding: 16px 0; }
  .stat-divider { height: 24px; }
  .testimonial-card { padding: 18px; }
  .testimonial-text { font-size: 14px; }
  .author-name { font-size: 13px; }
  .author-role { font-size: 11px; }
  .stars { margin-bottom: 10px; }
  .trust-badges { flex-direction: column; gap: 6px; }
  .badge { font-size: 11px; }
  /* Right panel: reduce padding */
  .right-panel { padding: 32px 24px; }
  .form-header h2 { font-size: 30px; }
}

/* Mobile (<900px): hide left panel entirely */
@media (max-width: 900px) {
  .login-page {
    grid-template-columns: 1fr;
  }

  .left-panel { display: none; }

  .right-panel {
    height: 100vh;
    overflow-y: auto;
    padding: 40px 24px;
    background: #fff;
  }

  .mobile-brand {
    display: flex;
  }

  .mobile-brand .brand-name {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    font-weight: 700;
    color: #111827;
  }

  .mobile-brand .brand-arrow {
    color: #e8674a;
    font-size: 13px;
  }

  .form-container {
    max-width: 100%;
  }

  .form-header h2 { font-size: 30px; }
  .form-header p { font-size: 14px; }
}

/* Small mobile (<480px) */
@media (max-width: 480px) {
  .right-panel { padding: 32px 20px; }
  .form-header h2 { font-size: 26px; }
  .input-wrap input { font-size: 16px; } /* Prevent iOS zoom */
  .submit-btn { font-size: 15px; padding: 14px 20px; }
  .register-hint { font-size: 14px; }
}
</style>