<?php
/**
 * Admin Authentication Controller
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../backend/helpers/auth.php';

$action = $_GET['action'] ?? ($_POST['action'] ?? 'login');

if ($action === 'logout') {
    logoutAdmin();
    header('Location: login.php?msg=logged_out');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['username'] ?? '');
    $password   = $_POST['password'] ?? '';
    $csrfToken  = $_POST['csrf_token'] ?? '';

    if (!validateCsrfToken($csrfToken)) {
        header('Location: login.php?error=csrf');
        exit;
    }

    if (empty($identifier) || empty($password)) {
        header('Location: login.php?error=empty_fields');
        exit;
    }

    $result = loginAdmin($identifier, $password);

    if ($result['success']) {
        header('Location: index.php');
        exit;
    } elseif (!empty($result['rate_limited'])) {
        header('Location: login.php?error=rate_limited');
        exit;
    } else {
        header('Location: login.php?error=invalid_credentials');
        exit;
    }
}

header('Location: login.php');
exit;

