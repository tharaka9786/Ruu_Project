<?php
require_once __DIR__ . '/../../backend/helpers/auth.php';
$admin = requireAdminAuth();
$csrfToken = getCsrfToken();

// Query unread counts safely without leaking database details on error
$unreadInquiriesCount = 0;
$activeSubscribersCount = 0;
try {
    $pdo = getDbConnection();
    $unreadInquiriesCount = (int) $pdo->query("SELECT COUNT(*) FROM inquiries WHERE status = 'new'")->fetchColumn();
    $activeSubscribersCount = (int) $pdo->query("SELECT COUNT(*) FROM newsletter_subscribers WHERE status = 'active'")->fetchColumn();
} catch (Throwable $e) {
    error_log('Header badge query failed: ' . $e->getMessage());
}

$pageTitle = $pageTitle ?? 'Executive Dashboard';
$activeNav  = $activeNav ?? 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($pageTitle) ?> — Ruu Arts Admin</title>
  
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
  
  <link rel="stylesheet" href="css/admin.css">
  <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken) ?>">
</head>
<body>
  <div class="admin-layout">
    <?php require __DIR__ . '/sidebar.php'; ?>

    <div class="admin-main">
      <header class="admin-header">
        <div class="admin-header__left">
          <button class="admin-hamburger" id="adminHamburger" aria-label="Toggle Navigation">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="12" x2="21" y2="12"></line><line x1="3" y1="6" x2="21" y2="6"></line><line x1="3" y1="18" x2="21" y2="18"></line></svg>
          </button>
          <h1 class="admin-header__title"><?= htmlspecialchars($pageTitle) ?></h1>
        </div>

        <div class="admin-header__right">
          <a href="../index.html" target="_blank" rel="noopener" class="admin-header__btn" title="View Public Website">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path><polyline points="15 3 21 3 21 9"></polyline><line x1="10" y1="14" x2="21" y2="3"></line></svg>
            <span>Live Site</span>
          </a>

          <div class="admin-user-pill">
            <div class="admin-user-avatar">
              <?= strtoupper(substr($admin['name'] ?: $admin['username'], 0, 1)) ?>
            </div>
            <span><?= htmlspecialchars($admin['name'] ?: $admin['username']) ?></span>
          </div>

          <a href="auth.php?action=logout" class="admin-header__btn" title="Sign Out">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"></path><polyline points="16 17 21 12 16 7"></polyline><line x1="21" y1="12" x2="9" y2="12"></line></svg>
            <span>Sign Out</span>
          </a>
        </div>
      </header>

      <main class="admin-body">

