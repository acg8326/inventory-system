<template>
  <div class="settings-sidebar">
    <div class="brand-section">
      <div class="brand-logo"></div>
      <span class="brand-name">GoSevia</span>
    </div>
    
    <div class="nav-section">
      <div class="section-label">ORGANIZATION</div>
      <div class="nav-links">
        <a href="#" :class="['nav-chip', { active: modelValue === 'overview' }]" @click.prevent="$emit('update:modelValue', 'overview')">Overview</a>
        <a href="#" :class="['nav-chip', { active: modelValue === 'billing' }]" @click.prevent="$emit('update:modelValue', 'billing')">Plan &amp; Billing</a>
        <a href="#" :class="['nav-chip', { active: modelValue === 'modules' }]" @click.prevent="$emit('update:modelValue', 'modules')">Module Toggles</a>
        <a href="#" :class="['nav-chip', { active: modelValue === 'users' }]" @click.prevent="$emit('update:modelValue', 'users')">User Management</a>
      </div>
    </div>
    
    <div class="nav-section">
      <div class="section-label">MY ACCOUNT</div>
      <div class="nav-links">
        <a href="#" :class="['nav-chip', { active: modelValue === 'profile' }]" @click.prevent="$emit('update:modelValue', 'profile')">Profile</a>
        <a href="#" :class="['nav-chip', { active: modelValue === 'password' }]" @click.prevent="$emit('update:modelValue', 'password')">Change Password</a>
      </div>
    </div>
    
    <div class="nav-section">
      <div class="section-label">FEATURE SETTINGS</div>
      <div class="nav-links">
        <a href="#" :class="['nav-chip', { active: modelValue === 'inventory-settings' }]" @click.prevent="$emit('update:modelValue', 'inventory-settings')">Inventory Settings</a>
        <a href="#" :class="['nav-chip', { active: modelValue === 'invoicing-settings' }]" @click.prevent="$emit('update:modelValue', 'invoicing-settings')">Invoicing Settings</a>
        <a href="#" :class="['nav-chip', { active: modelValue === 'templates' }]" @click.prevent="$emit('update:modelValue', 'templates')">
          Invoice Templates
          <span v-if="!canEditTemplates" class="lock-badge">🔒</span>
        </a>
        <a href="#" :class="['nav-chip', { active: modelValue === 'reports-settings' }]" @click.prevent="$emit('update:modelValue', 'reports-settings')">Reports Settings</a>
      </div>
    </div>
    
    <div class="nav-section">
      <div class="section-label">SUPPORT</div>
      <div class="nav-links">
        <a href="#" :class="['nav-chip', { active: modelValue === 'support' }]" @click.prevent="$emit('update:modelValue', 'support')">Contact Support</a>
      </div>
    </div>
    
    <div class="plan-card">
      <div class="plan-label">Current Plan:</div>
      <strong class="plan-name">{{ planName }}</strong>
    </div>
  </div>
</template>

<script setup>
defineProps({
  modelValue: { type: String, required: true },
  planName: { type: String, default: 'Growth' },
  canEditTemplates: { type: Boolean, default: false }
})

defineEmits(['update:modelValue'])
</script>
