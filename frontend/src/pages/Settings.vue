<template>
  <div class="settings-container">
    <main class="main-content">
      <div class="settings-layout">
        <!-- Settings Navigation Sidebar -->
        <div class="settings-sidebar">
          <!-- Organization Section -->
          <div v-if="!isStaff" class="nav-section">
            <div class="section-label">ORGANIZATION</div>
            <div class="nav-links">
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'overview' }]"
                @click.prevent="activeSection = 'overview'"
              >
                Overview
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'billing' }]"
                @click.prevent="activeSection = 'billing'"
              >
                Plan & Billing
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'modules' }]"
                @click.prevent="activeSection = 'modules'"
              >
                Module Toggles
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'users' }]"
                @click.prevent="activeSection = 'users'"
              >
                User Management
              </a>
            </div>
          </div>
          
          <!-- My Account Section -->
          <div class="nav-section">
            <div class="section-label">MY ACCOUNT</div>
            <div class="nav-links">
              <a 
                href="#" 
                class="nav-chip"
                @click.prevent="router.push('/profile')"
              >
                Profile
              </a>
            </div>
          </div>
          
          <!-- Feature Settings -->
          <div class="nav-section">
            <div class="section-label">FEATURE SETTINGS</div>
            <div class="nav-links">
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'inventory-settings' }]"
                @click.prevent="activeSection = 'inventory-settings'"
              >
                Inventory Settings
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'invoicing-settings' }]"
                @click.prevent="activeSection = 'invoicing-settings'"
              >
                Invoicing Settings
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'templates' }]"
                @click.prevent="activeSection = 'templates'"
              >
                Invoice Templates
                <span v-if="!canEditTemplates" class="lock-badge">🔒</span>
              </a>
              <a 
                v-if="!isStaff"
                href="#" 
                :class="['nav-chip', { active: activeSection === 'reports-settings' }]"
                @click.prevent="activeSection = 'reports-settings'"
              >
                Reports Settings
              </a>
            </div>
          </div>
          
          <!-- Support Section -->
          <div v-if="!isStaff" class="nav-section">
            <div class="section-label">SUPPORT</div>
            <div class="nav-links">
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'support' }]"
                @click.prevent="activeSection = 'support'"
              >
                Contact Support
              </a>
            </div>
          </div>
          
          <!-- Current Plan Display -->
          <div v-if="!isStaff" class="plan-card">
            <div class="plan-label">Current Plan:</div>
            <strong class="plan-name">{{ currentPlan.name || 'Growth' }}</strong>
          </div>
        </div>
        
        <!-- Main Settings Content -->
        <div class="settings-content">
          <!-- Page Header -->
          <div class="page-eyebrow">Settings</div>
          <h1 class="page-title">{{ sectionTitle }}</h1>
          
          <!-- Loading State -->
          <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Loading settings...</span>
            </div>
            <div class="mt-2">Loading settings...</div>
          </div>
          
          <!-- Settings Content Based on Active Section -->
          <div v-else>
            
            <!-- Organization Overview -->
            <div v-if="activeSection === 'overview'">
              <!-- Organization Info Card -->
              <div class="settings-card">
                <div class="card-head">
                  <i class="bi bi-building"></i>
                  <span>Organization Info</span>
                  <button class="btn-edit-org" @click="editOrganization">
                    <i class="bi bi-pencil-square"></i> Edit
                  </button>
                </div>
                <div class="org-overview-grid">
                  <div class="org-logo-display">
                    <img 
                      v-if="organizationInfo.logo_url" 
                      :src="organizationInfo.logo_url" 
                      alt="Organization Logo"
                      class="org-logo-img"
                    />
                    <div v-else class="org-logo-placeholder">
                      <i class="bi bi-building" style="font-size: 36px; color: #94a3b8"></i>
                    </div>
                  </div>
                  <div class="org-details-list">
                    <div class="detail-row">
                      <span class="detail-label">Business Name</span>
                      <span class="detail-value">{{ organizationInfo.name || 'N/A' }}</span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">Business Type</span>
                      <span class="detail-value">{{ formatBusinessType(settings.business_type) }}</span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">Pricing Mode</span>
                      <span class="detail-value">{{ formatPricingMode(settings.default_pricing_mode) }}</span>
                    </div>
                    <div class="detail-row">
                      <span class="detail-label">Currency</span>
                      <span class="detail-value">PHP (₱)</span>
                    </div>
                    <div v-if="organizationInfo.phone" class="detail-row">
                      <span class="detail-label">Phone</span>
                      <span class="detail-value">{{ organizationInfo.phone }}</span>
                    </div>
                    <div v-if="organizationInfo.email" class="detail-row">
                      <span class="detail-label">Email</span>
                      <span class="detail-value">{{ organizationInfo.email }}</span>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Plan Summary KPI -->
              <div class="overview-kpi-strip">
                <div class="overview-kpi">
                  <div class="overview-kpi-icon" style="background: rgba(232,103,74,0.1)">
                    <i class="bi bi-box-seam" style="color: #e8674a"></i>
                  </div>
                  <div class="overview-kpi-body">
                    <div class="overview-kpi-value">{{ currentPlan.name || 'Growth' }}</div>
                    <div class="overview-kpi-label">Current Plan</div>
                  </div>
                </div>
                <div class="overview-kpi">
                  <div class="overview-kpi-icon" style="background: rgba(16,185,129,0.1)">
                    <i class="bi bi-people" style="color: #10b981"></i>
                  </div>
                  <div class="overview-kpi-body">
                    <div class="overview-kpi-value">{{ planUsage.users.current }} / {{ planUsage.users.limit }}</div>
                    <div class="overview-kpi-label">Users</div>
                  </div>
                </div>
                <div class="overview-kpi">
                  <div class="overview-kpi-icon" style="background: rgba(59,130,246,0.1)">
                    <i class="bi bi-receipt" style="color: #3b82f6"></i>
                  </div>
                  <div class="overview-kpi-body">
                    <div class="overview-kpi-value">₱{{ formatPrice(currentPlan.price) }}</div>
                    <div class="overview-kpi-label">Monthly Cost</div>
                  </div>
                </div>
                <div class="overview-kpi">
                  <div class="overview-kpi-icon" style="background: rgba(139,92,246,0.1)">
                    <i class="bi bi-calendar-check" style="color: #8b5cf6"></i>
                  </div>
                  <div class="overview-kpi-body">
                    <div class="overview-kpi-value">{{ orgStore.subscriptionStatus === 'active' ? 'Active' : orgStore.subscriptionStatus === 'trial' ? 'Trial' : 'Inactive' }}</div>
                    <div class="overview-kpi-label">Subscription</div>
                  </div>
                </div>
              </div>
              
              <!-- Quick Actions -->
              <div class="quick-actions-row">
                <button class="quick-action-btn" @click="activeSection = 'billing'">
                  <i class="bi bi-credit-card"></i>
                  <span>Manage Plan</span>
                  <i class="bi bi-chevron-right arr"></i>
                </button>
                <button class="quick-action-btn" @click="activeSection = 'users'">
                  <i class="bi bi-people"></i>
                  <span>Manage Users</span>
                  <i class="bi bi-chevron-right arr"></i>
                </button>
                <button class="quick-action-btn" @click="activeSection = 'support'">
                  <i class="bi bi-headset"></i>
                  <span>Contact Support</span>
                  <i class="bi bi-chevron-right arr"></i>
                </button>
              </div>
            </div>
            
            <!-- Plan & Billing Section -->
            <div v-else-if="activeSection === 'billing'">
              <!-- Current Plan Overview -->
              <div class="settings-card">
                <div class="card-head">
                  <i class="bi bi-credit-card-2-front"></i>
                  <span>Your Current Plan</span>
                  <div class="plan-badge-pill" :class="currentPlan.slug">
                    {{ currentPlan.name }}
                  </div>
                </div>
                <p class="section-description">Manage your subscription and billing</p>
                
                <div class="plan-overview-grid">
                  <div class="plan-price-section">
                    <div class="plan-price-display">
                      <span class="currency">₱</span>
                      <span class="amount">{{ formatPrice(currentPlan.price) }}</span>
                      <span class="period">/ mo</span>
                    </div>
                    <div class="plan-tagline">{{ currentPlan.tagline }}</div>
                  </div>
                  
                  <div class="plan-usage-section">
                    <h3>Usage</h3>
                    <div class="usage-item">
                      <span class="usage-label">Users</span>
                      <div class="usage-bar-container">
                        <div 
                          class="usage-bar" 
                          :style="{ width: `${(planUsage.users.current / planUsage.users.limit) * 100}%` }"
                          :class="{ 'usage-warning': planUsage.users.remaining <= 1 }"
                        ></div>
                      </div>
                      <span class="usage-count">{{ planUsage.users.current }} / {{ planUsage.users.limit }}</span>
                    </div>
                    
                    <!-- Invoice Usage (only show for plans with limits) -->
                    <div class="usage-item" v-if="planUsage.invoices.limit !== null">
                      <span class="usage-label">Invoices (this month)</span>
                      <div class="usage-bar-container">
                        <div 
                          class="usage-bar" 
                          :style="{ width: `${(planUsage.invoices.current / planUsage.invoices.limit) * 100}%` }"
                          :class="{ 'usage-warning': planUsage.invoices.remaining !== null && planUsage.invoices.remaining <= 5 }"
                        ></div>
                      </div>
                      <span class="usage-count">{{ planUsage.invoices.current }} / {{ planUsage.invoices.limit }}</span>
                    </div>
                    <div class="usage-item" v-else>
                      <span class="usage-label">Invoices (this month)</span>
                      <span class="usage-count unlimited-badge">Unlimited</span>
                    </div>
                  </div>
                </div>
                
                <div class="plan-features-list">
                  <h3>What's included</h3>
                  <ul class="features-checklist">
                    <li v-for="feature in currentPlan.featureSummary" :key="feature">
                      <span class="check-icon">✓</span>
                      {{ feature }}
                    </li>
                  </ul>
                </div>
                
                <div class="plan-actions" v-if="upgradeAvailable">
                  <button class="btn btn-primary" @click="requestUpgrade(upgradeAvailable.slug || 'growth')">
                    Upgrade to {{ upgradeAvailable.name }}
                  </button>
                  <span class="upgrade-hint">
                    Get more features starting at ₱{{ formatPrice(upgradeAvailable.price) }}/mo
                  </span>
                </div>
              </div>
              
              <!-- Plan Comparison -->
              <div class="section-spacing"></div>
              <div class="settings-card">
                <h2>Compare Plans</h2>
                <p class="section-description">Choose the plan that's right for your business</p>
                
                <div class="plans-comparison">
                  <div 
                    v-for="(plan, slug) in availablePlans" 
                    :key="slug"
                    class="plan-card"
                    :class="{ 'current': slug === currentPlan.slug, 'highlight': plan.highlight }"
                  >
                    <div class="plan-card-header">
                      <span v-if="plan.highlight" class="popular-badge">Most Popular</span>
                      <h3>{{ plan.name }}</h3>
                      <div class="plan-card-price">
                        <span class="currency">₱</span>
                        <span class="amount">{{ formatPrice(plan.price) }}</span>
                        <span class="period">/ mo</span>
                      </div>
                      <div class="plan-card-tagline">{{ plan.tagline }}</div>
                    </div>
                    
                    <ul class="plan-card-features">
                      <li v-for="feature in plan.featureSummary" :key="feature">
                        <span class="check-icon">✓</span>
                        {{ feature }}
                      </li>
                    </ul>
                    
                    <div class="plan-card-action">
                      <button 
                        v-if="slug === currentPlan.slug"
                        class="btn btn-secondary"
                        disabled
                      >
                        Current Plan
                      </button>
                      <button 
                        v-else-if="isPlanHigher(slug, currentPlan.slug)"
                        class="btn btn-primary"
                        @click="requestUpgrade(slug)"
                      >
                        Upgrade
                      </button>
                      <button 
                        v-else
                        class="btn btn-outline"
                        disabled
                      >
                        —
                      </button>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Feature Comparison Table -->
              <div class="section-spacing"></div>
              <div class="settings-card">
                <h2>Feature Comparison</h2>
                <p class="section-description">Detailed breakdown of what each plan offers</p>
                
                <div class="feature-comparison-table">
                  <table>
                    <thead>
                      <tr>
                        <th>Feature</th>
                        <th v-for="(plan, slug) in availablePlans" :key="slug">
                          {{ plan.name }}
                        </th>
                      </tr>
                    </thead>
                    <tbody>
                      <template v-for="category in featureCategories" :key="category">
                        <tr class="category-row">
                          <td colspan="3">{{ category }}</td>
                        </tr>
                        <tr v-for="feature in getFeaturesByCategory(category)" :key="feature.key">
                          <td>{{ feature.label }}</td>
                          <td v-for="(plan, slug) in availablePlans" :key="slug">
                            <span v-if="feature.plans[slug]" class="feature-check">✓</span>
                            <span v-else class="feature-dash">—</span>
                          </td>
                        </tr>
                      </template>
                    </tbody>
                  </table>
                </div>
              </div>
              
              <!-- Billing History & Payment Management -->
              <div class="section-spacing"></div>
              <div class="settings-card">
                <div class="billing-header">
                  <div>
                    <h2>Billing History</h2>
                    <p class="section-description">View your payment history and manage your subscription</p>
                  </div>
                  <div class="billing-actions-header">
                    <button 
                      v-if="orgStore.subscriptionStatus === 'active' || orgStore.isTrial"
                      class="btn btn-primary btn-sm"
                      @click="showRenewModal = true"
                    >
                      {{ orgStore.isTrial ? 'Subscribe Now' : 'Renew Subscription' }}
                    </button>
                  </div>
                </div>

                <!-- Subscription Status Banner -->
                <div class="subscription-status-card" :class="'status-' + orgStore.subscriptionStatus">
                  <div class="status-info">
                    <div class="status-badge" :class="'badge-' + orgStore.subscriptionStatus">
                      {{ orgStore.subscriptionStatus === 'active' ? '● Active' : 
                         orgStore.subscriptionStatus === 'trial' ? '● Trial' :
                         orgStore.subscriptionStatus === 'past_due' ? '⚠ Past Due' :
                         orgStore.subscriptionStatus === 'cancelled' ? '✕ Cancelled' :
                         orgStore.subscriptionStatus === 'pending' ? '◌ Pending Payment' :
                         '✕ Expired' }}
                    </div>
                    <div class="status-details">
                      <span v-if="orgStore.isTrial && orgStore.subscriptionDaysRemaining > 0">
                        {{ orgStore.subscriptionDaysRemaining }} days remaining in trial
                      </span>
                      <span v-else-if="orgStore.subscriptionStatus === 'active' && subscription.paid_until">
                        Paid through {{ formatDate(subscription.paid_until) }}
                      </span>
                      <span v-else-if="orgStore.subscriptionStatus === 'pending'">
                        Complete your payment to activate your subscription
                      </span>
                      <span v-else-if="orgStore.isSubscriptionExpired">
                        Subscribe to continue using GoSevia
                      </span>
                    </div>
                  </div>
                  <div class="status-actions">
                    <button 
                      v-if="orgStore.isTrial"
                      class="btn btn-primary btn-sm"
                      @click="showRenewModal = true"
                    >
                      Subscribe Now
                    </button>
                    <button 
                      v-else-if="orgStore.isSubscriptionExpired || orgStore.subscriptionStatus === 'pending' || orgStore.subscriptionStatus === 'past_due'"
                      class="btn btn-primary btn-sm"
                      @click="showRenewModal = true"
                    >
                      {{ orgStore.subscriptionStatus === 'pending' ? 'Complete Payment' : 'Subscribe Now' }}
                    </button>
                    <button 
                      v-if="orgStore.subscriptionStatus === 'active'"
                      class="btn btn-ghost btn-sm"
                      @click="showCancelModal = true"
                    >
                      Cancel Subscription
                    </button>
                  </div>
                </div>

                <!-- Payment History Table -->
                <div v-if="billingHistory.length > 0" class="billing-table-wrapper">
                  <table class="billing-table">
                    <thead>
                      <tr>
                        <th>Date</th>
                        <th>Description</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                      </tr>
                    </thead>
                    <tbody>
                      <tr v-for="payment in billingHistory" :key="payment.id">
                        <td>{{ payment.paid_at || payment.created_at }}</td>
                        <td>
                          <div class="payment-desc">
                            <strong>{{ payment.plan_name }} Plan</strong>
                            <span class="payment-type">{{ payment.type_label }}</span>
                          </div>
                        </td>
                        <td class="amount-cell">{{ payment.formatted_amount }}</td>
                        <td>
                          <span v-if="payment.payment_method" class="payment-method">
                            {{ formatPaymentMethod(payment.payment_method) }}
                          </span>
                          <span v-else class="text-muted">—</span>
                        </td>
                        <td>
                          <span class="payment-status" :class="'status-' + payment.status">
                            {{ payment.status_label }}
                          </span>
                        </td>
                      </tr>
                    </tbody>
                  </table>
                </div>
                <div v-else class="billing-empty">
                  <div class="empty-icon">📋</div>
                  <p>No payment history yet</p>
                  <p class="text-muted">Your billing history will appear here after your first payment.</p>
                </div>
              </div>

              <!-- Cancel Subscription Modal -->
              <Teleport to="body">
                <div v-if="showCancelModal" class="modal-overlay" @click.self="showCancelModal = false">
                  <div class="modal-content cancel-modal">
                    <h3>Cancel Subscription</h3>
                    <p>Are you sure you want to cancel your subscription?</p>
                    <div class="cancel-warning">
                      <span class="warning-icon">⚠️</span>
                      <p v-if="subscription.paid_until">
                        You'll continue to have access until <strong>{{ formatDate(subscription.paid_until) }}</strong>. After that, your account will be restricted.
                      </p>
                      <p v-else>
                        Your account will be immediately restricted. You won't be able to create or edit invoices, inventory, or clients.
                      </p>
                    </div>
                    <div class="modal-actions">
                      <button class="btn btn-secondary" @click="showCancelModal = false">Keep Subscription</button>
                      <button class="btn btn-danger" @click="handleCancelSubscription" :disabled="cancelling">
                        {{ cancelling ? 'Cancelling...' : 'Yes, Cancel' }}
                      </button>
                    </div>
                  </div>
                </div>
              </Teleport>

              <!-- Renew / Subscribe Modal -->
              <Teleport to="body">
                <div v-if="showRenewModal" class="modal-overlay" @click.self="showRenewModal = false">
                  <div class="modal-content renew-modal">
                    <h3>{{ orgStore.isTrial || orgStore.isSubscriptionExpired || orgStore.subscriptionStatus === 'pending' ? 'Subscribe to GoSevia' : 
                         (currentPlan.slug && renewPlan !== currentPlan.slug) ? 'Upgrade Plan' : 'Renew Subscription' }}</h3>
                    <p class="section-description">Choose your plan and billing period</p>
                    
                    <div class="renew-plan-cards">
                      <div 
                        class="renew-plan-card"
                        :class="{ selected: renewPlan === 'basic' }"
                        @click="renewPlan = 'basic'"
                      >
                        <div class="plan-name">Basic</div>
                        <div class="plan-price">₱{{ formatPrice(availablePlans.basic?.price || 0) }}<span>/mo</span></div>
                        <ul>
                          <li>1 user</li>
                          <li>50 invoices/month</li>
                          <li>Standard reports</li>
                        </ul>
                      </div>
                      <div 
                        class="renew-plan-card highlight"
                        :class="{ selected: renewPlan === 'growth' }"
                        @click="renewPlan = 'growth'"
                      >
                        <div class="popular-tag">Most Popular</div>
                        <div class="plan-name">Growth</div>
                        <div class="plan-price">₱{{ formatPrice(availablePlans.growth?.price || 0) }}<span>/mo</span></div>
                        <ul>
                          <li>Up to 5 users</li>
                          <li>Unlimited invoices</li>
                          <li>Enhanced reports</li>
                          <li>Template editor</li>
                        </ul>
                      </div>
                    </div>

                    <div class="renew-months" v-if="!isUpgrade">
                      <label class="form-label">Billing Period</label>
                      <div class="months-options">
                        <button 
                          v-for="m in [1, 3, 6, 12]" :key="m"
                          class="month-option"
                          :class="{ active: renewMonths === m }"
                          @click="renewMonths = m"
                        >
                          {{ m }} {{ m === 1 ? 'month' : 'months' }}
                          <span v-if="m >= 6" class="save-badge">Save {{ m === 6 ? '5%' : '10%' }}</span>
                        </button>
                      </div>
                    </div>

                    <div class="renew-summary" v-if="isUpgrade && upgradePreview">
                      <div class="proration-info">
                        <small>Prorated for {{ upgradePreview.remaining_days }} remaining days in your billing cycle</small>
                      </div>
                      <div class="summary-row">
                        <span>{{ renewPlan === 'basic' ? 'Basic' : 'Growth' }} Plan ({{ upgradePreview.remaining_days }} days)</span>
                        <span>₱{{ formatPrice(upgradePreview.new_plan_cost) }}</span>
                      </div>
                      <div class="summary-row credit">
                        <span>Credit from {{ upgradePreview.current_plan }} plan ({{ upgradePreview.remaining_days }} days unused)</span>
                        <span>−₱{{ formatPrice(upgradePreview.current_plan_credit) }}</span>
                      </div>
                      <div class="summary-row">
                        <span>Subtotal</span>
                        <span>₱{{ formatPrice(upgradePreview.subtotal) }}</span>
                      </div>
                      <div class="summary-row">
                        <span>VAT ({{ upgradePreview.vat_rate }}%)</span>
                        <span>₱{{ formatPrice(upgradePreview.vat_amount) }}</span>
                      </div>
                      <div class="summary-total">
                        <span>Total</span>
                        <span>₱{{ formatPrice(upgradePreview.total) }}</span>
                      </div>
                    </div>

                    <div class="renew-summary" v-else-if="isUpgrade && loadingPreview">
                      <div class="summary-row">
                        <span>Calculating prorated price...</span>
                      </div>
                    </div>

                    <div class="renew-summary" v-else>
                      <div class="summary-row">
                        <span>{{ renewPlan === 'basic' ? 'Basic' : 'Growth' }} Plan × {{ renewMonths }} {{ renewMonths === 1 ? 'month' : 'months' }}</span>
                        <span>₱{{ formatPrice(getRenewTotal()) }}</span>
                      </div>
                      <div class="summary-total">
                        <span>Total</span>
                        <span>₱{{ formatPrice(getRenewTotal()) }}</span>
                      </div>
                    </div>

                    <div class="modal-actions">
                      <button class="btn btn-secondary" @click="showRenewModal = false">Cancel</button>
                      <button class="btn btn-primary" @click="handleCheckout" :disabled="checkingOut || (isUpgrade && loadingPreview)">
                        {{ checkingOut ? 'Processing...' : '🔒 Proceed to Payment' }}
                      </button>
                    </div>

                    <p class="payment-note">
                      <span class="lock-icon">🔒</span>
                      Secure payment powered by HitPay. Supports GCash, GrabPay, Maya, and credit/debit cards.
                    </p>
                  </div>
                </div>
              </Teleport>
            </div>
            
            <!-- Module Toggles -->
            <div v-else-if="activeSection === 'modules'">
              <div class="settings-card">
                <div class="card-head">
                  <i class="bi bi-toggles"></i>
                  <span>Module Configuration</span>
                </div>
                <p class="section-description">Enable or disable features for your organization.</p>
                
                <div class="module-grid">
                  <div class="module-card" :class="{ enabled: settings.invoices_enabled }">
                    <div class="module-icon-wrap" style="background: rgba(232,103,74,0.1)">
                      <i class="bi bi-receipt" style="color: #e8674a"></i>
                    </div>
                    <div class="module-info">
                      <div class="module-name">Invoice Management</div>
                      <div class="module-desc">Create, edit, and manage invoices</div>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.invoices_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                  
                  <div class="module-card" :class="{ enabled: settings.customer_reports_enabled }">
                    <div class="module-icon-wrap" style="background: rgba(59,130,246,0.1)">
                      <i class="bi bi-bar-chart-line" style="color: #3b82f6"></i>
                    </div>
                    <div class="module-info">
                      <div class="module-name">Customer Reports</div>
                      <div class="module-desc">Detailed customer analytics and reporting</div>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.customer_reports_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                  
                  <div class="module-card" :class="{ enabled: settings.invoice_customization_enabled }">
                    <div class="module-icon-wrap" style="background: rgba(139,92,246,0.1)">
                      <i class="bi bi-palette" style="color: #8b5cf6"></i>
                    </div>
                    <div class="module-info">
                      <div class="module-name">Invoice Customization</div>
                      <div class="module-desc">Custom pricing and invoice modifications</div>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.invoice_customization_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Inventory Settings -->
            <div v-else-if="activeSection === 'inventory-settings'">
              <div class="settings-card">
                <h2>Inventory Settings</h2>
                <p class="section-description">Configure inventory tracking and alerts.</p>
                
                <div class="settings-form">
                  <div class="info-note">
                    <i class="bi bi-info-circle"></i>
                    <div>
                      <strong>Low-stock alerts</strong> use each product's <strong>Reorder Level</strong>. Products without a reorder level will fall back to the <strong>Default Low Stock Threshold</strong> below.
                    </div>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Default Low Stock Threshold</label>
                    <input 
                      v-model.number="settings.default_low_stock_threshold" 
                      type="number"
                      min="0"
                      max="99999"
                      class="form-control"
                      placeholder="10"
                      @change="updateSettings"
                    />
                    <p class="help-text">Products without a Reorder Level will use this value to trigger low stock alerts</p>
                  </div>
                  
                  <div class="divider"></div>
                  
                  <div class="form-group">
                    <label class="form-label">Business Type</label>
                    <select v-model="settings.business_type" @change="updateSettings" class="form-control">
                      <option value="service">Service-Based</option>
                      <option value="product">Product-Based</option>
                      <option value="mixed">Mixed (Service + Product)</option>
                    </select>
                    <p class="help-text">Controls inventory labels, unit options, CSV templates, and how deductions are handled</p>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Default Pricing Mode</label>
                    <select v-model="settings.default_pricing_mode" @change="updateSettings" class="form-control">
                      <option value="fixed">Fixed Pricing</option>
                      <option value="flex">Flexible Pricing</option>
                    </select>
                    <p class="help-text">Fixed pricing uses preset rates, flexible allows custom pricing</p>
                  </div>
                  
                  <div class="divider"></div>
                  
                  <h3 class="subsection-title">Email Notifications</h3>
                  
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Enable low stock email alerts</label>
                      <p class="toggle-description">Receive email notifications when items fall below the threshold</p>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.low_stock_alerts_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                  
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Enable invoice status alerts</label>
                      <p class="toggle-description">Receive email notifications for invoice status changes</p>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.invoice_status_alerts_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Invoice Settings -->
            <div v-else-if="activeSection === 'invoicing-settings'">
              <div class="settings-card">
                <h2>Invoice Settings</h2>
                <p class="section-description">Configure invoice defaults and notifications.</p>
                
                <div class="settings-form">
                  <div class="form-group">
                    <label class="form-label">Default Tax Rate (%)</label>
                    <div class="tax-input-group">
                      <input 
                        type="number" 
                        v-model.number="settings.default_tax_rate" 
                        @change="updateSettings"
                        class="form-control tax-input"
                        min="0"
                        max="100"
                        step="0.01"
                      />
                      <span class="tax-suffix">%</span>
                    </div>
                    <p class="help-text">Default tax rate applied to new invoice line items. Philippine VAT standard is 12%.</p>
                  </div>
                  
                  <div class="divider"></div>
                  
                  <div class="form-group">
                    <label class="form-label">Active Invoice Template</label>
                    <select v-model="settings.active_invoice_template" @change="updateSettings" class="form-control">
                      <option value="default">Default</option>
                      <option value="classic">Classic</option>
                      <option value="modern">Modern</option>
                      <option value="minimal">Minimal</option>
                    </select>
                    <p class="help-text">Default template for new invoices</p>
                  </div>
                  
                  <div class="divider"></div>
                  
                  <h3 class="subsection-title">Email Notifications</h3>
                  
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Invoice status alerts</label>
                      <p class="toggle-description">Receive notifications when invoice status changes</p>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.invoice_status_alerts_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                  
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Due date reminders</label>
                      <p class="toggle-description">Send email alerts for upcoming due dates (Growth plan)</p>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.due_date_reminders_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                  
                  <div class="divider"></div>
                  
                  <div class="form-actions">
                    <button class="btn btn-primary" @click="updateSettings">
                      Save Invoice Settings
                    </button>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Report Settings -->
            <div v-else-if="activeSection === 'reports-settings'">
              <div class="settings-card">
                <h2>Report Settings</h2>
                <p class="section-description">Configure reporting preferences and export options.</p>
                
                <div class="settings-form">
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Enhanced reports</label>
                      <p class="toggle-description">Access advanced reports (Growth plan feature)</p>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.enhanced_reports_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                  
                  <div class="divider"></div>
                  
                  <h3 class="subsection-title">Export Options</h3>
                  
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Enable CSV export</label>
                      <p class="toggle-description">Allow exporting reports to CSV format</p>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.csv_export_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                  
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Enable bulk import</label>
                      <p class="toggle-description">Allow bulk importing data via CSV</p>
                    </div>
                    <label class="toggle-switch">
                      <input 
                        type="checkbox" 
                        v-model="settings.bulk_import_enabled"
                        @change="updateSettings"
                      />
                      <span class="toggle-slider"></span>
                    </label>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Contact Support -->
            <div v-else-if="activeSection === 'support'">
              <div class="settings-card">
                <h2>Contact Support</h2>
                <p class="section-description">Get help from our support team.</p>
                
                <div class="support-info">
                  <div class="support-email-badge">
                    <span class="email-icon">📧</span>
                    <div class="email-details">
                      <span class="email-label">Email:</span>
                      <a href="mailto:support@gosevia.com" class="email-link">support@gosevia.com</a>
                    </div>
                  </div>
                </div>
                
                <div class="divider"></div>
                
                <div class="support-form">
                  <div class="form-group">
                    <label class="form-label">Your Email *</label>
                    <input 
                      type="email" 
                      v-model="supportForm.email"
                      class="form-control"
                      placeholder="your@email.com"
                      required
                    >
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Inquiry Subject *</label>
                    <select v-model="supportForm.subject" class="form-control" required>
                      <option value="">Select a topic...</option>
                      <option value="billing">Billing & Subscription</option>
                      <option value="technical">Technical Issue</option>
                      <option value="feature">Feature Request</option>
                      <option value="account">Account & Login</option>
                      <option value="feedback">General Feedback</option>
                      <option value="other">Other</option>
                    </select>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Additional Feedback *</label>
                    <textarea 
                      v-model="supportForm.message"
                      class="form-control textarea"
                      rows="5"
                      placeholder="Please describe your issue or feedback in detail..."
                      required
                    ></textarea>
                    <p class="help-text">Provide as much detail as possible to help us assist you better</p>
                  </div>
                  
                  <button 
                    class="btn btn-primary"
                    @click="submitSupportRequest"
                    :disabled="sendingSupport || !supportForm.email || !supportForm.subject || !supportForm.message"
                  >
                    {{ sendingSupport ? 'Sending...' : 'Submit Request' }}
                  </button>
                </div>
              </div>
            </div>
            
            
            <!-- User Management Section -->
            <div v-else-if="activeSection === 'users'">
              <div class="settings-card">
                <div class="card-head">
                  <i class="bi bi-people"></i>
                  <span>Team Members</span>
                  <div class="user-limit-pill" :class="{ 'at-limit': planUsage.users.remaining === 0 }">
                    {{ planUsage.users.current }} / {{ planUsage.users.limit }}
                  </div>
                </div>
                <p class="section-description">Manage team members and their access levels.</p>
                
                <!-- Plan Limit Warning -->
                <div v-if="planUsage.users.remaining === 0" class="um-limit-banner">
                  <i class="bi bi-exclamation-triangle-fill"></i>
                  <div class="um-limit-text">
                    <strong>User limit reached</strong>
                    <span>Your {{ currentPlan.name }} plan allows {{ planUsage.users.limit }} user(s).</span>
                  </div>
                  <button class="btn btn-primary btn-sm" @click="activeSection = 'billing'">
                    Upgrade
                  </button>
                </div>
                
                <!-- Users Loading -->
                <div v-if="usersLoading" class="loading-users">
                  <div class="spinner"></div>
                  <p>Loading users...</p>
                </div>
                
                <!-- Current Users List -->
                <div v-else class="um-user-list">
                  <div 
                    v-for="user in users" 
                    :key="user.id" 
                    class="um-user-row"
                    :class="{ 'is-you': user.email === userProfile.email }"
                  >
                    <div class="um-avatar">
                      {{ user.name ? user.name.charAt(0).toUpperCase() : 'U' }}
                    </div>
                    <div class="um-info">
                      <div class="um-name">
                        {{ user.name }}
                        <span v-if="user.email === userProfile.email" class="um-you-tag">You</span>
                        <span v-if="user.status === 'pending'" class="um-pending-tag">Pending</span>
                      </div>
                      <div class="um-email">{{ user.email }}</div>
                    </div>
                    
                    <!-- Role badge for current user (not editable) -->
                    <div v-if="user.email === userProfile.email" class="um-role-badge admin">
                      {{ user.role_label || 'Admin' }}
                    </div>
                    
                    <!-- Role selector for other users -->
                    <template v-else>
                      <button
                        v-if="user.status === 'pending'"
                        class="um-btn-resend"
                        @click="resendInvitation(user)"
                        title="Resend invitation email"
                        :disabled="resendingInvite === user.id"
                      >
                        <i class="bi bi-envelope-arrow-up"></i>
                        {{ resendingInvite === user.id ? 'Sending...' : 'Resend' }}
                      </button>
                      <select 
                        :value="user.role"
                        @change="promptRoleChange(user, $event.target.value); $event.target.value = user.role"
                        class="um-role-select"
                        :disabled="currentPlan.slug === 'basic'"
                        :title="currentPlan.slug === 'basic' ? 'Upgrade to Growth to manage user roles' : 'Change user role'"
                      >
                        <option value="admin">Admin</option>
                        <option value="staff">Staff</option>
                      </select>
                      <button 
                        class="um-btn-remove" 
                        @click="confirmDeleteUser(user)"
                        title="Remove user"
                        :disabled="currentPlan.slug === 'basic'"
                      >
                        <i class="bi bi-x-lg"></i>
                      </button>
                    </template>
                  </div>
                  
                  <!-- Empty state -->
                  <div v-if="users.length <= 1" class="um-empty">
                    <i class="bi bi-person-plus" style="font-size: 28px; color: #cbd5e1"></i>
                    <p>No team members added yet.</p>
                  </div>
                </div>
                
                <!-- Add User -->
                <div class="um-add-row">
                  <button 
                    class="btn btn-primary"
                    :disabled="planUsage.users.remaining === 0"
                    @click="showAddUserModal"
                  >
                    <i class="bi bi-plus-lg"></i> Add User
                  </button>
                  <span v-if="planUsage.users.remaining > 0" class="um-slots-hint">
                    {{ planUsage.users.remaining }} slot{{ planUsage.users.remaining > 1 ? 's' : '' }} available
                  </span>
                  <span v-else class="um-slots-hint upgrade">
                    <a href="#" @click.prevent="activeSection = 'billing'">Upgrade</a> to add more
                  </span>
                </div>
              </div>
              
              <!-- User Roles Configuration -->
              <div class="section-spacing"></div>
              <div class="settings-card">
                <div class="section-header">
                  <div>
                    <h2>User Roles</h2>
                    <p class="section-description">Configure permission levels for each role</p>
                  </div>
                  <div v-if="currentPlan.slug === 'basic'" class="upgrade-badge-inline">
                    <span class="lock-icon">🔒</span>
                    <span>Growth Plan Feature</span>
                  </div>
                </div>
                
                <div class="roles-permissions">
                  <!-- Admin Role -->
                  <div class="role-permissions-card">
                    <div class="role-header">
                      <div class="role-icon-lg">👑</div>
                      <div class="role-title">
                        <h3>Admin</h3>
                        <p>Full access to all features and settings</p>
                      </div>
                    </div>
                    <div class="permissions-list">
                      <div class="permission-item always-on">
                        <span class="permission-name">Dashboard Access</span>
                        <span class="permission-status enabled">Always On</span>
                      </div>
                      <div class="permission-item always-on">
                        <span class="permission-name">Inventory Management</span>
                        <span class="permission-status enabled">Always On</span>
                      </div>
                      <div class="permission-item always-on">
                        <span class="permission-name">Client Management</span>
                        <span class="permission-status enabled">Always On</span>
                      </div>
                      <div class="permission-item always-on">
                        <span class="permission-name">Invoice Management</span>
                        <span class="permission-status enabled">Always On</span>
                      </div>
                      <div class="permission-item always-on">
                        <span class="permission-name">Reports & Analytics</span>
                        <span class="permission-status enabled">Always On</span>
                      </div>
                      <div class="permission-item always-on">
                        <span class="permission-name">Settings & Configuration</span>
                        <span class="permission-status enabled">Always On</span>
                      </div>
                      <div class="permission-item always-on">
                        <span class="permission-name">User Management</span>
                        <span class="permission-status enabled">Always On</span>
                      </div>
                    </div>
                  </div>
                  
                  <!-- Staff Role -->
                  <div class="role-permissions-card" :class="{ 'locked': currentPlan.slug === 'basic' }">
                    <div class="role-header">
                      <div class="role-icon-lg">👤</div>
                      <div class="role-title">
                        <h3>Staff</h3>
                        <p>Customizable access for team members</p>
                      </div>
                      <span v-if="currentPlan.slug === 'basic'" class="plan-badge">Growth</span>
                    </div>
                    <div class="permissions-list">
                      <div class="permission-item always-on">
                        <span class="permission-name">Dashboard Access</span>
                        <span class="permission-status enabled">Always On</span>
                      </div>
                      <div class="permission-item">
                        <span class="permission-name">Inventory Management</span>
                        <label class="toggle-switch">
                          <input 
                            type="checkbox" 
                            v-model="rolePermissions.staff.inventory"
                            :disabled="currentPlan.slug === 'basic'"
                            @change="saveRolePermissions"
                          />
                          <span class="toggle-slider"></span>
                        </label>
                      </div>
                      <div class="permission-item">
                        <span class="permission-name">Client Management</span>
                        <label class="toggle-switch">
                          <input 
                            type="checkbox" 
                            v-model="rolePermissions.staff.clients"
                            :disabled="currentPlan.slug === 'basic'"
                            @change="saveRolePermissions"
                          />
                          <span class="toggle-slider"></span>
                        </label>
                      </div>
                      <div class="permission-item">
                        <span class="permission-name">Invoice Management</span>
                        <label class="toggle-switch">
                          <input 
                            type="checkbox" 
                            v-model="rolePermissions.staff.invoices"
                            :disabled="currentPlan.slug === 'basic'"
                            @change="saveRolePermissions"
                          />
                          <span class="toggle-slider"></span>
                        </label>
                      </div>
                      <div class="permission-item disabled-perm">
                        <span class="permission-name">Reports & Analytics</span>
                        <span class="permission-status disabled">Admin Only</span>
                      </div>
                      <div class="permission-item disabled-perm">
                        <span class="permission-name">Settings & Configuration</span>
                        <span class="permission-status disabled">Admin Only</span>
                      </div>
                      <div class="permission-item disabled-perm">
                        <span class="permission-name">User Management</span>
                        <span class="permission-status disabled">Admin Only</span>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <!-- Invoice Templates Section -->
            <div v-else-if="activeSection === 'templates'">
              <div class="settings-card">
                <div class="section-header">
                  <div>
                    <h2>Invoice Templates</h2>
                    <p class="section-description">Customize how your invoices look to clients.</p>
                  </div>
                  <div v-if="!canEditTemplates" class="upgrade-badge-inline">
                    <span class="lock-icon">🔒</span>
                    <span>Growth Plan Feature</span>
                  </div>
                </div>
                
                <!-- Loading State -->
                <div v-if="templatesLoading" class="loading-templates">
                  <div class="spinner"></div>
                  <p>Loading templates...</p>
                </div>
                
                <!-- Templates Grid -->
                <div v-else class="templates-grid">
                  <div
                    v-for="template in templates"
                    :key="template.id"
                    :class="['template-card', { 'active': activeTemplateId === template.id, 'customized': template.is_customized }]"
                    @click="canEditTemplates && selectTemplate(template)"
                  >
                    <div class="template-preview" :style="{ borderColor: template.config?.primary_color || '#1a365d' }">
                      <div class="template-preview-inner" :style="{ background: template.config?.primary_color || '#1a365d' }">
                        <span class="preview-icon">📄</span>
                        <span class="preview-name">{{ template.name }}</span>
                      </div>
                      <div v-if="activeTemplateId === template.id" class="active-badge">Active</div>
                      <div v-if="template.is_customized" class="customized-badge">Customized</div>
                    </div>
                    <div class="template-info">
                      <h4>{{ template.name }}</h4>
                      <p>{{ template.description }}</p>
                    </div>
                    <div class="template-actions">
                      <button 
                        v-if="activeTemplateId !== template.id"
                        class="btn btn-sm btn-outline"
                        :disabled="!canEditTemplates"
                        @click.stop="activateTemplate(template.id)"
                      >
                        Use This
                      </button>
                      <button 
                        class="btn btn-sm btn-primary"
                        :disabled="!canEditTemplates"
                        @click.stop="openTemplateEditor(template)"
                      >
                        {{ canEditTemplates ? 'Customize' : '🔒 Customize' }}
                      </button>
                    </div>
                  </div>
                </div>
                
                <!-- Upgrade Prompt for Basic Users -->
                <div v-if="!canEditTemplates" class="upgrade-prompt">
                  <div class="upgrade-prompt-content">
                    <h3>✨ Unlock Template Customization</h3>
                    <p>Upgrade to Growth to customize invoice colors, fonts, and add your logo.</p>
                    <ul class="upgrade-features-list">
                      <li>🎨 Customize colors and fonts</li>
                      <li>📝 Multiple template designs</li>
                      <li>🖼 Add your business logo</li>
                      <li>📄 Professional invoice appearance</li>
                    </ul>
                    <button class="btn btn-primary" @click="activeSection = 'billing'">
                      Upgrade to Growth
                    </button>
                  </div>
                </div>
              </div>
              
              <!-- Template Editor Modal -->
              <div v-if="showTemplateEditor" class="modal-overlay">
                <div class="modal-container template-editor-modal">
                  <div class="modal-header">
                    <h2>Customize {{ editingTemplate?.name }} Template</h2>
                    <button class="modal-close" @click="closeTemplateEditor">&times;</button>
                  </div>
                  
                  <div class="modal-body template-editor-body">
                    <!-- Editor Controls -->
                    <div class="editor-controls">
                      <div v-if="editingTemplate?.id !== 'classic'" class="control-section">
                        <h4>Colors</h4>
                        <div class="color-input">
                          <label>Primary Color</label>
                          <div class="color-picker">
                            <input type="color" v-model="templateConfig.primary_color" />
                            <span>{{ templateConfig.primary_color }}</span>
                          </div>
                        </div>
                        <div class="color-input">
                          <label>Secondary Color</label>
                          <div class="color-picker">
                            <input type="color" v-model="templateConfig.secondary_color" />
                            <span>{{ templateConfig.secondary_color }}</span>
                          </div>
                        </div>

                      </div>
                      
                      <div class="control-section">
                        <h4>Typography</h4>
                        <div class="select-input">
                          <label>Font Family</label>
                          <select v-model="templateConfig.font_family">
                            <option value="Inter, sans-serif">Inter</option>
                            <option value="Poppins, sans-serif">Poppins</option>
                            <option value="Roboto, sans-serif">Roboto</option>
                            <option value="Open Sans, sans-serif">Open Sans</option>
                            <option value="Georgia, serif">Georgia</option>
                          </select>
                        </div>
                      </div>
                      
                      <div class="control-section">
                        <h4>Table Style</h4>
                        <div class="radio-group">
                          <label class="radio-option">
                            <input type="radio" v-model="templateConfig.table_style" value="bordered" />
                            <span>Bordered</span>
                          </label>
                          <label class="radio-option">
                            <input type="radio" v-model="templateConfig.table_style" value="minimal" />
                            <span>Minimal</span>
                          </label>
                          <label class="radio-option">
                            <input type="radio" v-model="templateConfig.table_style" value="striped" />
                            <span>Striped</span>
                          </label>
                        </div>
                      </div>
                      
                      <div v-if="editingTemplate?.id !== 'classic'" class="control-section">
                        <h4>Logo</h4>
                        <label class="toggle-option">
                          <input type="checkbox" v-model="templateConfig.show_logo" />
                          <span>Show organization logo on invoice</span>
                        </label>
                        <p class="hint-text">Upload your logo in Settings → Overview</p>
                      </div>
                    </div>
                    
                    <!-- Preview -->
                    <div class="editor-preview">
                      <h4>Preview</h4>
                      <div class="preview-frame" :style="{ fontFamily: templateConfig.font_family }">
                        <!-- Header -->
                        <div class="pv-header" :style="{ borderBottomColor: templateConfig.primary_color }">
                          <div class="pv-header-left">
                            <img v-if="templateConfig.show_logo && organizationInfo.logo_url" :src="organizationInfo.logo_url" class="pv-logo" alt="Logo" />
                            <div class="pv-company" :style="{ color: templateConfig.primary_color }">{{ organizationInfo.name || 'Your Company' }}</div>
                            <div class="pv-company-info">
                              <span v-if="organizationInfo.address">{{ organizationInfo.address }}<br></span>
                              <span v-if="organizationInfo.phone">{{ organizationInfo.phone }}<br></span>
                              <span v-if="organizationInfo.email">{{ organizationInfo.email }}</span>
                            </div>
                          </div>
                          <div class="pv-header-right">
                            <div class="pv-title" :style="{ color: templateConfig.primary_color }">INVOICE</div>
                            <div class="pv-subtitle">#INV-000001</div>
                          </div>
                        </div>

                        <!-- Info Section -->
                        <div class="pv-info-section">
                          <div class="pv-info-box">
                            <div class="pv-info-label" :style="{ color: templateConfig.secondary_color }">Bill To</div>
                            <div class="pv-info-value"><strong>Sample Client</strong><br>sample@email.com<br>+63 912 345 6789</div>
                          </div>
                          <div class="pv-info-box">
                            <div class="pv-info-label" :style="{ color: templateConfig.secondary_color }">Invoice Date</div>
                            <div class="pv-info-value"><strong>Mar 9, 2026</strong></div>
                          </div>
                          <div class="pv-info-box">
                            <div class="pv-info-label" :style="{ color: templateConfig.secondary_color }">Due Date</div>
                            <div class="pv-info-value"><strong>Apr 8, 2026</strong></div>
                          </div>
                          <div class="pv-info-box">
                            <div class="pv-info-label" :style="{ color: templateConfig.secondary_color }">Terms</div>
                            <div class="pv-info-value"><strong>Net 30 Days</strong></div>
                          </div>
                        </div>

                        <!-- Items Table -->
                        <table class="pv-table" :class="'style-' + templateConfig.table_style">
                          <thead>
                            <tr :style="{ background: templateConfig.primary_color + '15', color: templateConfig.primary_color, borderBottomColor: templateConfig.primary_color }">
                              <th class="text-left">Item</th>
                              <th>Qty</th>
                              <th>Unit Price</th>
                              <th>Tax</th>
                              <th class="text-right">Amount</th>
                            </tr>
                          </thead>
                          <tbody>
                            <tr><td class="text-left">Sample Product</td><td>2</td><td>₱500.00</td><td>12%</td><td class="text-right">₱1,120.00</td></tr>
                            <tr><td class="text-left">Another Item</td><td>1</td><td>₱250.00</td><td>12%</td><td class="text-right">₱280.00</td></tr>
                          </tbody>
                        </table>

                        <!-- Totals -->
                        <div class="pv-totals">
                          <div class="pv-totals-spacer"></div>
                          <div class="pv-totals-box">
                            <div class="pv-t-row"><span>Subtotal</span><span>₱1,250.00</span></div>
                            <div class="pv-t-row"><span>Tax</span><span>₱150.00</span></div>
                            <div class="pv-t-row pv-t-grand" :style="{ color: templateConfig.primary_color, borderTopColor: templateConfig.primary_color }">
                              <span>Total Due</span><span>₱1,400.00</span>
                            </div>
                          </div>
                        </div>

                        <!-- Footer -->
                        <div class="pv-footer">
                          <p>Thank you for your business!</p>
                          <p>Powered by <strong :style="{ color: templateConfig.primary_color }">GoSevia</strong></p>
                        </div>
                      </div>
                    </div>
                  </div>
                  
                  <div class="modal-footer">
                    <button class="btn btn-outline" @click="resetTemplateConfig">Reset to Default</button>
                    <div class="footer-actions">
                      <button class="btn btn-secondary" @click="closeTemplateEditor">Cancel</button>
                      <button class="btn btn-primary" @click="saveTemplateConfig" :disabled="savingTemplate">
                        {{ savingTemplate ? 'Saving...' : 'Save Changes' }}
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
          
        </div>
      </div>
    </main>
    
    <!-- Organization Edit Modal -->
    <div v-if="showOrgEditModal" class="modal-overlay" @click.self="closeOrgEditModal">
      <div class="modal-container org-edit-modal">
        <div class="modal-header">
          <h2>Edit Organization</h2>
          <button class="modal-close" @click="closeOrgEditModal">&times;</button>
        </div>
        
        <div class="modal-body">
          <!-- Logo Upload Section -->
          <div class="form-section">
            <h3>Organization Logo</h3>
            <p class="section-hint">This logo will appear on your invoices and documents.</p>
            
            <div class="logo-upload-area">
              <div 
                class="logo-preview"
                :class="{ 'has-logo': orgEditForm.logo_preview }"
              >
                <img 
                  v-if="orgEditForm.logo_preview" 
                  :src="orgEditForm.logo_preview" 
                  alt="Organization Logo" 
                />
                <div v-else class="logo-placeholder">
                  <span class="placeholder-icon">🏢</span>
                  <span class="placeholder-text">No logo</span>
                </div>
              </div>
              
              <div class="logo-actions">
                <label class="btn btn-secondary upload-btn">
                  <input 
                    type="file" 
                    accept="image/png,image/jpeg,image/jpg,image/gif,image/svg+xml"
                    @change="handleLogoUpload"
                    hidden
                  />
                  📤 Upload Logo
                </label>
                <button 
                  v-if="orgEditForm.logo_preview" 
                  class="btn btn-outline-danger"
                  @click="removeLogo"
                >
                  🗑️ Remove
                </button>
                <p class="upload-hint">PNG, JPG, or SVG. Max 2MB. Recommended: 200x200px</p>
              </div>
            </div>
          </div>
          
          <!-- Organization Details -->
          <div class="form-section">
            <h3>Business Details</h3>
            
            <div class="form-group">
              <label for="org-name">Organization Name *</label>
              <input 
                type="text" 
                id="org-name"
                v-model="orgEditForm.name"
                placeholder="Enter organization name"
                class="form-control"
              />
            </div>
            
            <div class="form-group">
              <label for="org-address">Business Address</label>
              <textarea 
                id="org-address"
                v-model="orgEditForm.address"
                placeholder="Enter business address"
                class="form-control"
                rows="3"
              ></textarea>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <label for="org-phone">Phone Number</label>
                <input 
                  type="tel" 
                  id="org-phone"
                  v-model="orgEditForm.phone"
                  placeholder="+63 XXX XXX XXXX"
                  class="form-control"
                />
              </div>
              
              <div class="form-group">
                <label for="org-email">Business Email</label>
                <input 
                  type="email" 
                  id="org-email"
                  v-model="orgEditForm.email"
                  placeholder="contact@business.com"
                  class="form-control"
                />
              </div>
            </div>
            
            <div class="form-row">
              <div class="form-group">
                <label for="org-tin">TIN / Tax ID</label>
                <input 
                  type="text" 
                  id="org-tin"
                  v-model="orgEditForm.tin"
                  placeholder="XXX-XXX-XXX-XXX"
                  class="form-control"
                />
              </div>
              
              <div class="form-group">
                <label for="org-website">Website</label>
                <input 
                  type="url" 
                  id="org-website"
                  v-model="orgEditForm.website"
                  placeholder="https://www.example.com"
                  class="form-control"
                />
              </div>
            </div>
          </div>
        </div>
        
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeOrgEditModal">Cancel</button>
          <button 
            class="btn btn-primary" 
            @click="saveOrganization"
            :disabled="savingOrg"
          >
            {{ savingOrg ? 'Saving...' : 'Save Changes' }}
          </button>
        </div>
      </div>
    </div>
    
    <!-- Role Change Confirmation Modal -->
    <div v-if="roleChangeTarget" class="modal-overlay" @click.self="roleChangeTarget = null">
      <div class="modal-container" style="max-width: 420px">
        <div class="modal-header">
          <h2>Change User Role</h2>
          <button class="modal-close" @click="roleChangeTarget = null">&times;</button>
        </div>
        <div class="modal-body">
          <p style="margin:0 0 8px; color:#374151">
            Change <strong>{{ roleChangeTarget?.user?.name }}</strong>'s role from
            <strong>{{ roleChangeTarget?.user?.role === 'admin' ? 'Admin' : 'Staff' }}</strong> to
            <strong>{{ roleChangeTarget?.newRole === 'admin' ? 'Admin' : 'Staff' }}</strong>?
          </p>
          <p v-if="roleChangeTarget?.newRole === 'admin'" style="margin:0; font-size:13px; color:#6b7280">
            Admins have full access to settings, billing, and user management.
          </p>
          <p v-else style="margin:0; font-size:13px; color:#6b7280">
            Staff members have limited access based on your permission configuration.
          </p>
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="roleChangeTarget = null">Cancel</button>
          <button class="btn btn-primary" @click="confirmRoleChange" :disabled="roleChangeLoading">
            {{ roleChangeLoading ? 'Updating...' : 'Confirm' }}
          </button>
        </div>
      </div>
    </div>

    <!-- Add User Modal -->
    <div v-if="showUserModal" class="modal-overlay">
      <div class="modal-container user-modal">
        <div class="modal-header">
          <h2>{{ editingUser ? 'Edit User' : 'Add New User' }}</h2>
          <button class="modal-close" @click="closeUserModal">&times;</button>
        </div>
        
        <div class="modal-body">
          <!-- Error message -->
          <div v-if="error" class="error-alert">
            <span class="error-icon">⚠️</span>
            {{ error }}
          </div>
          
          <!-- Success Message (after user creation) -->
          <div v-if="invitationSent" class="tp-success-box">
            <div class="tp-success-header">
              <svg class="tp-check-icon" width="20" height="20" viewBox="0 0 20 20" fill="none"><circle cx="10" cy="10" r="9" fill="#16a34a"/><path d="M6.5 10.5l2.5 2.5 5-5" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
              <span>User created & invitation email sent!</span>
            </div>
            <p class="tp-success-desc">An invitation email has been sent to <strong>{{ userForm.email }}</strong>. The user will receive a link to set up their password.</p>
          </div>
          
          <!-- User Form -->
          <div v-if="!invitationSent">
            <div class="form-group">
              <label for="user-name">Full Name *</label>
              <input 
                type="text" 
                id="user-name"
                v-model="userForm.name"
                placeholder="Enter full name"
                class="form-control"
                required
              />
            </div>
            
            <div class="form-group">
              <label for="user-email">Email Address *</label>
              <input 
                type="email" 
                id="user-email"
                v-model="userForm.email"
                placeholder="juandelacruz@gmail.com"
                class="form-control"
                required
                :disabled="editingUser"
              />
              <small class="form-hint">This will be their login email.</small>
            </div>
            
            <div class="form-group">
              <label for="user-role">Role *</label>
              <div class="role-selector">
                <label class="role-option" :class="{ active: userForm.role === 'admin' }">
                  <input type="radio" v-model="userForm.role" value="admin" />
                  <div class="role-content">
                    <span class="role-icon">👑</span>
                    <div class="role-details">
                      <strong>Admin</strong>
                      <span>Full access to all features and settings</span>
                    </div>
                  </div>
                </label>
                <label class="role-option" :class="{ active: userForm.role === 'staff' }">
                  <input type="radio" v-model="userForm.role" value="staff" />
                  <div class="role-content">
                    <span class="role-icon">👤</span>
                    <div class="role-details">
                      <strong>Staff</strong>
                      <span>Manage inventory, clients, and invoices</span>
                    </div>
                  </div>
                </label>
              </div>
            </div>
            
            <div v-if="!editingUser" class="form-group">
              <div class="invite-note">
                <i class="bi bi-envelope-check"></i>
                <span>An invitation email will be sent to this address. The user will set their own password.</span>
              </div>
            </div>
          </div>
        </div>
        
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeUserModal">
            {{ invitationSent ? 'Close' : 'Cancel' }}
          </button>
          <button 
            v-if="!invitationSent"
            class="btn btn-primary" 
            @click="saveUser"
            :disabled="savingUser || !userForm.name || !userForm.email"
          >
            {{ savingUser ? 'Sending Invite...' : (editingUser ? 'Update User' : 'Send Invitation') }}
          </button>
        </div>
      </div>
    </div>
    <!-- ── Toasts (teleported to body like all other pages) ── -->
    <Teleport to="body">
      <Transition name="gs-toast">
        <div v-if="successMessage" class="gs-toast gs-toast-success">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/><path d="M5.5 8l2 2 3.5-3.5" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
          {{ successMessage }}
        </div>
      </Transition>
      <Transition name="gs-toast">
        <div v-if="error" class="gs-toast gs-toast-error">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none"><circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.4"/><path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.4" stroke-linecap="round"/></svg>
          {{ error }}
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import { useOrganizationStore } from '../stores/organization.js'
import ApiService from '../services/api.js'
import { PLAN_HIERARCHY, getPlanComparison } from '../utils/plans.js'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()
const orgStore = useOrganizationStore()
const subscription = computed(() => orgStore.subscription)
const isStaff = computed(() => authStore.userRole === 'staff')

