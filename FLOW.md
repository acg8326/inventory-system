## 📅 Timeline & Checklist — GoSevia MVP (Sep 2025 – Jan 2026)
> Target: Fully functional MVP by **mid-January 2026** ready for pilot → live use.

---

### ✅ September 2025 — Foundation Done
**Completed**
- ✔️ Brand locked (palette, fonts, tone, tagline shortlist)
- ✔️ Domain (gosevia.com) + Google Workspace set up  
- ✔️ GitHub initialized + backend/frontend repos configured  
- ✔️ Developer contract signed (NDA + Agreement)
- ✔️ Backend + frontend folder structure created (Laravel + Vue)
- ✔️ MVP feature list + database schema finalized  
- ✔️ Dev Requirements Log compiled (modules toggles, fixed/flex invoices, exports, dashboard, alerts)
- ✔️ Local dev setup tested successfully (Laravel serve + Vite dev)

**Still to finalize**
- ☐ Trademark filing (IPOPHL — “GoSevia” name + class list)  
- ☐ Brand Guidelines PDF (palette, tone, logo lock-up)
- ☐ Allocate October dev funds ₱30–45k + ₱7k/mo ad reserve  

---

### 🛠️ October 2025 — Backend & Staging Setup
**Backend**
- ☐ Provision **Railway Staging** project (PHP service + Managed Postgres)
- ☐ Create `.env` & connect staging DB  
- ☐ Implement **invoice calc service** (fixed/flex, discount cap, tax)
- ☐ Core APIs live: `/inventory`, `/clients`, `/invoices`, `/reports`, `/settings`
- ☐ Add authentication (Laravel Sanctum): admin/staff roles
- ☐ Smoke test each endpoint with sample data  

**Frontend**
- ☐ Navbar + routes (Dashboard, Inventory, Clients, Invoices, Reports, Settings)
- ☐ Implement **Settings page** → toggles & pricing mode  
- ☐ **Invoice Editor** → Fixed vs Flex modes + preview before export  
- ☐ Dashboard snapshot: Low stock / Overdue invoices / Top sellers
- ☐ Connect `.env` (VITE_API_BASE_URL) to backend  
- ☐ Initial Tailwind + Montserrat/Inter integration  

**QA & Ops**
- ☐ Env vars added to Railway  
- ☐ Seed sample org data  
- ☐ Weekly check-in w/ dev (review staging build + logs)

---

### 🧪 November 2025 — Reports & Pilot Testing
**Pilot (Kaya Kliniq)**
- ☐ Create “Service” org preset (optional invoice module toggle)
- ☐ Import test inventory + simulate usage  
- ☐ Walkthrough: inventory logging → invoice → report  

**Reports**
- ☐ Build Sales Summary chart (daily, monthly)  
- ☐ Build Inventory Status + reorder list  
- ☐ Build Top Sellers section  
- ☐ Enable CSV export for all tables  

**Alerts & Feedback**
- ☐ Low Stock email alert  
- ☐ Overdue Invoice email alert  
- ☐ Collect pilot feedback (UX issues, missing fields)
- ☐ Adjust invoice editor (labels, validation, help text)

---

### 🎨 December 2025 — Polish, Billing, & Marketing Prep
**Product Polish**
- ☐ Finalize invoice **PDF template**  
- ☐ Refine Reports UI (charts, labels, export buttons)  
- ☐ Add CSV exports for Invoices, Clients, Reports  
- ☐ Implement **subscription logic** (plan tiers)  

**Billing Integration**
- ☐ Integrate **Stripe or PayMongo** (Basic/Growth/Business plans)  
- ☐ Add webhook listeners (activate / cancel / renew)  
- ☐ Update Settings screen to show plan tier  

**Marketing Prep**
- ☐ Landing page copy (insights angle: “Know what sells before it does”)  
- ☐ Demo video script & storyboard  
- ☐ Design NFC/QR business card linking to landing page  
- ☐ Prepare Canva social templates for January launch  
- ☐ File GoSevia trademark (IPOPHL) & retain confirmation receipt  

---

### 🚀 January 2026 — Launch Readiness & QA
**Final Engineering**
- ☐ Deploy production environment (Railway → DigitalOcean/Lightsail)  
- ☐ Apply rate limiting + backups + SSL + error logging  
- ☐ Lock PDF & email templates  
- ☐ Final QA on Reports, Exports, Alerts  
- ☐ MVP freeze (no new features) by **Jan 15**  

**Launch Kit**
- ☐ Finalize demo video & upload (YouTube + site embed)  
- ☐ Launch site live (gosevia.com)  
- ☐ Push ad campaigns (₱7k reserve)  
- ☐ Create early-access waitlist (20 pilot users)  

**Handoff & Ops**
- ☐ Verify collaborator access on GitHub + Railway  
- ☐ Back up production DB snapshot  
- ☐ Prepare v1.1 “post-launch” roadmap  

---

## 🧭 Feature Roadmap (Aligned to Mid-Jan 2026 Launch)

| Module | MVP Scope | Status |
|--------|------------|---------|
| **Inventory** | CRUD items, reorder threshold, low-stock alerts | 🔄 Dev (Oct) |
| **Clients** | CRUD, link to invoices, CSV export | 🔄 Dev (Oct) |
| **Invoices** | Fixed/Flex pricing, PDF, tax, discount cap, CSV | 🔄 Dev (Oct–Nov) |
| **Reports** | Sales Summary, Inventory Status, Top Sellers (charts) | 🔄 Dev (Nov) |
| **Settings** | Business info, module toggles, pricing mode, plan | 🔄 Dev (Nov) |
| **Alerts** | Email: low stock + overdue invoices (SendGrid SMTP) | 🔄 Dec |
| **Billing** | Stripe/PayMongo checkout, plan logic, webhook sync | 🔄 Dec |
| **Dashboard** | 3 KPIs: Low stock, Overdue invoices, Top sellers | 🔄 Oct–Dec |
| **Auth/Roles** | Admin + Staff (Laravel Sanctum) | ✅ Done |
| **Exports** | CSV for all tables; PDF for Invoices | 🔄 Nov–Dec |
| **Marketing Launch** | Demo video, landing page, QR/NFC assets | 🔄 Dec–Jan |

---

## ✅ Definition of “MVP Complete” (mid-Jan 2026)

By **January 15**, GoSevia must be:
- Fully functional on production hosting  
- Handles invoices, clients, and stock end-to-end  
- Generates reports + exports + alerts  
- User roles + billing + settings toggles active  
- Tested and verified by pilot client  
- Marketing kit, demo video, and launch site live  

---

## ⚡ Post-Launch (February onward)
- Insights dashboard (basic MoM sales analytics)  
- Auto-email monthly summaries  
- PDF themes (custom logo + layout builder)  
- AI product insights (based on sales history)  

---

© 2025 GoSevia  
Founder: **Angela Zarah Ramos**  
