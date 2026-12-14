<?php
/**
 * Public Portfolio Artworks API
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/helpers/response.php';

applyCorsHeaders(['GET', 'OPTIONS']);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Only GET requests are supported.', 405);
}

$category = sanitizeString($_GET['category'] ?? '');
$featured = isset($_GET['featured']) ? (int)$_GET['featured'] : null;
$limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : null;

try {
    $pdo = getDbConnection();
    $sql = "SELECT id, title, category, image_path, thumbnail_path, description, aspect_ratio, is_featured, created_at FROM portfolio_items WHERE 1=1";
    $params = [];

    if ($category !== '' && $category !== 'all') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }

    if ($featured !== null) {
        $sql .= " AND is_featured = ?";
        $params[] = $featured;
    }

    $sql .= " ORDER BY sort_order ASC, id DESC";

    if ($limit !== null) {
        $sql .= " LIMIT " . (int)$limit;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    foreach ($items as &$item) {
        $item['image_path'] = resolveMediaUrl($item['image_path'] ?? '');
        if (!empty($item['thumbnail_path'])) {
            $item['thumbnail_path'] = resolveMediaUrl($item['thumbnail_path']);
        }
    }
    unset($item);

    jsonResponse([
        'success' => true,
        'count'   => count($items),
        'items'   => $items
    ]);
} catch (Throwable $e) {
    error_log('Public portfolio API error: ' . $e->getMessage());
    jsonError('Failed to retrieve portfolio items.', 500);
}

