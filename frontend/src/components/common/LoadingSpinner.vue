<template>
  <div :class="containerClass">
    <div class="spinner-border" :class="spinnerClass" role="status">
      <span class="visually-hidden">{{ message }}</span>
    </div>
    <div v-if="showMessage && message" :class="messageClass" class="mt-2">
      {{ message }}
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  size: {
    type: String,
    default: 'medium',
    validator: (value) => ['small', 'medium', 'large'].includes(value)
  },
  variant: {
    type: String,
    default: 'primary',
    validator: (value) => ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'].includes(value)
  },
  centered: {
    type: Boolean,
    default: true
  },
  message: {
    type: String,
    default: 'Loading...'
  },
  showMessage: {
    type: Boolean,
    default: false
  },
  overlay: {
    type: Boolean,
    default: false
  }
})

const containerClass = computed(() => {
  const classes = []
  if (props.centered) classes.push('d-flex', 'justify-content-center', 'align-items-center')
  if (props.overlay) classes.push('position-fixed', 'top-0', 'start-0', 'w-100', 'h-100', 'bg-light', 'bg-opacity-75', 'z-3')
  if (props.showMessage) classes.push('flex-column')
  return classes
})

const spinnerClass = computed(() => {
  const classes = [`text-${props.variant}`]
  if (props.size === 'small') classes.push('spinner-border-sm')
  else if (props.size === 'large') classes.push('spinner-border-lg')
  return classes
})

const messageClass = computed(() => [`text-${props.variant}`, 'text-center', 'small'])
</script>

<style scoped>
.spinner-border-lg {
  width: 3rem;
  height: 3rem;
}

.z-3 {
  z-index: 1050;
}
</style>