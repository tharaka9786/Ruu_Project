<?php
/**
 * One-Time First Administrator Account Setup
 *
 * Security Guarantees:
 * 1. Permanently locks with HTTP 403 as soon as at least 1 admin exists in `admin_users`.
 * 2. Requires a server-side random SETUP_TOKEN (>= 16 chars) configured in `backend/config/env.php`.
 * 3. Never exposes SETUP_TOKEN in HTML, JavaScript, or public files.
 * 4. Enforces CSRF verification, IP rate limiting, and strong password length (>= 10 chars).
 */

require_once __DIR__ . '/../backend/helpers/auth.php';
require_once __DIR__ . '/../backend/helpers/response.php';
require_once __DIR__ . '/../backend/helpers/rate_limit.php';

initSession();

$dbReady = false;
$adminCount = 0;
$setupLocked = false;
$tokenMissing = false;
$fatalError = '';

try {
    $pdo = getDbConnection();
    $adminCount = (int) $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
    $dbReady = true;
    if ($adminCount > 0) {
        $setupLocked = true;
    } elseif (strlen(SETUP_TOKEN) < 16) {
        $tokenMissing = true;
    }
} catch (Throwable $e) {
    error_log('Setup DB check error: ' . $e->getMessage());
    $fatalError = 'Database is not configured or schema tables have not been imported yet. Please import backend/database/schema.sql in phpMyAdmin and configure backend/config/env.php.';
}

if ($setupLocked || $tokenMissing) {
    http_response_code(403);
}

$csrfToken = getCsrfToken();
$formError = '';
$formSuccess = false;

