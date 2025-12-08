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
        <h1>Streamline Your Business Operations</h1>
        <p class="subtitle">
          Powerful inventory management, client tracking, and invoicing - all in one platform designed for modern businesses.
        </p>
        
        <div class="sample card">
          <div class="sample-title">Revenue Growth</div>
          <div class="mini-chart">
            <svg viewBox="0 0 400 120">
              <rect x="20" y="80" width="15" height="30" rx="2"></rect>
              <rect x="45" y="60" width="15" height="50" rx="2"></rect>
              <rect x="70" y="40" width="15" height="70" rx="2"></rect>
              <rect x="95" y="30" width="15" height="80" rx="2"></rect>
              <rect x="120" y="20" width="15" height="90" rx="2"></rect>
              <rect x="145" y="25" width="15" height="85" rx="2"></rect>
              <rect x="170" y="15" width="15" height="95" rx="2"></rect>
              <rect x="195" y="10" width="15" height="100" rx="2"></rect>
            </svg>
          </div>
        </div>
      </div>
    </div>

    <!-- Authentication Section -->
    <div class="auth">
      <div class="auth-card card">
        <h2 class="auth-title">Welcome Back</h2>
        <p class="subtitle" style="color: var(--muted); margin-bottom: var(--space);">
          Sign in to your account to continue
        </p>

        <!-- Error Alert -->
        <div v-if="error" class="alert error">
          <div class="alert-icon">
            <i class="bi bi-exclamation-triangle-fill"></i>
          </div>
          {{ error }}
        </div>

        <!-- Login Form -->
        <form @submit.prevent="handleLogin" class="form" novalidate>
          <!-- Email Field -->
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

          <!-- Password Field -->
          <div class="field">
            <div class="label-row">
              <label for="password">Password</label>
              <router-link to="/forgot-password" class="link subtle">
                Forgot password?
              </router-link>
            </div>
            <input
              id="password"
              v-model="form.password"
              type="password"
              placeholder="Enter your password"
              autocomplete="current-password"
              :disabled="isLoading"
              @blur="validateField('password')"
              @input="clearFieldError('password')"
            />
            <div v-if="errors.password" class="error-message">
              {{ errors.password }}
            </div>
          </div>

          <!-- Remember Me -->
          <div class="row between align-center">
            <label class="checkbox">
              <input
                id="remember"
                v-model="form.remember"
                type="checkbox"
                :disabled="isLoading"
              />
              Remember me
            </label>
          </div>

          <!-- Login Button -->
          <button
            type="submit"
            class="btn primary"
            style="width: 100%"
            :disabled="isLoading || !isFormValid"
          >
            <span v-if="isLoading" class="spinner-border spinner-border-sm me-2"></span>
            <i v-else class="bi bi-box-arrow-in-right"></i>
            {{ isLoading ? 'Signing In...' : 'Sign In' }}
          </button>

          <!-- Register Link -->
          <div class="hint">
            Don't have an account? 
            <router-link to="/register" class="link">
              Create one here
            </router-link>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import AlertMessage from '../components/common/AlertMessage.vue'
import { loginSchema, validateField as validateFieldUtil } from '../utils/validators.js'

export default {
  name: 'Login',
  components: {
    AlertMessage
  },
  setup() {
    const router = useRouter()
    const route = useRoute()
    const authStore = useAuthStore()
    
    // Form state
    const form = ref({
      email: '',
      password: '',
      remember: false
    })
    
    const errors = ref({})
    const error = ref('')
    const isLoading = ref(false)
    const showPassword = ref(false)
    
    // Computed
    const currentYear = computed(() => new Date().getFullYear())
    
    const isFormValid = computed(() => {
      return form.value.email && 
             form.value.password && 
             Object.keys(errors.value).length === 0
    })
    
    // Methods
    function validateField(field) {
      const validation = validateFieldUtil(loginSchema, field, form.value[field])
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
    
    async function handleLogin() {
      // Clear previous errors
      clearError()
      errors.value = {}
      
      // Validate form
      try {
        await loginSchema.validate(form.value, { abortEarly: false })
      } catch (validationError) {
        validationError.inner.forEach(err => {
          errors.value[err.path] = err.message
        })
        return
      }
      
      // Attempt login
      isLoading.value = true
      
      try {
        const result = await authStore.login({
          email: form.value.email,
          password: form.value.password
        })
        
        if (result.success) {
          // Handle remember me
          if (form.value.remember) {
            localStorage.setItem('remember_email', form.value.email)
          } else {
            localStorage.removeItem('remember_email')
          }
          
          // Redirect to intended page or dashboard
          const redirectTo = route.query.redirect || '/'
          await router.push(redirectTo)
        } else {
          error.value = result.error
        }
      } catch (err) {
        error.value = 'An unexpected error occurred. Please try again.'
        console.error('Login error:', err)
      } finally {
        isLoading.value = false
      }
    }
    
    // Lifecycle
    onMounted(() => {
      // Auto-fill email if remembered
      const rememberedEmail = localStorage.getItem('remember_email')
      if (rememberedEmail) {
        form.value.email = rememberedEmail
        form.value.remember = true
      }
      
      // Focus email field
      document.getElementById('email')?.focus()
    })
    
    return {
      form,
      errors,
      error,
      isLoading,
      showPassword,
      currentYear,
      isFormValid,
      validateField,
      clearFieldError,
      clearError,
      handleLogin
    }
  }
}
</script>

<style scoped>
.error-message {
  color: var(--alert-bg);
  font-size: 14px;
  margin-top: 4px;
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
}
</style>