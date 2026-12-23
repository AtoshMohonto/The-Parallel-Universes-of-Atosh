# The Parallel Universes of Atosh (দ্য প্যারালাল ইউনিভার্স অফ অতশ)

A modular, production-ready **PHP 8 + MySQL (PDO)** web application to track all your parallel career dreams, sudden idea sparks, action roadmaps, obstacles, equipment/bucket lists, app feature specs, savings allocation, Facebook group inspirations, and printable A4 Master Blueprint PDFs.

No frameworks (no Laravel), no Node.js build steps — built with **HTML5, Tailwind CSS (CDN), Vanilla JS, and PDO** for seamless execution on **Local XAMPP** and **Hostinger Shared Hosting**.

---

## ✨ Key Features

- **Cosmic Glassmorphism UI** with animated starfield, **Day / Night mode toggle**, and **Bilingual Bengali / English toggle** (`utf8mb4_unicode_ci` full Unicode/Bengali support).
- **24 Pre-loaded Parallel Universes (22 Core / Chapters / Goals / Media + 2 Idea Sparks)**:
  - Original 13 Core Universes + 2 Idea Sparks (including **Teacher & Private Tutor `#9`** and **Spirituality & Friday Gita School `#5`** — 4-year Friday morning free Gita school, *Learn English with Ashtavakra Gita* book & 2024 20-student batch, whiteboard/projector purchased, ৳300 admission / sound system / Saraswati Puja plan)
  - **`#16` Cybersecurity Expert** (`active_career`, `public`)
  - **`#17` Mushroom Farming** (`seasonal`, `public`)
  - **`#18` Off-Season Potato Farming** (`seasonal`, `public`)
  - **`#19` Computer Shop — 6-Month Chapter** (`past_chapter`, default `private`, `completed`)
  - **`#20` Nagad Job — 6-Month Chapter** (`past_chapter`, default `private`, `completed`)
  - **`#21` Telescope Acquisition Mission** (`goal_project`, `public` — model research, eyepieces/tripod budget, light pollution obstacles)
  - **`#22` YouTube Channels & Social Media Hub** (`media_channel`, `public`)
  - **`#23` Junior IT Executive — Abhijat Food & Beverage / Shamsul Haque Auto Rice Mill, Nilphamari** (`active_career`, `public`)
  - **`#24` Sohoj Web — Web App Startup with Kaushik Dada** (`active_career`, `public`)
- **Admin Control Panel (`?route=admin`)** — manage all universes, inline **Public/Private visibility** toggles, status updates, users/roles (bcrypt + self-demote/delete protection), global site settings, and one-click safe v2.3 database upgrade.
- **Public / Private Visibility Enforcement** — Guest/Viewer users never see `private` universes, posts, media, or plans anywhere in the app.
- **Blog, History & Timestamped Decision Log (`?route=journal`)** — write blog posts, history chapters, lifestyle logs, and **Quick Decisions** with exact date/time (`event_time`) & reasoning (`decision_reason`), YouTube video production status (`none → idea → scripting → filming → editing → published`), and Copy/Facebook/WhatsApp share links.
- **Hybrid Media Playlist / Album Hub (`?route=media`)** — every universe works like a YouTube playlist / photo album combining **hardened local uploads** (`uploads/.htaccess` blocking PHP/scripts/HTML/SVG + MIME/size validation) and **YouTube / Google Drive embeds** with interactive Prev/Next player and queue reordering.
- **Yearly / Monthly / Weekly Planner (`?route=plans`)** — organize future goals linked to any universe with scope progress bars and live AJAX status toggles.
- **4 Dashboard View Modes** — **Grid**, **List**, **Album / Playlist**, and **Timeline** switcher (persisted in `localStorage`).
- **Quick-Add Dream / Idea Spark Incubator** (accessible anywhere via navbar button or keyboard shortcut `N`).
- **Step-by-Step Action Roadmap**, **Equipment / Bucket List**, **Fund & Savings Allocation**, **Obstacles Tracker**, **App Feature Specs**, **Facebook Group Inspiration Hub**, and **Printable A4 Master Blueprint / Invoice PDF**.

---

## 🚀 Local Setup & Upgrade (XAMPP)

1. Start **Apache** and **MySQL** in XAMPP Control Panel.
2. Confirm this folder is inside `htdocs/` (`The-Parallel-Universes-of-Atosh`).
3. Visit:
   ```
   http://localhost/The-Parallel-Universes-of-Atosh/install.php
   ```
4. - **Fresh Install:** Check *Auto-create database* and click **Fresh Install Schema & Seed (24)**.
   - **Existing Database (Keep Data):** Click **⚡ Safe Upgrade to v2.3 (Keep Data)** (or log in as Admin → **Admin Panel → Run v2 Upgrade Now**).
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
4. - **Fresh Install:** Import `sql/schema.sql` via **phpMyAdmin**, **OR** visit `https://yourdomain.com/install.php` (uncheck *Auto-create database*).
   - **Upgrading existing DB:** Run `sql/migrate_v2.sql` → `sql/migrate_v2_1.sql` → `sql/migrate_v2_2_gita_school.sql` → `sql/migrate_v2_3_current_work.sql` in order, **OR** click **Safe Upgrade to v2.3 (Keep Data)** inside `install.php` / Admin Panel.
5. Ensure `uploads/images/` and `uploads/videos/` are writable (`755`) and keep `uploads/.htaccess` intact.
6. **⚠️ IMPORTANT:** Delete `install.php` immediately after installation completes!

---

## 📁 Folder Structure

```text
/
├── config/db.php
├── includes/
│   ├── header.php
│   ├── footer.php
│   ├── functions.php
│   ├── migrations.php     (idempotent v2.3 DB upgrader)
│   └── media_helper.php   (hardened uploads & YouTube/Drive embeds)
├── modules/
│   ├── admin/             (Admin Control Panel: universes, users, settings, DB)
│   ├── auth/              (login, logout, register)
│   ├── dashboard/         (4 view modes, KPIs, search, filters)
│   ├── universes/         (view, create, edit, delete + privacy/lifestyle)
│   ├── journal/           (blog, history, timestamped decisions, video status)
│   ├── media/             (hybrid YouTube-style playlist & photo album)
│   ├── plans/             (yearly / monthly / weekly planner)
│   ├── roadmap/           (step-by-step action plan)
│   ├── obstacles/         (blockers & mitigation)
│   ├── features/          (MVP / Core / Future specs)
│   ├── equipment/         (bucket list & gear CRUD)
│   ├── savings/           (fund allocation tracker)
│   ├── inspiration/       (Facebook group bookmark hub)
│   └── invoice/           (A4 printable blueprint / PDF)
├── api/ajax_handlers.php
├── uploads/               (hardened with .htaccess PHP/script/SVG block)
│   ├── images/
│   └── videos/
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── sql/
│   ├── schema.sql
│   ├── migrate_v2.sql
│   ├── migrate_v2_1.sql
│   ├── migrate_v2_2_gita_school.sql
│   └── migrate_v2_3_current_work.sql
├── .htaccess
├── index.php
├── install.php
└── README.md
```