// Reactive data
const loading = ref(true)
const error = ref(null)
const successMessage = ref('')
const activeSection = ref('overview')

const sectionTitle = computed(() => {
  const titles = {
    'overview': 'Organization Overview',
    'billing': 'Plan & Billing',
    'modules': 'Module Toggles',
    'users': 'User Management',
    'inventory-settings': 'Inventory Settings',
    'invoicing-settings': 'Invoicing Settings',
    'templates': 'Invoice Templates',
    'reports-settings': 'Reports Settings',
    'support': 'Contact Support'
  }
  return titles[activeSection.value] || 'Settings'
})

const showOrgEditModal = ref(false)
const savingOrg = ref(false)

// Role change confirmation
const roleChangeTarget = ref(null)
const roleChangeLoading = ref(false)

// Billing & Subscription state
const billingHistory = ref([])
const billingLoading = ref(false)
const showCancelModal = ref(false)
const showRenewModal = ref(false)
const cancelling = ref(false)
const checkingOut = ref(false)
const renewPlan = ref('growth')
const renewMonths = ref(1)
const upgradePreview = ref(null)
const loadingPreview = ref(false)

// User management state
const users = ref([])
const usersLoading = ref(false)
const showUserModal = ref(false)
const savingUser = ref(false)
const userForm = ref({
  name: '',
  email: '',
  role: 'staff',
  password: ''
})
const editingUser = ref(null)
const invitationSent = ref(false)
const resendingInvite = ref(null)

