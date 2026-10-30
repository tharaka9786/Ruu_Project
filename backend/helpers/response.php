<?php
/**
 * Response & Sanitization Helpers
 * Ruu Arts Backend
 */

/**
 * Sends a JSON response with status code
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Sends a standardized JSON error response
 */
function jsonError(string $message, int $statusCode = 400, array $extra = []): void {
    $payload = array_merge([
        'success' => false,
        'error'   => $message
    ], $extra);
    jsonResponse($payload, $statusCode);
}

/**
 * Cleans user string input
 */
function sanitizeString(?string $str): string {
    if ($str === null) return '';
    return trim(htmlspecialchars($str, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'));
}

/**
 * Validates email address format
 */
function isValidEmail(string $email): bool {
    return (bool) filter_var(trim($email), FILTER_VALIDATE_EMAIL);
}

/**
 * Generates an SEO-safe URL slug from text
 */
function slugify(string $text): string {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'item-' . time() : $text;
}

