# Ruu Arts — Production Deployment Guide (InfinityFree & Shared Hosting)

This guide explains how to build, package, secure, and deploy the complete **Ruu Arts** website (Vite-bundled frontend + PHP 8+ backend + MySQL database + Admin CMS) to free PHP/MySQL shared hosting such as **InfinityFree**, while keeping the application portable to cPanel, Hostinger, or any standard Apache/PHP/MySQL host.

---

## 1. InfinityFree Free Hosting Environment & Quotas

Before deploying, note the exact constraints of InfinityFree free hosting:

- **PHP Version:** InfinityFree currently runs **PHP 8.4** on free hosting. The PHP version is controlled by the hosting provider (you do not need to select PHP 8.2 manually).
- **Unavailable Server Tools:** Free shared hosting does **not** provide **SSH**, **Git**, **cron jobs**, or **PHP `mail()`**. All builds and image optimizations must be performed locally and uploaded via **FTP** (e.g., [FileZilla](https://filezilla-project.org/)) or File Manager.
- **Storage & Inode Limits:**
  - **Total Disk Storage:** **5 GB**
  - **Inode Allowance:** Approximately **60,000** files/directories
- **Strict Per-File Size Limits (enforced automatically by `npm run build:deploy`):**
  - **HTML, PHP, and JavaScript files:** Maximum **1 MB** each
  - **`.htaccess` files:** Maximum **10 KB** each
  - **Images & all other files:** Maximum **10 MB** each

---

## 2. Optimize Photography Assets Locally (Non-Destructive)

On your local machine (with **Node.js 18+** and `npm`):

```bash
npm install
npm run optimize-images
```

What this does:
- Preserves untouched original photographs in `_originals_backup/assets/` (never uploaded).
- Excludes raw source archives (`Portfolio web/`, `hiro page style/`, `Thewatta Charch end/`, etc.) from deployment.
- Compresses all web delivery assets inside `assets/` well under the 10 MB per-file cap and generates fast **WebP/AVIF** variants in `assets/optimized/`.
- Keeps all media stored locally inside the deployment package (~95 MB total — under 2% of InfinityFree's 5 GB storage limit, so no external CDN or object storage is needed).

---

## 3. Build & Assemble the Complete Deployment Package (`deploy/`)

Because Ruu Arts is a full-stack **PHP + MySQL + Vite** application, **do not upload `dist/` alone**. Assemble the complete domain-root package locally:

```bash
npm run build:deploy
```

This command:
1. Runs `vite build` to compile all 12 HTML pages, hashed CSS bundles, hashed ES module scripts, `logo.png`, and `assets/` into `dist/`.
2. Copies `api/`, `admin/`, `backend/` (excluding local `env.php` and `backend/storage/`), and an empty protected `uploads/` tree into `deploy/`.
3. **Omits the project's root `.htaccess` from `deploy/`** so InfinityFree's provider-managed `htdocs/.htaccess` (including its `ErrorDocument` rules) is never overwritten during FTP upload, avoiding `.htaccess`-related `HTTP 500`/`502` errors.
4. **Preserves nested `backend/.htaccess` and `uploads/.htaccess`** (plus silent `index.html` files in `uploads/`) to protect configuration/database files and prevent script execution inside `uploads/`.
5. Sends HTTP security headers (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`) natively via PHP (`backend/helpers/security_headers.php`), while relying on InfinityFree's server-level compression/caching and Vite's hashed asset filenames.
6. **Audits and enforces InfinityFree per-file limits**, failing the build immediately if any HTML/PHP/JS exceeds 1 MB, any `.htaccess` exceeds 10 KB, any other file exceeds 10 MB, total size exceeds 5 GB, or estimated inodes exceed 60,000.

---

## 4. Create a Free Hosting Account (InfinityFree)

1. Register at [infinityfree.com](https://www.infinityfree.com/) and create a hosting account (with a free subdomain or custom domain).
2. Open the **Client Area → Control Panel (vPanel)**.

---

## 5. Create a MySQL Database in Control Panel

Shared hosting accounts do not allow PHP scripts to run `CREATE DATABASE`. Create the database manually:

1. In **vPanel → Databases → MySQL Databases**, create a database suffix such as `ruu_arts`.
2. Record the hosting credentials displayed:
   - **MySQL Hostname:** e.g. `sqlXXX.infinityfree.com` *(never `localhost` on InfinityFree)*
   - **MySQL Port:** `3306`
   - **MySQL Database Name:** e.g. `if0_XXXXXXXX_ruu_arts`
   - **MySQL Username:** e.g. `if0_XXXXXXXX`
   - **MySQL Password:** Your hosting vPanel/MySQL password

---

## 6. Import Database Schema & Optional Seed Data via phpMyAdmin

1. In **vPanel → Databases → phpMyAdmin**, click **Connect Now** next to your newly created database (`if0_XXXXXXXX_ruu_arts`).
2. Select your database in the left sidebar.
3. Click **Import** → choose `deploy/backend/database/schema.sql` → click **Import**.
   - Uses `CREATE TABLE IF NOT EXISTS` (no `CREATE DATABASE` or `USE` statements), creating all 7 tables without touching any existing production data.
4. *(Optional)* Import `deploy/backend/database/seed.sql` if you want initial showcase records:
   - Inserts default `studio_settings`, 3 `blog_articles`, 6 `store_products`, and 22 initial `portfolio_items` (only if `portfolio_items` is empty).
   - Uses `INSERT IGNORE` / conditional inserts so existing records are never overwritten.
   - Contains **zero** administrator credentials. Skip this file if you prefer adding all content manually from the Admin Panel.

---

## 7. Configure Production Credentials & One-Time `SETUP_TOKEN`

1. Copy `deploy/backend/config/env.example.php` to `deploy/backend/config/env.php`.
2. Edit `deploy/backend/config/env.php` with your hosting database details and a randomly generated one-time `SETUP_TOKEN` (at least 16–32 random characters, e.g., generated locally via a password manager or `node -e "console.log(require('crypto').randomBytes(24).toString('hex'))"`):

```php
<?php
return [
    'APP_ENV'         => 'production',
    'DB_HOST'         => 'sqlXXX.infinityfree.com',
    'DB_PORT'         => '3306',
    'DB_NAME'         => 'if0_XXXXXXXX_ruu_arts',
    'DB_USER'         => 'if0_XXXXXXXX',
    'DB_PASS'         => 'YOUR_HOSTING_MYSQL_PASSWORD',

    // Random one-time token for admin/setup.php — clear to '' after setup
    'SETUP_TOKEN'     => 'REPLACE_WITH_RANDOM_32_PLUS_CHAR_SECRET',

    'APP_URL'         => 'https://yourdomain.com',
    'ALLOWED_ORIGINS' => '',

    // Optional HTTPS email API (InfinityFree blocks PHP mail(); inquiries still save to MySQL if blank)
    'RESEND_API_KEY'  => '',
    'NOTIFY_EMAIL'    => '',
    'MAIL_FROM'       => '',
];
```

> **Security Notes:**
> - Never commit `backend/config/env.php` to GitHub (`.gitignore` excludes it).
> - Never place `SETUP_TOKEN` or database credentials in frontend JavaScript or public files.
> - Contact form inquiries (`api/inquiry-submit.php`) and newsletter signups (`api/newsletter-subscribe.php`) persist directly to MySQL and remain viewable inside the Admin Panel even when no external email API key is configured.

---

## 8. Upload the Complete Application via FTP

1. Connect to your InfinityFree account with **FileZilla** using your FTP host, username, and password from the Client Area.
2. Open the web root directory **`htdocs/`** (or `yourdomain.com/htdocs/`).
3. **Leave InfinityFree's existing `htdocs/.htaccess` untouched** — `deploy/` intentionally omits any root `.htaccess` so provider `ErrorDocument` configuration stays intact.
4. Upload **everything inside `deploy/`** directly into **`htdocs/`** so that `index.html`, `api/`, `admin/`, `backend/` (with nested `backend/.htaccess`), `assets/`, and `uploads/` (with nested `uploads/.htaccess`) sit inside `htdocs/`.
5. **Never upload** `node_modules/`, `.git/`, `_originals_backup/`, `.backups/`, the repo root `.htaccess`, or raw photography folders (`Portfolio web/`, `hiro page style/`, etc.).

---

## 9. Configure the `uploads/` Directory

Verify via FileZilla or File Manager that:
- `htdocs/uploads/` and subfolders (`portfolio/`, `store/`, `blog/`, `general/`) use permissions **`0755`** (never `0777`).
- `htdocs/uploads/.htaccess` is present (blocks PHP/script execution while keeping images accessible).
- `htdocs/backend/storage/` will be created automatically by PHP with `0755` permissions and protected by `backend/.htaccess` and `backend/storage/.htaccess`.

---

## 10. Create the First Administrator Account Securely

1. Visit `https://yourdomain.com/admin/setup.php` in your browser.
2. Enter the exact **`SETUP_TOKEN`** you placed in `backend/config/env.php`, along with your admin full name, username, email, and a strong password (**minimum 10 characters**).
3. Submit **Create Administrator Account & Lock Setup**.
4. Immediately after setup succeeds:
   - Edit `htdocs/backend/config/env.php` via File Manager / FTP and **clear `SETUP_TOKEN` back to `''`** (or rotate it if ever re-enabling setup on an empty DB).
   - **Delete `htdocs/admin/setup.php`** from your server via FTP / File Manager (even though it automatically locks with HTTP `403` once an admin row exists).

---

## 11. Enable HTTPS (SSL)

1. In InfinityFree **Client Area → Free SSL Certificates**, issue a free SSL certificate (ZeroSSL / Let's Encrypt) for your domain.
2. Install the certificate in **vPanel → SSL/TLS** and verify `https://yourdomain.com` loads over HTTPS.
3. Confirm `'APP_URL'` in `htdocs/backend/config/env.php` starts with `https://`.

---

## 12. Post-Deployment Verification Checklist

Test every feature on the live domain:
- [ ] Homepage (`https://yourdomain.com/`), hero collage, exhibitions, dynamic News & Articles (`api/news-articles.php`), and footer newsletter signup (`api/newsletter-subscribe.php`).
- [ ] All 11 subpages: `about.html`, `portfolio.html` (filters + high-res lightbox), `services.html`, `store.html`, `blog.html`, `contact.html` (quick inquiry form -> `api/inquiry-submit.php`), `exhibition-culinary.html`, `exhibition-stroboscopic.html`, `exhibition-thewatta.html`, `privacy-policy.html`, `terms-of-service.html`.
- [ ] Security verification:
  - Direct visit to `/backend/config/env.php` and `/backend/database/schema.sql` returns **403 Forbidden**.
  - Unauthenticated request to `/admin/api/portfolio.php` returns **401 JSON**.
  - `admin/setup.php` is deleted (or returns **403** if present).
- [ ] Admin Panel (`/admin/login.php`):
  - Sign in -> Dashboard KPIs load.
  - Test Portfolio upload to `uploads/portfolio/`, Store CRUD, Blog CRUD, Inquiry Inbox (`admin/inquiries.php`), Newsletter list (`admin/subscribers.php`), and Settings (`admin/settings.php`).

---

## 13. Backups & Future Updates

### Backups
- **Database:** Export regularly via **phpMyAdmin → Export → SQL (gzipped)**.
- **Uploaded Media:** Download `htdocs/uploads/` periodically via FileZilla.

### Updating After Future Code Changes
1. Edit code locally.
2. Run `npm run optimize-images` if new photos were added to `assets/`.
3. Rebuild locally: `npm run build:deploy`.
4. Upload changed files from `deploy/` into `htdocs/` via FTP (**never overwrite** `htdocs/backend/config/env.php`, `htdocs/uploads/`, or `htdocs/backend/storage/`).
5. Apply any future schema changes with safe `ALTER TABLE` statements in phpMyAdmin.
