<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/article_images.php';

$articleId = is_string($_GET['id'] ?? null) ? strtolower(trim($_GET['id'])) : '';
if (!preg_match('/\A[a-f0-9]{32}\z/', $articleId)) {
    http_response_code(404);
    exit;
}

$statement = database_connection()->prepare(
    'SELECT author_id, status, featured_image FROM articles WHERE id = :id LIMIT 1'
);
$statement->execute([':id' => $articleId]);
$article = $statement->fetch();
if ($article === false || !is_string($article['featured_image']) || $article['featured_image'] === '') {
    http_response_code(404);
    exit;
}

$viewer = current_user();
$isPublic = $article['status'] === 'published';
$isAuthorized = $viewer !== null
    && (user_has_role($viewer, ['admin', 'publisher']) || $viewer['id'] === $article['author_id']);
if (!$isPublic && !$isAuthorized) {
    http_response_code($viewer === null ? 404 : 403);
    exit;
}

$path = article_image_file_path($articleId, $article['featured_image']);
if ($path === null || !is_file($path) || !is_readable($path)) {
    http_response_code(404);
    exit;
}

$extensions = [
    'jpg' => 'image/jpeg',
    'png' => 'image/png',
    'webp' => 'image/webp',
];
$extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
$fileSize = filesize($path);
$fileInfo = new finfo(FILEINFO_MIME_TYPE);
$mimeType = $fileInfo->file($path);
if (!isset($extensions[$extension])
    || $mimeType !== $extensions[$extension]
    || $fileSize === false
    || $fileSize > MEDIA_UPLOAD_MAX_BYTES) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . (string) $fileSize);
header('Cache-Control: ' . ($isPublic ? 'public, max-age=300' : 'private, no-store'));
header('X-Content-Type-Options: nosniff');
if (readfile($path) === false) {
    http_response_code(500);
}
