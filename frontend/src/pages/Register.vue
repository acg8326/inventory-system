<template>
  <div class="register-page" :class="{ 'plan-step': currentStep === 3 }">

    <!-- ── Left Panel (hidden on step 3) ── -->
    <div class="left-panel" v-if="currentStep !== 3">
      <div class="left-inner">

        <div class="brand">
          <img src="/images/logo-white.png" alt="GoSevia" class="brand-logo" />
        </div>

        <div class="hero-copy">
          <div class="eyebrow">Join 500+ Filipino businesses</div>
          <h1 class="hero-title">Start your business journey today.</h1>
          <p class="hero-sub">
            Inventory, invoicing, and client management — everything you need to run and grow your business.
          </p>
        </div>

        <div class="stats-row">
          <div class="stat">
            <span class="stat-num">14</span>
            <span class="stat-label">Day free trial</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat">
            <span class="stat-num">₱0</span>
            <span class="stat-label">To get started</span>
          </div>
          <div class="stat-divider"></div>
          <div class="stat">
            <span class="stat-num">5 min</span>
            <span class="stat-label">Setup time</span>
          </div>
        </div>

        <!-- Step progress visual -->
        <div class="left-steps">
          <div class="left-step" :class="{ done: currentStep > 1, active: currentStep === 1 }">
            <div class="left-step-dot">
              <svg v-if="currentStep > 1" width="12" height="12" viewBox="0 0 12 12" fill="none">
                <path d="M2 6l3 3 5-5" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span v-else>1</span>
            </div>
            <div class="left-step-info">
              <div class="left-step-label">Personal Information</div>
              <div class="left-step-desc">Name, email & password</div>
            </div>
          </div>
          <div class="left-step-line" :class="{ done: currentStep > 1 }"></div>
          <div class="left-step" :class="{ done: currentStep > 2, active: currentStep === 2 }">
            <div class="left-step-dot">
              <svg v-if="currentStep > 2" width="12" height="12" viewBox="0 0 12 12" fill="none">
                <path d="M2 6l3 3 5-5" stroke="white" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              <span v-else>2</span>
            </div>
            <div class="left-step-info">
              <div class="left-step-label">Organization Details</div>
              <div class="left-step-desc">Business name & type</div>
            </div>
          </div>
          <div class="left-step-line" :class="{ done: currentStep > 2 }"></div>
          <div class="left-step" :class="{ active: currentStep === 3 }">
            <div class="left-step-dot"><span>3</span></div>
            <div class="left-step-info">
              <div class="left-step-label">Choose Your Plan</div>
              <div class="left-step-desc">Free trial or paid plan</div>
            </div>
          </div>
        </div>

        <div class="trust-badges">
          <div class="badge"><span class="badge-icon">🔒</span> SSL Encrypted</div>
          <div class="badge"><span class="badge-icon">🇵🇭</span> PH-based support</div>
          <div class="badge"><span class="badge-icon">✓</span> No credit card needed</div>
        </div>

      </div>
    </div>

    <!-- ── Right Panel: Form ── -->
    <div class="right-panel" :class="{ 'full-width': currentStep === 3 }">
      <div class="form-container" :class="{ 'wide': currentStep === 3 }">

        <!-- Mobile brand -->
        <div class="mobile-brand">
          <img src="/images/logo_nobg.png" alt="GoSevia" class="brand-logo" />
        </div>

        <!-- Header -->
        <div class="form-header">
          <div class="step-badge">Step {{ currentStep }} of 3</div>
          <h2>{{ stepHeading }}</h2>
          <p>{{ stepSubheading }}</p>
          <!-- Progress bar -->
          <div class="progress-track">
            <div class="progress-fill" :style="{ width: progressWidth }"></div>
          </div>
        </div>

        <!-- Error -->
        <div v-if="error" class="alert-error">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
            <path d="M8 5v3.5M8 11h.01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
          </svg>
          {{ error }}
        </div>

        <!-- Success -->
        <div v-if="success" class="alert-success">
          <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
            <circle cx="8" cy="8" r="7" stroke="currentColor" stroke-width="1.5"/>
            <path d="M5 8l2 2 4-4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          {{ success }}
        </div>

        <!-- ── STEP 1: Personal Information ── -->
        <div v-show="currentStep === 1" class="step-fields">

          <div class="field-group">
            <label for="name">Full Name</label>
            <div class="input-wrap" :class="{ 'has-error': errors.name, 'is-focused': focusedField === 'name' }">
              <svg class="input-icon" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <circle cx="8" cy="5" r="3" stroke="currentColor" stroke-width="1.3"/>
                <path d="M2 13c0-3 2-5 6-5s6 2 6 5" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
              <input id="name" v-model="form.name" type="text" placeholder="Enter your full name"
                autocomplete="name" :disabled="isLoading"
                @focus="focusedField = 'name'" @blur="focusedField = null; validateField('name')"
                @input="clearFieldError('name')" />
            </div>
            <span v-if="errors.name" class="field-error">{{ errors.name }}</span>
          </div>

          <div class="field-group">
            <label for="email">Email Address</label>
            <div class="input-wrap" :class="{ 'has-error': errors.email, 'is-focused': focusedField === 'email' }">
              <svg class="input-icon" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <rect x="1" y="3" width="14" height="10" rx="2" stroke="currentColor" stroke-width="1.3"/>
                <path d="M1 5.5l7 4.5 7-4.5" stroke="currentColor" stroke-width="1.3"/>
              </svg>
              <input id="email" v-model="form.email" type="email" placeholder="you@company.com"
                autocomplete="email" :disabled="isLoading"
                @focus="focusedField = 'email'" @blur="focusedField = null; validateField('email')"
                @input="clearFieldError('email')" />
            </div>
            <span v-if="errors.email" class="field-error">{{ errors.email }}</span>
          </div>

          <div class="field-group">
            <label for="password">Password</label>
            <div class="input-wrap" :class="{ 'has-error': errors.password, 'is-focused': focusedField === 'password' }">
              <svg class="input-icon" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <rect x="3" y="7" width="10" height="7" rx="1.5" stroke="currentColor" stroke-width="1.3"/>
                <path d="M5 7V5a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
              <input id="password" v-model="form.password" :type="showPassword ? 'text' : 'password'"
                placeholder="Create a secure password" autocomplete="new-password" :disabled="isLoading"
                @focus="focusedField = 'password'" @blur="focusedField = null; validateField('password')"
                @input="clearFieldError('password')" />
              <button type="button" class="eye-btn" @click="showPassword = !showPassword" tabindex="-1">
                <svg v-if="!showPassword" width="16" height="16" viewBox="0 0 16 16" fill="none">
                  <path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.3"/>
                  <circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.3"/>
                </svg>
                <svg v-else width="16" height="16" viewBox="0 0 16 16" fill="none">
                  <path d="M2 2l12 12M6.5 6.6A2 2 0 0010 10M4 4.3C2.4 5.4 1 8 1 8s2.5 5 7 5a7 7 0 003.7-1.1M7 3.1A7 7 0 0115 8s-.8 1.7-2 3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                </svg>
              </button>
            </div>
            <div v-if="form.password" class="strength-bar">
              <div class="strength-segments">
                <div v-for="i in 5" :key="i" class="strength-seg"
                  :class="{ filled: passwordStrength >= i, [`level-${passwordStrength}`]: passwordStrength >= i }"></div>
              </div>
              <span class="strength-label" :class="`strength-${passwordStrength}`">{{ passwordStrengthText }}</span>
            </div>
            <span v-if="errors.password" class="field-error">{{ errors.password }}</span>
          </div>

          <div class="field-group">
            <label for="password_confirmation">Confirm Password</label>
            <div class="input-wrap" :class="{ 'has-error': errors.password_confirmation, 'is-focused': focusedField === 'password_confirmation' }">
              <svg class="input-icon" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <rect x="3" y="7" width="10" height="7" rx="1.5" stroke="currentColor" stroke-width="1.3"/>
                <path d="M5 7V5a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
              <input id="password_confirmation" v-model="form.password_confirmation"
                :type="showConfirmPassword ? 'text' : 'password'" placeholder="Confirm your password"
                autocomplete="new-password" :disabled="isLoading"
                @focus="focusedField = 'password_confirmation'" @blur="focusedField = null; validateField('password_confirmation')"
                @input="clearFieldError('password_confirmation')" />
              <button type="button" class="eye-btn" @click="showConfirmPassword = !showConfirmPassword" tabindex="-1">
                <svg v-if="!showConfirmPassword" width="16" height="16" viewBox="0 0 16 16" fill="none">
                  <path d="M1 8s2.5-5 7-5 7 5 7 5-2.5 5-7 5-7-5-7-5z" stroke="currentColor" stroke-width="1.3"/>
                  <circle cx="8" cy="8" r="2" stroke="currentColor" stroke-width="1.3"/>
                </svg>
                <svg v-else width="16" height="16" viewBox="0 0 16 16" fill="none">
                  <path d="M2 2l12 12M6.5 6.6A2 2 0 0010 10M4 4.3C2.4 5.4 1 8 1 8s2.5 5 7 5a7 7 0 003.7-1.1M7 3.1A7 7 0 0115 8s-.8 1.7-2 3" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                </svg>
              </button>
            </div>
            <span v-if="errors.password_confirmation" class="field-error">{{ errors.password_confirmation }}</span>
          </div>

          <button type="button" class="submit-btn" @click="nextStep" :disabled="!isStepValid || checkingEmail">
            {{ checkingEmail ? 'Checking...' : 'Continue' }}
            <svg v-if="!checkingEmail" width="16" height="16" viewBox="0 0 16 16" fill="none">
              <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
          </button>

          <div class="login-hint">
            Already have an account?
            <router-link to="/login" class="login-link">Sign in here</router-link>
          </div>

        </div>

        <!-- ── STEP 2: Organization Details ── -->
        <div v-show="currentStep === 2" class="step-fields">

          <div class="field-group">
            <label for="org_name">Organization Name</label>
            <div class="input-wrap" :class="{ 'has-error': errors.org_name, 'is-focused': focusedField === 'org_name' }">
              <svg class="input-icon" width="16" height="16" viewBox="0 0 16 16" fill="none">
                <rect x="1" y="4" width="14" height="10" rx="1.5" stroke="currentColor" stroke-width="1.3"/>
                <path d="M5 4V3a2 2 0 014 0v1" stroke="currentColor" stroke-width="1.3"/>
                <path d="M5 9h2m2 0h2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
              </svg>
              <input id="org_name" v-model="form.org_name" type="text"
                placeholder="Enter your organization name" :disabled="isLoading"
                @focus="focusedField = 'org_name'" @blur="focusedField = null; validateField('org_name')"
                @input="handleOrgNameInput" />
              <div v-if="checkingOrgName" class="input-status-icon spin-icon">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                  <circle cx="7" cy="7" r="5.5" stroke="#9ca3af" stroke-width="1.5" stroke-dasharray="8 8"/>
                </svg>
              </div>
              <div v-else-if="form.org_name && !errors.org_name" class="input-status-icon ok-icon">
                <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                  <circle cx="7" cy="7" r="6" fill="#10b981" fill-opacity="0.15"/>
                  <path d="M4 7l2 2 4-4" stroke="#10b981" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
              </div>
            </div>
            <span v-if="errors.org_name" class="field-error">{{ errors.org_name }}</span>
            <span v-else-if="checkingOrgName" class="field-hint">Checking availability...</span>
          </div>

          <div class="field-group">
            <label>Business Type</label>
            <div class="biz-type-grid">
              <div v-for="bt in businessTypes" :key="bt.value"
                class="biz-type-card"
                :class="{ selected: form.business_type === bt.value }"
                @click="form.business_type = bt.value">
                <div class="biz-type-icon">{{ bt.icon }}</div>
                <div class="biz-type-name">{{ bt.label }}</div>
                <div class="biz-type-desc">{{ bt.desc }}</div>
              </div>
            </div>
          </div>

          <div class="field-group">
            <label class="checkbox-label">
              <input v-model="form.terms" type="checkbox" :disabled="isLoading" />
              <span class="checkbox-custom"></span>
              I agree to the
              <a href="/terms" target="_blank" class="inline-link">Terms of Service</a>
              and
              <a href="/privacy" target="_blank" class="inline-link">Privacy Policy</a>
            </label>
            <span v-if="errors.terms" class="field-error">{{ errors.terms }}</span>
          </div>

          <div class="nav-row">
            <button type="button" class="back-btn" @click="previousStep" :disabled="isLoading">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                <path d="M13 8H3M7 4L3 8l4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              Back
            </button>
            <button type="button" class="submit-btn flex-1" @click="goToPlanSelection" :disabled="!isFormValid || isLoading">
              Choose Plan
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                <path d="M3 8h10M9 4l4 4-4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
            </button>
          </div>

        </div>

        <!-- ── STEP 3: Plan Selection ── -->
        <div v-show="currentStep === 3" class="step-fields plan-step-fields">

          <!-- Plan Cards (before confirming) -->
          <div v-if="!selectedPlanDetails" class="plans-layout">

            <!-- Trial Card -->
            <div class="trial-card" :class="{ selected: form.selected_plan === 'trial' }" @click="selectPlan('trial')">
              <div class="trial-card-inner">
                <div class="trial-left">
                  <div class="trial-icon">🚀</div>
                  <div>
                    <div class="trial-name">Start Free for 14 Days</div>
                    <div class="trial-sub">Full Growth features — no credit card required</div>
                    <div class="trial-perks">
                      <span>✓ Up to 5 Users</span>
                      <span>✓ Unlimited Invoices</span>
                      <span>✓ Advanced Reports</span>
                      <span>✓ All Features</span>
                    </div>
                  </div>
                </div>
                <div class="trial-right">
                  <div class="trial-price">FREE</div>
                  <div class="trial-dur">14 days</div>
                  <button type="button" class="trial-btn" :class="{ active: form.selected_plan === 'trial' }">
                    {{ form.selected_plan === 'trial' ? '✓ Selected' : 'Start Trial' }}
                  </button>
                </div>
              </div>
            </div>

            <div class="plans-divider"><span>or choose a paid plan</span></div>

            <!-- Paid Plans -->
            <div class="paid-plans-grid">
              <div v-for="plan in paidPlans" :key="plan.slug"
                class="plan-card" :class="{ selected: form.selected_plan === plan.slug, recommended: plan.recommended }"
                @click="selectPlan(plan.slug)">
                <div v-if="plan.recommended" class="plan-badge">BEST VALUE</div>
                <div class="plan-header">
                  <div class="plan-icon">{{ plan.icon }}</div>
                  <div class="plan-name">{{ plan.name }}</div>
                  <div class="plan-price">
                    <span class="plan-currency">₱</span>
                    <span class="plan-amount">{{ plan.price.toLocaleString() }}</span>
                    <span class="plan-period">/mo</span>
                  </div>
                  <div class="plan-tagline">{{ plan.tagline }}</div>
                </div>
                <div class="plan-body">
                  <ul class="plan-features">
                    <li v-for="f in plan.features" :key="f">
                      <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                        <path d="M2.5 7l3 3 6-6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                      </svg>
                      {{ f }}
                    </li>
                  </ul>
                  <button type="button" class="plan-select-btn" :class="{ active: form.selected_plan === plan.slug }">
                    {{ form.selected_plan === plan.slug ? '✓ Selected' : `Select ${plan.name}` }}
                  </button>
                </div>
              </div>
            </div>

          </div>

          <!-- Confirmation View -->
          <div v-else class="confirm-layout">
            <div class="confirm-card" :class="{
              'trial-confirm': form.selected_plan === 'trial',
              'basic-confirm': form.selected_plan === 'basic',
              'growth-confirm': form.selected_plan === 'growth'
            }">

              <div class="confirm-header">
                <div class="confirm-icon">{{ selectedPlanDetails.icon }}</div>
                <h3>{{ form.selected_plan === 'trial' ? '14-Day Free Trial' : selectedPlanDetails.name + ' Plan' }}</h3>
                <div class="confirm-price" v-if="form.selected_plan === 'trial'">
                  <span class="confirm-free">FREE</span>
                  <span class="confirm-period">for 14 days</span>
                </div>
                <div class="confirm-price" v-else>
                  <span class="confirm-currency">₱</span>
                  <span class="confirm-amount">{{ selectedPlanDetails.price.toLocaleString() }}</span>
                  <span class="confirm-period">/month</span>
                </div>
              </div>

              <div class="confirm-features">
                <div class="confirm-features-title">
                  {{ form.selected_plan === 'trial' ? 'Full Growth access includes:' : "What's included:" }}
                </div>
                <div class="confirm-features-grid">
                  <div v-for="f in selectedPlanDetails.features" :key="f" class="confirm-feature">
                    <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                      <path d="M2.5 7l3 3 6-6" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                    {{ f }}
                  </div>
                </div>
              </div>

              <!-- Trial info -->
              <div v-if="form.selected_plan === 'trial'" class="trial-info">
                <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                  <circle cx="8" cy="8" r="7" stroke="#10b981" stroke-width="1.3"/>
                  <path d="M8 7v4M8 5.5h.01" stroke="#10b981" stroke-width="1.3" stroke-linecap="round"/>
                </svg>
                <div>
                  <strong>No credit card required.</strong>
                  {{ trialPricingCopy }}
                </div>
              </div>

              <!-- Payment summary -->
              <div v-else class="payment-summary">
                <div class="payment-row">
                  <span>{{ selectedPlanDetails.name }} Plan</span>
                  <span class="payment-amount">₱{{ selectedPlanDetails.price.toLocaleString() }}/mo</span>
                </div>
                <div class="payment-row muted">
                  <span>Subtotal</span>
                  <span>₱{{ formatPrice(paidPlanSubtotal) }}</span>
                </div>
                <div class="payment-row muted">
                  <span>VAT ({{ vatRate }}%)</span>
                  <span>₱{{ formatPrice(paidPlanVat) }}</span>
                </div>
                <div class="payment-row total-row">
                  <span>Total to pay now</span>
                  <span class="payment-amount">₱{{ formatPrice(paidPlanTotal) }}</span>
                </div>
                <div class="payment-row muted">
                  <span>Billed monthly</span>
                  <span>Cancel anytime</span>
                </div>
                <div class="payment-note">
                  <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                    <rect x="1" y="3" width="12" height="9" rx="1.5" stroke="currentColor" stroke-width="1.2"/>
                    <path d="M1 6h12" stroke="currentColor" stroke-width="1.2"/>
                  </svg>
                  You'll be redirected to our secure HitPay payment page
                </div>
              </div>

              <div class="confirm-actions">
                <button type="button" class="back-btn" @click="selectedPlanDetails = null">
                  <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                    <path d="M13 8H3M7 4L3 8l4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
                  </svg>
                  Change Plan
                </button>
                <button type="button" class="submit-btn flex-1"
                  :class="{ 'green-btn': form.selected_plan === 'trial' }"
                  @click="confirmPlanAndRegister" :disabled="isLoading || redirectingToCheckout">
                  <span v-if="isLoading" class="btn-spinner"></span>
                  <template v-if="!isLoading && !redirectingToCheckout">
                    <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                      <path v-if="form.selected_plan === 'trial'" d="M8 2l1.5 3 3.5.5-2.5 2.5.5 3.5L8 10l-3 1.5.5-3.5L3 5.5l3.5-.5L8 2z" stroke="currentColor" stroke-width="1.3" stroke-linejoin="round"/>
                      <rect v-else x="3" y="7" width="10" height="7" rx="1.5" stroke="currentColor" stroke-width="1.3"/>
                      <path v-if="form.selected_plan !== 'trial'" d="M5 7V5a3 3 0 016 0v2" stroke="currentColor" stroke-width="1.3" stroke-linecap="round"/>
                    </svg>
                    {{ form.selected_plan === 'trial' ? 'Start Free Trial' : 'Create Account & Pay' }}
                  </template>
                  <template v-else-if="isLoading">Creating account...</template>
                  <template v-else>Redirecting to HitPay...</template>
                </button>
              </div>

            </div>
          </div>

          <!-- Back button when on plan selection (not confirmation) -->
          <div v-if="!selectedPlanDetails" class="plan-back-row">
            <button type="button" class="back-btn" @click="previousStep">
              <svg width="16" height="16" viewBox="0 0 16 16" fill="none">
                <path d="M13 8H3M7 4L3 8l4 4" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/>
              </svg>
              Back to Organization Details
            </button>
          </div>

        </div>

      </div>

      <!-- Legal Footer -->
      <footer class="register-footer">
        <div class="register-footer-inner">
          <router-link to="/terms">Terms of Service</router-link>
          <span class="footer-dot">·</span>
          <router-link to="/privacy">Privacy Policy</router-link>
          <span class="footer-dot">·</span>
          <router-link to="/return-refund">Return &amp; Refund</router-link>
        </div>
      </footer>
    </div>

  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'
