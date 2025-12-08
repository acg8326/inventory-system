import { defineStore } from 'pinia'
import { ref, computed } from 'vue'
import ApiService from '../services/api.js'

export const useAuthStore = defineStore('auth', () => {
  // State
  const user = ref(null)
  const token = ref(localStorage.getItem('auth_token'))
  const isLoading = ref(false)
  const error = ref(null)

  // Getters
  const isAuthenticated = computed(() => !!token.value && !!user.value)
  const userRole = computed(() => user.value?.role || null)
  const userName = computed(() => user.value?.name || '')
  const userEmail = computed(() => user.value?.email || '')
  const orgId = computed(() => user.value?.org_id || null)

  // Actions
  async function login(credentials) {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.login(credentials)
      
      if (response.access_token) {
        token.value = response.access_token
        user.value = response.user
        
        // Store in localStorage
        localStorage.setItem('auth_token', response.access_token)
        localStorage.setItem('user_data', JSON.stringify(response.user))
        
        return { success: true, data: response }
      } else {
        throw new Error('Invalid response from server')
      }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Login failed'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function register(userData) {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.register(userData)
      
      if (response.access_token) {
        token.value = response.access_token
        user.value = response.user
        
        // Store in localStorage
        localStorage.setItem('auth_token', response.access_token)
        localStorage.setItem('user_data', JSON.stringify(response.user))
        
        return { success: true, data: response }
      } else {
        throw new Error('Invalid response from server')
      }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Registration failed'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function logout() {
    isLoading.value = true
    
    try {
      if (token.value) {
        await ApiService.logout()
      }
    } catch (err) {
      console.error('Logout error:', err)
    } finally {
      // Clear state regardless of API call success
      token.value = null
      user.value = null
      error.value = null
      
      // Clear localStorage
      localStorage.removeItem('auth_token')
      localStorage.removeItem('user_data')
      
      isLoading.value = false
    }
  }

  async function fetchUser() {
    if (!token.value) return { success: false, error: 'No token available' }
    
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.getUser()
      user.value = response.user || response
      
      // Update localStorage
      localStorage.setItem('user_data', JSON.stringify(user.value))
      
      return { success: true, data: user.value }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to fetch user'
      
      // If user fetch fails with auth error, clear everything
      if (err.response?.status === 401) {
        await logout()
      }
      
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  function initializeAuth() {
    // Try to restore user from localStorage
    const storedToken = localStorage.getItem('auth_token')
    const storedUser = localStorage.getItem('user_data')
    
    if (storedToken && storedUser) {
      try {
        token.value = storedToken
        user.value = JSON.parse(storedUser)
        
        // Optionally fetch fresh user data
        fetchUser().catch(console.error)
      } catch (err) {
        console.error('Failed to restore auth state:', err)
        logout()
      }
    }
  }

  async function forgotPassword(email) {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.forgotPassword({ email })
      return { success: true, data: response }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to send reset email'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function updateProfile(profileData) {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.updateProfile(profileData)
      
      if (response.user) {
        user.value = { ...user.value, ...response.user }
        localStorage.setItem('user_data', JSON.stringify(user.value))
      }
      
      return { success: true, data: response }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to update profile'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  async function changePassword(passwordData) {
    isLoading.value = true
    error.value = null
    
    try {
      const response = await ApiService.changePassword(passwordData)
      return { success: true, data: response }
    } catch (err) {
      error.value = err.response?.data?.message || err.message || 'Failed to change password'
      return { success: false, error: error.value }
    } finally {
      isLoading.value = false
    }
  }

  function clearError() {
    error.value = null
  }

  // Initialize auth state when store is created
  initializeAuth()

  return {
    // State
    user,
    token,
    isLoading,
    error,
    
    // Getters
    isAuthenticated,
    userRole,
    userName,
    userEmail,
    orgId,
    
    // Actions
    login,
    register,
    logout,
    fetchUser,
    initializeAuth,
    forgotPassword,
    updateProfile,
    changePassword,
    clearError
  }
})