<?php
/**
 * Admin Studio Settings & Security API
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/helpers/auth.php';
require_once __DIR__ . '/../../backend/helpers/response.php';

requireAdminAuth();

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDbConnection();
$adminUser = getCurrentAdminUser();

if ($method === 'GET') {
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM studio_settings");
    $settings = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

    jsonResponse([
        'success'  => true,
        'settings' => $settings,
        'admin'    => [
            'id'        => $adminUser['id'],
            'username'  => $adminUser['username'],
            'email'     => $adminUser['email'],
            'full_name' => $adminUser['full_name'],
            'role'      => $adminUser['role']
        ]
    ]);
}

if ($method === 'POST') {
    $raw = file_get_contents('php://input');
    $jsonData = json_decode($raw, true) ?: [];
    $data = !empty($jsonData) ? $jsonData : $_POST;

    $action = $data['action'] ?? '';
    $csrfToken = $data['csrf_token'] ?? '';

    if (!verifyCsrfToken($csrfToken)) {
        jsonError('Security verification failed (invalid CSRF token).', 403);
    }

    if ($action === 'update_settings') {
        $allowedKeys = [
            'site_title',
            'artist_name',
            'contact_email',
            'contact_phone',
            'studio_location',
            'social_youtube',
            'social_instagram',
            'social_facebook',
            'social_linkedin',
            'social_behance',
            'social_adobestock',
            'social_shutterstock',
            'social_dreamstime',
            'currency_code',
            'currency_symbol'
        ];

        $stmt = $pdo->prepare("
            INSERT INTO studio_settings (setting_key, setting_value, setting_group)
            VALUES (?, ?, 'general')
            ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)
        ");

        $updatedCount = 0;
        foreach ($allowedKeys as $key) {
            if (isset($data[$key])) {
                $val = sanitizeString($data[$key]);
                $stmt->execute([$key, $val]);
                $updatedCount++;
            }
        }

        jsonResponse([
            'success' => true,
            'message' => 'Studio configuration and contact channels updated successfully.'
        ]);
    }

    if ($action === 'change_password') {
        $currentPass = $data['current_password'] ?? '';
        $newPass     = $data['new_password'] ?? '';
        $confirmPass = $data['confirm_password'] ?? '';

        if (empty($currentPass) || empty($newPass)) {
            jsonError('Please fill in both current and new password fields.', 422);
        }

        if ($newPass !== $confirmPass) {
            jsonError('New password and confirmation password do not match.', 422);
        }

        if (strlen($newPass) < 8) {
            jsonError('New password must contain at least 8 characters.', 422);
        }

        // Verify current password against database
        $userStmt = $pdo->prepare("SELECT id, password_hash FROM admin_users WHERE id = ?");
        $userStmt->execute([$adminUser['id']]);
        $row = $userStmt->fetch();

        if (!$row || !password_verify($currentPass, $row['password_hash'])) {
            jsonError('The current password entered is incorrect.', 422);
        }

        $newHash = password_hash($newPass, PASSWORD_BCRYPT);
        $upd = $pdo->prepare("UPDATE admin_users SET password_hash = ? WHERE id = ?");
        $upd->execute([$newHash, $adminUser['id']]);

        jsonResponse([
            'success' => true,
            'message' => 'Your admin access password has been updated securely.'
        ]);
    }

    if ($action === 'update_profile') {
        $username = sanitizeString($data['username'] ?? '');
        $email    = strtolower(trim($data['email'] ?? ''));
        $fullName = sanitizeString($data['full_name'] ?? '');

        if (empty($username) || empty($email)) {
            jsonError('Username and email are required.', 422);
        }

        if (!isValidEmail($email)) {
            jsonError('Please provide a valid administrative email address.', 422);
        }

        // Check if username taken by another user
        $chk = $pdo->prepare("SELECT id FROM admin_users WHERE username = ? AND id != ?");
        $chk->execute([$username, $adminUser['id']]);
        if ($chk->fetch()) {
            jsonError('This username is already taken by another account.', 422);
        }

        $upd = $pdo->prepare("UPDATE admin_users SET username = ?, email = ?, full_name = ? WHERE id = ?");
        $upd->execute([$username, $email, $fullName, $adminUser['id']]);

        // Refresh session
        $_SESSION['admin_user']['username'] = $username;
        $_SESSION['admin_user']['email'] = $email;
        $_SESSION['admin_user']['full_name'] = $fullName;

        jsonResponse([
            'success' => true,
            'message' => 'Admin profile details saved successfully.'
        ]);
    }

    jsonError('Unsupported settings action.', 400);
}

jsonError('Method not allowed.', 405);