import { useOrganizationStore } from '../stores/organization.js'
import { registerSchema } from '../utils/validators.js'
import ApiService from '../services/api.js'
const router = useRouter()
const authStore = useAuthStore()
const orgStore = useOrganizationStore()

const currentStep = ref(1)
const focusedField = ref(null)
const form = ref({
  name: '', email: '', password: '', password_confirmation: '',
  org_name: '', business_type: 'mixed', terms: false, selected_plan: 'trial'
})
const errors = ref({})
const error = ref('')
const success = ref('')
const isLoading = ref(false)
const showPassword = ref(false)
const showConfirmPassword = ref(false)
const checkingOrgName = ref(false)
const checkingEmail = ref(false)
const selectedPlanDetails = ref(null)
const submitted = ref(false)
const redirectingToCheckout = ref(false)

const businessTypes = [
  { value: 'service', label: 'Service', icon: '🔧', desc: 'Consulting, repairs, freelance' },
  { value: 'product', label: 'Product', icon: '📦', desc: 'Retail, wholesale, manufacturing' },
  { value: 'mixed', label: 'Mixed', icon: '⚡', desc: 'Both products & services' },
]

const defaultPlanPrices = {
  basic: 0,
  growth: 0,
}

const plans = ref({
  trial: {
    name: 'Free Trial', icon: '🎉', price: 0,
    features: ['Up to 5 User Accounts','Multiple Locations','Inventory Management',
      'Client Management','Unlimited Invoices','Template Editor & Discounts',
      'Bulk CSV Import','Enhanced Reports & Export','Priority Support']
  },
  basic: {
    name: 'Basic', icon: '🚀', price: defaultPlanPrices.basic,
    features: ['1 User Account','Single Location','Inventory Management',
      'Client Management','Up to 50 Invoices/month','Standard Reports','Email Support']
  },
  growth: {
    name: 'Growth', icon: '⚡', price: defaultPlanPrices.growth,
    features: ['Up to 5 User Accounts','Multiple Locations','Everything in Basic',
      'Unlimited Invoices','Template Editor & Discounts','Bulk CSV Import',
      'Enhanced Reports & Export','Priority Support']
  }
})

