# Ruu Arts — Final InfinityFree Deployment Audit Report

**Target Hosting:** InfinityFree Free Shared Hosting (PHP 8.4 / Apache / MySQL or MariaDB) — portable to standard cPanel/Apache PHP 8+ hosts  
**Audit Date:** 2026-11-26  
**Status:** Ready for Manual FTP Upload & Database Import (Local Verification: 78/78 assertions passed; 0 failed)

---

## 1. Problems Identified Across Audit Passes

1. **InfinityFree Root `.htaccess` `500`/`502` Compatibility Risk:** The initial root `.htaccess` relied on `mod_headers` (`Header always set`), `mod_deflate` (`AddOutputFilterByType`), `mod_expires` (`ExpiresActive`, `ExpiresByType`), and `Options -Indexes`, and `build-deploy.mjs` copied root `.htaccess` into `deploy/` (which would overwrite InfinityFree's provider-managed `htdocs/.htaccess` and `ErrorDocument` configuration).
2. **`Options -Indexes` in Nested `.htaccess` Files:** `backend/.htaccess`, `uploads/.htaccess`, and generated `.htaccess` rules included `Options -Indexes` (and earlier `php_flag engine off`), which can trigger `HTTP 500` on restricted shared-hosting Apache setups.
3. **CSV Export Output Order (`admin/inquiries.php`, `admin/subscribers.php`):** Included `admin/includes/header.php` (emitting HTML) before the `?export=csv` header/download handler.
4. **Earlier Audit Fixes Also Retained:**
   - Fixed Vite `publicDir: 'assets'` path breakage & `logo.png` omission (`vite.config.js`).
   - Enforced strict per-type file caps (`1 MB` HTML/PHP/JS, `10 KB` `.htaccess`, `10 MB` other), `5 GB` total storage, and `~60,000` inode allowance inside `build-deploy.mjs`.
   - Upgraded `admin/setup.php` to require a high-entropy server-side `SETUP_TOKEN` (`backend/config/env.php`) instead of `DB_NAME`, permanently locking with `HTTP 403` once an admin exists.
   - Added `is_writable()` check and probabilistic expired-file cleanup in `backend/helpers/rate_limit.php`.
   - Added non-blocking optional HTTPS email alert helper (`backend/helpers/mailer.php`) while keeping MySQL inquiry/newsletter persistence independent of `mail()`.

---

## 2. `.htaccess` & Security Header Architecture Completed

1. **Root `.htaccess` Excluded from `deploy/` ([`build-deploy.mjs`](file:///c:/wamp64/www/ruu/build-deploy.mjs)):**
   - Removed all `mod_headers`, `Header always set`, `mod_deflate`, `AddOutputFilterByType`, `mod_expires`, `ExpiresActive`, `ExpiresByType`, and `Options` directives from the repository's local [`.htaccess`](file:///c:/wamp64/www/ruu/.htaccess).
   - Updated `build-deploy.mjs` so **no root `.htaccess` exists in `deploy/`**, preserving InfinityFree's provider-generated `htdocs/.htaccess` and `ErrorDocument` directives untouched.
2. **Nested `.htaccess` Protection Preserved ([`backend/.htaccess`](file:///c:/wamp64/www/ruu/backend/.htaccess), [`uploads/.htaccess`](file:///c:/wamp64/www/ruu/uploads/.htaccess)):**
   - Removed `Options -Indexes` from both nested `.htaccess` files (and from runtime `.htaccess` generators in `backend/helpers/rate_limit.php` and `backend/services/uploader.php`), leaving only standard `mod_authz_core` (`Require all denied`) / Apache 2.2 fallback (`Order allow,deny` / `Deny from all`) directives.
   - Added silent `index.html` files inside `uploads/` and subfolders (`portfolio/`, `store/`, `blog/`, `general/`) to block directory listing natively without `Options` directives.
3. **PHP HTTP Security Headers ([`backend/helpers/security_headers.php`](file:///c:/wamp64/www/ruu/backend/helpers/security_headers.php)):**
   - Sends before output:
     - `X-Content-Type-Options: nosniff`
     - `X-Frame-Options: SAMEORIGIN`
     - `Referrer-Policy: strict-origin-when-cross-origin`
     - `Permissions-Policy: geolocation=(), microphone=(), camera=()`
   - Omits HSTS (per guidelines until HTTPS is confirmed) and avoids restrictive CSP rules that could interfere with frontend functionality.
   - Included automatically via [`backend/helpers/response.php`](file:///c:/wamp64/www/ruu/backend/helpers/response.php) and [`backend/helpers/auth.php`](file:///c:/wamp64/www/ruu/backend/helpers/auth.php) across every public API, admin API, login, setup, and dashboard endpoint.
4. **Compression & Caching:**
   - Relies on InfinityFree's server-level compression/caching and Vite's content-hashed CSS/JS filenames (`assets/bundle/*`).
5. **CSV Export Ordering ([`admin/inquiries.php`](file:///c:/wamp64/www/ruu/admin/inquiries.php), [`admin/subscribers.php`](file:///c:/wamp64/www/ruu/admin/subscribers.php)):**
   - Moved `requireAdminAuth()` + `?export=csv` execution before `includes/header.php` HTML output so CSV downloads emit pure CSV headers and rows cleanly.

---

## 3. Hosting Compatibility & File-Size Compliance (`deploy/`)

Generated directly by `npm run build:deploy`:

| Check / Metric | Measured Result | InfinityFree Limit | Status |
| :--- | :--- | :--- | :--- |
| Root `.htaccess` in `deploy/` | **Absent** (provider `htdocs/.htaccess` preserved) | Do not overwrite | **PASS** |
| Nested `.htaccess` in `deploy/` | `backend/.htaccess`, `uploads/.htaccess` retained | Required | **PASS** |
| Largest PHP file | `admin/store.php` (`24.75 KB`) | `1.00 MB` | **PASS** |
| Largest HTML file | `contact.html` (`50.62 KB`) | `1.00 MB` | **PASS** |
| Largest JS file | `assets/bundle/main-BcOwcHPU.js` (`9.39 KB`) | `1.00 MB` | **PASS** |
| Largest `.htaccess` file | `uploads/.htaccess` (`351 B`) | `10.00 KB` | **PASS** |
| Largest Image file | `assets/optimized/portfolio/product-01-full.webp` (`2.48 MB`) | `10.00 MB` | **PASS** |
| Total Deployment Size | `94.69 MB` (~1.85% of quota) | `5.00 GB` (`5,120 MB`) | **PASS** |
| Total Files / Directories / Inodes | `670` files · `44` dirs · `714` est. inodes | `~60,000` inodes | **PASS** |
| PHP Version Compatibility | Syntax/PDO verified for PHP 8.0–8.4+ | PHP 8.4 (host-managed) | **Compatible** *(tested locally on PHP 8.0.30)* |
| Exclusions Verified | No `node_modules/`, `.git/`, `.backups/`, `_originals_backup/`, raw media folders, `backend/config/env.php`, or `backend/storage/` | Excluded | **PASS** |

---

## 4. Security Verification

- **PHP & JS Syntax:** `34/34` PHP files (`php -l`) and `10/10` JS/MJS files (`node --check`) passed with zero syntax errors.
- **Automated Security & Integration Suite (`78/78` passed, `0` failed):**
  - Confirmed `deploy/` contains **no root `.htaccess`** and retains `deploy/backend/.htaccess` and `deploy/uploads/.htaccess` free of `Header`, `mod_headers`, `mod_deflate`, `AddOutputFilterByType`, `mod_expires`, `ExpiresActive`, `ExpiresByType`, and `Options` directives.
  - Confirmed all tested PHP entry points (`api/portfolio.php`, `api/store.php`, `api/news-articles.php`, `admin/login.php`, `admin/setup.php`, `admin/api/store.php`) emit the 4 required security headers with **no HSTS**.
  - Confirmed `HTTP 403` on `backend/config/env.php`, `backend/config/env.example.php`, `backend/database/schema.sql`, `backend/database/seed.sql`, `backend/storage/.htaccess`, `uploads/.htaccess`, `README.md`, `DEPLOYMENT_GUIDE.md`, `package.json`, and locked `admin/setup.php`.
  - Confirmed `HTTP 401` JSON on all 6 unauthenticated `admin/api/*.php` endpoints.
  - Confirmed upload rejection of fake `.jpg` PHP script (`422`), valid PNG upload + deletion cleanup, blog `javascript:` URL rejection (`422`), rich-text XSS stripping, profile update + session reflection, password change + restore, CSV exports (`inquiries.php?export=csv`, `subscribers.php?export=csv`), and logout invalidation.
- **Asset & Build Verification (`verify_deploy.mjs`):** All `12` HTML pages, `13` CSS bundles, `1` JS bundle, `logo.png`, and `assets/` passed with **0 broken references**.

---

## 5. Database, Email & Image Optimization Summary

- **Database:** [`backend/database/schema.sql`](file:///c:/wamp64/www/ruu/backend/database/schema.sql) (no `CREATE DATABASE` / `USE`) and [`backend/database/seed.sql`](file:///c:/wamp64/www/ruu/backend/database/seed.sql) (non-destructive, zero admin credentials) tested cleanly against an empty pre-created MySQL database (7 tables verified, re-import idempotent).
- **Email Notification Limitations:** InfinityFree disables PHP `mail()` and outbound SMTP. All inquiries and newsletter signups persist reliably in MySQL (`inquiries` and `newsletter_subscribers`) for management in the Admin Panel. Optional non-blocking Resend HTTPS notifications can be configured via `RESEND_API_KEY` + `NOTIFY_EMAIL` inside `backend/config/env.php`.
- **Image Optimization:** `192` files inspected in `assets/`, originals archived in `_originals_backup/assets/`, `94` oversized fallbacks compressed (`608.17 MB` → `42.51 MB` fallback + `35.15 MB` WebP/AVIF variants in `assets/optimized/`), keeping all media locally inside the `94.69 MB` deployment package.

---

## 6. Exact Manual Deployment Steps (InfinityFree)

*(Live InfinityFree hosting could not be tested locally because no InfinityFree account or FTP credentials are available here.)*

1. In InfinityFree **vPanel → MySQL Databases**, create a database and note `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.
2. In **phpMyAdmin**, select the new database and import `deploy/backend/database/schema.sql` (and optionally `deploy/backend/database/seed.sql`).
3. Copy `deploy/backend/config/env.example.php` to `deploy/backend/config/env.php`, configure your DB credentials, `APP_URL`, and a random `SETUP_TOKEN` (`>= 16` chars).
4. Using **FileZilla (FTP)**, upload **everything inside `deploy/`** into **`htdocs/`** — **do not overwrite InfinityFree's existing `htdocs/.htaccess`** (`deploy/` intentionally contains no root `.htaccess`). Keep `0755` permissions on `uploads/`.
5. Visit `https://yourdomain.com/admin/setup.php`, enter `SETUP_TOKEN` and your administrator account details, and submit.
6. Clear `SETUP_TOKEN` to `''` in `htdocs/backend/config/env.php` and **delete `htdocs/admin/setup.php`** via FTP / File Manager.
7. Enable a Free SSL Certificate in the InfinityFree Client Area, then test all public pages, contact/newsletter forms, and `/admin/login.php` on HTTPS.
