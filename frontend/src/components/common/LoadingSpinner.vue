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

<script>
export default {
  name: 'LoadingSpinner',
  props: {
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
  },
  computed: {
    containerClass() {
      const classes = []
      
      if (this.centered) {
        classes.push('d-flex', 'justify-content-center', 'align-items-center')
      }
      
      if (this.overlay) {
        classes.push('position-fixed', 'top-0', 'start-0', 'w-100', 'h-100')
        classes.push('bg-light', 'bg-opacity-75', 'z-3')
      }
      
      if (this.showMessage) {
        classes.push('flex-column')
      }
      
      return classes
    },
    spinnerClass() {
      const classes = [`text-${this.variant}`]
      
      switch (this.size) {
        case 'small':
          classes.push('spinner-border-sm')
          break
        case 'large':
          // Custom large size
          classes.push('spinner-border-lg')
          break
        default:
          // medium is default
          break
      }
      
      return classes
    },
    messageClass() {
      return [`text-${this.variant}`, 'text-center', 'small']
    }
  }
}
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