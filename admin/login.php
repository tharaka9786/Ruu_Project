<?php
require_once __DIR__ . '/../backend/helpers/auth.php';

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$csrfToken = getCsrfToken();
$error = $_GET['error'] ?? '';
$msg = $_GET['msg'] ?? '';

$errorMessages = [
    'invalid_credentials' => 'Invalid username or password. Please try again.',
    'empty_fields'        => 'Please provide both your username and password.',
    'csrf'                => 'Security verification failed. Please try again.',
    'session_expired'     => 'Your session has expired. Please sign in again.',
    'rate_limited'        => 'Too many failed login attempts. Please wait 15 minutes and try again.'
];

$needsSetup = false;
try {
    $pdoCheck = getDbConnection();
    $needsSetup = ((int) $pdoCheck->query("SELECT COUNT(*) FROM admin_users")->fetchColumn()) === 0;
} catch (Throwable $e) {
    // Database may not be initialized yet; keep login screen clean without leaking details
}

$infoMessages = [
    'logged_out' => 'You have been signed out successfully.'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Sign In — Ruu Arts</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500;600&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="css/admin.css">
</head>
<body class="login-body">
  <div class="login-card">
    <div class="login-brand">
      <img src="../logo.png" alt="Ruu Arts Logo">
      <h1 class="login-brand__title">Studio Portal</h1>
      <p class="login-brand__sub">Executive Administration</p>
    </div>

    <?php if ($needsSetup): ?>
      <div class="login-alert" style="background: rgba(188, 183, 12, 0.12); border-color: rgba(188, 183, 12, 0.35); color: var(--clr-cream);">
        No administrator account exists yet. <a href="setup.php" style="color: var(--clr-gold); text-decoration: underline;">Complete first-time studio setup &rarr;</a>
      </div>
    <?php endif; ?>

    <?php if (isset($errorMessages[$error])): ?>
      <div class="login-alert">
        <?= htmlspecialchars($errorMessages[$error]) ?>
      </div>
    <?php endif; ?>

    <?php if (isset($infoMessages[$msg])): ?>
      <div class="login-alert" style="background: rgba(16, 185, 129, 0.12); border-color: rgba(16, 185, 129, 0.3); color: #6ee7b7;">
        <?= htmlspecialchars($infoMessages[$msg]) ?>
      </div>
    <?php endif; ?>

    <form action="auth.php" method="POST">
      <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">

      <div class="form-group">
        <label for="username" class="form-label">Username or Email</label>
        <input 
          type="text" 
          id="username" 
          name="username" 
          class="form-control" 
          placeholder="admin or email address"
          required 
          autofocus 
          autocomplete="username"
        >
      </div>

      <div class="form-group">
        <label for="password" class="form-label">Password</label>
        <input 
          type="password" 
          id="password" 
          name="password" 
          class="form-control" 
          placeholder="Enter password"
          required 
          autocomplete="current-password"
        >
      </div>

      <button type="submit" class="btn btn--primary" style="width: 100%; padding: 0.8rem; margin-top: 0.75rem;">
        Sign In to Studio Dashboard &rarr;
      </button>
    </form>

    <div style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--admin-border); text-align: center; font-size: 0.78rem; color: var(--clr-faint);">
      <p>Ruu Arts Visual Practice &bull; Janaka Chathuranga</p>
      <a href="../index.html" style="color: var(--clr-gold); margin-top: 0.5rem; display: inline-block;">&larr; Return to Public Website</a>
    </div>
  </div>
</body>
</html>

