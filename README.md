# The Parallel Universes of Atosh (দ্য প্যারালাল ইউনিভার্স অফ অতশ)

A modular, production-ready **PHP 8 + MySQL (PDO)** web application to track all your parallel career dreams, sudden idea sparks, action roadmaps, obstacles, equipment/bucket lists, app feature specs, savings allocation, Facebook group inspirations, and printable A4 Master Blueprint PDFs.

No frameworks (no Laravel), no Node.js build steps — built with **HTML5, Tailwind CSS (CDN), Vanilla JS, and PDO** for seamless execution on **Local XAMPP** and **Hostinger Shared Hosting**.

---

## ✨ Key Features

- **Cosmic Glassmorphism UI** with animated starfield, **Day / Night mode toggle**, and **Bilingual Bengali / English toggle** (`utf8mb4_unicode_ci` full Unicode/Bengali support).
- **25 Pre-loaded Parallel Universes** (including **`#5` Spirituality & Friday Morning Gita School**, **`#16` Cybersecurity Expert**, **`#17` Mushroom Farming**, **`#18` Off-Season Potato Farming**, **`#19` Computer Shop 6m [Private]**, **`#20` Nagad Job 6m [Private]**, **`#21` Telescope Mission**, **`#22` YouTube & Social Hub**, **`#23` Junior IT Executive — Abhijat & Shamsul Haque Auto Rice Mill**, **`#24` Sohoj Web Startup**, **`#25` Personal Finance Hub [Private]**).
- **Universe Clusters & Cosmic End States (`?route=clusters`)**:
  - Group & switch running, dreaming, seasonal, media, and past universes inside **editable named Clusters** (rename, icon, color theme, sort order).
  - Send abandoned or ended jobs/projects to **💥 Collapse**, **🌀 Big Crunch**, **🌑 The Void**, or **🕳️ The Abyss** (with reason, timestamp, auto-logged Journal decision post, and one-click **🌱 Revive**).
- **Visual Multiverse Branch Map (`?route=multiverse`)** — tree visualization showing how decisions fork new Parallel Universes (`parent_universe_id`, `fork_reason`, `fork_date`) + **Quick Universe Switcher** in navbar.
- **Dedicated Gita School Management Portal (`?route=gita_school` — Private Admin-Only)** — students roster, ৳300 admission fee & Birth Cert/Parent NID **checkmark-only** tracker (privacy-safe), Friday morning attendance roll-call, lessons/syllabus log, and fund/expense ledger.
- **Dedicated Personal Finance & Demand Hub (`?route=finance` — Private Admin-Only)** — salary, tuition, Sohoj Web earnings, per-universe Income/Expense ledger + bar chart, and editable **Monthly Demand Level & Amount (৳)**.
- **Upgraded Admin Control Panel (`?route=admin`)** — per-universe **All-in-One Editor** (content counts, budgets, demand, clusters, fate states), **One-Click Full JSON Backup**, **Bulk Demo/Dummy Data Cleanup** (`DELETE` confirmation), **Security Audit Log**, and default password warnings.
- **Blog, History & Timestamped Decision Log (`?route=journal`)**, **Hybrid Media Playlist / Album Hub (`?route=media` — hardened `uploads/.htaccess` + YouTube/Drive embeds)**, **Yearly / Monthly / Weekly Planner (`?route=plans`)**, **4 Dashboard View Modes**, and **Today's Focus Smart Routine Widget** (with Telescope Goal ETA).
- **Hardened Security & Hostinger Readiness** — gitignored `config/config.local.php`, brute-force **login rate limiting** (`5 attempts / 10 min`), `activity_logs` audit trail, protected `config/`, `includes/`, `sql/` directories via `.htaccess`, `HSTS`, `Permissions-Policy`, CSRF/XSS protection, and bcrypt hashing.
- **SEO, AI-SEO (GEO) & PWA** — dynamic Open Graph / Twitter Cards / Canonical / **JSON-LD (`Person`, `WebSite`, `Article`)**, `robots.txt`, dynamic `sitemap.php` (`/sitemap.xml`), `llms.txt` (public-only AI context), plus installable PWA (`manifest.json`, `sw.js`, `assets/icon.svg`).

