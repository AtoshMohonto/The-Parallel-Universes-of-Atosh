# The Parallel Universes of Atosh (দ্য প্যারালাল ইউনিভার্স অফ অতশ)

A modular, production-ready **PHP 8 + MySQL (PDO)** web application to track all your parallel career dreams, sudden idea sparks, action roadmaps, obstacles, equipment/bucket lists, app feature specs, savings allocation, Facebook group inspirations, and printable A4 Master Blueprint PDFs.

No frameworks (no Laravel), no Node.js build steps — built with **HTML5, Tailwind CSS (CDN), Vanilla JS, and PDO** for seamless execution on **Local XAMPP** and **Hostinger Shared Hosting**.

---

## ✨ Key Features

- **Cosmic Glassmorphism UI** with animated starfield, **Day / Night mode toggle**, and **Bilingual Bengali / English toggle** (`utf8mb4_unicode_ci` full Unicode/Bengali support).
- **13 Pre-loaded Core Universes + 2 Bonus Idea Sparks**:
  1. Health & Medical (স্বাস্থ্য ও চিকিৎসা)
  2. Finance & Banking (অর্থনীতি ও ব্যাংকিং)
  3. Music & Arts (সংগীত ও শিল্পকলা)
  4. Agriculture & Environment (কৃষি ও পরিবেশ)
  5. Spirituality & Education (আধ্যাত্মিকতা ও শিক্ষা)
  6. Coding & Tech (কোডিং ও প্রযুক্তি)
  7. Travel & Exploration (ভ্রমণ ও অনুসন্ধান)
  8. Bike Rider & Motovlogger (বাইক রাইডার ও মোটরভ্লগার)
  9. Teacher & Private Tutor (শিক্ষক ও প্রাইভেট টিউটর)
  10. Content Creator & Gamer (কনটেন্ট ক্রিয়েটর ও গেমার — RTX 3050, Maono PD200X, Dual monitors, console)
  11. Food & Agro-Business (খাদ্য ও কৃষি-ব্যবসা — Banana Chips, Honey Nuts, Dab Doi)
  12. Global & Local Farming (বিশ্ব ও স্থানীয় কৃষি — Africa dream land & BD potato/maize)
  13. App Builder & Software Studio (অ্যাপ বিল্ডার ও সফটওয়্যার স্টুডিও)
- **Quick-Add Dream / Idea Spark Incubator** (accessible anywhere via navbar button or keyboard shortcut `N`).
- **Step-by-Step Action Roadmap** with reordering (`↑`/`↓`), notes, target dates, and one-click AJAX status toggles (`todo → in_progress → done`).
- **Equipment / Bucket List Manager** with estimated vs actual costs, priority tags, and live AJAX toggle (`pending ↔ purchased`).
- **Fund & Savings Allocation Tracker** (Budget vs Actual Spent vs Allocated Savings vs Remaining Funding Needed).
- **Obstacles & Blockers Tracker** with severity (`low`, `medium`, `high`), solution plans, and resolution toggles.
- **App Feature Specification Checklist** (`MVP`, `Core`, `Future`).
- **Facebook Group Inspiration Hub** for bookmarking posts/videos from *"The Parallel Universe of Atosh"*.
- **Printable A4 Master Blueprint / Invoice Generator** (`window.print()` → Save as PDF) with unique Reference ID and `@media print` styling.
- **Role-Based Access**: Read-only **Guest/Viewer** browsing out of the box + protected **Admin** editing with CSRF protection, prepared PDO statements, `htmlspecialchars()`, and bcrypt password hashing.

---

## 🚀 Local Setup (XAMPP)

1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Confirm this folder is inside `htdocs/` (already at `D:\New folder\htdocs\The-Parallel-Universes-of-Atosh`).
3. Visit:
   ```
   http://localhost/The-Parallel-Universes-of-Atosh/install.php
   ```
4. Click **Install Schema & Seed Universes** (with *Auto-create database* checked).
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
   *Note: All links and assets are auto-detected dynamically via `APP_BASE_URL`.*
3. Open `config/db.php` and set:
   ```php
   define('APP_ENV', 'production');
   ```
   and fill in your Hostinger `DB_NAME`, `DB_USER`, `DB_PASS`, and update `DEFAULT_ADMIN_PASS`.
4. Import `sql/schema.sql` via **phpMyAdmin** (recommended), **OR** visit `https://yourdomain.com/install.php` (uncheck *Auto-create database*).
5. **⚠️ IMPORTANT:** Delete `install.php` immediately after installation completes!

---

## 📁 Folder Structure

```text
/
├── config/db.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   └── functions.php
├── modules/
│   ├── auth/         (login, logout, register)
│   ├── dashboard/    (main grid, KPIs, search, filters)
│   ├── universes/    (view, create, edit, delete)
│   ├── roadmap/      (step-by-step action plan)
│   ├── obstacles/    (blockers & mitigation)
│   ├── features/     (MVP / Core / Future specs)
│   ├── equipment/    (bucket list & gear CRUD)
│   ├── savings/      (fund allocation tracker)
│   ├── inspiration/  (Facebook group bookmark hub)
│   └── invoice/      (A4 printable blueprint / PDF)
├── api/ajax_handlers.php
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── sql/schema.sql
├── .htaccess
├── index.php
├── install.php
└── README.md
```