const paidPlans = ref([
  { slug: 'basic', name: 'Basic', icon: '🚀', price: defaultPlanPrices.basic, tagline: 'Perfect for solo operators', recommended: false,
    features: ['1 User Account','Single Location','Inventory Management','Client Management','Up to 50 Invoices/mo','Standard Reports','Email Support'] },
  { slug: 'growth', name: 'Growth', icon: '⚡', price: defaultPlanPrices.growth, tagline: 'For growing teams', recommended: true,
    features: ['Up to 5 Users','Multiple Locations','Everything in Basic','Unlimited Invoices','Template Editor','Bulk CSV Import','Enhanced Reports','Priority Support'] },
])

const progressWidth = computed(() => `${(currentStep.value / 3) * 100}%`)

const stepHeading = computed(() => {
  if (currentStep.value === 1) return 'Create your account'
  if (currentStep.value === 2) return 'Tell us about your business'
  return 'Choose your plan'
})

const stepSubheading = computed(() => {
  if (currentStep.value === 1) return 'Start your 14-day free trial — no credit card required'
  if (currentStep.value === 2) return 'Help us personalize your GoSevia experience'
  return 'Start free or choose a plan that fits your business'
})

const passwordStrength = computed(() => {
  const p = form.value.password
  let s = 0
  if (p.length >= 8) s++
  if (/[a-z]/.test(p)) s++
  if (/[A-Z]/.test(p)) s++
  if (/\d/.test(p)) s++
  if (/[@$!%*?&]/.test(p)) s++
  return s
})