// Role permissions state
const rolePermissions = ref({
  staff: {
    inventory: true,
    clients: true,
    invoices: true,
    reports: false
  }
})

// Template state
const templates = ref([])
const activeTemplateId = ref('classic')
const templatesLoading = ref(false)
const showTemplateEditor = ref(false)
const editingTemplate = ref(null)
const savingTemplate = ref(false)
const templateConfig = ref({
  primary_color: '#1a365d',
  secondary_color: '#2d3748',
  accent_color: '#3182ce',
  font_family: 'Inter, sans-serif',
  table_style: 'bordered',
  show_logo: true
})

// Organization edit form
const orgEditForm = ref({
  name: '',
  address: '',
  phone: '',
  email: '',
  tin: '',
  website: '',
  logo: null,
  logo_preview: null
})

// Settings data - only include columns that exist in org_settings table
const settings = ref({
  // Core settings (from create_org_settings_table migration)
  business_type: 'mixed',
  invoices_enabled: true,
  customer_reports_enabled: true,
  invoice_customization_enabled: true,
  default_pricing_mode: 'flex',
  default_tax_rate: 12, // Philippine VAT default
  // Inventory mode settings (from add_inventory_settings migration)
  inventory_mode: 'invoice',
  allow_stock_restoration: true,
  require_void_approval: false,
  void_time_limit_hours: 24,
  stock_deduction_timing: 'final',
  // Plan features (from add_plan_features migration)
  editable_invoice_templates: false,
  active_invoice_template: 'default',
  bulk_import_enabled: false,
  csv_export_enabled: false,
  low_stock_alerts_enabled: true,
  invoice_status_alerts_enabled: true,
  due_date_reminders_enabled: false,
  enhanced_reports_enabled: false,
  // Low stock threshold (from add_default_low_stock_threshold migration)
  default_low_stock_threshold: 10
})

