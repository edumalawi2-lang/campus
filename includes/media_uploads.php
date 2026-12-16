<?php
declare(strict_types=1);

const MEDIA_UPLOAD_MAX_BYTES = 10 * 1024 * 1024;

final class MediaUploadException extends RuntimeException
{
}

function validate_media_image_upload(array $upload, bool $optional = false, string $imageLabel = 'image'): ?array
{
    $uploadPrompt = $imageLabel === 'image' ? 'an image' : 'a ' . $imageLabel;
    if (!isset($upload['error']) || !is_int($upload['error'])) {
        throw new InvalidArgumentException('Choose ' . $uploadPrompt . ' to upload.');
    }

    if ($upload['error'] === UPLOAD_ERR_NO_FILE && $optional) {
        return null;
    }
    if ($upload['error'] === UPLOAD_ERR_NO_FILE) {
        throw new InvalidArgumentException('Choose ' . $uploadPrompt . ' to upload.');
    }
    if (in_array($upload['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
        throw new InvalidArgumentException('The ' . $imageLabel . ' must be 10 MB or smaller.');
    }
    if ($upload['error'] !== UPLOAD_ERR_OK) {
        throw new MediaUploadException('The image upload failed. Please try again.');
    }

    $temporaryPath = $upload['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || $temporaryPath === '' || !is_uploaded_file($temporaryPath)) {
        throw new InvalidArgumentException('The selected file is not a valid upload.');
    }

    $fileSize = filesize($temporaryPath);
    if ($fileSize === false) {
        throw new MediaUploadException('The uploaded image could not be checked.');
    }
    if ($fileSize > MEDIA_UPLOAD_MAX_BYTES) {
        throw new InvalidArgumentException('The image must be 10 MB or smaller.');
    }

    $imageDetails = @getimagesize($temporaryPath);
    if ($imageDetails === false) {
        throw new InvalidArgumentException('Upload a valid JPEG, PNG, or WebP image.');
    }

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $fileInfo->file($temporaryPath);
    if (!is_string($mimeType)
        || !isset($extensions[$mimeType])
        || ($imageDetails['mime'] ?? '') !== $mimeType) {
        throw new InvalidArgumentException('Upload a valid JPEG, PNG, or WebP image.');
    }

    return [
        'tmp_name' => $temporaryPath,
        'extension' => $extensions[$mimeType],
        'mime_type' => $mimeType,
    ];
}

function store_validated_media_image(array $image, string $directory, string $filePrefix): string
{
    if (!preg_match('/\A(?:[a-f0-9]{16}|[a-f0-9]{32})\z/i', $filePrefix)) {
        throw new MediaUploadException('The image owner could not be verified.');
    }
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new MediaUploadException('Image storage is unavailable. Please try again later.');
    }

    $fileName = strtolower($filePrefix) . '-' . bin2hex(random_bytes(16)) . '.' . $image['extension'];
    $path = media_image_file_path($directory, $filePrefix, $fileName);
    if ($path === null || !move_uploaded_file($image['tmp_name'], $path)) {
        throw new MediaUploadException('The image could not be saved. Please try again.');
    }

    return $fileName;
}

function media_image_file_path(string $directory, string $filePrefix, string $fileName): ?string
{
    $filePrefix = strtolower($filePrefix);
    if (!preg_match('/\A(?:[a-f0-9]{16}|[a-f0-9]{32})\z/', $filePrefix)
        || !preg_match('/\A' . preg_quote($filePrefix, '/') . '-[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $fileName)) {
        return null;
    }

    return $directory . DIRECTORY_SEPARATOR . $fileName;
}

function remove_stored_media_image(string $directory, string $filePrefix, string $fileName): void
{
    $path = media_image_file_path($directory, $filePrefix, $fileName);
    if ($path !== null && is_file($path) && !@unlink($path)) {
        error_log('Could not remove a stored image: ' . $path);
    }
}
