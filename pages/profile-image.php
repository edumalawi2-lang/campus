<?php
require_once dirname(__DIR__) . '/includes/database.php';
require_once dirname(__DIR__) . '/includes/profile_images.php';

$userId = is_string($_GET['id'] ?? null) ? strtolower(trim($_GET['id'])) : '';
if (!preg_match('/\A[a-f0-9]{16}\z/', $userId)) {
    http_response_code(404);
    exit;
}

$statement = database_connection()->prepare(
    'SELECT profile_image FROM users WHERE id = :id LIMIT 1'
);
$statement->execute([':id' => $userId]);
$fileName = $statement->fetchColumn();
$path = is_string($fileName) ? profile_image_file_path($userId, $fileName) : null;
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
    || $fileSize > PROFILE_IMAGE_MAX_BYTES) {
    http_response_code(404);
    exit;
}

header('Content-Type: ' . $mimeType);
header('Content-Length: ' . (string) $fileSize);
header('Cache-Control: public, max-age=300');
header('X-Content-Type-Options: nosniff');
if (readfile($path) === false) {
    http_response_code(500);
}
