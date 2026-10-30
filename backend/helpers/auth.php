<?php
/**
 * Authentication, Session & CSRF Security Helper
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/response.php';

function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        if (!headers_sent()) {
            $cookieParams = [
                'lifetime' => 86400 * 7, // 7 days
                'path'     => '/',
                'domain'   => '',
                'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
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
 * Checks whether current user is logged in as an administrator
 */
function isAdminLoggedIn(): bool {
    initSession();
    return !empty($_SESSION['admin_user_id']) && !empty($_SESSION['admin_username']);
}

/**
 * Enforces admin login for protected admin pages or API routes
 */
function requireAdminAuth(bool $isApi = false): array {
    initSession();
    if (!isAdminLoggedIn()) {
        if ($isApi) {
            jsonError('Unauthorized. Please log in.', 401);
        } else {
            header('Location: login.php');
            exit;
        }
    }
    return [
        'id'        => $_SESSION['admin_user_id'],
        'username'  => $_SESSION['admin_username'],
        'email'     => $_SESSION['admin_email'] ?? '',
        'name'      => $_SESSION['admin_full_name'] ?? 'Administrator',
        'full_name' => $_SESSION['admin_full_name'] ?? 'Administrator',
        'role'      => 'superadmin'
    ];
}

/**
 * Returns current admin user data from session or database
 */
function getCurrentAdminUser(): array {
    initSession();
    if (!isAdminLoggedIn()) {
        return [
            'id'        => 0,
            'username'  => 'Guest',
            'email'     => '',
            'name'      => 'Guest',
            'full_name' => 'Guest',
            'role'      => 'guest'
        ];
    }
    return [
        'id'        => $_SESSION['admin_user_id'],
        'username'  => $_SESSION['admin_username'],
        'email'     => $_SESSION['admin_email'] ?? '',
        'name'      => $_SESSION['admin_full_name'] ?? 'Administrator',
        'full_name' => $_SESSION['admin_full_name'] ?? 'Administrator',
        'role'      => 'superadmin'
    ];
}

/**
 * Verifies credentials and logs in the admin
 */
function loginAdmin(string $identifier, string $password): array {
    initSession();
    $pdo = getDbConnection();

    $stmt = $pdo->prepare("SELECT id, username, email, password_hash, full_name FROM admin_users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$identifier, $identifier]);
    $user = $stmt->fetch();

    if (!$user) {
        return ['success' => false, 'error' => 'Invalid username or password.'];
    }

    if (!password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'error' => 'Invalid username or password.'];
    }

    // Regenerate session id to protect against session fixation
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_regenerate_id(true);
    }

    $_SESSION['admin_user_id']   = (int) $user['id'];
    $_SESSION['admin_username']  = $user['username'];
    $_SESSION['admin_email']     = $user['email'];
    $_SESSION['admin_full_name'] = $user['full_name'];

    // Update last login
    $upd = $pdo->prepare("UPDATE admin_users SET last_login = NOW() WHERE id = ?");
    $upd->execute([$user['id']]);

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
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params['path'],
            $params['domain'],
            $params['secure'],
            $params['httponly']
        );
    }
    session_destroy();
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