const passwordStrengthText = computed(() => {
  const t = ['', 'Weak', 'Fair', 'Good', 'Strong', 'Very Strong']
  return t[passwordStrength.value] || 'Very Weak'
})

const vatRate = 12
const paidPlanSubtotal = computed(() =>
  selectedPlanDetails.value && form.value.selected_plan !== 'trial'
    ? selectedPlanDetails.value.price
    : 0
)
const paidPlanVat = computed(() =>
  selectedPlanDetails.value && form.value.selected_plan !== 'trial'
    ? Number((paidPlanSubtotal.value * (vatRate / 100)).toFixed(2))
    : 0
)
const paidPlanTotal = computed(() =>
  selectedPlanDetails.value && form.value.selected_plan !== 'trial'
    ? Number((paidPlanSubtotal.value + paidPlanVat.value).toFixed(2))
    : 0
)

const trialPricingCopy = computed(() => {
  const basic = Number(plans.value.basic?.price ?? defaultPlanPrices.basic)
  const growth = Number(plans.value.growth?.price ?? defaultPlanPrices.growth)

  return `After 14 days, choose Basic (₱${basic.toLocaleString()}/mo) or Growth (₱${growth.toLocaleString()}/mo) to continue.`
})

const isStepValid = computed(() => {
  if (currentStep.value === 1) {
    return form.value.name && form.value.email && form.value.password &&
      form.value.password_confirmation && !errors.value.name && !errors.value.email &&
      !errors.value.password && !errors.value.password_confirmation
  }
  return true
})

const isFormValid = computed(() =>
  form.value.org_name && form.value.terms && isStepValid.value &&
  Object.keys(errors.value).length === 0
)

async function validateField(field) {
  if (!submitted.value && field !== 'org_name') return
  if (field === 'org_name') { await validateOrgName(); return }
  try {
    if (field === 'password_confirmation') registerSchema.validateSyncAt(field, form.value)
    else registerSchema.validateSyncAt(field, { [field]: form.value[field] })
    delete errors.value[field]
  } catch (e) { errors.value[field] = e.message }
}

async function validateOrgName() {
  const name = form.value.org_name
  if (!name) { errors.value.org_name = 'Organization name is required'; return }
  if (name.length < 2) { errors.value.org_name = 'Must be at least 2 characters'; return }
  checkingOrgName.value = true
  try {
    const result = await ApiService.checkOrgName(name)
    if (!result.available) errors.value.org_name = 'This organization name is already taken'
    else delete errors.value.org_name
  } catch { errors.value.org_name = 'Unable to verify availability' }
  finally { checkingOrgName.value = false }
}

function clearFieldError(field) { if (errors.value[field]) delete errors.value[field] }

async function nextStep() {
  submitted.value = true
  const fields = ['name', 'email', 'password', 'password_confirmation']
  let hasErrors = false
  fields.forEach(f => { validateField(f); if (errors.value[f]) hasErrors = true })
  if (hasErrors) return

  // Check email availability before proceeding to step 2
  if (currentStep.value === 1 && form.value.email) {
    checkingEmail.value = true
    try {
      const result = await ApiService.checkEmail(form.value.email)
      if (!result.available) {
        errors.value.email = 'This email address is already registered'
        checkingEmail.value = false
        return
      }
    } catch {
      errors.value.email = 'Unable to verify email availability'
      checkingEmail.value = false
      return
    }
    checkingEmail.value = false
  }

  currentStep.value++
}

function previousStep() {
  if (currentStep.value > 1) {
    if (currentStep.value === 3) selectedPlanDetails.value = null
    currentStep.value--
  }
}

async function goToPlanSelection() {
  if (!form.value.terms) { errors.value.terms = 'You must agree to the terms and conditions'; return }
  try {
    await registerSchema.validate(form.value, { abortEarly: false })
  } catch (ve) {
    ve.inner.forEach(e => { errors.value[e.path] = e.message })
    if (errors.value.name || errors.value.email || errors.value.password) currentStep.value = 1
    return
  }
  currentStep.value = 3
}

function selectPlan(slug) {
  form.value.selected_plan = slug
  selectedPlanDetails.value = plans.value[slug]
}

