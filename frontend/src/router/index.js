
import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import { useOrganizationStore } from '../stores/organization.js'
import Login from '../pages/Login.vue'
import Dashboard from '../pages/Dashboard.vue'
import Inventory from '../pages/Inventory.vue'
import Clients from '../pages/Clients.vue'
import Invoices from '../pages/Invoices.vue'
import NewInvoice from '../pages/NewInvoice.vue'
import InvoiceDetail from '../pages/InvoiceDetail.vue'
import Reports from '../pages/Reports.vue'
import Settings from '../pages/Settings.vue'
import Profile from '../pages/Profile.vue'
import ModuleDisabled from '../pages/ModuleDisabled.vue'

const routes = [
  // Authentication routes
  { 
    path: '/login', 
    name: 'Login',
    component: Login,
    meta: { requiresGuest: true }
  },
  {
    path: '/register',
    name: 'Register',
    component: () => import('../pages/Register.vue'),
    meta: { requiresGuest: true }
  },
  {
    path: '/forgot-password',
    name: 'ForgotPassword',
    component: () => import('../pages/ForgotPassword.vue'),
    meta: { requiresGuest: true }
  },
  {
    path: '/reset-password',
    name: 'ResetPassword',
    component: () => import('../pages/ResetPassword.vue'),
    meta: { requiresGuest: true }
  },
  {
    path: '/setup-password',
    name: 'SetupPassword',
    component: () => import('../pages/SetupPassword.vue'),
    meta: { requiresGuest: true }
  },
  
  // Protected routes
  { 
    path: '/', 
    name: 'Dashboard',
    component: Dashboard,
    meta: { requiresAuth: true }
  },
  { 
    path: '/inventory', 
    name: 'Inventory',
    component: Inventory,
    meta: { requiresAuth: true }
  },
  { 
    path: '/clients', 
    name: 'Clients',
    component: Clients,
    meta: { requiresAuth: true, requiresModule: 'customer_reports_enabled' }
  },
  { 
    path: '/invoices', 
    name: 'Invoices',
    component: Invoices,
    meta: { requiresAuth: true, requiresModule: 'invoices_enabled' }
  },
  { 
    path: '/invoices/new', 
    name: 'NewInvoice',
    component: NewInvoice,
    meta: { requiresAuth: true, requiresModule: 'invoices_enabled' }
  },
  { 
    path: '/invoices/:id', 
    name: 'InvoiceDetail',
    component: InvoiceDetail,
    meta: { requiresAuth: true, requiresModule: 'invoices_enabled' }
  },
  { 
    path: '/reports', 
    name: 'Reports',
    component: Reports,
    meta: { requiresAuth: true, requiresAdmin: true }
  },
  { 
    path: '/settings', 
    name: 'Settings',
    component: Settings,
    meta: { requiresAuth: true }
  },
  {
    path: '/profile',
    name: 'Profile',
    component: Profile,
    meta: { requiresAuth: true }
  },
  {
    path: '/module-disabled',
    name: 'ModuleDisabled',
    component: ModuleDisabled,
    meta: { requiresAuth: true }
  },
  
  // Legal / public pages (no auth required)
  {
    path: '/terms',
    name: 'TermsOfService',
    component: () => import('../pages/TermsOfService.vue')
  },
  {
    path: '/privacy',
    name: 'PrivacyPolicy',
    component: () => import('../pages/PrivacyPolicy.vue')
  },
  {
    path: '/return-refund',
    name: 'ReturnRefundPolicy',
    component: () => import('../pages/ReturnRefundPolicy.vue')
  },

  // Catch all route
  {
    path: '/:pathMatch(.*)*',
    redirect: '/'
  }
]

const router = createRouter({ 
  history: createWebHistory(), 
  routes 
})

// Navigation guards
router.beforeEach(async (to, from, next) => {
  const authStore = useAuthStore()
  const orgStore = useOrganizationStore()
  
  // Check if route requires authentication
  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    next('/login')
    return
  }
  
  // Check if route requires guest (unauthenticated user)
  if (to.meta.requiresGuest && authStore.isAuthenticated) {
    next('/')
    return
  }
  
  // Initialize organization data for authenticated users (includes subscription)
  if (authStore.isAuthenticated && !orgStore.organization?.id) {
    await orgStore.initializeOrganization()
  }
  
  // Check if route requires admin role (staff users cannot access)
  if (to.meta.requiresAdmin && authStore.userRole === 'staff') {
    // Redirect staff users to dashboard
    next('/')
    return
  }
  
  // Check for module-specific access (only for authenticated users)
  if (authStore.isAuthenticated && to.meta.requiresModule) {
    // Make sure settings are loaded
    if (!orgStore.settings || Object.keys(orgStore.settings).length === 0) {
      await orgStore.loadSettings()
    }
    
    const moduleName = to.meta.requiresModule
    const moduleEnabled = orgStore.settings?.[moduleName] !== false
    
    if (!moduleEnabled) {
      // Store the disabled module info for display
      sessionStorage.setItem('disabledModule', moduleName)
      next({ path: '/module-disabled', query: { module: moduleName, from: to.path } })
      return
    }
  }
  
  next()
})

export default router
