# 💳 Subscription & Billing System

## Overview

GoSevia uses **Xendit** for payments. Users pick a plan, pay on Xendit's hosted page, and get activated — no credit card forms on our side.

---

## Plans

| | Basic (₱2,499/mo) | Growth (₱3,999/mo) |
|---|---|---|
| **Users** | 1 | Up to 5 (Admin & Staff) |
| **Invoices** | 50/month | Unlimited |
| **Inventory** | ✅ Custom low-stock thresholds | ✅ Custom low-stock thresholds |
| **Client management** | ✅ | ✅ |
| **Dashboard** | ✅ | ✅ |
| **Email alerts** | Low stock + invoice status | + Due date reminders |
| **Reports** | Standard (3 reports) | Enhanced (9 reports) + CSV export |
| **Template editor** | ❌ | ✅ Template A/B |
| **Manual price & discounts** | ❌ | ✅ |
| **Bulk import / CSV upload** | ❌ | ✅ |
| **Priority support** | ❌ | ✅ |

New accounts start with a **14-day free trial** (Growth features).

---

## How Payment Works

```
User clicks "Subscribe" on overlay or Settings page
    │
    ▼
Backend creates a Xendit Invoice (POST /v2/invoices)
    │
    ▼
User is redirected to Xendit hosted payment page
(Credit Card, GCash, GrabPay, Maya, etc.)
    │
    ▼
User pays → Xendit redirects back to /settings?payment=success
    │
    ├──► Frontend calls /verify-payment (primary confirmation)
    │    Backend checks invoice status via Xendit API → activates sub
    │
    └──► Xendit also sends webhook to /api/webhooks/xendit (backup)
         Backend receives callback → activates sub if not already done
```

**Two confirmation paths** ensure reliability:
1. **Frontend verify** — immediate, happens on redirect
2. **Webhook** — server-to-server backup, works even if user closes browser

---

