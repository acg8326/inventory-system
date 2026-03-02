# GoSevia — Invoice & Inventory Management Platform

A multi-tenant SaaS for small businesses in the Philippines. Manage invoices, inventory, clients, and reports — all behind a subscription paywall powered by **Xendit**.

---

## Tech Stack

| Layer | Technology |
|-------|-----------|
| **Backend** | PHP 8.2 · Laravel 12 · Sanctum 4 |
| **Frontend** | Vue 3 · Vue Router 4 · Pinia · Vite 7 · Bootstrap 5 |
| **Database** | MySQL |
| **Payments** | Xendit (PH — GCash, GrabPay, Maya, Credit Card) |
| **PDF** | DomPDF |
| **Email** | ZeptoMail |

---

## Project Structure

```
gosevia/
├── backend/           Laravel 12 API
├── frontend/          Vue 3 SPA (Vite)
├── docs/              Documentation (billing, QA, etc.)
├── frontend-forms/    Static HTML mockups (reference)
├── logo/              Brand assets
└── start-dev.bat      Windows dev launcher
```

---

## Features

### Core
- **Multi-tenant orgs** — each org has its own users, inventory, clients, invoices
- **Role-based access** — Admin & Staff roles
- **Invoicing** — create, edit, finalize, send via email, download PDF, mark paid
- **Inventory** — SKU tracking, stock movements, low-stock thresholds, audit trail
- **Clients** — client records, balance tracking, usage-based billing
- **Dashboard** — revenue overview, recent activity, quick stats
- **Reports** — sales summary, inventory status, top products, customer insights, CSV export
- **Template editor** — customizable invoice templates (A/B)
- **CSV import** — bulk import with field mapping for inventory, clients, invoices
- **In-app notifications** — low stock alerts, overdue invoice alerts
- **Email alerts** — low stock, invoice status, due date reminders, trial expiry

### Subscription & Billing
- **14-day free trial** (Growth features) for new accounts
- **Two paid plans**: Basic (₱2,499/mo) and Growth (₱3,999/mo)
- **Xendit integration** — hosted checkout, webhook confirmation, billing history
- **Plan gating** — features locked by plan tier (template editor, bulk import, enhanced reports, etc.)

See [docs/SUBSCRIPTION_BILLING.md](docs/SUBSCRIPTION_BILLING.md) for full plan comparison and payment flow.

---

## Plans

| | Basic (₱2,499/mo) | Growth (₱3,999/mo) |
|---|---|---|
| **Users** | 1 | Up to 5 |
| **Invoices** | 50/month | Unlimited |
| **Inventory** | ✅ Custom thresholds | ✅ Custom thresholds |
| **Client management** | ✅ | ✅ |
| **Dashboard** | ✅ | ✅ |
| **Reports** | 3 standard | 9 enhanced + CSV export |
| **Template editor** | ❌ | ✅ |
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

# Xendit (optional for local dev)
XENDIT_SECRET_KEY=
XENDIT_WEBHOOK_VERIFICATION_TOKEN=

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

The seeder creates 10 demo organizations across all subscription states.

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

## API Overview

All protected routes require `Authorization: Bearer <token>` via Sanctum.

| Group | Key Endpoints |
|-------|---------------|
| **Auth** | `POST /login`, `POST /register`, `POST /logout`, `GET /user` |
| **Subscription** | `/subscription/status`, `/subscription/checkout`, `/subscription/verify-payment` |
| **Inventory** | CRUD + `/low-stock`, `/audit`, `/adjust-stock`, `/movements` |
| **Clients** | CRUD + `/invoices`, `/balance`, `/usage` |
| **Invoices** | CRUD + `/finalize`, `/mark-paid`, `/pdf/download`, `/email/send` |
| **Reports** | `/sales-summary`, `/inventory-status`, `/revenue-summary`, `/top-sales`, etc. |
| **Settings** | Org settings, feature flags, inventory mode |
| **Import** | `/import/inventory`, `/import/clients`, `/import/invoices` with field mapping |
| **Notifications** | `/notifications`, `/notifications/unread-count`, `/notifications/mark-all-read` |
| **Webhook** | `POST /webhooks/xendit` (public, token-verified) |

---

## Artisan Commands

| Command | Description |
|---------|-------------|
| `subscription:check-expired` | Expire trials, flag past-due subscriptions, send reminders |
| `alerts:due-date` | Send due date reminder emails |
| `alerts:low-stock` | Send low stock alert emails |
| `alerts:overdue-invoices` | Detect overdue invoices, notify admins |
| `plan:sync-features` | Sync org feature flags with plan config |

Production crontab:

```bash
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

---

## Backend Services

| Service | Purpose |
|---------|---------|
| `XenditService` | Payment gateway — invoice creation, webhook verification |
| `PlanService` | Plan tier lookups, feature gating |
| `InvoiceCalcService` | Invoice total calculation |
| `InvoicePdfService` | PDF generation (DomPDF) |
| `InvoiceEmailService` | Invoice delivery via email |
| `InvoiceStockHandler` | Auto stock deduction on finalize |
| `StockService` | Core stock operations |
| `StockIntegrityService` | Audit & reconciliation |
| `CsvImportService` | Bulk CSV import with field mapping |
| `UsageStockHandler` | Usage-based stock deductions |

---

## Documentation

| File | Topic |
|------|-------|
| [docs/SUBSCRIPTION_BILLING.md](docs/SUBSCRIPTION_BILLING.md) | Plans, payment flow, API, webhooks, setup |
| [docs/ALERT_SYSTEM.md](docs/ALERT_SYSTEM.md) | Email alert system |
| [docs/QA_TEST_CASES.md](docs/QA_TEST_CASES.md) | QA test scenarios |
| [MACBOOK_SETUP.md](MACBOOK_SETUP.md) | macOS local dev setup |

---

## Environment Variables

| Variable | Required | Notes |
|----------|:--------:|-------|
| `APP_KEY` | ✅ | `php artisan key:generate` |
| `DB_DATABASE` | ✅ | MySQL database name |
| `FRONTEND_URL` | ✅ | CORS + email links |
| `XENDIT_SECRET_KEY` | ⬡ | Empty = simulate mode in dev |
| `XENDIT_WEBHOOK_VERIFICATION_TOKEN` | ⬡ | Empty = auto-pass in dev |
| `ZEPTOMAIL_TOKEN` | ⬡ | For transactional emails |
| `MAIL_FROM_ADDRESS` | ✅ | Sender address for all emails |
