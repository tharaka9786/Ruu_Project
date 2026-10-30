<?php
/**
 * Public Store Products API
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../backend/config/db.php';
require_once __DIR__ . '/../backend/helpers/response.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonError('Only GET requests are supported.', 405);
}

$category = sanitizeString($_GET['category'] ?? '');
$inStockOnly = isset($_GET['in_stock']) ? (int)$_GET['in_stock'] : 1; // default to only in-stock for public
$limit = isset($_GET['limit']) ? max(1, min(100, (int)$_GET['limit'])) : null;

try {
    $pdo = getDbConnection();
    $sql = "SELECT id, title, slug, category, price, currency, description, primary_image, available_sizes, in_stock, is_featured, created_at FROM store_products WHERE 1=1";
    $params = [];

    if ($category !== '' && $category !== 'all') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }

    if ($inStockOnly !== null && $inStockOnly !== -1) {
        $sql .= " AND in_stock = ?";
        $params[] = $inStockOnly;
    }

    $sql .= " ORDER BY sort_order ASC, id DESC";

    if ($limit !== null) {
        $sql .= " LIMIT " . (int)$limit;
    }

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    foreach ($products as &$p) {
        $p['available_sizes'] = json_decode($p['available_sizes'] ?? '[]', true) ?: [];
    }

    jsonResponse([
        'success' => true,
        'count'   => count($products),
        'products'=> $products
    ]);
} catch (Exception $e) {
    error_log('Public store API error: ' . $e->getMessage());
    jsonError('Failed to retrieve store products.', 500);
}

