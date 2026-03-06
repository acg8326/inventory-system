# GoSevia Backend — Laravel 12 API

The REST API powering GoSevia, built with Laravel 12 and Sanctum authentication.

---

## Stack

| | |
|---|---|
| **Framework** | Laravel 12 (PHP 8.2) |
| **Auth** | Laravel Sanctum 4 (token-based) |
| **Database** | MySQL |
| **Payments** | Xendit (PH — GCash, GrabPay, Maya, Credit Card) |
| **PDF** | DomPDF |
| **Email** | ZeptoMail (SMTP) |
| **Queue** | Sync (default), database driver available |

---

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan serve
```

API runs at **http://localhost:8000**

---

## Models (11)

| Model | Table | Purpose |
|-------|-------|---------|
| `User` | `users` | Auth, roles (`admin`/`staff`), belongs to Org |
| `Org` | `orgs` | Multi-tenant org — plan, subscription status, trial/paid dates, logo, business info |
| `OrgSetting` | `org_settings` | Per-org feature flags, pricing mode, tax rate, inventory mode, template config |
| `Client` | `clients` | Customer records per org (name, email, phone, notes) |
| `Inventory` | `inventory` | Products/services — SKU, category, unit, qty, reorder level, low stock threshold |
| `InventoryMovement` | `inventory_movements` | Stock audit trail (qty before/after, reason, metadata, user) |
| `Invoice` | `invoices` | Lifecycle: `draft` → `final` → `paid`/`overdue`. Dates, terms, notes, invoice number |
| `InvoiceLine` | `invoice_lines` | Line items — catalog price, final price, discount (amount/percent), tax rate |
| `InvoiceAudit` | `invoice_audit` | Change log for invoice edits (field, old value, new value) |
| `Payment` | `payments` | Xendit payment records — status, type, method, period, checkout session |
| `ServiceUsageLog` | `service_usage_log` | Usage-based inventory deductions (client, product, quantity, date) |

---

## Controllers (17)

| Controller | Prefix | Purpose |
|------------|--------|---------|
| `AuthController` | `/api` | Login, register, logout, profile, password reset/change, dashboard stats/summary |
| `ClientController` | `/api/clients` | CRUD + balance, invoices, usage logging, usage history |
| `InventoryController` | `/api/inventory` | CRUD + low-stock, audit trail, stock adjust, reconcile, movements, usage summary, integrity report |
| `InvoiceController` | `/api/invoices` | CRUD + finalize, mark-paid, PDF download/preview, email send/preview, overdue stats, revenue |
| `InvoiceLineController` | `/api/invoices/{id}/lines` | CRUD for invoice line items |
| `InvoiceTemplateController` | `/api/invoice-templates` | List, show, update, activate, preview, reset templates |
| `ImportController` | `/api/import` | CSV import for clients/inventory/invoices + field mapping + templates |
| `NotificationController` | `/api/notifications` | List, unread count, mark read, mark all read |
| `OrgController` | `/api/orgs` | Org CRUD + update current org |
| `OrgSettingController` | `/api/orgs/{id}/settings` | Get/create/update org settings |
| `PlanController` | `/api/plans` | List plans, current plan, comparison, check feature |
| `ReportsController` | `/api/reports` | Sales summary, revenue, inventory status, top products, top clients, top sales, customer insights, low stock |
| `SettingsController` | `/api/settings` | Get/update settings, features, inventory mode |
| `SubscriptionController` | `/api/subscription` | Status, checkout, cancel, start trial, verify payment, webhook |
| `UsageController` | `/api/usage` | CRUD for usage records + client summary, statistics, validation |
| `UserController` | `/api/users` | User CRUD (admin only) + roles list, resend invite |

---

## Services (10)

| Service | Purpose |
|---------|---------|
| `XenditService` | Payment gateway — invoice creation, status check, webhook verification |
| `PlanService` | Plan tier lookups, feature gating, limit checks |
| `InvoiceCalcService` | Invoice total calculation (subtotal, discount, tax, grand total) |
| `InvoicePdfService` | PDF generation using DomPDF |
| `InvoiceEmailService` | Invoice delivery via email with PDF attachment |
| `InvoiceStockHandler` | Auto stock deduction when invoice is finalized |
| `StockService` | Core stock operations (deduct, adjust, restore) + low stock event dispatch |
| `StockIntegrityService` | Stock audit & reconciliation, integrity reports |
| `CsvImportService` | Bulk CSV import with field mapping for clients, inventory, invoices |
| `UsageStockHandler` | Usage-based stock deductions for service businesses |

---

## Middleware (5)

| Middleware | Alias | Purpose |
|-----------|-------|---------|
| `CheckSubscription` | `check.subscription` | Block expired/unpaid/cancelled orgs from app access |
| `LoadOrgSettings` | `load.org.settings` | Load org settings (feature flags, pricing mode) into request |
| `ModuleGuards` | `module.guards` | Enable/disable inventory & invoicing modules per org |
| `PlanGate` | `plan.gate` | Feature gating by plan tier (e.g., block bulk import on Basic) |
| `PricingGuards` | `pricing.guards` | Enforce pricing mode rules (fixed vs flex pricing) |

Configured in `bootstrap/app.php` (Laravel 12 style — no Kernel.php).

---

## Security

| Measure | Detail |
|---------|--------|
| **Rate Limiting** | Auth routes (`login`, `register`, `forgot-password`, `reset-password`): 5 req/min per IP. Sensitive routes (`check-email`, `check-org-name`): 3 req/min per IP |
| **Token Expiration** | Sanctum tokens expire after 24 hours (`config/sanctum.php`) |
| **Error Handling** | All catch blocks return generic error messages; raw exceptions are logged server-side via `Log::error()` |
| **File Uploads** | SVG blocked from logo uploads to prevent XSS |
| **No Debug Endpoints** | All test controllers, debug files, and simulation routes have been removed |
| **Webhook Verification** | Xendit webhook token verified on every callback |

---

## Events & Listeners

| Event | Listener | When |
|-------|----------|------|
| `LowStockDetected` | `SendLowStockNotification` | Stock drops at/below reorder level (1hr cooldown) |
| `InvoiceOverdueDetected` | `SendOverdueInvoiceNotification` | Invoice passes due date (24hr cooldown) |
| `PasswordResetRequested` | `SendPasswordResetEmail` | User requests password reset |

---

## Notifications (Database + Email)

| Notification | Channels | Trigger |
|-------------|----------|---------|
| `LowStockNotification` | Database + Email | Low stock detected |
| `OverdueInvoiceNotification` | Database + Email | Invoice becomes overdue |

---

## Mail Templates (7)

| Mailable | Purpose |
|----------|---------|
| `DueDateReminderMail` | Reminds clients about upcoming/overdue invoice due dates |
| `InvoiceStatusMail` | Notifies about invoice status changes |
| `LowStockAlertMail` | Daily low stock digest email to org admins |
| `PasswordResetMail` | Password reset link email |
| `PaymentConfirmationMail` | Payment receipt after successful Xendit payment |
| `TrialExpiringMail` | Trial expiry reminder (3 days & 1 day before) |
| `TrialFunnelMail` | 8-step drip email funnel for trial users (welcome through post-expiry) |

---

## Artisan Commands (7)

| Command | Signature | Description |
|---------|-----------|-------------|
| Check Expired Subscriptions | `subscription:check-expired` | Expire trials, flag past-due, clean stale checkouts, send trial reminders |
| Check Overdue Invoices | `alerts:overdue-invoices` | Detect overdue invoices, update status → `overdue`, notify admins |
| Send Low Stock Alerts | `alerts:low-stock` | Email low stock digest to orgs with email alerts enabled |
| Send Due Date Reminders | `alerts:due-date` | Email due date reminders to clients (upcoming + overdue) |
| Sync Plan Features | `plan:sync-features` | Sync org_settings feature flags with plan config |
| Send Trial Funnel Emails | `trial:send-funnel-emails` | 8-step drip email funnel for trial users |
| Test Trial Funnel Emails | `trial:test-funnel-emails` | Preview/send test funnel emails to a specific address |

All commands support `--dry-run` and `--org=ID` options for testing.

---

## Scheduled Tasks (Cron Jobs)

Defined in `routes/console.php` (timezone: `Asia/Manila`). Production crontab:

```bash
* * * * * cd /path-to-project/backend && php artisan schedule:run >> /dev/null 2>&1
```

| # | Command | Schedule | Log File |
|---|---------|----------|----------|
| 1 | `subscription:check-expired` | Daily at **midnight** | `storage/logs/subscription-checks.log` |
| 2 | `alerts:due-date --days=3 --include-overdue` | Daily at **8:00 AM** | `storage/logs/due-date-reminders.log` |
| 3 | `alerts:low-stock` | Daily at **9:00 AM** | `storage/logs/low-stock-alerts.log` |
| 4 | `alerts:overdue-invoices` | Daily at **9:30 AM** | `storage/logs/overdue-invoices.log` |
| 5 | `alerts:due-date --days=1` | Daily at **2:00 PM** | `storage/logs/due-date-reminders.log` |
| 6 | `trial:send-funnel-emails` | Daily at **9:00 AM** | `storage/logs/trial-funnel.log` |

### Manual Testing Commands

```bash
# Test subscription expiry (preview only)
php artisan subscription:check-expired --dry-run

