# GoSevia — Changelog (March 2–6, 2026)

All changes across 4 days of development, from commit `7ed0c4c` through `18f51ae`.
Branch: `fix/business-type-trial-funnel-cleanup` (ahead of `main` by 2 commits).

---

## Day 1 — March 2 (Sun)

### Subscription & Payment Security (`7ed0c4c`)
- Completed subscription status handling across all states (trial, active, past_due, expired, cancelled)
- Fixed payment flow security — webhook verification, checkout session cleanup
- Added `CheckSubscription` middleware hardening for edge cases

---

## Day 2 — March 3 (Mon)

### UI Redesign (`810924c`)
- Redesigned Login, Register, ForgotPassword, ResetPassword pages
- New left-panel layout with mockup image and orange glow accent

### Registration & Dashboard (`ab731f7`)
- Simplified registration flow
- Added dashboard seed routes for demo data

### Dashboard API (`337269c`)
- Added `getDashboardSummary` API endpoint
- Invoice parameter support for dashboard queries

### SettingsSidebar Component (`eed0c5a`)
- Extracted `SettingsSidebar.vue` into a reusable component

### Composition API Migration (`1f7355e`)
- **Converted all 24 Vue files** from Options API to Composition API (`<script setup>`)
- Affected every page and component in the frontend

---

## Day 3 — March 4 (Tue)

### Auth Pages Fix (`3d6d543`)
- Moved `@import` out of scoped style blocks in auth pages

### Staff Role Restrictions (`b24a765`, `3ea0dc4`)
- Added staff role restrictions to settings pages
- UI polish across all app pages for role-based visibility

### Login UI (`84e3e69`)
- Updated login left panel with mockup image and orange glow

### Test Suite (`0915ada`)
- Added comprehensive test suite: **223 passing tests**
- Coverage: Auth (8 files), Clients, Inventory, Invoices, Notifications, Orgs, Reports, Settings, User Management

### "Keep Me Signed In" (`7b96228`)
- Implemented proper persistent auth with `localStorage` vs `sessionStorage`
- Validation fires on submit only (not on keystroke)

### Toast Notifications Fix (`a27dfb8`)
- Teleported toast notifications to `<body>` to escape scroll container stacking context

### Settings Fixes (`97c53ac`, `97416fd`)
- Fixed settings save bugs
- Verified invoice calculation accuracy
- Removed misleading `low_stock_threshold` from settings UI

### Settings Redesign & User Management (`a5b4cba`)
- Settings page redesign with sidebar navigation
- User management UI improvements
- Stock validation fixes

### Global Low Stock Threshold (`77c64f8`)
- Added global low stock threshold setting
- Settings profile redirect after org switch
- Safe inventory delete (blocks deletion if stock movements exist)

### Registration UX (`6775ff1`)
- Registration UX improvements
- Trial banner redesign
- Various bug fixes

---

## Day 4 — March 5 (Wed)

### Plan Feature Enforcement (`32ab14c`)
- Added `plan.gate` middleware for feature gating by plan tier
- Controller-level guards on bulk import, template editor, enhanced reports
- Invoice usage meta + limit banner (50/month on Basic)
- Fixed checkout overlay flashing
- Added missing subscription routes (`start-trial`, `verify-payment`)
- Added missing frontend API methods for subscription flow

### Migration Consolidation & Route Cleanup (`8ba9099`)
- **Consolidated 32 migration files → 17 clean `create_*` tables**
- Removed 15 incremental `add_*` / `enhance_*` migrations
- Merged all columns into base table definitions
- Full API routes cleanup:
  - Removed dev/test routes (`/test/*`, `switch-dev`, `simulate-*`)
  - Organized into clear sections (public, protected, webhook)
- Fixed forgot password flow:
  - Added email existence check before sending reset link
  - Added token expiration validation
- Added performance indexes on `org_id` foreign keys

### Production Build Fix (`52d6ea1`)
- Fixed stray comma in `api.js` `validateResetToken` that broke production build

### Business-Type Aware UI (`ea546e5`)
- **Inventory**: `unitOptions` computed filtered per business type (product → Piece/Box/Pack/etc., service → Hour/Session/Visit/etc.)
- **Inventory**: `labelMap` computed for dynamic labels ("Product"→"Service", "Stock"→"Capacity", etc.)
- **App.vue sidebar**: Dynamic menu labels per business type
- **Dashboard**: Dynamic section headers and labels
- **InvoiceDetail / NewInvoice**: Business-type-aware line item labels
- **Settings**: Dynamic terminology throughout

### CSV Import Template Fix (`ea546e5`)
- Updated `CsvImportService::getInventoryTemplate()` with business-type-aware sample data
- Added `normalizeUnit()` method mapping common variations (`pcs`→`Piece`, `hr`→`Hour`, etc.)
- Import controller accepts `?business_type=` query param for templates

### Trial Email Funnel System (`ea546e5`)
- Created **8-step drip email funnel** for trial users:
  1. Welcome (on registration)
  2. Day 2 — Quick setup guide
  3. Day 4 — Create first invoice
  4. Day 6 — Explore reports
  5. Day 9 — Invite your team (Growth)
  6. Day 12 — 2 days left reminder
  7. Day 14 — Trial expired
  8. Day 16 — Post-expiry follow-up