// UI-only settings (not persisted to database)
const uiSettings = ref({
  low_stock_threshold: 10,
  invoice_template: 'classic',
  default_payment_terms: 'net_30',
  tax_percentage: 12,
  default_report_period: 'monthly',
  currency_display: 'PHP',
  timezone: 'Asia/Manila'
})

// Support form
const supportForm = ref({
  email: '',
  subject: '',
  message: ''
})
const sendingSupport = ref(false)

const organizationInfo = ref({
  name: 'My Organization',
  address: '',
  logo: null
})

const userProfile = ref({
  name: '',
  email: ''
})

// Password refs removed — handled by Profile page

// Plan data
const currentPlan = ref({
  slug: 'basic',
  name: 'Basic',
  price: 0,
  tagline: 'Core Tools',
  featureSummary: [
    'Inventory (single location)',
    'Client management',
    'Invoice creation',
    'Standard reports',
    '1 user'
  ]
})

const planUsage = ref({
  users: {
    current: 1,
    limit: 1,
    remaining: 0
  },
  invoices: {
    current: 0,
    limit: null, // null = unlimited
    remaining: null
  }
})

const upgradeAvailable = ref(null)
const planComparisonData = ref(null)
const planCatalog = ref({})

// Computed
const availablePlans = computed(() => {
  if (Object.keys(planCatalog.value).length > 0) {
    return planCatalog.value
  }

  return {
    basic: {
      name: 'Basic',
      price: 0,
      tagline: 'Core Tools',
      highlight: false,
      featureSummary: [],
    },
    growth: {
      name: 'Growth',
      price: 0,
      tagline: 'Most Popular',
      highlight: true,
      featureSummary: [],
    },
  }
})

const canEditTemplates = computed(() => {
  // Check if user has Growth plan or higher
  return currentPlan.value.slug === 'growth' || PLAN_HIERARCHY[currentPlan.value.slug] >= PLAN_HIERARCHY['growth']
})

// Get current user ID from auth store
const currentUserId = computed(() => authStore.user?.id || null)

const featureCategories = computed(() => {
  if (!planComparisonData.value) return []
  const categories = new Set()
  planComparisonData.value.features.forEach(f => categories.add(f.category))
  return Array.from(categories)
})

// Methods
async function loadSettingsData() {
  try {
    loading.value = true
    error.value = null
    
    // Load settings, user profile, and plan data in parallel
    const [settingsResponse, userResponse] = await Promise.all([
      ApiService.getSettings(),
      ApiService.getUser()
    ])
    
    // Update settings - handle both wrapped and unwrapped response
    const settingsData = settingsResponse?.data || settingsResponse
    if (settingsData) {
      settings.value = {
        ...settings.value,
        ...settingsData
      }
    }
    
    // Update user profile
    if (userResponse.data) {
      userProfile.value = {
        name: userResponse.data.name || '',
        email: userResponse.data.email || ''
      }
    }
    
    // Try to load organization info
    try {
      const orgResponse = await ApiService.getOrganizations()
      if (orgResponse.data) {
        // Handle both array and object response
        const orgData = Array.isArray(orgResponse.data) ? orgResponse.data[0] : orgResponse.data
        if (orgData) {
          organizationInfo.value = {
            name: orgData.name || 'My Organization',
            address: orgData.address || '',
            phone: orgData.phone || '',
            email: orgData.email || '',
            tin: orgData.tin || '',
            website: orgData.website || '',
            logo_url: orgData.logo_url || null,
            logo_path: orgData.logo_path || null
          }
        }
      }
    } catch (orgError) {
      // Organization data not available
    }
    
    // Load plan data
    await loadPlanData()
    
    // Load templates
    await loadTemplates()
    
    // Load users (for team management)
    await loadUsers()
    
  } catch (err) {
    console.error('Settings loading error:', err)
    error.value = err.response?.data?.message || err.message || 'Failed to load settings'
  } finally {
    loading.value = false
  }
}

async function updateSettings() {
  try {
    // Only send fields that exist in the org_settings database table
    const dbSettings = {
      business_type: settings.value.business_type,
      invoices_enabled: settings.value.invoices_enabled,
      customer_reports_enabled: settings.value.customer_reports_enabled,
      invoice_customization_enabled: settings.value.invoice_customization_enabled,
      default_pricing_mode: settings.value.default_pricing_mode,
      default_tax_rate: settings.value.default_tax_rate,
      inventory_mode: settings.value.inventory_mode,
      allow_stock_restoration: settings.value.allow_stock_restoration,
      require_void_approval: settings.value.require_void_approval,
      void_time_limit_hours: settings.value.void_time_limit_hours,
      stock_deduction_timing: settings.value.stock_deduction_timing,
      editable_invoice_templates: settings.value.editable_invoice_templates,
      active_invoice_template: settings.value.active_invoice_template,
      bulk_import_enabled: settings.value.bulk_import_enabled,
      csv_export_enabled: settings.value.csv_export_enabled,
      low_stock_alerts_enabled: settings.value.low_stock_alerts_enabled,
      invoice_status_alerts_enabled: settings.value.invoice_status_alerts_enabled,
      due_date_reminders_enabled: settings.value.due_date_reminders_enabled,
      enhanced_reports_enabled: settings.value.enhanced_reports_enabled,
      default_low_stock_threshold: settings.value.default_low_stock_threshold
    }
    
    const response = await ApiService.updateSettings(dbSettings)
    
    // Merge locally into the organization store (don't call orgStore.updateSettings 
    // which would make a duplicate API call)
    orgStore.settings = { ...orgStore.settings, ...dbSettings }
    
    showSuccessMessage('Settings updated successfully')
    
  } catch (err) {
    console.error('Settings update error:', err)
    error.value = err.response?.data?.message || err.message || 'Failed to update settings'
  }
}

function showSuccessMessage(message) {
  successMessage.value = message
  setTimeout(() => {
    successMessage.value = ''
  }, 3000)
}

// Helper methods
function formatBusinessType(type) {
  const types = {
    'service': 'Service-Based',
    'product': 'Product-Based', 
    'mixed': 'Mixed Business'
  }
  return types[type] || type
}

function formatPricingMode(mode) {
  const modes = {
    'fixed': 'Fixed Pricing',
    'flex': 'Flexible Pricing'
  }
  return modes[mode] || mode
}

// Action methods
function editOrganization() {
  // Populate the form with current organization data
  orgEditForm.value = {
    name: organizationInfo.value.name || '',
    address: organizationInfo.value.address || '',
    phone: organizationInfo.value.phone || '',
    email: organizationInfo.value.email || '',
    tin: organizationInfo.value.tin || '',
    website: organizationInfo.value.website || '',
    logo: organizationInfo.value.logo || null,
    logo_preview: organizationInfo.value.logo_url || null
  }
  showOrgEditModal.value = true
}

function closeOrgEditModal() {
  showOrgEditModal.value = false
  // Reset form
  orgEditForm.value = {
    name: '',
    address: '',
    phone: '',
    email: '',
    tin: '',
    website: '',
    logo: null,
    logo_preview: null
  }
}

function handleLogoUpload(event) {
  const file = event.target.files[0]
  if (!file) return
  
  // Validate file size (2MB max)
  if (file.size > 2 * 1024 * 1024) {
    showErrorMessage('Logo file must be less than 2MB')
    return
  }
  
  // Validate file type
  const validTypes = ['image/png', 'image/jpeg', 'image/jpg', 'image/gif', 'image/svg+xml']
  if (!validTypes.includes(file.type)) {
    showErrorMessage('Please upload a PNG, JPG, GIF, or SVG file')
    return
  }
  
  orgEditForm.value.logo = file
  
  // Create preview
  const reader = new FileReader()
  reader.onload = (e) => {
    orgEditForm.value.logo_preview = e.target.result
  }
  reader.readAsDataURL(file)
}

function removeLogo() {
  orgEditForm.value.logo = null
  orgEditForm.value.logo_preview = null
}

async function saveOrganization() {
  if (!orgEditForm.value.name.trim()) {
    showErrorMessage('Organization name is required')
    return
  }
  
  try {
    savingOrg.value = true
    
    // Create FormData for file upload
    const formData = new FormData()
    formData.append('name', orgEditForm.value.name)
    formData.append('address', orgEditForm.value.address || '')
    formData.append('phone', orgEditForm.value.phone || '')
    formData.append('email', orgEditForm.value.email || '')
    formData.append('tin', orgEditForm.value.tin || '')
    formData.append('website', orgEditForm.value.website || '')
    
    if (orgEditForm.value.logo instanceof File) {
      formData.append('logo', orgEditForm.value.logo)
    } else if (orgEditForm.value.logo_preview === null) {
      // Logo was removed
      formData.append('remove_logo', 'true')
    }
    
    const response = await ApiService.updateOrganization(formData)
    
    if (response.success) {
      // Update local organization info
      organizationInfo.value = {
        ...organizationInfo.value,
        name: orgEditForm.value.name,
        address: orgEditForm.value.address,
        phone: orgEditForm.value.phone,
        email: orgEditForm.value.email,
        tin: orgEditForm.value.tin,
        website: orgEditForm.value.website,
        logo_url: response.data?.logo_url || orgEditForm.value.logo_preview
      }
      
      showSuccessMessage('Organization updated successfully!')
      closeOrgEditModal()
    } else {
      showErrorMessage(response.error || 'Failed to update organization')
    }
  } catch (err) {
    console.error('Failed to save organization:', err)
    showErrorMessage('Failed to save organization. Please try again.')
  } finally {
    savingOrg.value = false
  }
}

function showErrorMessage(msg) {
  error.value = msg
  setTimeout(() => {
    error.value = null
  }, 5000)
}

// Template methods
async function loadTemplates() {
  try {
    templatesLoading.value = true
    const response = await ApiService.getInvoiceTemplates()
    templates.value = response.templates || []
    activeTemplateId.value = response.active_template || 'classic'
  } catch (err) {
    console.error('Failed to load templates:', err)
    templates.value = []
  } finally {
    templatesLoading.value = false
  }
}

function selectTemplate(template) {
  if (canEditTemplates.value) {
    openTemplateEditor(template)
  }
}

function openTemplateEditor(template) {
  editingTemplate.value = template
  const isClassic = template.id === 'classic'
  templateConfig.value = {
    primary_color: template.config?.primary_color || (isClassic ? '#000000' : '#1a365d'),
    secondary_color: template.config?.secondary_color || (isClassic ? '#000000' : '#2d3748'),
    accent_color: template.config?.accent_color || (isClassic ? '#000000' : '#3182ce'),
    font_family: template.config?.font_family || 'Inter, sans-serif',
    table_style: template.config?.table_style || 'bordered',
    show_logo: isClassic ? (template.config?.show_logo || false) : (template.config?.show_logo !== false)
  }
  showTemplateEditor.value = true
}

function closeTemplateEditor() {
  showTemplateEditor.value = false
  editingTemplate.value = null
}

async function activateTemplate(templateId) {
  try {
    await ApiService.activateInvoiceTemplate(templateId)
    activeTemplateId.value = templateId
    showSuccessMessage('Template activated!')
  } catch (err) {
    console.error('Failed to activate template:', err)
    showErrorMessage('Failed to activate template')
  }
}

async function saveTemplateConfig() {
  if (!editingTemplate.value) return
  
  try {
    savingTemplate.value = true
    await ApiService.updateInvoiceTemplate(editingTemplate.value.id, templateConfig.value)
    await loadTemplates()
    closeTemplateEditor()
    showSuccessMessage('Template saved successfully!')
  } catch (err) {
    console.error('Failed to save template:', err)
    showErrorMessage('Failed to save template')
  } finally {
    savingTemplate.value = false
  }
}

function resetTemplateConfig() {
  if (!editingTemplate.value) return
  
  const defaults = {
    classic: {
      primary_color: '#000000',
      secondary_color: '#000000',
      accent_color: '#000000',
      font_family: 'Inter, sans-serif',
      table_style: 'bordered',
      show_logo: false
    },
    modern: {
      primary_color: '#6366f1',
      secondary_color: '#4f46e5',
      accent_color: '#818cf8',
      font_family: 'Poppins, sans-serif',
      table_style: 'minimal',
      show_logo: true
    }
  }
  
  templateConfig.value = { ...defaults[editingTemplate.value.id] || defaults.classic }
}

function upgradePlan() {
  // Navigate to Plan & Billing section
  activeSection.value = 'billing'
}

function viewAllPlans() {
  // Navigate to Plan & Billing section
  activeSection.value = 'billing'
}

function manageUsers() {
  // Navigate to User Management section
  activeSection.value = 'users'
}

function contactSupport() {
  // Navigate to Contact Support section
  activeSection.value = 'support'
}

