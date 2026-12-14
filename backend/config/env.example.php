<?php
/**
 * Production Environment Configuration Template
 *
 * DEPLOYMENT INSTRUCTIONS:
 * 1. Copy this file to `backend/config/env.php` on your hosting server (or locally).
 * 2. Fill in the MySQL database credentials from your hosting control panel (e.g., InfinityFree).
 * 3. Generate a random high-entropy SETUP_TOKEN (minimum 16 characters, e.g. 32+ hex chars)
 *    for first-time setup via admin/setup.php, then clear/remove it after creating the admin user.
 * 4. NEVER commit `backend/config/env.php` to GitHub or any public repository.
 */

return [
    // Application environment: 'production' or 'local'
    'APP_ENV' => 'production',

    // MySQL / MariaDB connection details from your hosting control panel
    'DB_HOST' => 'sqlXXX.infinityfree.com',
    'DB_PORT' => '3306',
    'DB_NAME' => 'if0_XXXXXXXX_ruu_arts',
    'DB_USER' => 'if0_XXXXXXXX',
    'DB_PASS' => 'YOUR_DATABASE_PASSWORD',

    // One-time secret token required by admin/setup.php (minimum 16 characters).
    // Clear back to '' after creating your first administrator account.
    'SETUP_TOKEN' => '',

    // Public website canonical URL (used for CORS & origin checks)
    'APP_URL' => 'https://yourdomain.com',

    // Optional comma-separated extra allowed origins for API requests (leave empty for same-origin only)
    'ALLOWED_ORIGINS' => '',

    // Optional external email notification API (InfinityFree blocks PHP mail(); inquiries still save to MySQL if blank)
    // Supports Resend HTTPS API (https://resend.com): leave blank if not configured
    'RESEND_API_KEY' => '',
    'NOTIFY_EMAIL'   => '',
    'MAIL_FROM'      => '',
];
