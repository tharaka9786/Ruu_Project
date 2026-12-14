# Ruu Arts — Fine Art Photography, Visual Arts & Studio CMS

> Official web platform, digital exhibition showcase, fine art print store, and full-stack Studio CMS for **Ruu Arts** by visual artist and cinematographer **Janaka Chathuranga**.

---

## Overview

**Ruu Arts** combines a dark-luxury static/dynamic storefront and exhibition portfolio with a native **PHP 8 + MySQL (PDO)** backend and custom **Admin Panel** built without heavy external framework dependencies.

- **Public Website:** Multi-page fine art showcase featuring curated portfolios, exhibition series, archival print & merchandise catalog, blog/journal integration, interactive inquiry & newsletter forms, and legal pages.
- **Studio Admin Panel (`/admin`):** Role-protected executive dashboard to manage portfolio artworks, store inventory, journal articles, customer inquiries, newsletter subscribers, and studio settings.
- **Public & Admin REST-style JSON APIs (`/api` & `/admin/api`):** Clean endpoints for frontend synchronization, media uploads, and asynchronous form handling.

---

## Tech Stack

| Layer | Technology |
| :--- | :--- |
| **Frontend** | Semantic HTML5, Modular CSS3, Vanilla JavaScript (ES Modules) |
| **Build & Asset Tooling** | [Vite](https://vite.dev/) (`^6.0.0`), [Sharp](https://sharp.pixelplumbing.com/) (`^0.33.0`) for image optimization (`optimize-images.mjs`) |
| **Backend** | Native PHP 8+ (tested on PHP 8.0.30 via WampServer / Apache) |
| **Database** | MySQL (`utf8mb4_unicode_ci`) via PHP PDO (`ruu_arts_db`) |
| **Security** | `PASSWORD_BCRYPT` hashing, HttpOnly/SameSite session hardening, CSRF tokens (`hash_equals`), honeypot anti-spam, `finfo` MIME upload validation, and script-execution blocking in `uploads/.htaccess` |

---

## Directory Structure

```text
ruu/
├── admin/                      # Admin Panel UI & protected controllers
│   ├── api/                    # CSRF-protected Admin JSON endpoints
│   │   ├── blog.php            # Journal article CRUD & publish status toggle
│   │   ├── inquiries.php       # Inquiry status updates & deletion
│   │   ├── portfolio.php       # Artwork CRUD, image upload & featured toggle
│   │   ├── settings.php        # Studio settings, admin profile & password update
│   │   ├── store.php           # Store product CRUD & stock availability toggle
│   │   └── subscribers.php     # Newsletter subscriber management
│   ├── css/admin.css           # Dark-luxury admin theme (#070809, #BCB70C, #FFECC3)
│   ├── includes/               # Shared layout partials (header, sidebar, footer)
│   ├── js/admin.js             # Sidebar toggle, toast notifications, modals, CSRF helper
│   ├── auth.php                # Login/logout action controller
│   ├── blog.php                # Journal & Research Articles CMS
│   ├── index.php               # Executive Dashboard & KPI overview
│   ├── inquiries.php           # Client Inquiries Inbox & CSV export
│   ├── login.php               # Admin authentication screen
│   ├── portfolio.php           # Visual Portfolio & Artwork Catalog manager
│   ├── settings.php            # Studio configuration & security settings
│   ├── store.php               # Store & Print Edition Catalog manager
│   └── subscribers.php         # Newsletter Subscribers list & CSV export
├── api/                        # Public JSON API endpoints
│   ├── inquiry-submit.php      # Public contact form handler (with honeypot check)
│   ├── news-articles.php       # Published blog articles feed (consumed by js/news-data.js)
│   ├── newsletter-subscribe.php# Public newsletter signup handler
│   ├── portfolio.php           # Public portfolio items feed
│   └── store.php               # Public store products feed
├── backend/                    # Core backend infrastructure
│   ├── config/db.php           # Shared PDO connection (auto-creates ruu_arts_db if missing)
│   ├── database/
│   │   ├── schema.sql          # Full MySQL schema (7 tables)
│   │   └── init_db.php         # Database initializer & sample data seeder
│   ├── helpers/
│   │   ├── auth.php            # Session management, auth guards & CSRF verification
│   │   ├── mailer.php          # Optional non-blocking Resend inquiry notification helper
│   │   ├── rate_limit.php      # File-based IP rate limiter with expired-file pruning
│   │   ├── response.php        # JSON helpers, input sanitization & HTML/URL sanitizers
│   │   └── security_headers.php# Shared PHP HTTP security header helper (nosniff, SAMEORIGIN, etc.)
│   └── services/
│       └── uploader.php        # Secure image uploader (JPG/PNG/WebP, max 25MB)
├── css/                        # Public website stylesheets (incl. legal-page.css)
├── js/                         # ES module scripts (main.js, news-data.js, hero-collage.js, etc.)
├── assets/ & images/           # Web assets, portfolio & store imagery
├── uploads/                    # User-uploaded media (portfolio, store, blog, general)
│   └── .htaccess               # Disables PHP/script execution & directory indexing
├── index.html                  # Studio homepage
├── about.html                  # Artist biography & studio profile
├── portfolio.html              # Filterable 9-category photography portfolio
├── services.html               # Fine art, commercial & consultancy services
├── store.html                  # Archival prints & merchandise store
├── blog.html                   # Journal & research articles
├── contact.html                # Direct inquiry portal, studio info & social ecosystem
├── exhibition-culinary.html    # Traditional Culinary Heritage exhibition
├── exhibition-stroboscopic.html# Stroboscopic Motion exhibition
├── exhibition-thewatta.html    # Thewatta Church Architecture exhibition
├── privacy-policy.html         # Privacy Policy
├── terms-of-service.html       # Terms of Service
├── package.json                # Node scripts & Vite/Sharp dependencies
└── vite.config.js              # Multi-page Vite build configuration
```

---

## Database Schema

Defined in `backend/database/schema.sql` (`ruu_arts_db`):

1. `admin_users` — Administrator accounts & credentials
2. `inquiries` — Customer contact & commission inquiries (`new`, `in_progress`, `replied`, `archived`)
3. `newsletter_subscribers` — Email dispatch subscribers (`active`, `unsubscribed`)
4. `portfolio_items` — Categorized artworks (`fineart`, `arch`, `food`, `portrait`, `wedding`, `sport`, `stock`, `studio`, `product`)
5. `store_products` — Store inventory with pricing, currency, `available_sizes` JSON, `gallery_images` JSON, and stock status
6. `blog_articles` — Journal chapters, excerpts, rich content, external links, and publication status (`published`, `draft`)
7. `studio_settings` — Key/value store for contact info, social portfolio URLs, and store currency

---

## Local Setup & Installation

### Prerequisites
- **PHP 8.0+** (with `pdo_mysql`, `fileinfo`, `json` extensions enabled)
- **MySQL 5.7+ / MariaDB 10.4+**
- **Apache 2.4+** (e.g., WampServer, XAMPP, or Laragon — `.htaccess` protection requires `mod_rewrite` / Apache `AllowOverride`)
- **Node.js 18+ & npm** *(optional, for Vite bundler and Sharp image optimization)*

### 1. Clone & Place in Web Root
Place the project inside your Apache document root (for example `C:\wamp64\www\ruu` on WampServer):

```bash
git clone https://github.com/tharaka9786/Ruu_Project.git ruu
cd ruu
```

### 2. Configure Database Connection & Setup Token
Copy `backend/config/env.example.php` to `backend/config/env.php` (gitignored) and set your MySQL credentials (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`), `APP_ENV`, `APP_URL`, and a random one-time `SETUP_TOKEN` (>= 16 characters) if using the web setup wizard.

### 3. Initialize & Seed the Database
Create your MySQL database first (e.g. `ruu_arts_db` locally or via your hosting control panel), then either:
- **Via phpMyAdmin (Shared Hosting):** Import `backend/database/schema.sql`, and optionally import `backend/database/seed.sql` for initial showcase content (contains zero admin credentials and does not overwrite existing data).
- **Via Local CLI:** Run `php backend/database/init_db.php` (prompts for an initial administrator password if no admin exists).

### 4. First-Time Admin Account & Access
- **Public Website:** `http://localhost/ruu/index.html`
- **First-Time Admin Setup:** `http://localhost/ruu/admin/setup.php` *(requires `SETUP_TOKEN` from `env.php`; permanently locks with HTTP 403 once the first admin exists — clear `SETUP_TOKEN` and delete `setup.php` afterward)*
- **Admin Panel Login:** `http://localhost/ruu/admin/login.php`

For full InfinityFree shared hosting deployment instructions (PHP 8.4 hosting environment, file-size limits, FTP upload, and email limitations), see [DEPLOYMENT_GUIDE.md](DEPLOYMENT_GUIDE.md).

---

## Frontend Development & Build (Vite)

If working on frontend assets or assembling a production deployment package:

```bash
# Install Node dependencies
npm install

# Start Vite dev server (http://localhost:5173)
npm run dev

# Build static production assets into dist/
npm run build

# Preview production build
npm run preview

# Optimize photography & generate WebP/AVIF variants (non-destructive)
npm run optimize-images

# Build and assemble InfinityFree-ready package into deploy/
# (Omits root .htaccess to preserve host ErrorDocument rules; retains nested backend/.htaccess & uploads/.htaccess)
npm run build:deploy
```

> **InfinityFree `.htaccess` Note:** For InfinityFree free hosting, do **not** overwrite the provider-managed `htdocs/.htaccess`. `npm run build:deploy` intentionally omits the root `.htaccess` from `deploy/` while retaining nested `backend/.htaccess` and `uploads/.htaccess`, and all PHP entry points send security headers via `backend/helpers/security_headers.php`.
npm run optimize-images
```

> Note: PHP endpoints (`/api/*.php` and `/admin/*.php`) require a PHP-capable web server such as Apache/WampServer (`http://localhost/ruu/`).

---

## API Reference

### Public Endpoints (`api/`)

| Method | Endpoint | Description |
| :--- | :--- | :--- |
| `POST` | `api/inquiry-submit.php` | Submits customer inquiries (`full_name`, `email`, `phone`, `category`, `message`) as JSON or form-encoded data with honeypot protection. |
| `POST` | `api/newsletter-subscribe.php` | Subscribes or reactivates an email in `newsletter_subscribers` (`email`, `source`). |
| `GET` | `api/portfolio.php` | Lists artworks. Supports `?category=`, `?featured=1`, and `?limit=`. |
| `GET` | `api/store.php` | Lists store products. Supports `?category=`, `?in_stock=` (defaults to `1`), and `?limit=`. |
| `GET` | `api/news-articles.php` | Lists published journal articles (`?limit=`). Dynamically synced by `js/news-data.js`. |

### Admin Endpoints (`admin/api/`)
All endpoints require an active authenticated admin session (`requireAdminAuth`) and valid `csrf_token` for `POST` mutations:

- `admin/api/portfolio.php` — `GET` list/item; `POST` `create`, `update`, `toggle_featured`, `delete`
- `admin/api/store.php` — `GET` list/item; `POST` `create`, `update`, `toggle_stock`, `delete`
- `admin/api/blog.php` — `GET` list/item; `POST` `create`, `update`, `toggle_status`, `delete`
- `admin/api/inquiries.php` — `POST` status updates (`new`, `in_progress`, `replied`, `archived`) & deletion
- `admin/api/subscribers.php` — `POST` manual add, status toggle & deletion
- `admin/api/settings.php` — `GET` settings & admin profile; `POST` `update_settings`, `update_profile`, `change_password`

---

## Credits

- **Studio & Artwork:** **Ruu Arts** — Janaka Chathuranga
- **Development:** L.P.N Tharaka (`tharaka9786@gmail.com`)