- Created `trial_funnel_emails` tracking table
- Created `TrialFunnelMail` Mailable with shared Blade layout + 8 individual templates
- Created `SendTrialFunnelEmails` artisan command with `--dry-run` support
- Created `TestTrialFunnelEmails` command for previewing emails
- Welcome email fires automatically on registration
- Registered in scheduler at 9:00 AM daily

### Scheduler Consolidation (`ea546e5`)
- Discovered 3 alert commands existed but weren't registered
- Consolidated **all 6 scheduled tasks** into `routes/console.php`
- Removed `withSchedule()` block from `bootstrap/app.php` (was duplicating entries)
- Set timezone to `Asia/Manila` globally
- Deleted redundant `CheckExpiredTrials.php` command
- Staggered execution times: midnight, 8am, 9am, 9:30am, 2pm

### PHP Code Cleanup (`ea546e5`)
- Removed emojis from all PHP files
- Trimmed verbose class-level doc blocks
- Removed redundant inline comments across controllers

---

## Day 5 — March 6 (Thu)

### Frontend Security Audit (`18f51ae`)
- **CRITICAL**: Removed `console.log('Attempting logout with token:', getAuthToken())` from `api.js` — was leaking auth tokens to browser console
- **HIGH**: Replaced hardcoded `switch(orgId)` with test company names in `Profile.vue` with dynamic API-based org loading
- **MEDIUM**: Removed 16 debug `console.log` statements across `organization.js`, `Settings.vue`, `Profile.vue`
- **LOW**: Removed dead `testConnection()` method from `api.js`

### Backend Security Audit (`18f51ae`)
- **CRITICAL**: Deleted 8 `debug_*.php` files from backend root that exposed full database data:
  - `debug_api_logic.php`, `debug_complete.php`, `debug_dashboard.php`, `debug_direct_api.php`, `debug_invoice_structure.php`, `debug_sales_api.php`, `debug_tables.php`, `debug_users.php`
- **HIGH**: Added rate limiting on all public auth routes (5/min) and sensitive routes (3/min)
- **MEDIUM**: Set Sanctum token expiration to 24 hours (was `null` / never expire)
- **MEDIUM**: Replaced all 19 instances of `$e->getMessage()` leaked to API responses with generic error messages + `Log::error()` server-side. Affected:
  - `AuthController`, `ImportController`, `InvoiceController`, `InventoryController`, `UsageController`, `ClientController`
- **MEDIUM**: Deleted `TestController` and its routes
- **MEDIUM**: Removed `simulatePayment()` + `simulateStatus()` from `SubscriptionController`
- **LOW**: Blocked SVG from `OrgController` logo upload mimes (XSS vector)
- Removed 3 dead dev-only methods from frontend `api.js` (`switchTierDev`, `simulatePayment`, `simulateSubscriptionStatus`)

### Rate Limiter Simplification (uncommitted)
- Replaced custom named `RateLimiter::for('auth')` and `RateLimiter::for('sensitive')` with Laravel's built-in `throttle:5,1` and `throttle:3,1` syntax
- Removed boilerplate from `AppServiceProvider` — same protection, zero custom code

### Documentation & Postman Update (uncommitted)
- **Deleted** `start-dev.bat` and `MACBOOK_SETUP.md` (not needed)
- **Rebuilt Postman collection** from scratch — 17 groups matching all 124 current routes:
  - Removed deleted routes: `/test/*`, `simulate-payment`, `simulate-status`, `switch-dev`
  - Added missing routes: password reset flow, subscription lifecycle, inventory operations, usage, invoice templates, CSV import, notifications, user management, organizations, webhook
- **Updated Postman environment** — added `reset_token`, `payment_external_id`, `xendit_webhook_token` variables; removed hardcoded test IDs
- **Updated root README.md**:
  - Removed `start-dev.bat` from project structure
  - Removed `MACBOOK_SETUP.md` from docs table
  - Updated subscription routes (removed simulate references)
  - Added Security section (rate limiting, token expiry, error handling, upload restrictions)
  - Added trial funnel command and schedule entry
  - Updated database schema to 18 tables
- **Updated backend README.md**:
  - Controllers: 18 → 17 (removed `TestController`)
  - Updated `PlanController` and `SubscriptionController` descriptions
  - Added Security section
  - Added `TrialFunnelMail` to mail templates (6 → 7)
  - Artisan commands: 5 → 7 (added trial funnel commands)
  - Added trial funnel to scheduled tasks table
  - Updated schedule location reference (`bootstrap/app.php` → `routes/console.php`)
  - Updated route count to 124
  - Updated database schema to 18 tables

---

## Summary

| Metric | Count |
|--------|-------|
| Commits | 22 |
| Files changed | ~90 |
| Lines added | ~19,000 |
| Lines removed | ~18,000 |
| Tests added | 223 |
| Debug files deleted | 8 |
| Security issues fixed | 12 |
| Vue files converted to Composition API | 24 |
| Migrations consolidated | 32 → 17 |
| Trial funnel emails created | 8 |
| Postman requests | 17 groups, all 124 routes |
