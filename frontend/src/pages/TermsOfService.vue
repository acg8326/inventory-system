<template>
  <div class="legal-page">
    <header class="legal-header">
      <div class="legal-header-inner">
        <router-link :to="authStore.isAuthenticated ? '/' : '/login'" class="logo-link">
          <img src="@/assets/logo.png" alt="GoSevia" height="36" />
        </router-link>
        <nav class="legal-nav">
          <router-link to="/terms" class="legal-link active">Terms of Service</router-link>
          <router-link to="/privacy" class="legal-link">Privacy Policy</router-link>
          <router-link to="/return-refund" class="legal-link">Return &amp; Refund</router-link>
          <router-link v-if="authStore.isAuthenticated" to="/" class="legal-link legal-cta">Dashboard</router-link>
          <router-link v-else to="/register" class="legal-link legal-cta">Sign Up Free</router-link>
        </nav>
      </div>
    </header>

    <main class="legal-content">
      <div class="legal-container">
        <h1>Terms of Service</h1>
        <p class="last-updated">Last updated: March 2026</p>
        <p class="intro">Please read these Terms carefully before using our Service. These Terms of Service ("Terms") govern your access to and use of the GoSevia platform ("GoSevia," "we," "our," or "us"). By accessing or using GoSevia, you agree to be bound by these Terms.</p>

        <section>
          <h2>1. About GoSevia</h2>
          <p>GoSevia is a subscription-based business management software designed to help small and single-location businesses manage inventory, invoicing, clients, and reports.</p>
          <p>GoSevia is <strong>not</strong> a POS system, accounting software, tax filing service, or financial advisory service.</p>
          <p>GoSevia is a digital software service delivered online. No physical goods are shipped.</p>
        </section>

        <section>
          <h2>2. Eligibility</h2>
          <p>You must be at least 18 years old and capable of entering into a legally binding agreement under Philippine law to use GoSevia.</p>
        </section>

        <section>
          <h2>3. Account Registration</h2>
          <p>To access GoSevia, you must create an account and provide accurate, complete, and current information.</p>
          <p>You are responsible for:</p>
          <ul>
            <li>Maintaining the confidentiality of your login credentials</li>
            <li>All activities that occur under your account</li>
            <li>Ensuring authorized access only</li>
          </ul>
        </section>

        <section>
          <h2>4. Free Trial</h2>
          <p>GoSevia may offer a <strong>14-day free trial</strong>.</p>
          <ul>
            <li>No credit card is required during the trial period.</li>
            <li>At the end of the trial, continued access to the platform requires selecting and paying for a paid subscription plan.</li>
            <li>GoSevia reserves the right to modify or discontinue the trial offer at any time.</li>
          </ul>
        </section>

        <section>
          <h2>5. Subscriptions & Billing</h2>

          <h3>5.1 Recurring Subscription</h3>
          <p>All paid plans are <strong>monthly recurring subscriptions</strong> billed in advance. By subscribing to a paid plan, you authorize GoSevia (through its third-party payment provider) to charge your selected payment method on a recurring monthly basis.</p>
          <p>Subscriptions automatically renew each billing cycle unless cancelled before the next billing date.</p>

          <h3>5.2 Pricing & Taxes</h3>
          <ul>
            <li>All prices displayed are <strong>VAT-exclusive</strong> unless explicitly stated otherwise.</li>
            <li>Applicable VAT or other taxes may be added at checkout where required by law.</li>
          </ul>

          <h3>5.3 Payment Processing</h3>
          <ul>
            <li>Payments are securely processed through third-party payment providers.</li>
            <li>GoSevia <strong>does not store</strong> full credit card details.</li>
            <li>If payment is not successfully processed, GoSevia may suspend or restrict access to the platform until payment is resolved.</li>
          </ul>

          <h3>5.4 Cancellation</h3>
          <ul>
            <li>You may cancel your subscription at any time through your account dashboard.</li>
            <li>Cancellation will take effect at the end of the current billing period.</li>
            <li>You will continue to have access to the platform until the end of the paid billing cycle.</li>
          </ul>

          <h3 id="refund">5.5 Refund Policy</h3>
          <p>All subscription fees are <strong>non-refundable</strong>.</p>
          <p>No refunds or credits will be provided for:</p>
          <ul>
            <li>Partial billing periods</li>
            <li>Unused time</li>
            <li>Downgrades during a billing cycle</li>
          </ul>

          <h3>5.6 Billing Disputes & Chargebacks</h3>
          <ul>
            <li>If you believe a billing error has occurred, you agree to contact GoSevia support at <a href="mailto:support@gosevia.com">support@gosevia.com</a> before initiating a chargeback or dispute with your payment provider.</li>
            <li>We are committed to resolving billing concerns promptly and fairly.</li>
            <li>Unauthorized or fraudulent chargebacks may result in suspension or termination of your account.</li>
          </ul>
        </section>

        <section>
          <h2>6. Acceptable Use</h2>
          <p>You agree <strong>not</strong> to:</p>
          <ul>
            <li>Use GoSevia for unlawful or fraudulent activities</li>
            <li>Attempt to interfere with platform security or performance</li>
            <li>Access data that does not belong to you</li>
            <li>Reverse engineer or copy platform components</li>
          </ul>
          <p>We reserve the right to suspend or terminate accounts that violate these Terms.</p>
        </section>

        <section>
          <h2>7. Data Accuracy & Responsibility</h2>
          <p>GoSevia provides tools to manage business data but <strong>does not guarantee</strong> the accuracy, completeness, or reliability of user-entered information.</p>
          <p>You remain solely responsible for:</p>
          <ul>
            <li>Verifying financial data</li>
            <li>Tax compliance</li>
            <li>Legal compliance</li>
            <li>Business reporting accuracy</li>
          </ul>
        </section>

        <section>
          <h2>8. Intellectual Property</h2>
          <p>All content, software, branding, trademarks, and technology associated with GoSevia remain the <strong>exclusive property of GoSevia</strong>.</p>
          <p>Users are granted a limited, non-transferable, non-exclusive license to use the platform for internal business purposes only.</p>
        </section>

        <section>
          <h2>9. Service Availability</h2>
          <p>We strive to maintain reliable access but <strong>do not guarantee</strong> uninterrupted service. Scheduled maintenance, updates, or unforeseen technical issues may result in temporary downtime.</p>
        </section>

        <section>
          <h2>10. Account Termination</h2>
          <ul>
            <li>You may terminate your account by cancelling your subscription.</li>
            <li>We may suspend or terminate access if:
              <ul>
                <li>These Terms are violated</li>
                <li>Fraudulent activity is suspected</li>
                <li>Abuse of the platform occurs</li>
              </ul>
            </li>
          </ul>
        </section>

        <section>
          <h2>11. Limitation of Liability</h2>
          <p>To the fullest extent permitted by law, GoSevia shall <strong>not</strong> be liable for indirect, incidental, consequential, special, or punitive damages arising from your use of the platform.</p>
          <p>Our total liability shall not exceed the amount paid by you in the <strong>preceding 3 months</strong>.</p>
        </section>

        <section>
          <h2>12. Governing Law</h2>
          <p>These Terms are governed by the laws of the <strong>Republic of the Philippines</strong>.</p>
        </section>

        <section>
          <h2>13. Contact Information</h2>
          <p>For questions regarding these Terms:</p>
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
import { useRoute } from 'vue-router'
import { useAuthStore } from '../stores/auth.js'

