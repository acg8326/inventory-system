{\rtf1\ansi\ansicpg1252\cocoartf2822
\cocoatextscaling0\cocoaplatform0{\fonttbl\f0\fswiss\fcharset0 Helvetica;}
{\colortbl;\red255\green255\blue255;}
{\*\expandedcolortbl;;}
\margl1440\margr1440\vieww11520\viewh8400\viewkind0
\pard\tx720\tx1440\tx2160\tx2880\tx3600\tx4320\tx5040\tx5760\tx6480\tx7200\tx7920\tx8640\pardirnatural\partightenfactor0

\f0\fs24 \cf0 ## \uc0\u55357 \u56517  Timeline & Checklist \'97 GoSevia MVP (Sep 2025 \'96 Jan 2026)\
> Target: Fully functional MVP by **mid-January 2026** ready for pilot \uc0\u8594  live use.\
\
---\
\
### \uc0\u9989  September 2025 \'97 Foundation Done\
**Completed**\
- \uc0\u10004 \u65039  Brand locked (palette, fonts, tone, tagline shortlist)\
- \uc0\u10004 \u65039  Domain (gosevia.com) + Google Workspace set up  \
- \uc0\u10004 \u65039  GitHub initialized + backend/frontend repos configured  \
- \uc0\u10004 \u65039  Developer contract signed (NDA + Agreement)\
- \uc0\u10004 \u65039  Backend + frontend folder structure created (Laravel + Vue)\
- \uc0\u10004 \u65039  MVP feature list + database schema finalized  \
- \uc0\u10004 \u65039  Dev Requirements Log compiled (modules toggles, fixed/flex invoices, exports, dashboard, alerts)\
- \uc0\u10004 \u65039  Local dev setup tested successfully (Laravel serve + Vite dev)\
\
**Still to finalize**\
- \uc0\u9744  Trademark filing (IPOPHL \'97 \'93GoSevia\'94 name + class list)  \
- \uc0\u9744  Brand Guidelines PDF (palette, tone, logo lock-up)\
- \uc0\u9744  Allocate October dev funds \u8369 30\'9645k + \u8369 7k/mo ad reserve  \
\
---\
\
### \uc0\u55357 \u57056 \u65039  October 2025 \'97 Backend & Staging Setup\
**Backend**\
- \uc0\u9744  Provision **Railway Staging** project (PHP service + Managed Postgres)\
- \uc0\u9744  Create `.env` & connect staging DB  \
- \uc0\u9744  Implement **invoice calc service** (fixed/flex, discount cap, tax)\
- \uc0\u9744  Core APIs live: `/inventory`, `/clients`, `/invoices`, `/reports`, `/settings`\
- \uc0\u9744  Add authentication (Laravel Sanctum): admin/staff roles\
- \uc0\u9744  Smoke test each endpoint with sample data  \
\
**Frontend**\
- \uc0\u9744  Navbar + routes (Dashboard, Inventory, Clients, Invoices, Reports, Settings)\
- \uc0\u9744  Implement **Settings page** \u8594  toggles & pricing mode  \
- \uc0\u9744  **Invoice Editor** \u8594  Fixed vs Flex modes + preview before export  \
- \uc0\u9744  Dashboard snapshot: Low stock / Overdue invoices / Top sellers\
- \uc0\u9744  Connect `.env` (VITE_API_BASE_URL) to backend  \
- \uc0\u9744  Initial Tailwind + Montserrat/Inter integration  \
\
**QA & Ops**\
- \uc0\u9744  Env vars added to Railway  \
- \uc0\u9744  Seed sample org data  \
- \uc0\u9744  Weekly check-in w/ dev (review staging build + logs)\
\
---\
\
### \uc0\u55358 \u56810  November 2025 \'97 Reports & Pilot Testing\
**Pilot (Kaya Kliniq)**\
- \uc0\u9744  Create \'93Service\'94 org preset (optional invoice module toggle)\
- \uc0\u9744  Import test inventory + simulate usage  \
- \uc0\u9744  Walkthrough: inventory logging \u8594  invoice \u8594  report  \
\
**Reports**\
- \uc0\u9744  Build Sales Summary chart (daily, monthly)  \
- \uc0\u9744  Build Inventory Status + reorder list  \
- \uc0\u9744  Build Top Sellers section  \
- \uc0\u9744  Enable CSV export for all tables  \
\
**Alerts & Feedback**\
- \uc0\u9744  Low Stock email alert  \
- \uc0\u9744  Overdue Invoice email alert  \
- \uc0\u9744  Collect pilot feedback (UX issues, missing fields)\
- \uc0\u9744  Adjust invoice editor (labels, validation, help text)\
\
---\
\
### \uc0\u55356 \u57256  December 2025 \'97 Polish, Billing, & Marketing Prep\
**Product Polish**\
- \uc0\u9744  Finalize invoice **PDF template**  \
- \uc0\u9744  Refine Reports UI (charts, labels, export buttons)  \
- \uc0\u9744  Add CSV exports for Invoices, Clients, Reports  \
- \uc0\u9744  Implement **subscription logic** (plan tiers)  \
\
**Billing Integration**\
- \uc0\u9744  Integrate **Stripe or PayMongo** (Basic/Growth/Business plans)  \
- \uc0\u9744  Add webhook listeners (activate / cancel / renew)  \
- \uc0\u9744  Update Settings screen to show plan tier  \
\
**Marketing Prep**\
- \uc0\u9744  Landing page copy (insights angle: \'93Know what sells before it does\'94)  \
- \uc0\u9744  Demo video script & storyboard  \
- \uc0\u9744  Design NFC/QR business card linking to landing page  \
- \uc0\u9744  Prepare Canva social templates for January launch  \
- \uc0\u9744  File GoSevia trademark (IPOPHL) & retain confirmation receipt  \
\
---\
\
### \uc0\u55357 \u56960  January 2026 \'97 Launch Readiness & QA\
**Final Engineering**\
- \uc0\u9744  Deploy production environment (Railway \u8594  DigitalOcean/Lightsail)  \
- \uc0\u9744  Apply rate limiting + backups + SSL + error logging  \
- \uc0\u9744  Lock PDF & email templates  \
- \uc0\u9744  Final QA on Reports, Exports, Alerts  \
- \uc0\u9744  MVP freeze (no new features) by **Jan 15**  \
\
**Launch Kit**\
- \uc0\u9744  Finalize demo video & upload (YouTube + site embed)  \
- \uc0\u9744  Launch site live (gosevia.com)  \
- \uc0\u9744  Push ad campaigns (\u8369 7k reserve)  \
- \uc0\u9744  Create early-access waitlist (20 pilot users)  \
\
**Handoff & Ops**\
- \uc0\u9744  Verify collaborator access on GitHub + Railway  \
- \uc0\u9744  Back up production DB snapshot  \
- \uc0\u9744  Prepare v1.1 \'93post-launch\'94 roadmap  \
\
---\
\
## \uc0\u55358 \u56813  Feature Roadmap (Aligned to Mid-Jan 2026 Launch)\
\
| Module | MVP Scope | Status |\
|--------|------------|---------|\
| **Inventory** | CRUD items, reorder threshold, low-stock alerts | \uc0\u55357 \u56580  Dev (Oct) |\
| **Clients** | CRUD, link to invoices, CSV export | \uc0\u55357 \u56580  Dev (Oct) |\
| **Invoices** | Fixed/Flex pricing, PDF, tax, discount cap, CSV | \uc0\u55357 \u56580  Dev (Oct\'96Nov) |\
| **Reports** | Sales Summary, Inventory Status, Top Sellers (charts) | \uc0\u55357 \u56580  Dev (Nov) |\
| **Settings** | Business info, module toggles, pricing mode, plan | \uc0\u55357 \u56580  Dev (Nov) |\
| **Alerts** | Email: low stock + overdue invoices (SendGrid SMTP) | \uc0\u55357 \u56580  Dec |\
| **Billing** | Stripe/PayMongo checkout, plan logic, webhook sync | \uc0\u55357 \u56580  Dec |\
| **Dashboard** | 3 KPIs: Low stock, Overdue invoices, Top sellers | \uc0\u55357 \u56580  Oct\'96Dec |\
| **Auth/Roles** | Admin + Staff (Laravel Sanctum) | \uc0\u9989  Done |\
| **Exports** | CSV for all tables; PDF for Invoices | \uc0\u55357 \u56580  Nov\'96Dec |\
| **Marketing Launch** | Demo video, landing page, QR/NFC assets | \uc0\u55357 \u56580  Dec\'96Jan |\
\
---\
\
## \uc0\u9989  Definition of \'93MVP Complete\'94 (mid-Jan 2026)\
\
By **January 15**, GoSevia must be:\
- Fully functional on production hosting  \
- Handles invoices, clients, and stock end-to-end  \
- Generates reports + exports + alerts  \
- User roles + billing + settings toggles active  \
- Tested and verified by pilot client  \
- Marketing kit, demo video, and launch site live  \
\
---\
\
## \uc0\u9889  Post-Launch (February onward)\
- Insights dashboard (basic MoM sales analytics)  \
- Auto-email monthly summaries  \
- PDF themes (custom logo + layout builder)  \
- AI product insights (based on sales history)  \
\
---\
\
\'a9 2025 GoSevia  \
Founder: **Angela Zarah Ramos**  \
}