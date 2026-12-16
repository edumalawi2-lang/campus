<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/media_uploads.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (!media_storage_uses_r2()) {
    http_response_code(404);
    echo json_encode(['error' => 'Direct image uploads are not enabled.']);
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    http_response_code(405);
    echo json_encode(['error' => 'Use POST to request an image upload.']);
    exit;
}

$user = current_user();
if ($user === null) {
    http_response_code(401);
    echo json_encode(['error' => 'Sign in again before uploading an image.']);
    exit;
}
if (!csrf_is_valid()) {
    http_response_code(403);
    echo json_encode(['error' => 'Your session expired. Reload the page and try again.']);
    exit;
}

$purpose = is_string($_POST['purpose'] ?? null) ? $_POST['purpose'] : '';
$mimeType = is_string($_POST['mime_type'] ?? null) ? $_POST['mime_type'] : '';
$size = is_string($_POST['size'] ?? null) && ctype_digit($_POST['size'])
    ? (int) $_POST['size']
    : 0;

try {
    $upload = create_pending_media_upload($user, $purpose, $mimeType, $size);
    echo json_encode($upload, JSON_THROW_ON_ERROR);
} catch (InvalidArgumentException $error) {
    http_response_code(422);
    echo json_encode(['error' => $error->getMessage()], JSON_THROW_ON_ERROR);
} catch (Throwable $error) {
    error_log('Direct image upload setup failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Image storage is unavailable. Please try again later.'], JSON_THROW_ON_ERROR);
}
