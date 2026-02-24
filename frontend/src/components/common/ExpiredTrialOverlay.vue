<template>
  <Transition name="fade">
    <div v-if="showOverlay" class="expired-overlay">
      <div class="expired-modal">
        <!-- Header -->
        <div class="modal-header">
          <div class="modal-icon">
            <i class="bi bi-alarm"></i>
          </div>
          <h2>Your free trial has ended</h2>
          <p class="modal-description">
            Choose a plan to continue using GoSevia and keep access to all your data.
          </p>
        </div>

        <!-- Plan Cards -->
        <div class="plan-cards">
          <div 
            class="plan-card" 
            :class="{ selected: selectedPlan === 'basic' }" 
            @click="selectedPlan = 'basic'"
          >
            <div class="plan-radio">
              <div class="radio-dot"></div>
            </div>
            <div class="plan-body">
              <div class="plan-name">Basic</div>
              <div class="plan-price">₱2,499<span class="plan-period">/mo</span></div>
              <ul class="plan-features">
                <li>1 user</li>
                <li>50 invoices/month</li>
                <li>Inventory management</li>
                <li>Client management</li>
                <li>Standard reports</li>
              </ul>
            </div>
          </div>
          
          <div 
            class="plan-card growth" 
            :class="{ selected: selectedPlan === 'growth' }" 
            @click="selectedPlan = 'growth'"
          >
            <div class="plan-badge">Recommended</div>
            <div class="plan-radio">
              <div class="radio-dot"></div>
            </div>
            <div class="plan-body">
              <div class="plan-name">Growth</div>
              <div class="plan-price">₱3,999<span class="plan-period">/mo</span></div>
              <div class="plan-includes">Everything in Basic, plus:</div>
              <ul class="plan-features">
                <li>Up to 5 users</li>
                <li>Unlimited invoices</li>
                <li>Template editor &amp; discounts</li>
                <li>Bulk CSV import</li>
                <li>Enhanced reports &amp; export</li>
                <li>Priority support</li>
              </ul>
            </div>
          </div>
        </div>

        <!-- Action -->
        <button class="subscribe-btn" @click="subscribe" :disabled="subscribing">
          <template v-if="subscribing">
            <span class="spinner-small"></span>
            Processing…
          </template>
          <template v-else>
            Subscribe to {{ selectedPlan === 'basic' ? 'Basic' : 'Growth' }} — ₱{{ selectedPlan === 'basic' ? '2,499' : '3,999' }}/mo
          </template>
        </button>

        <!-- Footer -->
        <div class="modal-footer">
          <div class="footer-row">
            <a href="mailto:support@gosevia.com" class="footer-link">Need help? Contact support</a>
          </div>
          <div class="footer-row">
            <router-link to="/settings" class="footer-link muted">Account settings</router-link>
            <span class="dot">·</span>
            <button class="footer-link muted" @click="logout">Log out</button>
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
          window.location.href = response.data.checkout_url
        } else {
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
  inset: 0;
  background: rgba(0, 0, 0, 0.6);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  backdrop-filter: blur(6px);
  padding: 1rem;
}

.expired-modal {
  background: #ffffff;
  border-radius: 20px;
  padding: 2.5rem;
  max-width: 560px;
  width: 100%;
  box-shadow:
    0 0 0 1px rgba(0, 0, 0, 0.03),
    0 25px 50px -6px rgba(0, 0, 0, 0.2);
  animation: modal-in 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}

@keyframes modal-in {
  from {
    opacity: 0;
    transform: translateY(12px) scale(0.97);
  }
  to {
    opacity: 1;
    transform: translateY(0) scale(1);
  }
}

/* ---- Header ---- */
.modal-header {
  display: flex;
  flex-direction: column;
  align-items: center;
  text-align: center;
  margin-bottom: 1.75rem;
}