# Test overdue invoice detection
php artisan alerts:overdue-invoices --dry-run
php artisan alerts:overdue-invoices --org=1 --dry-run

# Test low stock alerts
php artisan alerts:low-stock --dry-run
php artisan alerts:low-stock --org=1

# Test due date reminders
php artisan alerts:due-date --days=3 --include-overdue --dry-run
php artisan alerts:due-date --days=1 --dry-run

# Sync plan features after config changes
php artisan plan:sync-features --dry-run
php artisan plan:sync-features --org=1
```

---

## Key Config Files

| File | Purpose |
|------|---------|
| `config/plans.php` | Plan definitions — prices, limits, features, gates, hierarchy |
| `config/xendit.php` | Xendit API key, webhook token, payment methods, redirect URLs |
| `config/cors.php` | CORS settings for frontend |
| `config/sanctum.php` | Sanctum stateful domains |
| `config/dompdf.php` | PDF generation settings |
| `config/mail.php` | Mail driver config (ZeptoMail SMTP) |

---

## API Route Groups (124 routes)

All routes are in `routes/api.php`. Protected routes use Sanctum + middleware stack:

```
auth:sanctum → check.subscription → load.org.settings → module.guards
```

| Group | Key Endpoints |
|-------|---------------|
| **Auth** | `POST /login`, `POST /register`, `POST /logout`, `GET /user`, `PUT /profile`, `PUT /change-password` |
| **Password Reset** | `POST /forgot-password`, `POST /reset-password` |
| **Dashboard** | `GET /dashboard-stats`, `GET /dashboard-summary` |
| **Clients** | CRUD + `/balance`, `/invoices`, `/usage`, `/usage-history` |
| **Inventory** | CRUD + `/low-stock`, `/audit`, `/adjust-stock`, `/reconcile`, `/movements`, `/usage-summary`, `/integrity-report` |
| **Invoices** | CRUD + `/finalize`, `/mark-paid`, `/pdf`, `/pdf/preview`, `/email`, `/email/preview`, `/stats/overdue`, `/stats/revenue` |
| **Invoice Lines** | CRUD under `/invoices/{id}/lines` |
| **Invoice Templates** | List, show, update, activate, preview, reset |
| **Usage** | CRUD + `/client-summary`, `/statistics`, `/validate` |
| **Reports** | `/sales-summary`, `/revenue-summary`, `/inventory-status`, `/top-products`, `/top-clients`, `/top-sales`, `/customers-insights`, `/low-stock-alert` |
| **Settings** | Get/update + `/features`, `/inventory-mode`, `/reset`, `/validate` |
| **Plans** | List, current, comparison, check-feature |
| **Subscription** | `/status`, `/checkout`, `/cancel`, `/start-trial`, `/verify-payment`, `/webhook` |
| **Notifications** | List, `/unread-count`, `/{id}/read`, `/read-all` |
| **Import** | `/preview`, `/detect-mapping`, `/fields/{type}`, `/mapped/{type}`, templates |
| **Users** | CRUD + `/roles`, `/{id}/resend-invite` |
| **Orgs** | CRUD + `/update`, `/{id}/settings` |

---

## Database Schema (18 tables)

`users`, `orgs`, `org_settings`, `clients`, `inventory`, `inventory_movements`, `invoices`, `invoice_lines`, `invoice_audit`, `invoice_email_log`, `invoice_templates`, `payments`, `service_usage_log`, `notifications`, `trial_funnel_emails`, `personal_access_tokens`, `password_resets`, `failed_jobs`

---

## Testing

```bash
# Run all tests
php artisan test --compact

# Run a specific test file
php artisan test --compact tests/Feature/ExampleTest.php

# Run a specific test method
php artisan test --compact --filter=testName
```
