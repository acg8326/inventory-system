# GoSevia Backend — Laravel 12 API

The REST API powering GoSevia, built with Laravel 12 and Sanctum authentication.

---

## Stack

| | |
|---|---|
| **Framework** | Laravel 12 (PHP 8.2) |
| **Auth** | Laravel Sanctum 4 (token-based) |
| **Database** | MySQL |
| **Payments** | Xendit (PH) |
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

## Models

| Model | Purpose |
|-------|---------|
| `User` | Auth, roles (admin/staff), belongs to Org |
| `Org` | Multi-tenant org — plan, subscription status, trial/paid dates |
| `OrgSetting` | Per-org feature flags, pricing mode, tax rate, templates |
| `Client` | Customer records per org |
| `Inventory` | Products — SKU, category, qty, reorder level, thresholds |
| `InventoryMovement` | Stock audit trail (qty before/after, reason) |
| `Invoice` | Draft → Final → Paid/Overdue lifecycle |
| `InvoiceLine` | Line items with price, discount, tax |
| `InvoiceAudit` | Change log for invoice edits |
| `Payment` | Xendit payment records (status, type, method) |
| `ServiceUsageLog` | Usage-based inventory deductions |

---

## Services

| Service | Purpose |
|---------|---------|
| `XenditService` | Payment gateway integration |
| `PlanService` | Plan tier lookups, feature gating |
| `InvoiceCalcService` | Invoice total calculation |
| `InvoicePdfService` | PDF generation |
| `InvoiceEmailService` | Invoice email delivery |
| `InvoiceStockHandler` | Auto stock deduction on finalize |
| `StockService` | Core stock operations |
| `StockIntegrityService` | Audit & reconciliation |
| `CsvImportService` | Bulk import with field mapping |
| `UsageStockHandler` | Usage-based stock deductions |

---

## Middleware

| Middleware | Purpose |
|-----------|---------|
| `CheckSubscription` | Block expired/unpaid orgs |
| `LoadOrgSettings` | Load org settings into request |
| `ModuleGuards` | Enable/disable inventory & invoicing modules |
| `PlanGate` | Feature gating by plan tier |
| `PricingGuards` | Enforce pricing mode rules |

---

## Artisan Commands

```bash
php artisan subscription:check-expired   # Expire trials, flag past-due, send reminders
php artisan alerts:due-date              # Due date reminder emails
php artisan alerts:low-stock             # Low stock alert emails
php artisan alerts:overdue-invoices      # Detect overdue invoices, notify admins
php artisan plan:sync-features           # Sync org feature flags with plan config
```

---

## Key Config Files

| File | Purpose |
|------|---------|
| `config/plans.php` | Plan definitions — prices, limits, features, gates |
| `config/xendit.php` | Xendit API key, webhook token, payment methods, redirect URLs |
| `config/cors.php` | CORS settings for frontend |
| `config/sanctum.php` | Sanctum stateful domains |

---

## Testing

```bash
php artisan test
```
