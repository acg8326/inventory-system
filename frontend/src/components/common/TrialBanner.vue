<template>
  <div v-if="showBanner" class="trial-pill" :class="urgencyClass">
    <span class="pill-icon" v-if="isPastDue">⚠️</span>
    <span class="pill-icon" v-else-if="urgency === 'high' || urgency === 'critical'">⏰</span>
    <span class="pill-icon" v-else>🎉</span>

    <span class="pill-text">
      <template v-if="isPastDue">
        Payment overdue<template v-if="daysRemaining > 0"> · <strong>{{ daysRemaining }}d</strong> left</template>
      </template>
      <template v-else-if="daysRemaining > 7">
        Trial · <strong>{{ daysRemaining }} days</strong> left
      </template>
      <template v-else-if="daysRemaining > 1">
        Trial ends in <strong>{{ daysRemaining }}d</strong>
      </template>
      <template v-else-if="daysRemaining === 1">
        Trial ends <strong>tomorrow</strong>
      </template>
      <template v-else>
        Trial ends <strong>today</strong>
      </template>
    </span>

    <router-link to="/settings" class="pill-action" @click="scrollToBilling">
      {{ isPastDue ? 'Renew' : 'Subscribe' }}
    </router-link>

    <button class="pill-dismiss" @click="dismissBanner" title="Dismiss">&times;</button>
  </div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useOrganizationStore } from '../../stores/organization.js'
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

</script>

<style scoped>
.trial-pill {
  display: inline-flex;
  align-items: center;
  gap: 10px;
  padding: 7px 12px 7px 14px;
  border-radius: 26px;
  font-size: 14px;
  line-height: 1.2;
  white-space: nowrap;
  transition: all 0.3s ease;
  flex-shrink: 0;
}

.pill-icon {
  font-size: 16px;
  line-height: 1;
}

.pill-text {
  color: inherit;
  font-weight: 400;
}

.pill-text strong {
  font-weight: 700;
}

.pill-action {
  padding: 5px 16px;
  border-radius: 14px;
  font-size: 12.5px;
  font-weight: 600;
  text-decoration: none;
  color: inherit;
  background: rgba(255, 255, 255, 0.2);
  border: 1px solid rgba(255, 255, 255, 0.25);
  transition: all 0.15s ease;
}

.pill-action:hover {
  background: rgba(255, 255, 255, 0.35);
  text-decoration: none;
  transform: translateY(-1px);
}

.pill-dismiss {
  background: none;
  border: none;
  color: inherit;
  font-size: 18px;
  cursor: pointer;
  opacity: 0.6;
  padding: 0 4px;
  line-height: 1;
  transition: opacity 0.15s;
}

.pill-dismiss:hover {
  opacity: 1;
}

/* Urgency Levels */
.urgency-low {
  background: rgba(59, 130, 246, 0.15);
  color: #93bbfc;
  border: 1px solid rgba(59, 130, 246, 0.25);
}

.urgency-low .pill-action {
  background: #3b82f6;
  border-color: #3b82f6;
  color: #fff;
}

.urgency-medium {
  background: rgba(245, 158, 11, 0.15);
  color: #fbbf24;
  border: 1px solid rgba(245, 158, 11, 0.25);
}

.urgency-medium .pill-action {
  background: #f59e0b;
  border-color: #f59e0b;
  color: #fff;
}

.urgency-high {
  background: rgba(239, 68, 68, 0.15);
  color: #fca5a5;
  border: 1px solid rgba(239, 68, 68, 0.3);
  animation: pill-pulse 2s infinite;
}

.urgency-high .pill-action {
  background: #ef4444;
  border-color: #ef4444;
  color: #fff;
}

.urgency-critical {
  background: rgba(239, 68, 68, 0.25);
  color: #fca5a5;
  border: 1px solid rgba(239, 68, 68, 0.4);
  animation: pill-pulse 1s infinite;
}

.urgency-critical .pill-action {
  background: #dc2626;
  border-color: #dc2626;
  color: #fff;
}

.urgency-past-due {
  background: rgba(234, 88, 12, 0.2);
  color: #fdba74;
  border: 1px solid rgba(234, 88, 12, 0.35);
  animation: pill-pulse 2s infinite;
}

.urgency-past-due .pill-action {
  background: #ea580c;
  border-color: #ea580c;
  color: #fff;
}

@keyframes pill-pulse {
  0%, 100% { opacity: 1; }
  50% { opacity: 0.8; }
}

@media (max-width: 992px) {
  .trial-pill {
    margin: 8px 0;
    align-self: flex-start;
  }
}
</style>
