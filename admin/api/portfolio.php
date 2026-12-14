<?php
/**
 * Admin Portfolio Management API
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

// Allowed portfolio categories matching Ruu Arts filter taxonomy
$validCategories = [
    'fineart'   => 'Fine Art',
    'arch'      => 'Architecture & Spatial',
    'food'      => 'Culinary & Gastronomy',
    'portrait'  => 'Creative Portraiture',
    'wedding'   => 'Editorial & Wedding',
    'sport'     => 'Action & Movement',
    'stock'     => 'Stock & Licensing',
    'studio'    => 'Studio & Experimental',
    'product'   => 'Commercial Product'
];

if ($method === 'GET') {
    // If single item requested
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM portfolio_items WHERE id = ?");
        $stmt->execute([$id]);
        $item = $stmt->fetch();
        if (!$item) {
            jsonError('Portfolio artwork not found.', 404);
        }
        jsonResponse(['success' => true, 'item' => $item]);
    }

    // List query
    $category = sanitizeString($_GET['category'] ?? '');
    $search = sanitizeString($_GET['search'] ?? '');
    $featured = isset($_GET['featured']) && $_GET['featured'] !== '' ? (int)$_GET['featured'] : null;

    $sql = "SELECT * FROM portfolio_items WHERE 1=1";
    $params = [];

    if ($category !== '' && $category !== 'all') {
        $sql .= " AND category = ?";
        $params[] = $category;
    }

    if ($featured !== null) {
        $sql .= " AND is_featured = ?";
        $params[] = $featured;
    }

    if ($search !== '') {
        $sql .= " AND (title LIKE ? OR description LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY sort_order ASC, id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();

    jsonResponse([
        'success'    => true,
        'count'      => count($items),
        'categories' => $validCategories,
        'items'      => $items
    ]);
}

if ($method === 'POST') {
    // Determine input source (can be multipart/form-data or json)
    $action = $_POST['action'] ?? '';
    $csrfToken = $_POST['csrf_token'] ?? '';

    // If json input
    if (empty($action)) {
        $raw = file_get_contents('php://input');
        $jsonData = json_decode($raw, true) ?: [];
        $action = $jsonData['action'] ?? '';
        $csrfToken = $jsonData['csrf_token'] ?? '';
    } else {
        $jsonData = $_POST;
    }

    if (!verifyCsrfToken($csrfToken)) {
        jsonError('Security verification failed (invalid CSRF token). Please refresh and try again.', 403);
    }

    if ($action === 'create') {
        $title = sanitizeString($jsonData['title'] ?? '');
        $category = sanitizeString($jsonData['category'] ?? '');
        $description = sanitizeString($jsonData['description'] ?? '');
        $aspectRatio = sanitizeString($jsonData['aspect_ratio'] ?? 'landscape');
        $sortOrder = (int)($jsonData['sort_order'] ?? 0);
        $isFeatured = !empty($jsonData['is_featured']) ? 1 : 0;
        $imagePath = trim($jsonData['existing_image_path'] ?? '');

        if (empty($title)) {
            jsonError('Artwork title is required.', 422);
        }

        if (!array_key_exists($category, $validCategories)) {
            jsonError('Please select a valid portfolio category.', 422);
        }

        // Handle image upload if provided
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = MediaUploader::upload($_FILES['image'], 'portfolio');
            if (!$uploadResult['success']) {
                jsonError($uploadResult['error'], 422);
            }
            $imagePath = $uploadResult['path'];
        }

        if (empty($imagePath)) {
            jsonError('Please upload an image file or provide an image path for this artwork.', 422);
        }

        $stmt = $pdo->prepare("
            INSERT INTO portfolio_items (title, category, image_path, description, aspect_ratio, sort_order, is_featured)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$title, $category, $imagePath, $description, $aspectRatio, $sortOrder, $isFeatured]);
        $newId = $pdo->lastInsertId();

        jsonResponse([
            'success' => true,
            'id'      => $newId,
            'message' => 'New artwork successfully added to the portfolio.'
        ]);
    }

    if ($action === 'update') {
        $id = (int)($jsonData['id'] ?? 0);
        $title = sanitizeString($jsonData['title'] ?? '');
        $category = sanitizeString($jsonData['category'] ?? '');
        $description = sanitizeString($jsonData['description'] ?? '');
        $aspectRatio = sanitizeString($jsonData['aspect_ratio'] ?? 'landscape');
        $sortOrder = (int)($jsonData['sort_order'] ?? 0);
        $isFeatured = !empty($jsonData['is_featured']) ? 1 : 0;
        $imagePath = trim($jsonData['existing_image_path'] ?? '');

        if ($id <= 0) {
            jsonError('Invalid artwork ID.', 422);
        }

        if (empty($title)) {
            jsonError('Artwork title is required.', 422);
        }

        if (!array_key_exists($category, $validCategories)) {
            jsonError('Please select a valid portfolio category.', 422);
        }

        // If new image was uploaded
        if (isset($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = MediaUploader::upload($_FILES['image'], 'portfolio');
            if (!$uploadResult['success']) {
                jsonError($uploadResult['error'], 422);
            }
            $imagePath = $uploadResult['path'];
        }

        if (empty($imagePath)) {
            jsonError('Artwork image cannot be empty.', 422);
        }

        $stmt = $pdo->prepare("
            UPDATE portfolio_items
            SET title = ?, category = ?, image_path = ?, description = ?, aspect_ratio = ?, sort_order = ?, is_featured = ?
            WHERE id = ?
        ");
        $stmt->execute([$title, $category, $imagePath, $description, $aspectRatio, $sortOrder, $isFeatured, $id]);

        jsonResponse([
            'success' => true,
            'message' => 'Artwork updated successfully.'
        ]);
    }

    if ($action === 'toggle_featured') {
        $id = (int)($jsonData['id'] ?? 0);
        if ($id <= 0) {
            jsonError('Invalid artwork ID.', 422);
        }

        $stmt = $pdo->prepare("UPDATE portfolio_items SET is_featured = 1 - is_featured WHERE id = ?");
        $stmt->execute([$id]);

        $checkStmt = $pdo->prepare("SELECT is_featured FROM portfolio_items WHERE id = ?");
        $checkStmt->execute([$id]);
        $val = (int)$checkStmt->fetchColumn();

        jsonResponse([
            'success'     => true,
            'is_featured' => $val,
            'message'     => $val ? 'Artwork featured on homepage.' : 'Artwork removed from featured showcase.'
        ]);
    }

    if ($action === 'delete') {
        $id = (int)($jsonData['id'] ?? 0);
        if ($id <= 0) {
            jsonError('Invalid artwork ID.', 422);
        }

        // Get file path before deleting
        $stmt = $pdo->prepare("SELECT image_path FROM portfolio_items WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row) {
            $path = $row['image_path'];
            // If uploaded file, verify inside uploads/ before unlinking
            if (strpos($path, 'uploads/') === 0) {
                $uploadsRoot = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads');
                $targetPath = realpath(dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path));
                if ($uploadsRoot && $targetPath && strpos($targetPath, $uploadsRoot . DIRECTORY_SEPARATOR) === 0 && is_file($targetPath)) {
                    @unlink($targetPath);
                }
            }
        }

        $delStmt = $pdo->prepare("DELETE FROM portfolio_items WHERE id = ?");
        $delStmt->execute([$id]);

        jsonResponse([
            'success' => true,
            'message' => 'Artwork removed from portfolio catalog.'
        ]);
    }

    jsonError('Unsupported action specified.', 400);
}

jsonError('Method not allowed.', 405);