// Billing & Subscription methods
async function loadBillingHistory() {
  try {
    billingLoading.value = true
    const response = await ApiService.getBillingHistory()
    if (response.success) {
      billingHistory.value = response.data || []
    }
  } catch (err) {
    console.error('Failed to load billing history:', err)
  } finally {
    billingLoading.value = false
  }
}

function getRenewTotal() {
  // If upgrading with prorated preview, use the prorated subtotal
  if (isUpgrade.value && upgradePreview.value) {
    return upgradePreview.value.subtotal
  }
  const base = Number(availablePlans.value?.[renewPlan.value]?.price || 0)
  let total = base * renewMonths.value
  // Apply discount for longer periods
  if (renewMonths.value >= 12) total = Math.round(total * 0.9)
  else if (renewMonths.value >= 6) total = Math.round(total * 0.95)
  return total
}

const isUpgrade = computed(() => {
  return orgStore.subscriptionStatus === 'active' && currentPlan.value.slug && renewPlan.value !== currentPlan.value.slug && isPlanHigher(renewPlan.value, currentPlan.value.slug)
})

async function loadUpgradePreview() {
  if (!isUpgrade.value) {
    upgradePreview.value = null
    return
  }
  try {
    loadingPreview.value = true
    const response = await ApiService.getUpgradePreview(renewPlan.value)
    if (response.success) {
      upgradePreview.value = response.data
    } else {
      upgradePreview.value = null
    }
  } catch (err) {
    console.error('Failed to load upgrade preview:', err)
    upgradePreview.value = null
  } finally {
    loadingPreview.value = false
  }
}

// Watch for plan changes to refresh upgrade preview
watch([renewPlan, showRenewModal], async () => {
  if (showRenewModal.value) {
    await loadUpgradePreview()
  }
})

async function handleCheckout() {
  try {
    checkingOut.value = true
    let type = 'new'
    if (orgStore.subscriptionStatus === 'active' && currentPlan.slug && renewPlan.value !== currentPlan.slug) {
      type = 'upgrade'
    } else if (orgStore.subscriptionStatus === 'active' || orgStore.isTrial) {
      type = 'renewal'
    }
    const response = await ApiService.checkoutSubscription(renewPlan.value, renewMonths.value, type)
    
    if (response.success && response.data) {
      if (response.data.checkout_url) {
        // Store invoice ID for verification after redirect
        if (response.data.invoice_id) {
          localStorage.setItem('gosevia_pending_invoice', response.data.invoice_id)
        }
        // Redirect to HitPay checkout page
        window.location.href = response.data.checkout_url
      } else if (response.data.mode === 'manual') {
        // HitPay not configured — show instructions
        showRenewModal.value = false
        showSuccessMessage(response.data.instructions || 'Please contact support to complete payment.')
      }
    } else {
      error.value = response.error || 'Failed to create checkout session'
    }
  } catch (err) {
    console.error('Checkout error:', err)
    error.value = err.response?.data?.message || 'Failed to process payment. Please try again.'
  } finally {
    checkingOut.value = false
  }
}

async function handleCancelSubscription() {
  try {
    cancelling.value = true
    const response = await ApiService.cancelSubscription()
    if (response.success) {
      showCancelModal.value = false
      showSuccessMessage(response.message || 'Subscription cancelled.')
      // Refresh subscription status
      await orgStore.loadSubscriptionStatus()
    } else {
      error.value = response.error || 'Failed to cancel subscription'
    }
  } catch (err) {
    console.error('Cancel error:', err)
    error.value = 'Failed to cancel subscription. Please try again.'
  } finally {
    cancelling.value = false
  }
}

async function checkPaymentReturn() {
  // Check if user is returning from a payment checkout
  const urlParams = new URLSearchParams(window.location.search)
  const paymentStatus = urlParams.get('payment')
  const hitpayStatus = (urlParams.get('status') || '').toLowerCase()
  const hitpayReference =
    urlParams.get('reference') ||
    urlParams.get('payment_request_id') ||
    urlParams.get('invoice_id')

  // Retrieve invoice ID stored before HitPay redirect, fallback to provider callback params.
  const invoiceId = localStorage.getItem('gosevia_pending_invoice') || hitpayReference

  const completedStatuses = ['paid', 'completed', 'succeeded', 'successful']
  const failedStatuses = ['failed', 'cancelled', 'canceled', 'expired', 'error']
  const isCompleted = completedStatuses.includes(hitpayStatus)
  const isFailed = failedStatuses.includes(hitpayStatus)
  const looksSuccessful = paymentStatus === 'success' || isCompleted
  const looksFailed = paymentStatus === 'failed' || paymentStatus === 'cancelled' || isFailed

  // Always clear checkout-in-progress flag when returning from payment gateway
  if (paymentStatus || hitpayStatus) {
    orgStore.clearCheckoutInProgress()
  }

  if (looksFailed) {
    activeSection.value = 'billing'
    localStorage.removeItem('gosevia_pending_invoice')
    error.value = 'Payment was not completed. You can try again anytime.'
    window.history.replaceState({}, '', window.location.pathname)
    return
  }

  if (looksSuccessful && invoiceId) {
    activeSection.value = 'billing'
    localStorage.removeItem('gosevia_pending_invoice')
    try {
      const response = await ApiService.verifyPayment(invoiceId)
      if (response.success && response.data?.status === 'paid') {
        showSuccessMessage('🎉 Payment successful! Your subscription is now active.')
        await orgStore.loadSubscriptionStatus()
        await orgStore.loadPlanData()
        await loadBillingHistory()
      } else if (response.data?.status === 'pending') {
        showSuccessMessage('Payment is being processed. Your subscription will be activated shortly.')
      } else {
        error.value = 'Payment is not completed yet. Please wait a moment and try refreshing this page.'
      }
    } catch (err) {
      console.error('Payment verification error:', err)
      error.value = 'Unable to verify payment yet. Please refresh this page in a moment.'
    }
    // Clean URL parameters
    window.history.replaceState({}, '', window.location.pathname)
  } else if (looksSuccessful && !invoiceId) {
    // A return without verifiable reference should not be treated as paid.
    activeSection.value = 'billing'
    error.value = 'Returned from payment page, but we could not verify the payment reference.'
    await orgStore.loadSubscriptionStatus()
    await orgStore.loadPlanData()
    await loadBillingHistory()
    window.history.replaceState({}, '', window.location.pathname)
  }
}

function formatPaymentMethod(method) {
  if (!method) return '—'
  const methods = {
    // HitPay payment method/channel names
    'CREDIT_CARD': '💳 Credit Card',
    'DEBIT_CARD': '💳 Debit Card',
    'GCASH': 'GCash',
    'GRABPAY': 'GrabPay',
    'PAYMAYA': 'Maya',
    'SHOPEEPAY': 'ShopeePay',
    'BANK_TRANSFER': '🏦 Bank Transfer',
    'RETAIL_OUTLET': '🏪 OTC Payment',
    // Lowercase fallbacks
    'card': '💳 Card',
    'gcash': 'GCash',
    'grab_pay': 'GrabPay',
    'paymaya': 'Maya',
    'simulated': '🛠 Simulated',
  }
  return methods[method] || method
}

function formatDate(dateStr) {
  if (!dateStr) return ''
  return new Date(dateStr).toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' })
}

// Plan-related methods
async function loadPlanData() {
  try {
    // Load current plan + available plans for dynamic pricing
    const [planResponse, plansResponse] = await Promise.all([
      ApiService.getCurrentPlan(),
      ApiService.getPlans(),
    ])
    
    if (planResponse.success && planResponse.data) {
      const plan = planResponse.data.plan
      currentPlan.value = {
        slug: plan.slug,
        name: plan.name,
        price: plan.price,
        tagline: plan.display?.tagline || '',
        featureSummary: plan.display?.feature_summary || []
      }
      
      if (planResponse.data.usage) {
        planUsage.value = planResponse.data.usage
      }
      
      if (planResponse.data.upgrade_available) {
        upgradeAvailable.value = planResponse.data.upgrade_available
      }
    }

    const plansList = Array.isArray(plansResponse?.data) ? plansResponse.data : []
    if (plansList.length > 0) {
      const catalog = {}
      const dynamicPrices = {}

      for (const plan of plansList) {
        catalog[plan.slug] = {
          name: plan.name,
          price: Number(plan.price || 0),
          tagline: plan.display?.tagline || '',
          highlight: !!plan.display?.highlight,
          featureSummary: plan.display?.feature_summary || [],
        }
        dynamicPrices[plan.slug] = Number(plan.price || 0)
      }

      planCatalog.value = catalog
      planComparisonData.value = getPlanComparison(dynamicPrices)
      return
    }
    
    // Load plan comparison
    planComparisonData.value = getPlanComparison()
    
  } catch (err) {
    // Use default plan data from local config
    planComparisonData.value = getPlanComparison()
  }
}

function formatPrice(price) {
  if (typeof price === 'string') return price
  return price.toLocaleString()
}

function isPlanHigher(planA, planB) {
  const levelA = PLAN_HIERARCHY[planA] || 0
  const levelB = PLAN_HIERARCHY[planB] || 0
  return levelA > levelB
}

function getFeaturesByCategory(category) {
  if (!planComparisonData.value) return []
  return planComparisonData.value.features.filter(f => f.category === category)
}

async function requestUpgrade(planSlug) {
  // Open the checkout modal pre-set to the selected plan
  renewPlan.value = planSlug
  renewMonths.value = 1
  showRenewModal.value = true
}

// User Management Functions
async function loadUsers() {
  try {
    usersLoading.value = true
    const response = await ApiService.getUsers()
    
    if (response.users) {
      users.value = response.users
      // Update usage from meta if available
      if (response.meta) {
        planUsage.value.users = {
          current: response.meta.total,
          limit: response.meta.limit,
          remaining: response.meta.remaining
        }
      }
    }
  } catch (err) {
    console.error('Failed to load users:', err)
  } finally {
    usersLoading.value = false
  }
}

function showAddUserModal() {
  if (planUsage.value.users.remaining === 0) {
    showSuccessMessage('User limit reached. Please upgrade your plan to add more users.')
    return
  }
  // Reset form and errors
  error.value = null
  userForm.value = {
    name: '',
    email: '',
    role: 'staff',
    password: ''
  }
  editingUser.value = null
  invitationSent.value = false
  showUserModal.value = true
}

function closeUserModal() {
  showUserModal.value = false
  editingUser.value = null
  invitationSent.value = false
  error.value = null
  userForm.value = {
    name: '',
    email: '',
    role: 'staff',
    password: ''
  }
}

async function saveUser() {
  try {
    savingUser.value = true
    error.value = null
    
    const userData = {
      name: userForm.value.name,
      email: userForm.value.email,
      role: userForm.value.role
    }
    
    if (editingUser.value) {
      // Update existing user
      const response = await ApiService.updateUser(editingUser.value.id, userData)
      showSuccessMessage('User updated successfully!')
      closeUserModal()
      await loadUsers()
    } else {
      // Create new user — invitation email is sent automatically
      const response = await ApiService.createUser(userData)
      invitationSent.value = true
      showSuccessMessage('User created & invitation email sent to ' + userForm.value.email)
      await loadUsers()
    }
  } catch (err) {
    console.error('Failed to save user:', err)
    error.value = err.response?.data?.message || err.response?.data?.error || 'Failed to save user'
  } finally {
    savingUser.value = false
  }
}

async function updateUserRole(user, newRole) {
  try {
    roleChangeLoading.value = true
    await ApiService.updateUser(user.id, { role: newRole })
    const index = users.value.findIndex(u => u.id === user.id)
    if (index !== -1) {
      users.value[index].role = newRole
      users.value[index].role_label = newRole === 'admin' ? 'Admin' : 'Staff'
    }
    showSuccessMessage(`${user.name}'s role updated to ${newRole}`)
  } catch (err) {
    console.error('Failed to update user role:', err)
    error.value = err.response?.data?.message || 'Failed to update user role'
    await loadUsers()
  } finally {
    roleChangeLoading.value = false
    roleChangeTarget.value = null
  }
}

async function resendInvitation(user) {
  try {
    resendingInvite.value = user.id
    await ApiService.resendUserInvite(user.id)
    showSuccessMessage(`Invitation email resent to ${user.email}`)
  } catch (err) {
    console.error('Failed to resend invitation:', err)
    const msg = err.response?.data?.message || err.response?.data?.error || 'Failed to resend invitation'
    showErrorMessage(msg)
  } finally {
    resendingInvite.value = null
  }
}

function promptRoleChange(user, newRole) {
  if (newRole === user.role) return
  roleChangeTarget.value = { user, newRole }
}

function confirmRoleChange() {
  if (!roleChangeTarget.value) return
  const { user, newRole } = roleChangeTarget.value
  updateUserRole(user, newRole)
}

async function confirmDeleteUser(user) {
  if (!confirm(`Are you sure you want to remove ${user.name}? This action cannot be undone.`)) {
    return
  }
  
  try {
    await ApiService.deleteUser(user.id)
    showSuccessMessage(`${user.name} has been removed`)
    await loadUsers()
  } catch (err) {
    console.error('Failed to delete user:', err)
    error.value = err.response?.data?.message || 'Failed to remove user'
  }
}

// Role Permissions Functions
async function loadRolePermissions() {
  try {
    const response = await ApiService.getSettings()
    if (response.data?.role_permissions) {
      rolePermissions.value = {
        ...rolePermissions.value,
        ...response.data.role_permissions
      }
    }
  } catch (err) {
    console.error('Failed to load role permissions:', err)
  }
}

async function saveRolePermissions() {
  try {
    await ApiService.updateSettings({
      role_permissions: rolePermissions.value
    })
    showSuccessMessage('Role permissions updated!')
  } catch (err) {
    console.error('Failed to save role permissions:', err)
    error.value = 'Failed to save role permissions'
  }
}

// Support form submission
async function submitSupportRequest() {
  try {
    sendingSupport.value = true
    error.value = null
    
    // For now, open email client with pre-filled content
    const subject = encodeURIComponent(`[${supportForm.value.subject}] Support Request`)
    const body = encodeURIComponent(
      `From: ${supportForm.value.email}\n\n` +
      `Topic: ${supportForm.value.subject}\n\n` +
      `Message:\n${supportForm.value.message}`
    )
    
    window.location.href = `mailto:support@gosevia.com?subject=${subject}&body=${body}`
    
    // Reset form
    supportForm.value = {
      email: '',
      subject: '',
      message: ''
    }
    
    showSuccessMessage('Opening your email client to send the support request...')
  } catch (err) {
    console.error('Failed to submit support request:', err)
    error.value = 'Failed to submit support request. Please email us directly at support@gosevia.com'
  } finally {
    sendingSupport.value = false
  }
}

// Clear messages when section changes
watch(activeSection, () => {
  error.value = null
  successMessage.value = ''
})

// Lifecycle
onMounted(() => {
  // Staff users default to feature settings
  if (isStaff.value) {
    activeSection.value = 'inventory-settings'
  }
  loadSettingsData()
  loadBillingHistory()
  checkPaymentReturn()

  // Auto-open subscribe modal when navigated with ?subscribe=1
  if (route.query.subscribe === '1') {
    activeSection.value = 'billing'
    showRenewModal.value = true
    router.replace({ path: '/settings', query: {} })
  }

  // Auto-open subscribe modal when triggered from store (e.g. TrialBanner)
  if (orgStore.showSubscribeModal) {
    activeSection.value = 'billing'
    showRenewModal.value = true
    orgStore.showSubscribeModal = false
  }
})

// Watch for store flag changes (when already on Settings page)
watch(() => orgStore.showSubscribeModal, (val) => {
  if (val) {
    activeSection.value = 'billing'
    showRenewModal.value = true
    orgStore.showSubscribeModal = false
  }
})

</script>

<style scoped>
/* Settings Container */
.settings-container {
  background: #f4f6fa;
  min-height: 100vh;
  width: 100%;
  font-family: 'DM Sans', ui-sans-serif, system-ui, -apple-system, sans-serif;
}

.main-content {
  padding: 0;
  width: 100%;
  max-width: 100%;
}

/* Settings Layout */
.settings-layout {
  display: grid;
  grid-template-columns: 270px 1fr;
  min-height: 100vh;
}

/* Settings Sidebar */
.settings-sidebar {
  background: #0e1726;
  color: #dbe5f0;
  padding: 18px;
  border-right: 1px solid #1e2d42;
}

.brand-section {
  display: flex;
  align-items: center;
  gap: 8px;
  color: #fff;
  font-weight: 800;
  margin-bottom: 24px;
  font-size: 18px;
}

/* Navigation Sections */
.nav-section {
  margin-bottom: 18px;
}

.section-label {
  font-size: 12px;
  letter-spacing: 0.08em;
  opacity: 0.8;
  margin: 16px 0 6px;
  color: #9ca3af;
  font-weight: 600;
}

.nav-links {
  display: flex;
  flex-direction: column;
  gap: 6px;
}

.nav-chip {
  display: block;
  background: transparent;
  color: #cbd5e1;
  border: 1px solid #1e2d42;
  padding: 8px 10px;
  border-radius: 10px;
  font-weight: 600;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.2s ease;
  font-size: 14px;
}

.nav-chip:hover,
.nav-chip.active {
  background: #162435;
  color: #fff;
  border-color: #2b3d56;
  text-decoration: none;
}

.nav-chip.active {
  background: #162435;
  border-color: #e8674a;
}

/* Plan Card */
.plan-card {
  background: #152033;
  border: 1px solid #24324a;
  color: #fff;
  border-radius: 14px;
  padding: 16px;
  margin-top: 16px;
}

.plan-label {
  font-size: 14px;
  color: #9ca3af;
  margin-bottom: 4px;
}

.plan-name {
  color: #e8674a;
  font-size: 16px;
  font-weight: 700;
}

/* Settings Content */
.settings-content {
  padding: 28px 32px;
  overflow-y: auto;
  max-height: 100vh;
}

/* Page Header */
.page-eyebrow {
  font-size: 11px;
  font-weight: 700;
  letter-spacing: 0.12em;
  text-transform: uppercase;
  color: #e8674a;
  margin-bottom: 4px;
}
.page-title {
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
  letter-spacing: -0.5px;
  margin: 0 0 24px;
}

/* Settings Cards */
.settings-card {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 14px;
  box-shadow: 0 2px 8px rgba(17,24,39,.04);
  padding: 24px 28px;
  margin-bottom: 20px;
}

.settings-card h2 {
  margin: 0 0 16px;
  font-size: 20px;
  font-weight: 700;
  color: #0f172a;
}

