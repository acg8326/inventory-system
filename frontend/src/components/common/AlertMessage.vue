<template>
  <div v-if="show" :class="alertClass" class="alert" role="alert">
    <div class="d-flex align-items-center">
      <i v-if="icon" :class="iconClass" class="me-2"></i>
      <div class="flex-grow-1">
        <h6 v-if="title" class="alert-heading mb-1">{{ title }}</h6>
        <div v-if="message">{{ message }}</div>
        <ul v-if="errors && errors.length" class="mb-0 mt-1">
          <li v-for="error in errors" :key="error">{{ error }}</li>
        </ul>
      </div>
      <button 
        v-if="dismissible" 
        type="button" 
        class="btn-close" 
        @click="dismiss"
        aria-label="Close"
      ></button>
    </div>
  </div>
</template>

<script>
export default {
  name: 'AlertMessage',
  props: {
    type: {
      type: String,
      default: 'info',
      validator: (value) => ['primary', 'secondary', 'success', 'danger', 'warning', 'info', 'light', 'dark'].includes(value)
    },
    title: {
      type: String,
      default: ''
    },
    message: {
      type: String,
      default: ''
    },
    errors: {
      type: Array,
      default: () => []
    },
    dismissible: {
      type: Boolean,
      default: true
    },
    show: {
      type: Boolean,
      default: true
    },
    autoDismiss: {
      type: [Boolean, Number],
      default: false
    }
  },
  emits: ['dismiss'],
  data() {
    return {
      visible: true
    }
  },
  computed: {
    alertClass() {
      const classes = [`alert-${this.type}`]
      
      if (this.dismissible) {
        classes.push('alert-dismissible')
      }
      
      return classes
    },
    icon() {
      const icons = {
        success: 'bi-check-circle-fill',
        danger: 'bi-exclamation-triangle-fill',
        warning: 'bi-exclamation-triangle-fill',
        info: 'bi-info-circle-fill',
        primary: 'bi-info-circle-fill',
        secondary: 'bi-info-circle-fill',
        light: 'bi-info-circle-fill',
        dark: 'bi-info-circle-fill'
      }
      return icons[this.type]
    },
    iconClass() {
      return [this.icon]
    }
  },
  mounted() {
    if (this.autoDismiss) {
      const delay = typeof this.autoDismiss === 'number' ? this.autoDismiss : 5000
      setTimeout(() => {
        this.dismiss()
      }, delay)
    }
  },
  methods: {
    dismiss() {
      this.visible = false
      this.$emit('dismiss')
    }
  }
}
</script>

<style scoped>
.alert {
  border: none;
  border-radius: 0.375rem;
}

.alert-heading {
  font-weight: 600;
}
</style>