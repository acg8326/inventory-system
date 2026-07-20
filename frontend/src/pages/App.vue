<template>
  <div id="app" :class="{ 'auth-layout': isAuthPage }">
    <!-- Expired Trial Overlay (blocks app when trial expired) -->
    <ExpiredTrialOverlay v-if="authStore.isAuthenticated" />
    
    <!-- Navigation Bar (hidden on auth & legal pages) -->
    <nav v-if="!hideNavbar" class="navbar navbar-expand-lg navbar-dark bg-dark">
      <div class="container-fluid px-3 px-lg-4">
        <router-link class="navbar-brand d-flex align-items-center" to="/">
          <img src="@/assets/logo.png" alt="GoSevia" height="50" class="me-2">
        </router-link>
        
        <button 
          class="navbar-toggler" 
          type="button" 
          data-bs-toggle="collapse" 
          data-bs-target="#navbarNav"
        >
          <span class="navbar-toggler-icon"></span>
        </button>
        
        <div class="collapse navbar-collapse" id="navbarNav">
          <ul class="navbar-nav me-auto">
            <li class="nav-item">
              <router-link class="nav-link" to="/" active-class="active">
                <i class="bi bi-speedometer2 me-1"></i>
                Dashboard
              </router-link>
            </li>
            <li class="nav-item">
              <router-link class="nav-link" to="/inventory" active-class="active">
                <i class="bi bi-box-seam me-1"></i>
                {{ orgStore.businessType === 'service' ? 'Services' : orgStore.businessType === 'product' ? 'Products' : 'Inventory' }}
              </router-link>
            </li>
            <li class="nav-item">
              <router-link 
                class="nav-link" 
                :class="{ 'disabled-module': authStore.isAuthenticated && orgStore.settings?.customer_reports_enabled === false }" 
                to="/clients" 
                active-class="active"
              >
                <i class="bi bi-people me-1"></i>
                Clients
                <i v-if="authStore.isAuthenticated && orgStore.settings?.customer_reports_enabled === false" class="bi bi-lock-fill ms-1 lock-icon"></i>
              </router-link>
            </li>
            <li class="nav-item">
              <router-link 
                class="nav-link" 
                :class="{ 'disabled-module': authStore.isAuthenticated && orgStore.settings?.invoices_enabled === false }" 
                to="/invoices" 
                active-class="active"
              >
                <i class="bi bi-receipt-cutoff me-1"></i>
                Invoices
                <i v-if="authStore.isAuthenticated && orgStore.settings?.invoices_enabled === false" class="bi bi-lock-fill ms-1 lock-icon"></i>
              </router-link>
            </li>
            <li v-if="authStore.userRole !== 'staff'" class="nav-item">
              <router-link class="nav-link" to="/reports" active-class="active">
                <i class="bi bi-graph-up me-1"></i>
                Reports
              </router-link>
            </li>
            <li class="nav-item">
              <router-link class="nav-link" to="/settings" active-class="active">
                <i class="bi bi-gear me-1"></i>
                Settings
              </router-link>
            </li>
          </ul>

          <!-- Trial/Payment Notice -->
          <TrialBanner v-if="authStore.isAuthenticated" class="me-3" />

          <!-- Notification Bell -->
          <NotificationBell v-if="authStore.isAuthenticated" class="me-2" />

          <!-- User Menu -->
          <div v-if="authStore.isAuthenticated" class="dropdown">
            <button 
              class="btn btn-outline-light btn-sm dropdown-toggle" 
              type="button" 
              data-bs-toggle="dropdown"
              aria-expanded="false"
            >
              <div class="avatar avatar-sm me-2" :style="{ backgroundColor: avatarColor }">
                {{ userInitials }}
              </div>
              {{ authStore.userName }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
              <li>
                <router-link class="dropdown-item" to="/profile">
                  <i class="bi bi-person me-2"></i>
                  Profile
                </router-link>
              </li>
              <li><hr class="dropdown-divider"></li>
              <li>
                <a class="dropdown-item text-danger" href="#" @click="handleLogout">
                  <i class="bi bi-box-arrow-right me-2"></i>
                  Logout
                </a>
              </li>
            </ul>
          </div>
          
          <!-- Login Button (when not authenticated) -->
          <div v-else>
            <router-link class="btn btn-outline-light btn-sm" to="/login">
              <i class="bi bi-box-arrow-in-right me-1"></i>
              Login
            </router-link>
          </div>
        </div>
      </div>
    </nav>

    <!-- Main Content -->
    <main :class="isAuthPage ? 'auth-content' : hideNavbar ? '' : 'main-content'">
      <!-- Loading Overlay -->
      <LoadingSpinner 
        v-if="isInitializing" 
        overlay 
        size="large" 
        :show-message="true" 
        message="Loading GoSevia..."
      />
      
      <!-- Router View -->
      <router-view v-else />
    </main>

    <!-- AI Assistant (floating chatbot) — authenticated app pages only -->
    <ChatWidget v-if="authStore.isAuthenticated && !hideNavbar" />

    <!-- Global Error Toast -->
    <div class="toast-container position-fixed bottom-0 end-0 p-3">
      <div 
        v-if="globalError" 
        class="toast show" 
        role="alert"
      >
        <div class="toast-header bg-danger text-white">
          <i class="bi bi-exclamation-triangle-fill me-2"></i>
          <strong class="me-auto">Error</strong>
          <button 
            type="button" 
            class="btn-close btn-close-white" 
            @click="clearGlobalError"
          ></button>
        </div>
        <div class="toast-body">
          {{ globalError }}
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, ref } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import { useOrganizationStore } from '../stores/organization.js'
import LoadingSpinner from '../components/common/LoadingSpinner.vue'
import TrialBanner from '../components/common/TrialBanner.vue'
import ExpiredTrialOverlay from '../components/common/ExpiredTrialOverlay.vue'
import NotificationBell from '../components/common/NotificationBell.vue'
import ChatWidget from '../components/common/ChatWidget.vue'
import { getInitials, getAvatarColor } from '../utils/formatters.js'
import { useTheme } from '../composables/useTheme.js'
const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const orgStore = useOrganizationStore()

