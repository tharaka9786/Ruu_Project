<?php
/**
 * Shared PHP HTTP Security Headers Helper
 * Compatible with InfinityFree shared hosting (replaces Apache mod_headers rules in root .htaccess).
 * Sends headers safely before any output without HSTS or restrictive CSP.
 */

function sendSecurityHeaders(): void {
    if (php_sapi_name() === 'cli' || headers_sent()) {
        return;
    }

    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
}

// Apply immediately when included before output
sendSecurityHeaders();