const route = useRoute()
const authStore = useAuthStore()

onMounted(() => {
  if (route.hash) {
    const el = document.querySelector(route.hash)
    if (el) el.scrollIntoView({ behavior: 'smooth' })
  } else {
    window.scrollTo(0, 0)
  }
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

/* ── Header ── */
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

/* ── Content ── */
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
section {
  margin-bottom: 28px;
}
h2 {
  font-size: 17px;
  font-weight: 700;
  color: #1a1a2e;
  margin: 0 0 10px;
}
h3 {
  font-size: 14.5px;
  font-weight: 600;
  color: #374151;
  margin: 18px 0 8px;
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
a {
  color: #e8674a;
  text-decoration: none;
}
a:hover { text-decoration: underline; }
.contact-block {
  background: #f9fafb;
  border: 1px solid #e5e7eb;
  border-radius: 8px;
  padding: 16px 20px;
  margin-top: 8px;
}
.contact-block p { margin-bottom: 4px; }

/* ── Footer ── */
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

/* ── Responsive ── */
@media (max-width: 700px) {
  .legal-container { padding: 32px 24px; }
  h1 { font-size: 24px; }
  .legal-header-inner { flex-wrap: wrap; gap: 12px; }
  .legal-nav { gap: 12px; }
  .legal-footer-inner { flex-direction: column; gap: 10px; text-align: center; }
}
</style>
