<?php
/**
 * Public Newsletter Subscription API
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/helpers/response.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Only POST requests are supported.', 405);
}

// Support both JSON body and form-data/urlencoded
$rawInput = file_get_contents('php://input');
$jsonData = json_decode($rawInput, true);
$data = is_array($jsonData) ? $jsonData : $_POST;

// Honeypot check
if (!empty($data['studio_bot_guard']) || !empty($data['website'])) {
    jsonResponse(['success' => true, 'message' => 'Thank you for subscribing to Ruu Arts Studio Dispatch.']);
}

$email = strtolower(trim($data['email'] ?? ''));
$source = sanitizeString($data['source'] ?? 'Website Form');

if (empty($email) || !isValidEmail($email)) {
    jsonError('Please provide a valid email address.', 422);
}

$clientIp = $_SERVER['REMOTE_ADDR'] ?? '';

try {
    $pdo = getDbConnection();
    // Insert or update status to 'active' if previously unsubscribed
    $stmt = $pdo->prepare("
        INSERT INTO newsletter_subscribers (email, status, source_page, client_ip)
        VALUES (?, 'active', ?, ?)
        ON DUPLICATE KEY UPDATE status = 'active', source_page = VALUES(source_page)
    ");
    $stmt->execute([$email, $source, $clientIp]);

    jsonResponse([
        'success' => true,
        'message' => 'Thank you for subscribing! You are now part of our private curatorial updates dispatch.'
    ]);
} catch (Exception $e) {
    error_log('Newsletter subscribe error: ' . $e->getMessage());
    jsonError('Unable to process your subscription right now. Please try again later.', 500);
}

