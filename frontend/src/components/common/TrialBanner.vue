<template>
  <div v-if="showBanner" class="trial-banner" :class="urgencyClass">
    <div class="banner-content">
      <div class="banner-icon">
        <span v-if="isPastDue">⚠️</span>
        <span v-else-if="urgency === 'high' || urgency === 'critical'">⏰</span>
        <span v-else>🎉</span>
      </div>
      <div class="banner-text">
        <span v-if="isPastDue && daysRemaining > 1">
          Your subscription payment is <strong>overdue</strong>. <strong>{{ daysRemaining }} days</strong> left before access is blocked.
        </span>
        <span v-else-if="isPastDue && daysRemaining === 1">
          Your subscription payment is <strong>overdue</strong>. Access will be blocked <strong>tomorrow</strong>.
        </span>
        <span v-else-if="isPastDue">
          Your subscription payment is <strong>overdue</strong>. Renew now to avoid losing access.
        </span>
        <span v-else-if="daysRemaining > 1">
          Your free trial ends in <strong>{{ daysRemaining }} days</strong>
        </span>
        <span v-else-if="daysRemaining === 1">
          Your free trial ends <strong>tomorrow</strong>
        </span>
        <span v-else>
          Your free trial ends <strong>today</strong>
        </span>
      </div>
      <router-link to="/settings" class="banner-action" @click="scrollToBilling">
        {{ isPastDue ? 'Renew Now' : 'Subscribe Now' }}
      </router-link>
      <button class="banner-dismiss" @click="dismissBanner" title="Dismiss for this session">
        ×
      </button>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted } from 'vue'
import { useOrganizationStore } from '../../stores/organization.js'

export default {
  name: 'TrialBanner',
  setup() {
    const orgStore = useOrganizationStore()
    const dismissed = ref(false)

    const subscriptionStatus = computed(() => orgStore.subscriptionStatus)
    const daysRemaining = computed(() => orgStore.subscriptionDaysRemaining)
    const isTrial = computed(() => orgStore.isTrial)
    const isPastDue = computed(() => orgStore.isPastDue)
    const urgency = computed(() => orgStore.subscriptionUrgency)

    const showBanner = computed(() => {
      // Show banner for past_due users (payment overdue warning)
      if (isPastDue.value && !dismissed.value) return true
      // Show banner for trial users with days remaining
      return isTrial.value && daysRemaining.value > 0 && !dismissed.value
    })

    const urgencyClass = computed(() => {
      if (isPastDue.value) return 'urgency-past-due'
      if (urgency.value === 'critical') return 'urgency-critical'
      if (urgency.value === 'high') return 'urgency-high'
      if (urgency.value === 'medium') return 'urgency-medium'
      return 'urgency-low'
    })

    function dismissBanner() {
      dismissed.value = true
      sessionStorage.setItem('trialBannerDismissed', 'true')
    }

    function scrollToBilling() {
      // Navigate to settings with billing section
      setTimeout(() => {
        const billingSection = document.querySelector('[data-section="billing"]')
        if (billingSection) {
          billingSection.scrollIntoView({ behavior: 'smooth' })
        }
      }, 100)
    }

    onMounted(() => {
      // Check if banner was dismissed this session
      dismissed.value = sessionStorage.getItem('trialBannerDismissed') === 'true'
    })

    return {
      showBanner,
      daysRemaining,
      urgency,
      isPastDue,
      urgencyClass,
      dismissBanner,
      scrollToBilling,
    }
  }
}
</script>

<style scoped>
.trial-banner {
  position: relative;
  width: 100%;
  padding: 10px 20px;
  font-size: 14px;
  transition: all 0.3s ease;
}

.banner-content {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 12px;
  max-width: 1200px;
  margin: 0 auto;
}

.banner-icon {
  font-size: 18px;
}

.banner-text {
  color: inherit;
}

.banner-text strong {
  font-weight: 600;
}

.banner-action {
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.3);
  color: inherit;
  padding: 6px 16px;
  border-radius: 6px;
  font-weight: 500;
  text-decoration: none;
  transition: all 0.2s ease;
}

.banner-action:hover {
  background: rgba(255, 255, 255, 0.3);
  text-decoration: none;
}

.banner-dismiss {
  background: transparent;
  border: none;
  color: inherit;
  font-size: 20px;
  cursor: pointer;
  opacity: 0.7;
  padding: 0 8px;
  line-height: 1;
}

.banner-dismiss:hover {
  opacity: 1;
}

/* Urgency Levels */
.urgency-low {
  background: linear-gradient(90deg, #3b82f6, #2563eb);
  color: white;
}

.urgency-medium {
  background: linear-gradient(90deg, #f59e0b, #d97706);
  color: white;
}

.urgency-high {
  background: linear-gradient(90deg, #ef4444, #dc2626);
  color: white;
  animation: pulse 2s infinite;
}

.urgency-critical {
  background: linear-gradient(90deg, #991b1b, #7f1d1d);
  color: white;
  animation: pulse 1s infinite;
}

.urgency-past-due {
  background: linear-gradient(90deg, #ea580c, #c2410c);
  color: white;
  animation: pulse 2s infinite;
}

@keyframes pulse {
  0%, 100% {
    opacity: 1;
  }
  50% {
    opacity: 0.85;
  }
}


</style>
