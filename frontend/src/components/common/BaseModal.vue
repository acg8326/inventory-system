<template>
  <div class="modal fade" :id="modalId" tabindex="-1" ref="modalElement">
    <div class="modal-dialog" :class="dialogClass">
      <div class="modal-content">
        <!-- Header -->
        <div class="modal-header" :class="headerClass">
          <h5 class="modal-title">
            <i v-if="icon" :class="icon" class="me-2"></i>
            {{ title }}
          </h5>
          <button 
            type="button" 
            class="btn-close" 
            data-bs-dismiss="modal" 
            aria-label="Close"
            @click="handleClose"
          ></button>
        </div>
        
        <!-- Body -->
        <div class="modal-body" :class="bodyClass">
          <slot name="body">
            <p v-if="message">{{ message }}</p>
          </slot>
        </div>
        
        <!-- Footer -->
        <div v-if="showFooter" class="modal-footer" :class="footerClass">
          <slot name="footer">
            <button 
              v-if="showCancelButton"
              type="button" 
              class="btn btn-secondary" 
              data-bs-dismiss="modal"
              @click="handleCancel"
            >
              {{ cancelText }}
            </button>
            <button 
              v-if="showConfirmButton"
              type="button" 
              :class="confirmButtonClass" 
              class="btn"
              :disabled="confirmDisabled"
              @click="handleConfirm"
            >
              <span v-if="isLoading" class="spinner-border spinner-border-sm me-2"></span>
              {{ confirmText }}
            </button>
          </slot>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { Modal } from 'bootstrap'

export default {
  name: 'BaseModal',
  props: {
    modalId: {
      type: String,
      required: true
    },
    title: {
      type: String,
      default: 'Modal'
    },
    message: {
      type: String,
      default: ''
    },
    size: {
      type: String,
      default: 'medium',
      validator: (value) => ['small', 'medium', 'large', 'extra-large'].includes(value)
    },
    variant: {
      type: String,
      default: 'primary',
      validator: (value) => ['primary', 'secondary', 'success', 'danger', 'warning', 'info'].includes(value)
    },
    icon: {
      type: String,
      default: ''
    },
    showFooter: {
      type: Boolean,
      default: true
    },
    showCancelButton: {
      type: Boolean,
      default: true
    },
    showConfirmButton: {
      type: Boolean,
      default: true
    },
    cancelText: {
      type: String,
      default: 'Cancel'
    },
    confirmText: {
      type: String,
      default: 'Confirm'
    },
    confirmDisabled: {
      type: Boolean,
      default: false
    },
    isLoading: {
      type: Boolean,
      default: false
    },
    centered: {
      type: Boolean,
      default: false
    },
    scrollable: {
      type: Boolean,
      default: false
    }
  },
  emits: ['show', 'hide', 'confirm', 'cancel'],
  data() {
    return {
      modalInstance: null
    }
  },
  computed: {
    dialogClass() {
      const classes = []
      
      switch (this.size) {
        case 'small':
          classes.push('modal-sm')
          break
        case 'large':
          classes.push('modal-lg')
          break
        case 'extra-large':
          classes.push('modal-xl')
          break
        default:
          // medium is default
          break
      }
      
      if (this.centered) {
        classes.push('modal-dialog-centered')
      }
      
      if (this.scrollable) {
        classes.push('modal-dialog-scrollable')
      }
      
      return classes
    },
    headerClass() {
      return [`border-${this.variant}`, `text-${this.variant}`]
    },
    bodyClass() {
      return []
    },
    footerClass() {
      return []
    },
    confirmButtonClass() {
      return [`btn-${this.variant}`]
    }
  },
  mounted() {
    this.modalInstance = new Modal(this.$refs.modalElement)
    
    // Listen for Bootstrap modal events
    this.$refs.modalElement.addEventListener('shown.bs.modal', () => {
      this.$emit('show')
    })
    
    this.$refs.modalElement.addEventListener('hidden.bs.modal', () => {
      this.$emit('hide')
    })
  },
  beforeUnmount() {
    if (this.modalInstance) {
      this.modalInstance.dispose()
    }
  },
  methods: {
    show() {
      this.modalInstance?.show()
    },
    hide() {
      this.modalInstance?.hide()
    },
    handleConfirm() {
      this.$emit('confirm')
    },
    handleCancel() {
      this.$emit('cancel')
    },
    handleClose() {
      this.hide()
    }
  }
}
</script>

<style scoped>
.modal-header {
  border-bottom: 2px solid;
}

.modal-title {
  font-weight: 600;
}

.btn:disabled {
  opacity: 0.6;
}
</style>