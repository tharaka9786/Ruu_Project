<?php
/**
 * Admin Inquiries Management API
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../../backend/helpers/auth.php';
require_once __DIR__ . '/../../backend/helpers/response.php';

requireAdminAuth(true);
try {
    $pdo = getDbConnection();
} catch (Throwable $e) {
    jsonError('Service temporarily unavailable.', 500);
}

$action = $_GET['action'] ?? ($_POST['action'] ?? 'list');

if ($action === 'update_status') {
    if (!validateCsrfToken()) {
        jsonError('Security verification failed.', 403);
    }

    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? '';

    $allowedStatuses = ['new', 'in_progress', 'replied', 'archived'];
    if (!in_array($status, $allowedStatuses, true)) {
        jsonError('Invalid status value.', 400);
    }

    $stmt = $pdo->prepare("UPDATE inquiries SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    jsonResponse(['success' => true, 'id' => $id, 'status' => $status]);
}

if ($action === 'delete') {
    if (!validateCsrfToken()) {
        jsonError('Security verification failed.', 403);
    }

    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM inquiries WHERE id = ?");
    $stmt->execute([$id]);

    jsonResponse(['success' => true, 'deleted_id' => $id]);
}

if ($action === 'get') {
    $id = (int) ($_GET['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT * FROM inquiries WHERE id = ?");
    $stmt->execute([$id]);
    $inquiry = $stmt->fetch();

    if (!$inquiry) {
        jsonError('Inquiry not found.', 404);
    }

    jsonResponse(['success' => true, 'inquiry' => $inquiry]);
}

jsonError('Invalid action.', 400);