/* Card Head (icon + title + optional actions) */
.card-head {
  display: flex;
  align-items: center;
  gap: 10px;
  font-weight: 700;
  font-size: 17px;
  color: #0f172a;
  margin-bottom: 18px;
}
.card-head i:first-child { color: #e8674a; font-size: 18px; }
.card-head .btn-edit-org {
  margin-left: auto;
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 7px 14px;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  background: #fff;
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  cursor: pointer;
  transition: all 0.15s;
  font-family: inherit;
}
.card-head .btn-edit-org:hover { background: #f8fafc; border-color: #cbd5e1; }

.section-description {
  color: #6b7280;
  margin: 0 0 20px;
  font-size: 14px;
  line-height: 1.5;
}

/* ── Overview: Org Info Grid ── */
.org-overview-grid {
  display: flex;
  gap: 28px;
  align-items: flex-start;
}
.org-details-list {
  flex: 1;
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.detail-row {
  display: flex;
  gap: 12px;
  align-items: baseline;
}
.detail-label {
  font-size: 13px;
  font-weight: 600;
  color: #6b7280;
  min-width: 130px;
  flex-shrink: 0;
}
.detail-value {
  font-size: 14px;
  font-weight: 600;
  color: #0f172a;
}

/* ── Overview: KPI Strip ── */
.overview-kpi-strip {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 14px;
  margin-bottom: 20px;
}
.overview-kpi {
  background: #fff;
  border: 1px solid #e9edf4;
  border-radius: 14px;
  padding: 18px;
  display: flex;
  align-items: center;
  gap: 14px;
  transition: box-shadow 0.2s, transform 0.2s;
}
.overview-kpi:hover {
  box-shadow: 0 6px 24px rgba(15,23,42,0.06);
  transform: translateY(-2px);
}
.overview-kpi-icon {
  width: 40px;
  height: 40px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 18px;
  flex-shrink: 0;
}
.overview-kpi-body { flex: 1; min-width: 0; }
.overview-kpi-value {
  font-size: 17px;
  font-weight: 800;
  color: #0f172a;
  line-height: 1.2;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
}
.overview-kpi-label {
  font-size: 12px;
  color: #6b7280;
  font-weight: 500;
  margin-top: 2px;
}

/* ── Overview: Quick Actions ── */
.quick-actions-row {
  display: grid;
  grid-template-columns: repeat(3, 1fr);
  gap: 14px;
}
.quick-action-btn {
  display: flex;
  align-items: center;
  gap: 10px;
  padding: 16px 18px;
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  font-size: 14px;
  font-weight: 600;
  color: #374151;
  cursor: pointer;
  transition: all 0.15s;
  font-family: inherit;
  text-align: left;
}
.quick-action-btn:hover { background: #f8fafc; border-color: #cbd5e1; }
.quick-action-btn i:first-child { font-size: 18px; color: #e8674a; }
.quick-action-btn span { flex: 1; }
.quick-action-btn .arr { font-size: 12px; color: #94a3b8; }

/* ── Plan Badge Pill (inside card-head) ── */
.plan-badge-pill {
  margin-left: auto;
  padding: 5px 14px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 700;
  letter-spacing: 0.03em;
}
.plan-badge-pill.basic { background: #f3f4f6; color: #374151; }
.plan-badge-pill.growth { background: #fef3c7; color: #92400e; }
.plan-badge-pill.pro { background: #dbeafe; color: #1e40af; }

/* ── Module Grid ── */
.module-grid {
  display: flex;
  flex-direction: column;
  gap: 12px;
}
.module-card {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 18px 20px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #fafbfc;
  transition: all 0.15s;
}
.module-card.enabled {
  border-color: #d1fae5;
  background: #f0fdf4;
}
.module-icon-wrap {
  width: 42px;
  height: 42px;
  border-radius: 10px;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 20px;
  flex-shrink: 0;
}
.module-info { flex: 1; min-width: 0; }
.module-name {
  font-size: 14.5px;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 2px;
}
.module-desc {
  font-size: 13px;
  color: #6b7280;
  line-height: 1.4;
}

/* Org Logo */
.org-logo-display {
  width: 100px;
  height: 100px;
  border-radius: 14px;
  overflow: hidden;
  flex-shrink: 0;
  display: flex;
  align-items: center;
  justify-content: center;
  background: #f9fafb;
  border: 2px solid #e5e7eb;
}
.org-logo-img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}
.org-logo-placeholder {
  height: 100%;
  width: 100%;
  display: grid;
  place-items: center;
  border: 2px dashed #d1d5db;
  border-radius: 14px;
  color: #9aa4b2;
  font-size: 40px;
  background: #f9fafb;
}

/* Toggle Switch (used in modules + other sections) */
.toggle-switch {
  position: relative;
  display: inline-block;
  width: 48px;
  height: 26px;
  flex-shrink: 0;
}
.toggle-switch input {
  opacity: 0;
  width: 0;
  height: 0;
}
.toggle-slider {
  position: absolute;
  cursor: pointer;
  top: 0; left: 0; right: 0; bottom: 0;
  background-color: #cbd5e1;
  border-radius: 26px;
  transition: 0.2s;
}
.toggle-slider:before {
  position: absolute;
  content: "";
  height: 20px;
  width: 20px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: 0.2s;
}
input:checked + .toggle-slider {
  background-color: #e8674a;
}
input:checked + .toggle-slider:before {
  transform: translateX(22px);
}

/* Plan Info */
.plan-price {
  font-size: 28px;
  font-weight: 800;
  color: #0f172a;
  margin-bottom: 8px;
}
.plan-period {
  font-size: 14px;
  font-weight: 600;
  color: #6b7280;
}
.plan-features {
  margin: 8px 0 0 18px;
  padding: 0;
  list-style: disc;
}
.plan-features li {
  color: #374151;
  margin-bottom: 4px;
  font-size: 14px;
}
.plan-actions {
  margin-top: 12px;
}

/* Form Styles */
.form-group {
  margin-bottom: 20px;
}

.form-label {
  display: block;
  font-weight: 600;
  color: #374151;
  margin-bottom: 8px;
  font-size: 14px;
}

.form-control {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 15px;
  background: #fff;
  transition: border-color 0.2s ease;
}

.form-control:focus {
  outline: none;
  border-color: #e8674a;
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.1);
}

.form-control:read-only {
  background-color: #f8f9fa;
  color: #6b7280;
}

.form-control.is-invalid {
  border-color: #dc3545;
}

/* Tax Input Group */
.tax-input-group {
  display: flex;
  align-items: center;
  gap: 8px;
  max-width: 180px;
}

.tax-input {
  flex: 1;
  text-align: right;
  font-weight: 600;
}

.tax-suffix {
  font-size: 16px;
  font-weight: 600;
  color: #6b7280;
}

/* Button Styles */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: #e8674a;
  color: #fff;
  font-weight: 700;
  border: 0;
  border-radius: 10px;
  padding: 10px 16px;
  text-decoration: none;
  cursor: pointer;
  font-family: inherit;
  box-shadow: 0 4px 12px rgba(232,103,74,0.25);
  transition: all 0.15s ease;
  font-size: 14px;
}

.btn:hover {
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(232,103,74,0.35);
  color: #fff;
  text-decoration: none;
}

.btn.btn-primary {
  background: #e8674a;
}

.btn.btn-secondary {
  background: #fff;
  color: #111827;
  border: 1px solid #e5e7eb;
  box-shadow: 0 2px 8px rgba(17,24,39,.06);
}

.btn.btn-secondary:hover {
  background: #f8f9fa;
  color: #111827;
}

/* Form Actions */
.form-actions {
  margin-top: 24px;
  padding-top: 16px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  justify-content: flex-end;
}

/* Password Strength Indicator */
.password-strength {
  display: flex;
  align-items: center;
  gap: 10px;
}
.strength-track {
  flex: 1;
  height: 4px;
  background: #e5e7eb;
  border-radius: 2px;
  overflow: hidden;
}
.password-strength .strength-bar {
  height: 100%;
  border-radius: 2px;
  transition: width 0.3s, background 0.3s;
}
.password-strength .strength-bar.weak { background: #ef4444; }
.password-strength .strength-bar.fair { background: #f59e0b; }
.password-strength .strength-bar.good { background: #3b82f6; }
.password-strength .strength-bar.strong { background: #059669; }
.strength-text {
  font-size: 11.5px;
  font-weight: 600;
  flex-shrink: 0;
}
.strength-text.weak { color: #ef4444; }
.strength-text.fair { color: #f59e0b; }
.strength-text.good { color: #3b82f6; }
.strength-text.strong { color: #059669; }

/* Section Spacing */
.section-spacing {
  height: 18px;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: #6b7280;
}

.empty-state i {
  font-size: 48px;
  margin-bottom: 16px;
  opacity: 0.5;
}

.empty-state p {
  margin: 0;
  font-size: 16px;
}

/* Alert Styles */
.alert {
  padding: 12px 16px;
  border-radius: 8px;
  margin-top: 16px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.alert-danger {
  background-color: #fef2f2;
  color: #991b1b;
  border: 1px solid #fecaca;
}

.alert-success {
  background-color: #f0fdf4;
  color: #166534;
  border: 1px solid #bbf7d0;
}

.info-note {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  padding: 14px 16px;
  background: #f0f9ff;
  border: 1px solid #bae6fd;
  border-radius: 10px;
  color: #0369a1;
  font-size: 13.5px;
  line-height: 1.5;
  margin-bottom: 20px;
}
.info-note i {
  font-size: 16px;
  margin-top: 2px;
  flex-shrink: 0;
}

/* Plan & Billing Styles */
.current-plan-card .plan-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 24px;
}

.plan-badge {
  padding: 6px 14px;
  border-radius: 20px;
  font-weight: 700;
  font-size: 13px;
  text-transform: uppercase;
}

.plan-badge.basic {
  background: #e5e7eb;
  color: #374151;
}

.plan-badge.growth {
  background: #dbeafe;
  color: #1e40af;
}

.plan-overview-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 32px;
  margin-bottom: 24px;
}

.plan-price-section .plan-price-display {
  font-size: 14px;
  color: #6b7280;
}

.plan-price-display .currency {
  font-size: 24px;
  font-weight: 700;
  color: #111827;
}

.plan-price-display .amount {
  font-size: 42px;
  font-weight: 800;
  color: #111827;
}

.plan-price-display .period {
  font-size: 16px;
  color: #6b7280;
}

.plan-tagline {
  color: #6b7280;
  margin-top: 4px;
}

.plan-usage-section h3 {
  font-size: 14px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 12px;
}

.usage-item {
  display: flex;
  align-items: center;
  gap: 12px;
}

.usage-label {
  font-size: 14px;
  color: #6b7280;
  min-width: 60px;
}

.usage-bar-container {
  flex: 1;
  height: 8px;
  background: #e5e7eb;
  border-radius: 4px;
  overflow: hidden;
}

.usage-bar {
  height: 100%;
  background: #e8674a;
  border-radius: 4px;
  transition: width 0.3s ease;
}

.usage-bar.usage-warning {
  background: #f59e0b;
}

.usage-count {
  font-size: 14px;
  font-weight: 600;
  color: #374151;
  min-width: 50px;
  text-align: right;
}

.usage-count.unlimited-badge {
  background: linear-gradient(135deg, #059669, #10b981);
  color: white;
  padding: 2px 10px;
  border-radius: 12px;
  font-size: 12px;
}

.plan-features-list h3 {
  font-size: 14px;
  font-weight: 600;
  color: #374151;
  margin-bottom: 12px;
}

.features-checklist {
  list-style: none;
  padding: 0;
  margin: 0;
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 8px;
}

.features-checklist li {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-size: 14px;
  color: #374151;
}

.check-icon {
  color: #10b981;
  font-weight: bold;
  flex-shrink: 0;
}

.plan-actions {
  margin-top: 24px;
  padding-top: 24px;
  border-top: 1px solid #e5e7eb;
  display: flex;
  align-items: center;
  gap: 16px;
}

.upgrade-hint {
  font-size: 14px;
  color: #6b7280;
}

/* Plans Comparison */
.plans-comparison {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
  gap: 24px;
  margin-top: 20px;
}

.plan-card {
  background: #fff;
  border: 2px solid #e5e7eb;
  border-radius: 16px;
  padding: 24px;
  transition: all 0.2s ease;
  position: relative;
}

.plan-card.current {
  border-color: #e8674a;
}

.plan-card.highlight {
  border-color: #f97316;
  box-shadow: 0 4px 20px rgba(249, 115, 22, 0.15);
}

.plan-card-header {
  text-align: center;
  margin-bottom: 20px;
  position: relative;
}

.popular-badge {
  position: absolute;
  top: -36px;
  left: 50%;
  transform: translateX(-50%);
  background: #f97316;
  color: #fff;
  font-size: 11px;
  font-weight: 700;
  padding: 4px 12px;
  border-radius: 12px;
  text-transform: uppercase;
}

.plan-card-header h3 {
  font-size: 20px;
  font-weight: 700;
  margin: 0 0 8px;
  color: #111827;
}

.plan-card-price {
  margin-bottom: 4px;
}

.plan-card-price .currency {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
}

.plan-card-price .amount {
  font-size: 36px;
  font-weight: 800;
  color: #111827;
}

.plan-card-price .period {
  font-size: 14px;
  color: #6b7280;
}

.plan-card-tagline {
  font-size: 14px;
  color: #6b7280;
}

.plan-card-features {
  list-style: none;
  padding: 0;
  margin: 0 0 24px;
}

.plan-card-features li {
  display: flex;
  align-items: flex-start;
  gap: 8px;
  font-size: 14px;
  color: #374151;
  padding: 6px 0;
  border-bottom: 1px solid #f3f4f6;
}

.plan-card-features li:last-child {
  border-bottom: none;
}

.plan-card-action {
  text-align: center;
}

.plan-card-action .btn {
  width: 100%;
}

.btn-outline {
  background: transparent;
  border: 1px solid #e5e7eb;
  color: #9ca3af;
}

/* Feature Comparison Table */
.feature-comparison-table {
  overflow-x: auto;
  margin-top: 20px;
}

.feature-comparison-table table {
  width: 100%;
  border-collapse: collapse;
}

.feature-comparison-table th,
.feature-comparison-table td {
  padding: 12px 16px;
  text-align: left;
  border-bottom: 1px solid #e5e7eb;
}

.feature-comparison-table th {
  background: #f9fafb;
  font-weight: 600;
  color: #374151;
}

.feature-comparison-table th:not(:first-child) {
  text-align: center;
}

.feature-comparison-table td:not(:first-child) {
  text-align: center;
}

.category-row td {
  background: #f3f4f6;
  font-weight: 600;
  color: #6b7280;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

.feature-check {
  color: #10b981;
  font-weight: bold;
  font-size: 16px;
}

.feature-dash {
  color: #d1d5db;
  font-size: 16px;
}

/* Billing Placeholder */
.billing-placeholder {
  text-align: center;
  padding: 40px 20px;
  color: #6b7280;
}

.placeholder-icon {
  font-size: 48px;
  margin-bottom: 16px;
}

.billing-placeholder p {
  margin-bottom: 20px;
  max-width: 400px;
  margin-left: auto;
  margin-right: auto;
}

/* Loading State */
.spinner-border {
  width: 3rem;
  height: 3rem;
}

/* Responsive Design */
@media (max-width: 1200px) {
  .settings-layout {
    grid-template-columns: 240px 1fr;
  }
  
  .overview-kpi-strip {
    grid-template-columns: repeat(2, 1fr);
  }
  
  .quick-actions-row {
    grid-template-columns: 1fr;
  }
  
  .org-overview-grid {
    flex-direction: column;
    gap: 18px;
  }
  
  .plan-overview-grid {
    grid-template-columns: 1fr;
  }
  
  .features-checklist {
    grid-template-columns: 1fr;
  }
  
  .plans-comparison {
    grid-template-columns: 1fr;
  }
  
  .roles-grid {
    grid-template-columns: 1fr;
  }
}

/* User Management Styles */
.section-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 20px;
}

.user-limit-badge {
  background: #dbeafe;
  color: #1e40af;
  padding: 6px 12px;
  border-radius: 20px;
  font-weight: 600;
  font-size: 13px;
}

.user-limit-badge.at-limit {
  background: #fee2e2;
  color: #dc2626;
}

.plan-limit-warning {
  background: #fef3c7;
  border: 1px solid #fcd34d;
  border-radius: 12px;
  padding: 16px;
  margin-bottom: 24px;
}

.warning-content {
  display: flex;
  align-items: center;
  gap: 16px;
}

.warning-icon {
  font-size: 24px;
}

.warning-text {
  flex: 1;
}

.warning-text strong {
  display: block;
  color: #92400e;
  margin-bottom: 4px;
}

.warning-text p {
  margin: 0;
  color: #a16207;
  font-size: 14px;
}

/* ── User Management ── */
.user-limit-pill {
  margin-left: auto;
  padding: 5px 14px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 700;
  background: #f0fdf4;
  color: #15803d;
  letter-spacing: 0.02em;
}
.user-limit-pill.at-limit {
  background: #fef2f2;
  color: #dc2626;
}

.um-limit-banner {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 14px 18px;
  background: #fffbeb;
  border: 1px solid #fde68a;
  border-radius: 12px;
  margin-bottom: 20px;
}
.um-limit-banner > i { color: #f59e0b; font-size: 18px; }
.um-limit-text { flex: 1; }
.um-limit-text strong { display: block; color: #92400e; font-size: 14px; }
.um-limit-text span { font-size: 13px; color: #a16207; }

.um-user-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
  margin-bottom: 20px;
}
.um-user-row {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 18px;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  background: #fafbfc;
  transition: all 0.15s;
}
.um-user-row:hover { background: #f3f4f6; }
.um-user-row.is-you {
  border-color: #fcd5cc;
  background: #fef8f6;
}
.um-avatar {
  width: 40px;
  height: 40px;
  border-radius: 50%;
  background: linear-gradient(135deg, #e8674a 0%, #f09c7c 100%);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 16px;
  flex-shrink: 0;
}
.um-info { flex: 1; min-width: 0; }
.um-name {
  font-weight: 600;
  font-size: 14.5px;
  color: #0f172a;
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 1px;
}
.um-you-tag {
  font-size: 10.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #e8674a;
  background: #fef4f2;
  padding: 2px 8px;
  border-radius: 10px;
}
.um-pending-tag {
  font-size: 10.5px;
  font-weight: 700;
  text-transform: uppercase;
  letter-spacing: 0.04em;
  color: #d97706;
  background: #fef3c7;
  padding: 2px 8px;
  border-radius: 10px;
}
.um-btn-resend {
  display: flex;
  align-items: center;
  gap: 4px;
  padding: 5px 12px;
  border: 1.5px solid #e5e7eb;
  border-radius: 8px;
  background: #fff;
  font-size: 12.5px;
  font-weight: 600;
  color: #1e3a8a;
  cursor: pointer;
  transition: all 0.15s;
  white-space: nowrap;
}
.um-btn-resend:hover:not(:disabled) {
  border-color: #1e3a8a;
  background: #eff6ff;
}
.um-btn-resend:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}
.invite-note {
  display: flex;
  align-items: flex-start;
  gap: 10px;
  background: #eff6ff;
  border: 1px solid #bfdbfe;
  border-left: 3px solid #1e3a8a;
  border-radius: 8px;
  padding: 12px 14px;
  font-size: 13px;
  color: #1e40af;
  line-height: 1.5;
}
.invite-note i {
  font-size: 16px;
  flex-shrink: 0;
  margin-top: 1px;
}

/* ── Temp Password Success Box ── */
.tp-success-box {
  background: #f0fdf4;
  border: 1px solid #bbf7d0;
  border-radius: 10px;
  padding: 20px;
}
.tp-success-header {
  display: flex;
  align-items: center;
  gap: 8px;
  font-weight: 600;
  color: #15803d;
  font-size: 15px;
  margin-bottom: 8px;
}
.tp-check-icon {
  flex-shrink: 0;
}
.tp-success-desc {
  font-size: 13px;
  color: #4b5563;
  margin: 0 0 16px 0;
  line-height: 1.5;
}
.tp-creds {
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  overflow: hidden;
}
.tp-cred-item {
  padding: 12px 14px;
}
.tp-cred-item + .tp-cred-item {
  border-top: 1px solid #f3f4f6;
}
.tp-cred-label {
  display: block;
  font-size: 11px;
  font-weight: 600;
  color: #6b7280;
  text-transform: uppercase;
  letter-spacing: 0.5px;
  margin-bottom: 4px;
}
.tp-cred-value {
  font-size: 14px;
  color: #111827;
  word-break: break-word;
  line-height: 1.4;
}
.tp-cred-mono {
  font-family: 'SF Mono', 'Monaco', 'Inconsolata', 'Fira Mono', 'Courier New', monospace;
  font-weight: 600;
  letter-spacing: 0.8px;
  background: #f9fafb;
  display: inline-block;
  padding: 4px 10px;
  border-radius: 4px;
  margin-top: 2px;
}
.tp-copy-btn {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  width: 100%;
  margin-top: 14px;
  padding: 10px 14px;
  background: #1e3a8a;
  color: #fff;
  border: none;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  cursor: pointer;
  transition: background 0.15s;
}
.tp-copy-btn:hover {
  background: #1e40af;
}
.tp-copy-btn i {
  font-size: 14px;
}

@media (max-width: 480px) {
  .tp-success-box {
    padding: 14px;
  }
  .user-modal {
    max-width: calc(100% - 20px) !important;
    margin: 10px;
  }
}
.um-email {
  font-size: 13px;
  color: #6b7280;
}
.um-role-badge {
  padding: 5px 14px;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 600;
  background: #f3f4f6;
  color: #475569;
}
.um-role-badge.admin {
  background: #fef4f2;
  color: #e8674a;
}
.um-role-select {
  padding: 7px 12px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 13px;
  font-weight: 500;
  background: #fff;
  cursor: pointer;
  min-width: 95px;
  font-family: inherit;
  color: #374151;
}
.um-role-select:focus {
  outline: none;
  border-color: #e8674a;
  box-shadow: 0 0 0 2px rgba(232,103,74,0.12);
}
.um-role-select:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
  opacity: 0.6;
}
.um-btn-remove {
  width: 34px;
  height: 34px;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
  background: #fff;
  color: #9ca3af;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.15s;
  font-size: 13px;
}
.um-btn-remove:hover:not(:disabled) {
  background: #fef2f2;
  border-color: #fca5a5;
  color: #dc2626;
}
.um-btn-remove:disabled {
  opacity: 0.4;
  cursor: not-allowed;
}
.um-empty {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 32px 0;
  color: #94a3b8;
  font-size: 14px;
}
.um-add-row {
  display: flex;
  align-items: center;
  gap: 14px;
  padding-top: 18px;
  border-top: 1px solid #e9edf4;
}
.um-slots-hint {
  font-size: 13px;
  color: #6b7280;
}
.um-slots-hint.upgrade a {
  color: #e8674a;
  text-decoration: none;
  font-weight: 600;
}
.um-slots-hint.upgrade a:hover { text-decoration: underline; }

.roles-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
  margin-top: 16px;
}

.role-card {
  padding: 20px;
  background: #fafbfc;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  position: relative;
}

.role-card.locked {
  opacity: 0.7;
}

.role-icon {
  font-size: 28px;
  margin-bottom: 12px;
}

.role-card h3 {
  font-size: 16px;
  font-weight: 600;
  margin: 0 0 8px;
  color: #111827;
}

.role-card p {
  margin: 0;
  font-size: 14px;
  color: #6b7280;
}

.role-locked-badge {
  position: absolute;
  top: 12px;
  right: 12px;
  background: #fef3c7;
  color: #92400e;
  padding: 4px 8px;
  border-radius: 6px;
  font-size: 11px;
  font-weight: 600;
}

@media (max-width: 900px) {
  .settings-layout {
    grid-template-columns: 1fr;
  }
  
  .settings-sidebar {
    display: none;
  }
  
  .settings-content {
    padding: 16px;
  }
  
  .page-title {
    font-size: 24px;
    margin-bottom: 18px;
  }
  
  .overview-kpi-strip {
    grid-template-columns: 1fr 1fr;
  }
  
  .quick-actions-row {
    grid-template-columns: 1fr;
  }
  
  .section-header {
    flex-direction: column;
    gap: 12px;
  }
  
  .warning-content {
    flex-direction: column;
    text-align: center;
  }
}

@media (max-width: 600px) {
  .settings-card {
    padding: 16px;
  }
  
  .overview-kpi-strip {
    grid-template-columns: 1fr;
  }
  
  .module-card {
    flex-direction: column;
    align-items: flex-start;
    gap: 12px;
  }
  
  .module-card .toggle-switch {
    align-self: flex-end;
  }
  
  .card-head {
    flex-wrap: wrap;
    gap: 8px;
  }
  
  .form-group {
    margin-bottom: 16px;
  }
}

/* Organization Edit Modal */
.modal-overlay {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background: rgba(0, 0, 0, 0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 1000;
  padding: 20px;
}

.modal-container {
  background: white;
  border-radius: 16px;
  max-width: 600px;
  width: 100%;
  max-height: 90vh;
  overflow: hidden;
  display: flex;
  flex-direction: column;
  box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
}

.modal-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 20px 24px;
  border-bottom: 1px solid #e5e7eb;
}

.modal-header h2 {
  font-size: 20px;
  font-weight: 600;
  color: #111827;
  margin: 0;
}

.modal-close {
  background: none;
  border: none;
  font-size: 28px;
  color: #6b7280;
  cursor: pointer;
  line-height: 1;
  padding: 0;
}

.modal-close:hover {
  color: #111827;
}

.modal-body {
  padding: 24px;
  overflow-y: auto;
  flex: 1;
}

.modal-footer {
  display: flex;
  justify-content: flex-end;
  gap: 12px;
  padding: 16px 24px;
  border-top: 1px solid #e5e7eb;
  background: #f9fafb;
}

/* Form Sections */
.form-section {
  margin-bottom: 28px;
}

.form-section:last-child {
  margin-bottom: 0;
}

.form-section h3 {
  font-size: 16px;
  font-weight: 600;
  color: #111827;
  margin: 0 0 6px;
}

.section-hint {
  font-size: 14px;
  color: #6b7280;
  margin: 0 0 16px;
}

/* Logo Upload */
.logo-upload-area {
  display: flex;
  gap: 24px;
  align-items: flex-start;
}

.logo-preview {
  width: 120px;
  height: 120px;
  border-radius: 12px;
  border: 2px dashed #d1d5db;
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  background: #f9fafb;
  flex-shrink: 0;
}

.logo-preview.has-logo {
  border-style: solid;
  border-color: #10b981;
}

.logo-preview img {
  width: 100%;
  height: 100%;
  object-fit: contain;
}

.logo-placeholder {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  color: #9ca3af;
}

.placeholder-icon {
  font-size: 36px;
}

.placeholder-text {
  font-size: 12px;
}

.logo-actions {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.upload-btn {
  display: inline-flex;
  align-items: center;
  gap: 8px;
  cursor: pointer;
}

.upload-hint {
  font-size: 12px;
  color: #9ca3af;
  margin: 0;
}

/* Form Elements */
.form-group {
  margin-bottom: 16px;
}

.form-group:last-child {
  margin-bottom: 0;
}

.form-group label {
  display: block;
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  margin-bottom: 6px;
}

.form-control {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 14px;
  color: #111827;
  transition: border-color 0.2s, box-shadow 0.2s;
}

.form-control:focus {
  outline: none;
  border-color: #e8674a;
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.1);
}

.form-control::placeholder {
  color: #9ca3af;
}

textarea.form-control {
  resize: vertical;
  min-height: 80px;
}

.form-row {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 16px;
}

@media (max-width: 500px) {
  .form-row {
    grid-template-columns: 1fr;
  }
  
  .logo-upload-area {
    flex-direction: column;
    align-items: center;
  }
}

/* Button Variants */
.btn-outline-danger {
  background: white;
  color: #dc2626;
  border: 1px solid #dc2626;
}

.btn-outline-danger:hover {
  background: #fef2f2;
}

/* Templates Section */
.loading-templates {
  display: flex;
  flex-direction: column;
  align-items: center;
  padding: 40px;
  color: #6b7280;
}

.spinner {
  width: 40px;
  height: 40px;
  border: 3px solid #e5e7eb;
  border-top-color: #e8674a;
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}

.templates-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
  gap: 20px;
  margin-top: 20px;
}

.template-card {
  background: white;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  overflow: hidden;
  transition: all 0.2s;
  cursor: pointer;
}

.template-card:hover {
  border-color: #e8674a;
  box-shadow: 0 4px 12px rgba(232, 103, 74, 0.15);
}

.template-card.active {
  border-color: #10b981;
}

.template-preview {
  position: relative;
  height: 140px;
  border-bottom: 3px solid;
}

.template-preview-inner {
  height: 100%;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: white;
  gap: 8px;
}

.preview-icon {
  font-size: 40px;
  opacity: 0.9;
}

.preview-name {
  font-size: 14px;
  font-weight: 600;
}

.active-badge {
  position: absolute;
  top: 8px;
  right: 8px;
  padding: 4px 10px;
  background: #10b981;
  color: white;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 600;
}

.customized-badge {
  position: absolute;
  top: 8px;
  left: 8px;
  padding: 4px 10px;
  background: #6366f1;
  color: white;
  border-radius: 12px;
  font-size: 11px;
  font-weight: 600;
}

.template-info {
  padding: 14px;
  border-bottom: 1px solid #e5e7eb;
}

.template-info h4 {
  font-size: 16px;
  font-weight: 600;
  margin: 0 0 4px;
}

.template-info p {
  font-size: 13px;
  color: #6b7280;
  margin: 0;
}

.template-actions {
  padding: 12px 14px;
  display: flex;
  gap: 10px;
}

.btn-sm {
  padding: 6px 14px;
  font-size: 13px;
}

.btn-outline {
  background: white;
  border: 1px solid #d1d5db;
  color: #374151;
}

.btn-outline:hover {
  background: #f3f4f6;
}

.upgrade-badge-inline {
  display: flex;
  align-items: center;
  gap: 8px;
  padding: 6px 12px;
  background: #fef3c7;
  border-radius: 8px;
  font-size: 13px;
  color: #92400e;
}

.lock-badge {
  margin-left: 6px;
  font-size: 12px;
}

.upgrade-prompt {
  margin-top: 24px;
  padding: 24px;
  background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
  border-radius: 12px;
  border: 1px solid #fbbf24;
}

.upgrade-prompt-content h3 {
  font-size: 18px;
  margin: 0 0 8px;
  color: #78350f;
}

.upgrade-prompt-content p {
  color: #92400e;
  margin: 0 0 16px;
}

.upgrade-features-list {
  list-style: none;
  padding: 0;
  margin: 0 0 20px;
}

.upgrade-features-list li {
  padding: 6px 0;
  color: #78350f;
  font-size: 14px;
}

/* Template Editor Modal */
.template-editor-modal {
  max-width: 900px;
}

.template-editor-body {
  display: grid;
  grid-template-columns: 280px 1fr;
  gap: 24px;
  max-height: 60vh;
  overflow: hidden;
}

.editor-controls {
  overflow-y: auto;
  padding-right: 12px;
}

.control-section {
  margin-bottom: 24px;
}

.control-section h4 {
  font-size: 13px;
  font-weight: 600;
  color: #374151;
  margin: 0 0 12px;
  text-transform: uppercase;
  letter-spacing: 0.5px;
}

.color-input {
  margin-bottom: 12px;
}

.color-input label {
  display: block;
  font-size: 13px;
  color: #6b7280;
  margin-bottom: 6px;
}

.color-picker {
  display: flex;
  align-items: center;
  gap: 10px;
}

.color-picker input[type="color"] {
  width: 40px;
  height: 32px;
  padding: 0;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  cursor: pointer;
}

.color-picker span {
  font-size: 13px;
  color: #6b7280;
  font-family: monospace;
}

.select-input label {
  display: block;
  font-size: 13px;
  color: #6b7280;
  margin-bottom: 6px;
}

.select-input select {
  width: 100%;
  padding: 8px 12px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
}

.radio-group {
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.radio-option {
  display: flex;
  align-items: center;
  gap: 8px;
  font-size: 13px;
  color: #374151;
  cursor: pointer;
}

.toggle-option {
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 13px;
  color: #374151;
  cursor: pointer;
}

.hint-text {
  font-size: 12px;
  color: #9ca3af;
  margin-top: 8px;
}

.editor-preview {
  background: #f9fafb;
  border-radius: 8px;
  padding: 16px;
  overflow-y: auto;
}

.editor-preview h4 {
  font-size: 13px;
  font-weight: 600;
  color: #6b7280;
  margin: 0 0 12px;
  text-transform: uppercase;
}

.preview-frame {
  background: white;
  border-radius: 8px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.1);
  padding: 28px 24px;
  font-size: 10px;
  line-height: 1.5;
  color: #333;
}

/* ── Preview Invoice Header ── */
.pv-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 20px;
  border-bottom: 3px solid #1a365d;
  padding-bottom: 12px;
}
.pv-header-left { flex: 1; }
.pv-header-right { text-align: right; }
.pv-logo { max-height: 36px; max-width: 90px; margin-bottom: 6px; display: block; }
.pv-company { font-size: 16px; font-weight: bold; margin-bottom: 3px; }
.pv-company-info { color: #666; font-size: 8px; line-height: 1.5; }
.pv-title { font-size: 20px; font-weight: bold; }
.pv-subtitle { font-size: 9px; color: #6c757d; }

/* ── Preview Info Section ── */
.pv-info-section {
  display: flex;
  gap: 12px;
  margin-bottom: 16px;
}
.pv-info-box { flex: 1; }
.pv-info-label {
  font-size: 7px;
  text-transform: uppercase;
  letter-spacing: 0.8px;
  margin-bottom: 2px;
  font-weight: bold;
}
.pv-info-value { font-size: 9px; color: #333; }
.pv-info-value strong { font-size: 10px; display: block; margin-bottom: 1px; }

/* ── Preview Items Table ── */
.pv-table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 16px;
}
.pv-table th {
  padding: 6px 8px;
  text-align: center;
  font-size: 8px;
  text-transform: uppercase;
  letter-spacing: 0.4px;
  border-bottom: 2px solid;
}
.pv-table th.text-left { text-align: left; }
.pv-table th.text-right { text-align: right; }
.pv-table td {
  padding: 6px 8px;
  text-align: center;
  font-size: 9px;
  vertical-align: top;
}
.pv-table td.text-left { text-align: left; }
.pv-table td.text-right { text-align: right; font-weight: 600; }
.pv-table.style-bordered td { border-bottom: 1px solid #ddd; }
.pv-table.style-minimal td { border-bottom: 1px solid #f0f0f0; }
.pv-table.style-striped tbody tr:nth-child(even) { background: #f9fafb; }

/* ── Preview Totals ── */
.pv-totals { display: flex; margin-bottom: 20px; }
.pv-totals-spacer { flex: 1; }
.pv-totals-box { width: 180px; }
.pv-t-row { display: flex; justify-content: space-between; padding: 4px 0; font-size: 9px; }
.pv-t-grand {
  font-size: 12px;
  font-weight: bold;
  border-top: 2px solid;
  padding-top: 6px;
  margin-top: 2px;
}

/* ── Preview Footer ── */
.pv-footer {
  text-align: center;
  padding-top: 12px;
  border-top: 1px solid #eee;
  color: #999;
  font-size: 8px;
}
.pv-footer strong { color: #1a365d; }

@media (max-width: 700px) {
  .template-editor-body {
    grid-template-columns: 1fr;
  }
  
  .editor-preview {
    order: -1;
  }
  .pv-info-section { flex-wrap: wrap; }
  .pv-info-box { flex: 1 1 45%; min-width: 80px; }
  .pv-totals-box { width: 100%; }
}

/* User Management Styles */
.user-modal {
  max-width: 480px;
}

.credentials-box {
  background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
  border: 1px solid #10b981;
  border-radius: 12px;
  padding: 20px;
  margin-bottom: 24px;
}

.credentials-title {
  display: flex;
  align-items: center;
  gap: 10px;
  color: #047857;
  font-weight: 600;
  margin-bottom: 12px;
  font-size: 15px;
}

.credentials-content p {
  color: #065f46;
  font-size: 14px;
  margin-bottom: 16px;
}

.password-display {
  display: flex;
  align-items: center;
  gap: 12px;
}

.password-text {
  flex: 1;
  background: white;
  padding: 12px 16px;
  border-radius: 8px;
  font-family: 'Consolas', 'Monaco', monospace;
  font-size: 16px;
  font-weight: 600;
  color: #111827;
  letter-spacing: 1px;
  border: 1px solid #d1fae5;
}

.copy-btn {
  display: flex;
  align-items: center;
  gap: 6px;
  padding: 12px 16px;
  background: #10b981;
  color: white;
  border: none;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 500;
  transition: background 0.2s;
}

.copy-btn:hover {
  background: #059669;
}

.credentials-note {
  margin-top: 16px;
  padding: 12px;
  background: rgba(255, 255, 255, 0.7);
  border-radius: 8px;
  font-size: 13px;
  color: #047857;
}

.form-group {
  margin-bottom: 20px;
}

.form-group:last-child {
  margin-bottom: 0;
}

.form-group label {
  display: block;
  font-weight: 500;
  color: #374151;
  margin-bottom: 8px;
  font-size: 14px;
}

.form-group input[type="text"],
.form-group input[type="email"],
.form-group input[type="password"] {
  width: 100%;
  padding: 12px 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 15px;
  transition: border-color 0.2s, box-shadow 0.2s;
}

.form-group input:focus {
  outline: none;
  border-color: #e8674a;
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.1);
}

.role-selector {
  display: flex;
  gap: 16px;
}

.role-option {
  flex: 1;
  position: relative;
}

.role-option input[type="radio"] {
  position: absolute;
  opacity: 0;
  width: 0;
  height: 0;
}

.role-card {
  display: flex;
  flex-direction: column;
  align-items: center;
  gap: 8px;
  padding: 16px;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  cursor: pointer;
  transition: all 0.2s;
  background: white;
}

.role-option input[type="radio"]:checked + .role-card {
  border-color: #e8674a;
  background: #fef4f2;
}

.role-option input[type="radio"]:focus + .role-card {
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.2);
}

.role-icon {
  font-size: 24px;
}

.role-card span:last-child {
  font-weight: 500;
  color: #374151;
}

.role-option input[type="radio"]:checked + .role-card span:last-child {
  color: #e8674a;
}

.input-hint {
  font-size: 12px;
  color: #6b7280;
  margin-top: 6px;
}

.btn-primary {
  background: #e8674a;
  color: white;
  border: none;
  padding: 12px 24px;
  border-radius: 10px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
  font-family: inherit;
  box-shadow: 0 4px 12px rgba(232,103,74,0.25);
}

.btn-primary:hover:not(:disabled) {
  background: #d4573c;
  transform: translateY(-1px);
  box-shadow: 0 6px 18px rgba(232,103,74,0.35);
}

.btn-primary:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.btn-secondary {
  background: #f3f4f6;
  color: #374151;
  border: 1px solid #d1d5db;
  padding: 12px 24px;
  border-radius: 8px;
  font-weight: 500;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-secondary:hover {
  background: #e5e7eb;
}

/* Error Alert */
.error-alert {
  background: #fef2f2;
  border: 1px solid #fecaca;
  color: #dc2626;
  padding: 12px 16px;
  border-radius: 8px;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 10px;
  font-size: 14px;
}

/* Temp Password Alert */
.temp-password-alert {
  background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
  border: 1px solid #10b981;
  border-radius: 12px;
  padding: 20px;
  display: flex;
  gap: 16px;
}

.temp-password-alert .alert-icon {
  font-size: 28px;
}

.temp-password-alert .alert-content h4 {
  color: #047857;
  font-size: 16px;
  margin: 0 0 8px;
}

.temp-password-alert .alert-content > p {
  color: #065f46;
  font-size: 14px;
  margin: 0 0 16px;
}

.credentials-box {
  background: white;
  border-radius: 8px;
  padding: 16px;
  margin-bottom: 12px;
}

.credential-item {
  display: flex;
  align-items: center;
  gap: 12px;
  padding: 8px 0;
}

.credential-item:not(:last-child) {
  border-bottom: 1px solid #e5e7eb;
}

.credential-item label {
  font-weight: 500;
  color: #374151;
  min-width: 140px;
}

.credential-item span {
  color: #111827;
}

.credential-item .password-display {
  background: #f3f4f6;
  padding: 8px 12px;
  border-radius: 6px;
  font-family: 'Consolas', 'Monaco', monospace;
  font-size: 14px;
  letter-spacing: 1px;
  color: #111827;
}

.btn-copy {
  background: none;
  border: none;
  font-size: 16px;
  cursor: pointer;
  padding: 4px 8px;
  border-radius: 4px;
  transition: background 0.2s;
}

.btn-copy:hover {
  background: #e5e7eb;
}

.password-notice {
  font-size: 13px;
  color: #047857;
  margin: 0;
}

/* Role Selector */
.role-selector {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.role-option {
  cursor: pointer;
}

.role-option input[type="radio"] {
  display: none;
}

.role-content {
  display: flex;
  align-items: center;
  gap: 14px;
  padding: 14px 16px;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  transition: all 0.2s;
}

.role-option.active .role-content,
.role-option:has(input:checked) .role-content {
  border-color: #e8674a;
  background: #fef4f2;
}

.role-icon {
  font-size: 24px;
}

.role-details {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.role-details strong {
  font-size: 14px;
  color: #111827;
}

.role-details span {
  font-size: 12px;
  color: #6b7280;
}

/* Form Elements */
.form-control {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 14px;
  transition: border-color 0.2s, box-shadow 0.2s;
}

.form-control:focus {
  outline: none;
  border-color: #e8674a;
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.1);
}

.form-control:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
}

.form-hint {
  display: block;
  margin-top: 6px;
  font-size: 12px;
  color: #6b7280;
}

/* User Modal Specific */
.user-modal {
  max-width: 500px;
}

/* Role Permissions Styles */
.roles-permissions {
  display: grid;
  grid-template-columns: repeat(auto-fit, minmax(320px, 1fr));
  gap: 24px;
  margin-top: 20px;
}

.role-permissions-card {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  padding: 20px;
  transition: all 0.2s;
}

.role-permissions-card.locked {
  opacity: 0.7;
}

.role-header {
  display: flex;
  align-items: flex-start;
  gap: 14px;
  margin-bottom: 20px;
  padding-bottom: 16px;
  border-bottom: 1px solid #e5e7eb;
}

.role-icon-lg {
  font-size: 32px;
  width: 50px;
  height: 50px;
  background: linear-gradient(135deg, #fff 0%, #f3f4f6 100%);
  border-radius: 12px;
  display: flex;
  align-items: center;
  justify-content: center;
  box-shadow: 0 2px 4px rgba(0,0,0,0.05);
}

.role-title {
  flex: 1;
}

.role-title h3 {
  font-size: 18px;
  font-weight: 600;
  color: #111827;
  margin: 0 0 4px;
}

.role-title p {
  font-size: 13px;
  color: #6b7280;
  margin: 0;
}

.plan-badge {
  background: linear-gradient(135deg, #e8674a 0%, #f09c7c 100%);
  color: white;
  font-size: 11px;
  padding: 4px 10px;
  border-radius: 12px;
  font-weight: 600;
}

.permissions-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.permission-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 12px 14px;
  background: white;
  border-radius: 8px;
  border: 1px solid #e5e7eb;
}

.permission-item.always-on {
  background: #f0fdf4;
  border-color: #bbf7d0;
}

.permission-item.disabled-perm {
  background: #fafafa;
  border-color: #e5e7eb;
}

.permission-name {
  font-size: 14px;
  font-weight: 500;
  color: #374151;
}

.permission-status {
  font-size: 12px;
  font-weight: 500;
  padding: 4px 10px;
  border-radius: 12px;
}

.permission-status.enabled {
  background: #dcfce7;
  color: #166534;
}

.permission-status.disabled {
  background: #f3f4f6;
  color: #6b7280;
}

/* Toggle Switch */
.toggle-switch {
  position: relative;
  display: inline-block;
  width: 48px;
  height: 26px;
  cursor: pointer;
}

.toggle-switch input {
  opacity: 0;
  width: 0;
  height: 0;
}

.toggle-slider {
  position: absolute;
  top: 0;
  left: 0;
  right: 0;
  bottom: 0;
  background-color: #d1d5db;
  border-radius: 26px;
  transition: 0.3s;
}

.toggle-slider:before {
  position: absolute;
  content: "";
  height: 20px;
  width: 20px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: 0.3s;
  box-shadow: 0 2px 4px rgba(0,0,0,0.15);
}

.toggle-switch input:checked + .toggle-slider {
  background-color: #e8674a;
}

.toggle-switch input:checked + .toggle-slider:before {
  transform: translateX(22px);
}

.toggle-switch input:disabled + .toggle-slider {
  background-color: #e5e7eb;
  cursor: not-allowed;
}

.toggle-switch input:disabled + .toggle-slider:before {
  background-color: #f3f4f6;
}

/* Settings Form Styles */
.settings-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.divider {
  height: 1px;
  background: #e5e7eb;
  margin: 8px 0;
}

.subsection-title {
  font-size: 16px;
  font-weight: 600;
  color: #374151;
  margin: 0;
}

/* Subscription Test Grid */
.subscription-test-grid {
  display: grid;
  grid-template-columns: repeat(2, 1fr);
  gap: 16px;
  margin-bottom: 16px;
}

/* Toggle Setting Row */
.toggle-setting {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px;
  background: #f9fafb;
  border-radius: 10px;
  border: 1px solid #e5e7eb;
}

.toggle-info {
  flex: 1;
  padding-right: 16px;
}

.toggle-label {
  font-size: 14px;
  font-weight: 500;
  color: #111827;
  display: block;
  margin-bottom: 4px;
}

.toggle-description {
  font-size: 13px;
  color: #6b7280;
  margin: 0;
}

/* Support Section Styles */
.support-info {
  margin-bottom: 24px;
}

.support-email-badge {
  display: inline-flex;
  align-items: center;
  gap: 12px;
  background: linear-gradient(135deg, #fef4f2 0%, #fde8e3 100%);
  border: 1px solid #f9c4b8;
  border-radius: 12px;
  padding: 16px 24px;
}

.email-icon {
  font-size: 28px;
}

.email-details {
  display: flex;
  flex-direction: column;
  gap: 2px;
}

.email-label {
  font-size: 12px;
  color: #6b7280;
  text-transform: uppercase;
  font-weight: 500;
}

.email-link {
  font-size: 18px;
  font-weight: 600;
  color: #e8674a;
  text-decoration: none;
}

.email-link:hover {
  text-decoration: underline;
}

.support-form {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.form-control.textarea {
  resize: vertical;
  min-height: 120px;
  font-family: inherit;
}

/* Form group enhancements */
.form-group {
  margin-bottom: 0;
}

.form-label {
  display: block;
  font-size: 14px;
  font-weight: 500;
  color: #374151;
  margin-bottom: 8px;
}

.form-control {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 14px;
  transition: border-color 0.2s, box-shadow 0.2s;
  background: white;
}

.form-control:focus {
  outline: none;
  border-color: #e8674a;
  box-shadow: 0 0 0 3px rgba(232, 103, 74, 0.1);
}

.form-control:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
}

.help-text {
  font-size: 12px;
  color: #6b7280;
  margin-top: 6px;
}

/* ===== Billing Section ===== */
.billing-header {
  display: flex;
  justify-content: space-between;
  align-items: flex-start;
  margin-bottom: 24px;
}

.subscription-status-card {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  border-radius: 10px;
  margin-bottom: 24px;
  border: 1px solid #e5e7eb;
}
.subscription-status-card.status-active { background: #f0fdf4; border-color: #bbf7d0; }
.subscription-status-card.status-trial { background: #eff6ff; border-color: #bfdbfe; }
.subscription-status-card.status-past_due { background: #fef3c7; border-color: #fcd34d; }
.subscription-status-card.status-cancelled,
.subscription-status-card.status-expired { background: #fef2f2; border-color: #fecaca; }
.subscription-status-card.status-pending { background: #fefce8; border-color: #fef08a; }

.status-info { display: flex; align-items: center; gap: 12px; }

.status-badge {
  font-weight: 600;
  font-size: 13px;
  padding: 4px 12px;
  border-radius: 20px;
}
.status-badge.badge-active { background: #dcfce7; color: #166534; }
.status-badge.badge-trial { background: #dbeafe; color: #1e40af; }
.status-badge.badge-past_due { background: #fef3c7; color: #92400e; }
.status-badge.badge-cancelled,
.status-badge.badge-expired { background: #fee2e2; color: #991b1b; }
.status-badge.badge-pending { background: #fef9c3; color: #854d0e; }

.status-details { font-size: 14px; color: #4b5563; }
.status-actions { display: flex; gap: 8px; }

/* Billing table */
.billing-table-wrapper { overflow-x: auto; }
.billing-table {
  width: 100%;
  border-collapse: collapse;
  font-size: 14px;
}
.billing-table th {
  text-align: left;
  font-weight: 600;
  color: #6b7280;
  font-size: 12px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
  padding: 10px 12px;
  border-bottom: 2px solid #e5e7eb;
}
.billing-table td {
  padding: 12px;
  border-bottom: 1px solid #f3f4f6;
  color: #374151;
}
.payment-desc { display: flex; flex-direction: column; gap: 2px; }
.payment-type { font-size: 12px; color: #9ca3af; }
.amount-cell { font-weight: 600; font-variant-numeric: tabular-nums; }
.payment-method { font-size: 13px; color: #4b5563; }
.payment-status {
  display: inline-block;
  font-size: 12px;
  font-weight: 500;
  padding: 2px 8px;
  border-radius: 10px;
}
.payment-status.status-paid { background: #dcfce7; color: #166534; }
.payment-status.status-pending { background: #fef9c3; color: #854d0e; }
.payment-status.status-failed { background: #fee2e2; color: #991b1b; }
.payment-status.status-expired { background: #f3f4f6; color: #6b7280; }
.payment-status.status-refunded { background: #ede9fe; color: #5b21b6; }

.billing-empty {
  text-align: center;
  padding: 40px 20px;
  color: #6b7280;
}
.billing-empty .empty-icon { font-size: 40px; margin-bottom: 12px; }
.billing-empty .text-muted { font-size: 13px; color: #9ca3af; }

/* Cancel Modal */
.modal-overlay {
  position: fixed;
  top: 0; left: 0; right: 0; bottom: 0;
  background: rgba(0,0,0,0.5);
  display: flex;
  align-items: center;
  justify-content: center;
  z-index: 9999;
  backdrop-filter: blur(2px);
}
.modal-content {
  background: white;
  border-radius: 12px;
  padding: 28px;
  max-width: 480px;
  width: 90%;
  box-shadow: 0 20px 60px -12px rgba(0,0,0,0.25);
}
.modal-content h3 {
  font-size: 20px;
  font-weight: 700;
  color: #111827;
  margin: 0 0 8px 0;
}
.cancel-warning {
  display: flex;
  gap: 12px;
  background: #fef3c7;
  border: 1px solid #fcd34d;
  border-radius: 8px;
  padding: 12px 16px;
  margin: 16px 0;
}
.cancel-warning .warning-icon { font-size: 20px; flex-shrink: 0; }
.cancel-warning p { margin: 0; font-size: 14px; color: #92400e; }
.modal-actions {
  display: flex;
  gap: 12px;
  justify-content: flex-end;
  margin-top: 20px;
}

/* Renew Modal */
.renew-modal { max-width: 560px; }
.renew-plan-cards {
  display: flex;
  gap: 12px;
  margin: 20px 0;
}
.renew-plan-card {
  flex: 1;
  border: 2px solid #e5e7eb;
  border-radius: 10px;
  padding: 16px;
  cursor: pointer;
  transition: all 0.2s ease;
  position: relative;
}
.renew-plan-card:hover { border-color: #f9c4b8; }
.renew-plan-card.selected { border-color: #e8674a; background: #fef4f2; }
.renew-plan-card.highlight { border-color: #f9c4b8; }
.renew-plan-card .popular-tag {
  position: absolute;
  top: -9px;
  left: 50%;
  transform: translateX(-50%);
  background: #e8674a;
  color: white;
  font-size: 10px;
  font-weight: 600;
  padding: 2px 10px;
  border-radius: 10px;
  white-space: nowrap;
}
.renew-plan-card .plan-name { font-weight: 600; font-size: 16px; color: #111827; margin-bottom: 4px; }
.renew-plan-card .plan-price { font-size: 22px; font-weight: 700; color: #111827; margin-bottom: 10px; }
.renew-plan-card .plan-price span { font-size: 13px; font-weight: 400; color: #6b7280; }
.renew-plan-card ul {
  list-style: none;
  padding: 0;
  margin: 0;
}
.renew-plan-card li {
  font-size: 12px;
  color: #4b5563;
  padding: 2px 0;
}
.renew-plan-card li::before {
  content: '✓';
  color: #10b981;
  margin-right: 6px;
}

.renew-months { margin-bottom: 16px; }
.months-options { display: flex; gap: 8px; margin-top: 8px; }
.month-option {
  flex: 1;
  padding: 10px 8px;
  border: 2px solid #e5e7eb;
  border-radius: 8px;
  background: white;
  cursor: pointer;
  font-size: 13px;
  font-weight: 500;
  text-align: center;
  transition: all 0.15s ease;
  position: relative;
}
.month-option:hover { border-color: #f9c4b8; }
.month-option.active { border-color: #e8674a; background: #fef4f2; color: #d4573c; }
.save-badge {
  display: block;
  font-size: 10px;
  font-weight: 600;
  color: #059669;
  margin-top: 2px;
}

.renew-summary {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 12px 16px;
  margin-bottom: 16px;
}
.proration-info {
  margin-bottom: 10px;
  padding-bottom: 8px;
  border-bottom: 1px solid #e5e7eb;
}
.proration-info small {
  color: #6b7280;
  font-size: 12px;
}
.summary-row {
  display: flex;
  justify-content: space-between;
  font-size: 14px;
  color: #4b5563;
  margin-bottom: 8px;
}
.summary-row.credit {
  color: #059669;
}
.summary-total {
  display: flex;
  justify-content: space-between;
  font-size: 16px;
  font-weight: 700;
  color: #111827;
  border-top: 1px solid #e5e7eb;
  padding-top: 8px;
}

.payment-note {
  text-align: center;
  font-size: 12px;
  color: #9ca3af;
  margin-top: 12px;
}
.payment-note .lock-icon { margin-right: 4px; }

/* Button variants */
.btn-danger {
  background: #ef4444;
  color: white;
  border: none;
  cursor: pointer;
  padding: 8px 16px;
  border-radius: 6px;
  font-weight: 500;
  transition: background 0.2s ease;
}
.btn-danger:hover:not(:disabled) { background: #dc2626; }
.btn-danger:disabled { opacity: 0.6; cursor: not-allowed; }

.btn-ghost {
  background: transparent;
  color: #6b7280;
  border: 1px solid #e5e7eb;
  cursor: pointer;
  padding: 6px 14px;
  border-radius: 6px;
  font-size: 13px;
  transition: all 0.2s ease;
}
.btn-ghost:hover { background: #f9fafb; color: #374151; }

.text-muted { color: #9ca3af; }
</style>