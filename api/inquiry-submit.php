<?php
/**
 * Public Customer Inquiry Submission API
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

// Honeypot check (hidden input 'studio_website_check' should remain empty)
if (!empty($data['studio_website_check']) || !empty($data['website'])) {
    // Silently discard bot submission
    jsonResponse(['success' => true, 'message' => 'Your inquiry has been received.']);
}

$fullName = sanitizeString($data['full_name'] ?? '');
$email    = strtolower(trim($data['email'] ?? ''));
$phone    = sanitizeString($data['phone'] ?? '');
$category = sanitizeString($data['category'] ?? 'General Inquiry');
$message  = sanitizeString($data['message'] ?? '');

if (empty($fullName)) {
    jsonError('Please enter your full name.', 422);
}

if (!isValidEmail($email)) {
    jsonError('Please provide a valid email address.', 422);
}

if (empty($message)) {
    jsonError('Please include your project details or inquiry message.', 422);
}

$clientIp  = $_SERVER['REMOTE_ADDR'] ?? '';
$userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("INSERT INTO inquiries (full_name, email, phone, category, message, status, client_ip, user_agent) VALUES (?, ?, ?, ?, ?, 'new', ?, ?)");
    $stmt->execute([$fullName, $email, $phone, $category, $message, $clientIp, $userAgent]);

    $insertId = $pdo->lastInsertId();

    jsonResponse([
        'success' => true,
        'id'      => $insertId,
        'message' => 'Thank you for reaching out to Ruu Arts. Janaka Chathuranga will review your inquiry promptly.'
    ]);
} catch (Exception $e) {
    error_log('Inquiry submission error: ' . $e->getMessage());
    jsonError('A server error occurred while sending your message. Please reach out to janakachathuranga1122@gmail.com directly.', 500);
}
