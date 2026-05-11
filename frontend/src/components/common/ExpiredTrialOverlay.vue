<template>
  <Transition name="overlay">
    <div v-if="showOverlay" class="trial-overlay">
      <div class="trial-modal">
        <!-- Decorative gradient blobs -->
        <div class="modal-bg-glow glow-1"></div>
        <div class="modal-bg-glow glow-2"></div>

        <div class="modal-content">
          <!-- Status chip -->
          <div class="status-chip" :class="{ 'status-pending': isPending, 'status-cancelled': isCancelled, 'status-expired-paid': isExpiredFromPaid }">
            <span class="status-dot"></span>
            {{ isPending ? 'Payment required' : isCancelled ? 'Subscription ended' : isExpiredFromPaid ? 'Subscription expired' : 'Trial expired' }}
          </div>

          <h2 class="modal-title">{{ isPending ? 'Complete your payment' : isCancelled ? 'Resubscribe to continue' : isExpiredFromPaid ? 'Renew your subscription' : 'Upgrade to keep going' }}</h2>
          <p class="modal-subtitle">
            {{ isPending
              ? 'Your account is ready! Pick a plan and complete payment to start using GoSevia.'
              : isCancelled
                ? 'Your subscription has ended. Pick a plan to reactivate your account and access all your data.'
                : isExpiredFromPaid
                  ? 'Your subscription has expired. Renew now to regain full access and keep all your data.'
                  : 'Your 14-day free trial has ended. Pick a plan to unlock GoSevia and keep all your data.'
            }}
          </p>

          <!-- Plan Cards -->
          <div class="plans">
            <!-- Basic -->
            <label class="plan" :class="{ active: selectedPlan === 'basic' }">
              <input type="radio" v-model="selectedPlan" value="basic" class="sr-only" />
              <div class="plan-radio"><div class="plan-radio-dot"></div></div>
              <div class="plan-body">
                <div class="plan-top">
                  <span class="plan-name">Basic</span>
                  <span class="plan-price">₱{{ formatPrice(planPrices.basic) }}<span class="plan-mo">/mo</span></span>
                </div>
                <p class="plan-desc">Core tools for small businesses</p>
              </div>
            </label>

            <!-- Growth -->
            <label class="plan recommended" :class="{ active: selectedPlan === 'growth' }">
              <input type="radio" v-model="selectedPlan" value="growth" class="sr-only" />
              <span class="plan-tag">Recommended</span>
              <div class="plan-radio"><div class="plan-radio-dot"></div></div>
              <div class="plan-body">
                <div class="plan-top">
                  <span class="plan-name">Growth</span>
                  <span class="plan-price">₱{{ formatPrice(planPrices.growth) }}<span class="plan-mo">/mo</span></span>
                </div>
                <p class="plan-desc">Everything in Basic + advanced features</p>
              </div>
            </label>
          </div>

          <!-- Feature Details -->
          <div class="feature-panel">
            <div class="feature-header">
              <span class="feature-header-icon">✦</span>
              What's included in {{ selectedPlan === 'growth' ? 'Growth' : 'Basic' }}
            </div>

            <!-- Basic features (always shown) -->
            <div class="feature-grid">
              <div class="feature-item">
                <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z"/></svg>
                <div>
                  <span class="fi-label">{{ selectedPlan === 'growth' ? 'Up to 5 users' : '1 user' }}</span>
                  <span class="fi-sub">{{ selectedPlan === 'growth' ? 'Admin & Staff roles' : 'Single account' }}</span>
                </div>
              </div>
              <div class="feature-item">
                <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4 4a2 2 0 012-2h4.586A2 2 0 0112 2.586L15.414 6A2 2 0 0116 7.414V16a2 2 0 01-2 2H6a2 2 0 01-2-2V4z" clip-rule="evenodd"/></svg>
                <div>
                  <span class="fi-label">{{ selectedPlan === 'growth' ? 'Unlimited invoices' : '50 invoices/month' }}</span>
                  <span class="fi-sub">Create, send, edit, finalize & print</span>
                </div>
              </div>
              <div class="feature-item">
                <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 2a4 4 0 00-4 4v1H5a1 1 0 00-.994.89l-1 9A1 1 0 004 18h12a1 1 0 00.994-1.11l-1-9A1 1 0 0015 7h-1V6a4 4 0 00-4-4zm2 5V6a2 2 0 10-4 0v1h4zm-6 3a1 1 0 112 0 1 1 0 01-2 0zm7-1a1 1 0 100 2 1 1 0 000-2z" clip-rule="evenodd"/></svg>
                <div>
                  <span class="fi-label">Inventory management</span>
                  <span class="fi-sub">Custom low-stock thresholds</span>
                </div>
              </div>
              <div class="feature-item">
                <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path d="M13 6a3 3 0 11-6 0 3 3 0 016 0zM18 8a2 2 0 11-4 0 2 2 0 014 0zM14 15a4 4 0 00-8 0v3h8v-3zM6 8a2 2 0 11-4 0 2 2 0 014 0zM16 18v-3a5.972 5.972 0 00-.75-2.906A3.005 3.005 0 0119 15v3h-3zM4.75 12.094A5.973 5.973 0 004 15v3H1v-3a3 3 0 013.75-2.906z"/></svg>
                <div>
                  <span class="fi-label">Client management</span>
                  <span class="fi-sub">Organize and track clients</span>
                </div>
              </div>
              <div class="feature-item">
                <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path d="M2.003 5.884L10 9.882l7.997-3.998A2 2 0 0016 4H4a2 2 0 00-1.997 1.884z"/><path d="M18 8.118l-8 4-8-4V14a2 2 0 002 2h12a2 2 0 002-2V8.118z"/></svg>
                <div>
                  <span class="fi-label">Email alerts</span>
                  <span class="fi-sub">Low stock & invoice status{{ selectedPlan === 'growth' ? ' + due date reminders' : '' }}</span>
                </div>
              </div>
              <div class="feature-item">
                <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 3a1 1 0 000 2v8a2 2 0 002 2h2.586l-1.293 1.293a1 1 0 101.414 1.414L10 15.414l2.293 2.293a1 1 0 001.414-1.414L12.414 15H15a2 2 0 002-2V5a1 1 0 100-2H3zm11 4a1 1 0 10-2 0v4a1 1 0 102 0V7zm-3 1a1 1 0 10-2 0v3a1 1 0 102 0V8zM8 9a1 1 0 00-2 0v2a1 1 0 102 0V9z" clip-rule="evenodd"/></svg>
                <div>
                  <span class="fi-label">{{ selectedPlan === 'growth' ? 'Enhanced reports + CSV export' : 'Standard reports' }}</span>
                  <span class="fi-sub">{{ selectedPlan === 'growth' ? 'Sales, revenue, inventory, clients & more' : 'Low stock, top sales & top clients' }}</span>
                </div>
              </div>
            </div>

            <!-- Growth-only extras -->
            <Transition name="slide">
              <div v-if="selectedPlan === 'growth'" class="growth-extras">
                <div class="extras-divider">
                  <span>Growth-only features</span>
                </div>
                <div class="feature-grid">
                  <div class="feature-item growth-feature">
                    <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M6 2a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V7.414A2 2 0 0015.414 6L12 2.586A2 2 0 0010.586 2H6zm5 6a1 1 0 10-2 0v2H7a1 1 0 100 2h2v2a1 1 0 102 0v-2h2a1 1 0 100-2h-2V8z" clip-rule="evenodd"/></svg>
                    <div>
                      <span class="fi-label">Invoice template editor</span>
                      <span class="fi-sub">Customizable Template A/B</span>
                    </div>
                  </div>
                  <div class="feature-item growth-feature">
                    <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path d="M8.433 7.418c.155-.103.346-.196.567-.267v1.698a2.305 2.305 0 01-.567-.267C8.07 8.34 8 8.114 8 8c0-.114.07-.34.433-.582zM11 12.849v-1.698c.22.071.412.164.567.267.364.243.433.468.433.582 0 .114-.07.34-.433.582a2.305 2.305 0 01-.567.267z"/><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-13a1 1 0 10-2 0v.092a4.535 4.535 0 00-1.676.662C6.602 6.234 6 7.009 6 8c0 .99.602 1.765 1.324 2.246.48.32 1.054.545 1.676.662v1.941c-.391-.127-.68-.317-.843-.504a1 1 0 10-1.51 1.31c.562.649 1.413 1.076 2.353 1.253V15a1 1 0 102 0v-.092a4.535 4.535 0 001.676-.662C13.398 13.766 14 12.991 14 12c0-.99-.602-1.765-1.324-2.246A4.535 4.535 0 0011 9.092V7.151c.391.127.68.317.843.504a1 1 0 101.511-1.31c-.563-.649-1.413-1.076-2.354-1.253V5z" clip-rule="evenodd"/></svg>
                    <div>
                      <span class="fi-label">Manual price & discounts</span>
                      <span class="fi-sub">Edit prices & add discounts per line</span>
                    </div>
                  </div>
                  <div class="feature-item growth-feature">
                    <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M3 17a1 1 0 011-1h12a1 1 0 110 2H4a1 1 0 01-1-1zM6.293 6.707a1 1 0 010-1.414l3-3a1 1 0 011.414 0l3 3a1 1 0 01-1.414 1.414L11 5.414V13a1 1 0 11-2 0V5.414L7.707 6.707a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
                    <div>
                      <span class="fi-label">Bulk import & CSV upload</span>
                      <span class="fi-sub">Products & clients with mapping</span>
                    </div>
                  </div>
                  <div class="feature-item growth-feature">
                    <svg class="fi-icon" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-2 0c0 .993-.241 1.929-.668 2.754l-1.524-1.525a3.997 3.997 0 00.078-2.183l1.562-1.562C15.802 8.249 16 9.1 16 10zm-5.165 3.913l1.58 1.58A5.98 5.98 0 0110 16a5.976 5.976 0 01-2.516-.552l1.562-1.562a4.006 4.006 0 001.789.027zm-4.677-2.796a4.002 4.002 0 01-.078-2.183L6.642 7.37a4.003 4.003 0 00-.027 1.789l-1.457 1.958zM10 4c.993 0 1.929.241 2.754.668l-1.524 1.525a3.997 3.997 0 00-2.183-.078L7.485 4.553A5.98 5.98 0 0110 4z" clip-rule="evenodd"/></svg>
                    <div>
                      <span class="fi-label">Priority support</span>
                      <span class="fi-sub">Faster response times</span>
                    </div>
                  </div>
                </div>
              </div>
            </Transition>
          </div>

          <!-- CTA -->
          <button class="cta" @click="subscribe" :disabled="subscribing">
            <span v-if="subscribing" class="cta-loading">
              <svg class="cta-spinner" viewBox="0 0 24 24"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-dasharray="31.4 31.4" stroke-dashoffset="10"/></svg>
              Processing…
            </span>
            <span v-else class="cta-label">
              Continue with {{ selectedPlan === 'growth' ? 'Growth' : 'Basic' }}
              <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg>
            </span>
          </button>

          <p class="cta-note">Secure payment via HitPay · Cancel anytime</p>

          <!-- Start trial option for pending users -->
          <button v-if="isPending" class="trial-link" @click="startTrial" :disabled="startingTrial">
            {{ startingTrial ? 'Starting trial…' : 'Or start a 14-day free trial instead →' }}
          </button>

          <!-- Footer -->
          <div class="modal-foot">
            <router-link to="/settings" class="foot-link">Settings</router-link>
            <span class="foot-sep"></span>
            <a href="mailto:support@gosevia.com" class="foot-link">Support</a>
            <span class="foot-sep"></span>
            <button class="foot-link" @click="logout">Log out</button>
          </div>
        </div>
      </div>
    </div>
  </Transition>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { useOrganizationStore } from '../../stores/organization.js'
