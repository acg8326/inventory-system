# GoSevia — Invoice & Inventory Management Platform

A multi-tenant SaaS for small businesses in the Philippines. Manage invoices, inventory, clients, and reports — all behind a subscription paywall powered by **HitPay**.

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| **Backend** | PHP 8.2 · Laravel 12 · Sanctum 4 |
| **Frontend** | Vue 3 · Vue Router 4 · Pinia · Vite · Bootstrap 5 |
| **Database** | MySQL |
| **Payments** | HitPay (PH/SEA — Cards, GCash, QR methods) |
| **PDF** | DomPDF |
| **Email** | ZeptoMail |

---

## Project Structure

```
gosevia/
├── backend/           Laravel 12 API (PHP 8.2)
├── frontend/          Vue 3 SPA (Vite + Bootstrap 5)
├── docs/              Documentation (billing, alerts, QA, etc.)
├── frontend-forms/    Static HTML mockups (reference)
└── logo/              Brand assets
```

---

## Features

### Core Modules
- **Multi-tenant orgs** — each org has its own users, inventory, clients, invoices, settings
- **Role-based access** — Admin & Staff roles with permission controls
- **Invoicing** — create, edit, finalize, send via email, download/preview PDF, mark paid, overdue detection
- **Invoice Lines** — line items with catalog price, final price, discounts (amount/percent), tax rates
- **Invoice Templates** — customizable Template A/B with preview, activate, reset (Growth tier)
- **Inventory** — SKU tracking, categories, units, stock movements, low-stock thresholds, audit trail
- **Stock Management** — adjust stock, reconcile, integrity reports, auto-deduction on finalize
- **Clients** — client records, balance tracking, invoice history, usage-based billing
- **Service Usage** — usage logging per client/product, statistics, client summaries
- **Dashboard** — revenue overview, recent activity, quick stats, summary view
- **Reports** — 8 report types: sales summary, revenue summary, inventory status, top products, top clients, top sales, customer insights, low stock alerts
- **CSV Import** — bulk import with field mapping for inventory, clients, invoices + downloadable templates
- **User Management** — invite users, assign roles, resend invites (Growth: up to 5 users)
- **Organization Settings** — business type, pricing mode (fixed/flex), tax rate, inventory mode (invoice/usage), stock deduction timing

### Notifications & Alerts
- **In-app notifications** — bell icon with unread count, mark read/all read
- **Low stock alerts** — real-time (on stock change) + daily scheduled scan, 1hr cooldown
- **Invoice overdue alerts** — real-time (on finalize past-due) + daily scheduled scan, 24hr cooldown
- **Due date reminders** — email reminders 3 days and 1 day before due date
- **Trial expiry reminders** — email at 3 days and 1 day before trial ends

### Subscription & Billing
- **14-day free trial** with Growth features for new accounts
- **Two paid plans**: Basic (₱2,499/mo) and Growth (₱3,999/mo)
- **HitPay integration** — hosted checkout, verify-payment fallback, webhook confirmation
- **Plan gating** — features locked by plan tier (template editor, bulk import, enhanced reports, etc.)
- **Subscription lifecycle** — trial → active → past_due → expired/cancelled

See [docs/SUBSCRIPTION_BILLING.md](docs/SUBSCRIPTION_BILLING.md) for full payment flow and setup.
See [backend/docs/HITPAY_WEBHOOK_GUIDE.md](backend/docs/HITPAY_WEBHOOK_GUIDE.md) for webhook retries, verification, and audit logging.

---

## Plans

| Feature | Basic (₱2,499/mo) | Growth (₱3,999/mo) |
|---|---|---|
| **Users** | 1 | Up to 5 (Admin/Staff) |
| **Invoices** | 50/month | Unlimited |
| **Inventory** | ✅ Custom thresholds | ✅ Custom thresholds |
| **Client management** | ✅ | ✅ |
| **Dashboard** | ✅ | ✅ |
| **Email alerts** | Low stock + invoice status | + Due date reminders |
| **Reports** | 3 standard | 8 enhanced + CSV export |
| **Template editor** | ❌ | ✅ Template A/B |
| **Manual price & discounts** | ❌ | ✅ |
| **Bulk import / CSV** | ❌ | ✅ |
| **Priority support** | ❌ | ✅ |

---

## Quick Start

### Prerequisites

- PHP 8.2+, Composer
- Node.js 18+, npm
- MySQL 8

### 1. Clone & install

```bash
git clone <repo-url> gosevia && cd gosevia

# Backend
cd backend
composer install
cp .env.example .env
php artisan key:generate

# Frontend
cd ../frontend
npm install
```

