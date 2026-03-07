<template>
  <div class="legal-page">
    <header class="legal-header">
      <div class="legal-header-inner">
        <router-link :to="authStore.isAuthenticated ? '/' : '/login'" class="logo-link">
          <img src="@/assets/logo.png" alt="GoSevia" height="36" />
        </router-link>
        <nav class="legal-nav">
          <router-link to="/terms" class="legal-link">Terms of Service</router-link>
          <router-link to="/privacy" class="legal-link">Privacy Policy</router-link>
          <router-link to="/return-refund" class="legal-link active">Return &amp; Refund</router-link>
          <router-link v-if="authStore.isAuthenticated" to="/" class="legal-link legal-cta">Dashboard</router-link>
          <router-link v-else to="/register" class="legal-link legal-cta">Sign Up Free</router-link>
        </nav>
      </div>
    </header>

    <main class="legal-content">
      <div class="legal-container">
        <h1>Return &amp; Refund Policy</h1>
        <p class="last-updated">Last updated: March 2026</p>
        <p class="intro">This Return &amp; Refund Policy outlines the terms regarding refunds, cancellations, and billing adjustments for GoSevia's subscription-based software service.</p>

        <section>
          <h2>1. Nature of Service</h2>
          <p>GoSevia is a <strong>digital software service</strong> delivered entirely online. No physical goods are shipped or delivered. As such, traditional return policies for physical products do not apply.</p>
        </section>

        <section>
          <h2>2. Free Trial</h2>
          <p>GoSevia offers a <strong>14-day free trial</strong> that provides full access to Growth plan features.</p>
          <ul>
            <li>No credit card is required during the trial period.</li>
            <li>No charges are incurred during the trial.</li>
            <li>The trial allows you to fully evaluate the platform before making any purchase decision.</li>
            <li>At the end of the trial, you may choose a paid plan to continue using the service.</li>
          </ul>
        </section>

        <section>
          <h2>3. Subscription Billing</h2>
          <p>All paid plans are billed on a <strong>monthly recurring basis</strong> in advance. By subscribing to a paid plan, you authorize GoSevia (through its third-party payment provider) to charge your selected payment method each billing cycle.</p>
        </section>

        <section>
          <h2>4. Refund Policy</h2>
          <p>All subscription fees are <strong>non-refundable</strong>. No refunds or credits will be provided for:</p>
          <ul>
            <li>Partial billing periods</li>
            <li>Unused time remaining in a billing cycle</li>
            <li>Downgrades during a billing cycle</li>
            <li>Failure to use the platform during an active subscription</li>
          </ul>
          <p>We encourage all users to take advantage of the <strong>14-day free trial</strong> to evaluate the service before committing to a paid plan.</p>
        </section>

        <section>
          <h2>5. Cancellation Policy</h2>
          <p>You may cancel your subscription at any time through your account dashboard.</p>
          <ul>
            <li>Cancellation takes effect at the <strong>end of the current billing period</strong>.</li>
            <li>You will continue to have access to the platform until the end of the paid billing cycle.</li>
            <li>No further charges will be made after cancellation takes effect.</li>
            <li>Cancellation does not entitle you to a refund for the current billing period.</li>
          </ul>
        </section>

        <section>
          <h2>6. Plan Changes</h2>
          <p>You may upgrade or downgrade your plan at any time.</p>
          <ul>
            <li><strong>Upgrades:</strong> Take effect immediately. You will be charged the prorated difference for the remainder of the billing cycle.</li>
            <li><strong>Downgrades:</strong> Take effect at the start of the next billing cycle. No refunds or credits are issued for the current cycle.</li>
          </ul>
        </section>

        <section>
          <h2>7. Billing Disputes</h2>
          <p>If you believe a billing error has occurred, please contact us at <a href="mailto:support@gosevia.com">support@gosevia.com</a> <strong>before</strong> initiating a chargeback or dispute with your payment provider.</p>
          <p>We are committed to resolving billing concerns promptly and fairly. Unauthorized or fraudulent chargebacks may result in suspension or termination of your account.</p>
        </section>

        <section>
          <h2>8. Exceptional Circumstances</h2>
          <p>GoSevia may, at its sole discretion, consider refund requests in exceptional circumstances, such as:</p>
          <ul>
            <li>Extended service outages caused by GoSevia</li>
            <li>Duplicate charges due to system errors</li>
            <li>Unauthorized transactions</li>
          </ul>
          <p>Such requests must be submitted to <a href="mailto:support@gosevia.com">support@gosevia.com</a> within <strong>7 days</strong> of the charge in question.</p>
        </section>

        <section>
          <h2>9. Contact Information</h2>
          <p>For billing or refund inquiries:</p>
          <div class="contact-block">
            <p><strong>Email:</strong> <a href="mailto:support@gosevia.com">support@gosevia.com</a></p>
            <p><strong>GoSevia Software Publishing Services</strong></p>
            <p>9th Floor AIA Tower<br>8767 Paseo De Roxas<br>Salcedo Village, Bel-Air<br>1209 City of Makati<br>NCR, Philippines</p>
          </div>
        </section>
      </div>
    </main>

    <footer class="legal-footer">
      <div class="legal-footer-inner">
        <span>© {{ new Date().getFullYear() }} GoSevia. All rights reserved.</span>
        <div class="legal-footer-links">
          <router-link to="/terms">Terms of Service</router-link>
          <router-link to="/privacy">Privacy Policy</router-link>
          <router-link to="/return-refund">Return &amp; Refund</router-link>
        </div>
      </div>
    </footer>
  </div>
