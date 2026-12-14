<?php
/**
 * Admin Subscribers API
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

if ($action === 'toggle_status') {
    if (!validateCsrfToken()) {
        jsonError('Security verification failed.', 403);
    }

    $id = (int) ($_POST['id'] ?? 0);
    $status = $_POST['status'] ?? 'active';

    if (!in_array($status, ['active', 'unsubscribed'], true)) {
        jsonError('Invalid status value.', 400);
    }

    $stmt = $pdo->prepare("UPDATE newsletter_subscribers SET status = ? WHERE id = ?");
    $stmt->execute([$status, $id]);

    jsonResponse(['success' => true, 'id' => $id, 'status' => $status]);
}

if ($action === 'delete') {
    if (!validateCsrfToken()) {
        jsonError('Security verification failed.', 403);
    }

    $id = (int) ($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("DELETE FROM newsletter_subscribers WHERE id = ?");
    $stmt->execute([$id]);

    jsonResponse(['success' => true, 'deleted_id' => $id]);
}

if ($action === 'add') {
    if (!validateCsrfToken()) {
        jsonError('Security verification failed.', 403);
    }

    $email = strtolower(trim($_POST['email'] ?? ''));
    if (!isValidEmail($email)) {
        jsonError('Please provide a valid email address.', 400);
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO newsletter_subscribers (email, status, source_page) VALUES (?, 'active', 'Admin Manual Entry')");
        $stmt->execute([$email]);
        jsonResponse(['success' => true, 'id' => $pdo->lastInsertId(), 'email' => $email]);
    } catch (PDOException $e) {
        if ($e->getCode() == 23000) {
            jsonError('This email is already subscribed.', 409);
        }
        jsonError('Failed to add subscriber.', 500);
    }
}

jsonError('Invalid action.', 400);

