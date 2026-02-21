<template>
  <Transition name="fade">
    <div v-if="showOverlay" class="expired-overlay">
      <div class="expired-modal">
        <div class="modal-icon">⏰</div>
        <h2>Your Free Trial Has Ended</h2>
        <p class="modal-description">
          Subscribe now to continue using GoSevia and access all your data.
        </p>

        <!-- Plan Cards -->
        <div class="plan-cards">
          <div class="plan-card" :class="{ selected: selectedPlan === 'basic' }" @click="selectedPlan = 'basic'">
            <div class="plan-name">Basic</div>
            <div class="plan-price">₱2,499<span>/mo</span></div>
            <ul class="plan-features">
              <li>1 user</li>
              <li>50 invoices/month</li>
              <li>Standard reports</li>
            </ul>
          </div>
          
          <div class="plan-card highlight" :class="{ selected: selectedPlan === 'growth' }" @click="selectedPlan = 'growth'">
            <div class="plan-badge">Most Popular</div>
            <div class="plan-name">Growth</div>
            <div class="plan-price">₱4,999<span>/mo</span></div>
            <ul class="plan-features">
              <li>Up to 5 users</li>
              <li>Unlimited invoices</li>
              <li>Enhanced reports</li>
              <li>Template editor</li>
            </ul>
          </div>
        </div>

        <!-- Action Buttons -->
        <div class="modal-actions">
          <button class="btn btn-primary btn-lg" @click="subscribe" :disabled="subscribing">
            {{ subscribing ? 'Processing...' : 'Subscribe to ' + selectedPlan.charAt(0).toUpperCase() + selectedPlan.slice(1) }}
          </button>
        </div>

        <!-- Alternative Options -->
        <div class="modal-footer">
          <p class="footer-text">
            Need help? <a href="mailto:support@gosevia.com">Contact support</a>
          </p>
          <div class="footer-links">
            <router-link to="/settings" class="link-muted">View account settings</router-link>
            <span class="separator">•</span>
            <button class="link-muted" @click="logout">Logout</button>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<script>
import { ref, computed } from 'vue'
import { useRouter } from 'vue-router'
import { useOrganizationStore } from '../../stores/organization.js'
import { useAuthStore } from '../../stores/auth.js'
import ApiService from '../../services/api.js'

export default {
  name: 'ExpiredTrialOverlay',
  setup() {
    const router = useRouter()
    const orgStore = useOrganizationStore()
    const authStore = useAuthStore()
    
    const selectedPlan = ref('growth')
    const subscribing = ref(false)

    const showOverlay = computed(() => {
      // Show overlay when subscription is expired
      // But not on settings page (allow user to access account)
      const currentPath = router.currentRoute.value?.path || ''
      const isSettingsPage = currentPath.startsWith('/settings')
      const isProfilePage = currentPath.startsWith('/profile')
      
      return orgStore.isSubscriptionExpired && !isSettingsPage && !isProfilePage
    })

    async function subscribe() {
      subscribing.value = true
      try {
        const response = await ApiService.checkoutSubscription(selectedPlan.value)
        
        if (response.data?.checkout_url) {
          // Redirect to payment page
          window.location.href = response.data.checkout_url
        } else {
          // Payment integration not ready - show instructions
          alert(response.message || 'Please contact support to set up your subscription.')
          router.push('/settings')
        }
      } catch (error) {
        console.error('Subscription error:', error)
        alert('Failed to start subscription. Please try again or contact support.')
      } finally {
        subscribing.value = false
      }
    }

    async function logout() {
      await authStore.logout()
      router.push('/login')
    }

    return {
      showOverlay,
      selectedPlan,
      subscribing,
      subscribe,
      logout,
    }
  }
}
</script>

<style scoped>
.expired-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.85);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  backdrop-filter: blur(4px);
}

.expired-modal {
  background: white;
  border-radius: 16px;
  padding: 40px;
  max-width: 600px;
  width: 90%;
  text-align: center;
  box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
}

.modal-icon {
  font-size: 64px;
  margin-bottom: 16px;
}

.expired-modal h2 {
  font-size: 28px;
  font-weight: 700;
  color: #111827;
  margin: 0 0 12px 0;
}

.modal-description {
  color: #6b7280;
  font-size: 16px;
  margin: 0 0 32px 0;
}

.plan-cards {
  display: flex;
  gap: 16px;
  margin-bottom: 32px;
}

.plan-card {
  flex: 1;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  padding: 20px;
  cursor: pointer;
  transition: all 0.2s ease;
  position: relative;
}

.plan-card:hover {
  border-color: #3b82f6;
}

.plan-card.selected {
  border-color: #3b82f6;
  background: #eff6ff;
}

.plan-card.highlight {
  border-color: #3b82f6;
}

.plan-badge {
  position: absolute;
  top: -10px;
  left: 50%;
  transform: translateX(-50%);
  background: #3b82f6;
  color: white;
  font-size: 11px;
  font-weight: 600;
  padding: 4px 12px;
  border-radius: 20px;
}

.plan-name {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
  margin-bottom: 8px;
}

.plan-price {
  font-size: 28px;
  font-weight: 700;
  color: #111827;
  margin-bottom: 16px;
}

.plan-price span {
  font-size: 14px;
  font-weight: 400;
  color: #6b7280;
}

.plan-features {
  list-style: none;
  padding: 0;
  margin: 0;
  text-align: left;
}

.plan-features li {
  font-size: 13px;
  color: #4b5563;
  padding: 4px 0;
}

.plan-features li::before {
  content: '✓';
  color: #10b981;
  margin-right: 8px;
}

.modal-actions {
  margin-bottom: 24px;
}

.btn-lg {
  padding: 14px 32px;
  font-size: 16px;
  font-weight: 600;
  border-radius: 8px;
  width: 100%;
}

.btn-primary {
  background: #3b82f6;
  color: white;
  border: none;
  cursor: pointer;
  transition: background 0.2s ease;
}

.btn-primary:hover:not(:disabled) {
  background: #2563eb;
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.modal-footer {
  border-top: 1px solid #e5e7eb;
  padding-top: 20px;
}

.footer-text {
  font-size: 14px;
  color: #6b7280;
  margin: 0 0 12px 0;
}

.footer-text a {
  color: #3b82f6;
  text-decoration: none;
}

.footer-text a:hover {
  text-decoration: underline;
}

.footer-links {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
}

.link-muted {
  color: #9ca3af;
  font-size: 13px;
  background: none;
  border: none;
  cursor: pointer;
  text-decoration: none;
}

.link-muted:hover {
  color: #6b7280;
}

.separator {
  color: #d1d5db;
}

/* Transitions */
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.3s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