async function loadPlanPricing() {
  try {
    const response = await ApiService.getPublicPlans()
    const apiPlans = Array.isArray(response?.data) ? response.data : []

    if (apiPlans.length === 0) {
      return
    }

    for (const apiPlan of apiPlans) {
      const slug = apiPlan?.slug
      const price = Number(apiPlan?.price)

      if (!slug || Number.isNaN(price) || !plans.value[slug]) {
        continue
      }

      plans.value[slug].price = price
      paidPlans.value = paidPlans.value.map((plan) =>
        plan.slug === slug ? { ...plan, price } : plan
      )
    }

    if (selectedPlanDetails.value && form.value.selected_plan in plans.value) {
      selectedPlanDetails.value = plans.value[form.value.selected_plan]
    }
  } catch (e) {
    console.warn('Failed to load plan pricing from API, using defaults.', e)
  }
}

async function confirmPlanAndRegister() {
  if (isLoading.value || redirectingToCheckout.value) return

  submitted.value = true
  error.value = ''; errors.value = {}; success.value = ''
  isLoading.value = true
  redirectingToCheckout.value = false
  try {
    // For paid plans, set checkout flag BEFORE registration so overlay never flashes
    if (form.value.selected_plan !== 'trial') {
      orgStore.setCheckoutInProgress(true)
    }

    const result = await authStore.register({
      name: form.value.name, email: form.value.email,
      password: form.value.password, password_confirmation: form.value.password_confirmation,
      org_name: form.value.org_name, business_type: form.value.business_type,
      plan: form.value.selected_plan
    })
    if (result.success) {
      await orgStore.initializeOrganization()
      if (form.value.selected_plan !== 'trial') {
        success.value = 'Account created! Redirecting to payment...'
        try {
          const checkout = await ApiService.checkoutSubscription(form.value.selected_plan)
          if (checkout.data?.checkout_url) {
            if (checkout.data?.invoice_id) localStorage.setItem('gosevia_pending_invoice', checkout.data.invoice_id)
            redirectingToCheckout.value = true
            isLoading.value = false
            setTimeout(() => { window.location.href = checkout.data.checkout_url }, 1000)
            return
          }
        } catch (e) {
          console.error('Checkout failed:', e)
          // Checkout failed — clear the flag so overlay can show
          orgStore.clearCheckoutInProgress()
          redirectingToCheckout.value = false
        }
      }
      success.value = 'Account created! Redirecting to dashboard...'
      setTimeout(() => router.push('/'), 1500)
    } else {
      error.value = result.error
      orgStore.clearCheckoutInProgress()
      redirectingToCheckout.value = false
    }
  } catch (e) {
    error.value = 'An unexpected error occurred. Please try again.'
    orgStore.clearCheckoutInProgress()
    redirectingToCheckout.value = false
  }
  finally {
    if (!redirectingToCheckout.value) {
      isLoading.value = false
    }
  }
}

let orgNameTimeout = null
function handleOrgNameInput() {
  clearFieldError('org_name')
  if (orgNameTimeout) clearTimeout(orgNameTimeout)
  orgNameTimeout = setTimeout(() => { if (form.value.org_name) validateOrgName() }, 1000)
}

onMounted(() => {
  document.getElementById('name')?.focus()
  loadPlanPricing()
})

function formatPrice(value) {
  return Number(value || 0).toLocaleString(undefined, {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  })
}

</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:ital,opsz,wght@0,9..40,300;0,9..40,400;0,9..40,500;0,9..40,600;1,9..40,400&display=swap');
</style>

<style scoped>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

/* ─── Page Layout ─── */
.register-page {
  display: grid;
  grid-template-columns: 1fr 1fr;
  height: 100vh;
  overflow: hidden;
  font-family: 'DM Sans', sans-serif;
}

.register-page.plan-step {
  grid-template-columns: 1fr;
}

/* ─── LEFT PANEL ─── */
.left-panel {
  background: #0e1117;
  position: relative;
  overflow: hidden;
  display: flex;
  align-items: stretch;
}

.left-panel::before {
  content: '';
  position: absolute;
  inset: 0;
  background-image:
    linear-gradient(rgba(255,255,255,0.025) 1px, transparent 1px),
    linear-gradient(90deg, rgba(255,255,255,0.025) 1px, transparent 1px);
  background-size: 48px 48px;
  pointer-events: none;
}

.left-panel::after {
  content: '';
  position: absolute;
  top: -120px;
  left: -80px;
  width: 420px;
  height: 420px;
  background: radial-gradient(circle, rgba(232, 103, 74, 0.18) 0%, transparent 70%);
  pointer-events: none;
}

.left-inner {
  position: relative;
  z-index: 1;
  padding: 50px;
  display: flex;
  flex-direction: column;
  width: 100%;
  height: 100%;
  overflow: hidden;
}

.brand { display: flex; align-items: center; margin-bottom: 40px; }
.brand-logo { height: 120px; width: auto; }