if ($dbReady && !$setupLocked && !$tokenMissing && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientIp = getClientIp();
    if (!consumeRateLimit('admin_setup', $clientIp, 10, 900)) {
        $formError = 'Too many setup attempts. Please wait 15 minutes and try again.';
    } elseif (!validateCsrfToken($_POST['csrf_token'] ?? '')) {
        $formError = 'Security verification failed. Please reload the page and try again.';
    } else {
        $submittedToken = trim($_POST['setup_token'] ?? '');
        $username       = trim($_POST['username'] ?? '');
        $fullName       = sanitizeString($_POST['full_name'] ?? '');
        $email          = strtolower(trim($_POST['email'] ?? ''));
        $password       = $_POST['password'] ?? '';
        $confirm        = $_POST['confirm_password'] ?? '';

        if (!hash_equals(SETUP_TOKEN, $submittedToken)) {
            $formError = 'Invalid one-time setup token. Verify SETUP_TOKEN in backend/config/env.php.';
        } elseif (!preg_match('/^[a-zA-Z0-9_.-]{3,60}$/', $username)) {
            $formError = 'Username must be 3–60 characters (letters, numbers, _, ., -).';
        } elseif ($fullName === '') {
            $formError = 'Full name is required.';
        } elseif (!isValidEmail($email)) {
            $formError = 'Please enter a valid email address.';
        } elseif (strlen($password) < 10) {
            $formError = 'Password must be at least 10 characters long.';
        } elseif ($password !== $confirm) {
            $formError = 'Password and confirmation do not match.';
        } else {
            try {
                // Re-check right before insert to prevent race condition
                $countCheck = (int) $pdo->query("SELECT COUNT(*) FROM admin_users")->fetchColumn();
                if ($countCheck > 0) {
                    $setupLocked = true;
                } else {
                    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
                    $stmt = $pdo->prepare("INSERT INTO admin_users (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, 'admin')");
                    $stmt->execute([$username, $email, $hash, $fullName]);
                    $formSuccess = true;
                    $setupLocked = true;
                    clearRateLimit('admin_setup', $clientIp);
                }
            } catch (Throwable $e) {
                error_log('Setup insert error: ' . $e->getMessage());
                $formError = 'Unable to create administrator account. Check database permissions and try again.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>First-Time Studio Setup — Ruu Arts Admin</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="css/admin.css">
</head>
<body class="login-body">
  <div class="login-card" style="max-width: 480px;">
    <div class="login-brand">
      <img src="../logo.png" alt="Ruu Arts Logo">
      <h1 class="login-brand__title">Studio Setup</h1>
      <p class="login-brand__sub">One-Time Administrator Initialization</p>
    </div>

    <?php if ($formSuccess): ?>
      <div class="login-alert" style="background: rgba(16, 185, 129, 0.12); border-color: rgba(16, 185, 129, 0.3); color: #6ee7b7;">
        Administrator account created! Setup is now permanently locked.
        <br><br>
        <strong>Recommended next steps:</strong>
        <ul style="margin: 0.5rem 0 0 1.25rem; text-align: left; font-size: 0.85rem;">
          <li>Clear <code>SETUP_TOKEN</code> back to <code>''</code> inside <code>backend/config/env.php</code>.</li>
          <li>Delete <code>admin/setup.php</code> from your server via FTP / File Manager.</li>
        </ul>
      </div>
      <a href="login.php" class="btn btn--primary" style="width: 100%; padding: 0.8rem; margin-top: 1rem;">
        Proceed to Admin Sign In &rarr;
      </a>
    <?php elseif ($fatalError !== ''): ?>
      <div class="login-alert"><?= htmlspecialchars($fatalError) ?></div>
    <?php elseif ($setupLocked): ?>
      <div class="login-alert">
        Studio administrator setup has already been completed and is permanently locked.
      </div>
      <a href="login.php" class="btn btn--primary" style="width: 100%; padding: 0.8rem; margin-top: 1rem;">
        Go to Admin Sign In &rarr;
      </a>
    <?php elseif ($tokenMissing): ?>
      <div class="login-alert">
        Setup requires a one-time <code>SETUP_TOKEN</code> (minimum 16 characters) in <code>backend/config/env.php</code> before initializing the first administrator.
      </div>
    <?php else: ?>
      <?php if ($formError !== ''): ?>
        <div class="login-alert"><?= htmlspecialchars($formError) ?></div>
      <?php endif; ?>

      <form method="POST" action="setup.php" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

        <div class="form-group">
          <label for="setup_token" class="form-label">One-Time Setup Token *</label>
          <input type="password" id="setup_token" name="setup_token" class="form-control" required placeholder="Paste SETUP_TOKEN from env.php" autocomplete="off">
          <small style="color: var(--clr-faint); font-size: 0.74rem;">Defined privately in <code>backend/config/env.php</code>.</small>
        </div>

        <div class="form-group">
          <label for="full_name" class="form-label">Administrator Full Name *</label>
          <input type="text" id="full_name" name="full_name" class="form-control" required value="<?= htmlspecialchars($_POST['full_name'] ?? 'Janaka Chathuranga') ?>">
        </div>

        <div class="form-group">
          <label for="username" class="form-label">Admin Username *</label>
          <input type="text" id="username" name="username" class="form-control" required value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" placeholder="Choose a unique username">
        </div>

        <div class="form-group">
          <label for="email" class="form-label">Admin Email *</label>
          <input type="email" id="email" name="email" class="form-control" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="you@example.com">
        </div>

        <div class="form-group">
          <label for="password" class="form-label">Strong Password (min 10 chars) *</label>
          <input type="password" id="password" name="password" class="form-control" required minlength="10" autocomplete="new-password">
        </div>

        <div class="form-group">
          <label for="confirm_password" class="form-label">Confirm Password *</label>
          <input type="password" id="confirm_password" name="confirm_password" class="form-control" required minlength="10" autocomplete="new-password">
        </div>

        <button type="submit" class="btn btn--primary" style="width: 100%; padding: 0.85rem; margin-top: 0.5rem;">
          Create Administrator Account &amp; Lock Setup
        </button>
      </form>
    <?php endif; ?>
  </div>
</body>
</html>
