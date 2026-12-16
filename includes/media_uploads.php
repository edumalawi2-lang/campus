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
    if (media_storage_uses_r2()) {
        throw new MediaUploadException('Use the direct image uploader for remote image storage.');
    }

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
    if (media_storage_uses_r2()) {
        $storageType = basename(str_replace('\\', '/', $directory));
        if (in_array($storageType, ['profile-images', 'featured-images'], true)
            && preg_match(
                '/\A' . preg_quote($storageType, '/') . '\/' . preg_quote(strtolower($filePrefix), '/') . '\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/',
                $fileName
            )) {
            delete_media_object($fileName);
        }
        return;
    }

    $path = media_image_file_path($directory, $filePrefix, $fileName);
    if ($path !== null && is_file($path) && !@unlink($path)) {
        error_log('Could not remove a stored image: ' . $path);
    }
}

function media_storage_uses_r2(): bool
{
    return strtolower((string) (getenv('MEDIA_STORAGE') ?: 'local')) === 'r2';
}

function media_r2_client(): \Aws\S3\S3Client
{
    static $client = null;
    if ($client instanceof \Aws\S3\S3Client) {
        return $client;
    }

    $accountId = getenv('R2_ACCOUNT_ID');
    $endpoint = getenv('R2_ENDPOINT');
    $accessKey = getenv('R2_ACCESS_KEY_ID');
    $secretKey = getenv('R2_SECRET_ACCESS_KEY');
    $region = getenv('R2_REGION');
    if (!is_string($endpoint) || $endpoint === '') {
        if (!is_string($accountId) || $accountId === '') {
            throw new RuntimeException('Set R2_ENDPOINT or R2_ACCOUNT_ID for remote image storage.');
        }
        $endpoint = 'https://' . $accountId . '.r2.cloudflarestorage.com';
    }
    if (!is_string($accessKey) || $accessKey === ''
        || !is_string($secretKey) || $secretKey === '') {
        throw new RuntimeException('Set R2_ACCESS_KEY_ID and R2_SECRET_ACCESS_KEY for remote image storage.');
    }

    $autoloadPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR . 'autoload.php';
    if (!is_file($autoloadPath)) {
        throw new RuntimeException('Remote image storage dependencies are not installed.');
    }
    require_once $autoloadPath;

    $client = new \Aws\S3\S3Client([
        'version' => 'latest',
        'region' => is_string($region) && $region !== '' ? $region : 'auto',
        'endpoint' => $endpoint,
        'use_path_style_endpoint' => true,
        'credentials' => [
            'key' => $accessKey,
            'secret' => $secretKey,
        ],
    ]);

    return $client;
}

function media_r2_bucket(): string
{
    $bucket = getenv('R2_BUCKET');
    if (!is_string($bucket) || $bucket === '') {
        throw new RuntimeException('Set R2_BUCKET for remote image storage.');
    }

    return $bucket;
}

function create_pending_media_upload(array $user, string $purpose, string $mimeType, int $sizeBytes): array
{
    $ownerId = strtolower((string) ($user['id'] ?? ''));
    if (!preg_match('/\A[a-f0-9]{16}\z/', $ownerId)) {
        throw new InvalidArgumentException('Your member account could not be verified.');
    }
    if (!in_array($purpose, ['profile', 'featured'], true)) {
        throw new InvalidArgumentException('Choose a valid image purpose.');
    }
    if ($purpose === 'featured' && !user_has_role($user, ['admin', 'reporter', 'writer', 'editor'])) {
        throw new InvalidArgumentException('Your role is not allowed to upload featured images.');
    }

    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($extensions[$mimeType])) {
        throw new InvalidArgumentException('Upload a valid JPEG, PNG, or WebP image.');
    }
    if ($sizeBytes < 1 || $sizeBytes > MEDIA_UPLOAD_MAX_BYTES) {
        throw new InvalidArgumentException('The image must be 10 MB or smaller.');
    }

    $token = bin2hex(random_bytes(16));
    $objectKey = 'pending/' . $purpose . '/' . $ownerId . '/' . $token . '.' . $extensions[$mimeType];
    $expiresAt = time() + 600;
    $pdo = database_connection();
    $pdo->exec('DELETE FROM pending_media_uploads WHERE expires_at <= UTC_TIMESTAMP()');
    $statement = $pdo->prepare(
        'INSERT INTO pending_media_uploads
            (token, owner_id, purpose, object_key, mime_type, size_bytes, expires_at)
         VALUES (:token, :owner_id, :purpose, :object_key, :mime_type, :size_bytes, :expires_at)'
    );
    $statement->execute([
        ':token' => $token,
        ':owner_id' => $ownerId,
        ':purpose' => $purpose,
        ':object_key' => $objectKey,
        ':mime_type' => $mimeType,
        ':size_bytes' => $sizeBytes,
        ':expires_at' => gmdate('Y-m-d H:i:s', $expiresAt),
    ]);

    try {
        $command = media_r2_client()->getCommand('PutObject', [
            'Bucket' => media_r2_bucket(),
            'Key' => $objectKey,
            'ContentType' => $mimeType,
        ]);
        $request = media_r2_client()->createPresignedRequest($command, '+10 minutes');
    } catch (Throwable $error) {
        $delete = $pdo->prepare('DELETE FROM pending_media_uploads WHERE token = :token');
        $delete->execute([':token' => $token]);
        throw $error;
    }

    return [
        'token' => $token,
        'url' => (string) $request->getUri(),
        'headers' => ['Content-Type' => $mimeType],
    ];
}