import { useAuthStore } from '../../stores/auth.js'
import ApiService from '../../services/api.js'
const router = useRouter()
const orgStore = useOrganizationStore()
const authStore = useAuthStore()

const selectedPlan = ref(orgStore.plan || 'growth')
const subscribing = ref(false)
const planPrices = ref({ basic: 0, growth: 0 })

const isPending = computed(() => orgStore.subscription?.original_status === 'pending')
const isCancelled = computed(() => orgStore.subscription?.original_status === 'cancelled')
const isExpiredFromPaid = computed(() => {
  const sub = orgStore.subscription
  return sub?.original_status === 'expired' && sub?.was_paid
})
const startingTrial = ref(false)

function formatPrice(value) {
  return Number(value || 0).toLocaleString()
}

async function loadPlanPrices() {
  try {
    const response = await ApiService.getPlans()
    const plans = Array.isArray(response?.data) ? response.data : []

    for (const plan of plans) {
      if (plan?.slug === 'basic' || plan?.slug === 'growth') {
        planPrices.value[plan.slug] = Number(plan.price || 0)
      }
    }
  } catch (error) {
    console.warn('Failed to load overlay plan prices.', error)
  }
}

async function startTrial() {
  startingTrial.value = true
  try {
    const response = await ApiService.startTrial()
    if (response.success) {
      // Refresh subscription state — overlay will disappear
      await orgStore.loadSubscriptionStatus()
      await orgStore.loadPlanData()
      router.push('/')
    } else {
      alert(response.error || 'Could not start trial. Please try again.')
    }
  } catch (error) {
    console.error('Start trial error:', error)
    const msg = error.response?.data?.error || 'Could not start trial. Please try again.'
    alert(msg)
  } finally {
    startingTrial.value = false
  }
}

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
    // Set checkout flag to suppress overlay during redirect
    orgStore.setCheckoutInProgress(true)

    const response = await ApiService.checkoutSubscription(selectedPlan.value)
    
    if (response.data?.checkout_url) {
      // Store invoice ID for verification after redirect
      if (response.data?.invoice_id) {
        localStorage.setItem('gosevia_pending_invoice', response.data.invoice_id)
      }
      // Redirect to HitPay payment page
      window.location.href = response.data.checkout_url
    } else if (response.data?.mode === 'manual') {
      // HitPay not configured yet
      orgStore.clearCheckoutInProgress()
      alert(response.data.instructions || 'Please contact support to set up your subscription.')
      router.push('/settings')
    } else {
      orgStore.clearCheckoutInProgress()
      alert(response.message || 'Please contact support to set up your subscription.')
      router.push('/settings')
    }
  } catch (error) {
    console.error('Subscription error:', error)
    orgStore.clearCheckoutInProgress()
    alert('Failed to start subscription. Please try again or contact support.')
  } finally {
    subscribing.value = false
  }
}

