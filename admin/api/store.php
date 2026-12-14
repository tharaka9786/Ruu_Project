<?php
/**
 * Admin Store Products Management API
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/helpers/auth.php';
require_once __DIR__ . '/../../backend/helpers/response.php';
require_once __DIR__ . '/../../backend/services/uploader.php';

requireAdminAuth(true);

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
try {
    $pdo = getDbConnection();
} catch (Throwable $e) {
    jsonError('Service temporarily unavailable.', 500);
}

$validCategories = [
    'wall-arts'  => 'Wall Arts & Canvases',
    'apparel'    => 'Studio Apparel & Hoodies',
    'drinkware'  => 'Artisanal Drinkware & Mugs',
    'stationery' => 'Stationery & Notebooks',
    'tech'       => 'Tech Accessories & Sleeves',
    'bottles'    => 'Water Bottles & Tumblers'
];

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM store_products WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            jsonError('Product not found.', 404);
        }
        $item['available_sizes'] = json_decode($item['available_sizes'] ?? '[]', true) ?: [];
        $item['gallery_images'] = json_decode($item['gallery_images'] ?? '[]', true) ?: [];
        jsonResponse(['success' => true, 'product' => $item]);
    }

    $category = sanitizeString($_GET['category'] ?? '');
    $search = sanitizeString($_GET['search'] ?? '');
    $inStock = isset($_GET['in_stock']) && $_GET['in_stock'] !== '' ? (int)$_GET['in_stock'] : null;

    $sql = "SELECT * FROM store_products WHERE 1=1";
    $params = [];

    if ($category !== '' && $category !== 'all') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }

    if ($inStock !== null) {
        $sql .= " AND in_stock = ?";
        $params[] = $inStock;
    }

    if ($search !== '') {
        $sql .= " AND (title LIKE ? OR description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY sort_order ASC, id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $products = $stmt->fetchAll();

    foreach ($products as &$p) {
        $p['available_sizes'] = json_decode($p['available_sizes'] ?? '[]', true) ?: [];
        $p['gallery_images'] = json_decode($p['gallery_images'] ?? '[]', true) ?: [];
    }

    jsonResponse([
        'success'    => true,
        'count'      => count($products),
        'categories' => $validCategories,
        'products'   => $products
    ]);
}

if ($method === 'POST') {
    $action = $_POST['action'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    if (empty($action)) {
        $raw = file_get_contents('php://input');
        $jsonData = json_decode($raw, true) ?: [];
        $action = $jsonData['action'] ?? '';
        $csrfToken = $jsonData['csrf_token'] ?? '';
    } else {
        $jsonData = $_POST;
    }

    if (!verifyCsrfToken($csrfToken)) {
        jsonError('Security verification failed (invalid CSRF token).', 403);
    }

    if ($action === 'create') {
        $title = sanitizeString($jsonData['title'] ?? '');
        $category = sanitizeString($jsonData['category'] ?? '');
        $price = (float)($jsonData['price'] ?? 0);
        $currency = sanitizeString($jsonData['currency'] ?? 'USD');
        $description = sanitizeString($jsonData['description'] ?? '');
        $inStock = !empty($jsonData['in_stock']) ? 1 : 0;
        $isFeatured = !empty($jsonData['is_featured']) ? 1 : 0;
        $sortOrder = (int)($jsonData['sort_order'] ?? 0);
        $primaryImage = trim($jsonData['existing_primary_image'] ?? '');

        // Sizes parsing
        $sizesRaw = $jsonData['available_sizes'] ?? '';
        $sizesArray = [];
        if (is_array($sizesRaw)) {
            $sizesArray = array_values(array_filter(array_map('trim', $sizesRaw)));
        } elseif (is_string($sizesRaw) && !empty($sizesRaw)) {
            $sizesArray = array_values(array_filter(array_map('trim', explode(',', $sizesRaw))));
        }
        $sizesJson = json_encode($sizesArray);

        if (empty($title)) {
            jsonError('Product title is required.', 422);
        }

        if (!array_key_exists($category, $validCategories)) {
            jsonError('Please select a valid store category.', 422);
        }

        if ($price <= 0) {
            jsonError('Please specify a valid product price.', 422);
        }

        // Upload primary image if uploaded
        if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = MediaUploader::upload($_FILES['primary_image'], 'store');
            if (!$uploadResult['success']) {
                jsonError($uploadResult['error'], 422);
            }
            $primaryImage = $uploadResult['path'];
        }

        if (empty($primaryImage)) {
            jsonError('Product primary image is required.', 422);
        }

        // Create unique slug
        $baseSlug = slugify($title);
        $slug = $baseSlug;
        $slugSuffix = 1;
        while (true) {
            $chk = $pdo->prepare("SELECT id FROM store_products WHERE slug = ?");
            $chk->execute([$slug]);
            if (!$chk->fetch()) break;
            $slug = $baseSlug . '-' . (++$slugSuffix);
        }

        $stmt = $pdo->prepare("
            INSERT INTO store_products (title, slug, category, price, currency, description, primary_image, available_sizes, in_stock, is_featured, sort_order)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $slug, $category, $price, $currency, $description, $primaryImage, $sizesJson, $inStock, $isFeatured, $sortOrder]);
        $newId = $pdo->lastInsertId();

        jsonResponse([
            'success' => true,
            'id'      => $newId,
            'message' => 'New product successfully added to store catalog.'
        ]);
    }

    if ($action === 'update') {
        $id = (int)($jsonData['id'] ?? 0);
        $title = sanitizeString($jsonData['title'] ?? '');
        $category = sanitizeString($jsonData['category'] ?? '');
        $price = (float)($jsonData['price'] ?? 0);
        $currency = sanitizeString($jsonData['currency'] ?? 'USD');
        $description = sanitizeString($jsonData['description'] ?? '');
        $inStock = !empty($jsonData['in_stock']) ? 1 : 0;
        $isFeatured = !empty($jsonData['is_featured']) ? 1 : 0;
        $sortOrder = (int)($jsonData['sort_order'] ?? 0);
        $primaryImage = trim($jsonData['existing_primary_image'] ?? '');

        if ($id <= 0) {
            jsonError('Invalid product ID.', 422);
        }

        if (empty($title)) {
            jsonError('Product title is required.', 422);
        }

        if (!array_key_exists($category, $validCategories)) {
            jsonError('Please select a valid store category.', 422);
        }

        if ($price <= 0) {
            jsonError('Please specify a valid product price.', 422);
        }

        $sizesRaw = $jsonData['available_sizes'] ?? '';
        $sizesArray = [];
        if (is_array($sizesRaw)) {
            $sizesArray = array_values(array_filter(array_map('trim', $sizesRaw)));
        } elseif (is_string($sizesRaw) && !empty($sizesRaw)) {
            $sizesArray = array_values(array_filter(array_map('trim', explode(',', $sizesRaw))));
        }
        $sizesJson = json_encode($sizesArray);

        if (isset($_FILES['primary_image']) && $_FILES['primary_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = MediaUploader::upload($_FILES['primary_image'], 'store');
            if (!$uploadResult['success']) {
                jsonError($uploadResult['error'], 422);
            }
            $primaryImage = $uploadResult['path'];
        }

        if (empty($primaryImage)) {
            jsonError('Product image cannot be empty.', 422);
        }

        $stmt = $pdo->prepare("
            UPDATE store_products
            SET title = ?, category = ?, price = ?, currency = ?, description = ?, primary_image = ?, available_sizes = ?, in_stock = ?, is_featured = ?, sort_order = ?
            WHERE id = ?
        ");
        $stmt->execute([$title, $category, $price, $currency, $description, $primaryImage, $sizesJson, $inStock, $isFeatured, $sortOrder, $id]);

        jsonResponse([
            'success' => true,
            'message' => 'Product updated successfully.'
        ]);
    }

    if ($action === 'toggle_stock') {
        $id = (int)($jsonData['id'] ?? 0);
        if ($id <= 0) {
            jsonError('Invalid product ID.', 422);
        }

        $stmt = $pdo->prepare("UPDATE store_products SET in_stock = 1 - in_stock WHERE id = ?");
        $stmt->execute([$id]);

        $checkStmt = $pdo->prepare("SELECT in_stock FROM store_products WHERE id = ?");
        $checkStmt->execute([$id]);
        $val = (int)$checkStmt->fetchColumn();

        jsonResponse([
            'success'  => true,
            'in_stock' => $val,
            'message'  => $val ? 'Product marked In Stock.' : 'Product marked Out of Stock.'
        ]);
    }

    if ($action === 'delete') {
        $id = (int)($jsonData['id'] ?? 0);
        if ($id <= 0) {
            jsonError('Invalid product ID.', 422);
        }

        $stmt = $pdo->prepare("SELECT primary_image FROM store_products WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row && strpos($row['primary_image'], 'uploads/') === 0) {
            $uploadsRoot = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads');
            $targetPath = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $row['primary_image']));
            if ($uploadsRoot && $targetPath && strpos($targetPath, $uploadsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($targetPath)) {
                @unlink($targetPath);
            }
        }

        $delStmt = $pdo->prepare("DELETE FROM store_products WHERE id = ?");
        $delStmt->execute([$id]);

        jsonResponse([
            'success' => true,
            'message' => 'Product removed from store catalog.'
        ]);
    }

    jsonError('Unsupported action.', 400);
}

jsonError('Method not allowed.', 405);