### 2. Configure `.env`

```env
# Database
DB_DATABASE=gosevia-local
DB_USERNAME=root
DB_PASSWORD=

# URLs
APP_URL=http://localhost:8000
FRONTEND_URL=http://localhost:5173

# HitPay
HITPAY_API_KEY=
HITPAY_SALT=
HITPAY_API_URL=https://api.sandbox.hit-pay.com
HITPAY_CURRENCY=PHP
HITPAY_PAYMENT_METHODS=
HITPAY_SUCCESS_URL=http://localhost:5173/settings?payment=success
HITPAY_FAILURE_URL=http://localhost:5173/settings?payment=failed

# Plan pricing (in cents)
BASIC_PLAN_PRICE=249900
GROWTH_PLAN_PRICE=399900

# Mail (ZeptoMail)
MAIL_MAILER=smtp
ZEPTOMAIL_HOST=smtp.zeptomail.com
ZEPTOMAIL_TOKEN=
```

### 3. Database

```bash
cd backend
php artisan migrate --seed
```

The seeder creates demo organizations across all subscription states.

### 4. Run

```bash
# Terminal 1 — Backend
cd backend && php artisan serve

# Terminal 2 — Frontend
cd frontend && npm run dev
```

| Service | URL |
|---------|-----|
| Frontend | http://localhost:5173 |
| Backend API | http://localhost:8000 |

---

## API Overview (133 routes)

All protected routes require `Authorization: Bearer <token>` via Sanctum.

| Group | Key Endpoints |
|-------|---------------|
| **Auth** | `POST /login`, `POST /register`, `POST /logout`, `GET /user`, `PUT /profile`, `PUT /change-password` |
| **Password Reset** | `POST /forgot-password`, `POST /reset-password` |
| **Dashboard** | `GET /dashboard-stats`, `GET /dashboard-summary` |
| **Inventory** | CRUD + `/low-stock`, `/audit`, `/adjust-stock`, `/reconcile`, `/movements`, `/usage-summary`, `/integrity-report` |
| **Clients** | CRUD + `/invoices`, `/balance`, `/usage`, `/usage-history` |
| **Invoices** | CRUD + `/finalize`, `/mark-paid`, `/pdf`, `/pdf/preview`, `/email`, `/email/preview`, `/stats/overdue`, `/stats/revenue` |
| **Invoice Lines** | CRUD under `/invoices/{id}/lines` |
| **Invoice Templates** | List, show, update, activate, preview, reset |
| **Usage** | CRUD + `/client-summary`, `/statistics`, `/validate` |
| **Reports** | `/sales-summary`, `/revenue-summary`, `/inventory-status`, `/top-products`, `/top-clients`, `/top-sales`, `/customers-insights`, `/low-stock-alert` |
| **Settings** | Get/update + `/features`, `/inventory-mode`, `/reset`, `/validate` |
| **Plans** | List, current, comparison, check-feature, reports, upgrade |
| **Subscription** | `/status`, `/checkout`, `/cancel`, `/start-trial`, `/verify-payment`, `/webhook` |
| **Notifications** | List, `/unread-count`, `/{id}/read`, `/read-all` |
| **Import** | `/preview`, `/detect-mapping`, `/fields/{type}`, `/mapped/{type}`, `/clients`, `/inventory`, `/invoices`, templates |
| **Users** | CRUD + `/roles`, `/{id}/resend-invite` |
| **Orgs** | CRUD + `/update`, `/{id}/settings` |

---

## Artisan Commands

| Command | Description |
|---------|-------------|
| `subscription:check-expired` | Expire trials, flag past-due subscriptions, clean stale checkouts, send trial reminders |
| `alerts:due-date` | Send due date reminder emails (supports `--days=N`, `--include-overdue`) |
| `alerts:low-stock` | Send low stock alert emails to orgs with feature enabled |
| `alerts:overdue-invoices` | Detect overdue invoices, update status, notify admins |
| `plan:sync-features` | Sync org feature flags with plan config |
| `trial:send-funnel-emails` | Send 8-step trial email funnel (welcome through post-expiry) |

All commands support `--dry-run` and `--org=ID` for safe testing.

---

## Security

| Measure | Detail |
|---------|--------|
| **Rate Limiting** | Auth routes: 5 req/min per IP. Sensitive routes (check-email, check-org): 3 req/min per IP |
| **Token Expiration** | Sanctum tokens expire after 24 hours |
| **Error Handling** | Internal errors return generic messages; details logged server-side only |
| **File Uploads** | SVG blocked from logo uploads to prevent XSS |
| **No Debug Endpoints** | All test/debug routes and files removed |

