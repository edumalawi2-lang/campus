<?php
require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/profile_images.php';
$user = require_login();

$profileImageError = '';
$profileImageNotice = '';
$profileBio = find_user_profile_bio((string) $user['id']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_is_valid()) {
        $profileImageError = 'Your session expired. Please submit the form again.';
    } else {
        $action = is_string($_POST['action'] ?? null) ? $_POST['action'] : '';
        if ($action === 'update-bio') {
            $profileBio = trim((string) ($_POST['profile_bio'] ?? ''));
            if (mb_strlen($profileBio) > 300) {
                $profileImageError = 'Keep your profile description to 300 characters or fewer.';
            } else {
                try {
                    $statement = database_connection()->prepare(
                        'UPDATE users SET profile_bio = :profile_bio WHERE id = :id'
                    );
                    $statement->execute([
                        ':profile_bio' => $profileBio,
                        ':id' => $user['id'],
                    ]);
                    $_SESSION['user']['profile_bio'] = $profileBio;
                    header('Location: profile?notice=bio-updated');
                    exit;
                } catch (PDOException $error) {
                    error_log('Profile description database update failed: ' . $error->getMessage());
                    $profileImageError = 'Your profile description could not be saved. Please try again later.';
                }
            }
        } elseif ($action === 'upload-image') {
            try {
                if (media_storage_uses_r2()) {
                    $token = is_string($_POST['profile_upload_token'] ?? null)
                        ? $_POST['profile_upload_token']
                        : '';
                    if ($token === '') {
                        throw new InvalidArgumentException('Upload a profile image before saving.');
                    }
                    $fileName = store_profile_image_from_upload_token($user, $token);
                } else {
                    $fileName = store_profile_image($user, $_FILES['profile_image'] ?? []);
                }
                $_SESSION['user']['profile_image'] = $fileName;
                header('Location: profile?notice=image-updated');
                exit;
            } catch (InvalidArgumentException $error) {
                $profileImageError = $error->getMessage();
            } catch (ProfileImageUploadException $error) {
                $profileImageError = $error->getMessage();
            } catch (MediaUploadException $error) {
                error_log('Profile image storage failed: ' . $error->getMessage());
                $profileImageError = 'Your profile image could not be saved. Please try again later.';
            } catch (PDOException $error) {
                error_log('Profile image database update failed: ' . $error->getMessage());
                $profileImageError = 'Your profile image could not be saved. Please try again later.';
            } catch (RuntimeException $error) {
                error_log('Profile image upload failed: ' . $error->getMessage());
                $profileImageError = 'Your profile image could not be saved. Please try again later.';
            }
        } else {
            $profileImageError = 'Choose a valid profile action.';
        }
    }
}

$profileImage = find_user_profile_image((string) $user['id']);
if (($_GET['notice'] ?? '') === 'image-updated') {
    $profileImageNotice = 'Your profile image has been updated.';
} elseif (($_GET['notice'] ?? '') === 'bio-updated') {
    $profileImageNotice = 'Your profile description has been updated.';
}

define('DASHBOARD_CONTROLLER', true);
$pageBase = '';
$dashboardPage = 'profile';
require dirname(__DIR__) . '/includes/dashboard_view.php';
