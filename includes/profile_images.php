<?php
declare(strict_types=1);

require_once __DIR__ . '/media_uploads.php';

const PROFILE_IMAGE_MAX_BYTES = MEDIA_UPLOAD_MAX_BYTES;

final class ProfileImageUploadException extends RuntimeException
{
}

function profile_image_storage_directory(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'profile-images';
}

function profile_image_file_path(string $userId, string $fileName): ?string
{
    $userId = strtolower($userId);
    if (media_storage_uses_r2()) {
        return preg_match(
            '/\Aprofile-images\/' . preg_quote($userId, '/') . '\/[a-f0-9]{32}\.(?:jpg|png|webp)\z/',
            $fileName
        ) ? $fileName : null;
    }

    if (!preg_match('/\A[a-f0-9]{16}\z/', $userId)
        || !preg_match('/\A' . preg_quote($userId, '/') . '-[a-f0-9]{32}\.(?:jpg|png|webp)\z/i', $fileName)) {
        return null;
    }

    return profile_image_storage_directory() . DIRECTORY_SEPARATOR . $fileName;
}

function store_profile_image(array $user, array $upload): string
{
    if (media_storage_uses_r2()) {
        throw new ProfileImageUploadException('Use the direct image uploader for remote image storage.');
    }

    $userId = strtolower((string) ($user['id'] ?? ''));
    if (!preg_match('/\A[a-f0-9]{16}\z/', $userId)) {
        throw new ProfileImageUploadException('The member account could not be verified.');
    }

    $image = validate_media_image_upload($upload, false, 'profile image');
    if ($image === null) {
        throw new InvalidArgumentException('Choose a profile image to upload.');
    }

    $pdo = database_connection();
    $existing = $pdo->prepare('SELECT profile_image FROM users WHERE id = :id LIMIT 1');
    $existing->execute([':id' => $userId]);
    $oldFileName = $existing->fetchColumn();
    if ($oldFileName === false) {
        throw new ProfileImageUploadException('The member account could not be found.');
    }

    $directory = profile_image_storage_directory();
    $fileName = store_validated_media_image($image, $directory, $userId);
    $destination = profile_image_file_path($userId, $fileName);
    if ($destination === null) {
        throw new ProfileImageUploadException('The profile image could not be saved. Please try again.');
    }

    $update = $pdo->prepare('UPDATE users SET profile_image = :profile_image WHERE id = :id');
    try {
        $update->execute([':profile_image' => $fileName, ':id' => $userId]);
    } catch (PDOException $error) {
        remove_stored_media_image($directory, $userId, $fileName);
        throw $error;
    }

    if ($update->rowCount() !== 1) {
        remove_stored_media_image($directory, $userId, $fileName);
        throw new ProfileImageUploadException('The profile image could not be linked to your account.');
    }

    if (is_string($oldFileName) && $oldFileName !== '') {
        remove_stored_media_image($directory, $userId, $oldFileName);
    }

    return $fileName;
}

function store_profile_image_from_upload_token(array $user, string $token): string
{
    $userId = strtolower((string) ($user['id'] ?? ''));
    if (!preg_match('/\A[a-f0-9]{16}\z/', $userId)) {
        throw new ProfileImageUploadException('The member account could not be verified.');
    }

    $pdo = database_connection();
    $existing = $pdo->prepare('SELECT profile_image FROM users WHERE id = :id LIMIT 1');
    $existing->execute([':id' => $userId]);
    $oldFileName = $existing->fetchColumn();
    if ($oldFileName === false) {
        throw new ProfileImageUploadException('The member account could not be found.');
    }

    $fileName = promote_pending_media_upload($token, $user, 'profile');
    try {
        $update = $pdo->prepare('UPDATE users SET profile_image = :profile_image WHERE id = :id');
        $update->execute([':profile_image' => $fileName, ':id' => $userId]);
        if ($update->rowCount() !== 1) {
            throw new ProfileImageUploadException('The profile image could not be linked to your account.');
        }
    } catch (Throwable $error) {
        remove_stored_media_image(profile_image_storage_directory(), $userId, $fileName);
        throw $error;
    }

    if (is_string($oldFileName) && $oldFileName !== '') {
        remove_stored_media_image(profile_image_storage_directory(), $userId, $oldFileName);
    }

    return $fileName;
}