## API Endpoints

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/api/subscription/status` | ✅ | Current status, plan, days remaining |
| POST | `/api/subscription/checkout` | ✅ | Create Xendit invoice → returns `checkout_url` |
| POST | `/api/subscription/verify-payment` | ✅ | Verify payment after redirect from Xendit |
| POST | `/api/subscription/start-trial` | ✅ | Switch pending org to 14-day trial |
| POST | `/api/subscription/cancel` | ✅ | Cancel subscription |
| POST | `/api/subscription/webhook` | ❌ | Xendit webhook callback (public) |

**Plan endpoints:**

| Method | Endpoint | Auth | Description |
|--------|----------|------|-------------|
| GET | `/api/plans` | ✅ | List all available plans |
| GET | `/api/plans/current` | ✅ | Current org's plan details |
| GET | `/api/plans/comparison` | ✅ | Side-by-side plan comparison |
| GET | `/api/plans/check-feature/{feature}` | ✅ | Check if feature is available on current plan |
| GET | `/api/plans/reports` | ✅ | Available reports for current plan |
| POST | `/api/plans/upgrade` | ✅ | Request plan upgrade |

---

## Subscription Statuses

| Status | Meaning | Can use app? |
|--------|---------|:---:|
| `trial` | Free 14-day trial | ✅ |
| `active` | Paid, `paid_until` in the future | ✅ |
| `pending` | Checkout created, waiting for payment | ❌ |
| `past_due` | `paid_until` passed, needs renewal | ❌ |
| `expired` | Trial ended, never subscribed | ❌ |
| `cancelled` | User cancelled (access until `paid_until`) | ✅* |

---

## Key Files

### Backend

| File | Purpose |
|------|---------|
| `config/xendit.php` | API key, webhook token, payment methods, redirect URLs |
| `config/plans.php` | Plan definitions — prices, limits, all features |
| `app/Services/XenditService.php` | Xendit API calls — create/get/expire invoice, verify webhook |
| `app/Http/Controllers/SubscriptionController.php` | Checkout, webhook, verify, cancel, billing history |
| `app/Models/Payment.php` | Payment records linked to org |
| `app/Models/Org.php` | `plan`, `subscription_status`, `trial_ends_at`, `paid_until` |
| `app/Console/Commands/CheckExpiredSubscriptions.php` | Daily cron — expire trials, flag past-due, send reminders |
| `app/Mail/PaymentConfirmationMail.php` | Receipt email after payment |
| `app/Mail/TrialExpiringMail.php` | Reminder 3 days & 1 day before trial ends |

### Frontend

| File | Purpose |
|------|---------|
| `src/pages/Settings.vue` | Billing tab — status, payment history, renew/cancel |
| `src/components/common/ExpiredTrialOverlay.vue` | Full-screen overlay with plan picker when expired |
| `src/components/common/TrialBanner.vue` | Top banner showing trial days remaining |
| `src/services/api.js` | `checkoutSubscription()`, `verifyPayment()`, `getBillingHistory()` |
| `src/stores/organization.js` | Subscription state in Pinia store |

---

## Database

### `payments` table

| Column | Type | Description |
|--------|------|-------------|
| `org_id` | FK → orgs | Which organization paid |
| `plan` | string | `basic` or `growth` |
| `amount` | decimal | Amount in pesos (e.g. 2499.00) |
| `months` | int | Months purchased |
| `status` | enum | `pending`, `paid`, `failed`, `expired`, `refunded` |
| `type` | enum | `new`, `renewal`, `upgrade` |
| `provider` | string | `xendit` (default) |
| `checkout_session_id` | string | Xendit invoice ID |
| `payment_method` | string | e.g. `GCASH`, `CREDIT_CARD` |
| `period_start` / `period_end` | date | Subscription period covered |
| `paid_at` | timestamp | When payment was confirmed |

### `orgs` table (subscription fields)

| Column | Description |
|--------|-------------|
| `plan` | `trial`, `basic`, `growth` |
| `subscription_status` | `trial`, `active`, `pending`, `past_due`, `expired`, `cancelled` |
| `trial_ends_at` | When the 14-day trial ends |
| `paid_until` | When the current paid period ends |

---

## Webhook Security

Xendit sends a POST to `/api/webhooks/xendit` when an invoice is paid or expires.

**How verification works:**
1. Xendit includes `x-callback-token` header in every webhook call
2. Our server compares it against `XENDIT_WEBHOOK_VERIFICATION_TOKEN` in `.env`
3. Match → process payment. No match → reject with 403.

**In local dev:** If the token is empty, verification auto-passes (so you can test without it).

**Events handled:**
- `PAID` / `SETTLED` → activate subscription, record payment, send receipt email
- `EXPIRED` → mark payment as expired

---

## Scheduled Command

```bash
php artisan subscription:check-expired
```

Defined in `routes/console.php`. Runs daily at midnight (Asia/Manila). Does 4 things:

1. **Expire trials** — `trial` → `expired` for orgs past `trial_ends_at`
2. **Flag past-due** — `active` → `past_due` for orgs past `paid_until`
3. **Clean stale checkouts** — expire pending payments older than 24 hours
4. **Send reminders** — email admins 3 days and 1 day before trial ends

Uses `withoutOverlapping()` and logs to `storage/logs/subscription-checks.log`.

---

## Setup

### 1. Get Xendit keys

Go to **https://dashboard.xendit.co** → Settings → Developers

| What | Where |
|------|-------|
| Secret Key | API Keys tab → copy secret key |
| Webhook Token | Webhooks tab → copy verification token |

### 2. Set `.env`

```env
XENDIT_SECRET_KEY=xnd_development_xxxxx
XENDIT_WEBHOOK_VERIFICATION_TOKEN=xxxxx
```

> **Test mode:** Key starts with `xnd_development_`
> **Production:** Key starts with `xnd_production_`
> Just swap the key — no code changes needed.

### 3. Set webhook URL (for production / ngrok)

In Xendit Dashboard → Settings → Webhooks, set the invoice callback URL:

```
https://your-domain.com/api/webhooks/xendit
```

Copy the **Verification Token** shown there into `XENDIT_WEBHOOK_VERIFICATION_TOKEN`.

> **Local dev note:** Xendit can't reach `localhost`. The `verifyPayment` endpoint handles confirmation instead. Webhooks are only needed for production.

### 4. Scheduler (production)

Add to crontab:

```bash
* * * * * cd /path/to/backend && php artisan schedule:run >> /dev/null 2>&1
```

### 5. Local dev (no Xendit keys)

Without keys, checkout returns "manual" mode with instructions. You can test the subscription flow by directly updating database values:

```bash
# In tinker, set an org to active with a paid_until date
php artisan tinker
>>> App\Models\Org::find(1)->update(['subscription_status' => 'active', 'plan' => 'growth', 'paid_until' => now()->addDays(30)]);

# Or set to expired
>>> App\Models\Org::find(1)->update(['subscription_status' => 'expired']);
```

> **Note:** The trial email funnel can be tested separately with `php artisan trial:test-funnel-emails --email=your@email.com --day=welcome`
