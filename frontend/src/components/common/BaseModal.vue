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

<script setup>
import { ref, computed, onMounted, onBeforeUnmount, useTemplateRef } from 'vue'
import { Modal } from 'bootstrap'

const props = defineProps({
  modalId: { type: String, required: true },
  title: { type: String, default: 'Modal' },
  message: { type: String, default: '' },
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
  icon: { type: String, default: '' },
  showFooter: { type: Boolean, default: true },
  showCancelButton: { type: Boolean, default: true },
  showConfirmButton: { type: Boolean, default: true },
  cancelText: { type: String, default: 'Cancel' },
  confirmText: { type: String, default: 'Confirm' },
  confirmDisabled: { type: Boolean, default: false },
  isLoading: { type: Boolean, default: false },
  centered: { type: Boolean, default: true },
  scrollable: { type: Boolean, default: false }
})

const emit = defineEmits(['show', 'hide', 'confirm', 'cancel'])

const modalElement = ref(null)
let modalInstance = null

const dialogClass = computed(() => {
  const classes = []
  if (props.size === 'small') classes.push('modal-sm')
  else if (props.size === 'large') classes.push('modal-lg')
  else if (props.size === 'extra-large') classes.push('modal-xl')
  if (props.centered) classes.push('modal-dialog-centered')
  if (props.scrollable) classes.push('modal-dialog-scrollable')
  return classes
})

const headerClass = computed(() => [`border-${props.variant}`, `text-${props.variant}`])
const bodyClass = computed(() => [])
const footerClass = computed(() => [])
const confirmButtonClass = computed(() => [`btn-${props.variant}`])

function show() { modalInstance?.show() }
function hide() { modalInstance?.hide() }
function handleConfirm() { emit('confirm') }
function handleCancel() { emit('cancel') }
function handleClose() { hide() }

onMounted(() => {
  modalInstance = new Modal(modalElement.value)
  modalElement.value.addEventListener('shown.bs.modal', () => emit('show'))
  modalElement.value.addEventListener('hidden.bs.modal', () => emit('hide'))
})

onBeforeUnmount(() => {
  if (modalInstance) modalInstance.dispose()
})

defineExpose({ show, hide })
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