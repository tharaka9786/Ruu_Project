<?php
/**
 * Authentication, Session & CSRF Security Helper
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/security_headers.php';
require_once __DIR__ . '/response.php';
require_once __DIR__ . '/rate_limit.php';

if (!defined('ADMIN_SESSION_IDLE_TIMEOUT')) {
    define('ADMIN_SESSION_IDLE_TIMEOUT', 3600); // 60 minutes inactivity timeout
}

/**
 * Detects HTTPS cleanly including reverse proxies / Cloudflare SSL
 */
function isHttpsRequest(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    if (!empty($_SERVER['HTTP_CF_VISITOR']) && strpos($_SERVER['HTTP_CF_VISITOR'], '"https"') !== false) {
        return true;
    }
    return ((int) ($_SERVER['SERVER_PORT'] ?? 0)) === 443;
}

function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            $cookieParams = [
                'lifetime' => 0, // Session cookie expires on browser close; server enforces idle timeout
                'path'     => '/',
                'domain'   => '',
                'secure'   => isHttpsRequest(),
                'httponly' => true,
                'samesite' => 'Lax'
            ];
            session_set_cookie_params($cookieParams);
            session_start();
        } else {
            @session_start();
        }
    }
}

/**
 * Checks whether current user is logged in as an active administrator (with idle expiration)
 */
function isAdminLoggedIn(): bool {
    initSession();
    if (empty($_SESSION['admin_user_id']) || empty($_SESSION['admin_username'])) {
        return false;
    }

    // Enforce idle session timeout
    if (!empty($_SESSION['admin_last_activity'])) {
        if ((time() - (int) $_SESSION['admin_last_activity']) > ADMIN_SESSION_IDLE_TIMEOUT) {
            logoutAdmin();
            $_SESSION = [];
            return false;
        }
    }

    $_SESSION['admin_last_activity'] = time();
    return true;
}

/**
 * Enforces admin login for protected admin pages or API routes
 */
function requireAdminAuth(bool $isApi = false): array {
    initSession();
    $wasLoggedIn = !empty($_SESSION['admin_user_id']);
    if (!isAdminLoggedIn()) {
        if ($isApi) {
            $msg = $wasLoggedIn
                ? 'Session expired due to inactivity. Please log in again.'
                : 'Unauthorized. Please log in.';
            jsonError($msg, 401);
        } else {
            $param = $wasLoggedIn ? '?error=session_expired' : '';
            header('Location: login.php' . $param);
            exit;
        }
    }
    return getCurrentAdminUser();
}

/**
 * Returns current admin user data from session
 */
function getCurrentAdminUser(): array {
    initSession();
    if (empty($_SESSION['admin_user_id']) || empty($_SESSION['admin_username'])) {
        return [
            'id'        => 0,
            'username'  => 'Guest',
            'email'     => '',
            'name'      => 'Guest',
            'full_name' => 'Guest',
            'role'      => 'guest'
        ];
    }
    $fullName = $_SESSION['admin_full_name'] ?? 'Administrator';
    return [
        'id'        => (int) $_SESSION['admin_user_id'],
        'username'  => $_SESSION['admin_username'],
        'email'     => $_SESSION['admin_email'] ?? '',
        'name'      => $fullName,
        'full_name' => $fullName,
        'role'      => $_SESSION['admin_role'] ?? 'admin'
    ];
}

/**
 * Verifies credentials and logs in the admin with file-based brute-force protection
 */
function loginAdmin(string $identifier, string $password): array {
    initSession();
    $clientIp = getClientIp();

    // Max 5 failed login attempts per 15 minutes per IP
    if (isRateLimited('admin_login', $clientIp, 5, 900)) {
        return [
            'success'      => false,
            'rate_limited' => true,
            'error'        => 'Too many failed login attempts. Please wait 15 minutes and try again.'
        ];
    }

    try {
        $pdo = getDbConnection();
        $stmt = $pdo->prepare("SELECT id, username, email, password_hash, full_name, role FROM admin_users WHERE username = ? OR email = ? LIMIT 1");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();
    } catch (Throwable $e) {
        error_log('Admin login DB error: ' . $e->getMessage());
        return ['success' => false, 'error' => 'Authentication service temporarily unavailable.'];
    }

    if (!$user || !password_verify($password, $user['password_hash'])) {
        consumeRateLimit('admin_login', $clientIp, 5, 900);
        return ['success' => false, 'error' => 'Invalid username or password.'];
    }

    clearRateLimit('admin_login', $clientIp);

    // Regenerate session id to protect against session fixation
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(true);
    }

    $_SESSION['admin_user_id']       = (int) $user['id'];
    $_SESSION['admin_username']      = $user['username'];
    $_SESSION['admin_email']         = $user['email'];
    $_SESSION['admin_full_name']     = $user['full_name'];
    $_SESSION['admin_role']          = $user['role'] ?? 'admin';
    $_SESSION['admin_last_activity'] = time();

    // Rotate CSRF token on authentication
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    // Update last login
    try {
        $upd = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
        $upd->execute([$user['id']]);
    } catch (Throwable $e) {
        error_log('Failed to update last_login: ' . $e->getMessage());
    }

    return ['success' => true, 'user' => $user];
}

/**
 * Clears session and logs out admin
 */
function logoutAdmin(): void {
    initSession();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        @setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_destroy();
    }
}

/**
 * Generates or retrieves existing CSRF token
 */
function getCsrfToken(): string {
    initSession();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validates CSRF token from header or POST payload
 */
function validateCsrfToken(?string $token = null): bool {
    initSession();
    if ($token === null) {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
    }
    return !empty($token) && !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Alias for validateCsrfToken
 */
function verifyCsrfToken(?string $token = null): bool {
    return validateCsrfToken($token);
}
