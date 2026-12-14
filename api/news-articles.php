<?php
/**
 * Public Blog & News Articles API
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

$limit = isset($_GET['limit']) ? max(1, min(50, (int) $_GET['limit'])) : 10;

try {
    $pdo = getDbConnection();
    $stmt = $pdo->prepare("
        SELECT id, chapter, category, title, slug, excerpt, content, cover_image, external_link, published_date
        FROM blog_articles
        WHERE status = 'published'
        ORDER BY published_date DESC, id DESC
        LIMIT ?
    ");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll();

    $articles = array_map(static function ($row) {
        $timestamp = strtotime($row['published_date']);
        $formattedDate = $timestamp ? date('M j, Y', $timestamp) : 'Recent';

        $externalLink = trim((string) ($row['external_link'] ?? ''));
        $safeExternal = ($externalLink !== '' && isSafeUrl($externalLink)) ? $externalLink : '';
        $link = $safeExternal !== '' ? $safeExternal : 'blog.html#' . rawurlencode((string) $row['slug']);

        return [
            'id'       => (int) $row['id'],
            'chapter'  => $row['chapter'],
            'category' => $row['category'],
            'title'    => $row['title'],
            'slug'     => $row['slug'],
            'excerpt'  => $row['excerpt'],
            'content'  => $row['content'] !== null ? sanitizeRichHtml($row['content']) : null,
            'image'    => resolveMediaUrl($row['cover_image']),
            'link'     => $link,
            'date'     => $formattedDate
        ];
    }, $rows);

    jsonResponse([
        'success'  => true,
        'count'    => count($articles),
        'articles' => $articles
    ]);
} catch (Throwable $e) {
    error_log('News API error: ' . $e->getMessage());
    jsonError('Failed to fetch blog news articles.', 500);
}