function promote_pending_media_upload(
    string $token,
    array $user,
    string $purpose,
    ?string $storageOwnerId = null
): string
{
    $ownerId = strtolower((string) ($user['id'] ?? ''));
    $storageOwnerId = strtolower($storageOwnerId ?? $ownerId);
    if (!preg_match('/\A[a-f0-9]{16}\z/', $ownerId)
        || !preg_match('/\A[a-f0-9]{16}\z/', $storageOwnerId)
        || !preg_match('/\A[a-f0-9]{32}\z/', $token)) {
        throw new InvalidArgumentException('The uploaded image could not be verified.');
    }

    $pdo = database_connection();
    $statement = $pdo->prepare(
        'SELECT object_key, mime_type, size_bytes
         FROM pending_media_uploads
         WHERE token = :token AND owner_id = :owner_id AND purpose = :purpose
           AND expires_at > UTC_TIMESTAMP()
         LIMIT 1'
    );
    $statement->execute([
        ':token' => $token,
        ':owner_id' => $ownerId,
        ':purpose' => $purpose,
    ]);
    $pending = $statement->fetch();
    if ($pending === false) {
        throw new InvalidArgumentException('The image upload expired. Please choose the image again.');
    }

    $sourceKey = (string) $pending['object_key'];
    $mimeType = (string) $pending['mime_type'];
    $sizeBytes = (int) $pending['size_bytes'];
    $expectedPrefix = 'pending/' . $purpose . '/' . $ownerId . '/' . $token . '.';
    if (!str_starts_with($sourceKey, $expectedPrefix)) {
        throw new RuntimeException('The pending image key does not match its owner.');
    }

    $temporaryPath = tempnam(sys_get_temp_dir(), 'campus-buzz-image-');
    if (!is_string($temporaryPath)) {
        throw new MediaUploadException('The uploaded image could not be checked.');
    }

    $finalKey = '';
    try {
        $result = media_r2_client()->getObject([
            'Bucket' => media_r2_bucket(),
            'Key' => $sourceKey,
        ]);
        if ((int) ($result['ContentLength'] ?? -1) !== $sizeBytes) {
            throw new InvalidArgumentException('The uploaded image size does not match. Please choose it again.');
        }
        $contents = $result['Body']->getContents();
        if (strlen($contents) !== $sizeBytes
            || file_put_contents($temporaryPath, $contents, LOCK_EX) !== $sizeBytes) {
            throw new MediaUploadException('The uploaded image could not be checked.');
        }

        $imageDetails = @getimagesize($temporaryPath);
        $fileInfo = new finfo(FILEINFO_MIME_TYPE);
        $actualMimeType = $fileInfo->file($temporaryPath);
        if ($imageDetails === false
            || $actualMimeType !== $mimeType
            || ($imageDetails['mime'] ?? '') !== $mimeType) {
            throw new InvalidArgumentException('Upload a valid JPEG, PNG, or WebP image.');
        }

        $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
        if (!isset($extensions[$mimeType])) {
            throw new InvalidArgumentException('Upload a valid JPEG, PNG, or WebP image.');
        }
        $folder = $purpose === 'profile' ? 'profile-images' : 'featured-images';
        $finalKey = $folder . '/' . $storageOwnerId . '/' . bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
        media_r2_client()->copyObject([
            'Bucket' => media_r2_bucket(),
            'Key' => $finalKey,
            'CopySource' => media_r2_bucket() . '/' . $sourceKey,
            'ContentType' => $mimeType,
            'MetadataDirective' => 'REPLACE',
        ]);

        $delete = $pdo->prepare('DELETE FROM pending_media_uploads WHERE token = :token');
        $delete->execute([':token' => $token]);
        if ($delete->rowCount() !== 1) {
            throw new RuntimeException('The pending image upload could not be finalized.');
        }
        try {
            media_r2_client()->deleteObject([
                'Bucket' => media_r2_bucket(),
                'Key' => $sourceKey,
            ]);
        } catch (Throwable $error) {
            error_log('Could not remove a completed pending image: ' . $error->getMessage());
        }

        return $finalKey;
    } catch (Throwable $error) {
        if ($finalKey !== '') {
            try {
                media_r2_client()->deleteObject([
                    'Bucket' => media_r2_bucket(),
                    'Key' => $finalKey,
                ]);
            } catch (Throwable $cleanupError) {
                error_log('Could not clean up an unlinked image: ' . $cleanupError->getMessage());
            }
        }
        throw $error;
    } finally {
        if (is_file($temporaryPath) && !@unlink($temporaryPath)) {
            error_log('Could not remove a temporary image validation file.');
        }
    }
}

function delete_media_object(string $objectKey): void
{
    if (!preg_match(
        '/\A(?:profile-images|featured-images)\/[a-f0-9]{16}\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/',
        $objectKey
    )) {
        return;
    }

    try {
        media_r2_client()->deleteObject([
            'Bucket' => media_r2_bucket(),
            'Key' => $objectKey,
        ]);
    } catch (Throwable $error) {
        error_log('Could not remove a stored remote image: ' . $error->getMessage());
    }
}
