<template>
  <div class="settings-container">
    <main class="main-content">
      <div class="settings-layout">
        <!-- Settings Navigation Sidebar -->
        <div class="settings-sidebar">
          <div class="brand-section">
            <div class="brand-logo"></div>
            <span class="brand-name">GoSevia</span>
          </div>
          
          <!-- Organization Section -->
          <div class="nav-section">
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
          
          <!-- Account Section -->
          <div class="nav-section">
            <div class="section-label">MY ACCOUNT</div>
            <div class="nav-links">
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'profile' }]"
                @click.prevent="activeSection = 'profile'"
              >
                Profile
              </a>
              <a 
                href="#" 
                :class="['nav-chip', { active: activeSection === 'password' }]"
                @click.prevent="activeSection = 'password'"
              >
                Change Password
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
                href="#" 
                :class="['nav-chip', { active: activeSection === 'reports-settings' }]"
                @click.prevent="activeSection = 'reports-settings'"
              >
                Reports Settings
              </a>
            </div>
          </div>
          
          <!-- Support Section -->
          <div class="nav-section">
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
          <div class="plan-card">
            <div class="plan-label">Current Plan:</div>
            <strong class="plan-name">{{ currentPlan.name || 'Growth' }}</strong>
          </div>
        </div>
        
        <!-- Main Settings Content -->
        <div class="settings-content">
          <!-- Breadcrumbs -->
          <div class="breadcrumbs">
            <span class="breadcrumb-link">Settings</span>
            <span class="breadcrumb-separator">›</span>
            <span class="breadcrumb-link">Organization</span>
          </div>
          
          <!-- Loading State -->
          <div v-if="loading" class="text-center py-5">
            <div class="spinner-border text-primary" role="status">
              <span class="visually-hidden">Loading settings...</span>
            </div>
            <div class="mt-2">Loading settings...</div>
          </div>
          
          <!-- Settings Content Based on Active Section -->
          <div v-else>
            <h1>Settings</h1>
            
            <!-- Organization Overview -->
            <div v-if="activeSection === 'overview'">
              <div class="settings-card org-info-card">
                <div class="card-content">
                  <div class="org-details">
                    <h2>Organization Info</h2>
                    <div class="org-info-grid">
                      <div class="info-item">
                        <span class="info-label">Business Name</span>
                        <div class="info-value">{{ organizationInfo.name || 'N/A' }}</div>
                      </div>
                      <div class="info-item">
                        <span class="info-label">Business Type</span>
                        <div class="info-value">{{ formatBusinessType(settings.business_type) }}</div>
                      </div>
                      <div class="info-item">
                        <span class="info-label">Pricing Mode</span>
                        <div class="info-value">{{ formatPricingMode(settings.default_pricing_mode) }}</div>
                      </div>
                      <div class="info-item">
                        <span class="info-label">Currency</span>
                        <div class="info-value">{{ settings.currency || 'PHP' }}</div>
                      </div>
                      <div v-if="organizationInfo.phone" class="info-item">
                        <span class="info-label">Phone</span>
                        <div class="info-value">{{ organizationInfo.phone }}</div>
                      </div>
                      <div v-if="organizationInfo.email" class="info-item">
                        <span class="info-label">Email</span>
                        <div class="info-value">{{ organizationInfo.email }}</div>
                      </div>
                    </div>
                  </div>
                  <div class="org-logo-display">
                    <img 
                      v-if="organizationInfo.logo_url" 
                      :src="organizationInfo.logo_url" 
                      alt="Organization Logo"
                      class="org-logo-img"
                    />
                    <div v-else class="org-logo-placeholder">
                      🏢
                    </div>
                  </div>
                </div>
                <button class="btn btn-primary" @click="editOrganization">
                  Edit Organization Details
                </button>
              </div>
              
              <!-- Current Plan Card -->
              <div class="section-spacing"></div>
              <div class="settings-card plan-info-card">
                <h2>Your Current Plan</h2>
                <div class="plan-details">
                  <div class="plan-info">
                    <div class="plan-price">
                      ₱{{ currentPlan.price || '3,999' }} 
                      <span class="plan-period">/ mo</span>
                    </div>
                    <ul class="plan-features">
                      <li v-for="feature in currentPlan.features" :key="feature">{{ feature }}</li>
                    </ul>
                    <div class="plan-actions">
                      <button class="btn btn-primary" @click="upgradePlan">Upgrade Plan</button>
                    </div>
                  </div>
                  <div class="plan-summary">
                    <div class="plan-name-display">{{ currentPlan.name || 'Growth' }}</div>
                    <div class="plan-price-display">₱ {{ currentPlan.price || '3,999' }} / mo</div>
                    <div class="plan-link">
                      <a href="#" class="link" @click.prevent="viewAllPlans">View all plans →</a>
                    </div>
                  </div>
                </div>
              </div>
              
              <!-- Quick Actions -->
              <div class="section-spacing"></div>
              <div class="quick-actions-grid">
                <div class="settings-card quick-action-card">
                  <h2>Quick Actions</h2>
                  <button class="action-button" @click="manageUsers">
                    Manage Users
                  </button>
                </div>
                <div class="settings-card quick-action-card">
                  <h2>Contact Support</h2>
                  <button class="action-button" @click="contactSupport">
                    Contact Support
                  </button>
                </div>
              </div>
            </div>
            
            <!-- Plan & Billing Section -->
            <div v-else-if="activeSection === 'billing'">
              <!-- Current Plan Overview -->
              <div class="settings-card current-plan-card">
                <div class="plan-header">
                  <div>
                    <h2>Your Current Plan</h2>
                    <p class="section-description">Manage your subscription and billing</p>
                  </div>
                  <div class="plan-badge" :class="currentPlan.slug">
                    {{ currentPlan.name }}
                  </div>
                </div>
                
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
                  <button class="btn btn-primary" @click="showUpgradeModal = true">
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
                      class="btn btn-outline btn-sm"
                      @click="showRenewModal = true"
                    >
                      Renew Subscription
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
                      v-if="orgStore.isSubscriptionExpired || orgStore.subscriptionStatus === 'pending' || orgStore.subscriptionStatus === 'past_due'"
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
                    <h3>{{ orgStore.isSubscriptionExpired || orgStore.subscriptionStatus === 'pending' ? 'Subscribe to GoSevia' : 'Renew Subscription' }}</h3>
                    <p class="section-description">Choose your plan and billing period</p>
                    
                    <div class="renew-plan-cards">
                      <div 
                        class="renew-plan-card"
                        :class="{ selected: renewPlan === 'basic' }"
                        @click="renewPlan = 'basic'"
                      >
                        <div class="plan-name">Basic</div>
                        <div class="plan-price">₱2,499<span>/mo</span></div>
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
                        <div class="plan-price">₱3,999<span>/mo</span></div>
                        <ul>
                          <li>Up to 5 users</li>
                          <li>Unlimited invoices</li>
                          <li>Enhanced reports</li>
                          <li>Template editor</li>
                        </ul>
                      </div>
                    </div>

                    <div class="renew-months">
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

                    <div class="renew-summary">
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
                      <button class="btn btn-primary" @click="handleCheckout" :disabled="checkingOut">
                        {{ checkingOut ? 'Processing...' : '🔒 Proceed to Payment' }}
                      </button>
                    </div>

                    <p class="payment-note">
                      <span class="lock-icon">🔒</span>
                      Secure payment powered by Xendit. Supports GCash, GrabPay, Maya, and credit/debit cards.
                    </p>
                  </div>
                </div>
              </Teleport>
              
              <!-- Temporary Tier Switcher (Development Only) -->
              <div class="section-spacing"></div>
              <div class="settings-card dev-only-card">
                <div class="dev-badge">🛠 Development Mode</div>
                <h2>Quick Tier Switch</h2>
                <p class="section-description">Temporary feature for testing - switch tiers instantly without payment</p>
                
                <div class="tier-switch-container">
                  <div 
                    v-for="(plan, slug) in availablePlans" 
                    :key="slug"
                    class="tier-switch-option"
                    :class="{ 'active': currentPlan.slug === slug }"
                  >
                    <div class="tier-info">
                      <h4>{{ plan.name }}</h4>
                      <p>₱{{ formatPrice(plan.price) }}/mo</p>
                    </div>
                    <button 
                      v-if="currentPlan.slug === slug"
                      class="btn btn-secondary btn-sm"
                      disabled
                    >
                      Current
                    </button>
                    <button 
                      v-else
                      class="btn btn-primary btn-sm"
                      @click="switchTierTemporarily(slug)"
                      :disabled="switchingTier"
                    >
                      {{ switchingTier ? 'Switching...' : 'Switch' }}
                    </button>
                  </div>
                </div>
                
                <div class="divider"></div>
                
                <!-- Subscription Status Testing -->
                <h3 class="subsection-title">Subscription Status Testing</h3>
                <p class="section-description">Test trial banner and expiration flows</p>
                
                <div class="subscription-test-grid">
                  <div class="form-group">
                    <label class="form-label">Subscription Status</label>
                    <select v-model="testSubscriptionStatus" class="form-control">
                      <option value="trial">Trial</option>
                      <option value="active">Active (Paid)</option>
                      <option value="expired">Expired</option>
                      <option value="past_due">Past Due</option>
                      <option value="cancelled">Cancelled</option>
                    </select>
                  </div>
                  
                  <div class="form-group" v-if="testSubscriptionStatus === 'trial'">
                    <label class="form-label">Trial Days Remaining</label>
                    <input 
                      type="number" 
                      v-model.number="testTrialDays" 
                      class="form-control"
                      min="0"
                      max="14"
                      placeholder="14"
                    >
                  </div>
                </div>
                
                <button 
                  class="btn btn-warning btn-sm"
                  @click="applyTestSubscriptionStatus"
                  :disabled="applyingSubscriptionStatus"
                >
                  {{ applyingSubscriptionStatus ? 'Applying...' : 'Apply Test Status' }}
                </button>
                
                <div class="dev-note mt-3">
                  <strong>Current Status:</strong> {{ orgStore.subscriptionStatus }} 
                  <span v-if="orgStore.isTrial">({{ orgStore.subscriptionDaysRemaining }} days remaining)</span>
                </div>
                
                <div class="dev-note">
                  <strong>Note:</strong> This will update your organization's plan in the database. 
                  This feature will be removed when payment integration is complete.
                </div>
              </div>
            </div>
            
            <!-- Module Toggles -->
            <div v-else-if="activeSection === 'modules'">
              <div class="settings-card">
                <h2>Module Configuration</h2>
                <p class="section-description">Enable or disable features for your organization.</p>
                
                <div class="module-toggles">
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Invoice Management</label>
                      <p class="toggle-description">Enable invoice creation, editing, and management</p>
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
                  
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Customer Reports</label>
                      <p class="toggle-description">Enable detailed customer analytics and reporting</p>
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
                  
                  <div class="toggle-setting">
                    <div class="toggle-info">
                      <label class="toggle-label">Invoice Customization</label>
                      <p class="toggle-description">Allow custom pricing and invoice modifications</p>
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
                  <div class="form-group">
                    <label class="form-label">Low-Stock Threshold</label>
                    <input 
                      type="number" 
                      v-model.number="settings.low_stock_threshold" 
                      @change="updateSettings"
                      class="form-control"
                      min="1"
                      max="1000"
                      placeholder="10"
                    >
                    <p class="help-text">Items below this quantity will be flagged as low stock</p>
                  </div>
                  
                  <div class="form-group">
                    <label class="form-label">Business Type</label>
                    <select v-model="settings.business_type" @change="updateSettings" class="form-control">
                      <option value="service">Service-Based</option>
                      <option value="product">Product-Based</option>
                      <option value="mixed">Mixed (Service + Product)</option>
                    </select>
                    <p class="help-text">This determines how inventory deductions are handled</p>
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
            
            <!-- Profile Management -->
            <div v-else-if="activeSection === 'profile'">
              <div class="settings-card">
                <h2>Profile Information</h2>
                <p class="section-description">Manage your personal account information.</p>
                
                <div class="form-group">
                  <label class="form-label">Full Name</label>
                  <input 
                    type="text" 
                    v-model="userProfile.name" 
                    class="form-control"
                    placeholder="Enter your full name"
                  >
                </div>
                
                <div class="form-group">
                  <label class="form-label">Email Address</label>
                  <input 
                    type="email" 
                    v-model="userProfile.email" 
                    class="form-control"
                    placeholder="Enter your email"
                    readonly
                  >
                  <p class="help-text">Email cannot be changed. Contact support if needed.</p>
                </div>
                
                <button class="btn btn-primary" @click="updateProfile">
                  Update Profile
                </button>
              </div>
            </div>
            
            <!-- Change Password Section -->
            <div v-else-if="activeSection === 'password'">
              <div class="settings-card">
                <h2>Change Password</h2>
                <p class="section-description">Update your account password. Choose a strong password to keep your account secure.</p>
                
                <!-- Success Message -->
                <div v-if="passwordSuccess" class="alert alert-success mb-4">
                  <i class="bi bi-check-circle me-2"></i>
                  {{ passwordSuccess }}
                </div>
                
                <!-- Error Message -->
                <div v-if="passwordError" class="alert alert-danger mb-4">
                  <i class="bi bi-exclamation-triangle me-2"></i>
                  {{ passwordError }}
                </div>
                
                <div class="form-group">
                  <label class="form-label">Current Password</label>
                  <div class="password-input-wrapper">
                    <input 
                      :type="showCurrentPassword ? 'text' : 'password'" 
                      v-model="passwordForm.current_password" 
                      class="form-control"
                      placeholder="Enter your current password"
                      autocomplete="current-password"
                    >
                    <button 
                      type="button" 
                      class="password-toggle"
                      @click="showCurrentPassword = !showCurrentPassword"
                    >
                      <i :class="showCurrentPassword ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                    </button>
                  </div>
                </div>
                
                <div class="form-group">
                  <label class="form-label">New Password</label>
                  <div class="password-input-wrapper">
                    <input 
                      :type="showNewPassword ? 'text' : 'password'" 
                      v-model="passwordForm.password" 
                      class="form-control"
                      placeholder="Enter new password (min 8 characters)"
                      autocomplete="new-password"
                    >
                    <button 
                      type="button" 
                      class="password-toggle"
                      @click="showNewPassword = !showNewPassword"
                    >
                      <i :class="showNewPassword ? 'bi bi-eye-slash' : 'bi bi-eye'"></i>
                    </button>
                  </div>
                  
                  <!-- Password Strength Indicator -->
                  <div class="password-strength mt-2" v-if="passwordForm.password">
                    <div class="strength-bar">
                      <div 
                        class="strength-fill" 
                        :class="passwordStrengthClass"
                        :style="{ width: passwordStrengthPercent + '%' }"
                      ></div>
                    </div>
                    <small :class="'text-' + passwordStrengthColor">
                      {{ passwordStrengthText }}
                    </small>
                  </div>
                </div>
                
                <div class="form-group">
                  <label class="form-label">Confirm New Password</label>
                  <div class="password-input-wrapper">
                    <input 
                      :type="showNewPassword ? 'text' : 'password'" 
                      v-model="passwordForm.password_confirmation" 
                      class="form-control"
                      :class="{ 'is-invalid': passwordForm.password_confirmation && passwordForm.password !== passwordForm.password_confirmation }"
                      placeholder="Confirm your new password"
                      autocomplete="new-password"
                    >
                  </div>
                  <div v-if="passwordForm.password_confirmation && passwordForm.password !== passwordForm.password_confirmation" class="text-danger small mt-1">
                    Passwords do not match
                  </div>
                  <div v-else-if="passwordForm.password_confirmation && passwordForm.password === passwordForm.password_confirmation" class="text-success small mt-1">
                    Passwords match ✓
                  </div>
                </div>
                
                <button 
                  class="btn btn-primary" 
                  @click="handleChangePassword"
                  :disabled="!isPasswordFormValid || passwordLoading"
                >
                  <span v-if="passwordLoading" class="spinner-border spinner-border-sm me-2"></span>
                  {{ passwordLoading ? 'Updating...' : 'Update Password' }}
                </button>
              </div>
            </div>
            
            <!-- User Management Section -->
            <div v-else-if="activeSection === 'users'">
              <div class="settings-card">
                <div class="section-header">
                  <div>
                    <h2>User Management</h2>
                    <p class="section-description">Manage team members and their access.</p>
                  </div>
                  <div class="user-limit-badge" :class="{ 'at-limit': planUsage.users.remaining === 0 }">
                    {{ planUsage.users.current }} / {{ planUsage.users.limit }} users
                  </div>
                </div>
                
                <!-- Plan Limit Warning -->
                <div v-if="planUsage.users.remaining === 0" class="plan-limit-warning">
                  <div class="warning-content">
                    <span class="warning-icon">⚠️</span>
                    <div class="warning-text">
                      <strong>User limit reached</strong>
                      <p>Your {{ currentPlan.name }} plan allows {{ planUsage.users.limit }} user(s). Upgrade to add more team members.</p>
                    </div>
                    <button class="btn btn-primary btn-sm" @click="activeSection = 'billing'">
                      Upgrade Plan
                    </button>
                  </div>
                </div>
                
                <!-- Users Loading -->
                <div v-if="usersLoading" class="loading-users">
                  <div class="spinner"></div>
                  <p>Loading users...</p>
                </div>
                
                <!-- Current Users List -->
                <div v-else class="users-list">
                  <div 
                    v-for="user in users" 
                    :key="user.id" 
                    class="user-item"
                    :class="{ 'current-user': user.email === userProfile.email }"
                  >
                    <div class="user-avatar">
                      {{ user.name ? user.name.charAt(0).toUpperCase() : 'U' }}
                    </div>
                    <div class="user-info">
                      <div class="user-name">
                        {{ user.name }}
                        <span v-if="user.email === userProfile.email" class="you-tag">(You)</span>
                      </div>
                      <div class="user-email">{{ user.email }}</div>
                    </div>
                    
                    <!-- Role selector for other users -->
                    <div v-if="user.email !== userProfile.email" class="user-role-toggle">
                      <select 
                        :value="user.role"
                        @change="updateUserRole(user, $event.target.value)"
                        class="role-select"
                        :disabled="currentPlan.slug === 'basic'"
                        :title="currentPlan.slug === 'basic' ? 'Upgrade to Growth to manage user roles' : 'Change user role'"
                      >
                        <option value="admin">Admin</option>
                        <option value="staff">Staff</option>
                      </select>
                    </div>
                    
                    <!-- Role badge for current user (not editable) -->
                    <div v-else class="user-role-badge">
                      <span class="role-label">{{ user.role_label || 'Admin' }}</span>
                    </div>
                    
                    <!-- Delete button for other users only -->
                    <button 
                      v-if="user.email !== userProfile.email"
                      class="btn-icon danger" 
                      @click="confirmDeleteUser(user)"
                      title="Remove user"
                      :disabled="currentPlan.slug === 'basic'"
                    >
                      <i class="bi bi-trash"></i>
                    </button>
                  </div>
                  
                  <!-- Empty state if no other users -->
                  <div v-if="users.length <= 1" class="empty-users">
                    <p>No team members added yet. Add users to collaborate.</p>
                  </div>
                </div>
                
                <!-- Add User Button -->
                <div class="add-user-section">
                  <button 
                    class="btn btn-primary"
                    :disabled="planUsage.users.remaining === 0"
                    @click="showAddUserModal"
                  >
                    + Add User
                  </button>
                  <p v-if="planUsage.users.remaining > 0" class="help-text">
                    You can add {{ planUsage.users.remaining }} more user(s)
                  </p>
                  <p v-else class="help-text upgrade-hint">
                    <router-link to="#" @click.prevent="activeSection = 'billing'">
                      Upgrade to Growth
                    </router-link> to add up to 5 users
                  </p>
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
              <div v-if="showTemplateEditor" class="modal-overlay" @click.self="closeTemplateEditor">
                <div class="modal-container template-editor-modal">
                  <div class="modal-header">
                    <h2>Customize {{ editingTemplate?.name }} Template</h2>
                    <button class="modal-close" @click="closeTemplateEditor">&times;</button>
                  </div>
                  
                  <div class="modal-body template-editor-body">
                    <!-- Editor Controls -->
                    <div class="editor-controls">
                      <div class="control-section">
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
                        <div class="color-input">
                          <label>Accent Color</label>
                          <div class="color-picker">
                            <input type="color" v-model="templateConfig.accent_color" />
                            <span>{{ templateConfig.accent_color }}</span>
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
                      
                      <div class="control-section">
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
                        <div class="preview-header" :style="{ borderColor: templateConfig.primary_color }">
                          <div class="preview-company" :style="{ color: templateConfig.primary_color }">Your Company</div>
                          <div class="preview-title" :style="{ color: templateConfig.primary_color }">INVOICE</div>
                        </div>
                        <div class="preview-body">
                          <table class="preview-table" :class="'style-' + templateConfig.table_style">
                            <thead :style="{ background: templateConfig.primary_color + '15', color: templateConfig.primary_color }">
                              <tr>
                                <th>Item</th>
                                <th>Qty</th>
                                <th>Price</th>
                              </tr>
                            </thead>
                            <tbody>
                              <tr><td>Sample Product</td><td>2</td><td>₱500.00</td></tr>
                              <tr><td>Another Item</td><td>1</td><td>₱250.00</td></tr>
                            </tbody>
                          </table>
                          <div class="preview-total" :style="{ color: templateConfig.primary_color }">
                            Total: ₱1,250.00
                          </div>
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
          
          <!-- Error State -->
          <div v-if="error" class="alert alert-danger mt-4">
            <i class="bi bi-exclamation-triangle me-2"></i>
            {{ error }}
          </div>
          
          <!-- Success Message -->
          <div v-if="successMessage" class="alert alert-success mt-4">
            <i class="bi bi-check-circle me-2"></i>
            {{ successMessage }}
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
    
    <!-- Add User Modal -->
    <div v-if="showUserModal" class="modal-overlay" @click.self="closeUserModal">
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
          
          <!-- Success message with temporary password -->
          <div v-if="temporaryPassword" class="temp-password-alert">
            <div class="alert-icon">✅</div>
            <div class="alert-content">
              <h4>User Created Successfully!</h4>
              <p>Share these credentials securely with the new user:</p>
              <div class="credentials-box">
                <div class="credential-item">
                  <label>Email:</label>
                  <span>{{ userForm.email }}</span>
                </div>
                <div class="credential-item">
                  <label>Temporary Password:</label>
                  <code class="password-display">{{ temporaryPassword }}</code>
                  <button class="btn-copy" @click="copyPassword" title="Copy password">
                    📋
                  </button>
                </div>
              </div>
              <p class="password-notice">⚠️ The user should change this password after first login.</p>
            </div>
          </div>
          
          <!-- User Form -->
          <div v-else>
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
                placeholder="user@company.com"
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
              <label for="user-password">Password (Optional)</label>
              <input 
                type="password" 
                id="user-password"
                v-model="userForm.password"
                placeholder="Leave blank to auto-generate"
                class="form-control"
              />
              <small class="form-hint">If left blank, a secure password will be generated automatically.</small>
            </div>
          </div>
        </div>
        
        <div class="modal-footer">
          <button class="btn btn-secondary" @click="closeUserModal">
            {{ temporaryPassword ? 'Close' : 'Cancel' }}
          </button>
          <button 
            v-if="!temporaryPassword"
            class="btn btn-primary" 
            @click="saveUser"
            :disabled="savingUser || !userForm.name || !userForm.email"
          >
            {{ savingUser ? 'Saving...' : (editingUser ? 'Update User' : 'Add User') }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script>
import { ref, computed, onMounted, watch } from 'vue'
import { useAuthStore } from '../stores/auth.js'
import { useOrganizationStore } from '../stores/organization.js'
import ApiService from '../services/api.js'
import { PLANS, PLAN_HIERARCHY, getPlanComparison, formatPlanPrice } from '../utils/plans.js'

export default {
  name: 'Settings',
  setup() {
    const authStore = useAuthStore()
    const orgStore = useOrganizationStore()
    
    // Reactive data
    const loading = ref(true)
    const error = ref(null)
    const successMessage = ref('')
    const activeSection = ref('overview')
    const showUpgradeModal = ref(false)
    const switchingTier = ref(false)
    const showOrgEditModal = ref(false)
    const savingOrg = ref(false)
    
    // Subscription testing state
    const testSubscriptionStatus = ref('trial')
    const testTrialDays = ref(14)
    const applyingSubscriptionStatus = ref(false)

    // Billing & Subscription state
    const billingHistory = ref([])
    const billingLoading = ref(false)
    const showCancelModal = ref(false)
    const showRenewModal = ref(false)
    const cancelling = ref(false)
    const checkingOut = ref(false)
    const renewPlan = ref('growth')
    const renewMonths = ref(1)
    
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
    const temporaryPassword = ref(null)
    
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
      enhanced_reports_enabled: false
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
    
    // Password change form
    const passwordForm = ref({
      current_password: '',
      password: '',
      password_confirmation: ''
    })
    const passwordLoading = ref(false)
    const passwordError = ref('')
    const passwordSuccess = ref('')
    const showCurrentPassword = ref(false)
    const showNewPassword = ref(false)
    
    // Plan data
    const currentPlan = ref({
      slug: 'basic',
      name: 'Basic',
      price: 2499,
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
    
    // Computed
    const availablePlans = computed(() => {
      const plans = {}
      for (const [slug, plan] of Object.entries(PLANS)) {
        plans[slug] = {
          name: plan.name,
          price: plan.price,
          tagline: plan.display.tagline,
          highlight: plan.display.highlight,
          featureSummary: plan.display.featureSummary
        }
      }
      return plans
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
        
        console.log('Loading settings data...')
        
        // Load settings, user profile, and plan data in parallel
        const [settingsResponse, userResponse] = await Promise.all([
          ApiService.getSettings(),
          ApiService.getUser()
        ])
        
        // Update settings - handle both wrapped and unwrapped response
        const settingsData = settingsResponse?.data || settingsResponse
        if (settingsData) {
          console.log('Loaded settings from API:', settingsData)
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
          console.log('Organization data not available:', orgError.message)
        }
        
        // Load plan data
        await loadPlanData()
        
        // Load templates
        await loadTemplates()
        
        // Load users (for team management)
        await loadUsers()
        
        console.log('Settings data loaded successfully:', {
          settings: settings.value,
          userProfile: userProfile.value,
          organizationInfo: organizationInfo.value
        })
        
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
          enhanced_reports_enabled: settings.value.enhanced_reports_enabled
        }
        
        const response = await ApiService.updateSettings(dbSettings)
        console.log('Settings updated:', response)
        
        // Update the organization store so navigation reflects changes immediately
        await orgStore.updateSettings(dbSettings)
        
        showSuccessMessage('Settings updated successfully')
        
      } catch (err) {
        console.error('Settings update error:', err)
        error.value = err.response?.data?.message || err.message || 'Failed to update settings'
      }
    }
    
    async function updateProfile() {
      try {
        // Use authStore like Profile.vue does
        const result = await authStore.updateProfile({
          name: userProfile.value.name
        })
        
        if (result.success) {
          showSuccessMessage('Profile updated successfully')
        } else {
          error.value = result.error || 'Failed to update profile'
        }
      } catch (err) {
        console.error('Profile update error:', err)
        error.value = err.response?.data?.message || err.message || 'Failed to update profile'
      }
    }
    
    // Password strength computed properties
    const passwordStrength = computed(() => {
      const password = passwordForm.value.password
      if (!password) return 0
      
      let strength = 0
      if (password.length >= 8) strength += 25
      if (password.length >= 12) strength += 10
      if (/[a-z]/.test(password)) strength += 15
      if (/[A-Z]/.test(password)) strength += 15
      if (/[0-9]/.test(password)) strength += 15
      if (/[^a-zA-Z0-9]/.test(password)) strength += 20
      
      return Math.min(strength, 100)
    })
    
    const passwordStrengthPercent = computed(() => passwordStrength.value)
    
    const passwordStrengthClass = computed(() => {
      const strength = passwordStrength.value
      if (strength < 30) return 'weak'
      if (strength < 60) return 'fair'
      if (strength < 80) return 'good'
      return 'strong'
    })
    
    const passwordStrengthColor = computed(() => {
      const strength = passwordStrength.value
      if (strength < 30) return 'danger'
      if (strength < 60) return 'warning'
      if (strength < 80) return 'info'
      return 'success'
    })
    
    const passwordStrengthText = computed(() => {
      const strength = passwordStrength.value
      if (strength < 30) return 'Weak - Add more characters'
      if (strength < 60) return 'Fair - Add uppercase or symbols'
      if (strength < 80) return 'Good - Almost there!'
      return 'Strong password!'
    })
    
    const isPasswordFormValid = computed(() => {
      return passwordForm.value.current_password.length > 0 &&
             passwordForm.value.password.length >= 8 &&
             passwordForm.value.password === passwordForm.value.password_confirmation
    })
    
    async function handleChangePassword() {
      passwordError.value = ''
      passwordSuccess.value = ''
      passwordLoading.value = true
      
      try {
        const response = await ApiService.changePassword({
          current_password: passwordForm.value.current_password,
          password: passwordForm.value.password,
          password_confirmation: passwordForm.value.password_confirmation
        })
        
        if (response.success) {
          passwordSuccess.value = 'Password changed successfully!'
          // Clear the form
          passwordForm.value = {
            current_password: '',
            password: '',
            password_confirmation: ''
          }
        } else {
          passwordError.value = response.message || 'Failed to change password'
        }
      } catch (err) {
        console.error('Change password error:', err)
        passwordError.value = err.response?.data?.message || err.message || 'Failed to change password'
      } finally {
        passwordLoading.value = false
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
    
    function getSectionTitle(section) {
      const titles = {
        'billing': 'Plan & Billing',
        'users': 'User Management',
        'password': 'Change Password',
        'invoicing-settings': 'Invoicing Settings',
        'reports-settings': 'Reports Settings',
        'support': 'Contact Support'
      }
      return titles[section] || 'Settings'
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
      templateConfig.value = {
        primary_color: template.config?.primary_color || '#1a365d',
        secondary_color: template.config?.secondary_color || '#2d3748',
        accent_color: template.config?.accent_color || '#3182ce',
        font_family: template.config?.font_family || 'Inter, sans-serif',
        table_style: template.config?.table_style || 'bordered',
        show_logo: template.config?.show_logo !== false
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
          primary_color: '#1a365d',
          secondary_color: '#2d3748',
          accent_color: '#3182ce',
          font_family: 'Inter, sans-serif',
          table_style: 'bordered',
          show_logo: true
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
      const prices = { basic: 2499, growth: 3999 }
      const base = prices[renewPlan.value] || 2499
      let total = base * renewMonths.value
      // Apply discount for longer periods
      if (renewMonths.value >= 12) total = Math.round(total * 0.9)
      else if (renewMonths.value >= 6) total = Math.round(total * 0.95)
      return total
    }

    async function handleCheckout() {
      try {
        checkingOut.value = true
        const type = orgStore.subscriptionStatus === 'active' ? 'renewal' : 'new'
        const response = await ApiService.checkoutSubscription(renewPlan.value, renewMonths.value, type)
        
        if (response.success && response.data) {
          if (response.data.checkout_url) {
            // Store invoice ID for verification after redirect
            if (response.data.invoice_id) {
              localStorage.setItem('gosevia_pending_invoice', response.data.invoice_id)
            }
            // Redirect to Xendit checkout page
            window.location.href = response.data.checkout_url
          } else if (response.data.mode === 'manual') {
            // Xendit not configured — show instructions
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
      // Retrieve invoice ID stored before Xendit redirect
      const invoiceId = localStorage.getItem('gosevia_pending_invoice')

      if (paymentStatus === 'success' && invoiceId) {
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
          }
        } catch (err) {
          console.error('Payment verification error:', err)
        }
        // Clean URL parameters
        window.history.replaceState({}, '', window.location.pathname)
      } else if (paymentStatus === 'success' && !invoiceId) {
        // Xendit redirected but no stored invoice — just refresh status
        activeSection.value = 'billing'
        showSuccessMessage('Payment received! Refreshing your subscription status...')
        await orgStore.loadSubscriptionStatus()
        await orgStore.loadPlanData()
        await loadBillingHistory()
        window.history.replaceState({}, '', window.location.pathname)
      } else if (paymentStatus === 'failed' || paymentStatus === 'cancelled') {
        activeSection.value = 'billing'
        localStorage.removeItem('gosevia_pending_invoice')
        error.value = 'Payment was not completed. You can try again anytime.'
        window.history.replaceState({}, '', window.location.pathname)
      }
    }

    function formatPaymentMethod(method) {
      if (!method) return '—'
      const methods = {
        // Xendit payment method/channel names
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
        // Try to load plan from API
        const planResponse = await ApiService.getCurrentPlan()
        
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
        
        // Load plan comparison
        planComparisonData.value = getPlanComparison()
        
      } catch (err) {
        console.log('Plan data load error (using defaults):', err.message)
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
      try {
        const response = await ApiService.requestPlanUpgrade(planSlug)
        if (response.success) {
          showSuccessMessage(response.message || 'Upgrade request submitted!')
        } else {
          error.value = response.error || 'Failed to request upgrade'
        }
      } catch (err) {
        console.error('Upgrade request error:', err)
        showSuccessMessage('Plan upgrade request received. Our team will contact you shortly.')
      }
    }
    
    // Temporary tier switch for development
    async function switchTierTemporarily(planSlug) {
      try {
        switchingTier.value = true
        
        // Call backend API to switch tier
        const response = await ApiService.switchTierDev(planSlug)
        
        if (response.success) {
          // Update local state
          currentPlan.value = {
            slug: planSlug,
            name: PLANS[planSlug].name,
            price: PLANS[planSlug].price,
            tagline: PLANS[planSlug].display.tagline,
            featureSummary: PLANS[planSlug].display.featureSummary
          }
          
          // Update usage limits
          planUsage.value.users.limit = PLANS[planSlug].limits.users
          planUsage.value.users.remaining = PLANS[planSlug].limits.users - planUsage.value.users.current
          
          // Update invoice limits
          const invoiceLimit = PLANS[planSlug].limits.invoicesPerMonth
          planUsage.value.invoices.limit = invoiceLimit
          planUsage.value.invoices.remaining = invoiceLimit !== null 
            ? invoiceLimit - planUsage.value.invoices.current 
            : null
          
          showSuccessMessage(`Switched to ${PLANS[planSlug].name} plan! Refresh the page to see all changes.`)
          
          // Reload page after short delay to apply all changes
          setTimeout(() => {
            window.location.reload()
          }, 1500)
        } else {
          error.value = response.error || 'Failed to switch tier'
        }
      } catch (err) {
        console.error('Tier switch error:', err)
        error.value = 'Failed to switch tier. Check console for details.'
      } finally {
        switchingTier.value = false
      }
    }
    
    // Apply test subscription status for development
    async function applyTestSubscriptionStatus() {
      try {
        applyingSubscriptionStatus.value = true
        
        const response = await ApiService.simulateSubscriptionStatus(
          testSubscriptionStatus.value,
          testSubscriptionStatus.value === 'trial' ? testTrialDays.value : null
        )
        
        if (response.success) {
          showSuccessMessage(`Subscription status set to '${testSubscriptionStatus.value}'`)
          
          // Reload subscription status in store
          await orgStore.loadSubscriptionStatus()
          
          // Reload page to show trial banner / expired overlay changes
          setTimeout(() => {
            window.location.reload()
          }, 1500)
        } else {
          error.value = response.error || 'Failed to update subscription status'
        }
      } catch (err) {
        console.error('Subscription status error:', err)
        error.value = 'Failed to update subscription status. Check console for details.'
      } finally {
        applyingSubscriptionStatus.value = false
      }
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
      temporaryPassword.value = null
      showUserModal.value = true
    }
    
    function closeUserModal() {
      showUserModal.value = false
      editingUser.value = null
      temporaryPassword.value = null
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
        
        // Only include password if provided
        if (userForm.value.password) {
          userData.password = userForm.value.password
        }
        
        if (editingUser.value) {
          // Update existing user
          const response = await ApiService.updateUser(editingUser.value.id, userData)
          showSuccessMessage('User updated successfully!')
          closeUserModal()
          await loadUsers()
        } else {
          // Create new user
          const response = await ApiService.createUser(userData)
          
          if (response.temporary_password) {
            temporaryPassword.value = response.temporary_password
          } else {
            showSuccessMessage('User created successfully!')
            closeUserModal()
          }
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
        await ApiService.updateUser(user.id, { role: newRole })
        // Update local state
        const index = users.value.findIndex(u => u.id === user.id)
        if (index !== -1) {
          users.value[index].role = newRole
          users.value[index].role_label = newRole === 'admin' ? 'Admin' : 'Staff'
        }
        showSuccessMessage(`${user.name}'s role updated to ${newRole}`)
      } catch (err) {
        console.error('Failed to update user role:', err)
        error.value = err.response?.data?.message || 'Failed to update user role'
        // Reload to revert
        await loadUsers()
      }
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
    
    function copyPassword() {
      if (temporaryPassword.value) {
        navigator.clipboard.writeText(temporaryPassword.value)
        showSuccessMessage('Password copied to clipboard!')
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
      loadSettingsData()
      loadBillingHistory()
      checkPaymentReturn()
    })
    
    return {
      loading,
      error,
      successMessage,
      activeSection,
      settings,
      organizationInfo,
      userProfile,
      orgStore,
      // Password change
      passwordForm,
      passwordLoading,
      passwordError,
      passwordSuccess,
      showCurrentPassword,
      showNewPassword,
      passwordStrengthPercent,
      passwordStrengthClass,
      passwordStrengthColor,
      passwordStrengthText,
      isPasswordFormValid,
      handleChangePassword,
      // Plan data
      currentPlan,
      planUsage,
      upgradeAvailable,
      availablePlans,
      featureCategories,
      showUpgradeModal,
      switchingTier,
      showOrgEditModal,
      savingOrg,
      orgEditForm,
      // User management state
      users,
      usersLoading,
      showUserModal,
      savingUser,
      userForm,
      editingUser,
      temporaryPassword,
      currentUserId,
      // Template state
      templates,
      activeTemplateId,
      templatesLoading,
      showTemplateEditor,
      editingTemplate,
      savingTemplate,
      templateConfig,
      canEditTemplates,
      // Methods
      loadSettingsData,
      updateSettings,
      updateProfile,
      formatBusinessType,
      formatPricingMode,
      getSectionTitle,
      editOrganization,
      closeOrgEditModal,
      handleLogoUpload,
      removeLogo,
      saveOrganization,
      // Template methods
      loadTemplates,
      selectTemplate,
      openTemplateEditor,
      closeTemplateEditor,
      activateTemplate,
      saveTemplateConfig,
      resetTemplateConfig,
      // User management methods
      loadUsers,
      showAddUserModal,
      closeUserModal,
      saveUser,
      updateUserRole,
      confirmDeleteUser,
      copyPassword,
      // Role permissions
      rolePermissions,
      saveRolePermissions,
      // Support form
      supportForm,
      sendingSupport,
      submitSupportRequest,
      // Other methods
      upgradePlan,
      viewAllPlans,
      manageUsers,
      contactSupport,
      formatPrice,
      isPlanHigher,
      getFeaturesByCategory,
      requestUpgrade,
      switchTierTemporarily,
      // Subscription testing
      testSubscriptionStatus,
      testTrialDays,
      applyingSubscriptionStatus,
      applyTestSubscriptionStatus,
      // Billing & Subscription
      billingHistory,
      billingLoading,
      showCancelModal,
      showRenewModal,
      cancelling,
      checkingOut,
      renewPlan,
      renewMonths,
      getRenewTotal,
      handleCheckout,
      handleCancelSubscription,
      loadBillingHistory,
      formatPaymentMethod,
      formatDate,
      subscription: orgStore.subscription,
    }
  }
}
</script>

<style scoped>
/* Settings Container */
.settings-container {
  background: var(--gosevia-bg, #f8fafc);
  min-height: 100vh;
  width: 100%;
}

.main-content {
  padding: 0;
  width: 100%;
  max-width: 100%;
}

/* Settings Layout */
.settings-layout {
  display: grid;
  grid-template-columns: 280px 1fr;
  min-height: 100vh;
}

/* Settings Sidebar */
.settings-sidebar {
  background: #0e1a2a;
  color: #dbe5f0;
  padding: 18px;
  border-right: 1px solid #2b3a52;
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

.brand-logo {
  width: 28px;
  height: 28px;
  background: rgba(255, 107, 95, 0.2);
  border-radius: 8px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.brand-logo::before {
  content: '🏢';
  font-size: 14px;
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
  border: 1px solid #2b3a52;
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
  border-color: #3b4a67;
  text-decoration: none;
}

.nav-chip.active {
  background: #162435;
  border-color: var(--gosevia-accent, #ff6b5f);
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
  color: var(--gosevia-accent, #ff7b6e);
  font-size: 16px;
  font-weight: 700;
}

/* Settings Content */
.settings-content {
  padding: 22px;
  overflow-y: auto;
  max-height: 100vh;
}

/* Breadcrumbs */
.breadcrumbs {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 10px;
  font-size: 14px;
  color: var(--muted, #6b7280);
}

.breadcrumb-link {
  color: var(--gosevia-accent, #ff6b5f);
  text-decoration: none;
  font-weight: 500;
}

.breadcrumb-separator {
  color: var(--muted, #9ca3af);
}

/* Page Title */
h1 {
  margin: 0 0 24px;
  font-size: 28px;
  font-weight: 800;
  color: var(--gosevia-dark, #0f172a);
}

/* Settings Cards */
.settings-card {
  background: #fff;
  border: 1px solid var(--border, #e5e7eb);
  border-radius: 14px;
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
  padding: 22px;
  margin-bottom: 18px;
}

.settings-card h2 {
  margin: 0 0 16px;
  font-size: 20px;
  font-weight: 700;
  color: var(--gosevia-dark, #0f172a);
}

.section-description {
  color: var(--muted, #6b7280);
  margin: 0 0 20px;
  font-size: 15px;
  line-height: 1.5;
}

/* Organization Info Card */
.org-info-card .card-content {
  display: grid;
  grid-template-columns: 1fr 140px;
  gap: 16px;
  align-items: start;
  margin-bottom: 20px;
}

.org-info-grid {
  display: grid;
  gap: 12px;
}

.info-item {
  display: flex;
  flex-direction: column;
  gap: 4px;
}

.info-label {
  font-size: 14px;
  color: var(--muted, #6b7280);
  font-weight: 500;
}

.info-value {
  color: var(--gosevia-dark, #122132);
  font-weight: 600;
  font-size: 15px;
}

.org-logo-display {
  width: 120px;
  height: 120px;
  border-radius: 12px;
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
  border: 2px dashed var(--border, #d1d5db);
  border-radius: 12px;
  color: #9aa4b2;
  font-size: 48px;
  background: #f9fafb;
}

/* Plan Info Card */
.plan-details {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 24px;
  align-items: start;
}

.plan-price {
  font-size: 28px;
  font-weight: 800;
  color: var(--gosevia-dark, #0f172a);
  margin-bottom: 12px;
}

.plan-period {
  font-size: 14px;
  font-weight: 600;
  color: var(--muted, #6b7280);
}

.plan-features {
  margin: 8px 0 0 18px;
  padding: 0;
  list-style: disc;
}

.plan-features li {
  color: var(--gosevia-dark, #374151);
  margin-bottom: 4px;
  font-size: 14px;
}

.plan-actions {
  margin-top: 12px;
}

.plan-summary {
  justify-self: end;
  text-align: right;
}

.plan-name-display {
  font-size: 18px;
  font-weight: 700;
  color: var(--gosevia-dark, #0f172a);
  margin-bottom: 4px;
}

.plan-price-display {
  font-size: 16px;
  color: var(--muted, #6b7280);
  margin-bottom: 8px;
}

.plan-link .link {
  color: var(--gosevia-accent, #ff6b5f);
  text-decoration: none;
  font-weight: 600;
  font-size: 14px;
}

.plan-link .link:hover {
  text-decoration: underline;
}

/* Quick Actions Grid */
.quick-actions-grid {
  display: grid;
  grid-template-columns: 1fr 1fr;
  gap: 18px;
}

.quick-action-card h2 {
  margin: 0 0 12px;
  font-size: 18px;
}

.action-button {
  background: transparent;
  border: 1px solid var(--border, #e5e7eb);
  color: var(--gosevia-dark, #374151);
  padding: 10px 16px;
  border-radius: 8px;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.2s ease;
  width: 100%;
}

.action-button:hover {
  background: var(--gosevia-light, #f8f9fa);
  border-color: var(--gosevia-accent, #ff6b5f);
  color: var(--gosevia-accent, #ff6b5f);
}

/* Module Toggles */
.module-toggles {
  display: flex;
  flex-direction: column;
  gap: 20px;
}

.toggle-item {
  padding: 16px;
  border: 1px solid var(--border-light, #eef2f7);
  border-radius: 12px;
  background: #fafbfc;
}

.toggle-label {
  display: flex;
  align-items: center;
  gap: 12px;
  cursor: pointer;
  font-weight: 600;
  color: var(--gosevia-dark, #0f172a);
  margin-bottom: 8px;
}

.toggle-input {
  position: absolute;
  opacity: 0;
  cursor: pointer;
}

.toggle-slider {
  position: relative;
  display: inline-block;
  width: 48px;
  height: 24px;
  background-color: #cbd5e1;
  border-radius: 24px;
  transition: 0.2s;
}

.toggle-slider:before {
  position: absolute;
  content: "";
  height: 18px;
  width: 18px;
  left: 3px;
  bottom: 3px;
  background-color: white;
  border-radius: 50%;
  transition: 0.2s;
}

.toggle-input:checked + .toggle-slider {
  background-color: var(--gosevia-accent, #ff6b5f);
}

.toggle-input:checked + .toggle-slider:before {
  transform: translateX(24px);
}

.toggle-description {
  font-size: 14px;
  color: var(--muted, #6b7280);
  margin: 0;
  line-height: 1.4;
}

/* Form Styles */
.form-group {
  margin-bottom: 20px;
}

.form-label {
  display: block;
  font-weight: 600;
  color: var(--gosevia-dark, #374151);
  margin-bottom: 8px;
  font-size: 14px;
}

.form-control {
  width: 100%;
  padding: 10px 14px;
  border: 1px solid var(--border, #d1d5db);
  border-radius: 8px;
  font-size: 15px;
  background: #fff;
  transition: border-color 0.2s ease;
}

.form-control:focus {
  outline: none;
  border-color: var(--gosevia-accent, #ff6b5f);
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.1);
}

.form-control:read-only {
  background-color: #f8f9fa;
  color: var(--muted, #6b7280);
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
  color: var(--muted, #6b7280);
}

/* Password Input Wrapper */
.password-input-wrapper {
  position: relative;
  display: flex;
  align-items: center;
}

.password-input-wrapper .form-control {
  padding-right: 45px;
}

.password-toggle {
  position: absolute;
  right: 12px;
  background: none;
  border: none;
  color: var(--muted, #6b7280);
  cursor: pointer;
  padding: 4px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.password-toggle:hover {
  color: var(--gosevia-dark, #1f2a44);
}

/* Password Strength Indicator */
.password-strength {
  margin-top: 8px;
}

.strength-bar {
  height: 4px;
  background-color: #e9ecef;
  border-radius: 2px;
  overflow: hidden;
  margin-bottom: 4px;
}

.strength-fill {
  height: 100%;
  transition: all 0.3s ease;
  border-radius: 2px;
}

.strength-fill.weak {
  background-color: #dc3545;
}

.strength-fill.fair {
  background-color: #ffc107;
}

.strength-fill.good {
  background-color: #17a2b8;
}

.strength-fill.strong {
  background-color: #28a745;
}

.help-text {
  font-size: 13px;
  color: var(--muted, #6b7280);
  margin: 6px 0 0;
  line-height: 1.4;
}

/* Button Styles */
.btn {
  display: inline-flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  background: var(--gosevia-accent, #ff6b5f);
  color: #fff;
  font-weight: 700;
  border: 0;
  border-radius: 12px;
  padding: 12px 16px;
  text-decoration: none;
  cursor: pointer;
  box-shadow: 0 8px 18px rgba(255,110,97,.35);
  transition: all 0.2s ease;
  font-size: 14px;
}

.btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 12px 25px rgba(255,110,97,.4);
  color: #fff;
  text-decoration: none;
}

.btn.btn-primary {
  background: var(--gosevia-accent, #ff6b5f);
}

.btn.btn-secondary {
  background: #fff;
  color: #111827;
  border: 1px solid var(--border, #e5e7eb);
  box-shadow: var(--shadow, 0 2px 8px rgba(17,24,39,.06));
}

.btn.btn-secondary:hover {
  background: #f8f9fa;
  color: #111827;
}

/* Form Actions */
.form-actions {
  margin-top: 24px;
  padding-top: 16px;
  border-top: 1px solid var(--border, #e5e7eb);
  display: flex;
  justify-content: flex-end;
}

/* Section Spacing */
.section-spacing {
  height: 18px;
}

/* Empty State */
.empty-state {
  text-align: center;
  padding: 40px 20px;
  color: var(--muted, #6b7280);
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
  background: #3b82f6;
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
  border-color: #3b82f6;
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
    grid-template-columns: 250px 1fr;
  }
  
  .org-info-card .card-content {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .plan-details {
    grid-template-columns: 1fr;
    gap: 20px;
  }
  
  .quick-actions-grid {
    grid-template-columns: 1fr;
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

.users-list {
  margin-bottom: 24px;
}

.user-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px;
  background: #fafbfc;
  border: 1px solid #e5e7eb;
  border-radius: 12px;
  margin-bottom: 12px;
}

.user-avatar {
  width: 44px;
  height: 44px;
  background: linear-gradient(135deg, #3b82f6, #8b5cf6);
  color: #fff;
  border-radius: 50%;
  display: flex;
  align-items: center;
  justify-content: center;
  font-weight: 700;
  font-size: 18px;
}

.user-info {
  flex: 1;
}

.user-name {
  font-weight: 600;
  color: #111827;
  margin-bottom: 2px;
}

.user-email {
  font-size: 14px;
  color: #6b7280;
}

.user-role {
  background: #e5e7eb;
  color: #374151;
  padding: 4px 12px;
  border-radius: 20px;
  font-size: 13px;
  font-weight: 500;
}

.user-badge {
  background: #dbeafe;
  color: #1e40af;
  padding: 4px 10px;
  border-radius: 20px;
  font-size: 12px;
  font-weight: 600;
}

.add-user-section {
  padding-top: 20px;
  border-top: 1px solid #e5e7eb;
}

.add-user-section .help-text {
  margin-top: 8px;
}

.upgrade-hint a {
  color: #3b82f6;
  text-decoration: none;
}

.upgrade-hint a:hover {
  text-decoration: underline;
}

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
  
  h1 {
    font-size: 24px;
  }
  
  .breadcrumbs {
    margin-bottom: 16px;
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
  
  .module-toggles {
    gap: 16px;
  }
  
  .toggle-item {
    padding: 12px;
  }
  
  .form-group {
    margin-bottom: 16px;
  }
}

/* Development Mode Tier Switcher */
.dev-only-card {
  border: 2px dashed #f59e0b;
  background: #fffbeb;
  position: relative;
}

.dev-badge {
  position: absolute;
  top: -12px;
  left: 20px;
  background: #f59e0b;
  color: white;
  padding: 4px 12px;
  border-radius: 12px;
  font-size: 12px;
  font-weight: 600;
}

.tier-switch-container {
  display: flex;
  gap: 16px;
  margin: 20px 0;
}

.tier-switch-option {
  flex: 1;
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 16px 20px;
  background: white;
  border: 2px solid #e5e7eb;
  border-radius: 12px;
  transition: all 0.2s;
}

.tier-switch-option.active {
  border-color: #3b82f6;
  background: #eff6ff;
}

.tier-switch-option .tier-info h4 {
  margin: 0;
  font-size: 16px;
  font-weight: 600;
  color: #111827;
}

.tier-switch-option .tier-info p {
  margin: 4px 0 0;
  font-size: 14px;
  color: #6b7280;
}

.dev-note {
  padding: 12px 16px;
  background: #fef3c7;
  border-radius: 8px;
  font-size: 13px;
  color: #92400e;
}

.dev-note strong {
  color: #78350f;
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
  border-color: #3b82f6;
  box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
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
  border-top-color: #3b82f6;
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
  border-color: #3b82f6;
  box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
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
  padding: 20px;
  min-height: 300px;
}

.preview-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding-bottom: 16px;
  margin-bottom: 16px;
  border-bottom: 3px solid;
}

.preview-company {
  font-size: 18px;
  font-weight: bold;
}

.preview-title {
  font-size: 24px;
  font-weight: bold;
}

.preview-table {
  width: 100%;
  border-collapse: collapse;
  margin-bottom: 16px;
}

.preview-table th,
.preview-table td {
  padding: 8px 10px;
  text-align: left;
  font-size: 12px;
}

.preview-table.style-bordered td {
  border-bottom: 1px solid #ddd;
}

.preview-table.style-minimal td {
  border-bottom: 1px solid #f0f0f0;
}

.preview-table.style-striped tbody tr:nth-child(even) {
  background: #f9fafb;
}

.preview-total {
  text-align: right;
  font-size: 16px;
  font-weight: bold;
  padding-top: 12px;
  border-top: 2px solid currentColor;
}

@media (max-width: 700px) {
  .template-editor-body {
    grid-template-columns: 1fr;
  }
  
  .editor-preview {
    order: -1;
  }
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
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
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
  border-color: #2563eb;
  background: #eff6ff;
}

.role-option input[type="radio"]:focus + .role-card {
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
}

.role-icon {
  font-size: 24px;
}

.role-card span:last-child {
  font-weight: 500;
  color: #374151;
}

.role-option input[type="radio"]:checked + .role-card span:last-child {
  color: #1d4ed8;
}

.input-hint {
  font-size: 12px;
  color: #6b7280;
  margin-top: 6px;
}

.btn-primary {
  background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
  color: white;
  border: none;
  padding: 12px 24px;
  border-radius: 8px;
  font-weight: 600;
  cursor: pointer;
  transition: all 0.2s;
}

.btn-primary:hover:not(:disabled) {
  background: linear-gradient(135deg, #1d4ed8 0%, #1e40af 100%);
  transform: translateY(-1px);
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

/* User List Styles */
.user-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.user-item {
  display: flex;
  align-items: center;
  gap: 16px;
  padding: 16px;
  background: #f9fafb;
  border-radius: 12px;
  transition: background 0.2s;
}

.user-item:hover {
  background: #f3f4f6;
}

.user-item.current-user {
  background: #eff6ff;
  border: 1px solid #bfdbfe;
}

.user-avatar {
  width: 44px;
  height: 44px;
  border-radius: 50%;
  background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
  display: flex;
  align-items: center;
  justify-content: center;
  color: white;
  font-weight: 600;
  font-size: 16px;
  flex-shrink: 0;
}

.user-info {
  flex: 1;
  min-width: 0;
}

.user-name {
  font-weight: 600;
  color: #111827;
  margin-bottom: 2px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.user-name .you-badge {
  font-size: 11px;
  background: #dbeafe;
  color: #1d4ed8;
  padding: 2px 8px;
  border-radius: 10px;
  font-weight: 500;
}

.user-email {
  font-size: 13px;
  color: #6b7280;
}

.user-role-select {
  padding: 8px 12px;
  border: 1px solid #d1d5db;
  border-radius: 8px;
  font-size: 14px;
  background: white;
  cursor: pointer;
  min-width: 100px;
}

.user-role-select:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
}

.user-role-select:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
}

.user-actions .btn-icon {
  width: 36px;
  height: 36px;
  border-radius: 8px;
  border: none;
  background: transparent;
  color: #6b7280;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  transition: all 0.2s;
}

.user-actions .btn-icon:hover {
  background: #fee2e2;
  color: #dc2626;
}

.user-actions .btn-icon:disabled {
  opacity: 0.3;
  cursor: not-allowed;
}

.user-actions .btn-icon:disabled:hover {
  background: transparent;
  color: #6b7280;
}

/* Role Select Dropdown */
.user-role-toggle {
  position: relative;
  z-index: 1;
}

.role-select {
  padding: 6px 10px;
  border: 1px solid #d1d5db;
  border-radius: 6px;
  font-size: 13px;
  background: white;
  cursor: pointer;
  min-width: 90px;
  -webkit-appearance: menulist;
  -moz-appearance: menulist;
  appearance: menulist;
}

.role-select:focus {
  outline: none;
  border-color: #2563eb;
  box-shadow: 0 0 0 2px rgba(37, 99, 235, 0.1);
}

.role-select:disabled {
  background: #f3f4f6;
  cursor: not-allowed;
  opacity: 0.6;
}

.user-role {
  font-size: 13px;
  color: #6b7280;
  padding: 6px 10px;
}

.user-role-badge {
  display: flex;
  align-items: center;
  gap: 8px;
}

.user-role-badge .role-label {
  background: #e5e7eb;
  color: #374151;
  font-size: 12px;
  padding: 6px 12px;
  border-radius: 6px;
  font-weight: 500;
}

.you-tag {
  color: #2563eb;
  font-size: 12px;
  font-weight: 500;
  margin-left: 4px;
}

.user-badge {
  background: #dbeafe;
  color: #1d4ed8;
  font-size: 11px;
  padding: 4px 10px;
  border-radius: 12px;
  font-weight: 500;
}

.btn-icon.danger:hover {
  background: #fee2e2;
  color: #dc2626;
}

/* Empty Users State */
.empty-users {
  text-align: center;
  padding: 20px;
  color: #6b7280;
  font-size: 14px;
}

/* Add User Section */
.add-user-section {
  margin-top: 20px;
  padding-top: 20px;
  border-top: 1px solid #e5e7eb;
}

.add-user-section .help-text {
  margin-top: 8px;
  font-size: 13px;
  color: #6b7280;
}

.add-user-section .upgrade-hint a {
  color: #2563eb;
  text-decoration: none;
  font-weight: 500;
}

.add-user-section .upgrade-hint a:hover {
  text-decoration: underline;
}

/* Users List Loading */
.users-list {
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.users-loading {
  text-align: center;
  padding: 40px;
  color: #6b7280;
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
  border-color: #2563eb;
  background: #eff6ff;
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
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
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
  background: linear-gradient(135deg, #2563eb 0%, #7c3aed 100%);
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
  background-color: #10b981;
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
  background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
  border: 1px solid #93c5fd;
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
  color: #1d4ed8;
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
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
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
.renew-plan-card:hover { border-color: #93c5fd; }
.renew-plan-card.selected { border-color: #3b82f6; background: #eff6ff; }
.renew-plan-card.highlight { border-color: #93c5fd; }
.renew-plan-card .popular-tag {
  position: absolute;
  top: -9px;
  left: 50%;
  transform: translateX(-50%);
  background: #3b82f6;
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
.month-option:hover { border-color: #93c5fd; }
.month-option.active { border-color: #3b82f6; background: #eff6ff; color: #1d4ed8; }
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
.summary-row {
  display: flex;
  justify-content: space-between;
  font-size: 14px;
  color: #4b5563;
  margin-bottom: 8px;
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