.modal-icon {
  width: 64px;
  height: 64px;
  border-radius: 50%;
  background: linear-gradient(135deg, #fef2f2, #fee2e2);
  display: flex;
  align-items: center;
  justify-content: center;
  margin-bottom: 1.25rem;
}

.modal-icon i {
  font-size: 28px;
  color: #ef4444;
}

.expired-modal h2 {
  font-size: 1.5rem;
  font-weight: 700;
  color: #111827;
  margin: 0 0 0.5rem;
  letter-spacing: -0.01em;
}

.modal-description {
  color: #6b7280;
  font-size: 0.938rem;
  margin: 0;
  line-height: 1.5;
  max-width: 380px;
}

/* ---- Plan Cards ---- */
.plan-cards {
  display: flex;
  gap: 0.75rem;
  margin-bottom: 1.5rem;
}

.plan-card {
  flex: 1;
  border: 2px solid #e5e7eb;
  border-radius: 14px;
  padding: 1.25rem;
  cursor: pointer;
  transition: all 0.2s ease;
  position: relative;
  display: flex;
  gap: 0.75rem;
  align-items: flex-start;
}

.plan-card:hover {
  border-color: #c7d2fe;
  background: #fafafe;
}

.plan-card.selected {
  border-color: #4f46e5;
  background: #f5f3ff;
  box-shadow: 0 0 0 1px #4f46e5;
}

.plan-card.growth {
  padding-top: 1.75rem;
}

/* Radio indicator */
.plan-radio {
  width: 20px;
  height: 20px;
  min-width: 20px;
  border: 2px solid #d1d5db;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-top: 2px;
  transition: all 0.2s ease;
}

.plan-card.selected .plan-radio {
  border-color: #4f46e5;
}

.radio-dot {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  background: transparent;
  transition: background 0.2s ease;
}

.plan-card.selected .radio-dot {
  background: #4f46e5;
}

/* Badge */
.plan-badge {
  position: absolute;
  top: -11px;
  left: 50%;
  transform: translateX(-50%);
  background: #4f46e5;
  color: #ffffff;
  font-size: 0.688rem;
  font-weight: 600;
  padding: 3px 10px;
  border-radius: 20px;
  letter-spacing: 0.02em;
  text-transform: uppercase;
  white-space: nowrap;
}

/* Plan body */
.plan-body {
  flex: 1;
  min-width: 0;
}

.plan-name {
  font-size: 0.938rem;
  font-weight: 600;
  color: #111827;
  margin-bottom: 0.25rem;
}

.plan-price {
  font-size: 1.5rem;
  font-weight: 700;
  color: #111827;
  margin-bottom: 0.75rem;
  letter-spacing: -0.02em;
}

.plan-period {
  font-size: 0.813rem;
  font-weight: 400;
  color: #9ca3af;
}

.plan-includes {
  font-size: 0.75rem;
  font-weight: 500;
  color: #6b7280;
  margin-bottom: 0.375rem;
}

.plan-features {
  list-style: none;
  padding: 0;
  margin: 0;
}

.plan-features li {
  font-size: 0.813rem;
  color: #4b5563;
  padding: 2px 0;
  padding-left: 1.25rem;
  position: relative;
  line-height: 1.5;
}

.plan-features li::before {
  content: '';
  position: absolute;
  left: 0;
  top: 7px;
  width: 12px;
  height: 12px;
  background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%2310b981'%3E%3Cpath d='M12.416 3.376a.75.75 0 0 1 .208 1.04l-5 7.5a.75.75 0 0 1-1.154.114l-3-3a.75.75 0 0 1 1.06-1.06l2.353 2.353 4.493-6.74a.75.75 0 0 1 1.04-.207Z'/%3E%3C/svg%3E");
  background-size: contain;
  background-repeat: no-repeat;
}

/* ---- Subscribe Button ---- */
.subscribe-btn {
  width: 100%;
  padding: 0.875rem 1.5rem;
  font-size: 0.938rem;
  font-weight: 600;
  border: none;
  border-radius: 10px;
  background: #4f46e5;
  color: #ffffff;
  cursor: pointer;
  transition: background 0.2s ease;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
  margin-bottom: 1.5rem;
}

.subscribe-btn:hover:not(:disabled) {
  background: #4338ca;
}

.subscribe-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.spinner-small {
  width: 16px;
  height: 16px;
  border: 2px solid rgba(255, 255, 255, 0.3);
  border-top-color: #ffffff;
  border-radius: 50%;
  animation: spin 0.6s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

/* ---- Footer ---- */
.modal-footer {
  border-top: 1px solid #f3f4f6;
  padding-top: 1.25rem;
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 0.625rem;
}

.footer-row {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 0.5rem;
}

.footer-link {
  font-size: 0.813rem;
  color: #4f46e5;
  text-decoration: none;
  background: none;
  border: none;
  cursor: pointer;
  font-family: inherit;
  padding: 0;
  line-height: 1.4;
}

.footer-link:hover {
  text-decoration: underline;
}

.footer-link.muted {
  color: #9ca3af;
}

.footer-link.muted:hover {
  color: #6b7280;
}

.dot {
  color: #d1d5db;
  font-size: 0.75rem;
  line-height: 1;
}

/* ---- Responsive ---- */
@media (max-width: 540px) {
  .expired-modal {
    padding: 1.5rem;
    border-radius: 16px;
  }

  .plan-cards {
    flex-direction: column;
  }

  .plan-card.growth {
    padding-top: 1.75rem;
  }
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