async function logout() {
  await authStore.logout()
  router.push('/login')
}

onMounted(() => {
  loadPlanPrices()
})

</script>

<style scoped>
/* ── Overlay ── */
.trial-overlay {
  position: fixed;
  inset: 0;
  background: rgba(15, 23, 42, 0.7);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  backdrop-filter: blur(10px);
  -webkit-backdrop-filter: blur(10px);
  padding: 16px;
}

/* ── Modal ── */
.trial-modal {
  position: relative;
  background: rgba(255, 255, 255, 0.92);
  border: 1px solid rgba(255, 255, 255, 0.6);
  border-radius: 24px;
  max-width: 520px;
  width: 100%;
  box-shadow:
    0 0 0 1px rgba(0, 0, 0, 0.04),
    0 24px 48px -12px rgba(0, 0, 0, 0.18);
  animation: modal-up 0.4s cubic-bezier(0.16, 1, 0.3, 1);
}

.modal-content {
  position: relative;
  z-index: 1;
  padding: 28px 28px 22px;
}

/* Decorative blobs */
.modal-bg-glow {
  position: absolute;
  border-radius: 50%;
  filter: blur(60px);
  opacity: 0.5;
  pointer-events: none;
}
.glow-1 { width: 200px; height: 200px; top: -40px; right: -40px; background: #dbeafe; }
.glow-2 { width: 160px; height: 160px; bottom: -30px; left: -30px; background: #ede9fe; }

@keyframes modal-up {
  from { opacity: 0; transform: translateY(16px) scale(0.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* ── Status chip ── */
.status-chip {
  display: inline-flex;
  align-items: center;
  gap: 6px;
  background: rgba(254, 226, 226, 0.6);
  border: 1px solid rgba(252, 165, 165, 0.4);
  color: #dc2626;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 5px 14px;
  border-radius: 20px;
  margin-bottom: 14px;
}
.status-chip.status-pending {
  background: rgba(219, 234, 254, 0.6);
  border: 1px solid rgba(147, 197, 253, 0.4);
  color: #2563eb;
}
.status-chip.status-cancelled {
  background: rgba(254, 243, 199, 0.6);
  border: 1px solid rgba(252, 211, 77, 0.4);
  color: #d97706;
}
.status-chip.status-expired-paid {
  background: rgba(255, 237, 213, 0.6);
  border: 1px solid rgba(251, 146, 60, 0.4);
  color: #ea580c;
}
.status-dot {
  width: 6px; height: 6px;
  border-radius: 50%;
  background: #ef4444;
  animation: pulse-dot 2s ease infinite;
}
.status-pending .status-dot {
  background: #2563eb;
}
.status-cancelled .status-dot {
  background: #d97706;
}
.status-expired-paid .status-dot {
  background: #ea580c;
}
@keyframes pulse-dot {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.4; }
}

/* ── Title / Subtitle ── */
.modal-title {
  font-size: 24px;
  font-weight: 800;
  color: #0f172a;
  margin: 0 0 6px;
  letter-spacing: -0.03em;
  text-align: left;
}
.modal-subtitle {
  color: #64748b;
  font-size: 14px;
  line-height: 1.4;
  margin: 0 0 18px;
  text-align: left;
}

/* ── Plan selector cards ── */
.plans { display: flex; flex-direction: column; gap: 8px; margin-bottom: 16px; }

.plan {
  position: relative;
  display: flex;
  align-items: center;
  gap: 14px;
  border: 2px solid #e2e8f0;
  border-radius: 14px;
  padding: 12px 16px;
  cursor: pointer;
  transition: all 0.2s ease;
  background: #fff;
}
.plan:hover { border-color: #93c5fd; }
.plan.active {
  border-color: #3b82f6;
  background: #f0f7ff;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
}

.plan-tag {
  position: absolute;
  top: -10px;
  right: 16px;
  background: linear-gradient(135deg, #3b82f6, #6366f1);
  color: #fff;
  font-size: 10px;
  font-weight: 700;
  letter-spacing: 0.06em;
  text-transform: uppercase;
  padding: 3px 10px;
  border-radius: 6px;
  box-shadow: 0 2px 6px rgba(99, 102, 241, 0.3);
}

/* Radio */
.plan-radio {
  width: 22px; height: 22px;
  border-radius: 50%;
  border: 2px solid #cbd5e1;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
  transition: border-color 0.15s;
}
.plan.active .plan-radio { border-color: #3b82f6; }
.plan-radio-dot {
  width: 10px; height: 10px;
  border-radius: 50%;
  background: #3b82f6;
  transform: scale(0);
  transition: transform 0.15s cubic-bezier(0.16, 1, 0.3, 1);
}
.plan.active .plan-radio-dot { transform: scale(1); }

.plan-body { flex: 1; min-width: 0; }
.plan-top { display: flex; align-items: baseline; justify-content: space-between; gap: 8px; }
.plan-name { font-size: 16px; font-weight: 700; color: #0f172a; }
.plan-price { font-size: 22px; font-weight: 800; color: #0f172a; letter-spacing: -0.02em; white-space: nowrap; }
.plan-mo { font-size: 13px; font-weight: 400; color: #94a3b8; }

.plan-desc {
  font-size: 13px;
  color: #64748b;
  margin-top: 2px;
}

.sr-only {
  position: absolute; width: 1px; height: 1px;
  padding: 0; margin: -1px; overflow: hidden;
  clip: rect(0,0,0,0); white-space: nowrap; border: 0;
}

/* ── Feature panel ── */
.feature-panel {
  background: #f8fafc;
  border: 1px solid #e2e8f0;
  border-radius: 14px;
  padding: 16px;
  margin-bottom: 18px;
  text-align: left;
}

.feature-header {
  display: flex;
  align-items: center;
  gap: 6px;
  font-size: 12px;
  font-weight: 700;
  color: #334155;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  margin-bottom: 12px;
}

.feature-header-icon {
  color: #3b82f6;
  font-size: 14px;
}

.feature-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 10px;
}

.feature-item {
  display: flex;
  align-items: flex-start;
  gap: 10px;
}

.fi-icon {
  width: 16px;
  height: 16px;
  color: #3b82f6;
  flex-shrink: 0;
  margin-top: 1px;
}

.growth-feature .fi-icon {
  color: #8b5cf6;
}

.fi-label {
  display: block;
  font-size: 12.5px;
  font-weight: 600;
  color: #1e293b;
  line-height: 1.3;
}

.fi-sub {
  display: block;
  font-size: 11px;
  color: #94a3b8;
  line-height: 1.3;
  margin-top: 1px;
}

/* ── Growth extras divider ── */
.growth-extras {
  margin-top: 12px;
}

.extras-divider {
  display: flex;
  align-items: center;
  gap: 10px;
  margin-bottom: 10px;
}

.extras-divider::before,
.extras-divider::after {
  content: '';
  flex: 1;
  height: 1px;
  background: #e2e8f0;
}

.extras-divider span {
  font-size: 11px;
  font-weight: 600;
  color: #8b5cf6;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  white-space: nowrap;
}

/* ── CTA ── */
.cta {
  width: 100%;
  padding: 13px 24px;
  font-size: 15px;
  font-weight: 600;
  color: #fff;
  background: linear-gradient(135deg, #3b82f6 0%, #6366f1 100%);
  border: none;
  border-radius: 14px;
  cursor: pointer;
  transition: all 0.2s ease;
  box-shadow: 0 4px 14px rgba(99, 102, 241, 0.25);
  margin-bottom: 12px;
}
.cta:hover:not(:disabled) {
  box-shadow: 0 6px 20px rgba(99, 102, 241, 0.35);
  transform: translateY(-1px);
}
.cta:active:not(:disabled) { transform: translateY(0); }
.cta:disabled { opacity: 0.55; cursor: not-allowed; }

.cta-label, .cta-loading {
  display: inline-flex;
  align-items: center;
  gap: 6px;
}
.cta-label svg { width: 18px; height: 18px; transition: transform 0.2s; }
.cta:hover:not(:disabled) .cta-label svg { transform: translateX(3px); }

.cta-spinner { width: 18px; height: 18px; animation: spin 0.8s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

.cta-note {
  text-align: center;
  font-size: 11px;
  color: #94a3b8;
  margin: 0 0 10px;
}
.trial-link {
  display: block;
  width: 100%;
  background: none;
  border: none;
  color: #3b82f6;
  font-size: 13px;
  font-weight: 600;
  cursor: pointer;
  padding: 6px 0;
  margin-bottom: 10px;
  transition: color 0.15s;
}
.trial-link:hover { color: #2563eb; }
.trial-link:disabled { color: #94a3b8; cursor: wait; }

/* ── Footer ── */
.modal-foot {
  border-top: 1px solid #e2e8f0;
  padding-top: 14px;
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 14px;
}
.foot-link {
  font-size: 13px;
  color: #94a3b8;
  background: none;
  border: none;
  padding: 0;
  cursor: pointer;
  text-decoration: none;
  font-family: inherit;
  transition: color 0.15s;
}
.foot-link:hover { color: #475569; }
.foot-sep {
  width: 3px; height: 3px;
  border-radius: 50%;
  background: #cbd5e1;
  flex-shrink: 0;
}

/* ── Responsive ── */
@media (max-width: 560px) {
  .modal-content { padding: 28px 20px 22px; }
  .modal-title { font-size: 22px; }
  .modal-subtitle { font-size: 14px; }
  .feature-grid { grid-template-columns: 1fr; gap: 12px; }
  .plan-price { font-size: 20px; }
  .plan { padding: 14px 14px; }
}

/* ── Transitions ── */
.overlay-enter-active,
.overlay-leave-active { transition: opacity 0.3s ease; }
.overlay-enter-from,
.overlay-leave-to { opacity: 0; }

.slide-enter-active { transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1); }
.slide-leave-active { transition: all 0.2s ease; }
.slide-enter-from,
.slide-leave-to { opacity: 0; transform: translateY(-8px); }
</style>
