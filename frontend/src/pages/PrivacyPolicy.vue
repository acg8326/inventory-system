<template>
  <div class="legal-page">
    <header class="legal-header">
      <div class="legal-header-inner">
        <router-link :to="authStore.isAuthenticated ? '/' : '/login'" class="logo-link">
          <img src="@/assets/logo.png" alt="GoSevia" height="36" />
        </router-link>
        <nav class="legal-nav">
          <router-link to="/terms" class="legal-link">Terms of Service</router-link>
          <router-link to="/privacy" class="legal-link active">Privacy Policy</router-link>
          <router-link to="/return-refund" class="legal-link">Return &amp; Refund</router-link>
          <router-link v-if="authStore.isAuthenticated" to="/" class="legal-link legal-cta">Dashboard</router-link>
          <router-link v-else to="/register" class="legal-link legal-cta">Sign Up Free</router-link>
        </nav>
      </div>
    </header>

    <main class="legal-content">
      <div class="legal-container">
        <h1>Privacy Policy</h1>
        <p class="last-updated">Last updated: March 2026</p>
        <p class="intro">This Privacy Policy explains how GoSevia collects, uses, and protects your personal information.</p>

        <section>
          <h2>1. Information We Collect</h2>
          <p>We may collect:</p>
          <ul>
            <li><strong>Account information</strong> — name, email, business name</li>
            <li><strong>Billing information</strong> — processed by third-party providers</li>
            <li><strong>Usage data</strong> — login activity, feature usage</li>
            <li><strong>Device and browser information</strong></li>
            <li><strong>Cookies and tracking data</strong></li>
          </ul>
        </section>

        <section>
          <h2>2. How We Use Information</h2>
          <p>We use collected information to:</p>
          <ul>
            <li>Provide and maintain the platform</li>
            <li>Process payments</li>
            <li>Improve functionality</li>
            <li>Communicate updates</li>
            <li>Comply with legal obligations</li>
          </ul>
        </section>

        <section>
          <h2>3. Payment Processing</h2>
          <p>Payments are processed by secure third-party providers. GoSevia <strong>does not store</strong> full credit card details.</p>
        </section>

        <section>
          <h2>4. Data Storage & Security</h2>
          <p>We implement reasonable technical and organizational safeguards to protect your data. However, no system can be guaranteed to be 100% secure.</p>
          <p>We comply with the <strong>Philippine Data Privacy Act of 2012</strong> and implement safeguards in accordance with applicable data protection regulations.</p>
        </section>

        <section>
          <h2>5. Data Retention</h2>
          <p>We retain user data only as long as necessary to:</p>
          <ul>
            <li>Provide the service</li>
            <li>Comply with legal obligations</li>
            <li>Resolve disputes</li>
            <li>Enforce agreements</li>
          </ul>
          <p>Upon account termination, data may be deleted after a reasonable retention period unless required by law.</p>
        </section>

        <section>
          <h2>6. User Rights</h2>
          <p>You may request:</p>
          <ul>
            <li><strong>Access</strong> to your personal data</li>
            <li><strong>Correction</strong> of inaccurate data</li>
            <li><strong>Deletion</strong> of personal data (subject to legal requirements)</li>
          </ul>
          <p>Requests may be submitted to <a href="mailto:support@gosevia.com">support@gosevia.com</a>.</p>
        </section>

        <section>
          <h2>7. Cookies</h2>
          <p>GoSevia uses cookies and similar technologies to:</p>
          <ul>
            <li>Improve user experience</li>
            <li>Analyze usage patterns</li>
            <li>Maintain login sessions</li>
          </ul>
          <p>You may disable cookies in your browser settings, but some features may not function properly.</p>
        </section>

        <section>
          <h2>8. Third-Party Services</h2>
          <p>We may use third-party providers for hosting, analytics, and payment processing. These providers are contractually obligated to protect your information.</p>
        </section>

        <section>
          <h2>9. Updates to This Policy</h2>
          <p>We may update this Privacy Policy periodically. Continued use of GoSevia constitutes acceptance of the updated policy.</p>
        </section>

        <section>
          <h2>10. Contact Information</h2>
          <p>For privacy-related concerns:</p>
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