</template>

<script setup>
import { onMounted } from 'vue'
import { useAuthStore } from '../stores/auth.js'

const authStore = useAuthStore()

onMounted(() => {
  window.scrollTo(0, 0)
})
</script>

<style>
@import url('https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&display=swap');
</style>

<style scoped>
.legal-page {
  min-height: 100vh;
  display: flex;
  flex-direction: column;
  background: #f8f9fa;
  font-family: 'DM Sans', sans-serif;
  color: #1f2937;
}
.legal-header {
  background: #1a1a2e;
  padding: 16px 0;
  position: sticky;
  top: 0;
  z-index: 10;
}
.legal-header-inner {
  max-width: 900px;
  margin: 0 auto;
  padding: 0 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.logo-link {
  display: flex;
  align-items: center;
  text-decoration: none;
}
.logo-link img { height: 36px; }
.legal-nav { display: flex; gap: 20px; align-items: center; }
.legal-link {
  color: rgba(255,255,255,0.7);
  text-decoration: none;
  font-size: 13.5px;
  font-weight: 500;
  transition: color 0.2s;
  padding: 0;
}
.legal-link:hover { color: #fff; }
.legal-link.active { color: #fff; }
.legal-cta {
  background: #e8674a;
  color: #fff !important;
  padding: 7px 18px;
  border-radius: 6px;
  font-weight: 600;
}
.legal-cta:hover { background: #d45a3f; }
.legal-content {
  flex: 1;
  padding: 48px 24px 64px;
}
.legal-container {
  max-width: 760px;
  margin: 0 auto;
  background: #fff;
  border-radius: 12px;
  padding: 48px 56px;
  box-shadow: 0 1px 3px rgba(0,0,0,0.06);
}
h1 {
  font-size: 30px;
  font-weight: 700;
  color: #1a1a2e;
  margin: 0 0 8px;
}
.last-updated {
  font-size: 13px;
  color: #6b7280;
  margin: 0 0 20px;
}
.intro {
  font-size: 14.5px;
  line-height: 1.7;
  color: #374151;
  margin-bottom: 32px;
  padding-bottom: 24px;
  border-bottom: 1px solid #e5e7eb;
}
section { margin-bottom: 28px; }
h2 {
  font-size: 17px;
  font-weight: 700;
  color: #1a1a2e;
  margin: 0 0 10px;
}
p {
  font-size: 14px;
  line-height: 1.75;
  color: #374151;
  margin: 0 0 10px;
}
ul {
  margin: 6px 0 12px 0;
  padding-left: 22px;
}
li {
  font-size: 14px;
  line-height: 1.75;
  color: #374151;
  margin-bottom: 4px;
}
a { color: #e8674a; text-decoration: none; }
a:hover { text-decoration: underline; }
.contact-block {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 16px 20px;
  margin-top: 8px;
}
.contact-block p { margin-bottom: 4px; }
.legal-footer {
  background: #1a1a2e;
  padding: 20px 0;
  margin-top: auto;
}
.legal-footer-inner {
  max-width: 900px;
  margin: 0 auto;
  padding: 0 24px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  font-size: 12.5px;
  color: rgba(255,255,255,0.5);
}
.legal-footer-links { display: flex; gap: 20px; }
.legal-footer-links a {
  color: rgba(255,255,255,0.5);
  text-decoration: none;
  font-size: 12.5px;
}
.legal-footer-links a:hover { color: #fff; }
@media (max-width: 700px) {
  .legal-container { padding: 32px 24px; }
  h1 { font-size: 24px; }
  .legal-header-inner { flex-wrap: wrap; gap: 12px; }
  .legal-nav { gap: 12px; }
  .legal-footer-inner { flex-direction: column; gap: 10px; text-align: center; }
}
</style>
