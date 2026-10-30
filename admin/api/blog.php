<?php
/**
 * Admin Blog & Journal CMS API
 * Ruu Arts Backend
 */

require_once __DIR__ . '/../../backend/config/db.php';
require_once __DIR__ . '/../../backend/helpers/auth.php';
require_once __DIR__ . '/../../backend/helpers/response.php';
require_once __DIR__ . '/../../backend/services/uploader.php';

requireAdminAuth();

header('Content-Type: application/json; charset=utf-8');

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDbConnection();

if ($method === 'GET') {
    if (isset($_GET['id'])) {
        $id = (int)$_GET['id'];
        $stmt = $pdo->prepare("SELECT * FROM blog_articles WHERE id = ?");
        $stmt->execute([$id]);
        $art = $stmt->fetch();
        if (!$art) {
            jsonError('Article not found.', 404);
        }
        jsonResponse(['success' => true, 'article' => $art]);
    }

    $status = sanitizeString($_GET['status'] ?? '');
    $search = sanitizeString($_GET['search'] ?? '');

    $sql = "SELECT * FROM blog_articles WHERE 1=1";
    $params = [];

    if ($status !== '' && in_array($status, ['published', 'draft'])) {
        $sql .= " AND status = ?";
        $params[] = $status;
    }

    if ($search !== '') {
        $sql .= " AND (title LIKE ? OR excerpt LIKE ? OR category LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    $sql .= " ORDER BY published_date DESC, id DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $articles = $stmt->fetchAll();

    jsonResponse([
        'success'  => true,
        'count'    => count($articles),
        'articles' => $articles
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
        $chapter = sanitizeString($jsonData['chapter'] ?? 'CHAPTER 01');
        $category = sanitizeString($jsonData['category'] ?? 'VISUAL ARTS');
        $excerpt = sanitizeString($jsonData['excerpt'] ?? '');
        $content = $jsonData['content'] ?? ''; // preserve formatted markup or paragraphs
        $externalLink = sanitizeString($jsonData['external_link'] ?? '');
        $status = in_array($jsonData['status'] ?? '', ['published', 'draft']) ? $jsonData['status'] : 'published';
        $publishedDate = !empty($jsonData['published_date']) ? sanitizeString($jsonData['published_date']) : date('Y-m-d');
        $coverImage = trim($jsonData['existing_cover_image'] ?? '');

        if (empty($title)) {
            jsonError('Article title is required.', 422);
        }

        if (empty($excerpt)) {
            jsonError('Article summary / excerpt is required.', 422);
        }

        // Upload cover image
        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = MediaUploader::upload($_FILES['cover_image'], 'blog');
            if (!$uploadResult['success']) {
                jsonError($uploadResult['error'], 422);
            }
            $coverImage = $uploadResult['path'];
        }

        if (empty($coverImage)) {
            jsonError('Cover image is required.', 422);
        }

        // Unique slug
        $baseSlug = slugify($title);
        $slug = $baseSlug;
        $slugSuffix = 1;
        while (true) {
            $chk = $pdo->prepare("SELECT id FROM blog_articles WHERE slug = ?");
            $chk->execute([$slug]);
            if (!$chk->fetch()) break;
            $slug = $baseSlug . '-' . (++$slugSuffix);
        }

        $stmt = $pdo->prepare("
            INSERT INTO blog_articles (chapter, category, title, slug, excerpt, content, cover_image, external_link, status, published_date)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$chapter, $category, $title, $slug, $excerpt, $content, $coverImage, $externalLink, $status, $publishedDate]);
        $newId = $pdo->lastInsertId();

        jsonResponse([
            'success' => true,
            'id'      => $newId,
            'message' => 'Article published successfully to the studio journal.'
        ]);
    }

    if ($action === 'update') {
        $id = (int)($jsonData['id'] ?? 0);
        $title = sanitizeString($jsonData['title'] ?? '');
        $chapter = sanitizeString($jsonData['chapter'] ?? 'CHAPTER 01');
        $category = sanitizeString($jsonData['category'] ?? 'VISUAL ARTS');
        $excerpt = sanitizeString($jsonData['excerpt'] ?? '');
        $content = $jsonData['content'] ?? '';
        $externalLink = sanitizeString($jsonData['external_link'] ?? '');
        $status = in_array($jsonData['status'] ?? '', ['published', 'draft']) ? $jsonData['status'] : 'published';
        $publishedDate = !empty($jsonData['published_date']) ? sanitizeString($jsonData['published_date']) : date('Y-m-d');
        $coverImage = trim($jsonData['existing_cover_image'] ?? '');

        if ($id <= 0) {
            jsonError('Invalid article ID.', 422);
        }

        if (empty($title)) {
            jsonError('Article title is required.', 422);
        }

        if (isset($_FILES['cover_image']) && $_FILES['cover_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = MediaUploader::upload($_FILES['cover_image'], 'blog');
            if (!$uploadResult['success']) {
                jsonError($uploadResult['error'], 422);
            }
            $coverImage = $uploadResult['path'];
        }

        if (empty($coverImage)) {
            jsonError('Cover image cannot be empty.', 422);
        }

        $stmt = $pdo->prepare("
            UPDATE blog_articles
            SET chapter = ?, category = ?, title = ?, excerpt = ?, content = ?, cover_image = ?, external_link = ?, status = ?, published_date = ?
            WHERE id = ?
        ");
        $stmt->execute([$chapter, $category, $title, $excerpt, $content, $coverImage, $externalLink, $status, $publishedDate, $id]);

        jsonResponse([
            'success' => true,
            'message' => 'Article updated successfully.'
        ]);
    }

    if ($action === 'toggle_status') {
        $id = (int)($jsonData['id'] ?? 0);
        if ($id <= 0) {
            jsonError('Invalid article ID.', 422);
        }

        $checkStmt = $pdo->prepare("SELECT status FROM blog_articles WHERE id = ?");
        $checkStmt->execute([$id]);
        $current = $checkStmt->fetchColumn();

        $newStatus = ($current === 'published') ? 'draft' : 'published';

        $stmt = $pdo->prepare("UPDATE blog_articles SET status = ? WHERE id = ?");
        $stmt->execute([$newStatus, $id]);

        jsonResponse([
            'success' => true,
            'status'  => $newStatus,
            'message' => ($newStatus === 'published') ? 'Article marked as Published.' : 'Article saved as Draft.'
        ]);
    }

    if ($action === 'delete') {
        $id = (int)($jsonData['id'] ?? 0);
        if ($id <= 0) {
            jsonError('Invalid article ID.', 422);
        }

        $stmt = $pdo->prepare("SELECT cover_image FROM blog_articles WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();

        if ($row && str_starts_with($row['cover_image'], 'uploads/')) {
            $fullPath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $row['cover_image']);
            if (file_exists($fullPath)) {
                @unlink($fullPath);
            }
        }

        $delStmt = $pdo->prepare("DELETE FROM blog_articles WHERE id = ?");
        $delStmt->execute([$id]);

        jsonResponse([
            'success' => true,
            'message' => 'Article removed from studio journal.'
        ]);
    }

    jsonError('Unsupported action specified.', 400);
}

jsonError('Method not allowed.', 405);