.eyebrow {
  font-size: 11px; font-weight: 600; letter-spacing: 0.12em;
  text-transform: uppercase; color: #e8674a; margin-bottom: 10px;
  display: flex; align-items: center; gap: 8px;
}
.eyebrow::before { content: ''; display: inline-block; width: 20px; height: 1.5px; background: #e8674a; }

.hero-title { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 700; color: #fff; line-height: 1.2; letter-spacing: -0.5px; margin-bottom: 10px; }
.hero-sub { font-size: 14px; color: #b0b7c3; line-height: 1.6; }

.hero-copy { margin-bottom: auto; }

.stats-row { display: flex; align-items: center; gap: 20px; padding: 14px 0; border-top: 1px solid rgba(255,255,255,0.07); border-bottom: 1px solid rgba(255,255,255,0.07); margin-bottom: auto; }
.stat { display: flex; flex-direction: column; gap: 2px; }
.stat-num { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700; color: #fff; letter-spacing: -0.5px; }
.stat-label { font-size: 12px; color: #9ca3af; }
.stat-divider { width: 1px; height: 32px; background: rgba(255,255,255,0.1); }

/* Step progress on left panel */
.left-steps { display: flex; flex-direction: column; gap: 0; margin-bottom: 16px; }

.left-step {
  display: flex; align-items: flex-start; gap: 14px;
}

.left-step-dot {
  width: 28px; height: 28px; border-radius: 50%;
  background: rgba(255,255,255,0.08);
  border: 1.5px solid rgba(255,255,255,0.15);
  display: flex; align-items: center; justify-content: center;
  font-size: 12px; font-weight: 700; color: #6b7280;
  flex-shrink: 0; transition: all 0.3s;
}

.left-step.active .left-step-dot {
  background: #e8674a; border-color: #e8674a; color: #fff;
}

.left-step.done .left-step-dot {
  background: #10b981; border-color: #10b981;
}

.left-step-line {
  width: 1.5px; height: 20px;
  background: rgba(255,255,255,0.1);
  margin-left: 13px;
  transition: background 0.3s;
}

.left-step-line.done { background: #10b981; }

.left-step-label { font-size: 13px; font-weight: 600; color: #d1d5db; }
.left-step.active .left-step-label { color: #fff; }
.left-step.done .left-step-label { color: #9ca3af; }
.left-step-desc { font-size: 11.5px; color: #6b7280; margin-top: 1px; }

.trust-badges { display: flex; flex-wrap: wrap; gap: 8px; margin-top: auto; }
.badge { display: flex; align-items: center; gap: 6px; font-size: 11.5px; color: #6b7280; background: rgba(255,255,255,0.04); border: 1px solid rgba(255,255,255,0.07); border-radius: 20px; padding: 5px 12px; font-weight: 500; }
.badge-icon { font-size: 12px; }

/* ─── RIGHT PANEL ─── */
.right-panel {
  position: relative;
  background: #fafafa;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 32px 48px;
  padding-bottom: 52px;
  height: 100vh;
  overflow: hidden;
}

.right-panel.full-width {
  flex-direction: column;
  justify-content: flex-start;
  align-items: center;
  overflow-y: auto;
  padding: 40px 32px;
}

.form-container {
  width: 100%;
  max-width: 600px;
  animation: slideUp 0.4s ease both;
}

.form-container.wide {
  max-width: 900px;
}

@keyframes slideUp {
  from { opacity: 0; transform: translateY(16px); }
  to   { opacity: 1; transform: translateY(0); }
}

.mobile-brand { display: none; align-items: center; gap: 6px; margin-bottom: 28px; }
.mobile-brand .brand-logo { height: 80px; width: auto; }

/* Form header */
.form-header { margin-bottom: 28px; }

.step-badge {
  display: inline-block;
  font-size: 11.5px; font-weight: 700; letter-spacing: 0.1em;
  text-transform: uppercase; color: #e8674a;
  background: rgba(232,103,74,0.08);
  border: 1px solid rgba(232,103,74,0.2);
  border-radius: 20px; padding: 4px 12px;
  margin-bottom: 12px;
}

.form-header h2 {
  font-family: 'Playfair Display', serif;
  font-size: 38px; font-weight: 700; color: #111827;
  letter-spacing: -0.8px; margin-bottom: 8px;
}

.form-header p { font-size: 16px; color: #6b7280; margin-bottom: 20px; }

.progress-track {
  height: 3px; background: #e5e7eb; border-radius: 2px; overflow: hidden;
}

.progress-fill {
  height: 100%; background: #e8674a; border-radius: 2px;
  transition: width 0.4s ease;
}

/* Alerts */
.alert-error {
  display: flex; align-items: center; gap: 10px;
  background: #fef2f2; border: 1px solid #fecaca;
  border-left: 3px solid #ef4444; color: #dc2626;
  font-size: 14px; padding: 12px 16px; border-radius: 8px;
  margin-bottom: 16px;
}

.alert-success {
  display: flex; align-items: center; gap: 10px;
  background: #f0fdf4; border: 1px solid #bbf7d0;
  border-left: 3px solid #10b981; color: #065f46;
  font-size: 14px; padding: 12px 16px; border-radius: 8px;
  margin-bottom: 16px;
}

/* Step fields */
.step-fields { display: flex; flex-direction: column; gap: 22px; }

.field-group { display: flex; flex-direction: column; gap: 7px; }

.field-group label {
  font-size: 15px; font-weight: 600; color: #374151; letter-spacing: 0.01em;
}

.input-wrap {
  position: relative; display: flex; align-items: center;
  background: #fff; border: 1.5px solid #e5e7eb;
  border-radius: 10px; transition: border-color 0.2s, box-shadow 0.2s;
}

.input-wrap.is-focused { border-color: #e8674a; box-shadow: 0 0 0 3px rgba(232,103,74,0.1); }
.input-wrap.has-error { border-color: #ef4444; box-shadow: 0 0 0 3px rgba(239,68,68,0.08); }

.input-icon { position: absolute; left: 15px; color: #9ca3af; pointer-events: none; flex-shrink: 0; }

.input-wrap input {
  width: 100%; padding: 15px 44px 15px 44px;
  font-size: 15.5px; font-family: 'DM Sans', sans-serif;
  color: #111827; background: transparent; border: none; outline: none;
}

.input-wrap input::placeholder { color: #c4c9d4; }
.input-wrap input:disabled { opacity: 0.6; cursor: not-allowed; }

.eye-btn { position: absolute; right: 12px; background: none; border: none; cursor: pointer; color: #9ca3af; padding: 4px; display: flex; align-items: center; transition: color 0.2s; }
.eye-btn:hover { color: #374151; }

.input-status-icon { position: absolute; right: 12px; display: flex; align-items: center; }
.spin-icon { animation: spin 1s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

.field-error { font-size: 12px; color: #ef4444; }
.field-hint { font-size: 12px; color: #9ca3af; }

/* Password strength */
.strength-bar { display: flex; align-items: center; gap: 8px; margin-top: 2px; }
.strength-segments { display: flex; gap: 3px; }
.strength-seg { width: 28px; height: 3px; border-radius: 2px; background: #e5e7eb; transition: background 0.3s; }
.strength-seg.filled.level-1 { background: #ef4444; }
.strength-seg.filled.level-2 { background: #f97316; }
.strength-seg.filled.level-3 { background: #eab308; }
.strength-seg.filled.level-4 { background: #22c55e; }
.strength-seg.filled.level-5 { background: #10b981; }
.strength-label { font-size: 12px; font-weight: 500; color: #9ca3af; }
.strength-1 { color: #ef4444; }
.strength-2 { color: #f97316; }
.strength-3 { color: #eab308; }
.strength-4 { color: #22c55e; }
.strength-5 { color: #10b981; }

/* Business type */
.biz-type-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; }
.biz-type-card {
  padding: 28px 16px; border: 1.5px solid #e5e7eb; border-radius: 14px;
  text-align: center; cursor: pointer; transition: all 0.2s; background: #fff;
}
.biz-type-card:hover { border-color: #e8674a; transform: translateY(-1px); }
.biz-type-card.selected { border-color: #e8674a; background: rgba(232,103,74,0.06); }
.biz-type-icon { font-size: 36px; margin-bottom: 12px; }
.biz-type-name { font-size: 15px; font-weight: 600; color: #111827; margin-bottom: 5px; }
.biz-type-desc { font-size: 12.5px; color: #9ca3af; line-height: 1.4; }
.biz-type-card.selected .biz-type-name { color: #e8674a; }

/* Checkbox */
.checkbox-label {
  display: flex; align-items: center; flex-wrap: wrap; gap: 5px;
  font-size: 13.5px; color: #4b5563; cursor: pointer; user-select: none;
}
.checkbox-label input[type="checkbox"] { display: none; }
.checkbox-custom {
  width: 17px; height: 17px; border: 1.5px solid #d1d5db; border-radius: 4px;
  background: #fff; display: inline-flex; align-items: center; justify-content: center;
  flex-shrink: 0; transition: all 0.2s;
}
.checkbox-label input:checked + .checkbox-custom { background: #e8674a; border-color: #e8674a; }
.checkbox-label input:checked + .checkbox-custom::after { content: '✓'; font-size: 10px; color: white; font-weight: 700; }
.inline-link { color: #e8674a; text-decoration: none; font-weight: 500; }
.inline-link:hover { color: #c0392b; }

/* Buttons */
.submit-btn {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  width: 100%; padding: 16px 24px;
  background: #111827; color: #fff;
  font-family: 'DM Sans', sans-serif; font-size: 16px; font-weight: 600;
  border: none; border-radius: 10px; cursor: pointer;
  transition: background 0.2s, transform 0.15s, box-shadow 0.2s;
}
.submit-btn:hover:not(:disabled) { background: #1f2937; transform: translateY(-1px); box-shadow: 0 6px 20px rgba(17,24,39,0.25); }
.submit-btn:disabled { opacity: 0.45; cursor: not-allowed; }
.submit-btn.flex-1 { flex: 1; width: auto; }
.submit-btn.green-btn { background: linear-gradient(135deg, #10b981, #059669); }
.submit-btn.green-btn:hover:not(:disabled) { background: linear-gradient(135deg, #059669, #047857); box-shadow: 0 6px 20px rgba(16,185,129,0.3); }

.back-btn {
  display: flex; align-items: center; gap: 6px;
  padding: 16px 20px; background: transparent; color: #6b7280;
  font-family: 'DM Sans', sans-serif; font-size: 15px; font-weight: 500;
  border: 1.5px solid #e5e7eb; border-radius: 10px; cursor: pointer;
  transition: all 0.2s; white-space: nowrap;
}
.back-btn:hover { border-color: #9ca3af; color: #374151; }
.back-btn:disabled { opacity: 0.4; cursor: not-allowed; }

.nav-row { display: flex; gap: 10px; align-items: center; }

.btn-spinner {
  width: 16px; height: 16px; border: 2px solid rgba(255,255,255,0.3);
  border-top-color: #fff; border-radius: 50%;
  animation: spin 0.7s linear infinite; flex-shrink: 0;
}

.login-hint { text-align: center; font-size: 15px; color: #6b7280; }
.login-link { color: #e8674a; font-weight: 600; text-decoration: none; margin-left: 4px; }
.login-link:hover { color: #c0392b; }

/* ─── STEP 3: Plan Layout ─── */
.plan-step-fields { gap: 0; }
.plans-layout { display: flex; flex-direction: column; gap: 0; }

.trial-card {
  border: 1.5px solid #bbf7d0; border-radius: 14px;
  background: linear-gradient(135deg, #f0fdf4, #ecfdf5);
  cursor: pointer; transition: all 0.25s; overflow: hidden;
  position: relative;
}
.trial-card::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0;
  height: 3px; background: linear-gradient(90deg, #10b981, #059669);
}
.trial-card:hover { border-color: #10b981; transform: translateY(-2px); box-shadow: 0 8px 24px rgba(16,185,129,0.12); }
.trial-card.selected { border-color: #10b981; box-shadow: 0 0 0 3px rgba(16,185,129,0.15); }
.trial-card-inner { display: flex; align-items: center; justify-content: space-between; gap: 20px; padding: 20px 24px; }
.trial-left { display: flex; align-items: flex-start; gap: 14px; flex: 1; }
.trial-icon { font-size: 32px; flex-shrink: 0; margin-top: 2px; }
.trial-name { font-size: 16px; font-weight: 700; color: #065f46; margin-bottom: 3px; }
.trial-sub { font-size: 13px; color: #047857; margin-bottom: 10px; }
.trial-perks { display: flex; flex-wrap: wrap; gap: 6px 14px; }
.trial-perks span { font-size: 12px; font-weight: 600; color: #059669; }
.trial-right { display: flex; flex-direction: column; align-items: flex-end; gap: 8px; flex-shrink: 0; }
.trial-price { font-family: 'Playfair Display', serif; font-size: 28px; font-weight: 700; color: #059669; line-height: 1; }
.trial-dur { font-size: 12px; color: #047857; font-weight: 500; }
.trial-btn {
  background: linear-gradient(135deg, #10b981, #059669); color: #fff;
  border: none; border-radius: 8px; padding: 9px 18px;
  font-size: 13px; font-weight: 600; cursor: pointer;
  font-family: 'DM Sans', sans-serif; transition: all 0.2s; white-space: nowrap;
}
.trial-btn:hover { box-shadow: 0 4px 12px rgba(16,185,129,0.3); }
.trial-btn.active { background: #059669; }

.plans-divider {
  display: flex; align-items: center; gap: 14px; margin: 20px 0;
}
.plans-divider::before, .plans-divider::after {
  content: ''; flex: 1; height: 1px; background: #e5e7eb;
}
.plans-divider span { font-size: 11px; font-weight: 700; color: #9ca3af; letter-spacing: 0.08em; text-transform: uppercase; white-space: nowrap; }

.paid-plans-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; }

.plan-card {
  background: #fff; border: 1.5px solid #e5e7eb; border-radius: 14px;
  cursor: pointer; transition: all 0.25s; position: relative;
  overflow: hidden; display: flex; flex-direction: column;
}
.plan-card::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0;
  height: 3px; background: linear-gradient(90deg, #e8674a, #f59e0b);
  opacity: 0; transition: opacity 0.25s;
}
.plan-card:hover::before { opacity: 1; }
.plan-card:hover { border-color: #e8674a; transform: translateY(-3px); box-shadow: 0 10px 30px rgba(232,103,74,0.12); }
.plan-card.selected { border-color: #e8674a; box-shadow: 0 0 0 3px rgba(232,103,74,0.12); }
.plan-card.selected::before { opacity: 1; }
.plan-card.recommended { border-color: #111827; }
.plan-card.recommended::before { background: linear-gradient(90deg, #111827, #374151); opacity: 1; }
.plan-card.recommended:hover { border-color: #111827; box-shadow: 0 10px 30px rgba(17,24,39,0.15); }
.plan-card.recommended.selected { border-color: #111827; box-shadow: 0 0 0 3px rgba(17,24,39,0.12); }
.plan-badge {
  position: absolute; top: -1px; left: 50%; transform: translateX(-50%);
  background: #111827; color: #fff; font-size: 10px; font-weight: 700;
  padding: 5px 16px; border-radius: 0 0 10px 10px; letter-spacing: 0.5px; white-space: nowrap; z-index: 1;
}

.plan-header {
  padding: 24px 20px 16px; text-align: center;
  background: linear-gradient(180deg, #f8f9fb 0%, #fff 100%);
  border-bottom: 1px solid #f3f4f6;
}
.plan-card.recommended .plan-header {
  background: linear-gradient(180deg, #f8f6f4 0%, #fff 100%);
}
.plan-icon { font-size: 32px; margin-bottom: 8px; }
.plan-name { font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 700; color: #111827; margin-bottom: 8px; }
.plan-price { display: flex; align-items: baseline; justify-content: center; gap: 1px; margin-bottom: 4px; }
.plan-currency { font-size: 16px; font-weight: 700; color: #111827; }
.plan-amount { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 700; color: #111827; }
.plan-period { font-size: 13px; color: #9ca3af; font-weight: 500; }
.plan-tagline { font-size: 12.5px; color: #9ca3af; font-weight: 500; }

.plan-body { padding: 16px 20px 20px; flex: 1; display: flex; flex-direction: column; }
.plan-features { list-style: none; padding: 0; margin: 0 0 16px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
.plan-features li { display: flex; align-items: center; gap: 8px; font-size: 13px; color: #374151; font-weight: 450; }
.plan-features li svg { color: #10b981; flex-shrink: 0; }
.plan-card.recommended .plan-features li svg { color: #f59e0b; }
.plan-select-btn {
  width: 100%; padding: 11px 16px; border-radius: 10px;
  font-family: 'DM Sans', sans-serif; font-size: 13.5px; font-weight: 600;
  border: 1.5px solid #e5e7eb; background: #f9fafb; color: #374151;
  cursor: pointer; transition: all 0.2s;
}
.plan-select-btn:hover { border-color: #e8674a; color: #e8674a; background: rgba(232,103,74,0.04); }
.plan-card.recommended .plan-select-btn { border-color: #111827; background: #111827; color: #fff; }
.plan-card.recommended .plan-select-btn:hover { background: #1f2937; }
.plan-select-btn.active { background: linear-gradient(135deg, #e8674a, #d9534f); border-color: #e8674a; color: #fff; }
.plan-card.recommended .plan-select-btn.active { background: linear-gradient(135deg, #111827, #1f2937); border-color: #111827; }

.plan-back-row { margin-top: 20px; display: flex; justify-content: flex-start; }

/* Confirmation */
.confirm-layout { display: flex; justify-content: center; }
.confirm-card {
  width: 100%; max-width: 520px;
  background: #fff; border: 1.5px solid #e5e7eb; border-radius: 16px; overflow: hidden;
  position: relative; box-shadow: 0 8px 30px rgba(0,0,0,0.08);
}
.confirm-card::before {
  content: ''; position: absolute; top: 0; left: 0; right: 0;
  height: 4px; background: linear-gradient(90deg, #e5e7eb, #d1d5db);
}
.confirm-card.trial-confirm { border-color: #bbf7d0; }
.confirm-card.trial-confirm::before { background: linear-gradient(90deg, #10b981, #059669); }
.confirm-card.basic-confirm { border-color: #f9a88e; }
.confirm-card.basic-confirm::before { background: linear-gradient(90deg, #e8674a, #f59e0b); }
.confirm-card.growth-confirm { border-color: #374151; }
.confirm-card.growth-confirm::before { background: linear-gradient(90deg, #111827, #374151); }

.confirm-header {
  text-align: center; padding: 32px 24px 22px;
  border-bottom: 1px solid #f3f4f6;
  background: linear-gradient(180deg, #f8f9fb 0%, #fff 100%);
}
.trial-confirm .confirm-header { background: linear-gradient(180deg, #f0fdf4 0%, #fff 100%); }
.basic-confirm .confirm-header { background: linear-gradient(180deg, #fef7f4 0%, #fff 100%); }
.growth-confirm .confirm-header { background: linear-gradient(180deg, #f8f6f4 0%, #fff 100%); }
.confirm-icon { font-size: 48px; margin-bottom: 12px; }
.confirm-header h3 { font-family: 'Playfair Display', serif; font-size: 24px; font-weight: 700; color: #111827; margin-bottom: 10px; }
.confirm-price { display: flex; align-items: baseline; justify-content: center; gap: 2px; }
.confirm-free { font-family: 'Playfair Display', serif; font-size: 32px; font-weight: 700; color: #059669; }
.confirm-currency { font-size: 17px; font-weight: 700; color: #111827; }
.confirm-amount { font-family: 'Playfair Display', serif; font-size: 34px; font-weight: 700; color: #111827; }
.confirm-period { font-size: 14px; color: #9ca3af; font-weight: 500; }

.confirm-features { padding: 20px 24px; border-bottom: 1px solid #f3f4f6; }
.confirm-features-title { font-size: 13px; font-weight: 700; color: #374151; margin-bottom: 14px; text-transform: uppercase; letter-spacing: 0.03em; }
.confirm-features-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.confirm-feature { display: flex; align-items: center; gap: 8px; font-size: 13.5px; color: #374151; font-weight: 450; }
.confirm-feature svg { flex-shrink: 0; }
.trial-confirm .confirm-feature svg { color: #10b981; }
.basic-confirm .confirm-feature svg { color: #10b981; }
.growth-confirm .confirm-feature svg { color: #f59e0b; }

.trial-info {
  display: flex; align-items: flex-start; gap: 10px;
  padding: 16px 24px; background: #f0fdf4;
  border-bottom: 1px solid #f3f4f6;
  font-size: 13px; color: #065f46; line-height: 1.5;
}
.trial-info strong { display: inline; }

.payment-summary { padding: 16px 24px; border-bottom: 1px solid #f3f4f6; display: flex; flex-direction: column; gap: 8px; }
.payment-row { display: flex; justify-content: space-between; font-size: 14px; color: #111827; }
.payment-row.muted { font-size: 12px; color: #9ca3af; }
.payment-row.total-row {
  font-size: 13px;
  font-weight: 700;
  color: #111827;
  padding-top: 4px;
  border-top: 1px dashed #e5e7eb;
}
.payment-amount { font-weight: 700; }
.payment-note { display: flex; align-items: center; gap: 6px; font-size: 12px; color: #9ca3af; margin-top: 4px; }

.confirm-actions { display: flex; gap: 10px; padding: 20px 24px; }

/* ─── Register Footer ─── */
.register-footer {
  position: absolute;
  bottom: 0;
  left: 0;
  right: 0;
  padding: 14px 24px;
  text-align: center;
  z-index: 20;
}

/* In plan step, footer should flow below content (no overlap on cards). */
.right-panel.full-width .register-footer {
  position: static;
  padding: 16px 0 8px;
  width: 100%;
  display: flex;
  justify-content: center;
}

.right-panel.full-width .register-footer-inner {
  justify-content: center;
  flex-direction: row;
  gap: 8px;
}
.register-footer-inner {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 8px;
  font-size: 11.5px;
}
.register-footer-inner a {
  color: #9ca3af;
  text-decoration: none;
  transition: color 0.2s;
}
.register-footer-inner a:hover { color: #e8674a; }
.footer-dot {
  color: #d1d5db;
  font-size: 10px;
}

/* ─── RESPONSIVE ─── */
@media (min-width: 1400px) {
  .hero-title { font-size: 38px; }
  .left-inner { padding: 50px 56px; }
}

@media (max-width: 1200px) {
  .left-inner { padding: 36px; }
  .brand-logo { height: 100px; }
  .hero-title { font-size: 30px; }
}

@media (max-width: 1024px) {
  .hero-title { font-size: 26px; }
  .left-inner { padding: 24px 28px; }
  .brand-logo { height: 80px; }
  .stat-num { font-size: 20px; }
  .left-step-label { font-size: 12px; }
  .left-step-desc { font-size: 11px; }
}

@media (max-width: 900px) {
  .register-page { grid-template-columns: 1fr; }
  .left-panel { display: none; }
  .right-panel { padding: 32px 24px; height: 100vh; }
  .mobile-brand { display: flex; }
  .form-container { max-width: 100%; }
  .form-header h2 { font-size: 26px; }
}

@media (max-width: 640px) {
  .paid-plans-grid { grid-template-columns: 1fr; }
  .confirm-features-grid { grid-template-columns: 1fr; }
  .trial-card-inner { flex-direction: column; gap: 14px; }
  .trial-right { flex-direction: row; align-items: center; justify-content: space-between; width: 100%; }
  .biz-type-grid { grid-template-columns: 1fr; }
  .confirm-actions { flex-direction: column; }
  .right-panel.full-width { padding: 24px 16px; }
}

@media (max-width: 480px) {
  .right-panel { padding: 24px 16px; }
  .form-header h2 { font-size: 24px; }
  .input-wrap input { font-size: 16px; }
  .register-footer-inner { flex-direction: column; gap: 6px; text-align: center; }
  .footer-dot { display: none; }

  /* Keep legal links inline on payment step for centered checkout feel. */
  .right-panel.full-width .register-footer-inner { flex-direction: row; gap: 8px; }
  .right-panel.full-width .footer-dot { display: inline; }
}
</style>