---

## Scheduled Tasks (Cron Jobs)

Production crontab:

```bash
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

| # | Command | Schedule | What It Does |
|---|---------|----------|--------------|
| 1 | `subscription:check-expired` | Daily at **midnight** | Expire trials, flag past-due, clean stale checkouts, send trial expiry reminders |
| 2 | `alerts:due-date --days=3 --include-overdue` | Daily at **8:00 AM** | Email reminders for invoices due in 3 days + all overdue |
| 3 | `alerts:low-stock` | Daily at **9:00 AM** | Email low stock digest to orgs with alerts enabled |
| 4 | `alerts:overdue-invoices` | Daily at **9:30 AM** | Mark `final` invoices past due date as `overdue` + notify admins |
| 5 | `alerts:due-date --days=1` | Daily at **2:00 PM** | Email reminder for invoices due tomorrow |
| 6 | `trial:send-funnel-emails` | Daily at **9:00 AM** | 8-step drip email funnel for trial users |

---

## Backend Services

| Service | Purpose |
|---------|---------|
| `HitPayService` | Payment gateway — checkout creation, status verification, webhook verification |
| `PaymentAuditService` | Records checkout/verify/webhook audit events for payment investigations |
| `PlanService` | Plan tier lookups, feature gating |
| `InvoiceCalcService` | Invoice total calculation |
| `InvoicePdfService` | PDF generation (DomPDF) |
| `InvoiceEmailService` | Invoice delivery via email |
| `InvoiceStockHandler` | Auto stock deduction on finalize |
| `StockService` | Core stock operations + low stock alerts |
| `StockIntegrityService` | Audit & reconciliation |
| `CsvImportService` | Bulk CSV import with field mapping |
| `UsageStockHandler` | Usage-based stock deductions |

---

## Documentation

| File | Topic |
|------|-------|
| [docs/SUBSCRIPTION_BILLING.md](docs/SUBSCRIPTION_BILLING.md) | Plans, payment flow, HitPay setup, webhooks |
| [backend/docs/HITPAY_WEBHOOK_GUIDE.md](backend/docs/HITPAY_WEBHOOK_GUIDE.md) | HitPay webhook behavior, retries, troubleshooting, audit logs |
| [docs/ALERT_SYSTEM.md](docs/ALERT_SYSTEM.md) | Low stock + overdue alert architecture |
| [docs/14-day-trial.md](docs/14-day-trial.md) | Trial features, limits, expiry flow |
| [docs/QA_TEST_CASES.md](docs/QA_TEST_CASES.md) | Comprehensive QA test scenarios |
| [docs/CODE_AUDIT.md](docs/CODE_AUDIT.md) | Code audit findings |
| [docs/DARK_MODE_FIXES.md](docs/DARK_MODE_FIXES.md) | Dark mode UI fixes |

---

## Environment Variables

| Variable | Required | Notes |
|----------|:--------:|-------|
| `APP_KEY` | ✅ | `php artisan key:generate` |
| `DB_DATABASE` | ✅ | MySQL database name |
| `FRONTEND_URL` | ✅ | CORS + email links |
| `HITPAY_API_KEY` | ⬡ | Required for real checkout sessions |
| `HITPAY_SALT` | ⬡ | Required for webhook signature verification |
| `BASIC_PLAN_PRICE` | ✅ | Plan price in cents (`249900` = ₱2,499) |
| `GROWTH_PLAN_PRICE` | ✅ | Plan price in cents (`399900` = ₱3,999) |
| `ZEPTOMAIL_TOKEN` | ⬡ | For transactional emails |
| `MAIL_FROM_ADDRESS` | ✅ | Sender address for all emails |

---

## Database Schema (18 tables)

| Table | Purpose |
|-------|---------|
| `users` | User accounts (auth, roles) |
| `orgs` | Organizations (multi-tenant) |
| `org_settings` | Per-org feature flags & config |
| `clients` | Customer records |
| `inventory` | Products/services catalog |
| `inventory_movements` | Stock audit trail |
| `invoices` | Invoice headers |
| `invoice_lines` | Invoice line items |
| `invoice_audit` | Invoice change log |
| `invoice_email_log` | Sent email records |
| `invoice_templates` | Template customization |
| `payments` | HitPay payment records |
| `service_usage_log` | Usage-based deductions |
| `notifications` | In-app notifications |
| `personal_access_tokens` | Sanctum tokens |
| `password_resets` | Password reset tokens |
| `trial_funnel_emails` | Trial email funnel tracking |
| `failed_jobs` | Queue failed jobs |
