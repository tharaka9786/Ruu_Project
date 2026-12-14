<?php
/**
 * Public Customer Inquiry Submission API
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/helpers/response.php';
require_once __DIR__ . '/../backend/helpers/rate_limit.php';
require_once __DIR__ . '/../backend/helpers/mailer.php';

applyCorsHeaders(['POST', 'OPTIONS']);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonError('Only POST requests are supported.', 405);
}

$clientIp = getClientIp();
if (!consumeRateLimit('public_inquiry', $clientIp, 5, 600)) {
    jsonError('Too many inquiries submitted recently. Please wait a few minutes before sending another message.', 429);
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

$fullName = substr(sanitizeString($data['full_name'] ?? ''), 0, 120);
$email    = strtolower(trim($data['email'] ?? ''));
$phone    = substr(sanitizeString($data['phone'] ?? ''), 0, 60);
$category = substr(sanitizeString($data['category'] ?? 'General Inquiry'), 0, 80);
$message  = substr(sanitizeString($data['message'] ?? ''), 0, 5000);

if (empty($fullName)) {
    jsonError('Please enter your full name.', 422);
}

if (!isValidEmail($email)) {
    jsonError('Please provide a valid email address.', 422);
}

if (empty($message) || strlen($message) < 5) {
    jsonError('Please include your project details or inquiry message.', 422);
}

$userAgent = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("INSERT INTO inquiries (full_name, email, phone, category, message, status, client_ip, user_agent) VALUES (?, ?, ?, ?, ?, 'new', ?, ?)");
    $stmt->execute([$fullName, $email, $phone, $category, $message, $clientIp, $userAgent]);

    $insertId = $pdo->lastInsertId();

    // Non-blocking optional HTTPS email notification (inquiries remain persisted in MySQL regardless)
    notifyStudioOfInquiry([
        'full_name' => $fullName,
        'email'     => $email,
        'phone'     => $phone,
        'category'  => $category,
        'message'   => $message
    ]);

    jsonResponse([
        'success' => true,
        'id'      => $insertId,
        'message' => 'Thank you for reaching out to Ruu Arts. Janaka Chathuranga will review your inquiry promptly.'
    ]);
} catch (Exception $e) {
    error_log('Inquiry submission error: ' . $e->getMessage());
    jsonError('A server error occurred while sending your message. Please reach out to janakachathuranga1122@gmail.com directly.', 500);
}