const isInitializing = ref(true)
const globalError = ref('')
const { isDark, initTheme, toggleTheme } = useTheme()

// Auth pages: no navbar, locked viewport (login, register, etc.)
const AUTH_ROUTES = ['/login', '/register', '/forgot-password', '/reset-password', '/setup-password']
// Legal pages: no navbar, but scrollable
const LEGAL_ROUTES = ['/terms', '/privacy', '/return-refund']

const isAuthPage = computed(() => 
  AUTH_ROUTES.some(path => route.path.startsWith(path))
)
const isLegalPage = computed(() =>
  LEGAL_ROUTES.some(path => route.path.startsWith(path))
)
const hideNavbar = computed(() => isAuthPage.value || isLegalPage.value)

// Computed properties
const userInitials = computed(() => getInitials(authStore.userName))
const avatarColor = computed(() => getAvatarColor(authStore.userName))

// Methods
async function initializeApp() {
  try {
    authStore.initializeAuth()
    if (authStore.isAuthenticated) {
      await orgStore.initializeOrganization()
    }
  } catch (error) {
    console.error('App initialization error:', error)
    globalError.value = 'Failed to initialize application'
  } finally {
    isInitializing.value = false
  }
}

async function handleLogout() {
  try {
    await authStore.logout()
    await new Promise(resolve => setTimeout(resolve, 100))
    router.push('/login')
  } catch (error) {
    console.error('Logout error:', error)
    globalError.value = 'Failed to logout properly'
  }
}

function clearGlobalError() {
  globalError.value = ''
}

onMounted(() => {
  initTheme()
  initializeApp()
})

</script>

<style scoped>
/* ── Auth layout: full screen, no scroll ── */
#app.auth-layout {
  height: 100vh;
  overflow: hidden;
}

.auth-content {
  height: 100vh;
  overflow: hidden;
}

/* ── App layout: normal scrollable content ── */
.navbar-brand {
  font-weight: 800;
  font-size: clamp(20px, 2.2vw, 24px);
  color: #fff !important;
  letter-spacing: 0.2px;
}

.navbar {
  background: var(--gosevia-dark) !important;
  border-bottom: 1px solid var(--border);
  box-shadow: var(--shadow);
}

.nav-link {
  color: rgba(255, 255, 255, 0.8) !important;
  font-weight: 500;
  padding: 0.75rem 1rem;
  border-radius: var(--r-sm);
  margin: 0.125rem 0.25rem;
  transition: all 0.15s ease;
}

.nav-link:hover,
.nav-link.active {
  color: #ffffff !important;
  background-color: rgba(255, 255, 255, 0.1);
  transform: translateY(-1px);
}

.dropdown-menu {
  border: none;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
  padding: 0.5rem;
}

.dropdown-item {
  border-radius: var(--r-sm);
  padding: 0.75rem 1rem;
  font-weight: 500;
  transition: all 0.15s ease;
}

.dropdown-item:hover {
  background-color: var(--gosevia-light);
  transform: translateX(2px);
}

.btn-outline-light {
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: rgba(255, 255, 255, 0.9);
  font-weight: 600;
  border-radius: var(--r-sm);
  transition: all 0.15s ease;
}

.btn-outline-light:hover {
  background-color: rgba(255, 255, 255, 0.1);
  border-color: rgba(255, 255, 255, 0.5);
  color: #fff;
  transform: translateY(-1px);
}

.avatar {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  border-radius: 50%;
  font-weight: 600;
  color: white;
  width: 2rem;
  height: 2rem;
  font-size: 0.875rem;
}

.nav-link.disabled-module {
  opacity: 0.6;
  position: relative;
}

.nav-link .lock-icon {
  font-size: 0.7rem;
  opacity: 0.8;
  color: #ffc107;
}

.toast-container .toast {
  min-width: 300px;
  border-radius: var(--radius);
  box-shadow: var(--shadow);
}

.toast-header {
  border-radius: var(--radius) var(--radius) 0 0;
}

.main-content {
  height: calc(100vh - 76px);
  overflow-y: auto;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
  width: 100%;
  padding: 0;
  margin: 0;
}

@media (max-width: 768px) {
  .main-content {
    padding: 0;
    height: calc(100vh - 60px);
  }
  
  .navbar-brand {
    font-size: 1.25rem;
  }
  
  .nav-link {
    margin: 0.125rem 0;
  }
}
</style>