---

## 🚀 Local Setup & Upgrade (XAMPP)

1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Confirm this folder is inside `htdocs/` (`The-Parallel-Universes-of-Atosh`).
3. Visit:
   ```
   http://localhost/The-Parallel-Universes-of-Atosh/install.php
   ```
4. - **Fresh Install:** Check *Auto-create database* and click **Fresh Install Schema & Seed (25)**.
   - **Existing Database (Keep Data):** Click **⚡ Safe Upgrade to v3.0 (Keep Data)** (runs all upgrades idempotently through **v3.1.0**, preserving existing data).
5. Open the app:
   ```
   http://localhost/The-Parallel-Universes-of-Atosh/
   ```

### Default Demo Credentials
- **Admin:** `admin@atosh.universe` / `Atosh@2026`
- **Viewer (Guest):** `guest@atosh.universe` / `Guest@2026`

*(Change credentials immediately on any public server!)*

---

## ☁️ Deploying to Hostinger Shared Hosting

1. Create a MySQL database & user in **Hostinger hPanel → Databases**.
2. Upload all project files to `public_html/` (or a subfolder like `public_html/parallel-universe/`).
3. Copy `config/config.local.example.php` → **`config/config.local.php`** (gitignored!) and fill in `APP_ENV = 'production'`, `DB_NAME`, `DB_USER`, `DB_PASS`, `SITE_CANONICAL_URL`, and a strong `DEFAULT_ADMIN_PASS`.
4. - **Fresh Install:** Import `sql/schema.sql` via **phpMyAdmin**, **OR** visit `https://yourdomain.com/install.php` (uncheck *Auto-create database*).
   - **Upgrading existing DB:** Click **Safe Upgrade** inside `install.php` / Admin Panel, **OR** run `sql/migrate_v2.sql` → `migrate_v2_1.sql` → `migrate_v2_2_gita_school.sql` → `migrate_v2_3_current_work.sql` → `migrate_v3.sql` → `migrate_v3_1_clusters_void.sql` in order.
5. Ensure `uploads/images/` and `uploads/videos/` are writable (`755`) and keep `uploads/.htaccess` intact.
6. **⚠️ IMPORTANT:** Delete `install.php` immediately after installation completes!

---

## 📁 Folder Structure

```text
/
├── config/
│   ├── db.php
│   └── config.local.example.php
├── includes/
│   ├── header.php / footer.php
│   ├── functions.php
│   ├── security.php       (login rate limiting & audit logger)
│   ├── seo_helper.php     (meta, OG & JSON-LD structured data)
│   ├── migrations.php     (idempotent v2.0 → v3.1.0 upgrader)
│   └── media_helper.php   (hardened uploads & YouTube/Drive embeds)
├── modules/
│   ├── admin/             (index, universe_editor, cleanup_backup)
│   ├── clusters/          (Clusters & Collapse/Big Crunch/Void/Abyss)
│   ├── multiverse/        (visual decision branch tree & forking)
│   ├── gita_school/       (private students, attendance, lessons, funds)
│   ├── finance/           (private income/expense & demand matrix)
│   ├── journal/           (blog, history, timestamped decisions)
│   ├── media/             (hybrid YouTube-style playlist & album)
│   ├── plans/             (yearly / monthly / weekly planner)
│   ├── auth/              (login with lockout, logout, register)
│   ├── dashboard/         (Today's Focus, 4 view modes, KPIs)
│   ├── universes/         (view, create, edit, delete)
│   ├── roadmap/ obstacles/ features/ equipment/ savings/ inspiration/ invoice/
├── api/ajax_handlers.php
├── uploads/               (hardened .htaccess blocking PHP/scripts/SVG)
├── assets/                (css/style.css, js/app.js, icon.svg)
├── sql/                   (schema.sql + migrate_v2 → migrate_v3_1)
├── manifest.json / sw.js  (PWA support)
├── robots.txt / sitemap.php / llms.txt (SEO & AI-SEO)
├── .htaccess / .gitignore
├── index.php / install.php
└── README.md
```
