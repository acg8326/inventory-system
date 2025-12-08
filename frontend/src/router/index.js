
import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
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
    meta: { requiresAuth: true }
  },
  { 
    path: '/invoices', 
    name: 'Invoices',
    component: Invoices,
    meta: { requiresAuth: true }
  },
  { 
    path: '/invoices/new', 
    name: 'NewInvoice',
    component: NewInvoice,
    meta: { requiresAuth: true }
  },
  { 
    path: '/invoices/:id', 
    name: 'InvoiceDetail',
    component: InvoiceDetail,
    meta: { requiresAuth: true }
  },
  { 
    path: '/reports', 
    name: 'Reports',
    component: Reports,
    meta: { requiresAuth: true }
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
router.beforeEach((to, from, next) => {
  const authStore = useAuthStore()
  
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
  
  next()
})

export default router
