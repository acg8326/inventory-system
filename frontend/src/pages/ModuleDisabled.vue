<template>
  <div class="module-disabled-container">
    <div class="disabled-card">
      <div class="icon-container">
        <i class="bi bi-lock-fill"></i>
      </div>
      
      <h1>Module Restricted</h1>
      
      <p class="message">
        The <strong>{{ moduleName }}</strong> module has been disabled by your organization administrator.
      </p>
      
      <p class="hint">
        If you believe this is an error or need access to this feature, please contact your administrator 
        or visit the Settings page to enable it.
      </p>
      
      <div class="actions">
        <router-link to="/" class="btn btn-primary">
          <i class="bi bi-house me-2"></i>
          Go to Dashboard
        </router-link>
        <router-link to="/settings" class="btn btn-secondary">
          <i class="bi bi-gear me-2"></i>
          Open Settings
        </router-link>
      </div>
    </div>
  </div>
</template>

<script>
import { computed } from 'vue'
import { useRoute } from 'vue-router'

export default {
  name: 'ModuleDisabled',
  setup() {
    const route = useRoute()
    
    const moduleMap = {
      'invoices_enabled': 'Invoices',
      'customer_reports_enabled': 'Clients',
      'invoice_customization_enabled': 'Invoice Customization',
      'enhanced_reports_enabled': 'Enhanced Reports'
    }
    
    const moduleName = computed(() => {
      const moduleKey = route.query.module || sessionStorage.getItem('disabledModule')
      return moduleMap[moduleKey] || 'This'
    })
    
    return {
      moduleName
    }
  }
}
</script>

<style scoped>
.module-disabled-container {
  min-height: calc(100vh - 80px);
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 2rem;
  background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
}

.disabled-card {
  background: white;
  border-radius: 16px;
  padding: 3rem;
  max-width: 500px;
  width: 100%;
  text-align: center;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
}

.icon-container {
  width: 80px;
  height: 80px;
  border-radius: 50%;
  background: linear-gradient(135deg, #ffeaa7 0%, #fdcb6e 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  margin: 0 auto 1.5rem;
}

.icon-container i {
  font-size: 2.5rem;
  color: #d68910;
}

h1 {
  font-size: 1.75rem;
  font-weight: 700;
  color: #1a365d;
  margin-bottom: 1rem;
}

.message {
  font-size: 1.1rem;
  color: #4a5568;
  margin-bottom: 1rem;
  line-height: 1.6;
}

.message strong {
  color: #1a365d;
}

.hint {
  font-size: 0.95rem;
  color: #718096;
  margin-bottom: 2rem;
  line-height: 1.5;
}

.actions {
  display: flex;
  gap: 1rem;
  justify-content: center;
  flex-wrap: wrap;
}

.btn {
  display: inline-flex;
  align-items: center;
  padding: 0.75rem 1.5rem;
  font-weight: 600;
  border-radius: 8px;
  text-decoration: none;
  transition: all 0.2s ease;
}

.btn-primary {
  background: linear-gradient(135deg, #1a365d 0%, #2c5282 100%);
  color: white;
  border: none;
}

.btn-primary:hover {
  transform: translateY(-2px);
  box-shadow: 0 4px 12px rgba(26, 54, 93, 0.3);
}

.btn-secondary {
  background: white;
  color: #1a365d;
  border: 2px solid #e2e8f0;
}

.btn-secondary:hover {
  border-color: #1a365d;
  background: #f8fafc;
}

@media (max-width: 480px) {
  .disabled-card {
    padding: 2rem 1.5rem;
  }
  
  .actions {
    flex-direction: column;
  }
  
  .btn {
    width: 100%;
    justify-content: center;
  }
}
</style>
